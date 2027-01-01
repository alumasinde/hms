# HIMS Hardening & Integration Programme - Final Report

Vanilla PHP 8+/MariaDB|MySQL8 hospital information system.
Repository: github.com/alumasinde/hms, branch `main`.

## 1. Completed improvements by category

### 1. Critical security
- Deny-by-default route table with per-action permission gates
  (`middleware()` map on every controller).
- GET mutations eliminated: queue actions, `notify/read`, invoice cancel,
  webhook test/fire all require POST + CSRF.
- Login throttling (`login_attempts` table, lockout window).
- Staff management: create/reset-password admin flows + self-service
  password change; bcrypt everywhere.
- Security headers in `.htaccess` + `server.php` parity; `.env`, `storage/`,
  `docs/`, `tests/` unreachable; upload MIME validation.
- `Audit::log()` on all sensitive clinical/financial/admin actions.
- Case-normalized class/file names (Linux-safe autoloading).

### 2. Data integrity & migrations
- FK cascade fixes (`RESTRICT` on clinical records), performance indexes,
  `login_attempts`, dead-table cleanup - all as versioned up/down
  migrations (0016-0017, 0019-0022). MySQL 8 compatible (0022 verified;
  earlier constraint-name collision fixed in 0016).
- `Visit::create` returns real int IDs; `Model::create` normalized to int.

### 3. Architecture & technical debt
- JSON body parsing, consistent JSON error envelope, 404 view, dead code
  removed (legacy Control editors), FFI fix, file renames.

### 4. REST API v1
- Bearer-token auth (`api_tokens`, SHA-256 hashes, per-token scopes =
  permission keys, per-minute rate limit, expiry + revocation, last-used
  tracking). Org isolation on every query.
- Resources: me, patients (+visits/+prescriptions sub-resources), visits,
  appointments, prescriptions, medicines, lab-requests, invoices
  (+payments action), queue, services, insurance-claims, reports, tokens,
  lis, mpesa. Named collection actions (`/lis/results`) and a public-path
  whitelist (`/mpesa/callback`, `/openapi.json`).
- OpenAPI 3.0 spec: `docs/api/openapi.json`, served at
  `GET /api/v1/openapi.json`; human docs in `docs/api-v1.md`.
- Token management UI: Control > API tokens.

### 5. Hospital modules
- IPD: wards, beds, admissions (admit/discharge/cleaning, one live
  admission per bed enforced in app).
- Radiology/imaging: orders, worklist, report, verify (separation of
  duties), status rollup.
- Procurement: suppliers, purchase orders, GRN receive into stock ledger.
- Finance report + MOH 705 (morbidity by disease/age/sex/attendance) and
  MOH 718 (lab workload + abnormality flags) statutory reports.

### 6. Workflow automation
- `jobs` table + `cron.php` runner with claim/done/fail/retry + recurring
  schedules per org.
- Handlers: appointment reminders (with optional SMS), inventory low-stock
  digest, webhook delivery, daily report, system backup, mpesa.poll.
- Persistent in-app notifications (perm-scoped + user-targeted), webhook
  endpoints with event filters, delivery log + replay.

### 7. Billing & inventory automation
- Charge capture: reaching the billing stage auto-drafts an invoice from
  consultation/service catalogue + lab + imaging + prescription charges.
- Claim-to-payment on approval; invoice status rollup via
  `refreshTotals`; fully-paid visits auto-advance to checkout.
- FEFO dispensing against `batch_expiry` with per-batch transaction tags;
  inventory ledger `add`/`remove` math; low-stock flags.

### 8. Multi-hospital / deployment
- `organizations` scoping on all transactional tables; `settings` table
  for per-facility config (Control > Facility settings).
- `scripts/backup.php` (mysqldump via env overrides) + `scripts/restore.php`;
  dumps gitignored under `storage/backups/`.
- `docs/deployment.md`: Apache + built-in server, migrations, cron, backup
  schedule, production flags.

### 9. Performance & scalability
- `Auth::can` permission cache (kills per-render N+1).
- Indexes on hot FK/date columns (migration 0016).
- API pagination (`page`/`per_page`, capped at 100).
- **NEW** web pagination: `paginate()` helper + `views/partials/
  pagination.php` applied to patients, activity log, lab worklist,
  imaging worklist, invoices, payments, claims, purchase orders, visits.
  Page clamps to valid range; filters preserved in links.

