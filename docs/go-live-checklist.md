# BFIA Portal: Go-Live Checklist

For the maintainer on deployment day. Work through it in order. The detailed steps are in the [README → Deployment](../README.md#deployment).

## 1. Accounts (in BFIA's name, with two-factor sign-in on)

- [ ] Hosting account (e.g. Railway), with **MFA on**
- [ ] Domain registrar account, with **MFA on**; auto-renew turned on
- [ ] Brevo account, with **MFA on**
- [ ] GitHub repository access, with **MFA on**
- [ ] The email account that receives alerts, with **MFA on**

## 2. Hosting

- [ ] Choose an **Asia region (e.g. Singapore)** for the app and database. Enter the region in Settings → Organisation Details → **Data Storage Location** (shown on the Privacy Notice) and in `docs/templates/data-processing-agreement.md` §6.
- [ ] Create the MySQL database on the host's **private network** (not reachable from the internet).
- [ ] Use a **dedicated database user** (not `root`) with access to this database only, and a long random password.
- [ ] Attach a volume at `/app/storage/app` (backups and reports survive redeploys).

## 3. Environment variables

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=error`
- [ ] `APP_KEY`: a **new** key (`php artisan key:generate --show`), never the one from a development PC
- [ ] `BACKUP_KEY`: a separate new key. **Store it in the password manager now**, because backups can't be restored without it.
- [ ] `APP_URL=https://<the domain>`
- [ ] `DB_CONNECTION=mysql` and the other `DB_*` values from the host
- [ ] `RUN_SCHEDULER=true` (backups, overdue checks and reminders), on a plan that stays on all day
- [ ] `MAIL_MAILER=brevo`, `BREVO_API_KEY`: create the key with **sending permission only**
- [ ] `ERROR_ALERT_EMAIL` = the maintainer's email

## 4. First start

- [ ] Deploy and watch the build log (the migrations run automatically).
- [ ] `php artisan db:seed --force` (only on an empty database). It prints **random** passwords; save them in the password manager.
- [ ] Sign in, change the admin password, and enter the admin's real email.
- [ ] **Delete or rename** the seeded `collector1` and `collector2`. Create a personal account for every staff member.
- [ ] Settings → Organisation Details: contact email and phone, **Data Protection Officer** name and email.
- [ ] Settings → Security: choose the **Public "Check Status" lookup** option the board decided on.
- [ ] Add the irrigation areas, then import the old records (Admin Guide → Import CSV).
- [ ] Settings → **Back Up Now**, then download the backup and keep it off the server.

## 5. Checks on the live site

- [ ] `http://<domain>` redirects to `https://`
- [ ] `https://<domain>/.env` and `https://<domain>/.git/config` return 404
- [ ] <https://securityheaders.com>: grade A or B
- [ ] <https://www.ssllabs.com/ssltest/>: grade A, with no old TLS versions
- [ ] The database port can't be reached from outside (e.g. `nc -vz <db host> 3306` from another network fails)
- [ ] Send a test password reset to yourself, and check that the email and its link work
- [ ] Create a free uptime monitor (e.g. UptimeRobot) on `https://<domain>/up`, alerting the maintainer and one BFIA admin

## 6. People

- [ ] Every staff member reads and signs the [Staff Security Guide](staff-security-guide.md) and the [confidentiality agreement](templates/confidentiality-agreement.md).
- [ ] BFIA and the maintainer sign the [data processing agreement](templates/data-processing-agreement.md).
- [ ] Training sessions held (Admin Guide and User Manual).
- [ ] BFIA staff run the acceptance tests and sign off.
- [ ] Put the first restore test (3 months from now) and the first access review in the calendar ([operations.md](operations.md#2-routine-maintenance)).
