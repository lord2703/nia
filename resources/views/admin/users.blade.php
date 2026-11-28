@extends('layouts.admin')
@section('title', 'Users')
@section('page_title', 'User Management')

@section('content')
<link rel="stylesheet" href="@asset('css/admin/users.css')">

@if(request('msg'))
<div id="pageToast" class="toast-success">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['added'=>'User created successfully.','updated'=>'User updated successfully.','deleted'=>'User deleted.']; @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>(t => setTimeout(() => t?.remove(), 3500))(document.getElementById('pageToast'))</script>
@endif

@if($errors->any())
<div id="pageErrorToast" class="toast-error">
    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
</div>
<script>(t => setTimeout(() => t?.remove(), 5000))(document.getElementById('pageErrorToast'))</script>
@endif

<section class="users-section">

    <div class="users-top-bar">
        <div class="users-tabs-group">
            <button class="utab-btn active" onclick="switchUsersTab('upane-all', this)">
                <i class="fas fa-users"></i> All Users
            </button>
        </div>
        <button class="btn-add-user-top"
                onclick="document.getElementById('addUserModal').classList.add('active')">
            <i class="fas fa-plus"></i> Add User
        </button>
    </div>

    {{-- ══ ALL USERS TAB ══ --}}
    <div class="users-tab-pane active" id="upane-all">
        <div class="users-filter-bar">
            <div class="users-search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" aria-label="Search users" placeholder="Search users…" onkeyup="usersApplyFilters()">
            </div>
            <div class="role-chip-group">
                <button class="role-chip active" onclick="setRole('all', this)">All</button>
                <button class="role-chip" onclick="setRole('admin', this)">Admin</button>
                <button class="role-chip" onclick="setRole('collector', this)">Collector</button>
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
                        </td>
                        <td>{{ $u->full_name }}</td>
                        <td>{{ $u->email }}</td>
                        <td><span class="role-badge {{ str_replace('_','-',$u->role) }}">{{ ucwords(str_replace('_',' ',$u->role)) }}</span></td>
                        <td>
                            @if($u->role === 'collector')
                                @if(!empty($u_areas))
                                    <div style="display:flex;flex-wrap:wrap;gap:4px;">
                                        @foreach($u_areas as $ac)
                                            <span style="background:rgba(46,204,113,.12);color:#166534;border-radius:12px;padding:2px 8px;font-size:11px;font-weight:700;">{{ $ac }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span style="font-size:12px;color:#9c4a07;"><i class="fas fa-exclamation-circle"></i> None assigned</span>
                                @endif
                            @else
                                <span style="color:#5b6676;">—</span>
                            @endif
                        </td>
                        <td><span class="status-badge {{ $u->status }}">{{ ucfirst($u->status) }}</span></td>
                        <td>
                            @if($u->last_login)
                                {{ \App\Helpers\DateHelper::local($u->last_login)->format('M d, Y g:i A') }}
                            @else
                                <span style="color:#5b6676;font-size:13px;">Never</span>
                            @endif
                        </td>
                        <td>
                            {{-- Built first: @json() splits its argument on commas, which would drop its safe-encoding flags. --}}
                            @php($uData = array_merge($u->toArray(), ['assigned_areas' => $u_areas]))
                            <div class="action-buttons">
                                <button class="btn-action btn-view" title="View"
                                    onclick='openViewUser(@json($uData))' aria-label="View"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                <button class="btn-action btn-edit" title="Edit"
                                    onclick='openEditUser(@json($uData))' aria-label="Edit"><i class="fas fa-edit" aria-hidden="true"></i></button>
                                @if(!$is_self)
                                <form method="POST" action="{{ route('admin.users.destroy') }}" style="display:inline"
                                      data-username="{{ $u->username }}" onsubmit="return confirm('Delete user ' + this.dataset.username + '?')">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $u->id }}">
                                    <button type="submit" class="btn-action btn-delete" title="Delete" aria-label="Delete"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                </form>
                                @else
                                <button class="btn-action btn-delete" disabled style="opacity:0.3;cursor:not-allowed;" title="Cannot delete your own account" aria-label="Delete"><i class="fas fa-trash" aria-hidden="true"></i></button>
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

</section>

{{-- ══ ADD USER MODAL ══ --}}
<div class="modal-overlay" id="addUserModal">
<div class="modal-content">
    <div class="modal-header"><h3><i class="fas fa-user-plus"></i> Add New User</h3>
        <button class="btn-close" onclick="usersCloseModal('addUserModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.users.store') }}" autocomplete="off">
            @csrf
            <div class="form-row">
                <div class="form-group"><label for="au_username">Username *</label><input type="text" id="au_username" name="username" required minlength="4" placeholder="e.g. collector2" autocomplete="off"></div>
                <div class="form-group"><label for="au_full_name">Full Name *</label><input type="text" id="au_full_name" name="full_name" required placeholder="Full name" autocomplete="name"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="au_email">Email *</label><input type="email" id="au_email" name="email" required placeholder="email@nia.gov.ph" autocomplete="email"></div>
                <div class="form-group"><label for="au_password">Password *</label><input type="password" id="au_password" name="password" required minlength="8" placeholder="Min. 8 characters" autocomplete="new-password"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="add_role">Role *</label>
                    <select name="role" id="add_role" required onchange="toggleAreaSection('add_areas_section',this.value)">
                        <option value="">— Select Role —</option>
                        <option value="admin">Admin</option><option value="collector">Collector</option>
                    </select>
                </div>
                <div class="form-group"><label for="au_status">Status *</label>
                    <select name="status" id="au_status" required>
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
                <button type="button" class="btn-cancel" onclick="usersCloseModal('addUserModal')"><i class="fas fa-times"></i> Cancel</button>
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
        <button class="btn-close" onclick="usersCloseModal('viewUserModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-body" id="viewUserBody"></div>
    <div class="modal-footer">
        <button class="btn-cancel" onclick="usersCloseModal('viewUserModal')"><i class="fas fa-times"></i> Close</button>
    </div>
</div>
</div>

{{-- ══ EDIT USER MODAL ══ --}}
<div class="modal-overlay" id="editUserModal">
<div class="modal-content">
    <div class="modal-header"><h3><i class="fas fa-edit"></i> Edit User</h3>
        <button class="btn-close" onclick="usersCloseModal('editUserModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.users.update') }}" autocomplete="off">
            @csrf
            <input type="hidden" name="id" id="eu_id">
            <div class="form-row">
                <div class="form-group"><label for="eu_username_display">Username</label><input type="text" id="eu_username_display" class="input-readonly" readonly autocomplete="off"></div>
                <div class="form-group"><label for="eu_name">Full Name *</label><input type="text" name="full_name" id="eu_name" required autocomplete="name"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="eu_email">Email *</label><input type="email" name="email" id="eu_email" required autocomplete="email"></div>
                <div class="form-group"><label for="eu_pass">New Password <small style="font-weight:400;">(leave blank to keep)</small></label>
                    <input type="password" name="password" id="eu_pass" minlength="8" placeholder="Min. 8 characters" autocomplete="new-password">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="eu_role">Role *</label>
                    <select name="role" id="eu_role" required onchange="toggleAreaSection('edit_areas_section',this.value)">
                        <option value="admin">Admin</option><option value="collector">Collector</option>
                    </select>
                </div>
                <div class="form-group"><label for="eu_status">Status *</label>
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
                <button type="button" class="btn-cancel" onclick="usersCloseModal('editUserModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update User</button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection