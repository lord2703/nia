@extends('layouts.collector')
@section('title', 'Overdue')
@section('page_title', 'Overdue Accounts')

{{-- No @section('styles') — overdue.css loaded in layout.
     All previously-inline CSS moved to public/css/collector/overdue.css
     All previously-inline JS moved to public/js/collector/overdue.js --}}

@section('content')
@if(request('msg'))
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#27ae60;color:#fff;padding:12px 20px;border-radius:8px;z-index:9999;font-weight:600;display:flex;align-items:center;gap:8px;">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['paid'=>'Marked as Paid successfully.','pending'=>'Moved to Pending.','deleted'=>'Record deleted.']; @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
    @if(request('paid_receipt'))
        Receipt <strong>{{ request('paid_receipt') }}</strong> cleared.
    @endif
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3500)</script>
@endif

<section class="overdue-section">
    {{-- Title removed — already shown in top-bar --}}

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Overdue Amount</span>
                <span class="stat-value">&#8369;{{ number_format($total_overdue_amount, 0) }}</span>
                <span class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Needs collection</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#e74c3c,#c0392b);"><i class="fas fa-exclamation-circle"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Overdue Records</span>
                <span class="stat-value">{{ number_format($total_overdue_records) }}</span>
                <span class="stat-change negative"><i class="fas fa-list"></i> Total entries</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#e67e22,#d35400);"><i class="fas fa-file-invoice"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Farmers Affected</span>
                <span class="stat-value">{{ number_format($total_farmers_overdue) }}</span>
                <span class="stat-change negative"><i class="fas fa-users"></i> Unique farmers</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#9b59b6,#8e44ad);"><i class="fas fa-users"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Highest Overdue</span>
                <span class="stat-value">&#8369;{{ number_format($highest_overdue, 0) }}</span>
                <span class="stat-change negative"><i class="fas fa-arrow-up"></i> Single record</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#e74c3c,#c0392b);"><i class="fas fa-arrow-up"></i></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="table-controls">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search receipt #, farmer..."
                value="{{ $search }}" onkeyup="overdueApplyFilters()">
        </div>
        <button class="btn-filter" onclick="overdueToggleEl('areaFilter')">
            <i class="fas fa-map-marker-alt"></i> Area
        </button>
        <button class="btn-date-range" onclick="overdueToggleEl('dateFilter')">
            <i class="fas fa-calendar-alt"></i> Date Range
        </button>
    </div>

    <div id="areaFilter" style="display:none;margin-bottom:14px;">
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <button class="filter-chip {{ $filter_area==='' ? 'active':'' }}" onclick="overdueSetArea('',this)">All Areas</button>
            @foreach($areas as $a)
            <button class="filter-chip {{ $filter_area===$a ? 'active':'' }}" onclick="overdueSetArea('{{ $a }}',this)">{{ $a }}</button>
            @endforeach
        </div>
    </div>

    <div class="date-filter" id="dateFilter" style="display:none;">
        <div class="date-filter-inner">
            <div class="date-group"><label for="dateFrom">From</label><input type="date" id="dateFrom" value="{{ $filter_from }}" onchange="overdueApplyFilters()"></div>
            <div class="date-group"><label for="dateTo">To</label><input type="date" id="dateTo" value="{{ $filter_to }}" onchange="overdueApplyFilters()"></div>
            <button class="btn-clear" onclick="overdueClearDateFilter()"><i class="fas fa-times"></i> Clear</button>
        </div>
    </div>

    <!-- Table -->
    <div class="table-card">
        <div class="table-container">
            <table class="data-table" id="overdueTable">
                <thead>
                    <tr>
                        <th>#</th><th>Receipt #</th><th>Farmer</th><th>Area</th>
                        <th>Due Date</th><th>Amount</th><th>Contact</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($overdue_list as $i => $r)
                    <tr data-date="{{ $r->contribution_date }}">
                        <td>{{ $i + 1 }}</td>
                        <td><strong>{{ $r->receipt_no }}</strong></td>
                        <td>
                            {{ $r->farmer_name ?? $r->farmer_id }}
                            <div style="font-size:12px;color:#7f8c8d;">{{ $r->farmer_id }}</div>
                        </td>
                        <td>{{ $r->irrigation_area ?? '—' }}</td>
                        <td>
                            <span style="color:#e74c3c;font-weight:600;">{{ $r->contribution_date }}</span>
                        </td>
                        <td class="td-amount" style="color:#e74c3c;font-weight:700;">
                            &#8369;{{ number_format($r->amount, 2) }}
                        </td>
                        <td>{{ $r->farmer_contact ?? '—' }}</td>
                        <td>
                            <div class="action-group">
                                <button class="btn-icon btn-icon-edit" title="Mark as Paid"
                                    onclick='overdueOpenMarkPaid(@json($r))' style="color:#27ae60;">
                                    <i class="fas fa-check-circle"></i>
                                </button>
                                <button class="btn-icon" title="Move to Pending"
                                    onclick='overdueMarkPending({{ $r->id }})' style="color:#f39c12;">
                                    <i class="fas fa-clock"></i>
                                </button>
                                <button class="btn-icon btn-icon-delete" title="Delete"
                                    onclick='overdueConfirmDelete({{ $r->id }}, "{{ $r->receipt_no }}")'>
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="no-records">
                        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:32px;color:#27ae60;">
                            <i class="fas fa-check-circle" style="font-size:32px;margin-bottom:8px;"></i>
                            No overdue accounts. Great job!
                        </div>
                    </td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- MARK PAID MODAL -->
<div class="modal-overlay" id="markPaidModal">
<div class="modal-box modal-sm">
    <div class="modal-head">
        <h3><i class="fas fa-check-circle"></i> Mark as Paid</h3>
        <button class="btn-modal-close" onclick="overdueCloseModal('markPaidModal')"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST" action="{{ route('collector.overdue.markPaid') }}">
        @csrf
        <input type="hidden" name="id" id="mp_id">
        <input type="hidden" name="farmer_id" id="mp_farmer_id">
        <input type="hidden" name="amount" id="mp_amount">
        <div class="modal-body" style="padding:18px 22px;">
            <p style="font-size:14px;color:#2c3e50;margin-bottom:14px;">
                Mark receipt <strong id="mp_receipt" style="color:#27ae60;"></strong> as Paid?
            </p>
            <div class="form-field">
                <label class="form-label" for="mp_method"><i class="fas fa-credit-card"></i> Payment Method</label>
                <select name="payment_method" id="mp_method" class="form-select">
                    <option value="">— Select Method —</option>
                    <option value="Cash">Cash</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="GCash">GCash</option>
                    
                </select>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn-modal-cancel" onclick="overdueCloseModal('markPaidModal')"><i class="fas fa-times"></i> Cancel</button>
            <button type="submit" class="btn-modal-submit" style="background:linear-gradient(135deg,#2ecc71,#27ae60);">
                <i class="fas fa-check"></i> Confirm Paid
            </button>
        </div>
    </form>
</div>
</div>

<!-- MARK PENDING FORM -->
<form method="POST" action="{{ route('collector.overdue.markPending') }}" id="pendingForm" style="display:none;">
    @csrf
    <input type="hidden" name="id" id="pf_id">
</form>

<!-- DELETE FORM -->
<form method="POST" action="{{ route('collector.overdue.destroy') }}" id="deleteForm" style="display:none;">
    @csrf
    <input type="hidden" name="id" id="df_id">
</form>
@endsection