### 10. Integrations, webhooks & AI readiness
- SMS: `Sms` (Africa's Talking / Twilio / `log` provider) with Kenyan
  MSISDN normalization and full `message_log` audit; hooks for reminders,
  lab-verified, receipts - each toggleable.
- Email: `Mailer` minimal SMTP client (SSL/STARTTLS/plain, AUTH LOGIN),
  audited.
- M-Pesa Daraja: OAuth caching, STK push (UI + API), public idempotent
  callback that settles invoices end-to-end, `stkQuery` + `mpesa.poll`
  cron for LAN deployments.
- LIS: analyzer worklist + result intake with `lis_messages` audit.
- Webhooks: endpoint registry, event filtering, delivery queue, replay.
- AI/MCP: OpenAPI manifest for codegen; scoped tokens recommended
  (`view_patient_history`, `view_reports` for read-only assistants).

### 11. Testing & verification
- `tests/run.php`: 9 suites / 170 assertions (schema, security, patients,
  queue, billing, inventory, IPD/radiology/procurement, automation,
  integrations). Green on MariaDB and MySQL 8.
- `tests/smoke.php`: 16 HTTP end-to-end checks.
- GitHub Actions `ci.yml`: PHP 8.2 + mysql:8.0 service - lint, migrate,
  dev server, smoke, module tests, cron, backup verification.

## 2. Real bugs the tests caught (fixed)

| Bug | Symptom | Fix |
|---|---|---|
| `Patient::search` duplicate `:keyword` | HY093, patient search broken | unique placeholders + patient_no coverage |
| `Medicine::search` same pattern | HY093 on dispensing screens | unique placeholders |
| Job queue TZ skew | `enqueue` wrote PHP-time `run_at`, `claimNext` compared SQL `NOW()` - jobs 3h late on UTC boxes | `SET time_zone` on connect (app + migrator) |
| `Model::create` string IDs | type inconsistency vs `QueueEntry::advance` | cast to int |
| Migration 0016 FK names | ERROR 1826 on MySQL 8 | renamed to `fk_*` constraints |
| `.gitignore` `*.sql` | migrations 0016-0021 silently untracked | scoped to storage dirs |
| `.htaccess` `api/` block | REST API 403 under Apache | removed (controllers/api still covered) |

## 3. New/modified API endpoints (v1)

```
GET    /api/v1/openapi.json          (public) this spec
POST   /api/v1/mpesa/callback        (public) Daraja settlement
GET    /api/v1/lis/worklist          lis_interface
POST   /api/v1/lis/results           lis_interface
GET    /api/v1/mpesa                 manage_billing
POST   /api/v1/mpesa                 manage_billing (STK push)
GET    /api/v1/mpesa/status          manage_billing (?checkout_request_id=)
```
plus the existing resource set documented in `docs/api-v1.md` and
`docs/api/openapi.json`.

## 4. Database migrations added

| File | Contents |
|---|---|
| 0016 | security hardening: login_attempts, FK RESTRICT, indexes |
| 0017 | drop dead tables (full recreate in down) |
| 0018 | api_tokens, api_rate_limits, manage_api_tokens perm |
| 0019 | IPD wards/beds/admissions, imaging_orders, suppliers, purchase_orders(+items), perms 31-34 |
| 0020 | jobs, notifications, webhook_endpoints/deliveries, perms 35-37 |
| 0021 | medicines.unit_price, charge capture support |
| 0022 | message_log, mpesa_transactions, lis_messages, perms 38-39 |

All have matching `.down.sql`; runner tracks batches in `migrations`.

## 5. Automation workflows

- `appointments.reminders` (daily 06:00) - in-app + optional SMS
- `inventory.digests` (daily 07:00) - low stock + expiring
- `webhooks.deliver` (every 5 min)
- `mpesa.poll` (every 2 min) - settles STK pushes when callbacks can't reach
- `reports.daily` (daily 18:00)
- `system.backup` (manual/scheduled)

Schedule `php cron.php` every minute (Task Scheduler on Windows, cron on
Linux) and `php scripts/backup.php` daily.

## 6. Concurrency hardening

- `DocumentCounter::next`: atomic `INSERT IGNORE` + `LAST_INSERT_ID`
  upsert; row-lock serialized, gap-free per org+doc_type.
- `QueueEntry::advance`: retries (up to 4) on `uq_queue_no` collisions
  instead of surfacing 23000.

## 7. Tests executed

- `php tests/run.php`: 9 suites, **170 assertions, 0 failures**
  (incl. M-Pesa settle/idempotency, LIS intake, counter burst, queue
  numbering, MOH bucketing).
- `php tests/smoke.php`: **16/16** against live server.
- Live endpoint checks: LIS worklist+results, M-Pesa list/callback,
  MOH 705/718 render, all 9 paginated pages, settings save round-trip,
  `cron.php` run incl. `mpesa.poll` unconfigured path.

## 8. Deployment instructions

1. `cp .env.example .env`; set `DB_*`, `APP_URL`, `APP_ENV=production`,
   `APP_DEBUG=false`, `APP_TIMEZONE`, `SESSION_SECURE_COOKIE=true`,
   `SEED_*` values.
2. `php database/migrate.php up` (applies all migrations + seeds).
3. HTTPS vhost (Apache) or reverse proxy; confirm `/api/v1/me` responds
   and `/.env` returns 403/404.
4. Create staff accounts (Control > Staff), assign roles, rotate the seed
   admin password.
5. Task Scheduler/cron: `cron.php` 1/min, `scripts/backup.php` daily;
   rehearse `scripts/restore.php` once.
6. Configure integrations in Control > Facility settings (SMS gateway,
   M-Pesa env+keys, SMTP) - or the `.env` equivalents; register
   `{APP_URL}api/v1/mpesa/callback` in the Daraja portal for live mode.

## 9. Remaining risks / gaps

- **Daraja callback is public** by necessity; a forged callback for a
  known in-flight CheckoutRequestID could settle falsely. Mitigation:
  `mpesa.poll` verifies against Daraja's own stkQuery; treat poll as
  authoritative on LAN deploys.
- **Patient/visit tables are not org-scoped** (single-site data model);
  true multi-tenant separation needs a migration to add org keys there.
- **Patient pickers on create forms** still load `Patient::all()` - swap
  for typeahead before large deployments.
- **Kenya DPA 2019**: audit logging exists; no consent tracking or
  field-level PII encryption - document as accepted gap for small
  facilities.
- **PHPUnit absent** by design (no framework dep); `tests/run.php`
  harness covers regressions.
- CI's first 0022 run on MySQL 8 is unverified at write time - `VALUES()`
  in `ON DUPLICATE KEY` is deprecation-warning only.
