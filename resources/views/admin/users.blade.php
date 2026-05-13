@extends('layouts.admin')
@section('title', 'Users')
@section('page_title', 'User Management')

@section('styles')
{{-- intentionally empty - styles are inline below for AJAX nav compatibility --}}
@endsection

@section('content')
<style>
/* ── FIX: Tab panels — only one visible at a time ── */
.users-tab-pane { display: none !important; }
.users-tab-pane.active { display: block !important; }

/* ── Users page styles (inline so AJAX nav reloads them) ── */
.users-top-bar { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; background:rgba(255,255,255,0.97); border-radius:14px; box-shadow:0 4px 18px rgba(0,0,0,0.10); border:1px solid rgba(46,204,113,0.20); padding:12px 16px; margin-bottom:16px; }
.users-tabs-group { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
.utab-btn { display:inline-flex; align-items:center; gap:7px; padding:8px 16px; border-radius:20px; border:none; background:rgba(52,152,219,0.10); color:#2980b9; font-size:13px; font-weight:700; cursor:pointer; transition:all 0.2s; white-space:nowrap; font-family:inherit; }
.utab-btn:hover { filter:brightness(0.92); transform:translateY(-1px); }
.utab-btn.active { background:rgba(46,204,113,0.15); color:#27ae60; }
.utab-badge { background:#e74c3c; color:#fff; font-size:10px; font-weight:800; border-radius:10px; padding:1px 6px; min-width:18px; text-align:center; }
.utab-badge.orange { background:#f39c12; }
.btn-add-user-top { display:inline-flex; align-items:center; gap:8px; padding:10px 20px; background:linear-gradient(135deg,#2ecc71,#27ae60); color:#fff; border:none; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; box-shadow:0 4px 14px rgba(46,204,113,0.35); transition:transform 0.2s,opacity 0.2s; white-space:nowrap; font-family:inherit; }
.btn-add-user-top:hover { transform:translateY(-1px); opacity:0.92; }
.users-filter-bar { display:flex; align-items:center; gap:10px; margin-bottom:14px; flex-wrap:wrap; }
.users-search-box { display:flex; align-items:center; gap:8px; flex:1; min-width:200px; padding:10px 14px; background:#f8fafc; border:1.5px solid rgba(46,204,113,0.25); border-radius:10px; }
.users-search-box i { color:#7f8c8d; font-size:14px; flex-shrink:0; }
.users-search-box input { border:none; outline:none; font-size:14px; color:#2c3e50; background:transparent; width:100%; font-family:inherit; }
.role-chip-group { display:flex; gap:6px; flex-wrap:wrap; }
.role-chip { padding:6px 14px; border-radius:20px; border:1.5px solid rgba(0,0,0,0.10); background:#fff; color:#2c3e50; font-size:12px; font-weight:600; cursor:pointer; transition:all 0.2s; font-family:inherit; }
.role-chip.active, .role-chip:hover { background:linear-gradient(135deg,#2ecc71,#27ae60); color:#fff; border-color:transparent; }
.fac-card { background:#fff; border:1px solid rgba(0,0,0,0.07); border-radius:12px; padding:14px 18px; margin-bottom:10px; display:flex; align-items:center; gap:14px; box-shadow:0 2px 8px rgba(0,0,0,0.05); flex-wrap:wrap; }
.fac-avatar { width:42px; height:42px; border-radius:50%; background:linear-gradient(135deg,#2ecc71,#27ae60); color:#fff; font-size:18px; font-weight:800; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.fac-info { flex:1; min-width:0; }
.fac-name { font-size:14px; font-weight:700; color:#1e293b; }
.fac-meta { font-size:12px; color:#7f8c8d; margin-top:2px; }
.btn-create-account { padding:7px 16px; background:linear-gradient(135deg,#2ecc71,#27ae60); color:#fff; border:none; border-radius:8px; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px; transition:opacity 0.2s; white-space:nowrap; font-family:inherit; }
.btn-create-account:hover { opacity:0.9; }
.empty-tab-msg { text-align:center; padding:48px 24px; color:#94a3b8; }
.empty-tab-msg i { font-size:40px; opacity:0.3; display:block; margin-bottom:12px; }
.coll-areas-section { display:none; margin-top:14px; padding:14px; background:rgba(46,204,113,0.04); border:1px solid rgba(46,204,113,0.20); border-radius:10px; }
.coll-areas-title { font-size:12px; font-weight:700; color:#27ae60; margin-bottom:10px; text-transform:uppercase; letter-spacing:0.5px; }
.area-cb-grid { display:flex; flex-wrap:wrap; gap:8px; }
.area-cb-lbl { display:flex; align-items:center; gap:6px; padding:6px 12px; border-radius:20px; border:1.5px solid rgba(0,0,0,0.10); background:#fff; font-size:13px; font-weight:600; cursor:pointer; transition:all 0.2s; color:#2c3e50; }
.area-cb-lbl input[type="checkbox"] { accent-color:#27ae60; }
.area-cb-lbl.checked { background:rgba(46,204,113,0.12); border-color:rgba(46,204,113,0.40); color:#27ae60; }
.role-badge { display:inline-block; padding:3px 11px; border-radius:20px; font-size:12px; font-weight:700; }
.role-badge.admin     { background:rgba(10,77,140,0.10);  color:#0a4d8c; }
.role-badge.collector { background:rgba(46,204,113,0.12); color:#27ae60; }
.role-badge.farmer    { background:rgba(243,156,18,0.12); color:#e67e22; }
.status-badge { display:inline-block; padding:3px 11px; border-radius:20px; font-size:12px; font-weight:700; }
.status-badge.active    { background:rgba(46,204,113,0.12); color:#27ae60; }
.status-badge.inactive  { background:rgba(149,165,166,0.15); color:#7f8c8d; }
.status-badge.suspended { background:rgba(231,76,60,0.10);  color:#e74c3c; }
.action-buttons { display:flex; gap:6px; align-items:center; }
.btn-action { width:32px; height:32px; border:none; border-radius:8px; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; font-size:13px; transition:all 0.2s; }
.btn-view   { background:rgba(155,89,182,0.10); color:#9b59b6; }
.btn-edit   { background:rgba(52,152,219,0.10);  color:#3498db; }
.btn-delete { background:rgba(231,76,60,0.10);   color:#e74c3c; }
.btn-view:hover   { background:#9b59b6; color:#fff; }
.btn-edit:hover   { background:#3498db; color:#fff; }
.btn-delete:hover { background:#e74c3c; color:#fff; }
.table-card { background:rgba(255,255,255,0.98); border-radius:14px; box-shadow:0 4px 20px rgba(0,0,0,0.10); border:1px solid rgba(46,204,113,0.15); overflow:hidden; margin-bottom:20px; }
.table-container { overflow-x:auto; }
.data-table { width:100%; border-collapse:collapse; }
.data-table thead { background:linear-gradient(135deg,#0a4d8c,#1e5fa8); }
.data-table th { padding:14px 16px; text-align:left; color:#fff; font-weight:600; font-size:13px; letter-spacing:0.4px; white-space:nowrap; }
.data-table tbody tr { border-bottom:1px solid rgba(0,0,0,0.05); transition:background 0.2s; }
.data-table tbody tr:last-child { border-bottom:none; }
.data-table tbody tr:hover { background:rgba(46,204,113,0.04); }
.data-table td { padding:13px 16px; font-size:14px; color:#2c3e50; vertical-align:middle; }
.no-records { text-align:center; padding:48px 20px; color:#7f8c8d; font-size:14px; }
.modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,0.55); backdrop-filter:blur(4px); z-index:2000; display:none; align-items:center; justify-content:center; padding:20px; }
.modal-overlay.active { display:flex; }
.modal-content { background:#fff; border-radius:18px; width:100%; max-width:700px; max-height:88vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,0.25); overflow:hidden; }
.modal-content.modal-sm { max-width:460px; }
.modal-header { flex-shrink:0; display:flex; justify-content:space-between; align-items:center; padding:18px 24px; border-bottom:1px solid rgba(46,204,113,0.18); background:linear-gradient(135deg,rgba(10,77,140,0.04),rgba(46,204,113,0.05)); }
.modal-header h3 { font-size:17px; font-weight:700; color:#0a4d8c; display:flex; align-items:center; gap:9px; margin:0; }
.modal-header h3 i { color:#2ecc71; }
.btn-close { width:34px; height:34px; border:none; border-radius:8px; background:rgba(231,76,60,0.10); color:#e74c3c; font-size:14px; cursor:pointer; display:flex; align-items:center; justify-content:center; transition:all 0.2s; flex-shrink:0; }
.btn-close:hover { background:#e74c3c; color:#fff; transform:rotate(90deg); }
.modal-form, .modal-body { flex:1; overflow-y:auto; padding:22px 24px; }
.modal-footer { flex-shrink:0; display:flex; justify-content:flex-end; gap:10px; padding:14px 24px; border-top:1px solid rgba(0,0,0,0.07); background:rgba(248,250,252,0.80); }
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:14px; }
.form-group { display:flex; flex-direction:column; gap:6px; }
.form-group.full-width { grid-column:1/-1; }
.form-group label { font-size:11px; font-weight:700; color:#4a5568; text-transform:uppercase; letter-spacing:0.5px; }
.form-group input, .form-group select { padding:10px 13px; border:1.5px solid rgba(46,204,113,0.22); border-radius:9px; font-size:14px; color:#2c3e50; background:#fff; outline:none; font-family:inherit; transition:border-color 0.2s; }
.form-group input:focus, .form-group select:focus { border-color:rgba(46,204,113,0.60); box-shadow:0 0 0 3px rgba(46,204,113,0.10); }
.input-readonly { background:rgba(0,0,0,0.03)!important; color:#7f8c8d!important; cursor:not-allowed; }
.btn-submit { display:inline-flex; align-items:center; gap:7px; padding:10px 22px; background:linear-gradient(135deg,#2ecc71,#27ae60); color:#fff; border:none; border-radius:10px; font-size:14px; font-weight:700; cursor:pointer; box-shadow:0 4px 14px rgba(46,204,113,0.35); transition:transform 0.2s,opacity 0.2s; font-family:inherit; }
.btn-submit:hover { transform:translateY(-1px); opacity:0.92; }
.btn-cancel { display:inline-flex; align-items:center; gap:7px; padding:10px 20px; background:rgba(0,0,0,0.05); color:#4a5568; border:1px solid rgba(0,0,0,0.10); border-radius:10px; font-size:14px; font-weight:600; cursor:pointer; transition:background 0.2s; font-family:inherit; }
.btn-cancel:hover { background:rgba(0,0,0,0.09); }
.toast-success { position:fixed; top:80px; right:24px; background:#27ae60; color:#fff; padding:12px 20px; border-radius:8px; z-index:9999; font-weight:600; display:flex; align-items:center; gap:8px; box-shadow:0 4px 20px rgba(39,174,96,0.40); }
.toast-error   { position:fixed; top:80px; right:24px; background:#e74c3c; color:#fff; padding:12px 20px; border-radius:8px; z-index:9999; font-weight:600; display:flex; align-items:center; gap:8px; }
</style>

@if(request('msg'))
<div id="pageToast" class="toast-success">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['added'=>'User created successfully.','updated'=>'User updated successfully.','deleted'=>'User deleted.','farmer_account_created'=>'Portal account created for farmer.']; @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3500)</script>
@endif

@if(request('err'))
<div id="pageToast" class="toast-error">
    <i class="fas fa-exclamation-circle"></i>
    @php $errs=['duplicate'=>'Username or email already exists.','invalid'=>'Invalid role or status.','farmer_not_found'=>'Farmer not found or inactive.']; @endphp
    {{ $errs[request('err')] ?? 'Something went wrong.' }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3500)</script>
@endif

<section class="users-section">

    <div class="users-top-bar">
        <div class="users-tabs-group">
            <button class="utab-btn {{ $active_tab === 'users' ? 'active' : '' }}"
                    onclick="switchUsersTab('upane-all', this)">
                <i class="fas fa-users"></i> All Users
            </button>
            <button class="utab-btn {{ $active_tab === 'self_reg' ? 'active' : '' }}"
                    onclick="switchUsersTab('upane-selfreg', this)">
                <i class="fas fa-user-clock"></i> Self-Registrations
                @if($pending_self_reg->count() > 0)
                    <span class="utab-badge">{{ $pending_self_reg->count() }}</span>
                @endif
            </button>
            <button class="utab-btn {{ $active_tab === 'no_account' ? 'active' : '' }}"
                    onclick="switchUsersTab('upane-noaccount', this)">
                <i class="fas fa-user-slash"></i> No Portal Account
                @if($farmers_no_account->count() > 0)
                    <span class="utab-badge orange">{{ $farmers_no_account->count() }}</span>
                @endif
            </button>
        </div>
        <button class="btn-add-user-top"
                onclick="document.getElementById('addUserModal').classList.add('active')">
            <i class="fas fa-plus"></i> Add User
        </button>
    </div>

    {{-- ══ ALL USERS TAB ══ --}}
    <div class="users-tab-pane {{ $active_tab === 'users' ? 'active' : '' }}" id="upane-all">
        <div class="users-filter-bar">
            <div class="users-search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search users…" onkeyup="applyFilters()">
            </div>
            <div class="role-chip-group">
                <button class="role-chip active" onclick="setRole('all', this)">All</button>
                <button class="role-chip" onclick="setRole('admin', this)">Admin</button>
                <button class="role-chip" onclick="setRole('collector', this)">Collector</button>
                <button class="role-chip" onclick="setRole('farmer', this)">Farmer</button>
            </div>
        </div>
        <div class="table-card">
            <div class="table-container">
                <table class="data-table" id="usersTable">
                    <thead>
                        <tr>
                            <th>Username</th><th>Full Name</th><th>Email</th><th>Role</th>
                            <th>Assigned Areas</th><th>Status</th><th>Last Login</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @foreach($users as $u)
                    @php $u_areas = $areas_map[$u->id] ?? []; $is_self = ($u->id == session('admin_id')); @endphp
                    <tr data-role="{{ $u->role }}">
                        <td>
                            {{ $u->username }}
                            @if($is_self)
                                <span style="font-size:10px;background:rgba(46,204,113,.15);color:#27ae60;border:1px solid rgba(46,204,113,.3);border-radius:8px;padding:1px 6px;margin-left:4px;font-weight:600;">You</span>
                            @endif
                        </td>
                        <td>{{ $u->full_name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="role-badge {{ str_replace('_','-',$u->role) }}">{{ ucwords(str_replace('_',' ',$u->role)) }}</span></td>
                        <td>
                            @if($u->role === 'collector')
                                @if(!empty($u_areas))
                                    <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                        @foreach($u_areas as $ac)
                                            <span style="background:rgba(46,204,113,.12);color:#27ae60;border-radius:12px;padding:2px 8px;font-size:11px;font-weight:700;">{{ $ac }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="font-size:12px;color:#e67e22;"><i class="fas fa-exclamation-circle"></i> None assigned</span>
                                @endif
                            @else
                                <span style="color:#bdc3c7;">—</span>
                            @endif
                        </td>
                        <td><span class="status-badge {{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
                        <td>
                            @if($u->last_login)
                                {{ \Carbon\Carbon::parse($u->last_login)->timezone('Asia/Manila')->format('M d, Y g:i A') }}
                            @else
                                <span style="color:#bdc3c7;font-size:13px;">Never</span>
                            @endif
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-view" title="View"
                                    onclick='openViewUser(@json(array_merge($u->toArray(),["assigned_areas"=>$u_areas])))'>
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-action btn-edit" title="Edit"
                                    onclick='openEditUser(@json(array_merge($u->toArray(),["assigned_areas"=>$u_areas])))'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                @if(!$is_self)
                                <form method="POST" action="{{ route('admin.users.destroy') }}" style="display:inline"
                                      onsubmit="return confirm('Delete user \'{{ $u->username }}\'?')">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $u->id }}">
                                    <button type="submit" class="btn-action btn-delete" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @else
                                <button class="btn-action btn-delete" disabled style="opacity:0.3;cursor:not-allowed;" title="Cannot delete your own account">
                                    <i class="fas fa-trash"></i>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- ══ SELF-REGISTRATIONS TAB ══ --}}
    <div class="users-tab-pane {{ $active_tab === 'self_reg' ? 'active' : '' }}" id="upane-selfreg">
        @if($pending_self_reg->isEmpty())
        <div class="empty-tab-msg"><i class="fas fa-inbox"></i><p>No pending self-registrations.</p></div>
        @else
        @foreach($pending_self_reg as $reg)
        <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-left:4px solid #f39c12;border-radius:12px;padding:16px 18px;margin-bottom:12px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:10px;flex-wrap:wrap;">
                <div>
                    <div style="font-size:15px;font-weight:800;color:#1e293b;">
                        {{ $reg->name }} <span style="font-weight:400;font-size:13px;color:#7f8c8d;">({{ $reg->farmer_id }})</span>
                    </div>
                    <div style="font-size:12px;color:#7f8c8d;margin-top:3px;">
                        <i class="fas fa-clock"></i>
                        {{ \Carbon\Carbon::parse($reg->submitted_at)->timezone('Asia/Manila')->format('M d, Y g:i A') }}
                    </div>
                </div>
                <span style="background:rgba(243,156,18,.15);color:#e67e22;border:1px solid rgba(243,156,18,.4);border-radius:20px;padding:3px 10px;font-size:11px;font-weight:700;">
                    <i class="fas fa-hourglass-half"></i> Pending Review
                </span>
            </div>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:8px;font-size:12px;margin-bottom:12px;">
                <div><label style="font-weight:700;color:#64748b;display:block;font-size:11px;">Email</label>{{ $reg->email ?? '—' }}</div>
                <div><label style="font-weight:700;color:#64748b;display:block;font-size:11px;">Contact</label>{{ $reg->contact }}</div>
                <div><label style="font-weight:700;color:#64748b;display:block;font-size:11px;">Irrigation Area</label>{{ $reg->irrigation_area }}</div>
                <div><label style="font-weight:700;color:#64748b;display:block;font-size:11px;">Farm Size</label>{{ $reg->farm_size ? number_format($reg->farm_size,2).' ha' : '—' }}</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <form method="POST" action="{{ route('admin.farmers.approve') }}"
                      style="display:flex;gap:8px;align-items:center;flex:1;min-width:200px;">
                    @csrf
                    <input type="hidden" name="reg_id" value="{{ $reg->id }}">
                    <input type="text" name="review_note"
                           style="flex:1;padding:7px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:12px;font-family:inherit;"
                           placeholder="Optional note...">
                    <button type="submit"
                            style="padding:7px 18px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;font-family:inherit;"
                            onclick="return confirm('Approve registration for {{ addslashes($reg->name) }}?')">
                        <i class="fas fa-check"></i> Approve
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.farmers.reject') }}" style="display:flex;gap:8px;">
                    @csrf
                    <input type="hidden" name="reg_id" value="{{ $reg->id }}">
                    <button type="submit"
                            style="padding:7px 18px;background:linear-gradient(135deg,#e74c3c,#c0392b);color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;"
                            onclick="return confirm('Reject this registration?')">
                        <i class="fas fa-times"></i> Reject
                    </button>
                </form>
            </div>
        </div>
        @endforeach
        @endif
    </div>

    {{-- ══ NO PORTAL ACCOUNT TAB ══ --}}
    <div class="users-tab-pane {{ $active_tab === 'no_account' ? 'active' : '' }}" id="upane-noaccount">
        @if($farmers_no_account->isEmpty())
        <div class="empty-tab-msg"><i class="fas fa-check-circle"></i><p>All active farmers have portal accounts.</p></div>
        @else
        @foreach($farmers_no_account as $f)
        <div class="fac-card">
            <div class="fac-avatar">{{ strtoupper(substr($f->name,0,1)) }}</div>
            <div class="fac-info">
                <div class="fac-name">{{ $f->name }}</div>
                <div class="fac-meta">
                    <i class="fas fa-id-card"></i> {{ $f->farmer_id }}
                    &nbsp;·&nbsp;<i class="fas fa-map-marker-alt"></i> {{ $f->irrigation_area }}
                    @if($f->email) &nbsp;·&nbsp;<i class="fas fa-envelope"></i> {{ $f->email }}
                    @else &nbsp;·&nbsp;<span style="color:#e67e22;"><i class="fas fa-exclamation-circle"></i> No email</span>
                    @endif
                </div>
            </div>
            <button class="btn-create-account"
                    onclick="openCreateAccountModal('{{ $f->farmer_id }}','{{ addslashes($f->name) }}','{{ $f->email ?? '' }}')">
                <i class="fas fa-key"></i> Create Account
            </button>
        </div>
        @endforeach
        @endif
    </div>

</section>

{{-- ══ ADD USER MODAL ══ --}}
<div class="modal-overlay" id="addUserModal">
<div class="modal-content">
    <div class="modal-header"><h3><i class="fas fa-user-plus"></i> Add New User</h3>
        <button class="btn-close" onclick="closeModal('addUserModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.users.store') }}" autocomplete="off">
            @csrf
            <div class="form-row">
                <div class="form-group"><label>Username *</label><input type="text" name="username" required minlength="4" placeholder="e.g. collector2" autocomplete="off"></div>
                <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" required placeholder="Full name"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Email *</label><input type="email" name="email" required placeholder="email@nia.gov.ph"></div>
                <div class="form-group"><label>Password *</label><input type="password" name="password" required minlength="8" placeholder="Min. 8 characters"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Role *</label>
                    <select name="role" id="add_role" required onchange="toggleAreaSection('add_areas_section',this.value)">
                        <option value="">— Select Role —</option>
                        <option value="admin">Admin</option><option value="collector">Collector</option><option value="farmer">Farmer</option>
                    </select>
                </div>
                <div class="form-group"><label>Status *</label>
                    <select name="status" required>
                        <option value="active">Active</option><option value="inactive">Inactive</option><option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>
            <div class="coll-areas-section" id="add_areas_section">
                <div class="coll-areas-title"><i class="fas fa-map-marker-alt"></i> Assign Irrigation Areas</div>
                <div class="area-cb-grid">
                    @foreach($all_areas as $area)
                    <label class="area-cb-lbl" id="add_cb_label_{{ $area->area_code }}">
                        <input type="checkbox" name="areas[]" value="{{ $area->area_code }}"
                               onchange="toggleCbLabel(this,'add_cb_label_{{ $area->area_code }}')">
                        {{ $area->area_code }}
                    </label>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('addUserModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Create User</button>
            </div>
        </form>
    </div>
</div>
</div>

{{-- ══ VIEW USER MODAL ══ --}}
<div class="modal-overlay" id="viewUserModal">
<div class="modal-content modal-sm">
    <div class="modal-header"><h3><i class="fas fa-eye"></i> User Details</h3>
        <button class="btn-close" onclick="closeModal('viewUserModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body" id="viewUserBody"></div>
    <div class="modal-footer">
        <button class="btn-cancel" onclick="closeModal('viewUserModal')"><i class="fas fa-times"></i> Close</button>
    </div>
</div>
</div>

{{-- ══ EDIT USER MODAL ══ --}}
<div class="modal-overlay" id="editUserModal">
<div class="modal-content">
    <div class="modal-header"><h3><i class="fas fa-edit"></i> Edit User</h3>
        <button class="btn-close" onclick="closeModal('editUserModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.users.update') }}" autocomplete="off">
            @csrf
            <input type="hidden" name="id" id="eu_id">
            <div class="form-row">
                <div class="form-group"><label>Username</label><input type="text" id="eu_username_display" class="input-readonly" readonly></div>
                <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" id="eu_name" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Email *</label><input type="email" name="email" id="eu_email" required></div>
                <div class="form-group"><label>New Password <small style="font-weight:400;">(leave blank to keep)</small></label>
                    <input type="password" name="password" id="eu_pass" minlength="8" placeholder="Min. 8 characters">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Role *</label>
                    <select name="role" id="eu_role" required onchange="toggleAreaSection('edit_areas_section',this.value)">
                        <option value="admin">Admin</option><option value="collector">Collector</option><option value="farmer">Farmer</option>
                    </select>
                </div>
                <div class="form-group"><label>Status *</label>
                    <select name="status" id="eu_status" required>
                        <option value="active">Active</option><option value="inactive">Inactive</option><option value="suspended">Suspended</option>
                    </select>
                </div>
            </div>
            <div class="coll-areas-section" id="edit_areas_section">
                <div class="coll-areas-title"><i class="fas fa-map-marker-alt"></i> Assign Irrigation Areas</div>
                <div class="area-cb-grid">
                    @foreach($all_areas as $area)
                    <label class="area-cb-lbl" id="edit_cb_label_{{ $area->area_code }}">
                        <input type="checkbox" name="areas[]" value="{{ $area->area_code }}"
                               id="edit_cb_{{ $area->area_code }}"
                               onchange="toggleCbLabel(this,'edit_cb_label_{{ $area->area_code }}')">
                        {{ $area->area_code }}
                    </label>
                    @endforeach
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editUserModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update User</button>
            </div>
        </form>
    </div>
</div>
</div>

{{-- ══ CREATE FARMER ACCOUNT MODAL ══ --}}
<div class="modal-overlay" id="createAccountModal">
<div class="modal-content modal-sm">
    <div class="modal-header"><h3><i class="fas fa-key"></i> Create Portal Account</h3>
        <button class="btn-close" onclick="closeModal('createAccountModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.users.createFarmerAccount') }}" autocomplete="off">
            @csrf
            <input type="hidden" name="farmer_id" id="cfa_farmer_id">
            <div style="background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1px solid #bbf7d0;border-radius:10px;padding:12px 16px;margin-bottom:16px;">
                <div style="font-weight:800;color:#15803d;font-size:14px;margin-bottom:2px;" id="cfa_farmer_name"></div>
                <div style="color:#166534;font-size:12px;" id="cfa_farmer_id_display"></div>
            </div>
            <div class="form-row">
                <div class="form-group full-width"><label>Email Address *</label>
                    <input type="email" name="fa_email" id="cfa_email" required placeholder="farmer@email.com">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Username *</label><input type="text" name="fa_username" id="cfa_username" required minlength="4" placeholder="e.g. jdelacruz"></div>
                <div class="form-group"><label>Password *</label><input type="password" name="fa_password" id="cfa_password" required minlength="8" placeholder="Min. 8 characters"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('createAccountModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-key"></i> Create Account</button>
            </div>
        </form>
    </div>
</div>
</div>

@endsection

@section('scripts')
<script>
// ── Tab switching ─────────────────────────────────────────────
function switchUsersTab(paneId, btn) {
    document.querySelectorAll('.users-tab-pane').forEach(function(p){ p.classList.remove('active'); });
    document.querySelectorAll('.utab-btn').forEach(function(b){ b.classList.remove('active'); });
    document.getElementById(paneId).classList.add('active');
    btn.classList.add('active');
}

// ── Area section toggle ───────────────────────────────────────
function toggleAreaSection(sectionId, role) {
    var sec = document.getElementById(sectionId);
    if (sec) sec.style.display = role === 'collector' ? 'block' : 'none';
}

// ── Checkbox label styling ────────────────────────────────────
function toggleCbLabel(cb, labelId) {
    var lbl = document.getElementById(labelId);
    if (lbl) lbl.classList.toggle('checked', cb.checked);
}

// ── Role filter ───────────────────────────────────────────────
function setRole(role, btn) {
    document.querySelectorAll('.role-chip').forEach(function(c){ c.classList.remove('active'); });
    btn.classList.add('active');
    document.querySelectorAll('#usersTable tbody tr').forEach(function(row){
        row.style.display = (role === 'all' || row.dataset.role === role) ? '' : 'none';
    });
}

// ── Search filter ─────────────────────────────────────────────
function applyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#usersTable tbody tr').forEach(function(row){
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

// ── Open/close modals ─────────────────────────────────────────
function closeModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('active');
}

function openModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.add('active');
}

// ── Create farmer account modal ───────────────────────────────
function openCreateAccountModal(farmerId, farmerName, farmerEmail) {
    var idEl   = document.getElementById('cfa_farmer_id');
    var nameEl = document.getElementById('cfa_farmer_name');
    var dispEl = document.getElementById('cfa_farmer_id_display');
    var emailEl = document.getElementById('cfa_email');
    var userEl  = document.getElementById('cfa_username');
    var passEl  = document.getElementById('cfa_password');

    if (idEl)    idEl.value           = farmerId;
    if (nameEl)  nameEl.textContent   = farmerName;
    if (dispEl)  dispEl.textContent   = 'Farmer ID: ' + farmerId;
    if (emailEl) emailEl.value        = farmerEmail || '';
    if (userEl)  userEl.value         = farmerName.toLowerCase().replace(/[^a-z0-9]/g,'').substring(0,15);
    if (passEl)  passEl.value         = '';

    openModal('createAccountModal');
}

// ── View user modal ───────────────────────────────────────────
function openViewUserModal(userId) {
    fetch('{{ route("admin.users.index") }}?view=' + userId, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(function(r){ return r.text(); })
    .catch(function(){ });
    openModal('viewUserModal');
}

// ── Edit user modal ───────────────────────────────────────────
function openEditUserModal(id, username, fullName, email, role, status, assignedAreas) {
    document.getElementById('eu_id').value                = id;
    document.getElementById('eu_username_display').value  = username;
    document.getElementById('eu_name').value              = fullName;
    document.getElementById('eu_email').value             = email;
    document.getElementById('eu_role').value              = role;
    document.getElementById('eu_status').value            = status;
    document.getElementById('eu_pass').value              = '';

    toggleAreaSection('edit_areas_section', role);

    // Uncheck all area checkboxes first
    document.querySelectorAll('[id^="edit_cb_"]').forEach(function(cb){
        cb.checked = false;
        toggleCbLabel(cb, 'edit_cb_label_' + cb.value);
    });

    // Check assigned areas
    var areas = assignedAreas ? assignedAreas.split(',') : [];
    areas.forEach(function(ac){
        var cb = document.getElementById('edit_cb_' + ac.trim());
        if (cb) { cb.checked = true; toggleCbLabel(cb, 'edit_cb_label_' + ac.trim()); }
    });

    openModal('editUserModal');
}

// ── Auto-switch tab from URL param ────────────────────────────
(function () {
    var params = new URLSearchParams(window.location.search);
    var tab    = params.get('tab');
    var msg    = params.get('msg');
    var err    = params.get('err');

    if (tab === 'self_reg') {
        var btn = document.querySelector('[onclick*="upane-selfreg"]');
        if (btn) switchUsersTab('upane-selfreg', btn);
    } else if (tab === 'no_account') {
        var btn = document.querySelector('[onclick*="upane-noaccount"]');
        if (btn) switchUsersTab('upane-noaccount', btn);
    }

    if (msg === 'farmer_account_created') {
        showUsersToast('✅ Account created and welcome email sent!', 'success');
    } else if (msg === 'added') {
        showUsersToast('✅ User created successfully.', 'success');
    } else if (msg === 'updated') {
        showUsersToast('✅ User updated successfully.', 'success');
    } else if (msg === 'deleted') {
        showUsersToast('✅ User deleted.', 'success');
    } else if (err === 'duplicate') {
        showUsersToast('❌ Username or email already exists.', 'error');
    } else if (err === 'farmer_not_found') {
        showUsersToast('❌ Farmer not found or inactive.', 'error');
    }
})();

function showUsersToast(msg, type) {
    var t = document.createElement('div');
    t.textContent = msg;
    t.style.cssText = 'position:fixed;top:80px;right:24px;padding:12px 20px;border-radius:8px;'
        + 'font-weight:600;font-size:14px;z-index:999999;color:#fff;'
        + 'background:' + (type === 'error' ? '#e74c3c' : '#27ae60') + ';'
        + 'box-shadow:0 4px 20px rgba(0,0,0,0.2);transition:opacity 0.4s;';
    document.body.appendChild(t);
    setTimeout(function(){ t.style.opacity='0'; setTimeout(function(){ t.remove(); },400); }, 3500);
}
</script>
@endsection