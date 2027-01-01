{{--
    Topbar of the admin and collector layouts: page title, light/dark switch (js/shared/shell.js),
    notification bell (js/shared/notification.js) and account menu.
    $role: label under the user's name. $links: [url, icon, label] rows of the account menu, above Logout.
--}}
<header class="top-bar">
    <h1 class="page-title">@yield('page_title', 'BFIA Portal')</h1>

    <div class="topbar-right">
        {{-- The label and aria-pressed are set by shell.js; the CSS shows the moon in light mode and the sun in dark mode. --}}
        <button type="button" class="topbar-btn theme-toggle" id="themeToggle" aria-label="Dark mode" aria-pressed="false" title="Switch to dark mode">
            <i class="fas fa-moon" aria-hidden="true"></i>
            <i class="fas fa-sun" aria-hidden="true"></i>
        </button>

        <div class="notif-bell-wrap" id="notifBell">
            <button type="button" class="topbar-btn notif-bell-btn" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-bell" aria-hidden="true"></i>
                <span class="notif-badge" id="notifCount" style="display:none;">0</span>
            </button>
            <div class="notif-dropdown">
                <div class="notif-drop-head">
                    <h4><i class="fas fa-bell"></i> Notifications</h4>
                    <div class="notif-head-actions">
                        <span class="danger" role="button" tabindex="0" onclick="deleteAllNotifs()"><i class="fas fa-trash-alt"></i> Delete all</span>
                        <span role="button" tabindex="0" onclick="adminMarkAllRead()">Mark all read</span>
                    </div>
                </div>
                <div id="notifDeleteBar">
                    <span><span id="notifSelCount">0</span> selected</span>
                    <button onclick="deleteSelectedNotifs()"><i class="fas fa-trash"></i> Delete</button>
                </div>
                <div class="notif-list" id="notifList">
                    @include('partials.skeleton-list', ['label' => 'Loading…'])
                </div>
            </div>
        </div>

        <div class="topbar-user" id="topbarUser" role="button" tabindex="0" aria-label="Account menu" aria-haspopup="true" aria-expanded="false">
            <div class="topbar-user-avatar"><i class="fas fa-user"></i></div>
            <div class="topbar-user-text">
                <div class="topbar-user-name">{{ Str::limit(session('admin_name', $role), 20) }}</div>
                <div class="topbar-user-role">{{ $role }}</div>
            </div>
            <i class="fas fa-chevron-down"></i>
            <div class="topbar-dropdown">
                @foreach($links as [$url, $icon, $label])
                <a href="{{ $url }}"><i class="fas {{ $icon }}"></i> {{ $label }}</a>
                @endforeach
                <div class="divider"></div>
                <a href="{{ route('logout') }}" class="danger" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>
</header>
