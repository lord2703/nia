<header class="top-bar">
    <h1 class="page-title">@yield('page_title', 'BFIA Portal')</h1>
    <div class="user-section">
        @include('partials.topbar-search', ['searchUrl' => route('admin.search')])
        <div class="notif-bell-wrap" id="notifBellAdmin">
            <button type="button" class="notif-bell-btn" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-bell" aria-hidden="true"></i>
                <span class="notif-badge" id="adminNotifCount" style="display:none;">0</span>
            </button>
            <div class="notif-dropdown">
                <div class="notif-drop-head">
                    <h4><i class="fas fa-bell"></i> Notifications</h4>
                    <div class="notif-head-actions">
                        <span role="button" tabindex="0" onclick="deleteAllNotifs()" style="color:#b42a1d;"><i class="fas fa-trash-alt"></i> Delete all</span>
                        <span role="button" tabindex="0" onclick="adminMarkAllRead()">Mark all read</span>
                    </div>
                </div>
                <div id="notifDeleteBar">
                    <span><span id="notifSelCount">0</span> selected</span>
                    <button onclick="deleteSelectedNotifs()"><i class="fas fa-trash"></i> Delete</button>
                </div>
                <div class="notif-list" id="adminNotifList">
                    <div class="notif-empty"><span class="notif-empty-icon"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i></span><p class="notif-empty-title">Loading…</p></div>
                </div>
            </div>
        </div>
        <div class="user-menu" role="button" tabindex="0" aria-label="Account menu" aria-haspopup="true">
            <i class="fas fa-user-circle"></i>
            <i class="fas fa-chevron-down" style="font-size:12px;"></i>
            <div class="dropdown-menu">
                <a href="{{ route('admin.profile.index') }}"><i class="fas fa-user"></i> Profile</a>
                <a href="{{ route('admin.settings.index') }}"><i class="fas fa-cog"></i> Settings</a>
                <a href="{{ route('logout') }}" style="color:#b42a1d;" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</header>