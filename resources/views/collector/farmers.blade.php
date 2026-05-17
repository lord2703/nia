@extends('layouts.collector')
@section('title','Farmers')
@section('page_title','Farmers')

@section('content')
<link rel="stylesheet" href="{{ asset('css/collector/farmers.css') }}">

@if(request('msg'))
<div id="pageToast" class="toast-success">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['added'=>'Farmer registered and submitted for review.','deleted'=>'Farmer removed.','status_updated'=>'Farmer status updated.']; @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3500)</script>
@endif

<section class="farmers-section">

    {{-- Tab bar --}}
    <div class="tab-bar">
        <div class="tab-group">
            <button class="tab-btn {{ request('tab','all')==='all'?'active':'' }}" onclick="switchTab('tab-all',this)">
                <i class="fas fa-users"></i> All Farmers
            </button>
            <button class="tab-btn {{ request('tab')==='submissions'?'active':'' }}" onclick="switchTab('tab-submissions',this)">
                <i class="fas fa-paper-plane"></i> My Submissions
                @if(isset($my_pending_count) && $my_pending_count > 0)
                    <span class="tab-badge">{{ $my_pending_count }}</span>
                @endif
            </button>
        </div>
        <button class="btn-register-top" onclick="openRegisterModal()">
            <i class="fas fa-user-plus"></i> Register Farmer
        </button>
    </div>

    <div class="table-card">

        {{-- ── ALL FARMERS TAB ── --}}
        <div class="tab-content {{ request('tab','all')==='all'?'active':'' }}" id="tab-all">
            <div class="table-toolbar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search by name, ID, area..." onkeyup="applyFilters()">
                </div>
                <div id="statusFilter" style="display:flex;gap:6px;flex-wrap:wrap;">
                    <button class="filter-chip {{ !request('status')?'active':'' }}" onclick="collFarmerSetFilter('status','',this)">All</button>
                    <button class="filter-chip {{ request('status')==='Active'?'active':'' }}" onclick="collFarmerSetFilter('status','Active',this)">Active</button>
                    <button class="filter-chip {{ request('status')==='Inactive'?'active':'' }}" onclick="collFarmerSetFilter('status','Inactive',this)">Inactive</button>
                </div>
            </div>
            <div class="table-container">
                <table class="data-table" id="farmersTable">
                    <thead><tr><th>Farmer ID</th><th>Name</th><th>Area</th><th>Contact</th><th>Farm Size</th><th>Status</th><th>Total Paid</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($farmers as $f)
                        <tr>
                            <td><strong>{{ $f->farmer_id }}</strong></td>
                            <td>{{ $f->name }}</td>
                            <td>{{ $f->irrigation_area }}</td>
                            <td>{{ $f->contact }}</td>
                            <td>{{ $f->farm_size ? number_format($f->farm_size,2).' ha' : '—' }}</td>
                            <td><span class="status-badge {{ strtolower($f->status) }}">{{ $f->status }}</span></td>
                            <td class="amount">&#8369;{{ number_format($f->total_paid,2) }}</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-view" onclick='viewFarmer(@json($f))'><i class="fas fa-eye"></i></button>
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
            @if(isset($farmers) && method_exists($farmers,'links'))
            <div style="padding:12px 16px;">{{ $farmers->links() }}</div>
            @endif
        </div>

        {{-- ── MY SUBMISSIONS TAB ── --}}
        <div class="tab-content {{ request('tab')==='submissions'?'active':'' }}" id="tab-submissions">
            <div class="table-container">
                <table class="data-table">
                    <thead><tr><th>Farmer ID</th><th>Name</th><th>Area</th><th>Submitted</th><th>Status</th><th>Review Note</th></tr></thead>
                    <tbody>
                    @forelse($my_submissions ?? [] as $reg)
                        @php $colors=['approved'=>'#27ae60','rejected'=>'#e74c3c','pending'=>'#e67e22'];$bgs=['approved'=>'rgba(46,204,113,.12)','rejected'=>'rgba(231,76,60,.12)','pending'=>'rgba(243,156,18,.12)']; @endphp
                        <tr>
                            <td><strong>{{ $reg->farmer_id }}</strong></td>
                            <td>{{ $reg->name }}</td>
                            <td>{{ $reg->irrigation_area }}</td>
                            <td style="font-size:12px;">{{ date('M d, Y', strtotime($reg->submitted_at)) }}</td>
                            <td><span style="padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;background:{{ $bgs[$reg->review_status]??'rgba(0,0,0,.05)' }};color:{{ $colors[$reg->review_status]??'#7f8c8d' }};">{{ ucfirst($reg->review_status) }}</span></td>
                            <td style="font-size:12px;color:#64748b;">{{ $reg->review_note ?: '—' }}</td>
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
<div class="modal-overlay" id="viewFarmerModal" onclick="if(event.target===this)closeModal('viewFarmerModal')">
<div class="modal-box" style="max-width:500px;">
    <div class="modal-head">
        <h3><i class="fas fa-eye"></i> Farmer Details</h3>
        <button class="btn-modal-close" onclick="closeModal('viewFarmerModal')"><i class="fas fa-times"></i></button>
    </div>
    <div id="viewFarmerBody" style="padding:18px 22px;"></div>
    <div style="padding:12px 22px;border-top:1px solid #e2f0e8;display:flex;justify-content:flex-end;">
        <button onclick="closeModal('viewFarmerModal')" style="padding:8px 18px;background:rgba(0,0,0,.06);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;">
            <i class="fas fa-times"></i> Close
        </button>
    </div>
