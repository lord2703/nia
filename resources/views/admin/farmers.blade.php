@extends('layouts.admin')
@section('title', 'Farmers')
@section('page_title', 'Farmers')

@section('content')
<link rel="stylesheet" href="@asset('css/admin/farmers.css')">

@if(request('msg'))
<div id="pageToast" class="toast-success">
    <i class="fas fa-check-circle"></i>
    @php
        $msgs = [
            'added'            => 'Farmer registered successfully.',
            'updated'          => 'Farmer updated successfully.',
            'deleted'          => 'Farmer deleted.',
            'approved'         => 'Registration approved.',
            'rejected'         => 'Registration rejected.',
            'history_updated'  => 'Registration history updated.',
        ];
    @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>setTimeout(() => document.getElementById('pageToast')?.remove(), 3500)</script>
@endif

@if($errors->any())
<div id="pageErrorToast" class="toast-success" style="background: #e74c3c;">
    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
</div>
<script>setTimeout(() => document.getElementById('pageErrorToast')?.remove(), 5000)</script>
@endif

<section class="farmers-section">

    <div class="farmers-card" style="padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
            <button class="quick-tab-btn {{ !in_array(request('tab'), ['pending', 'history']) ? 'active' : '' }}" onclick="switchTab('tab-all', this)">
                <i class="fas fa-users"></i> All Farmers
            </button>
            <button class="quick-tab-btn {{ request('tab') === 'pending' ? 'active' : '' }}" onclick="switchTab('tab-pending', this)">
                <i class="fas fa-hourglass-half"></i> Pending Registrations
                @if(isset($pending_reg_count) && $pending_reg_count > 0)
                    <span style="background: #b42a1d; color: #fff; font-size: 10px; font-weight: 800; border-radius: 10px; padding: 1px 6px; margin-left: 2px;">{{ $pending_reg_count }}</span>
                @endif
            </button>
            <button class="quick-tab-btn {{ request('tab') === 'history' ? 'active' : '' }}" onclick="switchTab('tab-history', this)">
                <i class="fas fa-history"></i> Registration History
            </button>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            @include('partials.import-dialog', ['type' => 'farmers', 'help' => 'name, irrigation_area (area code, e.g. IA-001) and contact are required. Leave farmer_id blank to get the next ID automatically. Dates can be YYYY-MM-DD or MM/DD/YYYY.'])
            <button class="btn-add-farmer" onclick="openAddFarmerModal()">
                <i class="fas fa-plus"></i> Add Farmer
            </button>
        </div>
    </div>

    @include('partials.import-result')

    <div class="farmers-card" style="overflow: hidden;">

        <div class="tab-content {{ !in_array(request('tab'), ['pending', 'history']) ? 'active' : '' }}" id="tab-all">
            <div style="display: flex; gap: 10px; padding: 14px; flex-wrap: wrap; align-items: center;">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Search by name, ID, area..." value="{{ request('search') }}" onkeyup="farmersApplyFilters()"></div>
                <button class="btn-filter" onclick="farmersToggleEl('statusFilterAll')"><i class="fas fa-filter"></i> Status</button>
            </div>
            <div id="statusFilterAll" style="display: none; padding: 0 14px 14px; gap: 8px; flex-wrap: wrap;">
                <button class="filter-chip active" onclick="setFarmerStatus('all', this)">All</button>
                <button class="filter-chip" onclick="setFarmerStatus('Active', this)">Active</button>
                <button class="filter-chip" onclick="setFarmerStatus('Inactive', this)">Inactive</button>
            </div>
            <div class="table-container">
                <table class="data-table" id="farmersTable">
                    <thead>
                        <tr>
                            <th>Farmer ID</th>
                            <th>Name</th>
                            <th>Area</th>
                            <th>Contact</th>
                            <th>Farm Size</th>
                            <th>Status</th>
                            <th>Total Paid</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($farmers as $f)
                        <tr data-status="{{ $f->status }}">
                            <td><strong>{{ $f->farmer_id }}</strong></td>
                            <td>{{ $f->name }}</td>
                            <td>{{ $f->irrigation_area }}</td>
                            <td>{{ $f->contact }}</td>
                            <td>{{ $f->farm_size ? number_format($f->farm_size, 2) . ' ha' : '—' }}</td>
                            <td><span class="status-badge {{ strtolower($f->status) }}">{{ $f->status }}</span></td>
                            <td class="amount">&#8369;{{ number_format($f->total_paid, 2) }}</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-view" onclick='openFarmerView(@json($f))' aria-label="View {{ $f->name }}" title="View"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                    <button class="btn-action btn-edit" onclick='openFarmerEdit(@json($f))' aria-label="Edit {{ $f->name }}" title="Edit"><i class="fas fa-edit" aria-hidden="true"></i></button>
                                    {{-- Data access request (RA 10173): everything stored about this farmer, printable. --}}
                                    <a class="btn-action btn-view" href="{{ route('admin.farmers.dataRecord', ['farmer_id' => $f->farmer_id]) }}" target="_blank" rel="noopener" aria-label="Personal data record of {{ $f->name }}" title="Personal data record"><i class="fas fa-file-alt" aria-hidden="true"></i></a>
                                    <form method="POST" action="{{ route('admin.farmers.destroy') }}" style="display: inline;" data-name="{{ $f->name }}" data-contributions="{{ $f->contributions_count }}" onsubmit="return farmersConfirmDelete(this)">
                                        @csrf
                                        <input type="hidden" name="farmer_id" value="{{ $f->farmer_id }}">
                                        <button type="submit" class="btn-action btn-delete" aria-label="Delete {{ $f->name }}" title="Delete"><i class="fas fa-trash" aria-hidden="true"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="no-records" style="text-align: center; padding: 48px 20px; color: #566566;">
                                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center;">
                                <i class="fas fa-user-slash" style="font-size: 40px; margin-bottom: 12px; opacity: 0.25;"></i>
                                No farmers found.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="tab-content {{ request('tab') === 'pending' ? 'active' : '' }}" id="tab-pending">
            <div style="padding: 20px;">
                @if($pending_registrations->isEmpty())
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 48px; color: #5b6676;">
                    <i class="fas fa-check-circle" style="font-size: 40px; opacity: 0.3; margin-bottom: 12px;"></i>
                    <p>No pending registrations.</p>
                </div>
                @else
                @foreach($pending_registrations as $reg)
                @php
                    $sc = ['pending' => '#f59e0b', 'approved' => '#16a34a', 'rejected' => '#e74c3c'];
                    $borderColor = $sc[$reg->review_status] ?? '#94a3b8';
                @endphp
                <div class="pending-card" style="background: #fff; border: 1px solid #e2f0e8; border-left: 4px solid {{ $borderColor }}; border-radius: 12px; padding: 16px 20px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                        <div>
                            <div style="font-size: 15px; font-weight: 800; color: #1a2e1a;">
                                {{ $reg->name }}
                                <span style="font-size: 12px; font-weight: 600; color: #475569;">({{ $reg->farmer_id }})</span>
                            </div>
                            <div style="font-size: 11px; color: #5b6676; margin-top: 3px; display: flex; align-items: center; gap: 10px;">
                                <span>
                                    <i class="fas fa-{{ $reg->submitted_by ? 'user-tie' : 'globe' }}"></i>
                                    {{ $reg->submitted_by ? ($reg->submittedBy?->full_name ?? 'Collector') : 'Self-Registered' }}
                                </span>
                                <span><i class="fas fa-clock"></i> {{ \App\Helpers\DateHelper::local($reg->submitted_at)->format('M d, Y g:i A') }}</span>
                            </div>
                        </div>
                        <span style="font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 20px; background: {{ $reg->review_status === 'approved' ? '#dcfce7' : ($reg->review_status === 'rejected' ? '#fff1f2' : '#fff7ed') }}; color: {{ $reg->review_status === 'approved' ? '#166534' : ($reg->review_status === 'rejected' ? '#be123c' : '#c2410c') }};">
                            {{ ucfirst($reg->review_status ?? 'pending') }}
                        </span>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 8px; margin-bottom: 12px; font-size: 12px;">
                        <div><span style="font-weight: 700; color: #475569; display: block; font-size: 11px;">Contact</span>{{ $reg->contact }}</div>
                        <div><span style="font-weight: 700; color: #475569; display: block; font-size: 11px;">Irrigation Area</span>{{ $reg->irrigation_area }}</div>
                        <div><span style="font-weight: 700; color: #475569; display: block; font-size: 11px;">Farm Size</span>{{ $reg->farm_size ? number_format($reg->farm_size, 2) . ' ha' : '—' }}</div>
                    </div>
                    @if($reg->review_status === 'pending')
                    <form id="approveForm{{ $reg->id }}" method="POST" action="{{ route('admin.farmers.approve') }}"
                          data-reject-url="{{ route('admin.farmers.reject') }}"
                          style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        @csrf
                        <input type="hidden" name="reg_id" value="{{ $reg->id }}">
                        <button type="button" onclick='openViewRegForm(@json($reg))'
                            style="padding: 7px 14px; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-file-alt"></i> Show Form
                        </button>
                        <input type="text" name="review_note" placeholder="Optional review note..."
                            style="flex: 1; min-width: 180px; padding: 7px 12px; border: 1.5px solid #d1e8d9; border-radius: 8px; font-size: 12px; font-family: inherit; outline: none;">
                        <button type="submit"
                            style="padding: 7px 16px; background: linear-gradient(135deg, #15803d, #166534); color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;"
                            data-name="{{ $reg->name }}" onclick="return confirm('Approve registration for ' + this.dataset.name + '?')">
                            <i class="fas fa-check"></i> Approve
                        </button>
                        <button type="button" onclick="rejectReg({{ $reg->id }})"
                            style="padding: 7px 16px; background: linear-gradient(135deg, #dc2626, #b91c1c); color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-times"></i> Reject
                        </button>
                    </form>
                    @else
                    <button type="button" onclick='openViewRegForm(@json($reg))'
                        style="padding: 7px 14px; background: #f8fafc; color: #475569; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-file-alt"></i> Show Form
                    </button>
                    @endif
                </div>
                @endforeach
                @endif
            </div>
        </div>

        <div class="tab-content {{ request('tab') === 'history' ? 'active' : '' }}" id="tab-history">

            <div id="historyBulkBar" style="display: none; align-items: center; gap: 10px; padding: 10px 14px; background: #fff8f0; border-bottom: 1px solid #fde68a; flex-wrap: wrap;">
                <span id="historySelectedCount" style="font-size: 13px; font-weight: 700; color: #92400e;">0 selected</span>
                <form method="POST" action="{{ route('admin.farmers.deleteHistory') }}" style="display: inline;" onsubmit="return prepareHistoryDelete(this)">
                    @csrf
                    <input type="hidden" name="ids" id="historyDeleteIds">
                    <button type="submit" style="padding: 6px 14px; background: #b91c1c; color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="fas fa-trash"></i> Delete Selected
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.farmers.deleteHistory') }}" style="display: inline;" onsubmit="return confirm('Delete ALL registration history? This cannot be undone.')">
                    @csrf
                    <input type="hidden" name="delete_all" value="1">
                    <button type="submit" style="padding: 6px 14px; background: #7f1d1d; color: #fff; border: none; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                        <i class="fas fa-trash-alt"></i> Delete All
                    </button>
                </form>
                <button type="button" onclick="clearHistorySelection()" style="padding: 6px 14px; background: rgba(0, 0, 0, 0.05); color: #4a5568; border: 1px solid rgba(0, 0, 0, 0.10); border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer;">
                    Cancel
                </button>
            </div>

            <div class="table-container">
                <table class="data-table" id="historyTable">
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: center;">
                                <input type="checkbox" id="selectAllHistory" title="Select all"
                                    style="width: 16px; height: 16px; accent-color: #16a34a; cursor: pointer;"
                                    onchange="toggleAllHistory(this)">
                            </th>
                            <th>Farmer ID</th>
                            <th>Name</th>
                            <th>Area</th>
                            <th>Submitted By</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Reviewed By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($all_registrations as $reg)
                        @php
                            $colors = ['approved' => '#166534', 'rejected' => '#b42a1d', 'pending' => '#9c4a07'];
                            $bgs    = ['approved' => 'rgba(46, 204, 113, 0.12)', 'rejected' => 'rgba(231, 76, 60, 0.12)', 'pending' => 'rgba(243, 156, 18, 0.12)'];
                        @endphp
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" class="history-cb" value="{{ $reg->id }}" aria-label="Select {{ $reg->name }}"
                                    style="width: 16px; height: 16px; accent-color: #16a34a; cursor: pointer;"
                                    onchange="updateHistorySelection()">
                            </td>
                            <td><strong>{{ $reg->farmer_id }}</strong></td>
                            <td>{{ $reg->name }}</td>
                            <td>{{ $reg->irrigation_area }}</td>
                            <td>{{ $reg->submittedBy ? $reg->submittedBy->full_name : 'Self' }}</td>
                            <td style="font-size: 12px;">{{ \App\Helpers\DateHelper::local($reg->submitted_at)->format('M d, Y') }}</td>
                            <td>
                                <span style="padding: 3px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; background: {{ $bgs[$reg->review_status] ?? 'rgba(0, 0, 0, 0.05)' }}; color: {{ $colors[$reg->review_status] ?? '#7f8c8d' }};">
                                    {{ ucfirst($reg->review_status) }}
                                </span>
                            </td>
                            <td style="font-size: 12px;">{{ $reg->reviewedBy ? $reg->reviewedBy->full_name : '—' }}</td>
                            <td><button class="btn-action btn-edit" onclick='openEditHistory(@json($reg))' aria-label="Edit" title="Edit"><i class="fas fa-edit" aria-hidden="true"></i></button></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="no-records">No registration history.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

