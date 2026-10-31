<header class="top-bar">
        <div class="topbar-left">
            <div class="page-title">@yield('page_title', 'Collector Panel')</div>
        </div>
        <div class="topbar-right">
            @include('partials.topbar-search', ['searchUrl' => route('collector.search')])

            {{-- Notification Bell --}}
            <div class="notif-bell-wrap" id="notifBell">
                <button type="button" class="notif-bell-btn" aria-label="Notifications" aria-haspopup="true" aria-expanded="false">
                    <i class="fas fa-bell" aria-hidden="true"></i>
                    <span class="notif-badge" id="notifCount" style="display:none;">0</span>
                </button>
                <div class="notif-dropdown" id="notifDropdown">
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
                    <div class="notif-list" id="notifList">
                        <div class="notif-empty">
                            <span class="notif-empty-icon"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i></span>
                            <p class="notif-empty-title">Loading…</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- User Menu --}}
            <div class="topbar-user" id="topbarUser" role="button" tabindex="0" aria-label="Account menu" aria-haspopup="true">
                <div class="topbar-user-avatar"><i class="fas fa-user"></i></div>
                <div class="topbar-user-text">
                    <div class="topbar-user-name">{{ Str::limit(session('admin_name', 'Collector'), 16) }}</div>
                    <div class="topbar-user-role">Collector</div>
                </div>
                <i class="fas fa-chevron-down"></i>
                <div class="topbar-dropdown">
                    <a href="{{ route('collector.profile.index') }}">
                        <i class="fas fa-user-circle"></i> Profile
                    </a>
                    <div class="divider"></div>
                    <a href="{{ route('logout') }}" class="danger" data-logout onclick="event.preventDefault(); document.getElementById('logoutForm').submit();">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </header>