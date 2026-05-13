@extends('layouts.collector')
@section('title', 'Farmers')
@section('page_title', 'Farmers')

@section('content')
@if(request('msg'))
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#27ae60;color:#fff;padding:12px 20px;border-radius:8px;z-index:9999;font-weight:600;display:flex;align-items:center;gap:8px;">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['submitted'=>'Registration submitted for admin review.','pending_deleted'=>'Pending registration removed.','updated'=>'Status updated.','deleted'=>'Farmer deleted.']; @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3500)</script>
@endif

<section class="farmers-section">

    <!-- Stats -->
    <div style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:18px;">
        <div style="display:flex;align-items:center;gap:7px;padding:7px 16px;border-radius:20px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);font-size:13px;font-weight:600;">
            <i class="fas fa-users" style="color:#27ae60;"></i> {{ $total_active }} Active
        </div>
        <div style="display:flex;align-items:center;gap:7px;padding:7px 16px;border-radius:20px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);font-size:13px;font-weight:600;">
            <i class="fas fa-user-slash" style="color:#e74c3c;"></i> {{ $total_inactive }} Inactive
        </div>
        @if($my_pending > 0)
        <div style="display:flex;align-items:center;gap:7px;padding:7px 16px;border-radius:20px;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);font-size:13px;font-weight:600;">
            <i class="fas fa-hourglass-half" style="color:#f39c12;"></i> {{ $my_pending }} My Pending Submissions
        </div>
        @endif
    </div>

    <!-- Tabs -->
    <div class="tab-bar">
        <button class="tab-btn {{ request('tab','farmers')==='farmers'?'active':'' }}"
            onclick="switchTab('tab-farmers', this)">
            <i class="fas fa-users"></i> All Farmers
        </button>
        <button class="tab-btn {{ request('tab')==='submissions'?'active':'' }}"
            onclick="switchTab('tab-submissions', this)">
            <i class="fas fa-paper-plane"></i> My Submissions
            @if($my_pending > 0)<span class="tab-badge">{{ $my_pending }}</span>@endif
        </button>
        <button class="tab-btn" onclick="openRegisterModal()">
            <i class="fas fa-plus"></i> Register Farmer
        </button>
    </div>

    <!-- ALL FARMERS TAB -->
    <div class="tab-content {{ request('tab','farmers')==='farmers'?'active':'' }}" id="tab-farmers">
        <div class="table-controls">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="searchInput" placeholder="Search by name, ID, contact..."
                    value="{{ $search }}" onkeyup="applyFilters()">
            </div>
            <button class="btn-filter" onclick="toggleEl('statusFilter')">
                <i class="fas fa-filter"></i> Status
            </button>
        </div>

        <div id="statusFilter" style="display:none;margin-bottom:14px;">
            <div style="display:flex;gap:8px;">
                <button class="filter-chip {{ $filter_status==='' ? 'active':'' }}"
                    onclick="collFarmerSetFilter('status','',this)">All</button>
                <button class="filter-chip {{ $filter_status==='Active' ? 'active':'' }}"
                    onclick="collFarmerSetFilter('status','Active',this)">Active</button>
                <button class="filter-chip {{ $filter_status==='Inactive' ? 'active':'' }}"
                    onclick="collFarmerSetFilter('status','Inactive',this)">Inactive</button>
            </div>
        </div>

        <div class="table-card">
            <div class="table-container">
                <table class="data-table" id="farmersTable">
                    <thead>
                        <tr>
                            <th>Farmer ID</th><th>Name</th><th>Area</th>
                            <th>Contact</th><th>Status</th><th>Total Paid</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($farmers as $f)
                        <tr>
                            <td><strong>{{ $f->farmer_id }}</strong></td>
                            <td>{{ $f->name }}</td>
                            <td>{{ $f->irrigation_area ?? '—' }}</td>
                            <td>{{ $f->contact ?? '—' }}</td>
                            <td>
                                <span class="badge badge-{{ strtolower($f->status ?? 'active') }}">
                                    {{ $f->status ?? 'Active' }}
                                </span>
                            </td>
                            <td class="td-amount">&#8369;{{ number_format($f->total_paid ?? 0, 2) }}</td>
                            <td>
                                <div class="action-group">
                                    <button class="btn-icon btn-icon-edit" title="View Details"
                                        onclick='viewFarmer(@json($f))'>
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn-icon" title="Toggle Status"
                                        onclick='toggleStatus("{{ $f->farmer_id }}", "{{ $f->status ?? 'Active' }}")'>
                                        <i class="fas fa-toggle-{{ ($f->status ?? 'Active') === 'Active' ? 'on' : 'off' }}"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="no-records">
                            <i class="fas fa-user-slash" style="font-size:32px;display:block;margin-bottom:8px;opacity:0.2;"></i>
                            No farmers found.
                        </td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($total_pages > 1)
        <div class="pagination">
            <div class="pagination-info">
                Showing {{ $offset + 1 }}–{{ min($offset + $per_page, $total_rows) }}
                of {{ $total_rows }} farmers
            </div>
            <div class="pagination-controls">
                <button onclick="collFarmersGoPage(1)" class="page-btn {{ $page<=1?'disabled':'' }}"><i class="fas fa-angle-double-left"></i></button>
                <button onclick="collFarmersGoPage({{ $page-1 }})" class="page-btn {{ $page<=1?'disabled':'' }}"><i class="fas fa-angle-left"></i></button>
                @for($p=max(1,$page-2);$p<=min($total_pages,$page+2);$p++)
                    <button onclick="collFarmersGoPage({{ $p }})" class="page-btn {{ $p===$page?'active':'' }}">{{ $p }}</button>
                @endfor
                <button onclick="collFarmersGoPage({{ $page+1 }})" class="page-btn {{ $page>=$total_pages?'disabled':'' }}"><i class="fas fa-angle-right"></i></button>
                <button onclick="collFarmersGoPage({{ $total_pages }})" class="page-btn {{ $page>=$total_pages?'disabled':'' }}"><i class="fas fa-angle-double-right"></i></button>
            </div>
        </div>
        @endif
    </div>

    <!-- MY SUBMISSIONS TAB -->
    <div class="tab-content {{ request('tab')==='submissions'?'active':'' }}" id="tab-submissions">
        @if($submissions->isEmpty())
        <div style="text-align:center;padding:48px;color:#94a3b8;">
            <i class="fas fa-paper-plane" style="font-size:40px;opacity:.3;display:block;margin-bottom:12px;"></i>
            <p>No submissions yet.</p>
        </div>
        @else
        @foreach($submissions as $reg)
        <div style="background:#fff;border:1px solid rgba(0,0,0,.07);border-left:4px solid
            {{ $reg->review_status==='approved' ? '#2ecc71' : ($reg->review_status==='rejected' ? '#e74c3c' : '#f39c12') }};
            border-radius:10px;padding:14px 18px;margin-bottom:10px;">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;">
                <div>
                    <div style="font-weight:700;color:#1a2e1a;font-size:14px;">{{ $reg->name }}</div>
                    <div style="font-size:12px;color:#7f8c8d;margin-top:2px;">
                        {{ $reg->farmer_id ?? '—' }} · {{ $reg->irrigation_area ?? '—' }}
                    </div>
                </div>
                <span style="font-size:11px;font-weight:700;padding:3px 10px;border-radius:20px;
                    background:{{ $reg->review_status==='approved' ? '#dcfce7' : ($reg->review_status==='rejected' ? '#fff1f2' : '#fff7ed') }};
                    color:{{ $reg->review_status==='approved' ? '#16a34a' : ($reg->review_status==='rejected' ? '#be123c' : '#c2410c') }};">
                    {{ ucfirst($reg->review_status ?? 'pending') }}
                </span>
            </div>
            @if($reg->review_status === 'pending')
            <form method="POST" action="{{ route('collector.farmers.cancelSubmission') }}" style="margin-top:10px;">
                @csrf
                <input type="hidden" name="pending_id" value="{{ $reg->id }}">
                <button type="submit" style="padding:6px 14px;background:rgba(231,76,60,.1);color:#e74c3c;border:1px solid rgba(231,76,60,.3);border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;">
                    <i class="fas fa-trash"></i> Cancel Submission
                </button>
            </form>
            @endif
        </div>
        @endforeach
        @endif
    </div>
