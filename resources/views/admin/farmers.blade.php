@extends('layouts.admin')
@section('title', 'Farmers')
@section('page_title', 'Farmers')

@section('content')
<link rel="stylesheet" href="@asset('css/admin/farmers.css')">

@if(request('msg'))
@php
    $msgs = [
        'added'            => 'Farmer registered successfully.',
        'updated'          => 'Farmer updated successfully.',
        'deleted'          => 'Farmer deleted.',
        'approved'         => 'Registration approved.',
        'rejected'         => 'Registration rejected.',
        'history_updated'  => 'Registration history updated.',
        'keep_payments'    => 'Not deleted: this farmer has payment records, which must be kept. Set their status to Inactive instead.',
    ];
    $msgIsError = request('msg') === 'keep_payments';
@endphp
<div id="pageToast" class="toast-success {{ $msgIsError ? 'toast-error' : '' }}" role="{{ $msgIsError ? 'alert' : 'status' }}">
    <i class="fas fa-{{ $msgIsError ? 'exclamation-circle' : 'check-circle' }}"></i>
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>(t => setTimeout(() => t?.remove(), {{ $msgIsError ? 7000 : 3500 }}))(document.getElementById('pageToast'))</script>
@endif

@if($errors->any())
<div id="pageErrorToast" class="toast-success" style="background: #e74c3c;">
    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
</div>
<script>(t => setTimeout(() => t?.remove(), 5000))(document.getElementById('pageErrorToast'))</script>
@endif

