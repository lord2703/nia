# BFIA Portal: Backup and Recovery

For the maintainer and the BFIA admin who looks after backups.

## 1. What is backed up

| What | How | Where |
|------|-----|-------|
| The whole database: members, contributions, registrations, users, settings, the GCash QR image, audit trail | `php artisan backup:run`, encrypted | `storage/app/private/backups/bfia-backup-YYYY-MM-DD_HHMMSS.sql.gz.enc` |
| Source code | Git repository (GitHub) | GitHub |
| Generated monthly report CSVs | Not backed up. They can be generated again from the database. | `storage/app/private/reports` |

The system has no other uploaded files. The GCash QR is stored in the database, so the database backup covers all files.

## 2. Schedule and retention

| When | What |
|------|------|
| Every night, 01:00 (Manila) | Backup made, decrypted again and checked, oldest deleted so the newest **14** are kept (`BACKUP_KEEP`) |
| Every Sunday, 01:00 | Same, plus the file is emailed to all active admins if **Settings → Email Weekly Backup** is on (files over 8 MB are not emailed) |
| Before any update, import or big change | Admin clicks **Settings → Back Up Now** |
| Once a month | Admin downloads the newest backup and stores it off the server (see 3) |

## 3. Off-site copies

The server copy disappears if the hosting account or its volume is lost, so keep copies elsewhere:

1. **Monthly download** from Settings → Database Backups → Download. Store it in two places, for example the association's Google Drive and a USB drive kept at the office.
2. **Weekly email** (optional switch) to the admins' mailboxes.
3. The host's own database backups, if the plan includes them (Railway, for example, can back up volumes). These are an extra layer, not a replacement.

Keep monthly copies for one year (see the retention policy in [privacy-and-data-protection.md](privacy-and-data-protection.md)).

## 4. Encryption and the backup key

* Files are compressed and encrypted with **AES-256** using `BACKUP_KEY`. If that is not set, `APP_KEY` is used. A stolen backup file cannot be read without the key.
* Set a separate `BACKUP_KEY` in production (`php artisan key:generate --show` prints a new one). Then `APP_KEY` can be changed without making old backups unreadable.
* **Without the key, a backup cannot be restored.** Store `BACKUP_KEY` in the association's password manager and give a sealed printed copy to the president or treasurer. Never store it next to the backup files or send it by email.

## 5. Checking backups

* Every backup is read back and checked automatically right after it is made. A failure puts an alert in the admin bell, logs an error and emails `ERROR_ALERT_EMAIL`.
* By hand: `php artisan backup:verify` lists the backups and checks the newest. `php artisan backup:verify <file>` checks a specific one.

## 6. Restoring (recovery procedure)

Use this when data was deleted by mistake, damaged, or the server was lost.

1. **Tell staff to stop entering data.** Put the site in maintenance mode: `php artisan down`.
2. Take one more backup of the current state, even if damaged: `php artisan backup:run`.
3. Choose the backup to restore, normally the newest one from before the problem: `php artisan backup:verify` lists them.
   * From a downloaded or emailed copy: put the file into `storage/app/private/backups/` with its original name.
4. Make sure `BACKUP_KEY` in `.env` (or the host's variables) is the key used when that backup was made.
5. Restore: `php artisan backup:restore bfia-backup-YYYY-MM-DD_HHMMSS.sql.gz.enc`, and answer **yes**.
6. If the code is newer than the backup: `php artisan migrate --force`.
7. Bring the site back: `php artisan up`. Sign in and check the dashboard totals, the latest contributions and a few farmer records.
8. Re-enter anything recorded between the backup time and the problem (use paper receipts) and note it in the audit trail.

## 7. Disaster recovery (server or hosting account lost)

| Target | Value |
|--------|-------|
| Maximum data loss (RPO) | 1 day (nightly backup). Less if Back Up Now was used. |
| Time to restore (RTO) | About 2–4 hours to set up a new host and restore |

Steps:
1. Create a new hosting service and MySQL database ([README → Deployment](../README.md#deployment)).
2. Deploy the code from GitHub and set the environment variables, including the **same `BACKUP_KEY`**.
3. Copy the newest off-site backup into `storage/app/private/backups/`.
4. Follow section 6 from step 4.
5. Point the domain to the new host if it changed.

## 8. Restore testing

Test a restore every **3 months**, and after any change to the hosting setup, so you know the backups and the key really work:

1. On a computer with Laragon, create an empty database such as `nia_restore_test`.
2. Copy the project and a recent downloaded backup into `storage/app/private/backups/`. Set `DB_DATABASE=nia_restore_test` and the production `BACKUP_KEY` in `.env`.
3. Run `php artisan migrate --force`, then `php artisan backup:restore <file> --force`.
4. Run `php artisan serve`, sign in and compare the farmer count, total contributions and the latest receipt number with the live site.
5. Delete the test database and the copied backup.
6. Record the result:

| Date | Backup file | Result | Tested by |
|------|-------------|--------|-----------|
| | | | |

The automated tests (`tests/Feature/BackupTest.php`) also check that a backup is encrypted, can be restored, and that a damaged file is refused.