</section>

<!-- VIEW FARMER MODAL -->
<div class="modal-overlay" id="viewFarmerModal" onclick="if(event.target===this)closeModal('viewFarmerModal')">
<div class="modal-box modal-sm">
    <div class="modal-head">
        <h3><i class="fas fa-user"></i> Farmer Details</h3>
        <button class="btn-modal-close" onclick="closeModal('viewFarmerModal')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body" id="viewFarmerBody"></div>
    <div class="modal-foot">
        <button class="btn-modal-cancel" onclick="closeModal('viewFarmerModal')"><i class="fas fa-times"></i> Close</button>
    </div>
</div>
</div>

<!-- NIA REGISTRATION MODAL (2-step) — Collector -->
<div class="modal-overlay" id="registerModal" onclick="if(event.target===this)closeModal('registerModal')">
<div class="modal-box" style="max-width:780px;width:95%;max-height:92vh;display:flex;flex-direction:column;overflow:hidden;border-radius:16px;">

    <div class="modal-head">
        <h3><i class="fas fa-user-plus"></i> Register New Farmer</h3>
        <button class="btn-modal-close" onclick="closeModal('registerModal')"><i class="fas fa-times"></i></button>
    </div>

    {{-- Stepper --}}
    <div style="padding:14px 22px 0;flex-shrink:0;">
        <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:16px;padding:0 20px;">
            <div style="display:flex;flex-direction:column;align-items:center;gap:5px;flex:1;" id="collStep1Ind">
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
        <div id="collRegStep1" style="flex:1;overflow-y:auto;padding:0 22px 14px;">
            <div style="text-align:center;margin-bottom:12px;">
                <div style="font-size:12px;font-weight:900;letter-spacing:1px;color:#1e293b;text-transform:uppercase;">Aplikasyon sa Pagpamiembro</div>
                <div style="font-size:11px;color:#64748b;">Irrigators' Association, Inc.</div>
            </div>

            {{-- I. Personal --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;">
                <i class="fas fa-user"></i> I. Personal Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                @include('partials.nia-form-field',['id'=>'coll_reg_farmer_id','name'=>'farmer_id','label'=>'FARMER ID','value'=>$next_farmer_id,'readonly'=>true,'required'=>true])
                @include('partials.nia-form-field',['id'=>'coll_reg_name','name'=>'name','label'=>'NGALAN SANG MANGUNGUMA (FULL NAME)','placeholder'=>'Juan Dela Cruz','required'=>true])
                @include('partials.nia-form-field',['id'=>'coll_reg_position','name'=>'position_in_ia','label'=>'POSISYON SA IA','placeholder'=>'Member / Officer'])
                @include('partials.nia-form-field',['id'=>'coll_reg_address','name'=>'address','label'=>'PULOY-AN / ADDRESS','placeholder'=>'Complete address','required'=>true])
                @include('partials.nia-form-field',['id'=>'coll_reg_birthplace','name'=>'birthplace','label'=>'DUOG NGA NATAWHAN (BIRTHPLACE)','placeholder'=>'Municipality, Province','required'=>true])
                @include('partials.nia-form-field',['id'=>'coll_reg_dob','name'=>'date_of_birth','label'=>'PETSA (DATE OF BIRTH)','type'=>'date','required'=>true])
                @include('partials.nia-form-select',['name'=>'civil_status','label'=>'ESTADO (CIVIL STATUS)','options'=>['Single','Married','Widowed','Separated']])
                @include('partials.nia-form-field',['name'=>'occupation','label'=>'TRABAHO (OCCUPATION)','placeholder'=>'Farmer'])
                @include('partials.nia-form-field',['id'=>'coll_reg_age','name'=>'age','label'=>'EDAD (AGE)','type'=>'number','placeholder'=>'0'])
                @include('partials.nia-form-field',['name'=>'education','label'=>'EDUKASYON (EDUCATION)','placeholder'=>'Elementary / High School / College'])
                @include('partials.nia-form-field',['name'=>'spouse_name','label'=>'NGALAN SANG ASAWA (SPOUSE NAME)','placeholder'=>'Spouse full name'])
                @include('partials.nia-form-field',['name'=>'num_children','label'=>'PILA ANG KABATAAN (NO. OF CHILDREN)','type'=>'number','placeholder'=>'0'])
                @include('partials.nia-form-field',['id'=>'coll_reg_contact','name'=>'contact','label'=>'CONTACT NUMBER','placeholder'=>'09XXXXXXXXX','required'=>true])
                @include('partials.nia-form-field',['name'=>'email','label'=>'EMAIL ADDRESS','type'=>'email','placeholder'=>'email@example.com'])
            </div>

            {{-- II. Farm --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;">
                <i class="fas fa-seedling"></i> II. Farm Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:10px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">IRRIGATION AREA <span style="color:#e74c3c;">*</span></label>
                    <select id="coll_reg_area" name="irrigation_area" required
                        style="padding:8px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;background:#f8fffe;outline:none;width:100%;box-sizing:border-box;cursor:pointer;">
                        <option value="">Select</option>
                        @foreach($areas as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                @include('partials.nia-form-field',['name'=>'farm_size','label'=>'FARM SIZE (HECTARES)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                @include('partials.nia-form-select',['name'=>'crop_type','label'=>'CROP TYPE','options'=>['Rice','Corn','Vegetables','Mixed']])
            </div>

            {{-- III. Tenurial --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;">
                <i class="fas fa-file-signature"></i> III. TENURIAL STATUS & MEMBERSHIP FEE
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                @include('partials.nia-form-select',['name'=>'tenurial_status','label'=>'TENURIAL STATUS','options'=>['Owner','Tenant','Lessee','Other']])
                @include('partials.nia-form-field',['name'=>'owner_name','label'=>'NGALAN SANG TAG-IYA (OWNER NAME)','placeholder'=>'Name of landowner'])
                <div style="grid-column:span 2;">@include('partials.nia-form-field',['name'=>'owner_address','label'=>'ADDRESS SANG TAG-IYA (OWNER ADDRESS)','placeholder'=>"Landowner's address"])</div>
                @include('partials.nia-form-field',['name'=>'membership_fee_paid','label'=>'MEMBERSHIP FEE PAID (₱)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                @include('partials.nia-form-field',['name'=>'receipt_no','label'=>'OFFICIAL RECEIPT NO.','placeholder'=>'Receipt number'])
                @include('partials.nia-form-field',['name'=>'date_of_payment','label'=>'DATE OF PAYMENT','type'=>'date'])
                <input type="hidden" name="status" value="Active">
            </div>
        </div>{{-- /step1 --}}

        {{-- ── STEP 2: Agreement ── --}}
        <div id="collRegStep2" style="display:none;flex:1;overflow-y:auto;padding:0 22px 14px;">
            <div style="background:#fff;border:1px solid #e2f0e8;border-radius:10px;padding:22px 26px;font-size:12px;line-height:1.8;color:#1e293b;">
                <h2 style="text-align:center;font-size:14px;font-weight:900;letter-spacing:1px;margin-bottom:3px;">KASUGTANAN SA PAGPAMIEMBRO</h2>
                <p style="text-align:center;font-size:11px;color:#64748b;margin-bottom:12px;">Irrigators' Association, Inc.</p>
                <p style="text-align:right;font-size:11px;color:#64748b;margin-bottom:8px;">___________ (PETSA)</p>
                <p><strong>SA MGA HUNTA DIREKTIBA</strong><br>
                <strong id="coll_ag_area">IA-001 Irrigators' Association, Inc.</strong><br>___________________, Antique</p>
                <p><strong>MGA GINOO:</strong></p>
                <p>Ako si <strong id="coll_ag_name">_______________</strong> sa husto nga edad, may asawa o bana/soltero o dalaga, naga-uli sa <strong id="coll_ag_name2">_______________</strong> nagapasugot nga mangin miembro sang <strong id="coll_ag_area2">_______________</strong> Irrigators Association, Inc. nga nasakupan sang ___________________ Irrigation System. Ako nakapamati sa sang mga paathag nga ginhatag sang mga opisyales sang Irrigators' Association kag nahangpan ko ang katuyuan kag mga pagsulundan sang Asosasyon.</p>
                <p>Bilang matuod nga miembro, ako nagapasugot sa mga masunod nga kondisyones:</p>
                <ol style="padding-left:18px;">
                    <li>Sa pagtuman sang mga probisyon, sang Artikulo sang Pag-ulolupod, Pangkasuguan (By laws) kag iban pa nga mga polisa nga gin-aprobahan sang General Assembly kag pagkasugot sang penalidad nga igahatag sa akon suno sa laye sang Asosasyon.</li>
                    <li>Sa pagtambong sang tanan nga meeting, konperensya kag mga seminar nga ginapatigayon sang Hunta Direktiba kag iban pa nga ahensya sang Gobyerno sa pagpauswag sang produksyon.</li>
                    <li>Sa pagbayad sang nakaigo nga Irrigation Service Fee (ISF) Irrigation Fee (IF), Membership Fee, Annual Dues kag iban pa nga balayran sa hunto nga tion.</li>
                    <li>Sa paghatag sang boluntaryo nga serbisyo sa pagmentinar sang mga pasilidad kag estraktura nga sakup sang asosasyon para madevelop ang "Sense of Ownership and Belongingness" sa Irrigation System.</li>
                    <li>Sa pagtuman sang mga plano sang IA nahanungod sap ag-implementar sang Cropping Calendar and Pattern of Planting (CCPP) kag Water Delivery and Distribution (WDD).</li>
                    <li>Sa pagpartisipar sa tanan nga aktibidades sang IA para sa tayuyon kag mayo nga pagdumalahan.</li>
                    <li>Sa pag-asumer sa mga responsibilidad, pagsunod kag pagsakdag sang mga kondisyones kag kasugtanan nga ginpasar sang NIA kag IA sa pagdumala kag pagmentinar sang Irrigation system.</li>
                </ol>
                <p>Sa pagmatuod, ako nagapirma sang akon ngalan sa sin inga adlaw, petsa ___ sang ___________, ____.</p>
                <div style="display:flex;justify-content:flex-end;margin-top:20px;padding-top:14px;border-top:1px dashed #d1e8d9;">
                    <div style="text-align:center;">
                        <div style="width:180px;border-bottom:1.5px solid #334155;margin:0 auto 4px;"></div>
                        <div style="font-size:11px;color:#64748b;">Aplikante/Mangunguma</div>
                        <div style="font-size:13px;font-weight:700;color:#1e293b;" id="coll_ag_sig">_______________</div>
                    </div>
                </div>
            </div>
        </div>{{-- /step2 --}}

        {{-- Footer buttons --}}
        <div style="flex-shrink:0;display:flex;justify-content:flex-end;gap:8px;padding:12px 22px;border-top:1px solid #e2f0e8;background:#f8fffe;">
            <div id="collStep1Btns" style="display:flex;gap:8px;">
                <button type="button" onclick="closeModal('registerModal')"
                    style="padding:8px 16px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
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
                <button type="button" onclick="window.print()"
                    style="padding:8px 16px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-print"></i> Print Agreement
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

<!-- STATUS TOGGLE FORM -->
<form method="POST" action="{{ route('collector.farmers.updateStatus') }}" id="statusForm" style="display:none;">
    @csrf
    <input type="hidden" name="farmer_id" id="sf_farmer_id">
    <input type="hidden" name="status" id="sf_status">
</form>
@endsection

@section('scripts')
<script>
// ── Existing functions ────────────────────────────────────────
function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
    btn.classList.add('active');
}

function openRegisterModal() {
    collRegGoStep1();
    document.getElementById('collRegForm')?.reset();
    document.getElementById('registerModal').classList.add('active');
}

function toggleStatus(farmerId, current) {
    var newStatus = current === 'Active' ? 'Inactive' : 'Active';
    if (!confirm('Change status to ' + newStatus + '?')) return;
    document.getElementById('sf_farmer_id').value = farmerId;
    document.getElementById('sf_status').value    = newStatus;
    document.getElementById('statusForm').submit();
}

function collFarmerSetFilter(key, val, btn) {
    document.querySelectorAll('#statusFilter .filter-chip').forEach(c => c.classList.remove('active'));
    btn.classList.add('active');
    var url = new URL(window.location.href);
    if (val) url.searchParams.set(key, val);
    else url.searchParams.delete(key);
    url.searchParams.delete('page');
    if (typeof window.navigate === 'function') window.navigate(url.toString(), true);
    else window.location.href = url.toString();
}

function collFarmersGoPage(page) {
    if (page < 1) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    if (typeof window.navigate === 'function') window.navigate(url.toString(), true);
    else window.location.href = url.toString();
}

function applyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr').forEach(row => {
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

function toggleEl(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

// ── NIA 2-step registration (collector) ──────────────────────
function collRegGoStep2() {
    var required = ['coll_reg_farmer_id','coll_reg_name','coll_reg_address','coll_reg_contact','coll_reg_dob','coll_reg_birthplace'];
    var labels   = {coll_reg_farmer_id:'Farmer ID',coll_reg_name:'Full Name',coll_reg_address:'Address',coll_reg_contact:'Contact',coll_reg_dob:'Date of Birth',coll_reg_birthplace:'Birthplace'};
    var missing  = required.filter(function(id){ var el=document.getElementById(id); return !el||!el.value.trim(); });
    if (missing.length > 0) { alert('Please fill in: ' + missing.map(function(id){ return labels[id]; }).join(', ')); return; }

    var area = document.getElementById('coll_reg_area');
    if (!area || !area.value) { alert('Please select Irrigation Area.'); return; }

    // Auto-calc age
    var dob = document.getElementById('coll_reg_dob')?.value;
    if (dob) {
        var age = Math.floor((Date.now() - new Date(dob)) / (365.25*24*3600*1000));
        var ageEl = document.getElementById('coll_reg_age');
        if (ageEl) ageEl.value = age;
    }

    // Fill agreement placeholders
    var name    = document.getElementById('coll_reg_name')?.value || '_______________';
    var areaVal = area.value || '_______________';
    ['coll_ag_name','coll_ag_name2','coll_ag_sig'].forEach(function(id){ var el=document.getElementById(id); if(el) el.textContent=name; });
    ['coll_ag_area','coll_ag_area2'].forEach(function(id){ var el=document.getElementById(id); if(el) el.textContent=areaVal+' Irrigators\' Association, Inc.'; });

    document.getElementById('collRegStep1').style.display = 'none';
    document.getElementById('collRegStep2').style.display = 'block';
    document.getElementById('collStep1Btns').style.display = 'none';
    document.getElementById('collStep2Btns').style.display = 'flex';

    // Activate step 2 indicator
    var s2n = document.getElementById('collStep2Num');
    var s2l = document.getElementById('collStep2Lbl');
    var ln  = document.getElementById('collStepLine');
    if (s2n) { s2n.style.background='linear-gradient(135deg,#2ecc71,#16a34a)'; s2n.style.color='#fff'; s2n.style.boxShadow='0 3px 8px rgba(46,204,113,.35)'; }
    if (s2l) s2l.style.color = '#16a34a';
    if (ln)  ln.style.background = '#86efac';
}

function collRegGoStep1() {
    document.getElementById('collRegStep1').style.display = 'block';
    document.getElementById('collRegStep2').style.display = 'none';
    document.getElementById('collStep1Btns').style.display = 'flex';
    document.getElementById('collStep2Btns').style.display = 'none';

    // Reset step 2 indicator
    var s2n = document.getElementById('collStep2Num');
    var s2l = document.getElementById('collStep2Lbl');
    var ln  = document.getElementById('collStepLine');
    if (s2n) { s2n.style.background='#e2e8f0'; s2n.style.color='#94a3b8'; s2n.style.boxShadow='none'; }
    if (s2l) s2l.style.color = '#94a3b8';
    if (ln)  ln.style.background = '#e2e8f0';
}

// Tab restore from URL
document.addEventListener('DOMContentLoaded', function() {
    var tab = new URLSearchParams(window.location.search).get('tab');
    if (tab === 'submissions') {
        var btn = document.querySelector('[onclick*="tab-submissions"]');
        if (btn) switchTab('tab-submissions', btn);
    }
});
</script>
@endsection