<div class="modal-overlay" id="addFarmerModal" onclick="if(event.target === this) closeAddFarmerModal()">
<div class="modal-content" style="max-width: 820px; max-height: 92vh; display: flex; flex-direction: column; overflow: hidden;">
    <div class="modal-header">
        <h3><i class="fas fa-user-plus"></i> Register New Farmer</h3>
        <button class="btn-close" onclick="closeAddFarmerModal()" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>

    <div style="flex-shrink: 0; padding: 12px 24px; border-bottom: 1px solid rgba(22, 163, 74, 0.10); display: flex; align-items: center; gap: 0;">
        <div style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; color: #166534; min-width: 0;">
            <div style="width: 26px; height: 26px; flex-shrink: 0; border-radius: 50%; background: #15803d; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 12px;">1</div>
            Aplikasyon sa Pagpamiembro
        </div>
        <div style="flex: 1; height: 2px; background: rgba(22, 163, 74, 0.2); margin: 0 10px;"></div>
        <div style="display: flex; align-items: center; gap: 8px; font-size: 12px; font-weight: 700; color: #5b6676; min-width: 0;">
            <div style="width: 26px; height: 26px; flex-shrink: 0; border-radius: 50%; background: #e2e8f0; color: #5b6676; display: flex; align-items: center; justify-content: center; font-size: 12px;">2</div>
            Kasugtanan sa Pagpamiembro
        </div>
    </div>

    <form id="addFarmerForm" method="POST" action="{{ route('admin.farmers.store') }}" style="flex: 1; overflow: hidden; display: flex; flex-direction: column;">
        @csrf

        <div id="niaAdminStep1" style="flex: 1; overflow-y: auto; padding: 18px 24px;">

            <div style="text-align: center; margin-bottom: 10px;">
                <div class="form-doc-title" style="font-size: 13px; font-weight: 900; letter-spacing: 1px; color: #1e293b; text-transform: uppercase;">Aplikasyon sa Pagpamiembro</div>
                <div style="font-size: 11px; color: #475569;">Irrigators' Association, Inc.</div>
            </div>

            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 10px 14px; margin-bottom: 14px; font-size: 11.5px; line-height: 1.7; color: #1e293b;">
                Ako buot magpasakop bilang katapo sang
                <strong id="admin_reg_pledge_area">_______________</strong>
                Irrigators' Association, Inc. nagapasugot nga magtuman sing hugot sa mga regulasyon/polisa,
                Kasugtanan sa Pagpamiembro, Artikulo sang Pag-ulolupod, Kasuguan (By laws) kag mga pamat-od
                nga ginkasugtan sang bug-os nga katapo sang asosasyon.
            </div>

            <div style="font-size: 10px; font-weight: 800; color: #166534; text-transform: uppercase; letter-spacing: 0.8px; padding: 8px 0 6px; border-bottom: 2px solid rgba(22, 163, 74, 0.15); margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-user"></i> I. Personal Information
            </div>
            <div class="nia-form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                @include('partials.nia-form-field', ['id' => 'admin_reg_farmer_id', 'name' => 'farmer_id', 'label' => 'FARMER ID', 'value' => $next_farmer_id, 'readonly' => true, 'required' => true])
                @include('partials.nia-form-field', ['id' => 'admin_reg_name', 'name' => 'name', 'label' => 'NGALAN SANG MANGUNGUMA (FULL NAME)', 'placeholder' => 'Juan Dela Cruz', 'required' => true])
                @include('partials.nia-form-field', ['id' => 'admin_reg_dob', 'name' => 'date_of_birth', 'label' => 'PETSA (DATE OF BIRTH)', 'type' => 'date', 'required' => true])
                @include('partials.nia-form-field', ['id' => 'admin_reg_birthplace', 'name' => 'birthplace', 'label' => 'DUOG NGA NATAWHAN (BIRTHPLACE)', 'placeholder' => 'Municipality, Province', 'required' => true])
                @include('partials.nia-form-select', ['name' => 'civil_status', 'label' => 'ESTADO (CIVIL STATUS)', 'options' => ['Single', 'Married', 'Widowed', 'Separated']])
                @include('partials.nia-form-field', ['name' => 'occupation', 'label' => 'TRABAHO (OCCUPATION)', 'placeholder' => 'Farmer'])
                @include('partials.nia-form-field', ['id' => 'admin_reg_age', 'name' => 'age', 'label' => 'EDAD (AGE)', 'type' => 'number', 'placeholder' => '0'])
                @include('partials.nia-form-field', ['name' => 'education', 'label' => 'EDUKASYON (EDUCATION)', 'placeholder' => 'Elementary / High School / College'])
                @include('partials.nia-form-field', ['name' => 'spouse_name', 'label' => 'NGALAN SANG ASAWA (SPOUSE NAME)', 'placeholder' => 'Spouse full name'])
                @include('partials.nia-form-field', ['name' => 'num_children', 'label' => 'PILA ANG KABATAAN (NO. OF CHILDREN)', 'type' => 'number', 'placeholder' => '0', 'min' => '0', 'max' => '999'])
                <div style="grid-column: span 2;">
                    @include('partials.nia-form-field', ['id' => 'admin_reg_address', 'name' => 'address', 'label' => 'PULOY-AN / ADDRESS', 'placeholder' => 'Complete address', 'required' => true])
                </div>
                @include('partials.nia-form-field', ['id' => 'admin_reg_contact', 'name' => 'contact', 'label' => 'CONTACT NUMBER', 'placeholder' => '09XXXXXXXXX', 'required' => true])
                @include('partials.nia-form-field', ['name' => 'email', 'label' => 'EMAIL ADDRESS', 'type' => 'email', 'placeholder' => 'email@example.com'])
            </div>

            <div style="font-size: 10px; font-weight: 800; color: #166534; text-transform: uppercase; letter-spacing: 0.8px; padding: 8px 0 6px; border-bottom: 2px solid rgba(22, 163, 74, 0.15); margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-seedling"></i> II. Farm Information
            </div>
            <div class="nia-form-grid" style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                <div style="display: flex; flex-direction: column; gap: 4px;">
                    <label for="admin_reg_area" style="font-size: 10px; font-weight: 700; color: #456849; text-transform: uppercase; letter-spacing: 0.4px;">IRRIGATION AREA <span style="color: #b42a1d;">*</span></label>
                    <select id="admin_reg_area" name="irrigation_area" required
                        style="padding: 8px 10px; border: 1.5px solid #d1e8d9; border-radius: 8px; font-size: 12px; font-family: inherit; background: #f8fffe; outline: none; width: 100%; box-sizing: border-box; cursor: pointer;">
                        <option value="">Select</option>
                        @foreach($areas as $a)
                            <option value="{{ $a->area_code }}">{{ $a->area_code }} — {{ $a->area_name }}{{ $a->location ? ' ('.$a->location.')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                @include('partials.nia-form-field', ['name' => 'farm_size', 'label' => 'FARM SIZE (HECTARES)', 'type' => 'number', 'placeholder' => '0.00', 'step' => '0.01'])
                @include('partials.nia-form-select', ['name' => 'crop_type', 'label' => 'CROP TYPE', 'options' => ['Rice', 'Corn', 'Vegetables', 'Mixed']])
            </div>

            <div style="font-size: 10px; font-weight: 800; color: #166534; text-transform: uppercase; letter-spacing: 0.8px; padding: 8px 0 6px; border-bottom: 2px solid rgba(22, 163, 74, 0.15); margin-bottom: 12px; display: flex; align-items: center; gap: 6px;">
                <i class="fas fa-file-signature"></i> III. Tenurial Status kag Membership Fee
            </div>

            <div style="margin-bottom: 10px;">
                <div style="font-size: 10.5px; font-weight: 700; color: #456849; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 8px;">SAHI SANG PAGPANGUMA:</div>
                <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; cursor: pointer;">
                        <input type="checkbox" name="sahi_aktwal" value="1" style="width: 16px; height: 16px; accent-color: #16a34a;">
                        Aktwal nga nagapanguma
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; cursor: pointer;">
                        <input type="checkbox" name="sahi_ginasuhulan" value="1" style="width: 16px; height: 16px; accent-color: #16a34a;">
                        May ginasuhulan
                    </label>
                </div>
            </div>

            <div style="margin-bottom: 10px;">
                <div style="font-size: 10.5px; font-weight: 700; color: #456849; text-transform: uppercase; letter-spacing: 0.6px; margin-bottom: 8px;">TENURIAL STATUS:</div>
                <div style="display: flex; flex-wrap: wrap; gap: 10px 20px; margin-bottom: 8px;">
                    @foreach(['Tag-iya', 'Agsador', 'Ariendador', 'Porsientador', 'Amortizing Owner'] as $ts)
                    <label style="display: flex; align-items: center; gap: 6px; font-size: 12px; cursor: pointer;">
                        <input type="checkbox" name="tenurial_status[]" value="{{ $ts }}" style="width: 16px; height: 16px; accent-color: #16a34a;"> {{ $ts }}
                    </label>
                    @endforeach
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <span style="font-size: 12px; white-space: nowrap;">Others (specify):</span>
                    <input type="text" name="tenurial_others" placeholder="Specify other..."
                        style="padding: 7px 10px; border: 1.5px solid #d1e8d9; border-radius: 8px; font-size: 12px; font-family: inherit; outline: none; flex: 1; background: #f8fffe; min-width: 0;">
                </div>
            </div>

            <div class="nia-form-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                @include('partials.nia-form-field', ['name' => 'owner_name', 'label' => 'NGALAN SANG TAG-IYA (OWNER NAME)', 'placeholder' => 'Name of landowner'])
                @include('partials.nia-form-field', ['name' => 'owner_address', 'label' => 'ADDRESS SANG TAG-IYA (OWNER ADDRESS)', 'placeholder' => "Landowner's address"])
            </div>
            <div class="nia-form-grid" style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                @include('partials.nia-form-field', ['name' => 'membership_fee_paid', 'label' => 'MEMBERSHIP FEE PAID (₱)', 'type' => 'number', 'placeholder' => '0.00', 'step' => '0.01'])
                @include('partials.nia-form-field', ['name' => 'receipt_no', 'label' => 'OFFICIAL RECEIPT NO.', 'value' => $next_receipt ?? 'C001', 'readonly' => true])
                @include('partials.nia-form-field', ['name' => 'date_of_payment', 'label' => 'DATE OF PAYMENT', 'type' => 'date'])
                @include('partials.nia-form-select', ['name' => 'status', 'label' => 'STATUS', 'options' => ['Active', 'Inactive']])
            </div>

            <div style="border-top: 1px dashed #d1e8d9; padding-top: 10px; margin-bottom: 10px; font-size: 11px; color: #475569;">
                <strong style="color: #1e293b;">Ginrekomenda ni:</strong>
                <div style="border-bottom: 1.5px solid #334155; width: 260px; max-width: 100%; margin: 14px 0 4px;"></div>
                <div style="width: 260px; max-width: 100%; text-align: center; font-size: 11px; font-weight: 700; color: #334155;">Chairman, Membership, Education and Training Committee</div>
            </div>

            <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 10px 14px; font-size: 11px; color: #92400e; line-height: 1.7;">
                <i class="fas fa-info-circle" style="color: #d97706; margin-right: 4px;"></i>
                Ini nga aplikasyon gina-aprobahan sang Hunta Direkta sang
                <strong id="admin_reg_approval_area">_______________</strong>
                Irrigators' Association, Inc. sa ila miting nga ginhiwat sang
                <strong>{{ \App\Helpers\DateHelper::now()->format('F d, Y') }}</strong>.
            </div>

        </div>

        <div id="niaAdminStep2" style="display: none; flex: 1; overflow-y: auto; padding: 18px 24px;">
            <div class="paper" style="font-family: Georgia, serif; font-size: 13px; line-height: 1.9; color: #1e293b; border: 1px solid #e2e8f0; border-radius: 10px; padding: 24px 28px; background: #fafffe;">
                <h3 style="text-align: center; font-size: 15px; font-weight: 800; color: #0a4d8c; letter-spacing: 1px; margin-bottom: 4px;">KASUGTANAN SA PAGPAMIEMBRO</h3>
                <p style="text-align: center; font-size: 12px; color: #475569; margin-bottom: 16px;">Barbaza Farmers Irrigators Association</p>
                <p>Ako, si <strong id="ag2_name">_______________</strong>, nga naga-estar sa <strong id="ag2_addr">_______________</strong>, nagahimo sini nga sugtanan bilang miyembro sang Irrigation Association sa <strong id="ag2_area">_______________</strong>.</p>
                <ol style="padding-left: 20px; margin: 12px 0;">
                    <li>Nagapasakop ako sa mga polisiya kag regulasyon sang BFIA kag sang Irrigation Association.</li>
                    <li>Nagaako ako nga magbayad sang nakatakda nga kontribusyon sa husto nga oras.</li>
                    <li>Aktibo ako nga magsalmot sa mga aktibidad kag miting sang asosasyon.</li>
                    <li>Ang pag-apil ko sa IA para sa tama kag husto nga pagpangabudlay sang tubig para sa tanan nga miyembro sa <strong id="ag2_area2">_______________</strong>.</li>
                    <li>Ang sugtanan nga ini epektibo sa petsa nga akon ginsignahan.</li>
                </ol>
                <div style="display: flex; justify-content: space-between; margin-top: 32px; gap: 20px;">
                    <div style="text-align: center; flex: 1;">
                        <div style="border-top: 1.5px solid #334155; padding-top: 6px; font-size: 11px; color: #475569;">BFIA Representative</div>
                        <div style="font-size: 13px; font-weight: 700; color: #1e293b;">_______________</div>
                    </div>
                    <div style="text-align: center; flex: 1;">
                        <div style="border-top: 1.5px solid #334155; padding-top: 6px; font-size: 11px; color: #475569;">Aplikante/Mangunguma</div>
                        <div style="font-size: 13px; font-weight: 700; color: #1e293b;" id="ag2_sig">_______________</div>
                    </div>
                </div>
            </div>
            @include('partials.privacy-consent', ['staff' => true])
        </div>

        <div style="flex-shrink: 0; display: flex; justify-content: flex-end; gap: 8px; padding: 12px 24px; border-top: 1px solid #e2f0e8; background: #f8fffe;">
            <div id="niaAdminStep1Btns" style="display: flex; gap: 8px;">
                <button type="button" onclick="closeAddFarmerModal()" style="padding: 9px 18px; background: rgba(0, 0, 0, 0.05); color: #4a5568; border: 1px solid rgba(0, 0, 0, 0.10); border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 7px;">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" onclick="niaAdminGoStep2()" style="padding: 9px 20px; background: linear-gradient(135deg, #15803d, #166534); color: #fff; border: none; border-radius: 10px; font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 7px;">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
            </div>
            <div id="niaAdminStep2Btns" style="display: none; gap: 8px;">
                <button type="button" onclick="niaAdminGoStep1()" style="padding: 9px 18px; background: rgba(0, 0, 0, 0.05); color: #4a5568; border: 1px solid rgba(0, 0, 0, 0.10); border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 7px;">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
                <button type="button" onclick="closeAddFarmerModal()" style="padding: 9px 18px; background: rgba(0, 0, 0, 0.05); color: #4a5568; border: 1px solid rgba(0, 0, 0, 0.10); border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 7px;">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" style="padding: 9px 20px; background: linear-gradient(135deg, #15803d, #166534); color: #fff; border: none; border-radius: 10px; font-size: 13px; font-weight: 700; cursor: pointer; font-family: inherit; display: inline-flex; align-items: center; gap: 7px;">
                    <i class="fas fa-save"></i> Save & Register
                </button>
            </div>
        </div>
    </form>
</div>
</div>

<div class="modal-overlay" id="viewFarmerModal" onclick="if(event.target === this) farmersCloseModal('viewFarmerModal')">
<div class="modal-content modal-sm" style="max-width: 560px;">
    <div class="modal-header">
        <h3><i class="fas fa-eye"></i> Farmer Details</h3>
        <button class="btn-close" onclick="farmersCloseModal('viewFarmerModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-body" id="viewFarmerBody" tabindex="0" role="region" aria-label="Farmer details"></div>
    <div class="modal-footer">
        <button class="btn-cancel" onclick="farmersCloseModal('viewFarmerModal')"><i class="fas fa-times"></i> Close</button>
    </div>
</div>
</div>

<div class="modal-overlay" id="editFarmerModal" onclick="if(event.target === this) farmersCloseModal('editFarmerModal')">
<div class="modal-content" style="max-width: 780px;">
    <div class="modal-header">
        <h3><i class="fas fa-edit"></i> Edit Farmer</h3>
        <button class="btn-close" onclick="farmersCloseModal('editFarmerModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.farmers.update') }}">
            @csrf
            <div class="form-section-title">Basic Information</div>
            <div class="form-row">
                <div class="form-group"><label for="ef_farmer_id">Farmer ID</label><input type="text" name="farmer_id" id="ef_farmer_id" readonly class="input-readonly" autocomplete="off"></div>
                <div class="form-group"><label for="ef_name">Full Name *</label><input type="text" name="name" id="ef_name" required autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_area">Irrigation Area *</label><select name="irrigation_area" id="ef_area" required>@foreach($areas as $a)<option value="{{ $a->area_code }}">{{ $a->area_code }} — {{ $a->area_name }}{{ $a->location ? ' ('.$a->location.')' : '' }}</option>@endforeach</select></div>
                <div class="form-group"><label for="ef_contact">Contact *</label><input type="text" name="contact" id="ef_contact" required autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_email">Email</label><input type="email" name="email" id="ef_email" autocomplete="off"></div>
                <div class="form-group"><label for="ef_dob">Date of Birth</label><input type="date" name="date_of_birth" id="ef_dob" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group full-width"><label for="ef_address">Address</label><input type="text" name="address" id="ef_address" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_farm_size">Farm Size (ha)</label><input type="number" name="farm_size" id="ef_farm_size" step="0.01" min="0" autocomplete="off"></div>
                <div class="form-group"><label for="ef_crop_type">Crop Type</label><select name="crop_type" id="ef_crop_type"><option value="">—</option><option>Rice</option><option>Corn</option><option>Vegetables</option><option>Mixed</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_status">Status</label><select name="status" id="ef_status"><option>Active</option><option>Inactive</option></select></div>
                <div class="form-group"><label for="ef_civil_status">Civil Status</label><select name="civil_status" id="ef_civil_status"><option value="">—</option><option>Single</option><option>Married</option><option>Widowed</option><option>Separated</option></select></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_occupation">Occupation</label><input type="text" name="occupation" id="ef_occupation" autocomplete="off"></div>
                <div class="form-group"><label for="ef_spouse">Spouse Name</label><input type="text" name="spouse_name" id="ef_spouse" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_tenurial">Tenurial Status</label><input type="text" name="tenurial_status" id="ef_tenurial" maxlength="50" placeholder="e.g. Tag-iya, Agsador" autocomplete="off"></div>
                <div class="form-group"><label for="ef_children">No. of Children</label><input type="number" name="num_children" id="ef_children" min="0" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_total_paid">Total Paid (₱)</label><input type="number" name="total_paid" id="ef_total_paid" step="0.01" min="0" autocomplete="off"></div>
                <div class="form-group"><label for="ef_mem_fee">Membership Fee (₱)</label><input type="number" name="membership_fee_paid" id="ef_mem_fee" step="0.01" min="0" autocomplete="off"></div>
                <div class="form-group"><label for="ef_receipt_no">Membership Receipt #</label><input type="text" name="receipt_no" id="ef_receipt_no" autocomplete="off"></div>
                <div class="form-group"><label for="ef_date_pay">Date of Payment</label><input type="date" name="date_of_payment" id="ef_date_pay" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group full-width"><label for="ef_notes">Notes</label><textarea name="notes" id="ef_notes" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="farmersCloseModal('editFarmerModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Farmer</button>
            </div>
        </form>
    </div>
</div>
</div>

<div class="modal-overlay" id="editHistoryModal" onclick="if(event.target === this) farmersCloseModal('editHistoryModal')">
<div class="modal-content modal-sm">
    <div class="modal-header">
        <h3><i class="fas fa-edit"></i> Edit Registration Status</h3>
        <button class="btn-close" onclick="farmersCloseModal('editHistoryModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.farmers.editHistory') }}" onsubmit="return farmersConfirmHistoryChange()">
            @csrf
            <input type="hidden" name="reg_id" id="eh_reg_id" autocomplete="off">
            <div class="form-row">
                <div class="form-group full-width"><label for="eh_farmer_name">Farmer</label><input type="text" id="eh_farmer_name" readonly class="input-readonly" autocomplete="off"></div>
                <div class="form-group full-width"><label for="eh_status">Review Status</label><select name="review_status" id="eh_status"><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select></div>
                <div class="form-group full-width"><label for="eh_note">Review Note</label><textarea name="review_note" id="eh_note" rows="2" placeholder="Reason or notes..."></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="farmersCloseModal('editHistoryModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>
</div>

<div class="modal-overlay" id="viewRegFormModal" onclick="if(event.target === this) farmersCloseModal('viewRegFormModal')">
<div class="modal-content" style="max-width: 700px;">
    <div class="modal-header">
        <h3><i class="fas fa-file-alt"></i> Submitted Registration Form</h3>
        <button class="btn-close" onclick="farmersCloseModal('viewRegFormModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-body" id="viewRegFormBody"></div>
    <div class="modal-footer">
        <button class="btn-cancel" onclick="farmersCloseModal('viewRegFormModal')"><i class="fas fa-times"></i> Close</button>
    </div>
</div>
</div>

@endsection