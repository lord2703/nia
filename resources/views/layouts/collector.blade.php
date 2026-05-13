<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <input type="hidden" id="sessionRole" value="collector">
    <title>@yield('title', 'NIA Portal') | NIA Portal</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    {{--
        FIX: Load ALL page CSS files upfront in the layout.
        This way AJAX navigation never needs to inject/remove <link> tags —
        all styles are always present regardless of which page is active.
        The small overhead (~6 CSS files) is negligible.
    --}}
    <link rel="stylesheet" href="{{ asset('css/collector/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/contributions.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/farmers.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/overdue.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/profile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/receipts.css') }}">
    <link rel="stylesheet" href="{{ asset('css/collector/record.css') }}">

    {{--
        @yield('styles') is kept ONLY for truly page-specific inline <style> blocks
        (the small <style> snippets inside some blade files like pagination styles).
        It no longer loads <link> tags — those are all above.
    --}}
    @yield('styles')
</head>
<body>
<div class="collector-bg"></div>
<div class="collector-overlay"></div>

<button class="mobile-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
    <i class="fas fa-bars"></i>
</button>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="{{ asset('images/nia-logo.png') }}" alt="NIA Logo" class="sidebar-logo">
        <h2 class="sidebar-title">NIA Portal</h2>
        <div class="sidebar-subtitle">Collector Panel</div>
    </div>
    <nav class="sidebar-nav" aria-label="Main navigation">
        <div class="nav-section-label">Main</div>
        <a href="{{ route('collector.dashboard') }}"
           class="nav-item {{ request()->routeIs('collector.dashboard') ? 'active' : '' }}">
            <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
        <a href="{{ route('collector.record.index') }}"
           class="nav-item {{ request()->routeIs('collector.record*') ? 'active' : '' }}">
            <i class="fas fa-plus-circle"></i><span>Record Payment</span>
        </a>
        <a href="{{ route('collector.contributions.index') }}"
           class="nav-item {{ request()->routeIs('collector.contributions*') ? 'active' : '' }}">
            <i class="fas fa-coins"></i><span>Contributions</span>
        </a>
        <a href="{{ route('collector.overdue.index') }}"
           class="nav-item {{ request()->routeIs('collector.overdue*') ? 'active' : '' }}">
            <i class="fas fa-exclamation-circle"></i><span>Overdue</span>
        </a>
        <a href="{{ route('collector.receipts.index') }}"
           class="nav-item {{ request()->routeIs('collector.receipts*') ? 'active' : '' }}">
            <i class="fas fa-receipt"></i><span>Receipts</span>
        </a>

        <div class="nav-section-label">Farmers</div>
        <a href="{{ route('collector.farmers.index') }}"
           class="nav-item {{ request()->routeIs('collector.farmers*') ? 'active' : '' }}">
            <i class="fas fa-users"></i><span>Farmers</span>
        </a>

        <div class="nav-section-label">Account</div>
        <a href="{{ route('collector.profile.index') }}"
           class="nav-item {{ request()->routeIs('collector.profile*') ? 'active' : '' }}">
            <i class="fas fa-user-circle"></i><span>Profile</span>
        </a>

        <a href="{{ route('logout') }}" class="nav-item danger">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </nav>
</aside>

<main class="main-content" id="mainContent">
    <header class="top-bar">
        <div class="topbar-left">
            <div class="page-title">@yield('page_title', 'Collector Panel')</div>
        </div>
        <div class="topbar-right">
            {{-- Notification Bell --}}
            <div class="notif-bell-wrap" id="notifBell">
                <i class="fas fa-bell"></i>
                <span class="notif-badge" id="notifCount" style="display:none;">0</span>
                <div class="notif-dropdown" id="notifDropdown">
                    <div class="notif-drop-head">
                        <h4><i class="fas fa-bell"></i> Notifications</h4>
                        <span onclick="adminMarkAllRead()">Mark all read</span>
                    </div>
                    <div class="notif-list" id="notifList">
                        <div class="notif-empty">
                            <i class="fas fa-spinner fa-spin"></i>
                            <p>Loading...</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- User Menu --}}
            <div class="topbar-user" id="topbarUser">
                <div class="topbar-user-avatar"><i class="fas fa-user"></i></div>
                <div>
                    <div class="topbar-user-name">{{ Str::limit(session('admin_name', 'Collector'), 16) }}</div>
                    <div class="topbar-user-role">Collector</div>
                </div>
                <i class="fas fa-chevron-down"></i>
                <div class="topbar-dropdown">
                    <a href="{{ route('collector.profile.index') }}">
                        <i class="fas fa-user-circle"></i> Profile
                    </a>
                    <div class="divider"></div>
                    <a href="{{ route('logout') }}" class="danger">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="page-body">
        @yield('content')
    </div>
</main>

{{--
    FIX: All page JS loaded once in layout — functions are always available.
    No need to re-inject scripts on AJAX navigation.
--}}
<script src="{{ asset('js/collector/contribution.js') }}"></script>
<script src="{{ asset('js/collector/farmers.js') }}"></script>
<script src="{{ asset('js/collector/overdue.js') }}"></script>
<script src="{{ asset('js/collector/receipts.js') }}"></script>
<script src="{{ asset('js/collector/record.js') }}"></script>
<script src="{{ asset('js/collector/notification.js') }}"></script>
<script src="{{ asset('js/collector/navigate.js') }}"></script>

<script>
// Mobile sidebar toggle
document.getElementById('mobileMenuToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('active');
});

// Topbar user dropdown toggle
document.getElementById('topbarUser')?.addEventListener('click', function (e) {
    e.stopPropagation();
    this.classList.toggle('open');
});
document.addEventListener('click', function () {
    document.getElementById('topbarUser')?.classList.remove('open');
});
</script>

@yield('scripts')
</body>
</html>