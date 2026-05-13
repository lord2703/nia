@extends('layouts.admin')
@section('title', 'Contributions')
@section('page_title', 'Contributions')

@section('content')
<style>
.contributions-section{width:100%;}
.stats-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:15px;margin-bottom:25px;}
.stat-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:20px;display:flex;justify-content:space-between;align-items:center;box-shadow:0 5px 25px rgba(0,0,0,0.15);border:1px solid rgba(46,204,113,0.3);transition:transform 0.3s;}
.stat-card:hover{transform:translateY(-5px);}
.stat-content{flex:1;}
.stat-label{font-size:13px;color:#4a5568;margin-bottom:6px;font-weight:600;}
.stat-value{font-size:28px;font-weight:700;color:#0a4d8c;margin-bottom:6px;}
.stat-change{font-size:12px;font-weight:600;display:flex;align-items:center;gap:5px;color:#4a5568;}
.stat-change.positive{color:#27ae60;}
.stat-change.negative{color:#e74c3c;}
.stat-icon{width:55px;height:55px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;color:white;}
.stat-icon.green{background:linear-gradient(135deg,#2ecc71,#3ddc84);}
.stat-icon.blue{background:linear-gradient(135deg,#0a4d8c,#1e5fa8);}
.stat-icon.red{background:linear-gradient(135deg,#e74c3c,#c0392b);}
.controls-card{background:rgba(255,255,255,0.97);border-radius:14px;box-shadow:0 4px 18px rgba(0,0,0,0.10);border:1px solid rgba(46,204,113,0.20);padding:12px 16px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
.controls-card-left{display:flex;align-items:center;gap:10px;flex-wrap:wrap;flex:1;}
.search-box{display:flex;align-items:center;gap:8px;padding:10px 14px;background:#f8fafc;border:1.5px solid rgba(46,204,113,0.25);border-radius:10px;flex:1;min-width:200px;}
.search-box i{color:#7f8c8d;font-size:14px;flex-shrink:0;}
.search-box input{border:none;outline:none;font-size:14px;color:#2c3e50;background:transparent;width:100%;font-family:inherit;}
.filter-chips-row{display:flex;gap:8px;flex-wrap:wrap;}
.filter-chip{padding:6px 14px;border-radius:20px;border:1.5px solid rgba(0,0,0,0.10);background:#fff;color:#2c3e50;font-size:12px;font-weight:600;cursor:pointer;transition:all 0.2s;font-family:inherit;}
.filter-chip.active,.filter-chip:hover{background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border-color:transparent;}
.btn-add-contribution{background:linear-gradient(135deg,#2ecc71,#3ddc84);color:white;border:none;padding:10px 20px;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:8px;transition:all 0.3s;box-shadow:0 4px 15px rgba(46,204,113,0.3);font-family:inherit;white-space:nowrap;}
.btn-add-contribution:hover{transform:translateY(-2px);}
.date-range-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap;padding:10px 16px;background:rgba(255,255,255,0.97);border-radius:14px;box-shadow:0 2px 10px rgba(0,0,0,0.07);border:1px solid rgba(46,204,113,0.15);margin-bottom:14px;}
.date-range-row label{font-size:12px;font-weight:700;color:#7f8c8d;text-transform:uppercase;letter-spacing:0.5px;white-space:nowrap;}
.date-range-row input[type="date"]{padding:7px 12px;border:1.5px solid rgba(46,204,113,0.25);border-radius:8px;font-size:13px;color:#2c3e50;outline:none;background:#fff;font-family:inherit;}
.btn-clear-date{display:inline-flex;align-items:center;gap:5px;padding:7px 14px;background:rgba(231,76,60,0.08);color:#e74c3c;border:1px solid rgba(231,76,60,0.20);border-radius:8px;font-size:12px;font-weight:600;cursor:pointer;transition:all 0.2s;font-family:inherit;}
.btn-clear-date:hover{background:rgba(231,76,60,0.15);}
.table-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:0;box-shadow:0 5px 25px rgba(0,0,0,0.1);border:1px solid rgba(46,204,113,0.2);overflow:hidden;margin-bottom:20px;}
.table-container{overflow-x:auto;}
.data-table{width:100%;border-collapse:collapse;}
.data-table thead{background:linear-gradient(135deg,#0a4d8c,#1e5fa8);}
.data-table th{padding:15px 16px;text-align:left;color:white;font-weight:600;font-size:14px;letter-spacing:0.5px;white-space:nowrap;}
.data-table tbody tr{border-bottom:1px solid rgba(0,0,0,0.05);transition:background 0.2s;}
.data-table tbody tr:hover{background:rgba(46,204,113,0.04);}
.data-table td{padding:14px 16px;color:#2c3e50;font-size:14px;vertical-align:middle;}
.no-records{text-align:center;padding:48px 20px;color:#7f8c8d;font-size:14px;}
.status-badge{padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600;display:inline-block;}
.status-badge.paid{background:rgba(46,204,113,0.15);color:#27ae60;}
.status-badge.pending{background:rgba(243,156,18,0.15);color:#e67e22;}
.status-badge.overdue{background:rgba(231,76,60,0.15);color:#e74c3c;}
.action-buttons{display:flex;gap:8px;justify-content:center;}
.btn-action{width:32px;height:32px;border:none;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.3s;font-size:14px;}
.btn-edit{background:rgba(52,152,219,0.1);color:#3498db;}
.btn-view{background:rgba(155,89,182,0.1);color:#9b59b6;}
.btn-delete{background:rgba(231,76,60,0.1);color:#e74c3c;}
.btn-edit:hover{background:#3498db;color:white;transform:translateY(-2px);}
.btn-view:hover{background:#9b59b6;color:white;transform:translateY(-2px);}
.btn-delete:hover{background:#e74c3c;color:white;transform:translateY(-2px);}
.pagination{display:flex;flex-direction:column;align-items:center;gap:8px;margin-top:18px;}
.pagination-info{font-size:13px;color:#7f8c8d;font-weight:500;}
.pagination-controls{display:flex;align-items:center;gap:4px;}
.page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 8px;border-radius:8px;border:1px solid rgba(0,0,0,.1);background:#fff;color:#2c3e50;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .2s;font-family:inherit;}
.page-btn:hover{background:#f0faf4;border-color:#2ecc71;color:#27ae60;}
.page-btn.active{background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border-color:transparent;}
.page-btn.disabled{opacity:.4;pointer-events:none;}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.55);backdrop-filter:blur(4px);z-index:2000;display:none;align-items:center;justify-content:center;padding:20px;}
.modal-overlay.active{display:flex;}
.modal-content{background:#fff;border-radius:18px;width:100%;max-width:700px;max-height:88vh;display:flex;flex-direction:column;box-shadow:0 20px 60px rgba(0,0,0,0.25);overflow:hidden;}
.modal-content.modal-sm{max-width:460px;}
.modal-header{flex-shrink:0;display:flex;justify-content:space-between;align-items:center;padding:18px 24px;border-bottom:1px solid rgba(46,204,113,0.18);background:linear-gradient(135deg,rgba(10,77,140,0.04),rgba(46,204,113,0.05));}
.modal-header h3{font-size:17px;font-weight:700;color:#0a4d8c;display:flex;align-items:center;gap:9px;margin:0;}
.modal-header h3 i{color:#2ecc71;}
.btn-close{width:34px;height:34px;border:none;border-radius:8px;background:rgba(231,76,60,0.10);color:#e74c3c;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.2s;flex-shrink:0;}
.btn-close:hover{background:#e74c3c;color:#fff;transform:rotate(90deg);}
.modal-form,.modal-body{flex:1;overflow-y:auto;padding:22px 24px;}
.modal-footer{flex-shrink:0;display:flex;justify-content:flex-end;gap:10px;padding:14px 24px;border-top:1px solid rgba(0,0,0,0.07);background:rgba(248,250,252,0.80);}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group.full-width{grid-column:1/-1;}
.form-group label{font-size:11px;font-weight:700;color:#4a5568;text-transform:uppercase;letter-spacing:0.5px;}
.form-group input,.form-group select,.form-group textarea{padding:10px 13px;border:1.5px solid rgba(46,204,113,0.22);border-radius:9px;font-size:14px;color:#2c3e50;background:#fff;outline:none;font-family:inherit;transition:border-color 0.2s;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:rgba(46,204,113,0.60);box-shadow:0 0 0 3px rgba(46,204,113,0.10);}
.form-group textarea{resize:vertical;min-height:60px;}
.input-readonly{background:rgba(0,0,0,0.03)!important;color:#7f8c8d!important;cursor:not-allowed;}
.btn-submit{display:inline-flex;align-items:center;gap:7px;padding:10px 22px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(46,204,113,0.35);transition:transform 0.2s,opacity 0.2s;font-family:inherit;}
.btn-submit:hover{transform:translateY(-1px);opacity:0.92;}
.btn-cancel{display:inline-flex;align-items:center;gap:7px;padding:10px 20px;background:rgba(0,0,0,0.05);color:#4a5568;border:1px solid rgba(0,0,0,0.10);border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;transition:background 0.2s;font-family:inherit;}
.btn-cancel:hover{background:rgba(0,0,0,0.09);}
.form-input{padding:10px 13px;border:1.5px solid rgba(46,204,113,0.22);border-radius:9px;font-size:14px;color:#2c3e50;background:#fff;outline:none;font-family:inherit;transition:border-color 0.2s;width:100%;box-sizing:border-box;}
.form-input:focus{border-color:rgba(46,204,113,0.60);box-shadow:0 0 0 3px rgba(46,204,113,0.10);}
.rv-paid{color:#16a34a;}
.rv-pending{color:#c2410c;}
.rv-overdue{color:#be123c;}

/* Searchable farmer dropdown */
.farmer-dropdown-item{padding:9px 14px;font-size:13px;color:#2c3e50;cursor:pointer;display:flex;flex-direction:column;gap:2px;border-bottom:1px solid #f0f7f3;}
.farmer-dropdown-item:last-child{border-bottom:none;}
.farmer-dropdown-item:hover,.farmer-dropdown-item.highlighted{background:#f0fdf4;}
.farmer-dropdown-item .fdi-name{font-weight:600;}
.farmer-dropdown-item .fdi-id{font-size:11px;color:#94a3b8;}
.farmer-dropdown-empty{padding:12px 14px;font-size:13px;color:#94a3b8;text-align:center;}
</style>

@if(request('msg'))
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#27ae60;color:#fff;padding:12px 20px;border-radius:8px;z-index:9999;font-weight:600;display:flex;align-items:center;gap:8px;">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['added'=>'Contribution added.','updated'=>'Contribution updated.','deleted'=>'Contribution deleted.']; @endphp
    {{ $msgs[request('msg')] ?? '' }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3500)</script>
@endif

<section class="contributions-section">
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-label">Total Collected</div>
                <div class="stat-value">&#8369;{{ number_format($total_paid,0) }}</div>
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
                <div class="stat-value">&#8369;{{ number_format($total_pending,0) }}</div>
                <div class="stat-change"><i class="fas fa-hourglass-half"></i> {{ $pending_count }} records</div>
            </div>
            <div class="stat-icon" style="background:linear-gradient(135deg,#f39c12,#e67e22);"><i class="fas fa-hourglass-half"></i></div>
        </div>
        <div class="stat-card">
            <div class="stat-content">
                <div class="stat-label">Overdue Amount</div>
                <div class="stat-value">&#8369;{{ number_format($total_overdue,0) }}</div>
                <div class="stat-change negative"><i class="fas fa-exclamation-circle"></i> {{ $overdue_count }} records</div>
            </div>
            <div class="stat-icon red"><i class="fas fa-exclamation-circle"></i></div>
        </div>
    </div>

    <div class="controls-card">
        <div class="controls-card-left">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Receipt #, farmer name, season..." value="{{ $search }}" onkeyup="applyFilters()">
            </div>
            <div class="filter-chips-row">
                <button class="filter-chip {{ $filter_status==='' ? 'active':'' }}" onclick="setStatus('all',this)">All</button>
                <button class="filter-chip {{ $filter_status==='Paid' ? 'active':'' }}" onclick="setStatus('Paid',this)">Paid</button>
                <button class="filter-chip {{ $filter_status==='Pending' ? 'active':'' }}" onclick="setStatus('Pending',this)">Pending</button>
                <button class="filter-chip {{ $filter_status==='Overdue' ? 'active':'' }}" onclick="setStatus('Overdue',this)">Overdue</button>
            </div>
        </div>
        <button class="btn-add-contribution" onclick="openAdd()">
            <i class="fas fa-plus"></i> Add Contribution
        </button>
    </div>

    <div class="date-range-row">
        <label><i class="fas fa-calendar-alt"></i> From</label>
        <input type="date" id="dateFrom" value="{{ $filter_from }}" onchange="applyFilters()">
        <label>To</label>
        <input type="date" id="dateTo" value="{{ $filter_to }}" onchange="applyFilters()">
        <button class="btn-clear-date" onclick="clearDateFilter()"><i class="fas fa-times"></i> Clear</button>
    </div>

    <div class="table-card">
        <div class="table-container">
            <table class="data-table" id="contributionsTable">
                <thead>
                    <tr>
                        <th>#</th><th>Receipt #</th><th>Farmer</th><th>Season</th>
                        <th>Date</th><th>Amount</th><th>Status</th><th>Method</th><th>Remarks</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($contributions as $i => $c)
                    <tr data-status="{{ $c->status }}" data-date="{{ $c->contribution_date }}">
                        <td>{{ $offset+$i+1 }}</td>
                        <td><strong>{{ $c->receipt_no }}</strong></td>
                        <td>{{ $c->farmer_name ?? $c->farmer_id }}<div style="font-size:12px;color:#7f8c8d;">{{ $c->farmer_id }}</div></td>
                        <td>
                            @if($c->cropping_season)
                                <span style="font-size:12px;background:rgba(46,204,113,.12);color:#16a34a;padding:2px 8px;border-radius:20px;font-weight:600;white-space:nowrap;">{{ $c->cropping_season }}</span>
                            @else
                                <span style="color:#bdc3c7;">—</span>
                            @endif
                        </td>
                        <td>{{ $c->contribution_date }}</td>
                        <td style="font-weight:700;color:#27ae60;">&#8369;{{ number_format($c->amount,2) }}</td>
                        <td><span class="status-badge {{ strtolower($c->status) }}">{{ $c->status }}</span></td>
                        <td>{{ $c->payment_method ?? '—' }}</td>
                        <td>{{ $c->remarks ?? '—' }}</td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-action btn-view" onclick='openView(@json($c))'><i class="fas fa-eye"></i></button>
                                <button class="btn-action btn-edit" onclick='openEdit(@json($c))'><i class="fas fa-edit"></i></button>
                                <button class="btn-action btn-delete" onclick='confirmDelete({{ $c->id }},"{{ $c->receipt_no }}")'><i class="fas fa-trash"></i></button>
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
            Showing {{ $total===0?0:$offset+1 }}–{{ min($offset+$per_page,$total) }} of {{ number_format($total) }} record(s)
        </div>
        <div class="pagination-controls">
            <button onclick="adminContribGoPage(1)" class="page-btn {{ $current_page<=1?'disabled':'' }}"><i class="fas fa-angle-double-left"></i></button>
            <button onclick="adminContribGoPage({{ $current_page-1 }})" class="page-btn {{ $current_page<=1?'disabled':'' }}"><i class="fas fa-angle-left"></i></button>
            @for($p=max(1,$current_page-2);$p<=min($total_pages,$current_page+2);$p++)
                <button onclick="adminContribGoPage({{ $p }})" class="page-btn {{ $p===$current_page?'active':'' }}">{{ $p }}</button>
            @endfor
            <button onclick="adminContribGoPage({{ $current_page+1 }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}"><i class="fas fa-angle-right"></i></button>
            <button onclick="adminContribGoPage({{ $total_pages }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}"><i class="fas fa-angle-double-right"></i></button>
        </div>
    </div>
    @endif
</section>

{{-- ADD CONTRIBUTION MODAL --}}
<div class="modal-overlay" id="addContributionModal" onclick="if(event.target===this)closeModal('addContributionModal')">
    <div class="modal-content" style="max-width:780px;width:95%;">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle"></i> Add Contribution</h3>
            <button class="btn-close" onclick="closeModal('addContributionModal')"><i class="fas fa-times"></i></button>
        </div>

        <form method="POST" action="{{ route('admin.contributions.store') }}" id="addContribForm">
            @csrf
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:0;max-height:72vh;overflow:hidden;">

                {{-- LEFT: Form fields --}}
                <div class="modal-form" style="border-right:1px solid #e2f0e8;overflow-y:auto;">

                    {{-- Receipt # + Date --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div>
                            <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Receipt #</label>
                            <input type="text" id="a_receipt_no" name="receipt_no"
                                class="form-input" value="{{ $next_receipt ?? 'C001' }}"
                                oninput="updateAddPreview()" required>
                        </div>
                        <div>
                            <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Date</label>
                            <input type="date" id="a_date" name="contribution_date"
                                class="form-input" value="{{ date('Y-m-d') }}"
                                onchange="updateAddPreview()" required>
                        </div>
                    </div>

                    {{-- Searchable Farmer Dropdown --}}
                    <div style="margin-bottom:12px;position:relative;">
                        <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Farmer</label>

                        {{-- Hidden input submitted with form --}}
                        <input type="hidden" id="a_farmer_id" name="farmer_id" required>

                        {{-- Visible search input --}}
                        <div style="position:relative;">
                            <input type="text" id="farmerSearch"
                                placeholder="Search by name or farmer ID..."
                                autocomplete="off"
                                class="form-input"
                                style="padding-right:36px;"
                                oninput="filterFarmerDropdown(this.value)"
                                onfocus="openFarmerDropdown()"
                                onkeydown="farmerSearchKeydown(event)">
                            <i class="fas fa-search" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none;font-size:13px;"></i>
                        </div>

                        {{-- Dropdown list --}}
                        <div id="farmerDropdown"
                             style="display:none;position:absolute;z-index:999;width:100%;background:#fff;border:1.5px solid #d1e8d9;border-top:none;border-radius:0 0 8px 8px;max-height:200px;overflow-y:auto;box-shadow:0 6px 16px rgba(0,0,0,.12);">
                        </div>

                        {{-- All farmer data for JS --}}
                        <script id="farmerData" type="application/json">
                            @json($farmers->map(fn($f) => ['id' => $f->farmer_id, 'name' => $f->name]))
                        </script>
                    </div>

                    {{-- Amount + Season --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div>
                            <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Amount (₱)</label>
                            <input type="number" id="a_amount" name="amount"
                                class="form-input" placeholder="0.00" step="0.01" min="0"
                                oninput="updateAddPreview()" required>
                        </div>
                        <div>
                            <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Cropping Season</label>
                            <select id="a_season" name="cropping_season" class="form-input" onchange="updateAddPreview()">
                                <option value="">— Select Season —</option>
                                <option value="Wet Season">Wet Season</option>
                                <option value="Dry Season">Dry Season</option>
                            </select>
                        </div>
                    </div>

                    {{-- Status + Payment Method --}}
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                        <div>
                            <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Status</label>
                            <select id="a_status" name="status" class="form-input" onchange="updateAddPreview()" required>
                                <option value="Paid">Paid</option>
                                <option value="Pending">Pending</option>
                                <option value="Overdue">Overdue</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Payment Method</label>
                            <select id="a_method" name="payment_method" class="form-input" onchange="updateAddPreview()">
                                <option value="">— Select Method —</option>
                                <option value="Cash">Cash</option>
                                <option value="GCash">GCash</option>
                                <option value="Check">Check</option>
                            </select>
                        </div>
                    </div>

                    {{-- Remarks --}}
                    <div style="margin-bottom:12px;">
                        <label style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;display:block;margin-bottom:4px;">Remarks</label>
                        <textarea id="a_remarks" name="remarks" class="form-input" rows="2"
                            placeholder="Optional notes..." oninput="updateAddPreview()"></textarea>
                    </div>
                </div>

                {{-- RIGHT: Live receipt preview --}}
                <div style="background:#f8fffe;padding:20px;overflow-y:auto;display:flex;flex-direction:column;gap:12px;">
                    <div style="font-size:11px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;display:flex;align-items:center;gap:6px;">
                        <i class="fas fa-eye" style="color:#2ecc71;"></i> Live Receipt Preview
                    </div>

                    <div style="background:#fff;border:1px solid #e2f0e8;border-radius:12px;padding:20px;font-family:'Courier New',monospace;box-shadow:0 2px 8px rgba(0,0,0,.06);">
                        <div style="text-align:center;margin-bottom:14px;padding-bottom:12px;border-bottom:2px dashed #d1e8d9;">
                            <i class="fas fa-water" style="font-size:22px;color:#16a34a;display:block;margin-bottom:6px;"></i>
                            <div style="font-size:14px;font-weight:900;color:#16a34a;letter-spacing:2px;">NIA PORTAL</div>
                            <div style="font-size:10px;color:#64748b;margin-top:2px;">National Irrigation Administration</div>
                            <div id="arv_receipt" style="font-size:13px;font-weight:800;color:#15803d;margin-top:6px;letter-spacing:1px;">{{ $next_receipt ?? 'C001' }}</div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:0;">
                            <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:12px;border-bottom:1px dotted #e2f0e8;">
                                <span style="color:#7aaa82;">Farmer</span>
                                <span id="arv_farmer" style="font-weight:700;color:#1a2e1a;text-align:right;max-width:60%;">—</span>
                            </div>
                            <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:12px;border-bottom:1px dotted #e2f0e8;">
                                <span style="color:#7aaa82;">Date</span>
                                <span id="arv_date" style="font-weight:700;color:#1a2e1a;">{{ date('Y-m-d') }}</span>
                            </div>
                            <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:12px;border-bottom:1px dotted #e2f0e8;">
                                <span style="color:#7aaa82;">Season</span>
                                <span id="arv_season" style="font-weight:700;color:#1a2e1a;">—</span>
                            </div>
                            <div style="display:flex;justify-content:space-between;padding:5px 0;font-size:12px;border-bottom:1px dotted #e2f0e8;">
                                <span style="color:#7aaa82;">Method</span>
                                <span id="arv_method" style="font-weight:700;color:#1a2e1a;">—</span>
                            </div>
                            <div id="arv_remarks_row" style="display:none;flex-direction:column;padding:5px 0;font-size:12px;border-bottom:1px dotted #e2f0e8;">
                                <span style="color:#7aaa82;margin-bottom:2px;">Remarks</span>
                                <span id="arv_remarks" style="font-weight:600;color:#1a2e1a;font-size:11px;"></span>
                            </div>
                        </div>

                        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:12px;margin-top:4px;border-top:2px dashed #d1e8d9;">
                            <span style="font-size:11px;font-weight:700;color:#7aaa82;text-transform:uppercase;">Amount</span>
                            <span id="arv_amount" style="font-size:18px;font-weight:900;color:#16a34a;">₱0.00</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:8px;">
                            <span style="font-size:11px;font-weight:700;color:#7aaa82;text-transform:uppercase;">Status</span>
                            <span id="arv_status" class="rv-paid" style="font-weight:700;font-size:13px;">Paid</span>
                        </div>
                    </div>

                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <span style="font-size:10px;background:#dcfce7;color:#16a34a;padding:2px 8px;border-radius:10px;font-weight:700;">● Paid</span>
                        <span style="font-size:10px;background:#fff7ed;color:#c2410c;padding:2px 8px;border-radius:10px;font-weight:700;">● Pending</span>
                        <span style="font-size:10px;background:#fff1f2;color:#be123c;padding:2px 8px;border-radius:10px;font-weight:700;">● Overdue</span>
                    </div>
                </div>

            </div>{{-- /grid --}}

            <div class="modal-footer" style="display:flex;justify-content:flex-end;gap:10px;padding:12px 20px;border-top:1px solid #e2f0e8;background:#f8fffe;">
                <button type="button" class="btn-cancel" onclick="closeModal('addContributionModal')">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Save
                </button>
            </div>
        </form>
    </div>
</div>

{{-- VIEW MODAL --}}
<div class="modal-overlay" id="viewContributionModal" onclick="if(event.target===this)closeModal('viewContributionModal')">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3><i class="fas fa-eye"></i> View Contribution</h3>
            <button class="btn-close" onclick="closeModal('viewContributionModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body" id="viewBody"></div>
    </div>
</div>

{{-- EDIT MODAL --}}
<div class="modal-overlay" id="editContributionModal" onclick="if(event.target===this)closeModal('editContributionModal')">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3><i class="fas fa-edit"></i> Edit Contribution</h3>
            <button class="btn-close" onclick="closeModal('editContributionModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-form">
            <form method="POST" action="{{ route('admin.contributions.update') }}">
                @csrf
                <input type="hidden" name="id" id="e_id">
                <input type="hidden" name="receipt_no" id="e_receipt">
                <input type="hidden" name="farmer_id" id="e_farmer">
                <div class="form-row">
                    <div class="form-group"><label>Receipt #</label><input type="text" id="e_receipt_display" class="input-readonly" disabled></div>
                    <div class="form-group"><label>Farmer ID</label><input type="text" id="e_farmer_display" class="input-readonly" disabled></div>
                    <div class="form-group"><label>Date</label><input type="date" name="contribution_date" id="e_date" required></div>
                    <div class="form-group"><label>Amount (₱)</label><input type="number" name="amount" id="e_amount" step="0.01" min="0" required></div>
                    <div class="form-group">
                        <label>Cropping Season</label>
                        <select name="cropping_season" id="e_season">
                            <option value="">— Select Season —</option>
                            <option value="Wet Season">Wet Season</option>
                            <option value="Dry Season">Dry Season</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="e_status" required>
                            <option value="Paid">Paid</option>
                            <option value="Pending">Pending</option>
                            <option value="Overdue">Overdue</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method" id="e_method">
                            <option value="">— Select Method —</option>
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                            <option value="Check">Check</option>
                        </select>
                    </div>
                    <div class="form-group full-width"><label>Remarks</label><textarea name="remarks" id="e_remarks" rows="2"></textarea></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('editContributionModal')"><i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- DELETE MODAL --}}
<div class="modal-overlay" id="deleteContributionModal" onclick="if(event.target===this)closeModal('deleteContributionModal')">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h3><i class="fas fa-trash"></i> Delete Contribution</h3>
            <button class="btn-close" onclick="closeModal('deleteContributionModal')"><i class="fas fa-times"></i></button>
        </div>
        <div class="modal-body">
            <form method="POST" action="{{ route('admin.contributions.destroy') }}">
                @csrf
                <input type="hidden" name="id" id="del_id">
                <p style="font-size:15px;color:#2c3e50;margin:0 0 8px;">Delete receipt <strong id="del_receipt" style="color:#e74c3c;"></strong>?</p>
                <p style="font-size:13px;color:#7f8c8d;margin:0 0 20px;">This action cannot be undone.</p>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal('deleteContributionModal')"><i class="fas fa-times"></i> Cancel</button>
                    <button type="submit" class="btn-submit" style="background:linear-gradient(135deg,#e74c3c,#c0392b);box-shadow:0 4px 14px rgba(231,76,60,0.3);"><i class="fas fa-trash"></i> Yes, Delete</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// ── AJAX pagination ──────────────────────────────────────────────────────────
function adminContribGoPage(page) {
    if (page < 1) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

// ── Searchable farmer dropdown ───────────────────────────────────────────────
var _farmerData = [];
var _farmerHighlight = -1;

(function initFarmerData() {
    try {
        _farmerData = JSON.parse(document.getElementById('farmerData').textContent);
    } catch(e) { _farmerData = []; }
})();

function openFarmerDropdown() {
    filterFarmerDropdown(document.getElementById('farmerSearch').value);
}

function filterFarmerDropdown(q) {
    var dd = document.getElementById('farmerDropdown');
    var term = q.trim().toLowerCase();
    var matches = term === ''
        ? _farmerData
        : _farmerData.filter(function(f) {
            return f.name.toLowerCase().includes(term) || f.id.toLowerCase().includes(term);
        });

    _farmerHighlight = -1;

    if (matches.length === 0) {
        dd.innerHTML = '<div class="farmer-dropdown-empty">No farmers found.</div>';
    } else {
        dd.innerHTML = matches.map(function(f, idx) {
            return '<div class="farmer-dropdown-item" data-id="' + f.id + '" data-name="' + f.name + '" data-idx="' + idx + '" onmousedown="selectFarmer(\'' + f.id.replace(/'/g,"\\'") + '\',\'' + f.name.replace(/'/g,"\\'") + '\')">'
                + '<span class="fdi-name">' + f.name + '</span>'
                + '<span class="fdi-id">' + f.id + '</span>'
                + '</div>';
        }).join('');
    }

    dd.style.display = 'block';
}

function selectFarmer(id, name) {
    document.getElementById('a_farmer_id').value = id;
    document.getElementById('farmerSearch').value = name + ' (' + id + ')';
    document.getElementById('farmerDropdown').style.display = 'none';
    updateAddPreview();
}

function farmerSearchKeydown(e) {
    var dd = document.getElementById('farmerDropdown');
    if (dd.style.display === 'none') return;
    var items = dd.querySelectorAll('.farmer-dropdown-item');
    if (!items.length) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        _farmerHighlight = Math.min(_farmerHighlight + 1, items.length - 1);
        highlightFarmerItem(items);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        _farmerHighlight = Math.max(_farmerHighlight - 1, 0);
        highlightFarmerItem(items);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (_farmerHighlight >= 0 && items[_farmerHighlight]) {
            var el = items[_farmerHighlight];
            selectFarmer(el.dataset.id, el.dataset.name);
        }
    } else if (e.key === 'Escape') {
        dd.style.display = 'none';
    }
}

function highlightFarmerItem(items) {
    items.forEach(function(el, i) {
        el.classList.toggle('highlighted', i === _farmerHighlight);
        if (i === _farmerHighlight) el.scrollIntoView({ block: 'nearest' });
    });
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    var wrap = document.getElementById('farmerSearch')?.closest('div[style*="position:relative"]')?.parentElement;
    if (wrap && !wrap.contains(e.target)) {
        var dd = document.getElementById('farmerDropdown');
        if (dd) dd.style.display = 'none';
    }
});

// ── Live receipt preview for Add modal ──────────────────────────────────────
function updateAddPreview() {
    var receipt = document.getElementById('a_receipt_no')?.value || '—';
    var date    = document.getElementById('a_date')?.value || '—';
    var season  = document.getElementById('a_season')?.value || '—';
    var method  = document.getElementById('a_method')?.value || '—';
    var remarks = document.getElementById('a_remarks')?.value || '';
    var status  = document.getElementById('a_status')?.value || 'Paid';
    var amount  = parseFloat(document.getElementById('a_amount')?.value) || 0;

    var farmerId = document.getElementById('a_farmer_id')?.value || '';
    var farmerSearch = document.getElementById('farmerSearch')?.value || '';
    var farmerTxt = farmerId ? farmerSearch : '—';

    document.getElementById('arv_receipt').textContent = receipt;
    document.getElementById('arv_farmer').textContent  = farmerTxt;
    document.getElementById('arv_date').textContent    = date;
    document.getElementById('arv_season').textContent  = season || '—';
    document.getElementById('arv_method').textContent  = method || '—';
    document.getElementById('arv_amount').textContent  = '₱' + amount.toLocaleString('en-PH', {minimumFractionDigits:2,maximumFractionDigits:2});

    var statusEl = document.getElementById('arv_status');
    statusEl.textContent = status;
    statusEl.className = '';
    if (status === 'Paid')    statusEl.className = 'rv-paid';
    if (status === 'Pending') statusEl.className = 'rv-pending';
    if (status === 'Overdue') statusEl.className = 'rv-overdue';

    var remarksRow = document.getElementById('arv_remarks_row');
    if (remarks.trim()) {
        remarksRow.style.display = 'flex';
        document.getElementById('arv_remarks').textContent = remarks;
    } else {
        remarksRow.style.display = 'none';
    }
}

// Reset Add modal farmer field when opened
function openAdd() {
    document.getElementById('a_farmer_id').value = '';
    document.getElementById('farmerSearch').value = '';
    var dd = document.getElementById('farmerDropdown');
    if (dd) dd.style.display = 'none';
    openModal('addContributionModal');
    updateAddPreview();
}
</script>
@endsection