</div>
</div>

{{-- ══════════════════════════════════════════════════════════
     NIA REGISTRATION MODAL — matches farmer self-registration
══════════════════════════════════════════════════════════ --}}
<div class="modal-overlay" id="registerModal" onclick="if(event.target===this)closeModal('registerModal')">
<div class="modal-box" style="max-width:800px;width:95%;max-height:92vh;display:flex;flex-direction:column;overflow:hidden;border-radius:16px;">

    <div class="modal-head">
        <h3><i class="fas fa-user-plus"></i> Register New Farmer</h3>
        <button class="btn-modal-close" onclick="closeModal('registerModal')"><i class="fas fa-times"></i></button>
    </div>

    {{-- Stepper --}}
    <div style="padding:14px 22px 0;flex-shrink:0;">
        <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:16px;padding:0 20px;">
            <div style="display:flex;flex-direction:column;align-items:center;gap:5px;flex:1;">
                <div id="collStep1Num" style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#2ecc71,#16a34a);color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 8px rgba(46,204,113,.35);">1</div>
                <div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#16a34a;text-align:center;">Aplikasyon sa<br>Pagpamiembro</div>
            </div>
            <div style="flex:1;height:2px;background:#e2e8f0;margin-top:-14px;" id="collStepLine"></div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:5px;flex:1;">
                <div id="collStep2Num" style="width:32px;height:32px;border-radius:50%;background:#e2e8f0;color:#94a3b8;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;">2</div>
                <div id="collStep2Lbl" style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#94a3b8;text-align:center;">Kasugtanan sa<br>Pagpamiembro</div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('collector.farmers.store') }}" id="collRegForm"
        style="display:flex;flex-direction:column;flex:1;overflow:hidden;">
        @csrf

        {{-- ── STEP 1 ── --}}
        <div id="collRegStep1" style="flex:1;overflow-y:auto;padding:14px 22px;">

            <div style="text-align:center;margin-bottom:10px;">
                <div style="font-size:13px;font-weight:900;letter-spacing:1px;color:#1e293b;text-transform:uppercase;">Aplikasyon sa Pagpamiembro</div>
                <div style="font-size:11px;color:#64748b;">Irrigators' Association, Inc.</div>
            </div>

            {{-- Pledge statement --}}
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:11.5px;line-height:1.7;color:#1e293b;">
                Ako buot magpasakop bilang katapo sang
                <strong id="coll_reg_pledge_area">_______________</strong>
                Irrigators' Association, Inc. nagapasugot nga magtuman sing hugot sa mga regulasyon/polisa,
                Kasugtanan sa Pagpamiembro, Artikulo sang Pag-ulolupod, Kasuguan (By laws) kag mga pamat-od
                nga ginkasugtan sang bug-os nga katapo sang asosasyon.
            </div>

            {{-- Section I --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;">
                <i class="fas fa-user"></i> I. Personal Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                @include('partials.nia-form-field',['id'=>'coll_reg_farmer_id','name'=>'farmer_id','label'=>'FARMER ID','value'=>$next_farmer_id,'readonly'=>true,'required'=>true])
                @include('partials.nia-form-field',['id'=>'coll_reg_name','name'=>'name','label'=>'NGALAN SANG MANGUNGUMA (FULL NAME)','placeholder'=>'Juan Dela Cruz','required'=>true])
                @include('partials.nia-form-field',['id'=>'coll_reg_dob','name'=>'date_of_birth','label'=>'PETSA (DATE OF BIRTH)','type'=>'date','required'=>true])
                @include('partials.nia-form-field',['id'=>'coll_reg_birthplace','name'=>'birthplace','label'=>'DUOG NGA NATAWHAN (BIRTHPLACE)','placeholder'=>'Municipality, Province','required'=>true])
                @include('partials.nia-form-select',['name'=>'civil_status','label'=>'ESTADO (CIVIL STATUS)','options'=>['Single','Married','Widowed','Separated']])
                @include('partials.nia-form-field',['name'=>'occupation','label'=>'TRABAHO (OCCUPATION)','placeholder'=>'Farmer'])
                @include('partials.nia-form-field',['id'=>'coll_reg_age','name'=>'age','label'=>'EDAD (AGE)','type'=>'number','placeholder'=>'0'])
                @include('partials.nia-form-field',['name'=>'education','label'=>'EDUKASYON (EDUCATION)','placeholder'=>'Elementary / High School / College'])
                @include('partials.nia-form-field',['name'=>'spouse_name','label'=>'NGALAN SANG ASAWA (SPOUSE NAME)','placeholder'=>'Spouse full name'])
                @include('partials.nia-form-field',['name'=>'num_children','label'=>'PILA ANG KABATAAN (NO. OF CHILDREN)','type'=>'number','placeholder'=>'0','min'=>'0','max'=>'999'])
                <div style="grid-column:span 2;">
                    @include('partials.nia-form-field',['id'=>'coll_reg_address','name'=>'address','label'=>'PULOY-AN / ADDRESS','placeholder'=>'Complete address','required'=>true])
                </div>
                @include('partials.nia-form-field',['id'=>'coll_reg_contact','name'=>'contact','label'=>'CONTACT NUMBER','placeholder'=>'09XXXXXXXXX','required'=>true])
                @include('partials.nia-form-field',['name'=>'email','label'=>'EMAIL ADDRESS','type'=>'email','placeholder'=>'email@example.com'])
            </div>

            {{-- Section II --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;margin-top:6px;">
                <i class="fas fa-seedling"></i> II. Farm Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:8px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">IRRIGATION AREA <span style="color:#e74c3c;">*</span></label>
                    <select id="coll_reg_area" name="irrigation_area" required
                        onchange="document.getElementById('coll_reg_pledge_area').textContent=this.value||'_______________';document.getElementById('coll_reg_approval_area').textContent=this.value||'_______________';"
                        style="padding:7px 9px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;background:#f8fffe;outline:none;width:100%;">
                        <option value="">Select</option>
                        @foreach($areas as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                @include('partials.nia-form-field',['name'=>'farm_size','label'=>'FARM SIZE (HECTARES)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                @include('partials.nia-form-select',['name'=>'crop_type','label'=>'CROP TYPE','options'=>['Rice','Corn','Vegetables','Mixed']])
            </div>

            {{-- Section III --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;margin-top:6px;">
                <i class="fas fa-file-signature"></i> III. Tenurial Status kag Membership Fee
            </div>

            {{-- Sahi sang Pagpanguma --}}
            <div style="margin-bottom:10px;">
                <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">SAHI SANG PAGPANGUMA:</div>
                <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="sahi_aktwal" value="1" style="width:16px;height:16px;accent-color:#16a34a;"> Aktwal nga nagapanguma
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="sahi_ginasuhulan" value="1" style="width:16px;height:16px;accent-color:#16a34a;"> May ginasuhulan
                    </label>
                </div>
            </div>

            {{-- Tenurial checkboxes --}}
            <div style="margin-bottom:10px;">
                <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">TENURIAL STATUS:</div>
                <div style="display:flex;flex-wrap:wrap;gap:10px 20px;margin-bottom:8px;">
                    @foreach(['Tag-iya','Agsador','Ariendador','Porsientador','Amortizing Owner'] as $ts)
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="tenurial_status[]" value="{{ $ts }}" style="width:16px;height:16px;accent-color:#16a34a;"> {{ $ts }}
                    </label>
                    @endforeach
                </div>
                <div style="display:flex;align-items:center;gap:8px;">
                    <span style="font-size:12px;white-space:nowrap;">Others (specify):</span>
                    <input type="text" name="tenurial_others" placeholder="Specify other..."
                        style="padding:7px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;outline:none;flex:1;background:#f8fffe;">
                </div>
            </div>

            {{-- Owner + Membership fee --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                @include('partials.nia-form-field',['name'=>'owner_name','label'=>'NGALAN SANG TAG-IYA (OWNER NAME)','placeholder'=>'Name of landowner'])
                @include('partials.nia-form-field',['name'=>'owner_address','label'=>'ADDRESS SANG TAG-IYA','placeholder'=>"Landowner's address"])
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:12px;">
                @include('partials.nia-form-field',['name'=>'membership_fee_paid','label'=>'MEMBERSHIP FEE PAID (₱)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                @include('partials.nia-form-field',['name'=>'receipt_no','label'=>'OFFICIAL RECEIPT NO.','placeholder'=>'OR-XXXXX'])
                @include('partials.nia-form-field',['name'=>'date_of_payment','label'=>'DATE OF PAYMENT','type'=>'date'])
            </div>

            {{-- Ginrekomenda --}}
            <div style="border-top:1px dashed #d1e8d9;padding-top:10px;margin-bottom:10px;font-size:11px;color:#64748b;">
                <strong style="color:#1e293b;">Ginrekomenda ni:</strong>
                <div style="border-bottom:1.5px solid #334155;width:260px;margin:14px 0 4px;"></div>
                <div style="width:260px;text-align:center;font-size:11px;font-weight:700;color:#334155;">Chairman, Membership, Education and Training Committee</div>
            </div>

            {{-- Approval notice --}}
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 14px;font-size:11px;color:#92400e;line-height:1.7;margin-bottom:6px;">
                <i class="fas fa-info-circle" style="color:#d97706;margin-right:4px;"></i>
                Ini nga aplikasyon gina-aprobahan sang Hunta Direkta sang
                <strong id="coll_reg_approval_area">_______________</strong>
                Irrigators' Association, Inc. sa ila miting nga ginhiwat sang
                <strong>{{ now()->format('F d, Y') }}</strong>.
            </div>
        </div>{{-- /collRegStep1 --}}

        {{-- ── STEP 2: Kasugtanan ── --}}
        <div id="collRegStep2" style="display:none;flex:1;overflow-y:auto;padding:14px 22px;">
            <div style="font-family:Georgia,serif;font-size:12.5px;line-height:1.9;color:#1e293b;border:1px solid #e2e8f0;border-radius:10px;padding:22px 26px;background:#fafffe;">
                <h3 style="text-align:center;font-size:14px;font-weight:800;color:#0a4d8c;letter-spacing:1px;margin-bottom:4px;">KASUGTANAN SA PAGPAMIEMBRO</h3>
                <p style="text-align:center;font-size:11px;color:#64748b;margin-bottom:14px;">Irrigators' Association, Inc.</p>
                <p>Ako, si <strong id="coll_ag_name">_______________</strong>, nga naga-estar sa <strong id="coll_ag_addr">_______________</strong>, nagahimo sini nga sugtanan bilang miyembro sang Irrigation Association sa <strong id="coll_ag_area">_______________</strong>.</p>
                <ol style="padding-left:20px;margin:12px 0;">
                    <li>Nagapasakop ako sa mga polisiya kag regulasyon sang NIA kag sang Irrigation Association.</li>
                    <li>Nagaako ako nga magbayad sang nakatakda nga kontribusyon sa husto nga oras.</li>
                    <li>Aktibo ako nga magsalmot sa mga aktibidad kag miting sang asosasyon.</li>
                    <li>Ang pag-apil ko sa IA para sa tama kag husto nga pagpangabudlay sang tubig para sa tanan nga miyembro sa <strong id="coll_ag_area2">_______________</strong>.</li>
                    <li>Ang sugtanan nga ini epektibo sa petsa nga akon ginsignahan.</li>
                </ol>
                <div style="display:flex;justify-content:space-between;margin-top:28px;gap:20px;">
                    <div style="text-align:center;flex:1;">
                        <div style="border-top:1.5px solid #334155;padding-top:6px;font-size:11px;color:#64748b;">NIA Representative</div>
                        <div style="font-size:13px;font-weight:700;color:#1e293b;">_______________</div>
                    </div>
                    <div style="text-align:center;flex:1;">
                        <div style="border-top:1.5px solid #334155;padding-top:6px;font-size:11px;color:#64748b;">Aplikante/Mangunguma</div>
                        <div style="font-size:13px;font-weight:700;color:#1e293b;" id="coll_ag_sig">_______________</div>
                    </div>
                </div>
            </div>
        </div>{{-- /collRegStep2 --}}

        {{-- Footer buttons --}}
        <div style="flex-shrink:0;display:flex;justify-content:flex-end;gap:8px;padding:12px 22px;border-top:1px solid #e2f0e8;background:#f8fffe;">
            <div id="collStep1Btns" style="display:flex;gap:8px;">
                <button type="button" onclick="closeModal('registerModal')"
                    style="padding:8px 18px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" onclick="collRegGoStep2()"
                    style="padding:8px 18px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
            </div>
            <div id="collStep2Btns" style="display:none;gap:8px;">
                <button type="button" onclick="collRegGoStep1()"
                    style="padding:8px 16px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
                <button type="button" onclick="closeModal('registerModal')"
                    style="padding:8px 16px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit"
                    style="padding:8px 18px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-paper-plane"></i> Submit for Review
                </button>
            </div>
        </div>
    </form>
</div>
</div>

{{-- STATUS FORM --}}
<form method="POST" action="{{ route('collector.farmers.updateStatus') }}" id="statusForm" style="display:none;">
    @csrf
    <input type="hidden" name="farmer_id" id="sf_farmer_id">
    <input type="hidden" name="status" id="sf_status">
</form>

@endsection

@section('scripts')
<script>
// ── Tab switching ─────────────────────────────────────────────
function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function(t){ t.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
    document.getElementById(tabId).classList.add('active');
    if (btn) btn.classList.add('active');
}

// ── View farmer ───────────────────────────────────────────────
function viewFarmer(f) {
    var rows = [
        ['Farmer ID', f.farmer_id],
        ['Name', f.name],
        ['Irrigation Area', f.irrigation_area || '—'],
        ['Contact', f.contact || '—'],
        ['Status', f.status || 'Active'],
        ['Farm Size', f.farm_size ? f.farm_size + ' ha' : '—'],
        ['Crop Type', f.crop_type || '—'],
        ['Address', f.address || '—'],
        ['Total Paid', '₱' + parseFloat(f.total_paid || 0).toLocaleString('en-PH', {minimumFractionDigits:2})],
    ];
    document.getElementById('viewFarmerBody').innerHTML =
        '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
        + rows.map(function(r){
            return '<tr style="border-bottom:1px solid #f0f7f2;">'
                + '<td style="padding:8px 10px;color:#7f8c8d;font-weight:600;white-space:nowrap;">' + r[0] + '</td>'
                + '<td style="padding:8px 10px;color:#1a2e1a;font-weight:500;">' + r[1] + '</td>'
                + '</tr>';
          }).join('')
        + '</table>';
    document.getElementById('viewFarmerModal').classList.add('active');
}

// ── Toggle farmer status ──────────────────────────────────────
function toggleStatus(farmerId, current) {
    var newStatus = current === 'Active' ? 'Inactive' : 'Active';
    if (!confirm('Change status to ' + newStatus + '?')) return;
    document.getElementById('sf_farmer_id').value = farmerId;
    document.getElementById('sf_status').value    = newStatus;
    document.getElementById('statusForm').submit();
}

// ── Filters ───────────────────────────────────────────────────
function collFarmerSetFilter(key, val, btn) {
    document.querySelectorAll('#statusFilter .filter-chip').forEach(function(c){ c.classList.remove('active'); });
    btn.classList.add('active');
    var url = new URL(window.location.href);
    if (val) url.searchParams.set(key, val);
    else url.searchParams.delete(key);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

function applyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr').forEach(function(row){
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

// ── Open registration modal ───────────────────────────────────
function openRegisterModal() {
    document.getElementById('collRegForm')?.reset();
    collRegGoStep1();
    document.getElementById('registerModal').classList.add('active');
    // Reset pledge area texts
    document.getElementById('coll_reg_pledge_area').textContent   = '_______________';
    document.getElementById('coll_reg_approval_area').textContent = '_______________';
}

// ── NIA Step 2 ────────────────────────────────────────────────
function collRegGoStep2() {
    var required = ['coll_reg_farmer_id','coll_reg_name','coll_reg_address','coll_reg_contact','coll_reg_dob','coll_reg_birthplace'];
    var labels   = {
        coll_reg_farmer_id: 'Farmer ID', coll_reg_name: 'Full Name',
        coll_reg_address: 'Address',     coll_reg_contact: 'Contact',
        coll_reg_dob: 'Date of Birth',   coll_reg_birthplace: 'Birthplace'
    };
    var missing = required.filter(function(id){ var el=document.getElementById(id); return !el||!el.value.trim(); });
    if (missing.length > 0) { alert('Please fill in: ' + missing.map(function(id){ return labels[id]; }).join(', ')); return; }

    var area = document.getElementById('coll_reg_area');
    if (!area || !area.value) { alert('Please select Irrigation Area.'); return; }

    // Auto-calc age
    var dob = document.getElementById('coll_reg_dob')?.value;
    if (dob) {
        var age = Math.floor((Date.now() - new Date(dob)) / (365.25*24*3600*1000));
        var ageEl = document.getElementById('coll_reg_age');
        if (ageEl && age > 0) ageEl.value = age;
    }

    // Fill agreement placeholders
    var name    = document.getElementById('coll_reg_name')?.value.trim()    || '_______________';
    var address = document.getElementById('coll_reg_address')?.value.trim() || '_______________';
    var areaVal = area.value || '_______________';

    function s(id, v){ var e=document.getElementById(id); if(e) e.textContent=v; }
    s('coll_ag_name',  name);
    s('coll_ag_addr',  address);
    s('coll_ag_area',  areaVal + " Irrigators' Association, Inc.");
    s('coll_ag_area2', areaVal);
    s('coll_ag_sig',   name);

    document.getElementById('collRegStep1').style.display = 'none';
    document.getElementById('collRegStep2').style.display = 'block';
    document.getElementById('collStep1Btns').style.display = 'none';
    document.getElementById('collStep2Btns').style.display = 'flex';

    var s2n=document.getElementById('collStep2Num'), s2l=document.getElementById('collStep2Lbl'), ln=document.getElementById('collStepLine');
    if(s2n){ s2n.style.background='linear-gradient(135deg,#2ecc71,#16a34a)'; s2n.style.color='#fff'; s2n.style.boxShadow='0 3px 8px rgba(46,204,113,.35)'; }
    if(s2l) s2l.style.color='#16a34a';
    if(ln)  ln.style.background='#86efac';
}

// ── NIA Step 1 (back) ─────────────────────────────────────────
function collRegGoStep1() {
    document.getElementById('collRegStep1').style.display = 'block';
    document.getElementById('collRegStep2').style.display = 'none';
    document.getElementById('collStep1Btns').style.display = 'flex';
    document.getElementById('collStep2Btns').style.display = 'none';

    var s2n=document.getElementById('collStep2Num'), s2l=document.getElementById('collStep2Lbl'), ln=document.getElementById('collStepLine');
    if(s2n){ s2n.style.background='#e2e8f0'; s2n.style.color='#94a3b8'; s2n.style.boxShadow='none'; }
    if(s2l) s2l.style.color='#94a3b8';
    if(ln)  ln.style.background='#e2e8f0';
}

// ── Tab restore from URL ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    var tab = new URLSearchParams(window.location.search).get('tab');
    if (tab === 'submissions') {
        var btn = document.querySelector('[onclick*="tab-submissions"]');
        if (btn) switchTab('tab-submissions', btn);
    }
});

// ── Close modal on ESC ────────────────────────────────────────
document.addEventListener('keydown', function(e){
    if (e.key==='Escape'){
        ['viewFarmerModal','registerModal'].forEach(function(id){
            document.getElementById(id)?.classList.remove('active');
        });
    }
});

function closeModal(id){ document.getElementById(id)?.classList.remove('active'); }
</script>
@endsection