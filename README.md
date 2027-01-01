# BFIA Portal

Contribution record management system for the Barbaza Farmers Irrigators Association (BFIA). Built with Laravel 13 and MySQL.

## What it does

- **Public homepage** (`/`): farmers look up their contribution status (by name or Farmer ID, or in private mode by Farmer ID plus the last 4 contact digits) and submit a membership registration with privacy consent. No login. The Privacy Notice and Terms of Use are at `/privacy`.
- **Admin** (`/admin`): dashboard, farmers and registration approvals, CSV import of old records, contributions (mistakes are voided with a reason, never deleted), reports (PDF/CSV), audit trail, users, settings and encrypted database backups.
- **Collector** (`/collector`): record payments, update payment status, overdue follow-up, receipts and farmer registrations for admin review.

Staff sign in at `/login`. **Forgot password?** emails a reset link.

User manuals, technical documentation and the privacy, backup and handover procedures are in [`docs/`](docs/README.md).

## Requirements

- PHP 8.3+ with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`
- Composer
- MySQL 8 (or MariaDB)

## Local setup

```bash
composer install
cp .env.example .env
php artisan key:generate
# create an empty "nia" database, then:
php artisan migrate
php artisan db:seed
```

The seeder creates these accounts (change the passwords after the first login):

| Role      | Username     | Password       |
|-----------|--------------|----------------|
| Admin     | `admin`      | `admin123`     |
| Collector | `collector1` | `collector123` |
| Collector | `collector2` | `collector123` |

With Laragon the site is served at `http://nia.test`; otherwise run `php artisan serve`.

To try the system with made-up farmers and payments, run `php artisan db:seed --class=SampleDataSeeder` on an empty database. It refuses to run in production or when farmers already exist. Use it instead of copying real member data to a development computer.

## Scheduled jobs

Defined in `routes/console.php` (times are Philippine time):

| Command                     | When                 | What it does |
|-----------------------------|----------------------|--------------|
| `reports:auto-generate`     | Daily 00:05, acts on the 1st | Emails last month's Monthly Collection Report CSV to active admins (Settings → Auto-generate Monthly Reports) |
| `membership:check-overdue`  | Daily 00:10          | Marks unpaid membership fees Overdue after the grace period |
| `reminders:overdue`         | Mondays 08:00        | Emails farmers who have overdue contributions (Settings → Payment Reminders) |
| `backup:run`                | Daily 01:00 (`--email` on Sundays) | Encrypted, verified database backup; keeps the newest `BACKUP_KEEP`. On Sundays it also emails the file to admins if Settings → Email Weekly Backup is on. See [docs/backup-and-recovery.md](docs/backup-and-recovery.md). |

Keep `php artisan schedule:work` running, or add a cron entry for `php artisan schedule:run` every minute. On Railway, `start-container.sh` starts the scheduler next to the web server when `RUN_SCHEDULER=true`.

Each command can be run by hand, e.g. `php artisan reports:auto-generate --force`.

## Email

Set the `MAIL_*` values in `.env`. On hosts that block SMTP ports, set `MAIL_MAILER=brevo` and `BREVO_API_KEY`. The Settings page has an "Email Notifications" switch that turns off all farmer and admin emails.

## Deployment

Work through [docs/go-live-checklist.md](docs/go-live-checklist.md) on deployment day. It covers the accounts, region, database user, environment, live-site checks and sign-offs.

Railway builds the app with Railpack, which detects Laravel, reads the PHP version from `composer.json` and serves `public/` with FrankenPHP. `start-container.sh` then runs the migrations, caches the config, routes and views, and starts the web server (and the scheduler when `RUN_SCHEDULER=true`).

**Railway's Free plan is for demos only.** Services sleep when idle, there is one volume (used by MySQL, so uploads and backups saved on the app are lost on every redeploy) and the scheduled jobs should stay off. Use a paid plan for real records.

1. Create a MySQL database on the host (an Asia region such as Singapore, on the private network, with its own database user rather than `root`) and a new service from this repository.
2. Set the environment variables below on the service before the first deploy (`DB_CONNECTION` decides which database driver is installed). The config is cached at start, so redeploy after changing any of them.
3. Attach a volume at `/app/storage/app` so generated reports and uploaded files survive redeploys.
4. Deploy, then sign in with the seeded admin account (run `php artisan db:seed --force` once if the database is empty) and change every default password.
5. Add a custom domain if needed. The host provides HTTPS. The app trusts the host's proxy and sends secure cookies when `APP_ENV=production`.

