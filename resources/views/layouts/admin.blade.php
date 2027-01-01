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
    <link rel="stylesheet" href="@asset('css/admin/dashboard.css')">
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
<body data-role="admin" data-base-url="{{ url('/') }}" data-notif-url="{{ url('admin/ajax') }}" data-nav-target=".page-body">
@include('partials.login-welcome')
<a href="#main" class="skip-link">Skip to main content</a>
<div class="app-bg"></div>
<div class="app-overlay"></div>

<button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
    <i class="fas fa-bars"></i>
</button>

@include('admin.partials.sidebar')

{{-- Submitted by the Logout links in the sidebar and topbar (POST, so other sites can't sign users out). --}}
<form id="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none;">@csrf</form>

<main class="main-content" id="main" tabindex="-1">
    @include('partials.topbar', ['role' => ucwords(str_replace('_', ' ', session('admin_role', 'admin'))), 'links' => [
        [route('admin.profile.index'), 'fa-user-circle', 'Profile'],
        [route('admin.settings.index'), 'fa-cog', 'Settings'],
    ]])

    <div class="page-body">
        <script>Skeleton.boot();</script>
        @yield('content')
    </div>
</main>

{{-- integrity: the browser refuses the file if the CDN copy was ever changed. --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"
        integrity="sha512-SIMGYRUjwY8+gKg7nn9EItdD8LCADSDfJNutF9TPrvEo86sQmFMh6MyralfIyhADlajSxqc7G0gs7+MwWF/ogQ==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>

{{-- Every admin page script is loaded here; each one re-initialises on the "page:loaded" event from navigate.js. --}}
<script src="@asset('js/admin/dashboard.js')"></script>
<script src="@asset('js/admin/farmers.js')"></script>
<script src="@asset('js/admin/contributions.js')"></script>
<script src="@asset('js/admin/audit.js')"></script>
<script src="@asset('js/admin/reports.js')"></script>
<script src="@asset('js/admin/users.js')"></script>
<script src="@asset('js/admin/settings.js')"></script>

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
</body>
</html>
