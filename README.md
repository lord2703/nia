# BFIA Portal

Contribution record management system for the Barbaza Farmers Irrigators Association (BFIA). Built with Laravel 13 and MySQL.

## What it does

- **Public homepage** (`/`): farmers look up their contribution status by name or Farmer ID and submit a membership registration. No login.
- **Admin** (`/admin`): dashboard, farmers and registration approvals, contributions, reports (PDF/CSV), audit trail, users and settings.
- **Collector** (`/collector`): record payments, update payment status, overdue follow-up, receipts and farmer registrations for admin review.

Staff sign in at `/login`.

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

## Scheduled jobs

Defined in `routes/console.php` (times are Philippine time):

| Command                     | When                 | What it does |
|-----------------------------|----------------------|--------------|
| `reports:auto-generate`     | Daily 00:05, acts on the 1st | Emails last month's Monthly Collection Report CSV to active admins (Settings → Auto-generate Monthly Reports) |
| `membership:check-overdue`  | Daily 00:10          | Marks unpaid membership fees Overdue after the grace period |
| `reminders:overdue`         | Mondays 08:00        | Emails farmers who have overdue contributions (Settings → Payment Reminders) |

Keep `php artisan schedule:work` running, or add a cron entry for `php artisan schedule:run` every minute. On Railway, `nixpacks.toml` starts the scheduler next to the web server.

Each command can be run by hand, e.g. `php artisan reports:auto-generate --force`.

## Email

Set the `MAIL_*` values in `.env`. On hosts that block SMTP ports, set `MAIL_MAILER=brevo` and `BREVO_API_KEY`. The Settings page has an "Email Notifications" switch that turns off all farmer and admin emails.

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
| `app/Observers/ContributionObserver.php` | Keeps each farmer's `total_paid` in sync and sends the Payment Received email |
| `app/Reports/ReportBuilder.php` | Report data shared by the Reports page and the monthly auto-report |
| `resources/views` | Blade views (`layouts`, `admin`, `collector`, `public`, `emails`) |
| `public/css`, `public/js` | Page stylesheets and scripts (`public/js/shared` is used by both staff layouts) |
