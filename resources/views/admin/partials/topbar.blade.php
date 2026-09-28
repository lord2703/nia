<header class="top-bar">
    <h1 class="page-title">@yield('page_title', 'BFIA Portal')</h1>
    <div class="user-section">
        <div class="notif-bell-wrap" id="notifBellAdmin">
            <i class="fas fa-bell"></i>
            <span class="notif-badge" id="adminNotifCount" style="display:none;">0</span>
            <div class="notif-dropdown">
                <div class="notif-drop-head">
                    <h4><i class="fas fa-bell"></i> Notifications</h4>
                    <div style="display:flex;align-items:center;gap:12px;">
                        <span onclick="deleteAllNotifs()" style="color:#e74c3c;"><i class="fas fa-trash-alt"></i> Delete all</span>
                        <span onclick="adminMarkAllRead()">Mark all read</span>
                    </div>
                </div>
                <div id="notifDeleteBar">
                    <span><span id="notifSelCount">0</span> selected</span>
                    <button onclick="deleteSelectedNotifs()"><i class="fas fa-trash"></i> Delete</button>
                </div>
                <div class="notif-list" id="adminNotifList">
                    <div class="notif-empty"><i class="fas fa-spinner fa-spin"></i><p>Loading...</p></div>
                </div>
            </div>
        </div>
        <div class="user-menu">
            <i class="fas fa-user-circle"></i>
            <i class="fas fa-chevron-down" style="font-size:12px;"></i>
            <div class="dropdown-menu">
                <a href="{{ route('admin.profile.index') }}"><i class="fas fa-user"></i> Profile</a>
                <a href="{{ route('admin.settings.index') }}"><i class="fas fa-cog"></i> Settings</a>
                <a href="{{ route('logout') }}" style="color:#e74c3c;" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</header>