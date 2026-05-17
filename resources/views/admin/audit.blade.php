{{-- ============================================================
     audit.blade.php — FIXED: pagination uses AJAX, no page refresh
============================================================ --}}
@extends('layouts.admin')
@section('title','Audit Trail')
@section('page_title','Audit Trail')

@section('content')
<style>
.audit-section{width:100%;}
.section-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;gap:15px;flex-wrap:wrap;}
.section-title{font-size:26px;color:#0a4d8c;font-weight:700;margin:0;}
.btn-export{background:rgba(255,255,255,0.98);border:2px solid #0a4d8c;color:#0a4d8c;padding:11px 22px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;transition:all 0.3s;box-shadow:0 2px 8px rgba(0,0,0,0.06);flex-shrink:0;font-family:inherit;}
.btn-export:hover{background:#0a4d8c;color:white;}
.btn-delete-selected{background:#e74c3c;color:#fff;border:none;padding:11px 22px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;display:none;align-items:center;gap:8px;font-family:inherit;}
.btn-delete-all{background:#e74c3c;color:#fff;border:2px solid #e74c3c;padding:11px 22px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;font-family:inherit;}
.table-controls{display:flex;gap:12px;margin-bottom:15px;align-items:center;flex-wrap:wrap;}
.search-box{flex:1;max-width:460px;position:relative;}
.search-box i{position:absolute;left:15px;top:50%;transform:translateY(-50%);color:#7f8c8d;font-size:15px;}
.search-box input{width:100%;padding:12px 15px 12px 44px;border:2px solid rgba(46,204,113,0.2);border-radius:10px;font-size:14px;background:white;transition:all 0.3s;font-family:inherit;outline:none;}
.search-box input:focus{border-color:#2ecc71;box-shadow:0 0 0 3px rgba(46,204,113,0.1);}
.btn-date-range,.btn-filter-toggle{background:white;border:2px solid #0a4d8c;color:#0a4d8c;padding:11px 20px;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;transition:all 0.3s;white-space:nowrap;font-family:inherit;}
.btn-date-range:hover,.btn-filter-toggle:hover{background:#0a4d8c;color:white;}
.date-filter{background:rgba(255,255,255,0.98);border:1px solid rgba(46,204,113,0.3);border-radius:12px;padding:18px 20px;margin-bottom:15px;box-shadow:0 4px 15px rgba(0,0,0,0.08);}
.date-filter-inner{display:flex;align-items:flex-end;gap:15px;flex-wrap:wrap;}
.date-group{display:flex;flex-direction:column;gap:6px;}
.date-group label{font-size:12px;font-weight:600;color:#7f8c8d;text-transform:uppercase;letter-spacing:0.5px;}
.date-group input[type="date"]{padding:10px 14px;border:2px solid rgba(46,204,113,0.2);border-radius:8px;font-size:14px;font-family:inherit;background:white;color:#2c3e50;outline:none;}
.date-group input[type="date"]:focus{border-color:#2ecc71;}
.btn-clear{padding:10px 16px;background:white;color:#e74c3c;border:2px solid rgba(231,76,60,0.3);border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;transition:all 0.3s;font-family:inherit;}
.btn-clear:hover{background:#e74c3c;color:white;border-color:#e74c3c;}
.filter-panel{background:rgba(255,255,255,0.98);border:1px solid rgba(46,204,113,0.25);border-radius:12px;padding:18px 20px;margin-bottom:15px;box-shadow:0 4px 15px rgba(0,0,0,0.07);display:flex;flex-direction:column;gap:14px;}
.filter-group{display:flex;align-items:center;gap:14px;flex-wrap:wrap;}
.filter-group-label{font-size:12px;font-weight:700;color:#7f8c8d;text-transform:uppercase;letter-spacing:0.5px;min-width:56px;flex-shrink:0;}
.filter-chips{display:flex;gap:8px;flex-wrap:wrap;}
.filter-chip{padding:6px 16px;border-radius:20px;font-size:13px;font-weight:600;cursor:pointer;border:2px solid transparent;background:rgba(255,255,255,0.9);color:#7f8c8d;transition:all 0.22s;font-family:inherit;}
.filter-chip:hover{border-color:#2ecc71;color:#2ecc71;}
.filter-chip.active{background:#0a4d8c;color:white;border-color:#0a4d8c;}
.table-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:0;box-shadow:0 5px 25px rgba(0,0,0,0.1);border:1px solid rgba(46,204,113,0.2);overflow:hidden;}
.table-container{overflow-x:auto;}
.data-table{width:100%;border-collapse:collapse;}
.data-table thead{background:linear-gradient(135deg,#0a4d8c,#1e5fa8);}
.data-table th{padding:16px 18px;text-align:left;color:white;font-weight:600;font-size:13px;letter-spacing:0.5px;white-space:nowrap;}
.data-table tbody tr{border-bottom:1px solid rgba(0,0,0,0.05);transition:background 0.25s;}
.data-table tbody tr:last-child{border-bottom:none;}
.data-table tbody tr:hover{background:rgba(46,204,113,0.04);}
.data-table td{padding:15px 18px;font-size:14px;color:#2c3e50;}
.ts-date{font-weight:600;color:#2c3e50;display:block;}
.ts-time{font-size:12px;color:#7f8c8d;display:flex;align-items:center;gap:5px;margin-top:2px;}
.ts-time i{color:#2ecc71;font-size:11px;}
.user-pill{display:inline-flex;align-items:center;gap:5px;font-size:13px;color:#2c3e50;}
.desc-text{color:#7f8c8d;max-width:380px;}
.log-meta{margin-top:3px;}
.log-ip{font-size:12px;color:#bdc3c7;font-family:monospace;}
.action-badge{display:inline-block;padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;white-space:nowrap;}
.action-create{background:rgba(46,204,113,0.15);color:#27ae60;}
.action-update{background:rgba(52,152,219,0.12);color:#3498db;}
.action-delete{background:rgba(231,76,60,0.12);color:#e74c3c;}
.action-export{background:rgba(111,66,193,0.1);color:#6f42c1;}
.action-login{background:rgba(10,77,140,0.1);color:#0a4d8c;}
.action-failedlogin{background:rgba(231,76,60,0.12);color:#e74c3c;}
.no-records{text-align:center;padding:60px 20px;color:#7f8c8d;font-size:16px;}
.pagination{display:flex;flex-direction:column;align-items:center;gap:8px;margin-top:18px;}
.pagination-info{font-size:13px;color:#7f8c8d;font-weight:500;}
.pagination-controls{display:flex;align-items:center;gap:4px;}
.page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 8px;border-radius:8px;border:1px solid rgba(0,0,0,.1);background:#fff;color:#2c3e50;font-size:13px;font-weight:600;cursor:pointer;text-decoration:none;transition:all .2s;font-family:inherit;}
.page-btn:hover{background:#f0faf4;border-color:#2ecc71;color:#27ae60;}
.page-btn.active{background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border-color:transparent;}
.page-btn.disabled{opacity:.4;pointer-events:none;}
.modal-overlay{position:fixed;inset:0;background:rgba(0,0,0,0.55);backdrop-filter:blur(4px);z-index:2000;display:none;align-items:center;justify-content:center;padding:20px;}
.modal-overlay.active{display:flex;}
.modal-content{background:#fff;border-radius:18px;width:100%;max-width:460px;max-height:88vh;display:flex;flex-direction:column;box-shadow:0 20px 60px rgba(0,0,0,0.25);overflow:hidden;}
.modal-header{flex-shrink:0;display:flex;justify-content:space-between;align-items:center;padding:18px 24px;border-bottom:1px solid rgba(46,204,113,0.18);background:linear-gradient(135deg,rgba(10,77,140,0.04),rgba(46,204,113,0.05));}
.modal-header h3{font-size:17px;font-weight:700;color:#0a4d8c;display:flex;align-items:center;gap:9px;margin:0;}
.btn-close{width:34px;height:34px;border:none;border-radius:8px;background:rgba(231,76,60,0.10);color:#e74c3c;font-size:14px;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all 0.2s;flex-shrink:0;}
.btn-close:hover{background:#e74c3c;color:#fff;transform:rotate(90deg);}
.btn-cancel{display:inline-flex;align-items:center;gap:7px;padding:10px 20px;background:rgba(0,0,0,0.05);color:#4a5568;border:1px solid rgba(0,0,0,0.10);border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;transition:background 0.2s;font-family:inherit;}
.btn-cancel:hover{background:rgba(0,0,0,0.09);}
.btn-confirm-delete{display:inline-flex;align-items:center;gap:7px;padding:10px 22px;background:linear-gradient(135deg,#e74c3c,#c0392b);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;box-shadow:0 4px 14px rgba(231,76,60,0.35);transition:transform 0.2s;font-family:inherit;}
.btn-confirm-delete:hover{transform:translateY(-1px);}
</style>

<section class="audit-section">
    <div class="section-header">
        <h2 class="section-title">Audit Trail</h2>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button class="btn-delete-selected" id="btnDeleteSelected" onclick="deleteSelected()">
                <i class="fas fa-trash"></i> Delete Selected (<span id="selectedCount">0</span>)
            </button>
            <button class="btn-delete-all" onclick="deleteAll()"><i class="fas fa-trash-alt"></i> Delete All</button>
            <a href="{{ route('admin.audit.export') }}" class="btn-export" style="text-decoration:none;">
                <i class="fas fa-download"></i> Export
            </a>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
        <div style="display:flex;align-items:center;gap:7px;padding:7px 16px;border-radius:20px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);font-size:13px;font-weight:600;"><i class="fas fa-list" style="color:#2ecc71;"></i>{{ number_format($totalLogs) }} Total</div>
        <div style="display:flex;align-items:center;gap:7px;padding:7px 16px;border-radius:20px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);font-size:13px;font-weight:600;"><i class="fas fa-cogs" style="color:#3498db;"></i>{{ number_format($actionLogs) }} Actions</div>
        <div style="display:flex;align-items:center;gap:7px;padding:7px 16px;border-radius:20px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);font-size:13px;font-weight:600;"><i class="fas fa-sign-in-alt" style="color:#27ae60;"></i>{{ number_format($loginLogs) }} Logins</div>
        @if($failedLogins>0)<div style="display:flex;align-items:center;gap:7px;padding:7px 16px;border-radius:20px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);font-size:13px;font-weight:600;"><i class="fas fa-exclamation-circle" style="color:#e74c3c;"></i>{{ number_format($failedLogins) }} Failed</div>@endif
    </div>

    <div class="table-controls">
        <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Search audit logs…" onkeyup="applyFilters()"></div>
        <button class="btn-date-range" onclick="toggleEl('dateFilter')"><i class="fas fa-calendar-alt"></i> Date Range</button>
        <button class="btn-filter-toggle" onclick="toggleEl('moduleFilterWrap')"><i class="fas fa-filter"></i> Module</button>
    </div>

    <div class="date-filter" id="dateFilter" style="display:none;">
        <div class="date-filter-inner">
            <div class="date-group"><label>From</label><input type="date" id="dateFrom" onchange="applyFilters()"></div>
            <div class="date-group"><label>To</label><input type="date" id="dateTo" onchange="applyFilters()"></div>
            <button class="btn-clear" onclick="clearDateFilter()"><i class="fas fa-times"></i> Clear</button>
        </div>
    </div>

    <div id="moduleFilterWrap" style="display:none;margin-bottom:14px;">
        <div class="filter-panel">
            <div class="filter-group">
                <span class="filter-group-label">Module</span>
                <div class="filter-chips">
                    <button class="filter-chip active" onclick="setModule('all',this)">All</button>
                    <button class="filter-chip" onclick="setModule('System',this)">System (Login)</button>
                    @foreach($modules as $mod)
                        <button class="filter-chip" onclick="setModule('{{ $mod }}',this)">{{ $mod }}</button>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="table-card">
        <div class="table-container">
            <table class="data-table" id="auditTable">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="checkAll" onchange="toggleCheckAll(this)"></th>
                        <th>Timestamp</th><th>Action</th><th>Module</th><th>User</th><th>Description</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($logs as $log)
                @php
                    $action=$log->action;
                    $actionSlug=match(true){
                        str_contains($action,'Login')&&str_contains($action,'Failed')=>'failedlogin',
                        str_contains($action,'Login')=>'login',
                        str_contains($action,'Add')||str_contains($action,'Approve')=>'create',
                        str_contains($action,'Edit')||str_contains($action,'Update')=>'update',
                        str_contains($action,'Delete')||str_contains($action,'Reject')=>'delete',
                        str_contains($action,'Generate')=>'export',
                        default=>'update',
                    };
                @endphp
                <tr data-id="{{ $log->log_id }}" data-timestamp="{{ $log->ts }}" data-module="{{ $log->module }}">
                    <td><input type="checkbox" class="row-check" value="{{ $log->log_id }}" onchange="updateDeleteSelected()"></td>
                    <td>
                        <span class="ts-date">{{ date('M d, Y',strtotime($log->ts)) }}</span>
                        <span class="ts-time"><i class="fas fa-clock"></i> {{ date('h:i A',strtotime($log->ts)) }}</span>
                    </td>
                    <td><span class="action-badge action-{{ $actionSlug }}">{{ $action }}</span></td>
                    <td><strong>{{ $log->module }}</strong></td>
                    <td><span class="user-pill"><i class="fas fa-user"></i> {{ $log->user }}</span></td>
                    <td>
                        <div class="desc-text">{{ $log->description }}</div>
                        @if($log->ip_address)<div class="log-meta"><span class="log-ip"><i class="fas fa-network-wired"></i> {{ $log->ip_address }}</span></div>@endif
                    </td>
                </tr>
                @empty
                    <tr><td colspan="6" class="no-records">No audit logs found</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- FIXED: <a href> replaced with <button onclick="auditGoPage(n)"> — no page refresh --}}
    @if($total_pages > 1 || $total_logs > 0)
    <div class="pagination">
        <div class="pagination-info">
            Showing {{ $total_logs===0?0:$offset+1 }}–{{ min($offset+$per_page,$total_logs) }}
            of {{ number_format($total_logs) }} · Page {{ $current_page }} of {{ $total_pages }}
        </div>
        <div class="pagination-controls">
            <button onclick="auditGoPage(1)" class="page-btn {{ $current_page<=1?'disabled':'' }}"><i class="fas fa-angle-double-left"></i></button>
            <button onclick="auditGoPage({{ $current_page-1 }})" class="page-btn {{ $current_page<=1?'disabled':'' }}"><i class="fas fa-angle-left"></i></button>
            @for($p=max(1,$current_page-2);$p<=min($total_pages,$current_page+2);$p++)
                <button onclick="auditGoPage({{ $p }})" class="page-btn {{ $p===$current_page?'active':'' }}">{{ $p }}</button>
            @endfor
            <button onclick="auditGoPage({{ $current_page+1 }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}"><i class="fas fa-angle-right"></i></button>
            <button onclick="auditGoPage({{ $total_pages }})" class="page-btn {{ $current_page>=$total_pages?'disabled':'' }}"><i class="fas fa-angle-double-right"></i></button>
        </div>
    </div>
    @endif

    <div id="emptyState" style="display:none;text-align:center;padding:60px 20px;color:#7f8c8d;">
        <i class="fas fa-clipboard-list" style="font-size:50px;color:rgba(46,204,113,0.3);margin-bottom:15px;display:block;"></i>
        <p style="font-size:16px;font-weight:500;">No audit logs match your filter.</p>
    </div>
</section>

<div class="modal-overlay" id="deleteModal" onclick="if(event.target===this)closeDeleteModal()">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-exclamation-triangle" style="color:#e74c3c;"></i> Confirm Deletion</h3>
            <button class="btn-close" onclick="closeDeleteModal()"><i class="fas fa-times"></i></button>
        </div>
        <div style="padding:20px 24px;">
            <p id="deleteModalMsg" style="font-size:15px;color:#2c3e50;margin:0 0 6px;"></p>
            <p style="font-size:13px;color:#7f8c8d;margin:0;">This action <strong>cannot be undone</strong>.</p>
        </div>
        <div style="padding:16px 24px;display:flex;justify-content:flex-end;gap:10px;border-top:1px solid rgba(0,0,0,.07);">
            <button class="btn-cancel" onclick="closeDeleteModal()"><i class="fas fa-times"></i> Cancel</button>
            <button class="btn-confirm-delete" id="btnConfirmDelete" onclick="confirmDelete()"><i class="fas fa-trash"></i> Delete</button>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
// AJAX pagination — no full page reload
function auditGoPage(page) {
    if (page < 1) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

// Pass Laravel URLs into global scope for audit.js
window.AUDIT_DELETE_URL = '{{ route('admin.audit.destroy') }}';
window.AUDIT_EXPORT_URL = '{{ route('admin.audit.export') }}';
window.CSRF_TOKEN       = '{{ csrf_token() }}';

window.confirmDeleteLaravel = function() {
    var btn = document.getElementById('btnConfirmDelete');
    btn.disabled  = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting…';

    var body = new URLSearchParams({
        _token : window.CSRF_TOKEN,
        ids    : window._deleteMode === 'all' ? 'all' : (window._deleteIds || []).join(','),
        source : 'all'
    });

    fetch(window.AUDIT_DELETE_URL, {
        method      : 'POST',
        credentials : 'same-origin',
        headers     : { 'Content-Type': 'application/x-www-form-urlencoded' },
        body        : body.toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        closeDeleteModal();
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
        if (data.success) {
            showAuditToast(data.message, 'success');
            setTimeout(function() { auditGoPage(1); }, 1000);
        } else {
            showAuditToast(data.message || 'Delete failed.', 'error');
        }
    })
    .catch(function() {
        closeDeleteModal();
        btn.disabled  = false;
        btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
        showAuditToast('Network error.', 'error');
    });
};
</script>
@endsection