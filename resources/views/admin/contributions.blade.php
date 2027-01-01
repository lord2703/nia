@extends('layouts.admin')
@section('title', 'Contributions')
@section('page_title', 'Contributions')

@section('content')
<link rel="stylesheet" href="@asset('css/admin/contributions.css')">

@if(request('msg'))
<div id="pageToast" style="position: fixed; top: 80px; right: 24px; background: #15803d; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-check-circle"></i>
    @php $msgs = ['added' => 'Contribution added.', 'updated' => 'Contribution updated.', 'voided' => 'Receipt voided. It stays on record but no longer counts in any total.']; @endphp
    {{ $msgs[request('msg')] ?? '' }}
</div>
<script>(t => setTimeout(() => t?.remove(), 3500))(document.getElementById('pageToast'))</script>
@endif

@if($errors->any())
<div id="pageErrorToast" style="position: fixed; top: 80px; right: 24px; background: #b42a1d; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
</div>
<script>(t => setTimeout(() => t?.remove(), 5000))(document.getElementById('pageErrorToast'))</script>
@endif

<section class="contributions-section">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-label">Total Collected</div>
                <div class="stat-value">&#8369;{{ number_format($total_paid, 0) }}</div>
                <div class="stat-change positive"><i class="fas fa-check-circle"></i> Paid contributions</div>
            </div>
            <div class="stat-icon green"><i class="fas fa-coins"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-label">Total Records</div>
                <div class="stat-value">{{ number_format($total_records) }}</div>
                <div class="stat-change"><i class="fas fa-list"></i> All entries</div>
            </div>
            <div class="stat-icon blue"><i class="fas fa-database"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-label">Pending Amount</div>
                <div class="stat-value">&#8369;{{ number_format($total_pending, 0) }}</div>
                <div class="stat-change"><i class="fas fa-hourglass-half"></i> {{ $pending_count }} {{ Str::plural('record', $pending_count) }}</div>
            </div>
            <div class="stat-icon orange"><i class="fas fa-hourglass-half"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-label">Overdue Amount</div>
                <div class="stat-value">&#8369;{{ number_format($total_overdue, 0) }}</div>
                <div class="stat-change negative"><i class="fas fa-exclamation-circle"></i> {{ $overdue_count }} {{ Str::plural('record', $overdue_count) }}</div>
            </div>
            <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>

    <div class="controls-card">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Receipt #, farmer name, season..." value="{{ $search }}" aria-label="Search contributions" autocomplete="off" data-live-search="search">
        </div>
        @include('partials.filter-menu', ['name' => 'Status', 'icon' => 'fa-filter', 'current' => $filter_status, 'pick' => 'setStatus',
            'options' => ['' => 'All', 'Paid' => 'Paid', 'Pending' => 'Pending', 'Overdue' => 'Overdue', 'Voided' => 'Voided']])
        @include('partials.date-menu', ['from' => $filter_from, 'to' => $filter_to])
        <div class="toolbar-actions">
            @include('partials.import-dialog', ['type' => 'contributions', 'help' => 'Import the farmers first. receipt_no, farmer_id, contribution_date, amount and status (Paid, Pending or Overdue) are required. No "Payment Received" emails are sent for imported records.'])
            <button class="btn-add-contribution" onclick="openAdd()">
                <i class="fas fa-plus"></i> Add Contribution
            </button>
        </div>
    </div>

    @include('partials.import-result')

    <div class="live-results" data-live-results>
    <div class="table-card">
        <div class="table-container">
            <table class="data-table" id="contributionsTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Receipt #</th>
                        <th>Farmer</th>
                        <th>Season</th>
                        <th>Date</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Method</th>
                        <th>Remarks</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($contributions as $i => $c)
                    <tr data-status="{{ $c->status }}" data-date="{{ $c->contribution_date }}">
                        <td>{{ $offset + $i + 1 }}</td>
                        <td><strong>{{ $c->receipt_no }}</strong></td>
                        <td>
                            {{ $c->farmer_name ?? $c->farmer_id }}
                            <div style="font-size: 12px; color: var(--text-soft);">{{ $c->farmer_id }}</div>
                        </td>
                        <td>
                            @if($c->cropping_season)
                                <span style="font-size: 12px; background: rgba(46, 204, 113, 0.12); color: var(--brand-text); padding: 2px 8px; border-radius: 20px; font-weight: 600; white-space: nowrap;">{{ $c->cropping_season }}</span>
                            @else
                                <span style="color: var(--text-soft);">—</span>
                            @endif
                        </td>
                        <td>{{ $c->contribution_date }}</td>
                        <td style="font-weight: 700; color: var(--brand-text);">&#8369;{{ number_format($c->amount, 2) }}</td>
                        <td><span class="status-badge {{ strtolower($c->status) }}">{{ $c->status }}</span></td>
                        <td>{{ $c->payment_method ?? '—' }}</td>
                        <td>{{ $c->remarks ?? '—' }}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-view" onclick='openView(@json($c))' aria-label="View" title="View"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                {{-- Voided receipts are kept for the record but can't be edited or voided again. --}}
                                @if($c->status !== 'Voided')
                                <button class="btn-action btn-edit" onclick='openEdit(@json($c))' aria-label="Edit" title="Edit"><i class="fas fa-edit" aria-hidden="true"></i></button>
                                <button class="btn-action btn-delete" onclick='contributionsConfirmVoid({{ $c->id }}, @json($c->receipt_no))' aria-label="Void" title="Void"><i class="fas fa-ban" aria-hidden="true"></i></button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="no-records"><i class="fas fa-inbox"></i> No contributions found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($total > 0)
    <div class="pagination">
        <div class="pagination-info">
            Showing {{ $total === 0 ? 0 : $offset + 1 }}–{{ min($offset + $per_page, $total) }} of {{ number_format($total) }} record(s)
        </div>
        <div class="pagination-controls">
            <button onclick="adminContribGoPage(1)" class="page-btn {{ $current_page <= 1 ? 'disabled' : '' }}" aria-label="First page"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
            <button onclick="adminContribGoPage({{ $current_page - 1 }})" class="page-btn {{ $current_page <= 1 ? 'disabled' : '' }}" aria-label="Previous page"><i class="fas fa-angle-left" aria-hidden="true"></i></button>
            @for($p = max(1, $current_page - 2); $p <= min($total_pages, $current_page + 2); $p++)
                <button onclick="adminContribGoPage({{ $p }})" class="page-btn {{ $p === $current_page ? 'active' : '' }}">{{ $p }}</button>
            @endfor
            <button onclick="adminContribGoPage({{ $current_page + 1 }})" class="page-btn {{ $current_page >= $total_pages ? 'disabled' : '' }}" aria-label="Next page"><i class="fas fa-angle-right" aria-hidden="true"></i></button>
            <button onclick="adminContribGoPage({{ $total_pages }})" class="page-btn {{ $current_page >= $total_pages ? 'disabled' : '' }}" aria-label="Last page"><i class="fas fa-angle-double-right" aria-hidden="true"></i></button>
        </div>
    </div>
    @endif
    </div>
