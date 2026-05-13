<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#16a34a">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'NIA Farmer Portal')</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/farmer/farmer.css') }}">
    <link rel="stylesheet" href="{{ asset('css/farmer/farmer-desktop.css') }}">
    @yield('styles')
</head>
<body class="app-page">

{{-- ── AJAX Progress Bar ── --}}
<div id="farmerNavBar"></div>

{{-- ══════════════════════════════════════════
     DESKTOP SIDEBAR — visible only on ≥900px
     ══════════════════════════════════════════ --}}
<aside class="farmer-sidebar" id="farmerSidebar">
    <div class="fsd-header">
        <img src="{{ asset('images/nia-logo.png') }}" alt="NIA" class="fsd-logo">
        <div class="fsd-title">NIA Portal</div>
        <div class="fsd-sub">Farmer Panel</div>
    </div>
    <nav class="fsd-nav" id="farmerSidebarNav">
        <a href="{{ route('farmer.dashboard') }}"
           class="fsd-item {{ request()->routeIs('farmer.dashboard') ? 'active' : '' }}">
            <i class="fas fa-home"></i><span>Dashboard</span>
        </a>
        <a href="{{ route('farmer.contributions.index') }}"
           class="fsd-item {{ request()->routeIs('farmer.contributions*') ? 'active' : '' }}">
            <i class="fas fa-coins"></i><span>My Payments</span>
        </a>
        <a href="{{ route('farmer.notifications.index') }}"
           class="fsd-item {{ request()->routeIs('farmer.notifications*') ? 'active' : '' }}">
            <i class="fas fa-bell"></i><span>Notifications</span>
        </a>
        <a href="{{ route('farmer.profile.index') }}"
           class="fsd-item {{ request()->routeIs('farmer.profile*') ? 'active' : '' }}">
            <i class="fas fa-user-circle"></i><span>My Profile</span>
        </a>
    </nav>
    <div class="fsd-footer">
        <a href="{{ route('farmer.logout') }}" class="fsd-item danger">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</aside>

{{-- ══════════════════════════════════════════
     MAIN CONTENT WRAPPER
     ══════════════════════════════════════════ --}}
<div class="farmer-wrap" id="farmerWrap">

    {{-- MOBILE TOP BAR (hidden on desktop) --}}
    <header class="app-topbar" id="farmerTopbar">
        <div class="app-topbar-left">
            <img src="{{ asset('images/nia-logo.png') }}" alt="NIA" class="app-logo-sm">
            <span class="app-brand-name">NIA Portal</span>
        </div>
        <div class="app-topbar-right">
            <div class="app-user-avatar" onclick="toggleUserMenu()" id="farmerAvatarBtn">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-dropdown" id="userDropdown">
                <a href="{{ route('farmer.profile.index') }}"><i class="fas fa-user-circle"></i> My Profile</a>
                <a href="{{ route('farmer.logout') }}" style="color:#dc2626;"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </header>

    {{-- DESKTOP TOP BAR (hidden on mobile) --}}
    <div class="farmer-deskbar" id="farmerDeskbar">
        <div class="farmer-deskbar-title" id="farmerPageTitle">
            @yield('page_title', 'Dashboard')
        </div>
        <div class="farmer-deskbar-right">
            <span class="farmer-deskbar-user">
                <i class="fas fa-user-circle" style="color:#16a34a;font-size:18px;"></i>
                {{ session('farmer_name', 'Farmer') }}
            </span>
            <a href="{{ route('farmer.logout') }}" class="farmer-deskbar-logout">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>

    {{-- PAGE CONTENT (swapped by AJAX) --}}
    <main class="farmer-content" id="farmerContent">
        @yield('content')
    </main>

</div>{{-- /farmer-wrap --}}

{{-- MOBILE BOTTOM NAV — 4 items, NO logout --}}
<nav class="bottom-nav" id="farmerBottomNav">
    <a href="{{ route('farmer.dashboard') }}"
       class="bnav-item {{ request()->routeIs('farmer.dashboard') ? 'active' : '' }}">
        <i class="fas fa-home"></i><span>Home</span>
    </a>
    <a href="{{ route('farmer.contributions.index') }}"
       class="bnav-item {{ request()->routeIs('farmer.contributions*') ? 'active' : '' }}">
        <i class="fas fa-coins"></i><span>Payments</span>
    </a>
    <a href="{{ route('farmer.notifications.index') }}"
       class="bnav-item {{ request()->routeIs('farmer.notifications*') ? 'active' : '' }}">
        <i class="fas fa-bell"></i><span>Alerts</span>
    </a>
    <a href="{{ route('farmer.profile.index') }}"
       class="bnav-item {{ request()->routeIs('farmer.profile*') ? 'active' : '' }}">
        <i class="fas fa-user"></i><span>Profile</span>
    </a>
</nav>

{{-- Receipt Modal --}}
<div class="modal-overlay" id="receiptModal" onclick="if(event.target===this)closeReceipt()">
    <div class="receipt-card"><div id="receiptContent"></div></div>
</div>

<script src="{{ asset('js/farmer/farmer.js') }}"></script>
<script src="{{ asset('js/farmer/navigate.js') }}"></script>
@yield('scripts')

</body>
</html>