# Multi-Hospital Deployment Guide

Each hospital runs **its own independent installation**: its own code copy,
its own `.env`, its own MySQL database, its own cron schedule and its own
backups. No patient data is shared between hospitals.

## 1. Fresh installation for a new hospital

```bash
# 1. Copy the application
cp -r hms/ /var/www/hms-hospital-b   # or a fresh checkout

# 2. Create this hospital's database
mysql -u root -e "CREATE DATABASE hospital_system_b CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 3. Configure the facility
cp .env.example .env
# Edit .env: APP_URL, DB_NAME, DB_USERNAME, DB_PASSWORD, SEED_FACILITY_*,
#            SEED_ADMIN_*, and a fresh APP_SECRET:
php -r "echo 'APP_SECRET=' . bin2hex(random_bytes(32)) . PHP_EOL;"

# 4. Apply schema and seed data (creates org, departments, roles,
#    permissions, users, medicines, service catalogue)
php database/migrate.php up

# 5. PHP dependencies (dompdf for invoice PDFs). The app runs without
#    this step - PDF endpoints then report "not installed".
composer install --no-dev

# 6. Verify
php database/migrate.php status
```

Point the web server at the directory (Apache vhost with the bundled
`.htaccess`, or `php -S 0.0.0.0:8000 server.php` for development).

Change the seed admin password on first login (Control → Staff → reset,
or My password).

## 2. Scheduled automation (per hospital)

One cron entry per installation:

```cron
* * * * * php /var/www/hms-hospital-b/cron.php
# or run persistently:
php cron.php --loop
```

This drives: appointment reminders, low-stock/expiry digests, the daily
report digest, webhook deliveries and `system.backup` jobs.

Windows: use Task Scheduler with
`C:\xampp\php\php.exe C:\xampp\htdocs\hms\cron.php` every minute.

## 3. Backups and restore

```bash
php scripts/backup.php                 # -> storage/backups/hms-backup-<ts>.sql
php scripts/restore.php backup.sql     # interactive, re-runs migrations
```

- Backups land in `storage/backups/`  -  outside the public document root.
- Schedule `system.backup` jobs or add `php scripts/backup.php` to cron daily.
- Each hospital's backup is self-contained (single database dump).
- Keep `.env` and `storage/backups/` off-site copies encrypted  -  they
  contain patient data (Kenya DPA 2019).

## 4. Hospital-specific configuration

Everything facility-specific is data, not code:

- **Facility identity**: `.env` `SEED_FACILITY_*` at seed time; afterwards
  via Control → Facility settings.
- **Departments**: Control → Departments.
- **Service prices**: Billing → Service price list (`service_catalogue`).
- **Roles & permissions**: Control → Roles.
- **API access**: Control → API tokens (per hospital database).
- **Webhooks**: Control → Webhooks (per hospital).

## 5. Updates

Code updates never touch `.env`, `storage/documents/`, `storage/backups/`
or the database. For a shared update channel:

```bash
git pull --ff-only           # or copy the new release over the code
php database/migrate.php up  # apply pending migrations
```

Migrations are numbered and applied once; `status` shows pending ones.

## 6. Data isolation notes

- `patients`, `visits` and `prescriptions` are intentionally
  unscoped by `organization_id`  -  the deployment model is one hospital
  per database. All financial/queue/lab/insurance/API rows carry
  `organization_id` for the single org in the install.
- API tokens are bound to the install's organization and cannot read
  another hospital's data.
- Never point two hospitals' `.env` files at the same database.