On shared hosting or a VPS, point the web root at `public/` and run `composer install --no-dev --optimize-autoloader`, then the four `php artisan` setup commands at the top of `start-container.sh`. Then add the scheduler cron entry from "Scheduled jobs" above.

**The web root must be `public/`, never the project folder.** Otherwise `.env` (keys and passwords), `.git` and the logs could be downloaded. The root `.htaccess` sends every request into `public/` as a safety net on Apache. With Laragon, open *Menu → Apache → sites-enabled → auto.nia.test.conf* and set both `DocumentRoot` and `<Directory>` to `C:/laragon/www/nia/public`, or delete the file and let Laragon recreate it now that `public/` exists.

### Environment variables

| Variable | Production value |
|----------|------------------|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` (this hides error details from visitors) |
| `APP_KEY` | Output of `php artisan key:generate --show`. Keep it secret and never change it after go-live. |
| `APP_URL` | The public address, e.g. `https://bfia.example.com` |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | From the host's MySQL service |
| `MAIL_MAILER`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | `brevo` on Railway (SMTP is blocked), or `smtp` with the `MAIL_*` settings |
| `BREVO_API_KEY` | Brevo API key when `MAIL_MAILER=brevo`. Create it with sending permission only. |
| `BACKUP_KEY` | A separate key for backup encryption (`php artisan key:generate --show`). **Backups cannot be restored without it.** Keep it in a password manager. |
| `BACKUP_KEEP` | How many nightly backups to keep (default `14`) |
| `ERROR_ALERT_EMAIL` | Maintainer's email for unexpected-error alerts (blank = no alerts) |
| `LOG_LEVEL` | `error` (or `warning`) |
| `COMPOSER_NO_DEV` | `1` (Railway: leaves out the development packages) |
| `RUN_SCHEDULER` | `true` to run the scheduled jobs on Railway. Leave it out on the Free plan. |

Logs are written to `storage/logs/laravel-YYYY-MM-DD.log` and kept for 14 days. The scheduler writes to `storage/logs/scheduler.log`. `/up` returns 200 while the app is running, so you can use it for uptime checks.

### Updates, maintenance and rollback

- **Before every update**, click **Settings → Back Up Now** (or run `php artisan backup:run`). Restoring is described in [docs/backup-and-recovery.md](docs/backup-and-recovery.md).
- **Maintenance page:** `php artisan down` shows visitors a "Service Unavailable" page while you work. `php artisan up` brings the site back.
- **Rolling back code:** redeploy the previous commit from the host's deployment list, or run `git revert <commit>` and push.
- **Rolling back a migration:** `php artisan migrate:rollback --step=1` undoes the most recent migration. If data was changed, restore the backup taken before the update.

## Tests

Tests use a separate database so they never touch real data. Create an empty `nia_test` database once, then:

```bash
php artisan test
```

## Project layout

| Path | Contents |
|------|----------|
| `app/Http/Controllers/Admin`, `app/Http/Controllers/Collector` | Page controllers for each role |
| `app/Helpers` | Receipt/invoice numbering, farmer IDs, audit logging, local-time helpers |
| `app/Http/Controllers/Auth` | Login/logout and forgot password |
| `resources/views/partials/registration` | The two-step farmer registration form shared by the public, admin and collector pages (`public/css/shared/registration.css`, `public/js/shared/register-form.js`) |
| `app/Imports` | CSV import of farmers and contributions (Import CSV buttons) |
| `app/Services/DatabaseBackup.php` | Encrypted backups (`backup:run`, `backup:verify`, `backup:restore`) |
| `app/Support/ErrorAlert.php` | Emails `ERROR_ALERT_EMAIL` about unexpected errors |
| `app/Observers/ContributionObserver.php` | Keeps each farmer's `total_paid` in sync and sends the Payment Received email |
| `app/Reports/ReportBuilder.php` | Report data shared by the Reports page and the monthly auto-report |
| `resources/views` | Blade views (`layouts`, `admin`, `collector`, `public`, `auth`, `emails`, `partials`) |
| `public/css`, `public/js` | Page stylesheets and scripts (`public/js/shared` is used by several layouts) |
| `docs` | Manuals, technical documentation and procedures |
