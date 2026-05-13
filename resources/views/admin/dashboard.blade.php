@extends('layouts.admin')
@section('title', 'Dashboard')
@section('page_title', 'Contribution Record Management System')

@section('content')
<style>
.quick-links-bar{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:18px;background:rgba(255,255,255,0.97);padding:14px 18px;border-radius:14px;box-shadow:0 4px 18px rgba(0,0,0,0.10);border:1px solid rgba(46,204,113,0.20);}
.quick-link-btn{display:inline-flex;align-items:center;gap:7px;padding:8px 16px;border-radius:20px;font-size:13px;font-weight:700;text-decoration:none;transition:all 0.2s;white-space:nowrap;}
.quick-link-btn.blue{background:rgba(52,152,219,.12);color:#2980b9;}
.quick-link-btn.green{background:rgba(46,204,113,.12);color:#27ae60;}
.quick-link-btn.red{background:rgba(231,76,60,.12);color:#e74c3c;}
.quick-link-btn.orange{background:rgba(243,156,18,.12);color:#e67e22;}
.quick-link-btn.purple{background:rgba(155,89,182,.12);color:#8e44ad;}
.quick-link-btn:hover{filter:brightness(0.92);transform:translateY(-1px);}
.nav-badge-red{background:#e74c3c;color:#fff;font-size:10px;font-weight:800;border-radius:10px;padding:1px 6px;}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:25px;}
.stat-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 5px 25px rgba(0,0,0,0.15);border:1px solid rgba(46,204,113,0.3);transition:transform 0.3s,box-shadow 0.3s;cursor:pointer;}
.stat-card:hover{transform:translateY(-5px);box-shadow:0 10px 30px rgba(46,204,113,0.3);}
.stat-content{flex:1;}
.stat-label{font-size:13px;color:#4a5568;margin-bottom:6px;font-weight:600;}
.stat-value{font-size:28px;font-weight:700;color:var(--primary-blue);margin-bottom:6px;}
.stat-change{font-size:12px;font-weight:600;display:flex;align-items:center;gap:5px;color:#4a5568;}
.stat-change.positive{color:#27ae60;}
.stat-change.negative{color:#e74c3c;}
.stat-icon{width:55px;height:55px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;color:white;}
.stat-icon.blue{background:linear-gradient(135deg,#0a4d8c,#1e5fa8);box-shadow:0 5px 15px rgba(10,77,140,0.3);}
.stat-icon.green{background:linear-gradient(135deg,#2ecc71,#3ddc84);box-shadow:0 5px 15px rgba(46,204,113,0.3);}
.stat-icon.red{background:linear-gradient(135deg,#e74c3c,#c0392b);box-shadow:0 5px 15px rgba(231,76,60,0.3);}
.chart-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:20px 24px;box-shadow:0 5px 25px rgba(0,0,0,0.12);border:1px solid rgba(46,204,113,0.20);margin-bottom:20px;}
.chart-card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;}
.chart-card-title{font-size:17px;font-weight:700;color:#1a3c5e;}
.chart-btn-group{display:flex;gap:6px;}
.chart-btn{padding:6px 14px;border-radius:20px;border:2px solid #2ecc71;background:transparent;color:#27ae60;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:5px;transition:all 0.2s;font-family:inherit;}
.chart-btn.active,.chart-btn:hover{background:#2ecc71;color:#fff;}
.chart-container{height:300px;position:relative;}
.delinquent-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:20px 24px;box-shadow:0 5px 25px rgba(0,0,0,0.12);border:1px solid rgba(46,204,113,0.20);margin-bottom:20px;}
.delinquent-card-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px;}
.delinquent-card-title{font-size:17px;font-weight:700;color:#1a3c5e;}
.delinquent-card-header a{font-size:13px;color:#27ae60;text-decoration:none;font-weight:600;display:flex;align-items:center;gap:5px;}
.delinquent-card-header a:hover{text-decoration:underline;}
.filter-chip-sm{padding:4px 12px;border-radius:20px;border:1px solid rgba(0,0,0,.1);background:#fff;font-size:12px;font-weight:600;cursor:pointer;transition:all .2s;font-family:inherit;}
.filter-chip-sm.active{background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border-color:transparent;}
.filter-row{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px;}
.delinquent-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;}
.delinquent-badge.overdue{background:rgba(231,76,60,.12);color:#e74c3c;}
.delinquent-badge.pending{background:rgba(243,156,18,.12);color:#e67e22;}
.action-link{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;transition:opacity 0.2s;}
.action-link:hover{opacity:0.8;}
.action-link.view-farmer{background:rgba(52,152,219,.10);color:#2980b9;}
.action-link.view-contrib{background:rgba(46,204,113,.10);color:#27ae60;}
.empty-delinquent{text-align:center;padding:32px;color:#27ae60;font-weight:600;}
.table-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:0;box-shadow:0 5px 25px rgba(0,0,0,0.1);border:1px solid rgba(46,204,113,0.2);overflow:hidden;margin-bottom:20px;}
.table-container{overflow-x:auto;}
.data-table{width:100%;border-collapse:collapse;}
.data-table thead{background:linear-gradient(135deg,#0a4d8c,#1e5fa8);}
.data-table th{padding:15px;text-align:left;color:white;font-weight:600;font-size:14px;letter-spacing:0.5px;}
.data-table tbody tr{border-bottom:1px solid rgba(0,0,0,0.05);transition:background 0.3s;}
.data-table tbody tr:hover{background:rgba(46,204,113,0.05);}
.data-table td{padding:15px;color:#2c3e50;font-size:14px;}
.data-table td.amount{color:#e74c3c;font-weight:600;}
</style>

{{-- ── Quick Links ── --}}
<div class="quick-links-bar">
    <a href="{{ route('admin.farmers.index') }}" class="quick-link-btn blue">
        <i class="fas fa-users"></i> All Farmers
    </a>
    @if(isset($pending_reg_count) && $pending_reg_count > 0)
    <a href="{{ route('admin.farmers.index') }}?tab=pending" class="quick-link-btn orange">
        <i class="fas fa-hourglass-half"></i> Pending Registrations
        <span class="nav-badge-red">{{ $pending_reg_count }}</span>
    </a>
    @endif
    <a href="{{ route('admin.contributions.index') }}" class="quick-link-btn green">
        <i class="fas fa-coins"></i> All Contributions
    </a>
    @if($overdue_count > 0)
    <a href="{{ route('admin.contributions.index') }}?filter=Overdue" class="quick-link-btn red">
        <i class="fas fa-exclamation-circle"></i> Overdue ({{ $overdue_count }})
    </a>
    @endif
    @if($pending_count > 0)
    <a href="{{ route('admin.contributions.index') }}?filter=Pending" class="quick-link-btn orange">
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

{{-- ── Stats ── --}}
<div class="stats-grid">
    <div class="stat-card" onclick="window.location='{{ route('admin.contributions.index') }}'">
        <div class="stat-content">
            <div class="stat-label">Total Contributions</div>
            <div class="stat-value">&#8369;{{ number_format($total_contributions, 2) }}</div>
            <div class="stat-change positive"><i class="fas fa-coins"></i> All paid contributions</div>
        </div>
        <div class="stat-icon blue"><i class="fas fa-coins"></i></div>
    </div>
    <div class="stat-card" onclick="window.location='{{ route('admin.farmers.index') }}'">
        <div class="stat-content">
            <div class="stat-label">Active Farmers</div>
            <div class="stat-value">{{ $active_farmers }}</div>
            <div class="stat-change positive">
                <i class="fas fa-users"></i> Registered &amp; active
                @if($inactive_farmers > 0)
                    &nbsp;·&nbsp; <span style="color:#e67e22;">{{ $inactive_farmers }} inactive</span>
                @endif
            </div>
        </div>
        <div class="stat-icon green"><i class="fas fa-users"></i></div>
    </div>
    <div class="stat-card" onclick="window.location='{{ route('admin.contributions.index') }}'">
        <div class="stat-content">
            <div class="stat-label">Collection Rate</div>
            <div class="stat-value">{{ $collection_rate }}%</div>
            <div class="stat-change positive"><i class="fas fa-chart-line"></i> Paid vs total records</div>
        </div>
        <div class="stat-icon blue"><i class="fas fa-chart-line"></i></div>
    </div>
    <div class="stat-card" onclick="window.location='{{ route('admin.contributions.index') }}?filter=Overdue'">
        <div class="stat-content">
            <div class="stat-label">Delinquent Accounts</div>
            <div class="stat-value">{{ count($delinquents) }}</div>
            <div class="stat-change negative"><i class="fas fa-exclamation-circle"></i> Pending or overdue</div>
        </div>
        <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
    </div>
</div>

{{-- ── Chart ── --}}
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

{{-- ── Delinquent Table ── --}}
<div class="delinquent-card">
    <div class="delinquent-card-header">
        <div class="delinquent-card-title">Delinquent Contributions</div>
        <a href="{{ route('admin.contributions.index') }}?filter=Overdue">
            <i class="fas fa-external-link-alt"></i> View All
        </a>
    </div>
    <div class="filter-row" id="delinquentFilterRow">
        <button class="filter-chip-sm active" onclick="filterDelinquent('all',this)">All ({{ count($delinquents) }})</button>
        <button class="filter-chip-sm" onclick="filterDelinquent('Overdue',this)">Overdue ({{ $overdue_count }})</button>
        <button class="filter-chip-sm" onclick="filterDelinquent('Pending',this)">Pending ({{ $pending_count }})</button>
    </div>
    <div class="table-container">
        <table class="data-table" id="delinquentTable">
            <thead>
                <tr>
                    <th>Farmer ID</th><th>Farmer Name</th><th>Irrigation Area</th>
                    <th>Status</th><th>Amount</th><th>Actions</th>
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
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <a href="{{ route('admin.farmers.index') }}?search={{ $row->farmer_id }}" class="action-link view-farmer">
                                <i class="fas fa-user"></i> Farmer
                            </a>
                            <a href="{{ route('admin.contributions.index') }}?search={{ $row->farmer_id }}" class="action-link view-contrib">
                                <i class="fas fa-coins"></i> Contributions
                            </a>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6">
                    <div class="empty-delinquent">
                        <i class="fas fa-check-circle" style="font-size:28px;display:block;margin-bottom:6px;"></i>
                        No delinquent contributions!
                    </div>
                </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function initDashboard() {
    if (typeof Chart === 'undefined') {
        setTimeout(initDashboard, 50);
        return;
    }

    var trendLabels   = {!! json_encode($chart_labels) !!};
    var trendValues   = {!! json_encode($chart_values->map(fn($v)=>(float)$v)) !!};
    var seasonLabels  = {!! json_encode($seasonal_rows->pluck('cropping_season')) !!};
    var seasonPaid    = {!! json_encode($seasonal_rows->pluck('paid')->map(fn($v)=>(float)$v)) !!};
    var seasonPending = {!! json_encode($seasonal_rows->pluck('pending')->map(fn($v)=>(float)$v)) !!};
    var seasonOverdue = {!! json_encode($seasonal_rows->pluck('overdue')->map(fn($v)=>(float)$v)) !!};
    var statusCounts  = [{{ (int)$paid_count }}, {{ (int)$pending_count }}, {{ (int)$overdue_count }}];

    var activeChart = null;

    var tip = {
        backgroundColor : 'rgba(10,77,140,0.92)',
        titleColor      : '#fff',
        bodyColor       : '#fff',
        borderColor     : '#2ecc71',
        borderWidth     : 1,
        padding         : 10
    };

    var axes = {
        y: {
            beginAtZero : true,
            grid        : { color: 'rgba(0,0,0,0.05)' },
            ticks       : {
                color    : '#4a5568',
                font     : { size: 11 },
                callback : function(v) { return '\u20B1' + Number(v).toLocaleString(); }
            }
        },
        x: { grid: { display: false }, ticks: { color: '#4a5568', font: { size: 11 } } }
    };

    function pesoFmt(ctx) {
        return ' \u20B1' + Number(ctx.parsed.y).toLocaleString('en-PH', { minimumFractionDigits: 2 });
    }

    function buildTrend() {
        return {
            type : 'line',
            data : {
                labels   : trendLabels.length ? trendLabels : ['No Data'],
                datasets : [{
                    label: 'Collected', data: trendLabels.length ? trendValues : [0],
                    borderColor: '#2ecc71', backgroundColor: 'rgba(46,204,113,0.12)',
                    borderWidth: 3, tension: 0.4, fill: true,
                    pointBackgroundColor: '#2ecc71', pointBorderColor: '#fff',
                    pointBorderWidth: 2, pointRadius: 5, pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend  : { display: false },
                    tooltip : Object.assign({}, tip, { callbacks: { label: pesoFmt } })
                },
                scales: axes
            }
        };
    }

    function buildSeasonal() {
        return {
            type : 'bar',
            data : {
                labels   : seasonLabels.length ? seasonLabels : ['No Data'],
                datasets : [
                    { label: 'Paid',    data: seasonLabels.length ? seasonPaid    : [0], backgroundColor: '#2ecc71', borderRadius: 6 },
                    { label: 'Pending', data: seasonLabels.length ? seasonPending : [0], backgroundColor: '#f39c12', borderRadius: 6 },
                    { label: 'Overdue', data: seasonLabels.length ? seasonOverdue : [0], backgroundColor: '#e74c3c', borderRadius: 6 }
                ]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend  : { position: 'top', labels: { font: { size: 12, weight: '600' }, padding: 14 } },
                    tooltip : Object.assign({}, tip, {
                        callbacks: {
                            label: function(ctx) {
                                return ' ' + ctx.dataset.label + ': \u20B1' + Number(ctx.parsed.y).toLocaleString('en-PH', { minimumFractionDigits: 2 });
                            }
                        }
                    })
                },
                scales: axes
            }
        };
    }

    function buildDelinquency() {
        var total = statusCounts[0] + statusCounts[1] + statusCounts[2];
        if (!total) {
            return {
                type    : 'doughnut',
                data    : { labels: ['No Data'], datasets: [{ data: [1], backgroundColor: ['rgba(0,0,0,0.08)'], borderWidth: 1 }] },
                options : { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { display: false }, tooltip: { enabled: false } } }
            };
        }
        return {
            type : 'doughnut',
            data : {
                labels   : ['Paid', 'Pending', 'Overdue'],
                datasets : [{ data: statusCounts, backgroundColor: ['#2ecc71', '#f39c12', '#e74c3c'], borderColor: '#fff', borderWidth: 3, hoverOffset: 10 }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '65%',
                plugins: {
                    legend  : { position: 'bottom', labels: { padding: 18, font: { size: 13, weight: '600' } } },
                    tooltip : Object.assign({}, tip, {
                        callbacks: {
                            label: function(ctx) {
                                var pct = ((ctx.parsed / total) * 100).toFixed(1);
                                return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                            }
                        }
                    })
                }
            }
        };
    }

    var titles   = { trend: 'Contribution Trends (Last 6 Months)', seasonal: 'Seasonal Comparison', delinquency: 'Delinquency Rate' };
    var builders = { trend: buildTrend, seasonal: buildSeasonal, delinquency: buildDelinquency };

    window.switchChart = function(type) {
        ['Trend', 'Seasonal', 'Delinquency'].forEach(function(t) {
            var btn = document.getElementById('btn' + t);
            if (btn) btn.classList.toggle('active', t.toLowerCase() === type);
        });
        var titleEl = document.getElementById('chartTitle');
        if (titleEl) titleEl.textContent = titles[type] || '';
        if (activeChart) { activeChart.destroy(); activeChart = null; }
        var canvas = document.getElementById('mainChart');
        if (!canvas) return;
        activeChart = new Chart(canvas, builders[type]());
    };

    window.filterDelinquent = function(status, btn) {
        document.querySelectorAll('#delinquentFilterRow .filter-chip-sm').forEach(function(c) {
            c.classList.remove('active');
        });
        btn.classList.add('active');
        document.querySelectorAll('#delinquentTable tbody tr').forEach(function(row) {
            row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
        });
    };

    switchChart('trend');

    var urlFilter = new URLSearchParams(window.location.search).get('filter');
    if (urlFilter) {
        var matchBtn = Array.from(document.querySelectorAll('#delinquentFilterRow .filter-chip-sm'))
            .find(function(b) { return b.textContent.trim().startsWith(urlFilter); });
        if (matchBtn) filterDelinquent(urlFilter, matchBtn);
    }
})();
</script>
@endsection