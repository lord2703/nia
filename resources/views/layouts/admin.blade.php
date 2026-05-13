<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <input type="hidden" id="sessionRole" value="{{ session('admin_role', 'admin') }}">
    <script>(function(){ if(localStorage.getItem('darkMode')==='enabled') document.documentElement.classList.add('dark-mode'); })()</script>
    <title>@yield('title', 'NIA Portal') | NIA Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin/dashboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin/shared.css') }}">
    <style>
        .sidebar { display:flex; flex-direction:column; overflow:hidden; }
        .sidebar-nav { flex:1; overflow:hidden; padding:10px 0; }
        .sidebar-footer { flex-shrink:0; padding:12px 14px 16px; border-top:1px solid rgba(255,255,255,0.10); }
        .nav-item { padding:11px 22px; font-size:14px; gap:12px; }
        .nav-item i { font-size:16px; }
        .nav-section-label { padding:10px 22px 3px; font-size:9.5px; }
        .sidebar-header { padding:18px 16px 14px; flex-shrink:0; }
        .logo-container { width:56px; height:56px; margin-bottom:10px; }
        .sidebar-title { font-size:17px; }
        .sidebar-role-badge { font-size:10px; padding:3px 10px; margin-top:4px; }
        .sidebar-user-strip { padding:8px 10px; margin-bottom:6px; }
        .sidebar-user-avatar { width:32px; height:32px; font-size:13px; }
        .sidebar-user-name { font-size:12px; }
        .sidebar-user-role { font-size:10px; }
        .nav-item-logout { padding:8px 12px; font-size:12px; }
        .stat-label { color:#4a5568; font-weight:600; }
        .stat-change { color:#4a5568; }
        .stat-change.positive { color:#27ae60; }
        .stat-change.negative { color:#e74c3c; }
        .card-title { color:#1a3c5e; font-weight:700; }
        #mainChart { width:100% !important; }
        .chart-container { height:320px; position:relative; }
    </style>
</head>
<body>
<div class="dashboard-background"></div>
<button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
    <i class="fas fa-bars"></i>
</button>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-container">
            <img src="{{ asset('images/nia-logo.png') }}" alt="NIA Logo" class="sidebar-logo">
        </div>
        <h2 class="sidebar-title">NIA Portal</h2>
        <div class="sidebar-role-badge"><i class="fas fa-shield-alt"></i> Admin Panel</div>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
        <div class="nav-section-label">Main</div>
        <a href="{{ route('admin.dashboard') }}"
           class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
        <a href="{{ route('admin.farmers.index') }}"
           class="nav-item {{ request()->routeIs('admin.farmers*') ? 'active' : '' }}">
            <i class="fas fa-users"></i><span>Farmers</span>
            @if(isset($pending_reg_count) && $pending_reg_count > 0)
                <span class="nav-badge-red">{{ $pending_reg_count }}</span>
            @endif
        </a>
        <a href="{{ route('admin.contributions.index') }}"
           class="nav-item {{ request()->routeIs('admin.contributions*') ? 'active' : '' }}">
            <i class="fas fa-coins"></i><span>Contributions</span>
        </a>
        <a href="{{ route('admin.reports.index') }}"
           class="nav-item {{ request()->routeIs('admin.reports*') ? 'active' : '' }}">
            <i class="fas fa-file-alt"></i><span>Reports</span>
        </a>

        <div class="nav-section-label">System</div>
        <a href="{{ route('admin.audit.index') }}"
           class="nav-item {{ request()->routeIs('admin.audit*') ? 'active' : '' }}">
            <i class="fas fa-clipboard-list"></i><span>Audit Trail</span>
        </a>
        <a href="{{ route('admin.users.index') }}"
           class="nav-item {{ request()->routeIs('admin.users*') ? 'active' : '' }}">
            <i class="fas fa-user-cog"></i><span>Users</span>
        </a>
        <a href="{{ route('admin.settings.index') }}"
           class="nav-item {{ request()->routeIs('admin.settings*') ? 'active' : '' }}">
            <i class="fas fa-cog"></i><span>Settings</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <a href="{{ route('admin.profile.index') }}" class="sidebar-user-strip"
           style="text-decoration:none;display:flex;align-items:center;gap:10px;
                  background:rgba(255,255,255,0.07);border-radius:10px;
                  border:1px solid rgba(255,255,255,0.10);margin-bottom:8px;padding:9px 11px;">
            <div class="sidebar-user-avatar">
                {{ strtoupper(substr(session('admin_name', 'A'), 0, 1)) }}
            </div>
            <div class="sidebar-user-info" style="flex:1;min-width:0;">
                <div class="sidebar-user-name">{{ Str::limit(session('admin_name', 'Admin'), 16) }}</div>
                <div class="sidebar-user-role">{{ ucfirst(session('admin_role', 'admin')) }}</div>
            </div>
            <i class="fas fa-chevron-right" style="color:rgba(255,255,255,0.30);font-size:11px;"></i>
        </a>
        <a href="{{ route('logout') }}" class="nav-item-logout">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</aside>

<main class="main-content">
    <header class="top-bar">
        <h1 class="page-title">@yield('page_title', 'NIA Portal')</h1>
        <div class="user-section">
            <div class="notif-bell-wrap" id="notifBellAdmin">
                <i class="fas fa-bell"></i>
                <span class="notif-badge" id="adminNotifCount" style="display:none;">0</span>
                <div class="notif-dropdown">
                    <div class="notif-drop-head">
                        <h4><i class="fas fa-bell"></i> Notifications</h4>
                        <span onclick="adminMarkAllRead()">Mark all read</span>
                    </div>
                    <div class="notif-list" id="adminNotifList">
                        <div class="notif-empty"><i class="fas fa-spinner fa-spin"></i><p>Loading...</p></div>
                    </div>
                    <div class="notif-drop-foot">
                        <a href="{{ route('admin.farmers.index') }}?tab=pending">View Pending Registrations</a>
                    </div>
                </div>
            </div>
            <div class="user-menu">
                <i class="fas fa-user-circle"></i>
                <i class="fas fa-chevron-down" style="font-size:12px;"></i>
                <div class="dropdown-menu">
                    <a href="{{ route('admin.profile.index') }}"><i class="fas fa-user"></i> Profile</a>
                    <a href="{{ route('admin.settings.index') }}"><i class="fas fa-cog"></i> Settings</a>
                    <a href="{{ route('logout') }}" style="color:#e74c3c;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
        </div>
    </header>

    @yield('content')
</main>

{{-- ── SCRIPTS ── --}}
{{-- Chart.js: loaded globally so dashboard charts always work --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/js/all.min.js" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>

{{-- Page-specific JS: loaded globally so functions survive AJAX navigation --}}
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
(function () {
    if (localStorage.getItem('darkMode') === 'enabled') {
        document.body.classList.add('dark-mode');
    }
})();
</script>

{{-- Blade-level inline scripts (data passing, page-init) --}}
@yield('scripts')
</body>
</html>