<section class="farmers-section">

    <div class="farmers-card page-tabs">
        <div class="tab-list">
            <button class="quick-tab-btn {{ !in_array(request('tab'), ['pending', 'history']) ? 'active' : '' }}" onclick="switchTab('tab-all', this)">
                <i class="fas fa-users"></i> All Farmers
            </button>
            <button class="quick-tab-btn {{ request('tab') === 'pending' ? 'active' : '' }}" onclick="switchTab('tab-pending', this)">
                <i class="fas fa-hourglass-half"></i> Pending Registrations
                @if(isset($pending_reg_count) && $pending_reg_count > 0)
                    <span class="nav-badge">{{ $pending_reg_count }}</span>
                @endif
            </button>
            <button class="quick-tab-btn {{ request('tab') === 'history' ? 'active' : '' }}" onclick="switchTab('tab-history', this)">
                <i class="fas fa-history"></i> Registration History
            </button>
        </div>
        <div class="toolbar-actions">
            @include('partials.import-dialog', ['type' => 'farmers', 'help' => 'name, irrigation_area (area code, e.g. IA-001) and contact are required. Leave farmer_id blank to get the next ID automatically. Dates can be YYYY-MM-DD or MM/DD/YYYY.'])
            <a href="{{ route('admin.farmers.create') }}" class="btn-add-farmer">
                <i class="fas fa-plus"></i> Add Farmer
            </a>
        </div>
    </div>

    @include('partials.import-result')

    <div class="farmers-card">

        <div class="tab-content {{ !in_array(request('tab'), ['pending', 'history']) ? 'active' : '' }}" id="tab-all">
            <div class="card-toolbar">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Search by name, ID, area..." value="{{ request('search') }}" onkeyup="farmersApplyFilters()"></div>
                @include('partials.filter-menu', ['name' => 'Status', 'icon' => 'fa-filter', 'current' => '', 'pick' => 'setFarmerStatus',
                    'options' => ['' => 'All', 'Active' => 'Active', 'Inactive' => 'Inactive']])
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
                            <td colspan="8" class="no-records" style="text-align: center; padding: 48px 20px; color: var(--text-soft);">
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
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 48px; color: var(--text-soft);">
                    <i class="fas fa-check-circle" style="font-size: 40px; opacity: 0.3; margin-bottom: 12px;"></i>
                    <p>No pending registrations.</p>
                </div>
                @else
                @foreach($pending_registrations as $reg)
                @php
                    $sc = ['pending' => '#f59e0b', 'approved' => '#16a34a', 'rejected' => '#e74c3c'];
                    $borderColor = $sc[$reg->review_status] ?? '#94a3b8';
                @endphp
                <div class="pending-card" style="background: var(--surface); border: 1px solid var(--line); border-left: 4px solid {{ $borderColor }}; border-radius: 12px; padding: 16px 20px; margin-bottom: 12px; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 8px; margin-bottom: 10px;">
                        <div>
                            <div style="font-size: 15px; font-weight: 800; color: var(--text);">
                                {{ $reg->name }}
                                <span style="font-size: 12px; font-weight: 600; color: var(--text-soft);">({{ $reg->farmer_id }})</span>
                            </div>
                            <div style="font-size: 11px; color: var(--text-soft); margin-top: 3px; display: flex; align-items: center; gap: 10px;">
                                <span>
                                    <i class="fas fa-{{ $reg->submitted_by ? 'user-tie' : 'globe' }}"></i>
                                    {{ $reg->submitted_by ? ($reg->submittedBy?->full_name ?? 'Collector') : 'Self-Registered' }}
                                </span>
                                <span><i class="fas fa-clock"></i> {{ \App\Helpers\DateHelper::local($reg->submitted_at)->format('M d, Y g:i A') }}</span>
                            </div>
                        </div>
                        <span style="font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 20px; background: {{ $reg->review_status === 'approved' ? 'var(--green-soft)' : ($reg->review_status === 'rejected' ? 'var(--red-soft)' : 'var(--orange-soft)') }}; color: {{ $reg->review_status === 'approved' ? 'var(--brand-text)' : ($reg->review_status === 'rejected' ? 'var(--red-text)' : 'var(--orange-text)') }};">
                            {{ ucfirst($reg->review_status ?? 'pending') }}
                        </span>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 8px; margin-bottom: 12px; font-size: 12px;">
                        <div><span style="font-weight: 700; color: var(--text-soft); display: block; font-size: 11px;">Contact</span>{{ $reg->contact }}</div>
                        <div><span style="font-weight: 700; color: var(--text-soft); display: block; font-size: 11px;">Irrigation Area</span>{{ $reg->irrigation_area }}</div>
                        <div><span style="font-weight: 700; color: var(--text-soft); display: block; font-size: 11px;">Farm Size</span>{{ $reg->farm_size ? number_format($reg->farm_size, 2) . ' ha' : '—' }}</div>
                    </div>
                    @if($reg->review_status === 'pending')
                    <form id="approveForm{{ $reg->id }}" method="POST" action="{{ route('admin.farmers.approve') }}"
                          data-reject-url="{{ route('admin.farmers.reject') }}"
                          style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        @csrf
                        <input type="hidden" name="reg_id" value="{{ $reg->id }}">
                        <button type="button" class="btn-show-form" onclick='openViewRegForm(@json($reg))'
                            style="padding: 7px 14px; background: var(--surface-2); color: var(--text-soft); border: 1px solid var(--line-strong); border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-file-alt"></i> Show Form
                        </button>
                        <input type="text" name="review_note" placeholder="Optional review note..."
                            style="flex: 1; min-width: 180px; padding: 7px 12px; border: 1.5px solid var(--line-strong); border-radius: 8px; font-size: 12px; font-family: inherit; outline: none;">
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
                    <button type="button" class="btn-show-form" onclick='openViewRegForm(@json($reg))'
                        style="padding: 7px 14px; background: var(--surface-2); color: var(--text-soft); border: 1px solid var(--line-strong); border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-file-alt"></i> Show Form
                    </button>
                    @endif
                </div>
                @endforeach
                @endif
            </div>
        </div>

        <div class="tab-content {{ request('tab') === 'history' ? 'active' : '' }}" id="tab-history">

            <div id="historyBulkBar" style="display: none; align-items: center; gap: 10px; padding: 10px 14px; background: var(--orange-soft); border-bottom: 1px solid var(--orange-line); flex-wrap: wrap;">
                <span id="historySelectedCount" style="font-size: 13px; font-weight: 700; color: var(--orange-text);">0 selected</span>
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

