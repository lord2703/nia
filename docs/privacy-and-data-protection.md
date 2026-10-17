# BFIA Portal: Privacy and Data Protection (RA 10173)

For BFIA officers and the Data Protection Officer (DPO). It describes what personal data the portal holds and what the association must do under the **Data Privacy Act of 2012 (RA 10173)** and the National Privacy Commission (NPC) rules.

> This is a practical guide prepared with the system, not legal advice. Items marked **DECIDE** need a decision by the BFIA board. Check NPC rules at <https://privacy.gov.ph> before relying on them.

## 1. Roles

| Role under RA 10173 | Who |
|---------------------|-----|
| Personal Information Controller (PIC) | Barbaza Farmers Irrigators Association |
| Data Protection Officer | **DECIDE**: name an officer. Enter their name and email in **Settings → Organisation Details** so they appear on the public Privacy Notice. |
| Personal Information Processors | The web host (stores the database), Brevo (delivers emails), the system maintainer (support access) |
| Data subjects | Member farmers, applicants, staff users |

## 2. What the system holds

| Data | About | Why | Who can see it |
|------|-------|-----|----------------|
| Name, Farmer ID, irrigation area | Farmers | Membership, contribution records | Staff; **public "Check Status" search** |
| Contribution dates, receipt numbers, amounts, status | Farmers | Payment records | Staff; **public "Check Status" search** |
| Address, contact number, email | Farmers | Contact, notices | Staff only |
| Date and place of birth, civil status, spouse, children, education, occupation | Farmers | Membership form | Staff only. *Age, marital status and education count as **sensitive personal information** under RA 10173 Sec. 3(l).* |
| Farm size, crop, tenurial status, land owner name and address | Farmers | Rates and membership | Staff only |
| Consent date (`privacy_consent_at`) | Farmers | Proof of consent | Staff (shown on the Personal data record) |
| Username, name, email, sign-in times, IP address | Staff | Accounts, security | Admins |
| Audit trail | Staff actions | Accountability | Admins |

The public lookup is deliberate: members check their payments without an account. **DECIDE:** keep it as is (the Privacy Notice tells members about it), or ask the maintainer to require the Farmer ID plus the last 4 digits of the contact number before showing records.

## 3. Lawful basis and consent

* Every registration form (public, collector and admin) has a required consent box linked to the Privacy Notice (`/privacy`). The time of consent is saved with the record.
* For forms encoded by staff, the farmer's signature on the paper membership form is the consent. Keep the signed paper forms.
* Members registered before the consent box was added have no consent date. Their signed paper forms serve as consent.

## 4. Retention policy

**DECIDE**: the board should approve this policy (or a changed version) and record the decision. Check the financial-record periods with the association's accountant and BIR rules.

| Record | Proposed retention | How to remove |
|--------|-------------------|---------------|
| Active member profile | While the person is a member | (n/a) |
| Former member profile | Until the financial-record period below ends, then delete | Farmers → Delete |
| Contributions and receipts | At least 10 years after the year they were recorded | Contributions → Delete |
| Rejected applications | 1 year after the decision | Farmers → Registration History → Delete |
| Approved application history | 1 year after approval (the farmer record keeps the data) | Registration History → Delete |
| Audit trail and sign-in log | 2 years | Audit Trail → Delete selected |
| Database backups | Newest 14 nightly backups (automatic) plus monthly downloaded copies for 1 year | Settings / delete old downloaded files |
| Emailed weekly backups | Delete from mailboxes after 3 months | Email client |

Review the records against this table once a year (suggested: every January) and note it in the board minutes.

## 5. Requests from members (data subject rights)

1. Receive the request (in person, by letter, or by email to the DPO).
2. **Check identity**, for example a valid ID, compared with the record.
3. Act within **15 working days** (a suggested internal target):
   * **Access / copy / portability:** Farmers → **Personal data record** icon → Print / Save as PDF. Give it to the member.
   * **Correction:** Farmers → Edit.
   * **Erasure / blocking:** delete the farmer and their registration history, unless the records must be kept (section 4). If so, tell the member why and when they will be deleted.
   * **Objection:** stop the processing the member objects to, for example remove their email address so they get no more emails.
4. Write down each request: date, member, request, action, date completed.

The audit trail records each opening of a Personal data record.

## 6. Security measures (summary)

Encrypted connection (HTTPS), staff-only access with individual accounts, hashed passwords, sign-in lockout, idle sign-out, audit trail, minimal public lookup, encrypted backups, and security headers. The full list is in [security.md](security.md).

## 7. Personal data breach procedure

A breach is any loss, theft, or unauthorised access to or disclosure of personal data. Examples: a stolen laptop with a downloaded unencrypted export, a staff password used by someone else, a CSV report emailed to the wrong person.

1. **Contain (immediately):** change the affected passwords, set suspicious accounts to Inactive, ask the maintainer to put the site in maintenance mode (`php artisan down`) if the server may be compromised.
2. **Assess (within 24 hours):** what data, how many people, how it happened. Use the Audit Trail and sign-in log.
3. **Notify (within 72 hours of knowing):** if the breach involves sensitive personal information, or information that could enable identity fraud, and is likely to cause real risk of serious harm, notify the **NPC** and the **affected members** (NPC Circular 16-03). Include what happened, what data, what BFIA is doing, and whom to contact.
4. **Recover:** restore from backup if data was lost ([backup-and-recovery.md](backup-and-recovery.md)) and fix the cause.
5. **Record:** keep a breach log (date, description, people affected, actions, notifications sent), even for incidents that did not need notification.

## 8. NPC registration

Check NPC Circular 2022-04 for whether BFIA must register its data processing system with the NPC. The criteria include the number of people whose **sensitive personal information** is processed (1,000 or more). The membership form collects age, civil status and education, so if BFIA has 1,000 or more members, registration is likely required. **DECIDE** after checking privacy.gov.ph.

## 9. Privacy Impact Assessment (PIA)

Because the portal processes sensitive personal information, do a short PIA before go-live and after any major change. Template headings:

1. Description of processing (use section 2 and the data-flow diagrams in [architecture.md](architecture.md))
2. Necessity: is each field needed? (Consider dropping fields BFIA does not use, such as number of children.)
3. Risks: unauthorised access, public lookup misuse, lost backups, staff error
4. Controls already in place (section 6)
5. Remaining risks and actions, owner, due date
6. Approval by the DPO and the board
