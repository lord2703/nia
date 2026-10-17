@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_title', 'Contribution Record Management System')

@section('content')
@php
    $dashboardData = [
        'trendLabels'   => $chart_labels,
        'trendValues'   => $chart_values->map(fn($v) => (float) $v),
        'seasonLabels'  => $seasonal_rows->pluck('cropping_season'),
        'seasonPaid'    => $seasonal_rows->pluck('paid')->map(fn($v) => (float) $v),
        'seasonPending' => $seasonal_rows->pluck('pending')->map(fn($v) => (float) $v),
        'seasonOverdue' => $seasonal_rows->pluck('overdue')->map(fn($v) => (float) $v),
        'statusCounts'  => [(int) $paid_count, (int) $pending_count, (int) $overdue_count],
    ];
@endphp
<div id="dashboardPageData" data-dashboard="{{ json_encode($dashboardData) }}" style="display:none;"></div>
<div class="quick-links-bar">
    <a href="{{ route('admin.farmers.index') }}" class="quick-link-btn blue">
        <i class="fas fa-users"></i> All Farmers
    </a>
    @if(isset($pending_reg_count) && $pending_reg_count > 0)
    <a href="{{ route('admin.farmers.index', ['tab' => 'pending']) }}" class="quick-link-btn orange">
        <i class="fas fa-hourglass-half"></i> Pending Registrations
        <span class="nav-badge-red">{{ $pending_reg_count }}</span>
    </a>
    @endif
    <a href="{{ route('admin.contributions.index') }}" class="quick-link-btn green">
        <i class="fas fa-coins"></i> All Contributions
    </a>
    @if($overdue_count > 0)
    <a href="{{ route('admin.contributions.index', ['status' => 'Overdue']) }}" class="quick-link-btn red">
        <i class="fas fa-exclamation-circle"></i> Overdue ({{ $overdue_count }})
    </a>
    @endif
    @if($pending_count > 0)
    <a href="{{ route('admin.contributions.index', ['status' => 'Pending']) }}" class="quick-link-btn orange">
        <i class="fas fa-clock"></i> Pending ({{ $pending_count }})
    </a>
    @endif
    <a href="{{ route('admin.reports.index') }}" class="quick-link-btn purple">
        <i class="fas fa-file-alt"></i> Reports
    </a>
    <a href="{{ route('admin.audit.index') }}" class="quick-link-btn blue">
        <i class="fas fa-clipboard-list"></i> Audit Trail
    </a>
</div>

<div class="stats-grid">
    <div class="stat-card" role="link" tabindex="0" onclick="window.location='{{ route('admin.contributions.index') }}'">
        <div class="stat-content">
            <div class="stat-label">Total Contributions</div>
            <div class="stat-value">&#8369;{{ number_format($total_contributions, 2) }}</div>
            <div class="stat-change positive"><i class="fas fa-coins"></i> All paid contributions</div>
        </div>
        <div class="stat-icon blue"><i class="fas fa-coins"></i></div>
    </div>
    <div class="stat-card" role="link" tabindex="0" onclick="window.location='{{ route('admin.farmers.index') }}'">
        <div class="stat-content">
            <div class="stat-label">Active Farmers</div>
            <div class="stat-value">{{ $active_farmers }}</div>
            <div class="stat-change positive">
                <i class="fas fa-users"></i> Registered &amp; active
                @if($inactive_farmers > 0)
                    &nbsp;·&nbsp; <span style="color: #9c4a07;">{{ $inactive_farmers }} inactive</span>
                @endif
            </div>
        </div>
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
    </div>
    <div class="stat-card" role="link" tabindex="0" onclick="window.location='{{ route('admin.contributions.index') }}'">
        <div class="stat-content">
            <div class="stat-label">Collection Rate</div>
            <div class="stat-value">{{ $collection_rate }}%</div>
            <div class="stat-change positive"><i class="fas fa-chart-line"></i> Paid vs total records</div>
        </div>
        <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
    </div>
    <div class="stat-card" role="link" tabindex="0" onclick="window.location='{{ route('admin.contributions.index', ['status' => 'Overdue']) }}'">
        <div class="stat-content">
            <div class="stat-label">Delinquent Accounts</div>
            <div class="stat-value">{{ count($delinquents) }}</div>
            <div class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Pending or overdue</div>
        </div>
        <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
    </div>
</div>

<div class="chart-card">
    <div class="chart-card-header">
        <div class="chart-card-title" id="chartTitle">Contribution Trends (Last 6 Months)</div>
        <div class="chart-btn-group">
            <button id="btnTrend" class="chart-btn active" onclick="switchChart('trend')">
                <i class="fas fa-chart-line"></i> Trend
            </button>
            <button id="btnSeasonal" class="chart-btn" onclick="switchChart('seasonal')">
                <i class="fas fa-seedling"></i> Seasonal
            </button>
            <button id="btnDelinquency" class="chart-btn" onclick="switchChart('delinquency')">
                <i class="fas fa-exclamation-circle"></i> Delinquency
            </button>
        </div>
    </div>
    <div class="chart-container">
        <canvas id="mainChart"></canvas>
    </div>
</div>

<div class="delinquent-card">
    <div class="delinquent-card-header">
        <div class="delinquent-card-title">Delinquent Contributions</div>
        <a href="{{ route('admin.contributions.index', ['status' => 'Overdue']) }}">
            <i class="fas fa-external-link-alt"></i> View All
        </a>
    </div>
    <div class="filter-row" id="delinquentFilterRow">
        <button class="filter-chip-sm active" onclick="filterDelinquent('all', this)">All ({{ count($delinquents) }})</button>
        <button class="filter-chip-sm" onclick="filterDelinquent('Overdue', this)">Overdue ({{ $overdue_count }})</button>
        <button class="filter-chip-sm" onclick="filterDelinquent('Pending', this)">Pending ({{ $pending_count }})</button>
    </div>
    <div class="table-container">
        <table class="data-table" id="delinquentTable">
            <thead>
                <tr>
                    <th>Farmer ID</th>
                    <th>Farmer Name</th>
                    <th>Irrigation Area</th>
                    <th>Status</th>
                    <th>Amount</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($delinquents as $row)
                <tr data-status="{{ $row->contribution_status }}">
                    <td>{{ $row->farmer_id }}</td>
                    <td>{{ $row->name }}</td>
                    <td>{{ $row->irrigation_area }}</td>
                    <td><span class="delinquent-badge {{ strtolower($row->contribution_status) }}">{{ $row->contribution_status }}</span></td>
                    <td class="amount">&#8369;{{ number_format($row->amount, 2) }}</td>
                    <td>
                        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                            <a href="{{ route('admin.farmers.index', ['search' => $row->farmer_id]) }}" class="action-link view-farmer">
                                <i class="fas fa-user"></i> Farmer
                            </a>
                            <a href="{{ route('admin.contributions.index', ['search' => $row->farmer_id]) }}" class="action-link view-contrib">
                                <i class="fas fa-coins"></i> Contributions
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6">
                    <div class="empty-delinquent" style="display:flex;flex-direction:column;align-items:center;justify-content:center;">
                        <i class="fas fa-check-circle" style="font-size: 28px; margin-bottom: 6px;"></i>
                        No delinquent contributions!
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection