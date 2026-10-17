# BFIA Portal: Project Brief and Requirements

For the BFIA board and the developer: what the system is for, what it must do, and what is out of scope. Parts marked **TO FILL IN** need the client's input and signature.

## 1. Problem statement

The Barbaza Farmers Irrigators Association records memberships and irrigation contributions on paper and spreadsheets. As a result:

* members cannot easily check whether their payments were recorded;
* collectors in different irrigation areas keep separate records that are hard to combine;
* receipts and membership numbers can be duplicated or skipped;
* overdue accounts are found late, and reminders are manual;
* monthly and annual reports take days to compile;
* there is no record of who changed what.

The BFIA Portal puts members, contributions and approvals in one online system that members, collectors and admins can use from a phone or computer.

## 2. Stakeholders

| Stakeholder | Interest |
|-------------|----------|
| BFIA board / officers | Accurate collections, reports, accountability; approves the system and its policies |
| Admins (office staff) | Approve members, manage records, reports, settings, users |
| Collectors (field staff) | Record payments, print receipts, follow up overdue accounts, register farmers |
| Member farmers | Check their payment status, register, receive notices |
| Data Protection Officer | Compliance with RA 10173 |
| Developer / maintainer | Builds, deploys and supports the system |
| NIA / irrigation system office | Possible recipient of collection reports |

## 3. Functional requirements

| ID | Requirement | Priority |
|----|-------------|----------|
| F1 | Members look up their contribution status by name or Farmer ID without an account | Must |
| F2 | Online membership registration that follows the paper form, with privacy consent | Must |
| F3 | Collectors submit registrations; admins approve or reject them, and the farmer is notified | Must |
| F4 | Record contributions with automatic, never-reused receipt and invoice numbers; Cash and GCash | Must |
| F5 | Printable official receipts | Must |
| F6 | Payment status Paid / Pending / Overdue; overdue list with penalty | Must |
| F7 | Automatic overdue marking after the grace period; weekly email reminders | Should |
| F8 | Reports (monthly collection, payment history, delinquency, irrigation summary, registrations, annual) as print/PDF and CSV | Must |
| F9 | Dashboard with totals and charts | Should |
| F10 | Staff accounts with Admin and Collector roles; collector area assignment | Must |
| F11 | Audit trail of every change and sign-in | Must |
| F12 | Settings for rates, grace period, penalty, fiscal year, security and notifications | Must |
| F13 | In-app and email notifications | Should |
| F14 | Import existing records from Excel (CSV) | Must (go-live) |
| F15 | Forgotten-password reset by email | Should |
| F16 | Encrypted automatic backups with download | Must |
| F17 | Personal data record for privacy requests | Must (RA 10173) |

## 4. Non-functional requirements

| ID | Requirement | How it is met |
|----|-------------|---------------|
| N1 | Works on phones, tablets and computers in Chrome, Edge, Firefox and Safari | Responsive pages; tested in all four engines |
| N2 | Usable on slow connections | Server-rendered pages, small images, no heavy frameworks |
| N3 | Security and privacy | [security.md](security.md), [privacy-and-data-protection.md](privacy-and-data-protection.md) |
| N4 | Availability: data loss of at most 1 day, restore within 4 hours | Nightly backups, [backup-and-recovery.md](backup-and-recovery.md) |
| N5 | Accessibility: WCAG 2.1 AA | Automated checks pass on every page; keyboard use supported |
| N6 | Times shown in Philippine time | Stored in UTC, displayed in Asia/Manila |
| N7 | Low running cost | Single small server, free email tier |
| N8 | Maintainable | Laravel conventions, automated tests, documentation |

## 5. Scope

**In scope:** everything in section 3.

**Out of scope** (would be a change request):
* online payment through GCash or bank APIs (payments are recorded by staff);
* SMS notifications;
* farmer accounts or login;
* a mobile app or offline mode;
* accounting, payroll or inventory;
* integration with NIA systems.

## 6. Timeline and milestones (TO FILL IN)

| Milestone | Target date | Status |
|-----------|-------------|--------|
| Requirements signed off | | |
| Development complete | | Done |
| Data import from existing records | | |
| User acceptance testing | | |
| Staff training | | |
| Go-live | | |
| End of warranty period | | |

## 7. Budget and running cost (TO FILL IN)

| Item | One-time | Yearly |
|------|----------|--------|
| Development | | |
| Domain name | | |
| Hosting | | |
| Email service (Brevo free tier covers about 300 emails/day) | | |
| Maintenance agreement | | |

See [handover.md](handover.md#4-ongoing-costs) for what each item is.

## 8. Sign-off and change requests

**Sign-off per phase:** at each milestone in section 6, the BFIA representative reviews the work and signs below.

| Phase | Accepted by (name, position) | Signature | Date |
|-------|------------------------------|-----------|------|
| Requirements | | | |
| User acceptance | | | |
| Go-live | | | |

**Change requests:** any new feature or change outside section 3 is put in writing (what, why, how urgent). The developer replies with the effort, cost and effect on the timeline. Work starts only after the BFIA representative approves it in writing.
