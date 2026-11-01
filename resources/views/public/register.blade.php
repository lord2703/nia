{{-- Public farmer registration page (/farmer/register). Posts to FarmerRegistrationController::register();
     after a successful submit the same page shows the thank-you message instead of the form. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0b3b2a">
    <meta name="description" content="Apply for membership in the Barbaza Farmers Irrigators Association">
    <title>Farmer Registration | BFIA Portal</title>
    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="@asset('css/fonts/inter.css')">
    <link rel="stylesheet" href="@asset('css/public.css')">
    <link rel="stylesheet" href="@asset('css/shared/registration.css')">
    <link rel="stylesheet" href="@asset('css/shared/skeleton.css')">
    <link rel="stylesheet" href="@asset('css/shared/datepicker.css')">
    <script src="@asset('js/shared/skeleton.js')"></script>
</head>
<body>

<script>Skeleton.boot('register');</script>
<a href="#regMain" class="skip-link">Skip to the form</a>
@include('public.partials.header')

<section class="rg-hero">
    <div class="container">
        <nav class="rg-crumbs" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" data-en="Back to homepage" data-kry="Balik sa homepage">Back to homepage</a>
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
            <span aria-current="page">Farmer Registration</span>
        </nav>
        <h1 class="rg-hero-title">Farmer Registration</h1>
        <p class="rg-hero-sub">Aplikasyon sa Pagpamiembro — BFIA</p>
    </div>
</section>

<main class="rg rg-public" id="regMain" tabindex="-1" data-register-page data-step="1">
    <div class="container">
        @if(session('success'))
        {{-- Shown after FarmerRegistrationController::register() saves the application. --}}
        <div class="rg-card rg-done" role="status">
            <span class="rg-done-icon"><i class="fas fa-check" aria-hidden="true"></i></span>
            <h2 class="rg-done-title" data-en="Registration submitted" data-kry="Napadala na ang aplikasyon">Registration submitted</h2>
            <p class="rg-done-text" data-en="Thank you! BFIA will review your application. You will get an email if you gave one; you can also ask your collector or the BFIA office."
               data-kry="Salamat! Rebyuhon sang BFIA ang imo aplikasyon. Makabaton ka sang email kon naghatag ka; puwede ka man magpamangkot sa imo collector ukon sa opisina sang BFIA.">
                Thank you! BFIA will review your application. You will get an email if you gave one; you can also ask your collector or the BFIA office.
            </p>
            <div class="rg-done-actions">
                <a href="{{ route('home') }}#search-section" class="rg-btn rg-btn-primary"><i class="fas fa-search" aria-hidden="true"></i> <span data-en="Check my status" data-kry="Tan-awa ang akon status">Check my status</span></a>
                <a href="{{ route('home') }}" class="rg-btn rg-btn-secondary"><span data-en="Back to homepage" data-kry="Balik sa homepage">Back to homepage</span></a>
            </div>
        </div>
        @else
        <div class="rg-layout">
            <div class="rg-main">
                @include('partials.registration.form', ['role' => 'public', 'action' => route('farmer.register')])
            </div>
            @include('partials.registration.aside-public')
        </div>
        @endif
    </div>
</main>

@include('public.partials.footer')

<script src="@asset('js/public.js')"></script>
<script src="@asset('js/shared/print.js')"></script>
<script src="@asset('js/shared/register-form.js')"></script>
<script src="@asset('js/shared/submit-once.js')"></script>
<script src="@asset('js/shared/datepicker.js')"></script>
<script src="@asset('js/shared/keyboard.js')"></script>
</body>
</html>
