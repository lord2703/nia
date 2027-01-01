# BFIA Portal: Technical Documentation

This is for the developer who maintains the system. It covers the stack, the database and the main processes. Setup and deployment steps are in the [README](../README.md).

## 1. Technology stack

| Part | Choice | Why |
|------|--------|-----|
| Language / framework | PHP 8.3, Laravel 13 | Mature, well documented, cheap to host. Has built-in CSRF protection, validation, mail, a scheduler and testing. |
| Database | MySQL 8 (MariaDB works) | Free and available on every host. Laragon includes it for local work. |
| Pages | Server-rendered Blade templates, plain CSS and JavaScript | No build step or Node toolchain to maintain. Pages load fast on slow rural connections. |
| Charts | Chart.js 4 (cdnjs) | Dashboard charts only. |
| Email | Brevo HTTP API, or any SMTP server | Hosts like Railway block SMTP ports. Brevo's free tier covers the association's volume. |
| Hosting | Railway via `start-container.sh` (any PHP host works) | One service runs the web server and, with `RUN_SCHEDULER=true`, the scheduler. Managed MySQL and automatic HTTPS. |

## 2. Architecture

A single Laravel application (a monolith). The browser talks to it over HTTPS, and it talks to MySQL and the email service.

```mermaid
flowchart LR
    F[Farmer<br/>phone or PC browser] -- HTTPS --> W
    S[Admin / Collector<br/>browser] -- HTTPS --> W
    subgraph Host
      W[Laravel app<br/>php artisan serve] --> DB[(MySQL)]
      SC[Scheduler<br/>php artisan schedule:work] --> DB
      W --> ST[storage/app<br/>reports, backups]
      SC --> ST
    end
    W -- HTTPS API --> M[Brevo email]
    SC -- HTTPS API --> M
```

* **Public part** (`/`, `/privacy`, `/farmer/register`): no login. It offers the contribution status lookup, self-registration and the privacy notice.
* **Staff part** (`/admin/*`, `/collector/*`): session login, protected by `AdminMiddleware` and `CollectorMiddleware`. Links, filters and page numbers swap the page over AJAX (`public/js/shared/navigate.js`) without a browser reload, showing a loading skeleton (`public/js/shared/skeleton.js`). Forms post as usual and the page they redirect to is swapped in, except the My Profile password forms (`data-full-submit`) and forms that open a new tab.
* **Scheduler** (`routes/console.php`): monthly report, overdue checks, weekly reminders and the nightly backup.

## 3. Folder structure

| Path | Contents |
|------|----------|
| `app/Http/Controllers/Admin`, `Collector` | One controller per staff page |
| `app/Http/Controllers/Auth` | Login/logout (`LoginController`) and forgot password (`PasswordResetController`) |
| `app/Http/Middleware` | Role checks with idle timeout, and security headers |
| `app/Helpers` | Farmer IDs, receipt and invoice numbers, audit log, Manila-time helpers |
| `app/Imports` | CSV import of farmers and contributions |
| `app/Services/DatabaseBackup.php` | Encrypted backups: create, verify, restore |
| `app/Support/ErrorAlert.php` | Emails the maintainer about unexpected errors |
| `app/Observers/ContributionObserver.php` | Keeps `farmers.total_paid` in step and sends the Payment Received email |
| `app/Reports/ReportBuilder.php` | Report data for the Reports page and the monthly auto-report |
| `app/Console/Commands` | Scheduled and maintenance commands |
| `resources/views` | Blade pages: `layouts`, `admin`, `collector`, `public`, `auth`, `emails`, `partials` |
| `public/css`, `public/js` | Page styles and scripts. `public/js/shared` is used by several layouts. |
| `tests/Feature` | Automated tests (`php artisan test`) |
| `docs` | This documentation |

## 4. Database

### Entity relationship diagram

