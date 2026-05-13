@extends('layouts.admin')
@section('title', 'Farmers')
@section('page_title', 'Farmers')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin/farmers.css') }}">

@if(request('msg'))
<div id="pageToast" class="toast-success">
    <i class="fas fa-check-circle"></i>
    @php $msgs=['added'=>'Farmer registered successfully.','updated'=>'Farmer updated successfully.','deleted'=>'Farmer deleted.','approved'=>'Registration approved.','rejected'=>'Registration rejected.','history_updated'=>'Registration history updated.']; @endphp
    {{ $msgs[request('msg')] ?? 'Action completed.' }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3500)</script>
@endif

<section class="farmers-section">
    <div style="background:rgba(255,255,255,0.97);border-radius:14px;box-shadow:0 4px 18px rgba(0,0,0,0.10);border:1px solid rgba(46,204,113,0.20);padding:12px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <button class="quick-tab-btn {{ !in_array(request('tab'),['pending','history'])?'active':'' }}" onclick="switchTab('tab-all',this)">
                <i class="fas fa-users"></i> All Farmers
            </button>
            <button class="quick-tab-btn {{ request('tab')==='pending'?'active':'' }}" onclick="switchTab('tab-pending',this)">
                <i class="fas fa-hourglass-half"></i> Pending Registrations
                @if(isset($pending_reg_count)&&$pending_reg_count>0)
                    <span style="background:#e74c3c;color:#fff;font-size:10px;font-weight:800;border-radius:10px;padding:1px 6px;margin-left:2px;">{{ $pending_reg_count }}</span>
                @endif
            </button>
            <button class="quick-tab-btn {{ request('tab')==='history'?'active':'' }}" onclick="switchTab('tab-history',this)">
                <i class="fas fa-history"></i> Registration History
            </button>
        </div>
        <button class="btn-add-farmer" onclick="openAddFarmerModal()">
            <i class="fas fa-plus"></i> Add Farmer
        </button>
    </div>

    <div style="background:rgba(255,255,255,0.97);border-radius:14px;box-shadow:0 4px 20px rgba(0,0,0,0.10);border:1px solid rgba(46,204,113,0.15);overflow:hidden;">

        {{-- ALL FARMERS --}}
        <div class="tab-content {{ !in_array(request('tab'),['pending','history'])?'active':'' }}" id="tab-all">
            <div style="display:flex;gap:10px;padding:14px;flex-wrap:wrap;align-items:center;">
                <div class="search-box"><i class="fas fa-search"></i><input type="text" id="searchInput" placeholder="Search by name, ID, area..." onkeyup="applyFilters()"></div>
                <button class="btn-filter" onclick="toggleEl('statusFilterAll')"><i class="fas fa-filter"></i> Status</button>
            </div>
            <div id="statusFilterAll" style="display:none;padding:0 14px 14px;gap:8px;flex-wrap:wrap;">
                <button class="filter-chip active" onclick="setFarmerStatus('all',this)">All</button>
                <button class="filter-chip" onclick="setFarmerStatus('Active',this)">Active</button>
                <button class="filter-chip" onclick="setFarmerStatus('Inactive',this)">Inactive</button>
            </div>
            <div class="table-container">
                <table class="data-table" id="farmersTable">
                    <thead>
                        <tr><th>Farmer ID</th><th>Name</th><th>Area</th><th>Contact</th><th>Farm Size</th><th>Status</th><th>Total Paid</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                    @forelse($farmers as $f)
                        <tr data-status="{{ $f->status }}">
                            <td><strong>{{ $f->farmer_id }}</strong></td>
                            <td>{{ $f->name }}</td>
                            <td>{{ $f->irrigation_area }}</td>
                            <td>{{ $f->contact }}</td>
                            <td>{{ $f->farm_size ? number_format($f->farm_size,2).' ha' : '—' }}</td>
                            <td><span class="status-badge {{ strtolower($f->status) }}">{{ $f->status }}</span></td>
                            <td class="amount">&#8369;{{ number_format($f->total_paid,2) }}</td>
                            <td>
                                <div class="action-buttons">
                                    <button class="btn-action btn-view" onclick='openView(@json($f))'><i class="fas fa-eye"></i></button>
                                    <button class="btn-action btn-edit" onclick='openEdit(@json($f))'><i class="fas fa-edit"></i></button>
                                    <form method="POST" action="{{ route('admin.farmers.destroy') }}" style="display:inline" onsubmit="return confirm('Delete {{ addslashes($f->name) }}?')">
                                        @csrf
                                        <input type="hidden" name="farmer_id" value="{{ $f->farmer_id }}">
                                        <button type="submit" class="btn-action btn-delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="no-records" style="text-align:center;padding:48px 20px;color:#7f8c8d;">
                                <i class="fas fa-user-slash" style="font-size:40px;display:block;margin-bottom:12px;opacity:0.25;color:#7f8c8d;"></i>
                                No farmers found.
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- PENDING --}}
        <div class="tab-content {{ request('tab')==='pending'?'active':'' }}" id="tab-pending">
            <div style="padding:20px;">
                @if($pending_registrations->isEmpty())
                <div style="text-align:center;padding:48px;color:#94a3b8;"><i class="fas fa-check-circle" style="font-size:40px;opacity:.3;display:block;margin-bottom:12px;"></i><p>No pending registrations.</p></div>
                @else
                @foreach($pending_registrations as $reg)
                @php
                    $sc = ['pending'=>'#f59e0b','approved'=>'#16a34a','rejected'=>'#e74c3c'];
                    $si = ['pending'=>'hourglass-half','approved'=>'check-circle','rejected'=>'times-circle'];
                    $borderColor = $sc[$reg->review_status] ?? '#94a3b8';
                @endphp
                <div style="background:#fff;border:1px solid #e2f0e8;border-left:4px solid {{ $borderColor }};border-radius:12px;padding:16px 20px;margin-bottom:12px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                        <div>
                            <div style="font-size:15px;font-weight:800;color:#1a2e1a;">
                                {{ $reg->name }}
                                <span style="font-size:12px;font-weight:600;color:#64748b;">({{ $reg->farmer_id }})</span>
                            </div>
                            <div style="font-size:11px;color:#94a3b8;margin-top:3px;display:flex;align-items:center;gap:10px;">
                                <span><i class="fas fa-{{ $reg->submitted_by ? 'user-tie' : 'globe' }}"></i>
                                    {{ $reg->submitted_by ? 'Collector Submission' : 'Self-Registration' }}
                                </span>
                                <span><i class="fas fa-clock"></i>
                                    {{ \Carbon\Carbon::parse($reg->submitted_at)->timezone('Asia/Manila')->format('M d, Y g:i A') }}
                                </span>
                            </div>
                        </div>
                        <span style="display:inline-flex;align-items:center;gap:5px;padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;color:#fff;background:{{ $borderColor }};">
                            <i class="fas fa-{{ $si[$reg->review_status] ?? 'question' }}"></i>
                            {{ ucfirst($reg->review_status) }}
                        </span>
                    </div>

                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:8px;font-size:12px;margin-bottom:12px;">
                        <div><span style="font-weight:700;color:#64748b;display:block;font-size:10px;text-transform:uppercase;">Email</span>{{ $reg->email ?? '—' }}</div>
                        <div><span style="font-weight:700;color:#64748b;display:block;font-size:10px;text-transform:uppercase;">Contact</span>{{ $reg->contact }}</div>
                        <div><span style="font-weight:700;color:#64748b;display:block;font-size:10px;text-transform:uppercase;">Area</span>{{ $reg->irrigation_area }}</div>
                        <div><span style="font-weight:700;color:#64748b;display:block;font-size:10px;text-transform:uppercase;">Farm Size</span>{{ $reg->farm_size ? $reg->farm_size . ' ha' : '—' }}</div>
                    </div>

                    @if($reg->review_note)
                    <div style="margin-bottom:10px;padding:8px 12px;background:rgba(0,0,0,.04);border-radius:8px;font-size:12px;color:#64748b;">
                        <i class="fas fa-comment"></i> <strong>Note:</strong> {{ $reg->review_note }}
                    </div>
                    @endif

                    @if($reg->review_status === 'pending')
                    <form method="POST" action="{{ route('admin.farmers.approve') }}" id="approveForm{{ $reg->id }}"
                        data-reject-url="{{ route('admin.farmers.reject') }}">
                        @csrf
                        <input type="hidden" name="reg_id" value="{{ $reg->id }}">
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <button type="button"
                                onclick='openViewRegForm(@json($reg))'
                                style="padding:7px 14px;background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                                <i class="fas fa-file-alt"></i> Show Form
                            </button>
                            <input type="text" name="review_note"
                                placeholder="Optional review note..."
                                style="flex:1;min-width:180px;padding:7px 12px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;outline:none;">
                            <button type="submit"
                                style="padding:7px 16px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                                <i class="fas fa-check"></i> Approve
                            </button>
                            <button type="button"
                                onclick="rejectReg({{ $reg->id }})"
                                style="padding:7px 16px;background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;border:none;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                                <i class="fas fa-times"></i> Reject
                            </button>
                        </div>
                    </form>
                    @else
                    <button type="button"
                        onclick='openViewRegForm(@json($reg))'
                        style="padding:7px 14px;background:#f8fafc;color:#475569;border:1px solid #e2e8f0;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                        <i class="fas fa-file-alt"></i> Show Form
                    </button>
                    @endif
                </div>
                @endforeach
                @endif
            </div>
        </div>

        {{-- HISTORY --}}
        <div class="tab-content {{ request('tab')==='history'?'active':'' }}" id="tab-history">
            <div class="table-container">
                <table class="data-table">
                    <thead><tr><th>Farmer ID</th><th>Name</th><th>Area</th><th>Submitted By</th><th>Submitted</th><th>Status</th><th>Reviewed By</th><th>Actions</th></tr></thead>
                    <tbody>
                    @forelse($all_registrations as $reg)
                        @php $colors=['approved'=>'#27ae60','rejected'=>'#e74c3c','pending'=>'#e67e22'];$bgs=['approved'=>'rgba(46,204,113,.12)','rejected'=>'rgba(231,76,60,.12)','pending'=>'rgba(243,156,18,.12)']; @endphp
                        <tr>
                            <td><strong>{{ $reg->farmer_id }}</strong></td>
                            <td>{{ $reg->name }}</td>
                            <td>{{ $reg->irrigation_area }}</td>
                            <td>{{ $reg->submittedBy ? $reg->submittedBy->full_name : 'Self' }}</td>
                            <td style="font-size:12px;">{{ date('M d, Y',strtotime($reg->submitted_at)) }}</td>
                            <td><span style="padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;background:{{ $bgs[$reg->review_status]??'rgba(0,0,0,.05)' }};color:{{ $colors[$reg->review_status]??'#7f8c8d' }};">{{ ucfirst($reg->review_status) }}</span></td>
                            <td style="font-size:12px;">{{ $reg->reviewedBy ? $reg->reviewedBy->full_name : '—' }}</td>
                            <td><button class="btn-action btn-edit" onclick='openEditHistory(@json($reg))'><i class="fas fa-edit"></i></button></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="no-records">No registration history.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════════════════════════════════════════════════
     ADD FARMER MODAL (NIA 2-step)
