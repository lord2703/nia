@extends('layouts.collector')
@section('title', 'Receipts')
@section('page_title', 'Receipts')

@section('content')

<section class="receipts-section">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Receipts</span>
                <span class="stat-value">{{ number_format($total_receipts) }}</span>
                <span class="stat-change"><i class="fas fa-list"></i> All records</span>
            </div>
            <div class="stat-icon blue"><i class="fas fa-receipt"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Total Amount</span>
                <span class="stat-value">&#8369;{{ number_format($total_amount, 0) }}</span>
                <span class="stat-change positive"><i class="fas fa-coins"></i> All time</span>
            </div>
            <div class="stat-icon green"><i class="fas fa-coins"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Paid</span>
                <span class="stat-value">{{ number_format($paid_receipts) }}</span>
                <span class="stat-change positive"><i class="fas fa-check-circle"></i> Receipts</span>
            </div>
            <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-info">
                <span class="stat-label">Pending / Overdue</span>
                <span class="stat-value">{{ number_format($pending_count + $overdue_count) }}</span>
                <span class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Need action</span>
            </div>
            <div class="stat-icon orange"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>

    <!-- Filters -->
    <div class="table-controls">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="searchInput" placeholder="Search receipt #, farmer..."
                value="{{ $search ?? '' }}" aria-label="Search receipts" autocomplete="off" data-live-search="search">
        </div>
        @include('partials.filter-menu', ['name' => 'Status', 'icon' => 'fa-filter', 'current' => $filter_status ?? '', 'pick' => 'receiptsSetStatus',
            'options' => ['' => 'All', 'Paid' => 'Paid', 'Pending' => 'Pending', 'Overdue' => 'Overdue']])
        @include('partials.date-menu', ['from' => $filter_from ?? '', 'to' => $filter_to ?? ''])
        <div class="toolbar-actions">
            <a href="{{ route('collector.record.index') }}" class="btn-primary">
                <i class="fas fa-plus"></i> Add New Receipt
            </a>
        </div>
    </div>

    <div class="live-results" data-live-results>
    <div class="table-card">
        <div class="table-container">
            <table class="data-table" id="receiptsTable">
                <thead>
                    <tr>
                        <th>#</th><th>Receipt #</th><th>Farmer</th><th>Area</th>
                        <th>Date</th><th>Season</th><th>Amount</th><th>Status</th><th>Method</th><th>Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($receipts as $i => $r)
                    <tr data-status="{{ $r->status }}" data-date="{{ $r->contribution_date }}">
                        <td>{{ $offset + $i + 1 }}</td>
                        <td><strong>{{ $r->receipt_no }}</strong></td>
                        <td>
                            {{ $r->farmer_name ?? $r->farmer_id }}
                            <div style="font-size:11px;color:var(--text-soft);">{{ $r->farmer_id }}</div>
                        </td>
                        <td>{{ $r->irrigation_area ?? '—' }}</td>
                        <td>{{ $r->contribution_date }}</td>
                        <td>
                            @if($r->cropping_season)
                                <span style="font-size:11px;background:var(--surface-2);color:var(--brand-text);padding:2px 7px;border-radius:20px;font-weight:600;white-space:nowrap;border:1px solid var(--green-line-soft);">
                                    {{ $r->cropping_season }}
                                </span>
                            @else
                                <span style="color:var(--text-soft);">—</span>
                            @endif
                        </td>
                        <td class="td-amount">&#8369;{{ number_format($r->amount, 2) }}</td>
                        <td><span class="badge badge-{{ strtolower($r->status) }}">{{ $r->status }}</span></td>
                        <td>{{ $r->payment_method ?? '—' }}</td>
                        <td>
                            <button class="btn-icon btn-icon-receipt" title="View Receipt"
                                onclick='receiptsOpenReceipt(@json($r))' aria-label="View receipt"><i class="fas fa-receipt" aria-hidden="true"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="no-records">
                            <i class="fas fa-inbox" style="font-size:28px;display:block;margin-bottom:8px;opacity:.3;"></i>
                            No receipts found.
                            <div style="margin-top:10px;">
                                <a href="{{ route('collector.record.index') }}" style="color:var(--brand-text);font-weight:700;text-decoration:none;">
                                    <i class="fas fa-plus"></i> Record a new payment
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($total > 0)
    <div class="pagination">
        <div class="pagination-info">
            Showing {{ $total === 0 ? 0 : $offset + 1 }}–{{ min($offset + $per_page, $total) }}
            of {{ number_format($total) }} record(s)
        </div>
        <div class="pagination-controls">
            <button onclick="collReceiptsGoPage(1)" class="page-btn {{ $current_page<=1?'disabled':'' }}" aria-label="First page"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
            <button onclick="collReceiptsGoPage({{ $current_page-1 }})" class="page-btn {{ $current_page<=1?'disabled':'' }}" aria-label="Previous page"><i class="fas fa-angle-left" aria-hidden="true"></i></button>
            @for($p=max(1,$current_page-2);$p<=min($total_pages,$current_page+2);$p++)
                <button onclick="collReceiptsGoPage({{ $p }})" class="page-btn {{ $p===$current_page?'active':'' }}">{{ $p }}</button>
            @endfor
            <button onclick="collReceiptsGoPage({{ $current_page+1 }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}" aria-label="Next page"><i class="fas fa-angle-right" aria-hidden="true"></i></button>
            <button onclick="collReceiptsGoPage({{ $total_pages }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}" aria-label="Last page"><i class="fas fa-angle-double-right" aria-hidden="true"></i></button>
        </div>
    </div>
    @endif
    </div>
</section>

<!-- RECEIPT MODAL -->
<div class="modal-overlay" id="receiptModal" onclick="if(event.target===this)receiptsCloseModal('receiptModal')">
    <div class="modal-box">
        <div class="modal-head">
            <h3><i class="fas fa-receipt"></i> Official Receipt</h3>
            <button class="btn-modal-close" onclick="receiptsCloseModal('receiptModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
        </div>
        <div class="modal-body" id="receiptBody"></div>
        <div class="modal-foot">
            <button type="button" class="btn-modal-cancel" onclick="receiptsCloseModal('receiptModal')"><i class="fas fa-times"></i> Close</button>
            <button type="button" class="btn-modal-submit" onclick="receiptsPrintReceipt()"><i class="fas fa-print"></i> Print</button>
        </div>
    </div>
</div>
@endsection