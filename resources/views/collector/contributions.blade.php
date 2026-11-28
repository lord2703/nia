@extends('layouts.collector')
@section('title', 'Contributions')
@section('page_title', 'Contributions')

@section('content')
@if(request('msg'))
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#15803d;color:#fff;padding:12px 20px;border-radius:8px;z-index:9999;font-weight:600;display:flex;align-items:center;gap:8px;">
    <i class="fas fa-check-circle"></i> Status updated successfully.
</div>
<script>(t => setTimeout(() => t?.remove(), 3000))(document.getElementById('pageToast'))</script>
@endif

<section class="contributions-section">
    <div class="section-header" style="justify-content:flex-end;">
        <div style="display:flex;gap:10px;">
            <a href="{{ route('collector.record.index') }}" class="btn-add-contribution">
                <i class="fas fa-plus"></i> Record Payment
            </a>
            <a data-live-results href="{{ route('collector.contributions.export', request()->query()) }}" class="btn-export">
                <i class="fas fa-download"></i> Export
            </a>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Collected</span>
                <span class="stat-value">&#8369;{{ number_format($total_paid, 0) }}</span>
                <span class="stat-change positive"><i class="fas fa-check-circle"></i> Paid</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#15803d,#166534);"><i class="fas fa-coins"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Records</span>
                <span class="stat-value">{{ number_format($total_records) }}</span>
                <span class="stat-change"><i class="fas fa-list"></i> All entries</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#1f5f8b,#174a6e);"><i class="fas fa-database"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Pending</span>
                <span class="stat-value">&#8369;{{ number_format($total_pending, 0) }}</span>
                <span class="stat-change warning"><i class="fas fa-hourglass-half"></i> {{ $pending_count }} {{ Str::plural('record', $pending_count) }}</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#a04a00,#8a3f00);"><i class="fas fa-hourglass-half"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Overdue</span>
                <span class="stat-value">&#8369;{{ number_format($total_overdue, 0) }}</span>
                <span class="stat-change negative"><i class="fas fa-exclamation-circle"></i> {{ $overdue_count }} {{ Str::plural('record', $overdue_count) }}</span>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#c0392b,#a93226);"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="table-controls">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Receipt #, farmer name..."
                value="{{ $search }}" aria-label="Search contributions" autocomplete="off" data-live-search="search">
        </div>
        <button class="btn-filter" onclick="collContribToggleEl('statusFilter')">
            <i class="fas fa-filter"></i> Status
        </button>
        <button class="btn-filter" onclick="collContribToggleEl('seasonFilter')">
            <i class="fas fa-seedling"></i> Season
        </button>
        <button class="btn-date-range" onclick="collContribToggleEl('dateFilter')">
            <i class="fas fa-calendar-alt"></i> Date Range
        </button>
    </div>

    <div id="statusFilter" style="display:none;margin-bottom:14px;">
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <button class="filter-chip {{ $filter_status === '' ? 'active' : '' }}" onclick="collContribSetStatus('all',this)">All</button>
            <button class="filter-chip {{ $filter_status === 'Paid' ? 'active' : '' }}" onclick="collContribSetStatus('Paid',this)">Paid</button>
            <button class="filter-chip {{ $filter_status === 'Pending' ? 'active' : '' }}" onclick="collContribSetStatus('Pending',this)">Pending</button>
            <button class="filter-chip {{ $filter_status === 'Overdue' ? 'active' : '' }}" onclick="collContribSetStatus('Overdue',this)">Overdue</button>
        </div>
    </div>

    <div id="seasonFilter" style="display:none;margin-bottom:14px;">
        <div style="display:flex;flex-wrap:wrap;gap:8px;">
            <button class="filter-chip {{ $filter_season === '' ? 'active' : '' }}"
                onclick="collContribSetSeason('',this)">All Seasons</button>
            @foreach($seasons as $s)
            <button class="filter-chip {{ $filter_season === $s ? 'active' : '' }}"
                onclick="collContribSetSeason('{{ $s }}',this)">{{ $s }}</button>
            @endforeach
        </div>
    </div>

    <div class="date-filter" id="dateFilter" style="display:none;">
        <div class="date-filter-inner">
            <div class="date-group"><label for="dateFrom">From</label><input type="date" id="dateFrom" value="{{ $filter_from }}" data-live-search="from"></div>
            <div class="date-group"><label for="dateTo">To</label><input type="date" id="dateTo" value="{{ $filter_to }}" data-live-search="to"></div>
            <button class="btn-clear" onclick="collContribClearDateFilter()"><i class="fas fa-times"></i> Clear</button>
        </div>
    </div>

    <!-- Table -->
    <div class="live-results" data-live-results>
    <div class="table-card">
        <div class="table-container">
            <table class="data-table" id="contributionsTable">
                <thead>
                    <tr>
                        <th>#</th><th>Receipt #</th><th>Farmer</th><th>Season</th>
                        <th>Date</th><th>Amount</th><th>Status</th><th>Method</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($contributions as $i => $c)
                    <tr data-status="{{ $c->status }}" data-date="{{ $c->contribution_date }}">
                        <td>{{ $offset + $i + 1 }}</td>
                        <td><strong>{{ $c->receipt_no }}</strong></td>
                        <td>
                            {{ $c->farmer_name ?? $c->farmer_id }}
                            <div style="font-size:12px;color:#566566;">{{ $c->farmer_id }}</div>
                        </td>
                        <td>
                            @if($c->cropping_season)
                                <span style="font-size:12px;background:rgba(46,204,113,.12);color:#166534;padding:2px 8px;border-radius:20px;font-weight:600;white-space:nowrap;">
                                    {{ $c->cropping_season }}
                                </span>
                            @else
                                <span style="color:#5b6676;">—</span>
                            @endif
                        </td>
                        <td>{{ $c->contribution_date }}</td>
                        <td class="td-amount">&#8369;{{ number_format($c->amount, 2) }}</td>
                        <td><span class="badge badge-{{ strtolower($c->status) }}">{{ $c->status }}</span></td>
                        <td>{{ $c->payment_method ?? '—' }}</td>
                        <td>
                            <div class="action-group">
                                <button class="btn-icon btn-icon-receipt" title="View Receipt"
                                    onclick='collContribOpenReceipt(@json($c))' aria-label="View receipt"><i class="fas fa-receipt" aria-hidden="true"></i></button>
                                @if($c->status !== 'Voided')
                                <button class="btn-icon btn-icon-edit" title="Update Status"
                                    onclick='collContribOpenUpdateStatus(@json($c))' aria-label="Edit"><i class="fas fa-edit" aria-hidden="true"></i></button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="no-records"><i class="fas fa-inbox"></i> No contributions found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($total_pages > 1 || $total > 0)
    <div class="pagination">
        <div class="pagination-info">
            Showing {{ $total === 0 ? 0 : $offset + 1 }}–{{ min($offset + $per_page, $total) }}
            of {{ number_format($total) }} record(s)
        </div>
        <div class="pagination-controls">
            <button onclick="collContribGoPage(1)" class="page-btn {{ $current_page<=1?'disabled':'' }}" aria-label="First page"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
            <button onclick="collContribGoPage({{ $current_page-1 }})" class="page-btn {{ $current_page<=1?'disabled':'' }}" aria-label="Previous page"><i class="fas fa-angle-left" aria-hidden="true"></i></button>
            @for($p=max(1,$current_page-2);$p<=min($total_pages,$current_page+2);$p++)
                <button onclick="collContribGoPage({{ $p }})" class="page-btn {{ $p===$current_page?'active':'' }}">{{ $p }}</button>
            @endfor
            <button onclick="collContribGoPage({{ $current_page+1 }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}" aria-label="Next page"><i class="fas fa-angle-right" aria-hidden="true"></i></button>
            <button onclick="collContribGoPage({{ $total_pages }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}" aria-label="Last page"><i class="fas fa-angle-double-right" aria-hidden="true"></i></button>
        </div>
    </div>
    @endif
    </div>