{{-- The agreement's wording for the Paper Form tab; RegisterForm.paperFormHtml() fills in its blanks. --}}
<template id="agreementTemplate">@include('partials.registration.agreement')</template>

<div class="modal-overlay" id="viewFarmerModal" onclick="if(event.target === this) farmersCloseModal('viewFarmerModal')">
<div class="modal-content modal-sm" style="max-width: 560px;">
    <div class="modal-header">
        <h3><i class="fas fa-eye"></i> Farmer Details</h3>
        <button class="btn-close" onclick="farmersCloseModal('viewFarmerModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="view-tabs">
        <button type="button" data-view-tab="details" aria-pressed="true" onclick="farmersShowTab('viewFarmerModal', 'details')"><i class="fas fa-list" aria-hidden="true"></i> Details</button>
        <button type="button" data-view-tab="paper" aria-pressed="false" onclick="farmersShowTab('viewFarmerModal', 'paper')"><i class="fas fa-file-alt" aria-hidden="true"></i> Paper Form</button>
    </div>
    <div class="modal-body" id="viewFarmerBody" tabindex="0" role="region" aria-label="Farmer details"></div>
    <iframe class="paper-view" title="Membership form" sandbox="allow-same-origin" hidden></iframe>
    <div class="modal-footer">
        <button type="button" class="btn-submit" onclick="farmersPrintPaper('viewFarmerModal')"><i class="fas fa-print"></i> Print Form</button>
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
                <div class="form-group"><label for="ef_contact">Contact *</label><input type="text" name="contact" id="ef_contact" required autocomplete="off" data-digits-only inputmode="numeric" maxlength="20"></div>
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
                <div class="form-group"><label for="ef_total_paid">Total Paid (₱)</label><input type="number" id="ef_total_paid" step="0.01" min="0" autocomplete="off" readonly title="Paid receipts plus the membership fee; it updates by itself."></div>
                <div class="form-group"><label for="ef_mem_fee">Membership Fee (₱)</label><input type="number" name="membership_fee_paid" id="ef_mem_fee" step="0.01" min="0" autocomplete="off"></div>
                <div class="form-group"><label for="ef_receipt_no">Membership Receipt #</label><input type="text" name="receipt_no" id="ef_receipt_no" autocomplete="off"></div>
                <div class="form-group"><label for="ef_date_pay">Date of Payment</label><input type="date" name="date_of_payment" id="ef_date_pay" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_position">Posisyon sa IA</label><input type="text" name="position_in_ia" id="ef_position" maxlength="100" autocomplete="off"></div>
                <div class="form-group"><label for="ef_spouse_age">Edad (Asawa)</label><input type="number" name="spouse_age" id="ef_spouse_age" min="0" max="150" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group full-width"><label for="ef_livelihood">Palangitan-an magluwas sa pagpanguma</label><input type="text" name="other_livelihood" id="ef_livelihood" maxlength="150" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group full-width">
                    <label>Sahi sang Pagpanguma</label>
                    <div style="display:flex;gap:18px;flex-wrap:wrap;">
                        <label style="display:inline-flex;align-items:center;gap:6px;font-weight:500;"><input type="checkbox" name="sahi_aktwal" id="ef_sahi_aktwal" value="1" style="width:auto;"> Aktwal nga nagapanguma</label>
                        <label style="display:inline-flex;align-items:center;gap:6px;font-weight:500;"><input type="checkbox" name="sahi_ginasuhulan" id="ef_sahi_ginasuhulan" value="1" style="width:auto;"> May ginasuhulan</label>
                    </div>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_association">Irrigators' Association</label><input type="text" name="association_name" id="ef_association" maxlength="100" autocomplete="off"></div>
                <div class="form-group"><label for="ef_signature">Pirma sang Aplikante</label><input type="text" name="applicant_signature" id="ef_signature" maxlength="100" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_recommended">Ginrekomenda ni</label><input type="text" name="recommended_by" id="ef_recommended" maxlength="100" autocomplete="off"></div>
                <div class="form-group"><label for="ef_board_date">Miting sang Hunta Direkta</label><input type="date" name="board_meeting_date" id="ef_board_date" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_agreement_date">Petsa sang Kasugtanan</label><input type="date" name="agreement_date" id="ef_agreement_date" autocomplete="off"></div>
                <div class="form-group"><label for="ef_agreement_town">Banwa (Kasugtanan)</label><input type="text" maxlength="100" name="agreement_town" id="ef_agreement_town" autocomplete="off"></div>
                <div class="form-group"><label for="ef_irrigation_system">Irrigation System</label><input type="text" maxlength="100" name="irrigation_system" id="ef_irrigation_system" autocomplete="off"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label for="ef_spouse_signature">Pirma sang Bana/Asawa</label><input type="text" maxlength="100" name="spouse_signature" id="ef_spouse_signature" autocomplete="off"></div>
                <div class="form-group"><label for="ef_witness_signature">Pirma sang Saksi/Tag-iya</label><input type="text" maxlength="100" name="witness_signature" id="ef_witness_signature" autocomplete="off"></div>
            </div>
            <div id="ef_land" style="margin-bottom:16px;">
                @include('partials.registration.land-table')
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
    <div class="view-tabs">
        <button type="button" data-view-tab="details" aria-pressed="true" onclick="farmersShowTab('viewRegFormModal', 'details')"><i class="fas fa-list" aria-hidden="true"></i> Details</button>
        <button type="button" data-view-tab="paper" aria-pressed="false" onclick="farmersShowTab('viewRegFormModal', 'paper')"><i class="fas fa-file-alt" aria-hidden="true"></i> Paper Form</button>
    </div>
    <div class="modal-body" id="viewRegFormBody"></div>
    <iframe class="paper-view" title="Membership form" sandbox="allow-same-origin" hidden></iframe>
    <div class="modal-footer">
        <button type="button" class="btn-submit" onclick="farmersPrintPaper('viewRegFormModal')"><i class="fas fa-print"></i> Print Form</button>
        <button class="btn-cancel" onclick="farmersCloseModal('viewRegFormModal')"><i class="fas fa-times"></i> Close</button>
    </div>
</div>
</div>

@endsection