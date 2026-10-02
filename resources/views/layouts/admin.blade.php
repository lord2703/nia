<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Applies the dark mode saved by settings.js before the page paints. --}}
    <script>(function () { try { if (localStorage.getItem('darkMode') === 'enabled') document.documentElement.classList.add('dark-mode'); } catch (e) {} })();</script>
    <title>@yield('title', 'BFIA Portal') | BFIA Portal</title>
    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="@asset('css/admin/dashboard.css')">
</head>
<body data-role="admin" data-base-url="{{ url('/') }}" data-notif-url="{{ url('admin/ajax') }}" data-nav-target=".main-content">
<div class="dashboard-background"></div>
<button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
    <i class="fas fa-bars"></i>
</button>

@include('admin.partials.sidebar')

{{-- Submitted by the Logout links in the sidebar and topbar (POST, so other sites can't sign users out). --}}
<form id="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none;">@csrf</form>

<main class="main-content">
    @include('admin.partials.topbar')

    @yield('content')
</main>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

{{-- Every admin page script is loaded here; each one re-initialises on the "page:loaded" event from navigate.js. --}}
<script src="@asset('js/admin/dashboard.js')"></script>
<script src="@asset('js/admin/farmers.js')"></script>
<script src="@asset('js/admin/contributions.js')"></script>
<script src="@asset('js/admin/audit.js')"></script>
<script src="@asset('js/admin/reports.js')"></script>
<script src="@asset('js/admin/users.js')"></script>
<script src="@asset('js/admin/settings.js')"></script>

<script src="@asset('js/shared/notification.js')"></script>
<script src="@asset('js/shared/navigate.js')"></script>

<script>
document.getElementById('mobileMenuToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('active');
});
</script>
</body>
</html>
