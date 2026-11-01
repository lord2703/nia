<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="logo-container">
            <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA Logo" class="sidebar-logo">
        </div>
        <h2 class="sidebar-title">BFIA Portal</h2>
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
            <i class="fas fa-chevron-right" style="color:rgba(255,255,255,0.75);font-size:11px;"></i>
        </a>
        <a href="{{ route('logout') }}" class="nav-item-logout" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</aside>