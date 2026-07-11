<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <input type="hidden" id="sessionRole" value="{{ session('admin_role', 'admin') }}">
    <script>(function(){ if(localStorage.getItem('darkMode')==='enabled') document.documentElement.classList.add('dark-mode'); })()</script>
    <title>@yield('title', 'BFIA Portal') | BFIA Portal</title>
    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
</head>
<body>
<div class="dashboard-background"></div>
<button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
    <i class="fas fa-bars"></i>
</button>

@include('admin.partials.sidebar')

<main class="main-content">
    @include('admin.partials.topbar')

    @yield('content')
</main>

{{-- ── SCRIPTS ── --}}
{{-- Chart.js: loaded globally so dashboard charts always work --}}
<script src="{{ asset('css/fontawesome/js/all.min.js') }}" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

{{-- Page-specific JS: loaded globally so functions survive AJAX navigation --}}
<script src="{{ asset('js/admin/dashboard.js') }}"></script>
<script src="{{ asset('js/admin/farmers.js') }}"></script>
<script src="{{ asset('js/admin/contributions.js') }}"></script>
<script src="{{ asset('js/admin/audit.js') }}"></script>
<script src="{{ asset('js/admin/reports.js') }}"></script>
<script src="{{ asset('js/admin/users.js') }}"></script>
<script src="{{ asset('js/admin/settings.js') }}"></script>
<script src="{{ asset('js/admin/nia-registration-form.js') }}"></script>

{{-- Core: notifications + AJAX navigation --}}
<script src="{{ asset('js/admin/notification.js') }}"></script>
<script src="{{ asset('js/admin/navigate.js') }}"></script>

<script>
document.getElementById('mobileMenuToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('active');
});
</script>

{{-- Blade-level inline scripts (data passing, page-init) --}}
@yield('scripts')
</body>
</html>