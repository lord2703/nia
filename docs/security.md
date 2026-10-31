# BFIA Portal: Security Requirements and Controls

This lists what the system must protect, how each requirement is met, what the people running it must do, and what to do in an incident. It is for the developer and the client's IT contact. The attack tests that check these controls are in `tests/Feature/SecurityTest.php`.

## What needs protecting

* **Farmers' personal data:** names, addresses, contact details, family and land details, payment history. It is covered by the Data Privacy Act of 2012 (see [privacy-and-data-protection.md](privacy-and-data-protection.md)).
* **Financial records:** contributions, receipts and totals. These must not be changed without a trace.
* **Staff accounts:** an admin account can change any record.

## Requirements and how they are met

| # | Requirement | How it is met |
|---|-------------|---------------|
| S1 | Only signed-in staff can open staff pages; collectors cannot open admin pages | `admin` / `collector` middleware on every staff route, checked on every request. Tests try every route as a visitor, a collector and an admin. |
| S2 | Old sessions stop working when an account changes | Every request re-reads the account: deactivating it, changing its role, or changing/resetting its password signs out its other sessions at once |
| S3 | Passwords are never stored readable and are hard to guess | bcrypt hashes; at least 8 characters; passwords found in known data breaches are refused (Have I Been Pwned, only the first 5 characters of the SHA-1 are sent) |
| S4 | Guessing passwords is blocked | Lockout after the Settings "Max Login Attempts" (default 5) per username + IP for 5 minutes; at most 20 failures per IP across all usernames per 10 minutes; admins get a bell alert when an account locks; unknown usernames take as long to check as real ones |
| S5 | Forgotten passwords can be reset safely | Emailed link built from `APP_URL` (a forged Host header can't redirect it), single use, expires in 60 minutes, only a SHA-256 hash stored, same answer for unknown emails, 5 requests per 10 minutes |
| S6 | Unattended sessions end | Idle timeout from Settings; session id renewed at login; logout is a POST |
| S7 | Forms can't be submitted from other sites | Laravel CSRF token on every POST; state-changing actions are never GET |
| S8 | Input can't break the database or pages | Server-side validation on every form, including length and money limits; query bindings only; values sent as lists where text is expected are refused (`RejectUnexpectedArrays`) |
| S9 | Stored text can't run as script | Blade escapes all output; `@json` only gets a single variable (its argument is split on commas, which drops the escaping); JavaScript builds HTML with escape helpers. Tested with script text in every field. |
| S10 | Traffic is encrypted | HTTPS from the host, `http://` redirected to `https://` (`ForceHttps`), `Strict-Transport-Security`, secure/HttpOnly/SameSite cookies in production |
| S11 | Browser-side attacks are limited | `Content-Security-Policy` (own files + cdnjs only, no plugins, no framing, forms post only to the site), `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`; Chart.js loaded with a Subresource Integrity hash; PHP version header removed |
| S12 | The public pages can't be abused | Lookup limited to 60 requests/minute per IP; registration limited to 20 per hour per IP plus a hidden spam trap; the lookup shows only name, ID, area and payments; optional private mode (Settings → Security) needs the Farmer ID plus the last 4 contact digits and disables name search |
| S13 | Every change can be traced | `audit_logs` for every create/edit/void/delete, approval, import, export, backup, password reset and lockout, with old and new values for edits; `login_logs` for every sign-in. Contributions are voided with a reason instead of deleted. |
| S14 | Secrets stay out of the code | `.env` is never committed (it is not in the Git history); production keys are host environment variables; no keys in JavaScript |
| S15 | Files are safe | GCash QR: PNG/JPG checked by content, max 2 MB, stored in the database. CSV imports are read as text and checked row by row. Backup downloads accept only backup file names. |
| S16 | Exports can't carry spreadsheet attacks | CSV cells starting with `=`, `+`, `-` or `@` get a leading apostrophe (`CsvHelper`) |
| S17 | Backups can't be read if stolen | AES-256 encrypted with `BACKUP_KEY`; downloads are admin-only and logged |
| S18 | No duplicate or conflicting records | Submit buttons lock after the first click; row lock on approve/reject; lock on new farmer IDs |
| S19 | Error details are not shown to visitors | `APP_DEBUG=false` in production; plain error pages; details go to the log and the error-alert email |
| S20 | Third-party code has no known holes | `composer audit` reports no advisories; `composer.lock` pins every version; dev packages are not installed in production (`--no-dev`) |
| S21 | Internal files are never served | The web root must be `public/`. If a server points at the project folder instead, the root `.htaccess` sends everything into `public/`, so `.env`, `.git`, `storage/` and `vendor/` return 404. |
| S22 | Seeding can't weaken a live system | `db:seed` never changes existing accounts, and in production it creates random passwords instead of the defaults |

## Duties for the people running the system

1. Change all seeded passwords on the first day.
2. Give each staff member their own account; never share one. Set accounts to **Inactive** as soon as someone leaves.
3. Keep `APP_DEBUG=false` and `APP_ENV=production` on the live site, and set `APP_URL` to the real `https://` address.
4. Keep `APP_KEY`, `BACKUP_KEY` and account passwords in a password manager, never in email, chat or text files.
5. Turn on two-factor sign-in (MFA) for GitHub, the hosting account, the domain registrar, Brevo and the email accounts used for the system.
6. Once a month, run `composer audit` and apply updates (see [operations.md](operations.md)).
7. Look at the Audit Trail, failed sign-ins and lockout alerts once a week.
8. The system never asks for a password by email. Teach staff to ignore emails that do.
9. Before go-live, check the live site at <https://securityheaders.com> and <https://www.ssllabs.com/ssltest/>, and confirm `https://<domain>/.env` returns 404.

## Incident response

Use this when a password, key or account may be compromised, or when personal data may have leaked. For personal data, also follow the breach procedure in [privacy-and-data-protection.md](privacy-and-data-protection.md#7-personal-data-breach-procedure). It has a 72-hour duty to notify the NPC.

**Who to call:** the maintainer (see [operations.md](operations.md#5-getting-support)) and BFIA's Data Protection Officer.

1. **Stop the damage**
   * One account: set it to **Inactive** in Users. Its sessions end on the next click.
   * Everyone: `php artisan security:sign-out-everyone`.
   * Serious or unclear: `php artisan down` (maintenance page) until the cause is found.
2. **Change the secrets that may have leaked**
   * Staff password: the user changes it (Profile), or an admin sets a new one (Users). Other sessions end automatically.
   * Database password: change it at the host, update `DB_PASSWORD`, redeploy.
   * `BREVO_API_KEY`: create a new key in Brevo, delete the old one, update the variable, redeploy.
   * `APP_KEY`: run `php artisan key:generate --show`, set the new value on the host, redeploy. Everyone is signed out and open password-reset links stop working. Backups are not affected, because they use `BACKUP_KEY`.
   * `BACKUP_KEY`: only if it leaked. Set a new one, make a new backup at once, and keep the old key with the old backups until they are deleted.
3. **Find out what happened:** Audit Trail, sign-in log (`login_logs`), `storage/logs/laravel-*.log`, and the host's logs.
4. **Recover:** if records were changed or deleted, restore from the last good backup ([backup-and-recovery.md](backup-and-recovery.md#6-restoring-recovery-procedure)).
5. **Write it down:** date, what happened, what was done. If it was a weakness in the system, fix it and add a test to `tests/Feature/SecurityTest.php` so it stays fixed.