```mermaid
erDiagram
    ADMIN_USERS ||--o{ COLLECTOR_AREAS : "assigned to"
    IRRIGATION_AREAS ||--o{ COLLECTOR_AREAS : "covered by"
    IRRIGATION_AREAS ||--o{ FARMERS : "irrigation_area"
    IRRIGATION_AREAS ||--o{ PENDING_REGISTRATIONS : "irrigation_area"
    FARMERS ||--o{ CONTRIBUTIONS : pays
    PENDING_REGISTRATIONS |o--o| FARMERS : "approved into (same farmer_id)"
    ADMIN_USERS ||--o{ CONTRIBUTIONS : "recorded_by / updated_by"
    ADMIN_USERS ||--o{ PENDING_REGISTRATIONS : "submitted_by / reviewed_by"
    ADMIN_USERS ||--o{ AUDIT_LOGS : performed_by
    ADMIN_USERS ||--o{ LOGIN_LOGS : user_id
    ADMIN_USERS ||--o{ PASSWORD_RESETS : user_id
    ADMIN_USERS ||--o{ NOTIFICATIONS : for_user_id

    ADMIN_USERS {
        bigint id PK
        string username UK
        string password "bcrypt hash"
        string full_name
        string email UK
        enum role "admin | collector"
        enum status "active | inactive | suspended"
        timestamp last_login
    }
    FARMERS {
        string farmer_id UK "F001, F002..."
        string name
        string irrigation_area FK
        string contact
        string email
        decimal farm_size
        decimal membership_fee_paid
        enum membership_status "Paid | Pending | Overdue"
        enum status "Active | Inactive"
        decimal total_paid "kept by ContributionObserver"
        timestamp privacy_consent_at
    }
    PENDING_REGISTRATIONS {
        string farmer_id UK "reserved at submit time"
        string name
        bigint submitted_by FK "null = public website"
        enum review_status "pending | approved | rejected"
        bigint reviewed_by FK
        timestamp privacy_consent_at
    }
    CONTRIBUTIONS {
        string receipt_no UK "C001..."
        string invoice_no UK
        string farmer_id FK
        date contribution_date
        decimal amount
        enum status "Paid | Pending | Overdue | Voided"
        string payment_method "Cash | GCash"
        string cropping_season
        text void_reason
        bigint voided_by FK
        timestamp voided_at
    }
    IRRIGATION_AREAS {
        string area_code UK "IA-001"
        string area_name
        enum status "active | inactive"
    }
    COLLECTOR_AREAS {
        bigint collector_id FK
        string area_code FK
    }
    NOTIFICATIONS {
        string type
        enum for_role "admin | collector | all"
        int ref_id "dedupe key"
        boolean is_read
        timestamp deleted_at "soft delete"
    }
    AUDIT_LOGS {
        string action
        string module
        text description
        bigint performed_by FK "null = System"
    }
    LOGIN_LOGS {
        string username
        string ip_address
        enum login_status "success | failed"
    }
    PASSWORD_RESETS {
        bigint user_id FK
        string token "SHA-256 of the emailed token"
        timestamp expires_at
    }
    SYSTEM_SETTINGS {
        string setting_key UK
        longtext setting_value
    }
```

Notes:
* The profile columns of `farmers` and `pending_registrations` are the same (`FarmerHelper::PROFILE_FIELDS`). Approving a registration copies them across.
* `system_settings` holds every option on the Settings page, the GCash QR image (as a data URI) and the receipt/invoice number floors.
* `cropping_seasons` and `irrigation_systems` exist in the schema but no screen uses them yet.
* `sessions`, `cache` and `cache_locks` hold temporary data and are left out of backups.

## 5. Data flow

### Level 0 (context)

```mermaid
flowchart LR
    Farmer((Farmer)) -- registration form, status search --> P[BFIA Portal]
    P -- status, payment history, emails --> Farmer
    Collector((Collector)) -- payments, registrations, status updates --> P
    P -- receipts, overdue list, notifications --> Collector
    Admin((Admin)) -- approvals, settings, imports, users --> P
    P -- reports, dashboard, audit trail, backups --> Admin
    P -- emails --> Mail[Email service]
```

### Level 1

```mermaid
flowchart TB
    Farmer((Farmer)) --> R1[1. Register member]
    Collector((Collector)) --> R1
    Admin((Admin)) --> R2
    R1 --> D1[(pending_registrations)]
    D1 --> R2[2. Review registration]
    R2 --> D2[(farmers)]
    Collector --> R3[3. Record payment]
    Admin --> R3
    R3 --> D3[(contributions)]
    D3 -- observer --> D2
    D3 --> R4[4. Check overdue / remind]
    D2 --> R4
    R4 --> Mail[Email]
    D3 --> R5[5. Reports and dashboard]
    D2 --> R5
    R5 --> Admin
    Farmer --> R6[6. Status lookup]
    D2 --> R6
    D3 --> R6
    R1 & R2 & R3 --> D4[(audit_logs)]
```

## 6. Use cases

```mermaid
flowchart LR
    Farmer((Farmer))
    Collector((Collector))
    Admin((Admin))
    System((Scheduler))

    Farmer --- U1([Look up contribution status])
    Farmer --- U2([Register as member])
    Farmer --- U3([Read privacy notice])

    Collector --- U4([Record payment and print receipt])
    Collector --- U5([Update payment status])
    Collector --- U6([Follow up overdue payments])
    Collector --- U7([Submit farmer registration])
    Collector --- U8([Manage own profile / password])

    Admin --- U9([Approve or reject registrations])
    Admin --- U10([Manage farmers and contributions])
    Admin --- U11([Import CSV records])
    Admin --- U12([Generate and print reports])
    Admin --- U13([Manage staff accounts])
    Admin --- U14([Change settings])
    Admin --- U15([View audit trail])
    Admin --- U16([Back up / download backups])
    Admin --- U17([Answer data access requests])

    System --- U18([Monthly report email])
    System --- U19([Mark memberships overdue])
    System --- U20([Weekly overdue reminders])
    System --- U21([Nightly backup])
```

