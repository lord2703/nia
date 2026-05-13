{{-- ============================================================
     resources/views/admin/reports.blade.php  — FULL REPLACEMENT
============================================================ --}}
@extends('layouts.admin')
@section('title','Reports')

@section('content')
<style>
.reports-section{width:100%;}
.section-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:25px;gap:15px;flex-wrap:wrap;}
.section-title{font-size:26px;color:#0a4d8c;font-weight:700;margin:0;}
.header-actions{display:flex;gap:12px;align-items:center;flex-shrink:0;flex-wrap:wrap;}
.badge-filter{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:15px;padding:14px 18px;background:rgba(255,255,255,0.98);border:1px solid rgba(46,204,113,0.2);border-radius:10px;}
.filter-chip{padding:7px 16px;border-radius:20px;border:2px solid rgba(46,204,113,0.3);background:white;color:#2c3e50;font-size:13px;font-weight:600;cursor:pointer;transition:all 0.25s;font-family:inherit;}
.filter-chip.active{background:linear-gradient(135deg,#2ecc71,#3ddc84);color:white;border-color:transparent;}
.reports-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
.report-card{background:rgba(255,255,255,0.98);border-radius:14px;padding:22px;display:flex;flex-direction:column;gap:10px;box-shadow:0 4px 18px rgba(0,0,0,0.07);border:1px solid rgba(46,204,113,0.12);transition:all 0.3s;}
.report-card:hover{transform:translateY(-3px);box-shadow:0 8px 28px rgba(0,0,0,0.12);}
.report-card-header{display:flex;justify-content:space-between;align-items:flex-start;}
.report-icon-wrap{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.color-blue{background:rgba(10,77,140,0.1);color:#0a4d8c;}
.color-red{background:rgba(231,76,60,0.1);color:#e74c3c;}
.color-green{background:rgba(46,204,113,0.15);color:#2ecc71;}
.color-teal{background:rgba(23,162,184,0.1);color:#17a2b8;}
.color-purple{background:rgba(111,66,193,0.1);color:#6f42c1;}
.color-orange{background:rgba(243,156,18,0.12);color:#f39c12;}
.btn-download{width:36px;height:36px;border:2px solid rgba(46,204,113,0.25);background:white;color:#2ecc71;border-radius:10px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:15px;transition:all 0.3s;}
.btn-download:hover{background:#2ecc71;color:white;}
.report-badge{display:inline-block;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;letter-spacing:0.5px;text-transform:uppercase;}
.badge-blue{background:rgba(10,77,140,0.1);color:#0a4d8c;}
.badge-red{background:rgba(231,76,60,0.1);color:#e74c3c;}
.badge-green{background:rgba(46,204,113,0.15);color:#2ecc71;}
.badge-teal{background:rgba(23,162,184,0.1);color:#17a2b8;}
.badge-purple{background:rgba(111,66,193,0.1);color:#6f42c1;}
.badge-orange{background:rgba(243,156,18,0.12);color:#f39c12;}
.report-title{font-size:17px;font-weight:700;color:#2c3e50;line-height:1.3;margin:0;}
.report-desc{font-size:13px;color:#7f8c8d;line-height:1.6;margin:0;flex:1;}
.report-card-footer{display:flex;justify-content:space-between;align-items:center;padding-top:14px;border-top:1px solid rgba(0,0,0,0.06);margin-top:auto;gap:12px;}
.last-gen{font-size:12px;color:#7f8c8d;display:flex;align-items:center;gap:5px;}
.last-gen i{color:#2ecc71;font-size:11px;}
.btn-generate{padding:9px 20px;background:linear-gradient(135deg,#2ecc71,#3ddc84);color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:7px;white-space:nowrap;box-shadow:0 3px 12px rgba(46,204,113,0.4);font-family:inherit;}
.btn-generate:hover{transform:translateY(-2px);}
/* ── Toast ── */
.rpt-toast{position:fixed;bottom:30px;right:30px;background:linear-gradient(135deg,#0a4d8c,#1e5fa8);color:white;padding:14px 22px;border-radius:12px;display:flex;align-items:center;gap:10px;font-size:14px;font-weight:600;z-index:2147483647;transform:translateY(80px);opacity:0;transition:all 0.4s;pointer-events:none;}
.rpt-toast.show{transform:translateY(0);opacity:1;}
.rpt-toast i{color:#2ecc71;}
/* ── Modal overlay ── */
#rptOverlay{
    display:none;
    position:fixed;
    top:0;left:0;right:0;bottom:0;
    background:rgba(0,0,0,0.65);
    backdrop-filter:blur(5px);
    -webkit-backdrop-filter:blur(5px);
    z-index:2147483640;
    cursor:pointer;
    user-select:none;
    -webkit-user-select:none;
}
/* ── Modal box ── */
#rptBox{
    display:none;
    position:fixed;
    top:50%;
    left:50%;
    transform:translate(-50%,-50%);
    z-index:2147483645;
    width:90%;
    max-width:520px;
    max-height:90vh;
    overflow-y:auto;
    background:#fff;
    border-radius:15px;
    box-shadow:0 20px 60px rgba(0,0,0,0.4);
    flex-direction:column;
    /* Guarantee clicks always work */
    pointer-events:auto !important;
}
#rptBox *{
    pointer-events:auto !important;
}
.rpt-header{padding:20px 26px;border-bottom:2px solid rgba(46,204,113,0.2);display:flex;justify-content:space-between;align-items:center;background:linear-gradient(135deg,rgba(10,77,140,0.05),rgba(46,204,113,0.05));border-radius:15px 15px 0 0;}
.rpt-header h3{color:#0a4d8c;font-size:18px;font-weight:700;display:flex;align-items:center;gap:10px;margin:0;}
.rpt-header h3 i{color:#2ecc71;}
.rpt-close{background:rgba(231,76,60,0.12);border:none;color:#e74c3c;cursor:pointer;width:36px;height:36px;border-radius:10px;font-size:16px;display:flex;align-items:center;justify-content:center;flex-shrink:0;transition:all 0.2s;pointer-events:auto!important;}
.rpt-close:hover{background:#e74c3c;color:#fff;transform:rotate(90deg);}
.rpt-body{padding:22px 26px;}
.rpt-field{margin-bottom:18px;}
.rpt-label{display:flex;align-items:center;gap:7px;font-weight:700;color:#2c3e50;margin-bottom:8px;font-size:14px;}
.rpt-label i{color:#2ecc71;}
.rpt-sublabel{display:block;font-size:11px;font-weight:600;color:#7f8c8d;text-transform:uppercase;margin-bottom:5px;}
.rpt-input{width:100%;padding:10px 12px;border:2px solid #e8f5e9;border-radius:10px;font-size:14px;color:#2c3e50;font-family:inherit;box-sizing:border-box;outline:none;background:#fff;pointer-events:auto!important;}
.rpt-input:focus{border-color:rgba(46,204,113,0.6);}
.rpt-date-row{display:flex;gap:12px;}
.rpt-date-col{flex:1;}
.rpt-footer{display:flex;justify-content:flex-end;gap:10px;border-top:2px solid rgba(46,204,113,0.1);padding-top:14px;margin-top:6px;}
.rpt-cancel{padding:10px 20px;border:2px solid #95a5a6;background:white;color:#7f8c8d;border-radius:10px;font-size:14px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;transition:all 0.2s;pointer-events:auto!important;}
.rpt-cancel:hover{background:#95a5a6;color:white;}
.rpt-submit{padding:10px 20px;border:none;background:linear-gradient(135deg,#2ecc71,#27ae60);color:white;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;box-shadow:0 4px 14px rgba(46,204,113,0.35);transition:all 0.2s;pointer-events:auto!important;}
.rpt-submit:hover{transform:translateY(-1px);}
.rpt-submit:disabled{opacity:0.7;cursor:not-allowed;transform:none;}
@media(max-width:1200px){.reports-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:768px){.reports-grid{grid-template-columns:1fr;}.rpt-date-row{flex-direction:column;}}
</style>

<section class="reports-section">
    <div class="section-header">
        <h2 class="section-title"><i class="fas fa-file-alt" style="color:#2ecc71;margin-right:10px;"></i>Reports</h2>
        <div class="header-actions">
            <input type="text" id="searchInput" onkeyup="filterReports()"
                   placeholder="Search reports…"
                   style="padding:10px 14px;border:2px solid rgba(46,204,113,0.25);border-radius:10px;font-size:14px;font-family:inherit;outline:none;min-width:200px;">
        </div>
    </div>

    <div class="badge-filter">
        @foreach([['all','All'],['Monthly','Monthly'],['Critical','Critical'],['Quarterly','Quarterly'],['Annual','Annual'],['On-demand','On-demand']] as [$val,$lbl])
            <button class="filter-chip {{ $val==='all'?'active':'' }}" data-badge="{{ $val }}" onclick="filterByBadge('{{ $val }}')">{{ $lbl }}</button>
        @endforeach
    </div>

    <div class="reports-grid" id="reportsGrid">
        @foreach($reports as $r)
        <div class="report-card" data-badge="{{ $r['badge'] }}" data-has-season="{{ $r['has_season']?'1':'0' }}">
            <div class="report-card-header">
                <div class="report-icon-wrap color-{{ $r['color'] }}"><i class="{{ $r['icon'] }}"></i></div>
                <button class="btn-download" onclick="quickDownload('{{ $r['id'] }}')" title="Quick CSV"><i class="fas fa-download"></i></button>
            </div>
            <span class="report-badge badge-{{ $r['color'] }}">{{ $r['badge'] }}</span>
            <h3 class="report-title">{{ $r['title'] }}</h3>
            <p class="report-desc">{{ $r['description'] }}</p>
            <p style="font-size:12px;color:#7f8c8d;margin:4px 0 8px;"><i class="fas fa-chart-bar"></i> {{ $r['stat'] }}</p>
            <div class="report-card-footer">
                <span class="last-gen">
                    <i class="fas fa-clock"></i> Last:
                    @if($r['last_gen']==='—') <em style="color:#bdc3c7;">Never</em>
                    @else {{ date('M d, Y H:i', strtotime($r['last_gen'])) }}
                    @endif
                </span>
                <button class="btn-generate" onclick="openGenerateModal('{{ $r['id'] }}','{{ addslashes($r['title']) }}')">
                    <i class="fas fa-play" style="color:white;"></i> Generate
                </button>
            </div>
        </div>
        @endforeach
    </div>

    <div id="emptyState" style="display:none;text-align:center;padding:60px 20px;color:#7f8c8d;">
        <i class="fas fa-folder-open" style="font-size:50px;color:rgba(46,204,113,0.3);margin-bottom:15px;display:block;"></i>
        <p>No reports match your filter.</p>
    </div>
</section>

{{-- BACKDROP: clicking it closes the modal --}}
<div id="rptOverlay" onclick="closeModal()"></div>

{{-- MODAL BOX: completely independent from backdrop --}}
<div id="rptBox" role="dialog" aria-modal="true" aria-labelledby="rptTitle">
    <div class="rpt-header">
        <h3><i class="fas fa-file-alt"></i><span id="rptTitle">Generate Report</span></h3>
        <button type="button" class="rpt-close" onclick="closeModal()" aria-label="Close">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="rpt-body">
        <form method="POST" action="{{ route('admin.reports.generate') }}"
              id="generateForm" target="_blank" onsubmit="handleGenerate(event)">
            @csrf
            <input type="hidden" name="report_id" id="genReportId">

            {{-- Date Range --}}
            <div class="rpt-field">
                <div class="rpt-label"><i class="fas fa-calendar-alt"></i> Date Range *</div>
                <div class="rpt-date-row">
                    <div class="rpt-date-col">
                        <label for="genFrom" class="rpt-sublabel">FROM</label>
                        <input type="date" id="genFrom" name="date_from" required class="rpt-input">
                    </div>
                    <div class="rpt-date-col">
                        <label for="genTo" class="rpt-sublabel">TO</label>
                        <input type="date" id="genTo" name="date_to" required class="rpt-input">
                    </div>
                </div>
            </div>

            {{-- Export Format --}}
            <div class="rpt-field">
                <label for="genFormat" class="rpt-label"><i class="fas fa-file-export"></i> Export Format *</label>
                <select id="genFormat" name="format" required class="rpt-input">
                    <option value="pdf">PDF / Print Preview</option>
                    <option value="csv">CSV / Excel</option>
                </select>
            </div>

            {{-- Irrigation Area --}}
            <div class="rpt-field">
                <label for="genArea" class="rpt-label"><i class="fas fa-map-marker-alt"></i> Irrigation Area</label>
                <select id="genArea" name="area" class="rpt-input">
                    <option value="">All Areas</option>
                    @foreach($areas as $a)
                        <option value="{{ $a }}">{{ $a }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Cropping Season --}}
            <div class="rpt-field" id="genSeasonWrap" style="display:none;">
                <label for="genSeason" class="rpt-label"><i class="fas fa-seedling"></i> Cropping Season</label>
                <select id="genSeason" name="season" class="rpt-input">
                    <option value="">All Seasons</option>
                    @foreach($seasons as $s)
                        <option value="{{ $s }}">{{ $s }}</option>
                    @endforeach
                </select>
            </div>

            <div class="rpt-footer">
                <button type="button" class="rpt-cancel" onclick="closeModal()">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" id="genBtn" class="rpt-submit">
                    <i class="fas fa-play"></i> Generate
                </button>
            </div>
        </form>
    </div>
</div>

<div class="rpt-toast" id="rptToast">
    <i class="fas fa-check-circle"></i>
    <span id="rptToastMsg">Done!</span>
</div>
@endsection

@section('scripts')
<script>
// Override closeModal to hide whatever modal IDs exist on this page
function closeModal() {
    // Hide ALL possible modal IDs (covers old and new versions)
    ['generateModal','rptOverlay','rptBox','genOverlay','genBox'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.style.display = 'none';
    });
}

// Also override openGenerateModal to clear main-content pointer-events
var _origOpenModal = window.openGenerateModal;
window.openGenerateModal = function(reportId, reportTitle) {
    // Clear any stuck pointer-events from navigate.js before opening
    var mc = document.querySelector('.main-content');
    if (mc) mc.style.pointerEvents = '';
    if (typeof _origOpenModal === 'function') _origOpenModal(reportId, reportTitle);
};

// Close on ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// Close when clicking the dark backdrop (outside the white box)
document.addEventListener('click', function(e) {
    var overlay = document.getElementById('rptOverlay') || document.getElementById('genOverlay');
    if (overlay && e.target === overlay) closeModal();
    // Also handle the old single-div modal
    var oldModal = document.getElementById('generateModal');
    if (oldModal && e.target === oldModal) closeModal();
});
</script>
@endsection