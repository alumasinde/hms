# HIMS REST API v1

Versioned JSON API for integrations: mobile apps, lab analyzers, insurers,
payment providers, reporting platforms and AI agents.

Base URL: `{APP_URL}api/v1`

Machine-readable spec (OpenAPI 3.0, public): `GET /api/v1/openapi.json` -
also kept at `docs/api/openapi.json` for codegen tooling.

## Authentication

All requests need a Bearer token issued under Control → API tokens:

```
Authorization: Bearer hms_xxxxxxxxxxxxxxxxxxxxxxxx
```

- Tokens act with the permissions of the issuing user, optionally narrowed by
  an explicit scope list (permission keys such as `view_patient_history`).
- Org isolation: every response is scoped to the token's `organization_id`.
- Rate limit: `rate_limit` requests per minute per token (default 240). On
  exceeding, the API returns `429 {"error":{"code":"rate_limited"}}`.
- Tokens can expire (`expires_at`) and can be revoked at any time. Revocation
  and expiry are checked on every request.

## Envelope

Success:

```json
{ "data": { ... }, "meta": { "page": 1, "per_page": 20, "total": 42, "pages": 3 } }
```

Error:

```json
{ "error": { "code": "forbidden", "message": "Missing permission: manage_lab" } }
```

Error codes: `unauthorized`, `token_expired`, `user_inactive`, `forbidden`,
`not_found`, `validation`, `state`, `method_not_allowed`, `rate_limited`,
`internal_error`.

## Pagination and filtering

- `?page=` (default 1), `?per_page=` (default 20, max 100).
- Resource filters are listed per endpoint.

## Endpoints

### GET /api/v1/me
Token and user info. Always allowed.

### Patients (perm: `view_patient_history` read, `create_patient` write)
- `GET /patients?q=&gender=&page=` list with search on name, patient_no,
  national_id, phone.
- `GET /patients/{id}` full record incl. next of kin, allergies, conditions,
  insurance.
- `GET /patients/{id}/visits` visit history.
- `GET /patients/{id}/prescriptions` (`view_prescription`).
- `POST /patients` `{name*, phone*, national_id, birth_date, gender,
  blood_type, address, county, sub_county}` creates patient, assigns patient_no.
- `PATCH /patients/{id}` partial update of demographic fields.

### Visits (perm: `view_patient_history` read, `create_visit` write)
- `GET /visits?patient_id=&status=&date=`
- `GET /visits/{id}` includes prescriptions.
- `POST /visits` `{patient_id*, doctor_id, department_id, visit_type,
  complaint, diagnosis, notes, visit_date, enqueue, priority}`
  `enqueue` optionally places the patient in a queue stage
  (`triage|consultation|laboratory|...`).
- `PATCH /visits/{id}` `{status, complaint, diagnosis, notes, doctor_id,
  department_id}`.

### Appointments (perm: `manage_appointments`)
- `GET /appointments?status=&date=&patient_id=`
- `GET /appointments/{id}`
- `POST /appointments` `{patient_id*, scheduled_at*, doctor_id,
  department_id, reason, notes}` assigns `appointment_no` atomically.
- `PATCH /appointments/{id}` `{status, scheduled_at, reason, notes, ...}`.

### Prescriptions (perm: `view_prescription`)
- `GET /prescriptions?status=&patient_id=`
- `GET /prescriptions/{id}` includes items and patient context.

### Medicines (perm: `manage_medicines`)
- `GET /medicines?q=` with computed `current_stock`.
- `GET /medicines/{id}` stock + last 50 inventory movements.
- Read-only by design.

### Lab requests (perm: `manage_lab`)
- `GET /lab-requests?status=&patient_id=`
- `GET /lab-requests/{id}` request with items and results.

### LIS - lab analyzers (perm: `lis_interface`)
- `GET /lis/worklist` items awaiting analysis (`pending`/`collected`),
  ordered stat > urgent > routine: `item_id`, `request_no`, test
  code/name/specimen/reference range, patient identifiers.
- `POST /lis/results` `{request_no*, analyzer, results: [{item_id|test_code,
  value*, flag: normal|abnormal|critical, remarks}]}` - items set to
  `resulted` (human verification still required); every POST is audited in
  `lis_messages` including rejections.

### M-Pesa Daraja (perm: `manage_billing`)
- `GET /mpesa` last 50 STK transactions.
- `POST /mpesa` `{invoice_id*, phone*, amount*}` initiates an STK push,
  returns `transaction_id` + status `pending`.
- `GET /mpesa/status?checkout_request_id=` polls Daraja and settles locally
  (for deployments Daraja cannot reach).
- `POST /mpesa/callback` **public** - Daraja STK callback, validated by
  CheckoutRequestID lookup; idempotent. On success: payment + allocation +
  totals refresh + checkout advance + `payment.recorded` webhook.

### Invoices and payments (perm: `manage_billing`)
- `GET /invoices?status=&patient_id=`
- `GET /invoices/{id}` with items and allocations.
- `POST /invoices` `{patient_id*, visit_id, discount, notes,
  payer_insurance_id, items: [{description*, quantity*, unit_price*,
  service_id}]}`
- `POST /invoices/{id}/payments` `{amount*, method*, transaction_code,
  phone, notes}` methods: cash, mpesa, card, bank_transfer, cheque,
  insurance, waiver. Fully-paid invoices auto-advance the patient to
  checkout.

### Queue (perm: `view_queue`)
- `GET /queue?date=&stage=` board entries, per-stage counts, now-serving.

### Services (perm: `manage_billing`)
- `GET /services?category=&active=` price catalogue.

### Insurance claims (perm: `manage_insurance`)
- `GET /insurance-claims?status=`
- `GET /insurance-claims/{id}`

### Reports (perm: `view_reports`)
- `GET /reports?date=YYYY-MM-DD` daily visits, revenue, billing, queue mix.

### Tokens (perm: `manage_api_tokens`)
- `GET /tokens` list tokens (hashes and secrets are never returned).
- `POST /tokens` `{name*, user_id, scopes: [perm keys], rate_limit,
  expires_at}` the plaintext token is returned once.
- `DELETE /tokens/{id}` revoke.

## Notes for integrators

- `POST`, `PATCH`, `PUT`, `DELETE` accept `application/json` bodies.
- All timestamps are `Africa/Nairobi` server-local unless configured.
- Money is decimal KES. IDs are integers.
- AI/agent clients should request a token scoped to the minimum needed
  permission keys, e.g. `["view_patient_history","view_reports"]` for a
  read-only reporting assistant.