═══════════════════════════════════════════════════════════ --}}
<div class="modal-overlay" id="addFarmerModal" onclick="if(event.target===this)closeModal('addFarmerModal')">
<div class="modal-content" style="max-width:780px;max-height:92vh;display:flex;flex-direction:column;overflow:hidden;">
    <div class="modal-header">
        <h3><i class="fas fa-user-plus"></i> Register New Farmer</h3>
        <button class="btn-close" onclick="closeModal('addFarmerModal')"><i class="fas fa-times"></i></button>
    </div>
    <div style="padding:14px 24px 0;flex-shrink:0;">
        {{-- Stepper --}}
        <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:18px;padding:0 20px;">
            <div style="display:flex;flex-direction:column;align-items:center;gap:5px;flex:1;" id="niaStep1Indicator">
                <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#2ecc71,#16a34a);color:#fff;font-size:14px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 10px rgba(46,204,113,.35);">1</div>
                <div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#16a34a;text-align:center;">Aplikasyon sa<br>Pagpamiembro</div>
            </div>
            <div style="flex:1;height:2px;background:#e2e8f0;margin-top:-14px;" id="niaStepLine"></div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:5px;flex:1;" id="niaStep2Indicator">
                <div style="width:34px;height:34px;border-radius:50%;background:#e2e8f0;color:#94a3b8;font-size:14px;font-weight:800;display:flex;align-items:center;justify-content:center;">2</div>
                <div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;text-align:center;">Kasugtanan sa<br>Pagpamiembro</div>
            </div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.farmers.store') }}" id="addFarmerForm" style="display:flex;flex-direction:column;flex:1;overflow:hidden;">
        @csrf

        {{-- STEP 1 --}}
        <div id="niaAdminStep1" style="flex:1;overflow-y:auto;padding:0 24px 16px;">
            <div style="text-align:center;margin-bottom:14px;">
                <div style="font-size:13px;font-weight:900;letter-spacing:1px;color:#1e293b;text-transform:uppercase;">Aplikasyon sa Pagpamiembro</div>
                <div style="font-size:11px;color:#64748b;">Irrigators' Association, Inc.</div>
            </div>

            {{-- Section I --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:8px 0 6px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:12px;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-user"></i> I. Personal Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                @include('partials.nia-form-field', ['id'=>'admin_reg_farmer_id','name'=>'farmer_id','label'=>'FARMER ID','value'=>$next_farmer_id,'readonly'=>true,'required'=>true])
                @include('partials.nia-form-field', ['id'=>'admin_reg_name','name'=>'name','label'=>'NGALAN SANG MANGUNGUMA (FULL NAME)','placeholder'=>'Juan Dela Cruz','required'=>true])
                @include('partials.nia-form-field', ['id'=>'admin_reg_position','name'=>'position_in_ia','label'=>'POSISYON SA IA','placeholder'=>'Member / Officer'])
                @include('partials.nia-form-field', ['id'=>'admin_reg_address','name'=>'address','label'=>'PULOY-AN / ADDRESS','placeholder'=>'Complete address','required'=>true])
                @include('partials.nia-form-field', ['id'=>'admin_reg_birthplace','name'=>'birthplace','label'=>'DUOG NGA NATAWHAN (BIRTHPLACE)','placeholder'=>'Municipality, Province','required'=>true])
                @include('partials.nia-form-field', ['id'=>'admin_reg_dob','name'=>'date_of_birth','label'=>'PETSA (DATE OF BIRTH)','type'=>'date','required'=>true])
                @include('partials.nia-form-select', ['name'=>'civil_status','label'=>'ESTADO (CIVIL STATUS)','options'=>['Single','Married','Widowed','Separated']])
                @include('partials.nia-form-field', ['name'=>'occupation','label'=>'TRABAHO (OCCUPATION)','placeholder'=>'Farmer'])
                @include('partials.nia-form-field', ['id'=>'admin_reg_age','name'=>'age','label'=>'EDAD (AGE)','type'=>'number','placeholder'=>'0'])
                @include('partials.nia-form-field', ['name'=>'education','label'=>'EDUKASYON (EDUCATION)','placeholder'=>'Elementary / High School / College'])
                @include('partials.nia-form-field', ['name'=>'spouse_name','label'=>'NGALAN SANG ASAWA (SPOUSE NAME)','placeholder'=>'Spouse full name'])
                @include('partials.nia-form-field', ['name'=>'num_children','label'=>'PILA ANG KABATAAN (NO. OF CHILDREN)','type'=>'number','placeholder'=>'0'])
                @include('partials.nia-form-field', ['id'=>'admin_reg_contact','name'=>'contact','label'=>'CONTACT NUMBER','placeholder'=>'09XXXXXXXXX','required'=>true])
                @include('partials.nia-form-field', ['name'=>'email','label'=>'EMAIL ADDRESS','type'=>'email','placeholder'=>'email@example.com'])
            </div>

            {{-- Section II --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:8px 0 6px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:12px;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-seedling"></i> II. Farm Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:10px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">IRRIGATION AREA <span style="color:#e74c3c;">*</span></label>
                    <select id="admin_reg_area" name="irrigation_area" required style="padding:8px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;background:#f8fffe;outline:none;width:100%;box-sizing:border-box;cursor:pointer;">
                        <option value="">Select</option>
                        @foreach($areas as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                @include('partials.nia-form-field', ['name'=>'farm_size','label'=>'FARM SIZE (HECTARES)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                @include('partials.nia-form-select', ['name'=>'crop_type','label'=>'CROP TYPE','options'=>['Rice','Corn','Vegetables','Mixed']])
            </div>

            {{-- Section III --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:8px 0 6px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:12px;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-file-signature"></i> III. TENURIAL STATUS & MEMBERSHIP FEE
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                @include('partials.nia-form-select', ['name'=>'tenurial_status','label'=>'TENURIAL STATUS','options'=>['Owner','Tenant','Lessee','Other']])
                @include('partials.nia-form-field', ['name'=>'owner_name','label'=>'NGALAN SANG TAG-IYA (OWNER NAME)','placeholder'=>'Name of landowner'])
                <div style="grid-column:span 2;">@include('partials.nia-form-field', ['name'=>'owner_address','label'=>'ADDRESS SANG TAG-IYA (OWNER ADDRESS)','placeholder'=>"Landowner's address"])</div>
                @include('partials.nia-form-field', ['name'=>'membership_fee_paid','label'=>'MEMBERSHIP FEE PAID (₱)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                @include('partials.nia-form-field', ['name'=>'receipt_no','label'=>'OFFICIAL RECEIPT NO.','placeholder'=>'Receipt number'])
                @include('partials.nia-form-field', ['name'=>'date_of_payment','label'=>'DATE OF PAYMENT','type'=>'date'])
                @include('partials.nia-form-select', ['name'=>'status','label'=>'STATUS','options'=>['Active','Inactive'],'default'=>'Active'])
            </div>
        </div>{{-- /step1 --}}

        {{-- STEP 2: Agreement --}}
        <div id="niaAdminStep2" style="display:none;flex:1;overflow-y:auto;padding:0 24px 16px;">
            <div style="background:#fff;border:1px solid #e2f0e8;border-radius:10px;padding:28px 32px;font-size:13px;line-height:1.8;color:#1e293b;">
                <h2 style="text-align:center;font-size:15px;font-weight:900;letter-spacing:1px;margin-bottom:4px;">KASUGTANAN SA PAGPAMIEMBRO</h2>
                <p style="text-align:center;font-size:12px;color:#64748b;margin-bottom:14px;">Irrigators' Association, Inc.</p>
                <p style="text-align:right;font-size:12px;color:#64748b;margin-bottom:10px;">___________ (PETSA)</p>
                <p><strong>SA MGA HUNTA DIREKTIBA</strong><br>
                <strong id="ag2_area">IA-001 Irrigators' Association, Inc.</strong><br>___________________, Antique</p>
                <p><strong>MGA GINOO:</strong></p>
                <p>Ako si <strong id="ag2_name">_______________</strong> sa husto nga edad, may asawa o bana/soltero o dalaga, naga-uli sa <strong id="ag2_name2">_______________</strong> nagapasugot nga mangin miembro sang <strong id="ag2_area2">_______________</strong> Irrigators Association, Inc. nga nasakupan sang ___________________ Irrigation System. Ako nakapamati sa sang mga paathag nga ginhatag sang mga opisyales sang Irrigators' Association kag nahangpan ko ang katuyuan kag mga pagsulundan sang Asosasyon.</p>
                <p>Bilang matuod nga miembro, ako nagapasugot sa mga masunod nga kondisyones:</p>
                <ol>
                    <li>Sa pagtuman sang mga probisyon, sang Artikulo sang Pag-ulolupod, Pangkasuguan (By laws) kag iban pa nga mga polisa nga gin-aprobahan sang General Assembly kag pagkasugot sang penalidad nga igahatag sa akon suno sa laye sang Asosasyon.</li>
                    <li>Sa pagtambong sang tanan nga meeting, konperensya kag mga seminar nga ginapatigayon sang Hunta Direktiba kag iban pa nga ahensya sang Gobyerno sa pagpauswag sang produksyon.</li>
                    <li>Sa pagbayad sang nakaigo nga Irrigation Service Fee (ISF) Irrigation Fee (IF), Membership Fee, Annual Dues kag iban pa nga balayran sa hunto nga tion.</li>
                    <li>Sa paghatag sang boluntaryo nga serbisyo sa pagmentinar sang mga pasilidad kag estraktura nga sakup sang asosasyon para madevelop ang "Sense of Ownership and Belongingness" sa Irrigation System.</li>
                    <li>Sa pagtuman sang mga plano sang IA nahanungod sap ag-implementar sang Cropping Calendar and Pattern of Planting (CCPP) kag Water Delivery and Distribution (WDD).</li>
                    <li>Sa pagpartisipar sa tanan nga aktibidades sang IA para sa tayuyon kag mayo nga pagdumalahan.</li>
                    <li>Sa pag-asumer sa mga responsibilidad, pagsunod kag pagsakdag sang mga kondisyones kag kasugtanan nga ginpasar sang NIA kag IA sa pagdumala kag pagmentinar sang Irrigation system.</li>
                </ol>
                <p>Sa pagmatuod, ako nagapirma sang akon ngalan sa sin inga adlaw, petsa ___ sang ___________, ____.</p>
                <div style="display:flex;justify-content:flex-end;margin-top:28px;padding-top:16px;border-top:1px dashed #d1e8d9;">
                    <div style="text-align:center;">
                        <div style="width:200px;border-bottom:1.5px solid #334155;margin:0 auto 4px;"></div>
                        <div style="font-size:11px;color:#64748b;">Aplikante/Mangunguma</div>
                        <div style="font-size:13px;font-weight:700;color:#1e293b;" id="ag2_sig">_______________</div>
                    </div>
                </div>
            </div>
        </div>{{-- /step2 --}}

        {{-- Footer buttons --}}
        <div style="flex-shrink:0;display:flex;justify-content:flex-end;gap:10px;padding:12px 24px;border-top:1px solid #e2f0e8;background:#f8fffe;">
            <div id="niaAdminStep1Btns">
                <button type="button" onclick="closeModal('addFarmerModal')" style="padding:9px 18px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" onclick="niaAdminGoStep2()" style="margin-left:8px;padding:9px 20px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
            </div>
            <div id="niaAdminStep2Btns" style="display:none;gap:8px;">
                <button type="button" onclick="niaAdminGoStep1()" style="padding:9px 18px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
                <button type="button" onclick="closeModal('addFarmerModal')" style="padding:9px 18px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="submit" style="padding:9px 20px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                    <i class="fas fa-save"></i> Save & Register
                </button>
            </div>
        </div>
    </form>
</div>
</div>

{{-- VIEW MODAL --}}
<div class="modal-overlay" id="viewFarmerModal" onclick="if(event.target===this)closeModal('viewFarmerModal')">
<div class="modal-content modal-sm">
    <div class="modal-header"><h3><i class="fas fa-eye"></i> Farmer Details</h3><button class="btn-close" onclick="closeModal('viewFarmerModal')"><i class="fas fa-times"></i></button></div>
    <div class="modal-body" id="viewFarmerBody"></div>
    <div class="modal-footer"><button class="btn-cancel" onclick="closeModal('viewFarmerModal')"><i class="fas fa-times"></i> Close</button></div>
</div>
</div>

{{-- EDIT MODAL --}}
<div class="modal-overlay" id="editFarmerModal" onclick="if(event.target===this)closeModal('editFarmerModal')">
<div class="modal-content" style="max-width:780px;">
    <div class="modal-header"><h3><i class="fas fa-edit"></i> Edit Farmer</h3><button class="btn-close" onclick="closeModal('editFarmerModal')"><i class="fas fa-times"></i></button></div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.farmers.update') }}">
            @csrf
            <div class="form-section-title">Basic Information</div>
            <div class="form-row">
                <div class="form-group"><label>Farmer ID</label><input type="text" name="farmer_id" id="ef_farmer_id" readonly class="input-readonly"></div>
                <div class="form-group"><label>Full Name *</label><input type="text" name="name" id="ef_name" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Irrigation Area *</label><select name="irrigation_area" id="ef_area" required>@foreach($areas as $a)<option value="{{ $a }}">{{ $a }}</option>@endforeach</select></div>
                <div class="form-group"><label>Contact *</label><input type="text" name="contact" id="ef_contact" required></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Email</label><input type="email" name="email" id="ef_email"></div>
                <div class="form-group"><label>Date of Birth</label><input type="date" name="date_of_birth" id="ef_dob"></div>
            </div>
            <div class="form-row"><div class="form-group full-width"><label>Address</label><input type="text" name="address" id="ef_address"></div></div>
            <div class="form-section-title">Farm Details</div>
            <div class="form-row">
                <div class="form-group"><label>Farm Size (ha)</label><input type="number" name="farm_size" id="ef_farm_size" step="0.01" min="0"></div>
                <div class="form-group"><label>Crop Type</label><select name="crop_type" id="ef_crop_type"><option value="">Select</option><option>Rice</option><option>Corn</option><option>Vegetables</option><option>Mixed</option></select></div>
                <div class="form-group"><label>Status</label><select name="status" id="ef_status"><option value="Active">Active</option><option value="Inactive">Inactive</option></select></div>
                <div class="form-group"><label>Tenurial Status</label><select name="tenurial_status" id="ef_tenurial"><option value="">Select</option><option>Owner</option><option>Tenant</option><option>Lessee</option></select></div>
            </div>
            <div class="form-section-title">Personal Details</div>
            <div class="form-row">
                <div class="form-group"><label>Civil Status</label><select name="civil_status" id="ef_civil_status"><option value="">Select</option><option>Single</option><option>Married</option><option>Widowed</option><option>Separated</option></select></div>
                <div class="form-group"><label>Occupation</label><input type="text" name="occupation" id="ef_occupation"></div>
                <div class="form-group"><label>Spouse Name</label><input type="text" name="spouse_name" id="ef_spouse"></div>
                <div class="form-group"><label>No. of Children</label><input type="number" name="num_children" id="ef_children" min="0"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Total Paid (₱)</label><input type="number" name="total_paid" id="ef_total_paid" step="0.01" min="0"></div>
                <div class="form-group"><label>Membership Fee (₱)</label><input type="number" name="membership_fee_paid" id="ef_mem_fee" step="0.01" min="0"></div>
                <div class="form-group"><label>Membership Receipt #</label><input type="text" name="receipt_no" id="ef_receipt_no"></div>
                <div class="form-group"><label>Date of Payment</label><input type="date" name="date_of_payment" id="ef_date_pay"></div>
            </div>
            <div class="form-row"><div class="form-group full-width"><label>Notes</label><textarea name="notes" id="ef_notes" rows="2"></textarea></div></div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editFarmerModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Farmer</button>
            </div>
        </form>
    </div>
</div>
</div>

{{-- EDIT HISTORY MODAL --}}
<div class="modal-overlay" id="editHistoryModal" onclick="if(event.target===this)closeModal('editHistoryModal')">
<div class="modal-content modal-sm">
    <div class="modal-header"><h3><i class="fas fa-edit"></i> Edit Registration Status</h3><button class="btn-close" onclick="closeModal('editHistoryModal')"><i class="fas fa-times"></i></button></div>
    <div class="modal-form">
        <form method="POST" action="{{ route('admin.farmers.editHistory') }}">
            @csrf
            <input type="hidden" name="reg_id" id="eh_reg_id">
            <div class="form-row">
                <div class="form-group full-width"><label>Farmer</label><input type="text" id="eh_farmer_name" readonly class="input-readonly"></div>
                <div class="form-group full-width"><label>Review Status</label><select name="review_status" id="eh_status"><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option></select></div>
                <div class="form-group full-width"><label>Review Note</label><textarea name="review_note" id="eh_note" rows="2" placeholder="Reason or notes..."></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-cancel" onclick="closeModal('editHistoryModal')"><i class="fas fa-times"></i> Cancel</button>
                <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update</button>
            </div>
        </form>
    </div>
</div>
</div>

{{-- VIEW SUBMITTED FORM MODAL --}}
<div class="modal-overlay" id="viewRegFormModal" onclick="if(event.target===this)document.getElementById('viewRegFormModal').classList.remove('active')">
<div class="modal-content" style="max-width:700px;">
    <div class="modal-header">
        <h3><i class="fas fa-file-alt"></i> Submitted Registration Form</h3>
        <button class="btn-close" onclick="document.getElementById('viewRegFormModal').classList.remove('active')"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body" id="viewRegFormBody"></div>
    <div class="modal-footer">
        <button class="btn-cancel" onclick="document.getElementById('viewRegFormModal').classList.remove('active')"><i class="fas fa-times"></i> Close</button>
    </div>
</div>
</div>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[id^="approveForm"]').forEach(function (form) {
        form.dataset.rejectUrl = '{{ route('admin.farmers.reject') }}';
    });
});
</script>
@endsection