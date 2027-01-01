# Integrations

All third-party channels are configured in **Control > Facility settings**
(stored in the `settings` table) or via `.env` equivalents. Settings take
precedence over env values.

## SMS

Gateways: `africastalking`, `twilio`, or `log` (default).

| Setting | Env fallback | Notes |
|---|---|---|
| `sms_gateway` | `SMS_PROVIDER` | `log` records to `message_log` without sending |
| `sms_api_key` | `AT_API_KEY` / `TWILIO_SID` | Twilio: store as `SID:TOKEN` |
| `sms_username` | `AT_USERNAME` | Africa's Talking only |
| `sms_sender_id` | `AT_SENDER_ID` / `TWILIO_FROM` | Alphanumeric sender or From number |

Feature toggles (all default off):

- `sms_receipts` - SMS to the patient when a payment is recorded
- `sms_lab_results` - SMS when a lab request is fully verified
- `sms_reminders` - SMS via the `appointments.reminders` cron job

Phone numbers are normalized to international MSISDN (07xx/01xx -> 254xx).
Every attempt is audited in `message_log` with status sent/logged/failed.

## Email

Minimal built-in SMTP client (`Mailer`). Settings: `smtp_host`, `smtp_port`
(465 ssl, 587 starttls, 25 plain), `smtp_user`, `smtp_pass`. Env fallbacks:
`SMTP_HOST`, `SMTP_PORT`, `SMTP_SECURE`, `SMTP_USER`, `SMTP_PASS`,
`SMTP_FROM`, `SMTP_FROM_NAME`. Attempts are audited in `message_log`.

## M-Pesa (Safaricom Daraja)

Settings: `mpesa_env` (`sandbox`|`live`), `mpesa_shortcode`,
`mpesa_consumer_key`, `mpesa_consumer_secret`, `mpesa_passkey`.
Env fallbacks use the same names in upper case; `MPESA_CALLBACK_URL`
overrides the derived callback URL.

Flows:

1. **STK push** - Billing > invoice > "M-Pesa STK push" card, or
   `POST /api/v1/mpesa` with `{invoice_id, phone, amount}`
   (perm `manage_billing`). Creates a `pending` `mpesa_transactions` row.
2. **Callback** - Daraja POSTs to `{APP_URL}api/v1/mpesa/callback`, a public
   route (no Bearer token - it validates by CheckoutRequestID lookup). On
   success it records a `payments` row (`method=mpesa`), allocates it to the
   invoice, refreshes totals, advances a fully paid visit to checkout, and
   fires `payment.recorded` webhooks + optional receipt SMS. Idempotent:
   repeat callbacks on settled transactions are acked without re-settling.
3. **Polling** - `mpesa.poll` cron job (every 2 min) runs `stkQuery` on
   transactions pending > 90s. Needed when Daraja cannot reach the server
   (LAN/NAT deployments). The billing UI also has a "Check status" button
   and `GET /api/v1/mpesa/status?checkout_request_id=...` does the same.

## Lab analyzers (LIS)

Endpoints under the `lis_interface` permission (granted to Admin and
Lab Technician by migration 0022; issue an API token for the analyzer user):

- `GET /api/v1/lis/worklist` - items awaiting analysis
  (`pending`/`collected`), ordered stat > urgent > routine. Returns
  `item_id`, `request_no`, test code/name, specimen, reference range,
  patient identifiers.
- `POST /api/v1/lis/results` - submit results:
  ```json
  {
    "request_no": "LAB-2026-0001",
    "analyzer": "Mindray BC-5150",
    "results": [
      {"item_id": 12, "value": "5.4", "flag": "normal"},
      {"test_code": "FBC", "value": "positive", "flag": "abnormal", "remarks": "seen"}
    ]
  }
  ```
  Items are matched by `item_id` or `test_code` within the request. Valid
  results set the item to `resulted` with `resulted_by`/`resulted_at`;
  when every item is resulted the request rolls up to `resulted` (a human
  still verifies before results release). Every POST is audited in
  `lis_messages` including rejections.

## MOH reports

- `report/moh705` - outpatient morbidity: completed visits bucketed by
  diagnosis keyword into disease groups, split by age band (<5, 5-14,
  15-44, 45-59, 60+), sex, and new vs re-attendance.
- `report/moh718` - lab workload: tests ordered/resulted with
  normal/abnormal/critical flags plus daily volume.

Both take `?from=YYYY-MM-DD&to=YYYY-MM-DD` and require `view_reports`.
