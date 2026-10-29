# BFIA Portal User Manual

For **farmers** (members) and **collectors**. Admins should also read the [Admin Guide](admin-guide.md).

The screenshots use sample data.

---

## Part 1: Farmers (no account needed)

### Check your contribution status

1. Open the BFIA Portal homepage.
2. In **Check Your Contribution Status**, type your name or Farmer ID (for example `F012`).
3. Pick your name from the list. Your payments appear with the date, receipt number, amount and status:
   * **Paid**: received by BFIA.
   * **Pending**: recorded but not yet settled.
   * **Overdue**: not paid after the grace period. Please see your collector.

![Status lookup](screenshots/public-status.jpg)

If a payment you made is missing, bring your official receipt to your collector or the BFIA office.

The **Kinaray-a** button at the top switches the page language.

### Register as a member

1. Click **Register** at the top of the homepage.
2. Step 1: fill in your details. Fields marked with **\*** are required. Choose your Irrigation Area.
3. Click **Next**. Read the membership agreement (*Kasugtanan sa Pagpamiembro*).
4. Read the **Privacy Notice** (link in the box) and tick **I have read the Privacy Notice and agree**. You cannot submit without it.
5. Click **Submit Registration**. Click only once; the button locks while it sends.

![Registration form](screenshots/public-register.jpg)

An admin reviews your application. If you gave an email address, you get an email when it is approved or rejected.

### Privacy

The **Privacy Notice & Terms** link at the bottom of the homepage explains what BFIA keeps about you, who can see it, and how to ask for a copy, a correction or deletion.

---

## Part 2: Collectors

### Sign in

1. Go to `/login` (or click **Staff Login** at the bottom of the homepage).
2. Enter your username and password and click **Sign In**.
3. After 5 wrong tries (the number is set by the admin), the account is locked for 5 minutes.
4. If you are inactive for too long, you are signed out automatically. Just sign in again.

![Login](screenshots/login.jpg)

**Forgot your password?** Click **Forgot password?** and enter the email on your account. Open the link in the email within 60 minutes and choose a new password (at least 8 characters). The link works once. If no email arrives, ask the admin to check the email address on your account.

### Dashboard

Shows today's and this month's collections, recent payments and quick links.

![Collector dashboard](screenshots/collector-dashboard.jpg)

The **bell** shows notifications, for example when a registration you submitted is approved or rejected. Click a notification to open it. Use **Mark all read** or **Delete all** to clear them.

### Record a payment

1. Open **Record Payment**.
2. Choose the farmer, then check the date, amount, cropping season and payment method (Cash or GCash). For GCash, the association's QR code is shown.
3. The receipt number is filled in automatically and is never reused.
4. Click **Record Payment** once. If the farmer has an email address, they get a "Payment Received" email.

![Record payment](screenshots/collector-record.jpg)

### Contributions and receipts

* **Contributions** lists every payment. Use the search and filters, **Export** to download a CSV, or the status button to change Paid / Pending / Overdue.
* **Receipts** lists official receipts. Open one and click **Print** to print a copy with the BFIA header and logo.

![Receipts](screenshots/collector-receipts.jpg)

### Overdue follow-up

**Overdue** lists unpaid contributions past the grace period, with the late-payment penalty if the admin has set one. When the farmer pays, click **Mark as Paid**.

![Overdue](screenshots/collector-overdue.jpg)

### Register a farmer

1. Open **Farmers → Register Farmer**.
2. Copy the details from the farmer's signed paper form.
3. On step 2, tick the box confirming the farmer signed the paper form, which includes agreeing to the Privacy Notice.
4. Click **Submit for Review**. It appears under **My Submissions** until an admin approves or rejects it.

![Farmers](screenshots/collector-farmers.jpg)

### Profile

**Profile** (top-right menu) lets you change your name, email and password and see your recent sign-ins.

### On a phone

Every page works on a phone. Tap the **☰** button to open the menu.

![Phone view](screenshots/mobile-collector-record.jpg)

---

## Keyboard use

* **Tab** moves between links, buttons and fields. The first Tab shows **Skip to main content**. (In Safari, turn on *Settings → Advanced → Press Tab to highlight each item*.)
* **Enter** opens the dashboard cards, the notification bell and search results.
* **Esc** closes any pop-up window.

## Getting help

Report problems to the BFIA admin with the page name, what you clicked and the time it happened. The admin forwards technical problems to the system maintainer (see [operations.md](operations.md#5-getting-support)).
