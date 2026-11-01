{{-- Privacy Notice and Terms of Use (RA 10173).
     Contact details come from Settings → Organisation Details (PublicController::privacy). --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0b3b2a">
    <meta name="description" content="How the BFIA Portal collects, uses and protects farmers' personal information.">
    <title>Privacy Notice &amp; Terms of Use | BFIA Portal</title>
    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="@asset('css/fonts/inter.css')">
    <link rel="stylesheet" href="@asset('css/public.css')">
    <link rel="stylesheet" href="@asset('css/privacy.css')">
    <link rel="stylesheet" href="@asset('css/shared/skeleton.css')">
    <script src="@asset('js/shared/skeleton.js')"></script>
</head>
<body>

<script>Skeleton.boot('privacy');</script>
<a href="#pvMain" class="skip-link">Skip to the notice</a>
@include('public.partials.header')

<section class="pv-hero">
    <div class="container">
        <nav class="pv-crumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">Back to homepage</a>
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Privacy Notice</span>
        </nav>
        <h1>Privacy Notice</h1>
        <p class="pv-updated">Last updated: {{ $updated }}</p>
    </div>
</section>

<div class="container pv-layout">
<nav class="pv-toc" aria-label="On this page">
    <div class="pv-toc-title">On this page</div>
    <a href="#collect">1. Information we collect</a>
    <a href="#use">2. Why we use it</a>
    <a href="#see">3. Who can see it</a>
    <a href="#keep">4. How we protect and keep it</a>
    <a href="#rights">5. Your rights</a>
    <a href="#contact">6. Contact us</a>
    <a href="#terms">Terms of Use</a>
</nav>

<main class="pv-main" id="pvMain" tabindex="-1">
    <p>The {{ $orgName }} ("BFIA", "we") respects your privacy. This notice explains what personal information the BFIA Portal collects, why, who can see it, and your rights under the <strong>Data Privacy Act of 2012 (Republic Act No. 10173)</strong>.</p>

    <h2 id="collect">1. Information we collect</h2>
    <p>When you register as a member, or when BFIA staff encode your paper membership form, we collect:</p>
    <ul>
        <li><strong>Identity and contact:</strong> full name, address, contact number, email address, date and place of birth.</li>
        <li><strong>Household:</strong> civil status, spouse's name and age, number of children, occupation, other sources of livelihood and education.</li>
        <li><strong>Farm:</strong> irrigation area, farm size, crop type, your lots (lot, sector and turn-out numbers, sizes, and how much can be irrigated), how you farm, tenurial status, land owner's name and address, and position in the Irrigators' Association.</li>
        <li><strong>Membership and payments:</strong> membership fee, official receipt numbers, contribution dates, amounts and payment status.</li>
    </ul>
    <p>For staff accounts we also keep usernames, email addresses, sign-in times and the IP address of each sign-in.</p>

    <h2 id="use">2. Why we use it</h2>
    <ul>
        <li>To process and approve your membership.</li>
        <li>To record your irrigation contributions, issue official receipts and keep your payment history.</li>
        <li>To send you notices about your registration, payments received and overdue contributions (by email, if you gave one).</li>
        <li>To prepare the association's collection reports.</li>
    </ul>
    <p>We do not sell your information or use it for advertising.</p>

    <h2 id="see">3. Who can see it</h2>
    <ul>
        <li><strong>BFIA administrators and collectors</strong> can see your full record. They sign in with their own accounts, and their actions are recorded in an audit trail.</li>
        @if($privateLookup)
        <li><strong>Anyone who enters your Farmer ID and the last 4 digits of your contact number</strong> on the homepage "Check Status" can see your name, Farmer ID, irrigation area and contribution records (dates, receipt numbers, amounts and status). Keep these to yourself. Your address, contact details, family and farm details are <em>not</em> shown publicly.</li>
        @else
        <li><strong>Anyone using the homepage "Check Status" search</strong> can see your name, Farmer ID, irrigation area and contribution records (dates, receipt numbers, amounts and status). This lets members check their payments without an account. Your address, contact details, family and farm details are <em>not</em> shown publicly.</li>
        @endif
        <li><strong>Service providers</strong> that run the system for BFIA: the web host that stores the database{{ $dataLocation ? ' (in '.$dataLocation.')' : '' }}, and the email service that delivers notices. They process the data only to provide these services.</li>
        <li><strong>Government authorities</strong>, only when the law requires it.</li>
    </ul>

    <h2 id="keep">4. How we protect and keep it</h2>
    <p>The portal is served over an encrypted (HTTPS) connection. Only authorised staff accounts can open member records, staff passwords are stored in encrypted (hashed) form, and repeated failed sign-ins are blocked. Database backups are encrypted.</p>
    <p>We keep your records while you are a member. When they are no longer needed for membership, accounting or legal purposes, they are deleted.</p>

    <h2 id="rights">5. Your rights</h2>
    <p>Under RA 10173 you have the right to:</p>
    <ul>
        <li><strong>be informed</strong> about how your data is used (this notice);</li>
        <li><strong>access</strong> your data and get a copy of it;</li>
        <li><strong>correct</strong> wrong or outdated information;</li>
        <li><strong>object</strong> to processing, and to have your data <strong>blocked or erased</strong> when it is no longer needed or was processed unlawfully;</li>
        <li><strong>data portability</strong>, a copy in a format you can reuse;</li>
        <li><strong>be compensated</strong> for damages caused by misuse of your data; and</li>
        <li><strong>file a complaint</strong> with the National Privacy Commission (privacy.gov.ph).</li>
    </ul>
    <p>To use any of these rights, contact us using the details below. We may ask you to prove your identity first.</p>

    <h2 id="contact">6. Contact us</h2>
    <div class="pv-contact">
        <div><strong>{{ $dpoName }}</strong></div>
        <div>{{ $orgName }}</div>
        @if($dpoEmail)<div>Email: <a href="mailto:{{ $dpoEmail }}">{{ $dpoEmail }}</a></div>@endif
        @if($phone)<div>Phone: {{ $phone }}</div>@endif
        <div>Or visit your local collector or the Irrigators' Association office.</div>
    </div>

    <h2 id="terms" class="pv-section">Terms of Use</h2>
    <ol>
        <li><strong>Purpose.</strong> The BFIA Portal is for BFIA members to check their contribution records and register for membership, and for authorised BFIA staff to manage those records.</li>
        <li><strong>Accurate information.</strong> Information you submit must be true and your own (or, for staff, taken from a signed membership form). Registrations are reviewed by BFIA before they are approved.</li>
        <li><strong>Searching records.</strong> Use the "Check Status" search only to look up your own records or those of someone who asked you to. Do not copy, collect or publish other members' information.</li>
        <li><strong>Staff accounts.</strong> Staff accounts are personal. Do not share passwords. Staff may use member data only for BFIA work, and every change is recorded in the audit trail.</li>
        <li><strong>Official records.</strong> Official receipts issued by BFIA remain the proof of payment. If the portal and your receipt disagree, bring the receipt to BFIA so the record can be corrected.</li>
        <li><strong>Availability.</strong> BFIA may take the portal offline for maintenance and is not liable for losses from temporary unavailability.</li>
        <li><strong>Changes.</strong> BFIA may update this notice and these terms. The date at the top shows the latest version.</li>
    </ol>
</main>
</div>

@include('public.partials.footer')

<script src="@asset('js/public.js')"></script>
</body>
</html>
