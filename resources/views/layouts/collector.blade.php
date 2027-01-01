<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @include('partials.theme-boot')
    <title>@yield('title', 'BFIA Portal') | BFIA Portal</title>

    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="@asset('css/fonts/inter.css')">

    {{-- Every collector page stylesheet is loaded here so navigate.js can swap .page-body without touching <head>. --}}
    <link rel="stylesheet" href="@asset('css/collector/base.css')">
    <link rel="stylesheet" href="@asset('css/collector/contributions.css')">
    <link rel="stylesheet" href="@asset('css/collector/farmers.css')">
    <link rel="stylesheet" href="@asset('css/collector/overdue.css')">
    <link rel="stylesheet" href="@asset('css/collector/profile.css')">
    <link rel="stylesheet" href="@asset('css/collector/receipts.css')">
    <link rel="stylesheet" href="@asset('css/collector/record.css')">
    <link rel="stylesheet" href="@asset('css/shared/shell.css')">
    <link rel="stylesheet" href="@asset('css/shared/dark.css')">
    <link rel="stylesheet" href="@asset('css/shared/skeleton.css')">
    <link rel="stylesheet" href="@asset('css/shared/datepicker.css')">
    <link rel="stylesheet" href="@asset('css/shared/filter-menu.css')">
    <script src="@asset('js/shared/skeleton.js')"></script>
    @if (session('login_welcome'))
        <link rel="stylesheet" href="@asset('css/shared/login-welcome.css')">
        <script src="@asset('js/shared/login-welcome.js')"></script>
    @endif
</head>
<body data-role="collector" data-base-url="{{ url('/') }}" data-notif-url="{{ url('collector/ajax') }}" data-nav-target=".page-body">
@include('partials.login-welcome')
<a href="#mainContent" class="skip-link">Skip to main content</a>
<div class="app-bg"></div>
<div class="app-overlay"></div>

<button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
    <i class="fas fa-bars"></i>
</button>

@include('collector.partials.sidebar')

{{-- Submitted by the Logout links in the sidebar and topbar (POST, so other sites can't sign users out). --}}
<form id="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none;">@csrf</form>

<main class="main-content" id="mainContent" tabindex="-1">
    @include('partials.topbar', ['role' => 'Collector', 'links' => [
        [route('collector.profile.index'), 'fa-user-circle', 'Profile'],
    ]])

    <div class="page-body">
        <script>Skeleton.boot();</script>
        @yield('content')
    </div>
</main>

{{-- Every collector page script is loaded here; each one re-initialises on the "page:loaded" event from navigate.js. --}}
<script src="@asset('js/collector/contribution.js')"></script>
<script src="@asset('js/collector/farmers.js')"></script>
<script src="@asset('js/collector/overdue.js')"></script>
<script src="@asset('js/collector/receipts.js')"></script>
<script src="@asset('js/collector/record.js')"></script>
<script src="@asset('js/shared/print.js')"></script>
<script src="@asset('js/shared/register-form.js')"></script>
<script src="@asset('js/shared/notification.js')"></script>
<script src="@asset('js/shared/submit-once.js')"></script>
<script src="@asset('js/shared/datepicker.js')"></script>
<script src="@asset('js/shared/filter-menu.js')"></script>
<script src="@asset('js/shared/live-search.js')"></script>
<script src="@asset('js/shared/keyboard.js')"></script>
<script src="@asset('js/shared/navigate.js')"></script>
<script src="@asset('js/shared/shell.js')"></script>
<script src="@asset('js/collector/layout.js')"></script>
</body>
</html>
