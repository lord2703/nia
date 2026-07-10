@extends('layouts.admin')
@section('title','Reports')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin/reports.css') }}">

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
        <div class="report-card" data-report-id="{{ $r['id'] }}" data-badge="{{ $r['badge'] }}" data-has-season="{{ $r['has_season']?'1':'0' }}">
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
        <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;">
        <i class="fas fa-folder-open" style="font-size:50px;color:rgba(46,204,113,0.3);margin-bottom:15px;"></i>
        <p>No reports match your filter.</p>
        </div>
    </div>
</section>

{{-- BACKDROP --}}
<div id="rptOverlay" onclick="document.getElementById('rptOverlay').style.display='none';document.getElementById('rptBox').style.display='none';"></div>

{{-- MODAL BOX --}}
<div id="rptBox" role="dialog" aria-modal="true" aria-labelledby="rptTitle">
    <div class="rpt-header">
        <h3><i class="fas fa-file-alt"></i><span id="rptTitle">Generate Report</span></h3>
        {{-- FIX: proper X close button with inline direct style manipulation --}}
        <button type="button" class="rpt-close" aria-label="Close"
            onclick="document.getElementById('rptOverlay').style.display='none';document.getElementById('rptBox').style.display='none';">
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
                <button type="button" class="rpt-cancel"
                    onclick="document.getElementById('rptOverlay').style.display='none';document.getElementById('rptBox').style.display='none';">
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