</section>

<div class="modal-overlay" id="addContributionModal" onclick="if(event.target === this) contributionsCloseModal('addContributionModal')">
    <div class="modal-content" style="max-width: 780px; width: 95%;">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add Contribution</h3>
            <button class="btn-close" onclick="contributionsCloseModal('addContributionModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>

        <form method="POST" action="{{ route('admin.contributions.store') }}" id="addContribForm" onsubmit="return contributionsValidateAdd(this)">
            @csrf
            <div class="add-contribution-columns">

                <div class="modal-form">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                        <div>
                            <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="a_receipt_no">Receipt #</label>
                            <input type="text" id="a_receipt_no" name="receipt_no"
                                class="form-input" value="{{ $next_receipt ?? 'C001' }}"
                                oninput="updateAddPreview()" required>
                            <input type="hidden" id="a_invoice_no" name="invoice_no" value="{{ $next_invoice ?? '0000001' }}">
                        </div>
                        <div>
                            <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="a_date">Date</label>
                            <input type="date" id="a_date" name="contribution_date"
                                class="form-input" value="{{ \App\Helpers\DateHelper::now()->toDateString() }}"
                                onchange="updateAddPreview()" required>
                        </div>
                    </div>

                    <div style="margin-bottom: 12px; position: relative;">
                        <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="farmerSearch">Farmer</label>

                        <input type="hidden" id="a_farmer_id" name="farmer_id">

                        <div style="position: relative;">
                            <input type="text" id="farmerSearch"
                                placeholder="Search by name or farmer ID..."
                                autocomplete="off"
                                class="form-input"
                                style="padding-right: 36px;"
                                oninput="filterFarmerDropdown(this.value)"
                                onfocus="openFarmerDropdown()"
                                onkeydown="farmerSearchKeydown(event)">
                            <i class="fas fa-search" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); color: var(--text-soft); pointer-events: none; font-size: 13px;"></i>
                        </div>

                        <div id="farmerDropdown" class="farmer-dropdown-panel"
                             style="display: none; position: absolute; z-index: 999; width: 100%; max-height: 200px; overflow-y: auto;">
                        </div>

                        {{-- Built first: @json() splits its argument on commas, which would drop its safe-encoding flags. --}}
                        @php($farmerOptions = $farmers->map(fn ($f) => ['id' => $f->farmer_id, 'name' => $f->name]))
                        <script id="farmerData" type="application/json">
                            @json($farmerOptions)
                        </script>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                        <div>
                            <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="a_amount">Amount (₱)</label>
                            <input type="number" id="a_amount" name="amount"
                                class="form-input" placeholder="0.00" step="0.01" min="0"
                                oninput="updateAddPreview()" required>
                        </div>
                        <div>
                            <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="a_season">Cropping Season</label>
                            <select id="a_season" name="cropping_season" class="form-input" onchange="updateAddPreview()">
                                <option value="">— Select Season —</option>
                                <option value="Wet Season">Wet Season</option>
                                <option value="Dry Season">Dry Season</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                        <div>
                            <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="a_status">Status</label>
                            <select id="a_status" name="status" class="form-input" onchange="updateAddPreview()" required>
                                <option value="Paid">Paid</option>
                                <option value="Pending">Pending</option>
                                <option value="Overdue">Overdue</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="a_method">Payment Method</label>
                            <select id="a_method" name="payment_method" class="form-input" onchange="updateAddPreview(); toggleGcashQr('a_method', 'a_gcash_qr_wrap');">
                                <option value="">— Select Method —</option>
                                <option value="Cash">Cash</option>
                                <option value="GCash">GCash</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 12px;">
                        <label style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; display: block; margin-bottom: 4px;" for="a_remarks">Remarks</label>
                        <textarea id="a_remarks" name="remarks" class="form-input" rows="2"
                            placeholder="Optional notes..." oninput="updateAddPreview()"></textarea>
                    </div>

                    <div id="a_gcash_qr_wrap" style="display:none;margin-bottom:12px;padding:14px;background:var(--green-soft);border:1px solid var(--green-line);border-radius:10px;text-align:center;">
                        <div style="font-size:11px;font-weight:700;color:var(--brand-text);text-transform:uppercase;margin-bottom:8px;">
                            <i class="fas fa-qrcode"></i> Scan to Pay via GCash
                        </div>
                        @if(!empty($gcash_qr_image))
                            <img src="{{ $gcash_qr_image }}" alt="GCash QR" style="width:140px;height:140px;object-fit:contain;background:#fff;border-radius:8px;padding:6px;border:1px solid #d1e8d9;">
                        @else
                            <div style="font-size:12px;color:var(--text-soft);padding:10px;">
                                No GCash QR code has been uploaded yet.
                                <a href="{{ route('admin.settings.index', ['tab' => 'contributions']) }}" style="color:var(--brand-text);font-weight:600;">Upload one in Settings</a>.
                            </div>
                        @endif
                    </div>
                </div>

                <div class="add-contribution-preview">
                    <div style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase; letter-spacing: 0.6px; display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-eye" style="color: var(--brand-text);"></i> Live Receipt Preview
                    </div>

                    <div style="background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 20px; font-family: 'Courier New', monospace; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);">
                        <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 2px dashed var(--line-strong);">
                            <i class="fas fa-water" style="font-size: 22px; color: var(--brand-text); margin-bottom: 6px;"></i>
                            <div style="font-size: 14px; font-weight: 900; color: var(--brand-text); letter-spacing: 2px;">BFIA PORTAL</div>
                            <div style="font-size: 10px; color: var(--text-soft); margin-top: 2px;">Barbaza Farmers Irrigators Association</div>
                            <div id="arv_receipt" style="font-size: 13px; font-weight: 800; color: var(--brand-text); margin-top: 6px; letter-spacing: 1px;">{{ $next_receipt ?? 'C001' }}</div>
                            <div id="arv_invoice" style="font-size: 10px; color: var(--text-soft); margin-top: 2px; letter-spacing: 1px;">Invoice No. {{ $next_invoice ?? '0000001' }}</div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0;">
                            <div style="display: flex; justify-content: space-between; padding: 5px 0; font-size: 12px; border-bottom: 1px dotted var(--line);">
                                <span style="color: var(--text-soft);">Farmer</span>
                                <span id="arv_farmer" style="font-weight: 700; color: var(--text); text-align: right; max-width: 60%;">—</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 5px 0; font-size: 12px; border-bottom: 1px dotted var(--line);">
                                <span style="color: var(--text-soft);">Date</span>
                                <span id="arv_date" style="font-weight: 700; color: var(--text);">{{ \App\Helpers\DateHelper::now()->toDateString() }}</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 5px 0; font-size: 12px; border-bottom: 1px dotted var(--line);">
                                <span style="color: var(--text-soft);">Season</span>
                                <span id="arv_season" style="font-weight: 700; color: var(--text);">—</span>
                            </div>
                            <div style="display: flex; justify-content: space-between; padding: 5px 0; font-size: 12px; border-bottom: 1px dotted var(--line);">
                                <span style="color: var(--text-soft);">Method</span>
                                <span id="arv_method" style="font-weight: 700; color: var(--text);">—</span>
                            </div>
                            <div id="arv_remarks_row" style="display: none; flex-direction: column; padding: 5px 0; font-size: 12px; border-bottom: 1px dotted var(--line);">
                                <span style="color: var(--text-soft); margin-bottom: 2px;">Remarks</span>
                                <span id="arv_remarks" style="font-weight: 600; color: var(--text); font-size: 11px;"></span>
                            </div>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 12px; margin-top: 4px; border-top: 2px dashed var(--line-strong);">
                            <span style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase;">Amount</span>
                            <span id="arv_amount" style="font-size: 18px; font-weight: 900; color: var(--brand-text);">₱0.00</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; align-items: center; padding-top: 8px;">
                            <span style="font-size: 11px; font-weight: 700; color: var(--text-soft); text-transform: uppercase;">Status</span>
                            <span id="arv_status" class="rv-paid" style="font-weight: 700; font-size: 13px;">Paid</span>
                        </div>
                    </div>

                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                        <span style="font-size: 10px; background: var(--green-soft); color: var(--brand-text); padding: 2px 8px; border-radius: 10px; font-weight: 700;">● Paid</span>
                        <span style="font-size: 10px; background: var(--orange-soft); color: var(--orange-text); padding: 2px 8px; border-radius: 10px; font-weight: 700;">● Pending</span>
                        <span style="font-size: 10px; background: var(--red-soft); color: var(--red-text); padding: 2px 8px; border-radius: 10px; font-weight: 700;">● Overdue</span>
                    </div>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="contributionsCloseModal('addContributionModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" class="btn-cancel" onclick="printAddPreview()">
                    <i class="fas fa-print"></i> Print Preview
                </button>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal-overlay" id="viewContributionModal" onclick="if(event.target === this) contributionsCloseModal('viewContributionModal')">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> View Contribution</h3>
            <button class="btn-close" onclick="contributionsCloseModal('viewContributionModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="modal-body" id="viewBody"></div>
        <div class="modal-footer">
            <button type="button" class="btn-cancel" onclick="contributionsCloseModal('viewContributionModal')">
                <i class="fas fa-times"></i> Close
            </button>
            <button type="button" class="btn-submit" onclick="printViewContribution()">
                <i class="fas fa-print"></i> Print Receipt
            </button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="editContributionModal" onclick="if(event.target === this) contributionsCloseModal('editContributionModal')">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Contribution</h3>
            <button class="btn-close" onclick="contributionsCloseModal('editContributionModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="modal-form">
            <form method="POST" action="{{ route('admin.contributions.update') }}">
                @csrf
                <input type="hidden" name="id" id="e_id">
                <div class="form-row">
                    <div class="form-group"><label for="e_receipt_display">Receipt #</label><input type="text" id="e_receipt_display" class="input-readonly" disabled></div>
                    <div class="form-group"><label for="e_farmer_display">Farmer ID</label><input type="text" id="e_farmer_display" class="input-readonly" disabled></div>
                    <div class="form-group"><label for="e_date">Date</label><input type="date" name="contribution_date" id="e_date" required></div>
                    <div class="form-group"><label for="e_amount">Amount (₱)</label><input type="number" name="amount" id="e_amount" step="0.01" min="0" required></div>
                    <div class="form-group">
                        <label for="e_season">Cropping Season</label>
                        <select name="cropping_season" id="e_season">
                            <option value="">— Select Season —</option>
                            <option value="Wet Season">Wet Season</option>
                            <option value="Dry Season">Dry Season</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="e_status">Status</label>
                        <select name="status" id="e_status" required>
                            <option value="Paid">Paid</option>
                            <option value="Pending">Pending</option>
                            <option value="Overdue">Overdue</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="e_method">Payment Method</label>
                        <select name="payment_method" id="e_method" onchange="toggleGcashQr('e_method', 'e_gcash_qr_wrap');">
                            <option value="">— Select Method —</option>
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                        </select>
                    </div>
                    <div class="form-group full-width"><label for="e_remarks">Remarks</label><textarea name="remarks" id="e_remarks" rows="2"></textarea></div>

                    <div id="e_gcash_qr_wrap" class="form-group full-width" style="display:none;margin-bottom:0;padding:14px;background:var(--green-soft);border:1px solid var(--green-line);border-radius:10px;text-align:center;">
                        <div style="font-size:11px;font-weight:700;color:var(--brand-text);text-transform:uppercase;margin-bottom:8px;">
                            <i class="fas fa-qrcode"></i> Scan to Pay via GCash
                        </div>
                        @if(!empty($gcash_qr_image))
                            <img src="{{ $gcash_qr_image }}" alt="GCash QR" style="width:140px;height:140px;object-fit:contain;background:#fff;border-radius:8px;padding:6px;border:1px solid #d1e8d9;">
                        @else
                            <div style="font-size:12px;color:var(--text-soft);padding:10px;">
                                No GCash QR code has been uploaded yet.
                                <a href="{{ route('admin.settings.index', ['tab' => 'contributions']) }}" style="color:var(--brand-text);font-weight:600;">Upload one in Settings</a>.
                            </div>
                        @endif
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="contributionsCloseModal('editContributionModal')"><i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal-overlay" id="voidContributionModal" onclick="if(event.target === this) contributionsCloseModal('voidContributionModal')">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3><i class="fas fa-ban"></i> Void Receipt</h3>
            <button class="btn-close" onclick="contributionsCloseModal('voidContributionModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST" action="{{ route('admin.contributions.void') }}">
                @csrf
                <input type="hidden" name="id" id="void_id">
                <p style="font-size: 15px; color: var(--text); margin: 0 0 8px;">Void receipt <strong id="void_receipt" style="color: var(--red-text);"></strong>?</p>
                <p style="font-size: 13px; color: var(--text-soft); margin: 0 0 14px;">The receipt stays on record marked "Voided" and no longer counts in any total. Its number is never reused.</p>
                <div class="form-group">
                    <label for="void_reason">Reason *</label>
                    <textarea id="void_reason" name="reason" rows="2" maxlength="500" required placeholder="e.g. Wrong amount entered; replaced by C015"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="contributionsCloseModal('voidContributionModal')"><i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" class="btn-submit" style="background: linear-gradient(135deg, #c0392b, #a93226); box-shadow: 0 4px 14px rgba(231, 76, 60, 0.3);"><i class="fas fa-ban"></i> Void Receipt</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection