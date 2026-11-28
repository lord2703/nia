@extends('layouts.collector')
@section('title','Farmers')
@section('page_title','Farmers')

@section('content')
@if(request('msg'))
<div id="pageToast" class="toast-success">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['added'=>'Farmer registered and submitted for review.','deleted'=>'Farmer removed.','status_updated'=>'Farmer status updated.']; @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>(t => setTimeout(() => t?.remove(), 3500))(document.getElementById('pageToast'))</script>
@endif

@if($errors->any())
<div id="pageErrorToast" class="toast-success" style="background:#b42a1d;">
    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
</div>
<script>(t => setTimeout(() => t?.remove(), 5000))(document.getElementById('pageErrorToast'))</script>
@endif

<section class="farmers-section">

    {{-- Tab bar --}}
    <div class="tab-bar">
        <div class="tab-group">
            <button class="tab-btn {{ request('tab','all')==='all'?'active':'' }}" onclick="collFarmersSwitchTab('tab-all',this)">
                <i class="fas fa-users"></i> All Farmers
            </button>
            <button class="tab-btn {{ request('tab')==='submissions'?'active':'' }}" onclick="collFarmersSwitchTab('tab-submissions',this)">
                <i class="fas fa-paper-plane"></i> My Submissions
                @if(isset($my_pending_count) && $my_pending_count > 0)
                    <span class="tab-badge">{{ $my_pending_count }}</span>
                @endif
            </button>
        </div>
        <a href="{{ route('collector.farmers.create') }}" class="btn-register-top">
            <i class="fas fa-user-plus"></i> Register Farmer
        </a>
    </div>

    <div class="table-card">

        {{-- ── ALL FARMERS TAB ── --}}
        <div class="tab-content {{ request('tab','all')==='all'?'active':'' }}" id="tab-all">
            <div class="table-toolbar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by name, ID, area..." value="{{ request('search') }}" aria-label="Search farmers" autocomplete="off" data-live-search="search">
                </div>
                <div id="statusFilter" style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="filter-chip {{ !request('status')?'active':'' }}" onclick="collFarmerSetFilter('status','',this)">All</button>
                    <button class="filter-chip {{ request('status')==='Active'?'active':'' }}" onclick="collFarmerSetFilter('status','Active',this)">Active</button>
                    <button class="filter-chip {{ request('status')==='Inactive'?'active':'' }}" onclick="collFarmerSetFilter('status','Inactive',this)">Inactive</button>
                </div>
            </div>
            <div class="live-results" data-live-results>
            <div class="table-container">
                <table class="data-table" id="farmersTable">
                    <thead><tr><th>Farmer ID</th><th>Name</th><th>Area</th><th>Contact</th><th>Farm Size</th><th>Status</th><th>Total Paid</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($farmers as $f)
                        <tr data-farmer="{{ $f->farmer_id }}">
                            <td><strong>{{ $f->farmer_id }}</strong></td>
                            <td>{{ $f->name }}</td>
                            <td>{{ $f->irrigation_area }}</td>
                            <td>{{ $f->contact }}</td>
                            <td>{{ $f->farm_size ? number_format($f->farm_size,2).' ha' : '—' }}</td>
                            <td><span class="status-badge {{ strtolower($f->status) }}">{{ $f->status }}</span></td>
                            <td class="amount">&#8369;{{ number_format($f->total_paid,2) }}</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-view" onclick='viewFarmer(@json($f))' aria-label="View" title="View"><i class="fas fa-eye" aria-hidden="true"></i></button>
                                    <button class="btn-action {{ $f->status==="Active"?"btn-deactivate":"btn-activate" }}"
                                        onclick="toggleStatus('{{ $f->farmer_id }}','{{ $f->status }}')"
                                        title="{{ $f->status==='Active'?'Deactivate':'Activate' }}">
                                        <i class="fas fa-{{ $f->status==='Active'?'pause':'play' }}"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="no-records"><i class="fas fa-user-slash" style="font-size:32px;display:block;margin-bottom:8px;opacity:.25;"></i>No farmers found.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($farmers->total() > 0)
            <div class="pagination" style="padding:12px 16px;">
                <div class="pagination-info">
                    Showing {{ $farmers->firstItem() }}–{{ $farmers->lastItem() }} of {{ number_format($farmers->total()) }} farmer(s)
                </div>
                <div class="pagination-controls">
                    <button onclick="collectorGoPage(1)" class="page-btn {{ $farmers->onFirstPage() ? 'disabled' : '' }}" aria-label="First page"><i class="fas fa-angle-double-left" aria-hidden="true"></i></button>
                    <button onclick="collectorGoPage({{ $farmers->currentPage() - 1 }})" class="page-btn {{ $farmers->onFirstPage() ? 'disabled' : '' }}" aria-label="Previous page"><i class="fas fa-angle-left" aria-hidden="true"></i></button>
                    @for($p = max(1, $farmers->currentPage() - 2); $p <= min($farmers->lastPage(), $farmers->currentPage() + 2); $p++)
                        <button onclick="collectorGoPage({{ $p }})" class="page-btn {{ $p === $farmers->currentPage() ? 'active' : '' }}">{{ $p }}</button>
                    @endfor
                    <button onclick="collectorGoPage({{ $farmers->currentPage() + 1 }})" class="page-btn {{ $farmers->hasMorePages() ? '' : 'disabled' }}" aria-label="Next page"><i class="fas fa-angle-right" aria-hidden="true"></i></button>
                    <button onclick="collectorGoPage({{ $farmers->lastPage() }})" class="page-btn {{ $farmers->hasMorePages() ? '' : 'disabled' }}" aria-label="Last page"><i class="fas fa-angle-double-right" aria-hidden="true"></i></button>
                </div>
            </div>
            @endif
            </div>
        </div>

        {{-- ── MY SUBMISSIONS TAB ── --}}
        <div class="tab-content {{ request('tab')==='submissions'?'active':'' }}" id="tab-submissions">
            <div class="table-container">
                <table class="data-table">
                    <thead><tr><th>Farmer ID</th><th>Name</th><th>Area</th><th>Submitted</th><th>Status</th><th>Review Note</th></tr></thead>
                    <tbody>
                    @php /** @var \App\Models\PendingRegistration $reg */ @endphp
                    @forelse($my_submissions ?? [] as $reg)
                        @php $colors=['approved'=>'#166534','rejected'=>'#b42a1d','pending'=>'#9c4a07'];$bgs=['approved'=>'rgba(46,204,113,.12)','rejected'=>'rgba(231,76,60,.12)','pending'=>'rgba(243,156,18,.12)']; @endphp
                        <tr>
                            <td><strong>{{ $reg->farmer_id }}</strong></td>
                            <td>{{ $reg->name }}</td>
                            <td>{{ $reg->irrigation_area }}</td>
                            <td style="font-size:12px;">{{ \App\Helpers\DateHelper::local($reg->submitted_at)->format('M d, Y') }}</td>
                            <td><span style="padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;background:{{ $bgs[$reg->review_status]??'rgba(0,0,0,.05)' }};color:{{ $colors[$reg->review_status]??'#7f8c8d' }};">{{ ucfirst($reg->review_status) }}</span></td>
                            <td style="font-size:12px;color:#475569;">{{ $reg->review_note ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="no-records">No submissions yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</section>

{{-- ── VIEW FARMER MODAL ── --}}
<div class="modal-overlay" id="viewFarmerModal" onclick="if(event.target===this)collFarmersCloseModal('viewFarmerModal')">
<div class="modal-box" style="max-width:500px;">
    <div class="modal-head">
        <h3><i class="fas fa-eye"></i> Farmer Details</h3>
        <button class="btn-modal-close" onclick="collFarmersCloseModal('viewFarmerModal')" aria-label="Close"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    <div id="viewFarmerBody" tabindex="0" role="region" aria-label="Farmer details" style="padding:18px 22px;"></div>
    <div style="padding:12px 22px;border-top:1px solid #e2f0e8;display:flex;justify-content:flex-end;">
        <button class="btn-plain-close" onclick="collFarmersCloseModal('viewFarmerModal')" style="padding:8px 18px;background:rgba(0,0,0,.06);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;">
            <i class="fas fa-times"></i> Close
        </button>
    </div>
</div>
</div>

{{-- STATUS FORM --}}
<form method="POST" action="{{ route('collector.farmers.updateStatus') }}" id="statusForm" style="display:none;">
    @csrf
    <input type="hidden" name="farmer_id" id="sf_farmer_id">
    <input type="hidden" name="status" id="sf_status">
</form>

@endsection
