<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA Logo" class="sidebar-logo">
        <h2 class="sidebar-title">BFIA Portal</h2>
        <div class="sidebar-subtitle">Admin Panel</div>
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
                <span class="nav-badge">{{ $pending_reg_count }}</span>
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

        <div class="nav-section-label">Account</div>
        <a href="{{ route('admin.profile.index') }}"
           class="nav-item {{ request()->routeIs('admin.profile*') ? 'active' : '' }}">
            <i class="fas fa-user-circle"></i><span>Profile</span>
        </a>
        <a href="{{ route('logout') }}" class="nav-item danger" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </nav>
</aside>
