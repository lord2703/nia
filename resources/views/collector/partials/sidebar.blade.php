<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA Logo" class="sidebar-logo">
        <h2 class="sidebar-title">BFIA Portal</h2>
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

        <a href="{{ route('logout') }}" class="nav-item danger" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </nav>
</aside>