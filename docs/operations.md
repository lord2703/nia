# BFIA Portal: Monitoring, Maintenance and Support

For the maintainer of the live system.

## 1. Monitoring

| What | How | Set up |
|------|-----|--------|
| Site is up | Free uptime monitor (e.g. UptimeRobot or Better Stack) checking `https://<domain>/up` every 5 minutes. `/up` returns 200 when Laravel can boot. | Create the monitor, alert by email to the maintainer and one BFIA admin |
| Unexpected errors | `App\Support\ErrorAlert` emails `ERROR_ALERT_EMAIL` (at most once per 30 minutes per error) | Set `ERROR_ALERT_EMAIL` on the host |
| Backup failures | Bell notification for admins, error log, error-alert email | Automatic |
| Application log | `storage/logs/laravel-YYYY-MM-DD.log`, one file per day, kept 14 days | `LOG_STACK=daily`, `LOG_LEVEL=error` in production |
| Scheduler | `storage/logs/scheduler.log` | Check weekly that the nightly backup and monthly report ran (Audit Trail shows "Database Backup" and "Generate Report" by System) |
| Security | Audit Trail → failed logins, unusual deletions | Weekly look by an admin |
| Host resources | The host's dashboard (CPU, memory, database size) | Monthly look |

## 2. Routine maintenance

| How often | Task | Command / place |
|-----------|------|-----------------|
| Weekly | Look at the Audit Trail and failed sign-ins | Admin → Audit Trail |
| Weekly | Check the error alerts inbox | (email) |
| Monthly | Download a backup and store it off the server | Settings → Database Backups |
| Monthly | Check for vulnerable packages | `composer audit` |
| Monthly | Apply bug-fix and security updates (see 3) | `composer update`, test, deploy |
| Every 3 months | Restore test | [backup-and-recovery.md](backup-and-recovery.md#8-restore-testing) |
| Every 3 months | Access review | [Section 6](#6-access-review) |
| Yearly | Retention review, delete expired records | [privacy-and-data-protection.md](privacy-and-data-protection.md#4-retention-policy) |
| Yearly | Renew the domain; check the hosting plan and costs | Registrar / host |
| Yearly | Plan the PHP and Laravel upgrade when the current versions approach end of support | <https://www.php.net/supported-versions.php>, <https://laravel.com/docs/releases> |

## 3. Applying updates

1. On the development computer: `git pull`, then `composer update`.
2. `composer audit` must report no advisories.
3. Create the `nia_test` database if needed and run `php artisan test`. Every test must pass.
4. Click through the main pages locally (`php artisan serve`).
5. In Settings, **Back Up Now** on the live site.
6. Commit and push. The host redeploys and runs the migrations.
7. Check `/up` and sign in. If something is wrong, roll back ([README → Updates, maintenance and rollback](../README.md#updates-maintenance-and-rollback)).

Security patches follow the same steps, but do them within a few days of the advisory.

## 4. Useful commands

| Command | What it does |
|---------|--------------|
| `php artisan down` / `up` | Maintenance page on / off |
| `php artisan backup:run` | Make a backup now |
| `php artisan backup:verify` | List and check backups |
| `php artisan backup:restore <file>` | Restore a backup |
| `php artisan reports:auto-generate --force` | Send last month's report now |
| `php artisan membership:check-overdue` | Mark unpaid memberships Overdue now |
| `php artisan reminders:overdue` | Send overdue reminders now |
| `php artisan schedule:list` | Show the scheduled jobs and their next run |
| `php artisan security:sign-out-everyone` | End every staff session (incident response, [security.md](security.md#incident-response)) |
| `php artisan about` | Versions, environment, cache status |

## 5. Getting support

1. Staff report problems to the BFIA admin.
2. The admin checks whether it is a usage question (see the [User Manual](user-manual.md) and [Admin Guide](admin-guide.md)) or a system problem.
3. System problems go to the maintainer (contact details are agreed at handover). Include:
   * what you were doing and on which page,
   * the time it happened,
   * a screenshot if possible,
   * the username used (never the password).
4. Suggested response times:

| Severity | Example | Response |
|----------|---------|----------|
| Critical | Site down; data missing | Same day |
| High | A main task fails (cannot record payments) | 1 working day |
| Normal | A minor page problem | 3 working days |
| Request | A new feature | Agreed separately |

The maintainer also receives the automatic error and downtime alerts from section 1.

## 6. Access review

Every 3 months (and whenever someone leaves or changes role), an admin checks who can get in. It takes about 15 minutes.

1. **Admin → Users:** for each account, check that:
   * the person still works for BFIA and still needs access, otherwise set the account to **Inactive**;
   * the role is right (only people who manage the system are Admin);
   * collectors are assigned only to the irrigation areas they cover;
   * there are no shared or generic accounts (such as the seeded `collector1`/`collector2`);
   * each account has a working email (needed for Forgot password).
2. **Audit Trail:** filter by sign-ins and look for accounts used at odd hours, from unusual places, or with many failed sign-ins.
3. **Outside the portal:** check who has access to the hosting account, the domain registrar, Brevo, GitHub, the password manager and the shared backup folder. Remove people who no longer need it, and check that two-factor sign-in is on for each.
4. **Record it:** date, who reviewed, changes made. A line in the board minutes or the log from [privacy-and-data-protection.md](privacy-and-data-protection.md#5-requests-from-members-data-subject-rights) is enough.
