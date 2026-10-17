# BFIA Portal: Handover and Support

For the BFIA board and the developer at handover. Parts marked **TO FILL IN** are agreed between them.

## 1. What BFIA receives

* The source code (GitHub repository) and this documentation (`docs/`).
* The live system on the hosting account, with the database.
* The admin account and every staff account.
* The secrets list (section 3), handed over securely.
* Training sessions (section 5).

## 2. Accounts BFIA should own

These accounts should be in the **association's name and email** (for example a shared `bfia...@gmail.com` that the officers control), not the developer's personal account. That way the association keeps control if people change.

| Account | Used for | Owner (TO FILL IN) |
|---------|----------|---------------------|
| Domain registrar | The web address | |
| Hosting (e.g. Railway) | Server and database | |
| Brevo (email) | Sending emails | |
| GitHub | Source code | |
| Uptime monitor | Down alerts | |
| Google Drive / USB | Off-site backup copies | |

If the developer created an account, transfer it to the association (or add the association as owner), then remove the developer's personal access or reduce it to "maintainer".

## 3. Credentials handover

Hand over in person, or through a password manager share. **Never** in chat or email.

| Secret | Where it is used |
|--------|------------------|
| Admin account password (BFIA changes it at first sign-in) | Portal |
| `APP_KEY` | Host environment variables |
| `BACKUP_KEY` (**needed to restore backups**) | Host environment variables |
| Database password | Host environment variables |
| `BREVO_API_KEY` | Host environment variables |
| Logins for the accounts in section 2 | |

After handover, BFIA changes the account passwords. The developer keeps only the access agreed in the maintenance agreement.

## 4. Ongoing costs

Prices change; check the providers' sites. **TO FILL IN** the agreed amounts in [project-brief.md](project-brief.md#7-budget-and-running-cost-to-fill-in).

| Item | Notes |
|------|-------|
| Domain (e.g. `.com` or `.org.ph`) | Paid yearly; set auto-renew so the site doesn't go offline |
| Hosting | Monthly; a small plan is enough for the association's size |
| Email (Brevo) | Free tier allows about 300 emails a day. Paid only if the association sends more. |
| SMS / AI / payment APIs | Not used, so no cost |
| Maintenance | As agreed in section 7 |

## 5. Training

| Session | Who | Content | Length |
|---------|-----|---------|--------|
| Admin training | Admins, officers | [Admin Guide](admin-guide.md): first-day checklist, approvals, imports, reports, users, settings, backups, privacy requests | about 2 hours |
| Collector training | Collectors | [User Manual](user-manual.md) Part 2: recording payments, receipts, overdue, registering farmers, password reset | about 1.5 hours |
| Member orientation | Farmers (assembly) | [User Manual](user-manual.md) Part 1: checking status, registering, privacy | about 20 minutes |

Training record: **TO FILL IN** date, attendees, trainer.

## 6. User acceptance and final sign-off

Before sign-off, BFIA staff test with real tasks:

- [ ] Register a farmer (public site and collector) and approve it
- [ ] Record a cash and a GCash payment; print the receipt
- [ ] Mark an overdue payment as paid
- [ ] Generate and print a monthly report; download a CSV
- [ ] Import a sample of the old Excel list
- [ ] Reset a forgotten password
- [ ] Make and download a backup
- [ ] Open a member's personal data record
- [ ] Check a member's status from a phone

Problems found are listed, fixed and re-tested. Then the BFIA representative signs the acceptance in [project-brief.md](project-brief.md#8-sign-off-and-change-requests).

## 7. Warranty and maintenance (TO FILL IN)

* **Warranty period:** ___ months from go-live. Bugs (the system not working as documented) are fixed free.
* **Maintenance agreement** (optional, after the warranty): monthly updates and security patches ([operations.md](operations.md)), restore tests, small changes up to ___ hours a month, response times below.
* **Not covered:** new features (change requests), problems caused by changes made by others, hosting outages.

## 8. Support process

1. Staff report problems to the BFIA admin.
2. The admin checks whether it is a usage question (see the manuals) or a system problem.
3. System problems go to the maintainer at: **TO FILL IN** (email / phone). Include:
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
| Request | A new feature | Handled as a change request |

The maintainer also receives automatic error and downtime alerts ([operations.md](operations.md)).
