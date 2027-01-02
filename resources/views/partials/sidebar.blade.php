{{-- The sidebar of both portals. Given by admin/partials/sidebar and collector/partials/sidebar:
     $panel  = the line under the portal name
     $groups = heading => list of [route name, route pattern that highlights it, icon, label, optional count badge] --}}
<aside class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA Logo" class="sidebar-logo">
        <div>
            <h2 class="sidebar-title">BFIA Portal</h2>
            <div class="sidebar-subtitle">{{ $panel }}</div>
        </div>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
        @foreach ($groups as $heading => $items)
            <div class="nav-section-label">{{ $heading }}</div>
            @foreach ($items as $item)
                <a href="{{ route($item[0]) }}" class="nav-item {{ request()->routeIs($item[1]) ? 'active' : '' }}">
                    <i class="fas {{ $item[2] }}" aria-hidden="true"></i><span>{{ $item[3] }}</span>
                    @if (!empty($item[4]))
                        <span class="nav-badge">{{ $item[4] }}</span>
                    @endif
                </a>
            @endforeach
        @endforeach
    </nav>

    {{-- Outside the scrolling list, so Logout is always visible at the bottom. --}}
    <div class="sidebar-footer">
        <a href="{{ route('logout') }}" class="sidebar-logout" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();">
            <i class="fas fa-sign-out-alt" aria-hidden="true"></i><span>Logout</span>
        </a>
    </div>
</aside>