Admins and collectors can both reset a forgotten password from the login page.

## 7. Main processes

### Registration and approval

```mermaid
flowchart TD
    A[Form filled: public site or collector] --> B{Valid and privacy box ticked?}
    B -- no --> A
    B -- yes --> C[Lock 'next-farmer-id', reserve next F### ID]
    C --> D[(pending_registrations: pending)]
    D --> E[Admin opens Farmers → Pending]
    E --> F{Approve?}
    F -- approve --> G[Row lock, still pending?]
    G -- yes --> H[Create farmer, add membership fee]
    H --> I[Email farmer + notify collector + audit log]
    G -- no, already handled --> J[Do nothing]
    F -- reject --> K[Mark rejected, email farmer, notify collector]
```

### Recording a payment

```mermaid
flowchart TD
    A[Collector: Record Payment / Admin: Add Contribution] --> B{Valid? Receipt number unused?}
    B -- no --> A
    B -- yes --> C[(contributions)]
    C --> D[ContributionObserver]
    D --> E[Adjust farmers.total_paid]
    D --> F{Status became Paid?}
    F -- yes --> G[Payment Received email, if Email Notifications is on]
    C --> H[Retire receipt/invoice number so it is never reused]
```

### Forgot password

```mermaid
flowchart TD
    A[Login → Forgot password?] --> B[Enter email]
    B --> C{Active staff account with that email?}
    C -- yes --> D[Store SHA-256 of a random token, 60 min expiry] --> E[Email link]
    C -- no --> F[Same 'link sent' message, nothing emailed]
    E --> G[Open link → new password twice]
    G --> H[Save hash, delete token, audit log] --> I[Sign in]
```

### Nightly backup

```mermaid
flowchart TD
    A[01:00 Manila: backup:run] --> B[Dump every table to SQL]
    B --> C[gzip + AES-256 encrypt with BACKUP_KEY]
    C --> D[Save to storage/app/private/backups]
    D --> E[Read back, decrypt, check header/footer]
    E -- ok --> F[Delete all but newest BACKUP_KEEP]
    E -- fail --> G[Log error, bell notification, error-alert email]
    F --> H{Sunday and 'Email Weekly Backup' on?}
    H -- yes --> I[Email encrypted file to admins]
```

## 8. Key rules in the code

| Rule | Where |
|------|-------|
| Farmer IDs `F###` count up across farmers and pending registrations. A cache lock stops two forms getting the same ID. | `FarmerHelper::nextFarmerId`, `createWithNextFarmerId` |
| Receipt `C###` and invoice numbers are never reused (stored floor; voided numbers count as used). | `ReceiptHelper`, `InvoiceHelper` |
| Contributions are voided with a reason, never deleted. Voided rows are left out of totals, counts, reports and the public lookup, and can't be edited. | `Contribution::void`, `scopeNotVoided`, `ContributionObserver` |
| Edits log only the changed fields as `field: old → new` | `AuditHelper::changes` |
| Models list their writable columns (`$fillable`); outside production, an unlisted column throws instead of being silently dropped | Models, `AppServiceProvider` |
| Public lookup mode (`public_lookup` setting): `name` searches by name/ID; `id_contact` needs the Farmer ID plus the last 4 contact digits, with the same error for a wrong ID or wrong digits | `PublicController` |
| `total_paid` = membership fee + sum of Paid contributions | `ContributionObserver`, `FarmerHelper::applyMembershipFee` |
| Membership turns Overdue after the grace period (Settings) with no fee | `CheckMembershipOverdue` |
| Approve, reject and edit history lock the registration row | `Admin\FarmerController` (`DB::transaction` + `lockForUpdate`) |
| A form can only be submitted once per click | `public/js/shared/submit-once.js` |
| Staff are signed out after the idle time in Settings | `EnforcesSessionTimeout` |
| Login locks for 5 minutes after the Settings number of failures (per username + IP) | `LoginController` |
| Times are stored in UTC and shown in Asia/Manila | `DateHelper` |
| Imports check every row first and save all rows or none | `App\Imports\CsvImport` |

## 9. Tests

`php artisan test` runs the feature tests against a separate `nia_test` database. They cover pages rendering, registration, approval, imports, contributions and totals, voiding, audit old/new values, the private public lookup, login lockout and timeout, password reset, backups and restore, error alerts, notifications and the monthly report.

For development and demos, `php artisan db:seed --class=SampleDataSeeder` fills an **empty** database with made-up farmers and payments. It refuses to run in production or when farmers already exist, so real member data never needs to be copied to a development computer.