</section>

<!-- RECEIPT MODAL -->
<div class="modal-overlay" id="receiptModal" onclick="if(event.target===this)collContribCloseModal('receiptModal')">
<div class="modal-box modal-sm">
    <div class="modal-head">
        <h3><i class="fas fa-receipt"></i> Official Receipt</h3>
        <button class="btn-modal-close" onclick="collContribCloseModal('receiptModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-body" id="receiptBody"></div>
    <div class="modal-foot">
        <button type="button" class="btn-modal-cancel" onclick="collContribCloseModal('receiptModal')"><i class="fas fa-times"></i> Close</button>
        <button type="button" class="btn-modal-submit" onclick="collContribPrintReceipt()"><i class="fas fa-print"></i> Print</button>
    </div>
</div>
</div>

<!-- UPDATE STATUS MODAL -->
<div class="modal-overlay" id="statusModal" onclick="if(event.target===this)collContribCloseModal('statusModal')">
<div class="modal-box modal-sm">
    <div class="modal-head">
        <h3><i class="fas fa-edit"></i> Update Payment Status</h3>
        <button class="btn-modal-close" onclick="collContribCloseModal('statusModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <form method="POST" action="{{ route('collector.contributions.updateStatus') }}">
        @csrf
        <input type="hidden" name="id" id="us_id">
        <div class="modal-body" style="padding:18px 22px;">
            <p style="color:#456849;margin-bottom:14px;font-size:13px;">
                Receipt: <strong id="us_receipt" style="color:#1a2e1a;"></strong>
            </p>
            <div class="form-field">
                <label class="form-label" for="us_status"><i class="fas fa-toggle-on"></i> New Status</label>
                <select name="status" id="us_status" class="form-select" required>
                    <option value="Paid">Paid</option>
                    <option value="Pending">Pending</option>
                    <option value="Overdue">Overdue</option>
                </select>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn-modal-cancel" onclick="collContribCloseModal('statusModal')"><i class="fas fa-times"></i> Cancel</button>
            <button type="submit" class="btn-modal-submit"><i class="fas fa-save"></i> Update Status</button>
        </div>
    </form>
</div>
</div>
@endsection