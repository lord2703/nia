@extends('layouts.collector')
@section('title', 'Dashboard')
@section('page_title', 'Dashboard')

@section('content')
@if(request('msg'))
<div id="pageToast" class="toast"><i class="fas fa-check-circle"></i> Status updated successfully.</div>
<script>(t => setTimeout(() => t?.remove(), 3000))(document.getElementById('pageToast'))</script>
@endif

<!-- STATS -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-content">
            <div class="stat-label">Collected This Month</div>
            <div class="stat-value">&#8369;{{ number_format($total_collected, 0) }}</div>
            <div class="stat-sub"><i class="fas fa-calendar-check"></i> {{ now()->format('F Y') }}</div>
        </div>
        <div class="stat-icon green"><i class="fas fa-coins"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-content">
            <div class="stat-label">Recorded Today</div>
            <div class="stat-value">{{ $today_count }}</div>
            <div class="stat-sub"><i class="fas fa-file-invoice"></i> Transactions</div>
        </div>
        <div class="stat-icon blue"><i class="fas fa-file-invoice"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-content">
            <div class="stat-label">Pending Payments</div>
            <div class="stat-value">{{ $pending_count }}</div>
            <div class="stat-sub"><i class="fas fa-hourglass-half"></i> Awaiting collection</div>
        </div>
        <div class="stat-icon orange"><i class="fas fa-hourglass-half"></i></div>
    </div>
    <div class="stat-card">
        <div class="stat-content">
            <div class="stat-label">Overdue Accounts</div>
            <div class="stat-value">{{ $overdue_count }}</div>
            <div class="stat-sub"><i class="fas fa-exclamation-circle"></i> Needs follow-up</div>
        </div>
        <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
    </div>
</div>

<!-- RECENT CONTRIBUTIONS -->
<div class="section-card">
    <div class="card-header">
        <div class="card-header-left">
            <div class="card-header-icon"><i class="fas fa-history"></i></div>
            <div>
                <div class="card-title">Recent Contributions</div>
                <div class="card-subtitle">Latest recorded payments</div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;">
            <a href="{{ route('collector.record.index') }}" class="btn-primary"><i class="fas fa-plus"></i> Record Payment</a>
            <a href="{{ route('collector.contributions.index') }}" class="btn-link">View All <i class="fas fa-arrow-right"></i></a>
        </div>
    </div>
    <div class="table-wrap">
        <table class="data-table" id="recentTable">
            <thead>
                <tr>
                    <th>Receipt #</th><th>Farmer</th><th>Season</th><th>Date</th>
                    <th>Amount</th><th>Status</th><th>Method</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            @forelse($recent as $c)
                <tr data-status="{{ strtolower($c->status) }}">
                    <td><strong>{{ $c->receipt_no }}</strong></td>
                    <td>
                        {{ $c->farmer_name ?? $c->farmer_id }}
                        <div class="td-muted">{{ $c->farmer_id }}</div>
                    </td>
                    <td>
                        @if($c->cropping_season)
                            <span class="badge badge-season">{{ $c->cropping_season }}</span>
                        @else
                            <span class="td-muted">&mdash;</span>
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
                <tr><td colspan="8">
                    <div class="empty-state"><i class="fas fa-inbox"></i><p>No contributions recorded yet.</p></div>
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- RECEIPT MODAL -->
<div class="modal-overlay" id="receiptModal">
<div class="modal-box modal-sm">
    <div class="modal-head">
        <h3><i class="fas fa-receipt"></i> Official Receipt</h3>
        <button class="btn-modal-close" onclick="collContribCloseModal('receiptModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div class="modal-body" id="receiptBody"></div>
    <div class="modal-foot">
        <button type="button" class="btn-modal-cancel" onclick="collContribCloseModal('receiptModal')"><i class="fas fa-times"></i> Close</button>
        <button type="button" class="btn-modal-submit" onclick="collContribPrintReceipt()"><i class="fas fa-print"></i> Print Receipt</button>
    </div>
</div>
</div>

<!-- UPDATE STATUS MODAL -->
<div class="modal-overlay" id="statusModal">
<div class="modal-box modal-sm">
    <div class="modal-head">
        <h3><i class="fas fa-edit"></i> Update Payment Status</h3>
        <button class="btn-modal-close" onclick="collContribCloseModal('statusModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <form method="POST" action="{{ route('collector.dashboard.updateStatus') }}">
        @csrf
        <input type="hidden" name="id" id="us_id">
        <div class="modal-body">
            <p style="color:var(--text-soft);margin-bottom:14px;font-size:13px;">
                Receipt: <strong id="us_receipt" style="color:var(--text);"></strong>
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