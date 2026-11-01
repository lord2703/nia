# BFIA Portal Admin Guide

For BFIA **administrators**. Read the [User Manual](user-manual.md) first: signing in, forgotten passwords and the collector pages work the same way for admins.

The screenshots use sample data.

## First day checklist

1. Sign in as `admin` and change the password (**Profile → Change Password**).
2. **Users**: create one account for every staff member, with their own email so they can reset forgotten passwords. Then change or deactivate the seeded `collector1` and `collector2`.
3. **Settings → Organisation Details**: enter the association's contact email, phone and the **Data Protection Officer** name and email. These appear on the public Privacy Notice.
4. **Settings → Irrigation Areas**: add the real areas (code such as `IA-001`, name, location).
5. **Settings → Contribution Settings**: set the default rate, grace period, late-payment penalty and fiscal year.
6. **Settings → GCash Payment QR Code**: upload the association's GCash QR.
7. Bring in existing records with **Import CSV** (below).
8. Click **Back Up Now** and download the file (see [Backups](#backups)).

## Dashboard

![Dashboard](screenshots/admin-dashboard.jpg)

Totals for contributions, active farmers, collection rate and delinquent accounts, with trend, seasonal and delinquency charts. Click a card to open the matching list.

## Search

Click the **magnifying glass** at the top of any page (or press **/**) and type at least 2 letters of a farmer's name, a Farmer ID (`F012`) or a receipt number (`C015`).
* **Farmers** open the Farmers list filtered to that person; **Payments** opens their contributions.
* **Pending registrations** open the Pending Registrations tab, where you can review them.
* **Receipts** open Contributions filtered to that receipt.
* Use the arrow keys to move through the results, Enter to open one, and Esc to close.

## Farmers

![Farmers](screenshots/admin-farmers.jpg)

* **All Farmers**: search, filter, view, edit and delete members. The icons in each row are **View**, **Edit**, **Personal data record** (see [Privacy requests](#privacy-requests)) and **Delete**.
* **Add Farmer**: opens the two-step membership form on its own page (the same form as the public site). Tick the consent box to confirm the farmer signed the paper form. What you type is kept if the page is refreshed, the browser's Back button returns from step 2 to step 1, and **Cancel** asks before clearing the form.
* **Pending Registrations**: applications from the public site and from collectors. Click **Show Form** to read the full application, add an optional note, then **Approve** or **Reject**. The farmer is emailed (if they gave an email) and the collector is notified. If two admins click at the same time, the farmer is still created only once.

![Pending registrations](screenshots/admin-pending.jpg)

* **Registration History**: past decisions. You can change a decision (for example, approve a rejected application) or delete old history.

## Import CSV (old Excel records)

Use this once to bring the existing member list and past payments into the system.

![Import](screenshots/admin-import.jpg)

1. **Farmers → Import CSV → Download the template.** Open it in Excel.
2. Fill in one farmer per row. `name`, `irrigation_area` (the area code, e.g. `IA-001`) and `contact` (numbers only) are required. Leave `farmer_id` blank to get the next number, or fill it in (`F001`…) to keep the old IDs. Dates can be `2026-03-15` or `03/15/2026`.
3. In Excel, **File → Save As → CSV UTF-8**.
4. Click **Check File**. The system checks every row and lists problems by row number, for example *"Row 7: … is already registered in IA-001 as F012"*. Nothing is saved yet.
5. Fix the file and check again. When it says *"The file looks good"*, click **Import**. If any row has a problem, **no rows** are saved, so a half-imported file never happens.
6. Then import past payments with **Contributions → Import CSV** in the same way. The required columns are `receipt_no`, `farmer_id`, `contribution_date`, `amount` and `status` (Paid/Pending/Overdue). Imported payments update each farmer's total but do **not** email the farmers.

Tips for cleaning the data first: check for misspelled names, the same person entered twice, wrong area codes, amounts with letters or commas, and duplicate receipt numbers. The check catches the last four.

## Contributions

![Contributions](screenshots/admin-contributions.jpg)

Add, view, edit, void and print contributions. Receipt numbers are filled in automatically and never reused.

**Correcting a mistake:** contributions are never deleted. Click **Void** (the ban icon), type the reason (for example "Wrong amount; replaced by C105") and confirm. The receipt stays in the list with the status **Voided**, the reason and who voided it. It no longer counts in the farmer's total or in reports, and its number is not reused. Then record the correct payment as a new entry. A voided receipt can't be edited, and the **Voided** filter shows them all.

Every edit is logged in the Audit Trail with the old and new values (for example `amount: 500.00 → 750`).

## Reports

![Reports](screenshots/admin-reports.jpg)

Click **Generate** on a report and choose the date range, area and season. Then pick a format:

* **PDF / Print Preview** opens a printable page with the BFIA logo. Use **Print / Save PDF** on that page.
* **CSV / Excel** downloads a file that opens in Excel. The download icon on each card is a quick CSV for the current month.

With **Settings → Auto-generate Monthly Reports** on, last month's collection report is emailed to all admins on the 1st.

## Audit Trail

![Audit trail](screenshots/admin-audit.jpg)

Every sign-in (including failed ones) and every change: who, what, when and from which IP address. Edits show each changed field with its old and new value; passwords show only as "changed". Check it weekly. Repeated failed sign-ins for one username may mean someone is guessing passwords.

## Users

![Users](screenshots/admin-users.jpg)

Create staff accounts, assign collectors to irrigation areas, set accounts to Active, Inactive or Suspended, and set a new password for someone who cannot use **Forgot password?**. Set an account to **Inactive** as soon as a staff member leaves.

Before setting a new password for someone, confirm it is really them: in person, or by calling the number you already have for them, never a number given in the request. Give them the new password in person or by phone and ask them to change it at once (**Profile → Change Password**). Changing a password or deactivating an account signs that person out everywhere.

Everyone has their own account. Never share the admin login; create a second admin account instead.

## Settings

![Settings](screenshots/admin-settings.jpg)

The page is split into tabs. The tab you are on stays in the address, so a refresh or the Back button returns to it.

| Tab | Section | What it controls |
|-----|---------|------------------|
| Organisation | Organisation Details | Contact email and phone, Data Protection Officer and Data Storage Location (the hosting region; all shown on the Privacy Notice) |
| Contributions | Contribution Settings | Default rate per hectare, grace period, late penalty, fiscal year |
| Security | Security | Max login attempts, idle sign-out time, **Public "Check Status" lookup**: *by name or Farmer ID* (anyone can search the member list), or *Farmer ID + last 4 digits of contact number* (more private; members must know both) |
| Notifications | Notifications | Email Notifications (all farmer emails), Payment Reminders (weekly overdue email), Delinquency Alerts, Auto-generate Monthly Reports, Email Weekly Backup |
| Appearance | Appearance | Dark mode (per browser) |
| Irrigation Areas | Irrigation Areas | Add, deactivate and remove areas |
| Contributions | GCash Payment QR Code | QR shown when a GCash payment is recorded |
| Backups | Database Backups | Back Up Now, list and download backups |

Click **Save Changes** at the top after editing the Organisation, Contributions, Security or Notifications tabs. It saves all four together, so you can edit several before saving. Dark mode applies at once, and Irrigation Areas, the GCash QR and backups have their own buttons.

## Backups

![Backups](screenshots/admin-backups.jpg)

* A backup is made **every night at 1:00 AM**. It is encrypted and checked after it is written, and the newest 14 are kept.
* **Back Up Now** makes one immediately. Do this before big changes such as an import.
* **Download** at least once a month and keep the file somewhere other than the server (a USB drive in the office, or the association's Google Drive).
* With **Email Weekly Backup** on, every Sunday's backup is also emailed to all admins.
* The files are encrypted. Restoring one needs the **backup key**, which the maintainer gives the association at handover. Keep the key in a password manager, never in the same place as the files. Restore steps are in [backup-and-recovery.md](backup-and-recovery.md).

If a backup fails, an alert appears in the bell and the maintainer is emailed.

## Privacy requests

Under the Data Privacy Act, a member can ask for a copy of their data, a correction, or deletion.

* **Copy:** in **Farmers**, click the **Personal data record** icon. A printable page opens with everything the system holds about that member. Print it or save it as PDF and give it to the member. This is recorded in the audit trail.
* **Correction:** use **Edit** on the farmer.
* **Deletion:** use **Delete** (and delete their registration history) once BFIA no longer needs the records. Check the retention rules in [privacy-and-data-protection.md](privacy-and-data-protection.md) first.

Check the person's identity before giving out or changing anything.
