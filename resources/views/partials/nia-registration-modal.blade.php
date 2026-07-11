{{--
    BFIA 2-Step Farmer Registration Modal (shared partial)
    Include with:
      @include('partials.nia-registration-modal', [
        'submit_route'   => route('admin.farmers.store'),
        'next_farmer_id' => $next_farmer_id,
        'areas'          => $areas,
        'modal_id'       => 'niaRegModal',
        'show_status'    => true,
      ])
--}}
@php
    $modal_id    = $modal_id    ?? 'niaRegModal';
    $show_status = $show_status ?? false;
    $form_action = $submit_route ?? '#';
@endphp

<div class="modal-overlay" id="{{ $modal_id }}"
     onclick="if(event.target===this) document.getElementById('{{ $modal_id }}').classList.remove('active')">
<div class="modal-content" style="max-width:880px;width:96%;max-height:92vh;display:flex;flex-direction:column;border-radius:16px;overflow:hidden;">

    {{-- ── HEADER ── --}}
    <div class="modal-header" style="flex-shrink:0;padding:16px 24px;border-bottom:1.5px solid rgba(22,163,74,.15);display:flex;align-items:center;justify-content:space-between;">
        <h3 style="margin:0;font-size:15px;font-weight:800;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-user-plus" style="color:#16a34a;"></i> Farmer Registration
        </h3>
        <button onclick="document.getElementById('{{ $modal_id }}').classList.remove('active')"
            style="background:rgba(0,0,0,.06);border:none;width:32px;height:32px;border-radius:50%;cursor:pointer;font-size:14px;color:#64748b;display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-times"></i>
        </button>
    </div>

    {{-- ── STEPPER ── --}}
    <div style="flex-shrink:0;padding:14px 32px 10px;border-bottom:1px solid rgba(22,163,74,.08);display:flex;align-items:center;gap:0;">
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;">
            <div id="{{ $modal_id }}_s1num" style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#2ecc71,#16a34a);color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 8px rgba(46,204,113,.35);">1</div>
            <div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#16a34a;text-align:center;line-height:1.4;">Aplikasyon sa<br>Pagpamiembro</div>
        </div>
        <div id="{{ $modal_id }}_sline" style="flex:1;height:2px;background:#e2e8f0;margin-bottom:18px;"></div>
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;">
            <div id="{{ $modal_id }}_s2num" style="width:34px;height:34px;border-radius:50%;background:#e2e8f0;color:#94a3b8;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;">2</div>
            <div id="{{ $modal_id }}_s2lbl" style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#94a3b8;text-align:center;line-height:1.4;">Kasugtanan sa<br>Pagpamiembro</div>
        </div>
    </div>

    <form method="POST" action="{{ $form_action }}" id="{{ $modal_id }}_form"
          style="flex:1;overflow:hidden;display:flex;flex-direction:column;">
        @csrf

        {{-- ══════════════════════════════════════════════════════
             STEP 1 — APLIKASYON SA PAGPAMIEMBRO
        ══════════════════════════════════════════════════════ --}}
        <div id="{{ $modal_id }}_step1" style="flex:1;overflow-y:auto;padding:18px 24px 14px;">

            {{-- Page title --}}
            <div style="text-align:center;margin-bottom:10px;">
                <div style="font-size:14px;font-weight:900;letter-spacing:1px;color:#1e293b;text-transform:uppercase;">APLIKASYON SA PAGPAMIEMBRO</div>
                <div style="font-size:11px;color:#64748b;margin-top:2px;">Irrigators' Association, Inc.</div>
            </div>

            {{-- ── INTRO PLEDGE (matches physical form) ── --}}
            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:11.5px;line-height:1.7;color:#1e293b;">
                Ako buot magpasakop bilang katapo sang
                <strong id="{{ $modal_id }}_pledge_area">_______________</strong>
                Irrigators' Association, Inc. nagapasugot nga magtuman sing hugot sa mga regulasyon/polisa,
                Kasugtanan sa Pagpamiembro, Artikulo sang Pag-ulolupod, Kasuguan (By laws) kag mga pamat-od
                nga ginkasugtan sang bug-os nga katapo sang asosasyon.
            </div>

            {{-- ── SECTION I: Personal Information ── --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-user"></i> I. Personal Information
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">

                {{-- Farmer ID --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-id-badge"></i> FARMER ID <span class="nia-req">*</span></label>
                    <input type="text" name="farmer_id" value="{{ $next_farmer_id ?? '' }}" required readonly
                        class="nia-input" style="background:#f1fdf4;color:#16a34a;font-weight:800;">
                </div>

                {{-- Full Name --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-user"></i> NGALAN SANG MANGUNGUMA (FULL NAME) <span class="nia-req">*</span></label>
                    <input type="text" name="name" required class="nia-input" placeholder="Juan Dela Cruz"
                        id="{{ $modal_id }}_name">
                </div>

                {{-- Position in IA --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-sitemap"></i> POSISYON SA IA</label>
                    <input type="text" name="position_in_ia" class="nia-input" placeholder="Member / Officer"
                        id="{{ $modal_id }}_position">
                </div>

                {{-- Address --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-map-marker-alt"></i> PULOY-AN / ADDRESS <span class="nia-req">*</span></label>
                    <input type="text" name="address" required class="nia-input"
                        placeholder="Barangay, Municipality, Province" id="{{ $modal_id }}_address">
                </div>

                {{-- Birthplace --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-map-pin"></i> DUOG NGA NATAWHAN (BIRTHPLACE)</label>
                    <input type="text" name="birthplace" class="nia-input" placeholder="Municipality, Province"
                        id="{{ $modal_id }}_birthplace">
                </div>

                {{-- Date of Birth --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-calendar"></i> PETSA (DATE OF BIRTH) <span class="nia-req">*</span></label>
                    <input type="date" name="date_of_birth" required class="nia-input"
                        id="{{ $modal_id }}_dob" onchange="niaCalcAge('{{ $modal_id }}')">
                </div>

                {{-- Civil Status --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-ring"></i> ESTADO (CIVIL STATUS)</label>
                    <select name="civil_status" class="nia-input">
                        <option value="">Select</option>
                        @foreach(['Single','Married','Widowed','Separated'] as $cs)
                            <option value="{{ $cs }}">{{ $cs }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Occupation --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-briefcase"></i> TRABAHO (OCCUPATION)</label>
                    <input type="text" name="occupation" class="nia-input" placeholder="Farmer">
                </div>

                {{-- Age (auto-calculated) --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-hashtag"></i> EDAD (AGE)</label>
                    <input type="number" name="age" class="nia-input" placeholder="0" min="0"
                        id="{{ $modal_id }}_age">
                </div>

                {{-- Education --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-graduation-cap"></i> EDUKASYON (EDUCATION)</label>
                    <input type="text" name="education" class="nia-input"
                        placeholder="Elementary / High School / College">
                </div>

                {{-- Spouse Name --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-heart"></i> NGALAN SANG ASAWA (SPOUSE NAME)</label>
                    <input type="text" name="spouse_name" class="nia-input" placeholder="Spouse full name">
                </div>

                {{-- No. of Children --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-child"></i> PILA ANG KABATAAN (NO. OF CHILDREN)</label>
                    <input type="number" name="num_children" class="nia-input" placeholder="0" min="0">
                </div>

                {{-- Contact --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-phone"></i> CONTACT NUMBER <span class="nia-req">*</span></label>
                    <input type="text" name="contact" required class="nia-input" placeholder="09XXXXXXXXX"
                        id="{{ $modal_id }}_contact">
                </div>

                {{-- Email --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-envelope"></i> EMAIL ADDRESS <span class="nia-req">*</span></label>
                    <input type="email" name="email" required class="nia-input" placeholder="yourname@gmail.com"
                        id="{{ $modal_id }}_email">
                    <div style="font-size:10px;color:#64748b;margin-top:2px;display:flex;align-items:center;gap:4px;">
                        <i class="fas fa-info-circle" style="color:#16a34a;font-size:9px;"></i>
                        Gamiton para sa portal login kag mga notipikasyon
                    </div>
                </div>

                {{-- Palangitan-an (from physical form) --}}
                <div style="grid-column:span 2;display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-sticky-note"></i> PALANGITAN-AN MAGLUWAS SA PAGPANGUMA</label>
                    <input type="text" name="remarks_outside_farming" class="nia-input"
                        placeholder="Remarks outside farming...">
                </div>

            </div>

            {{-- ── SECTION II: Farm & Land ── --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-seedling"></i> II. Farm Information
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:12px;">
                {{-- Irrigation Area --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-water"></i> IRRIGATION AREA <span class="nia-req">*</span></label>
                    <select name="irrigation_area" required class="nia-input" id="{{ $modal_id }}_area"
                        onchange="niaUpdatePledgeArea('{{ $modal_id }}')">
                        <option value="">Select</option>
                        @foreach($areas as $a)
                            <option value="{{ $a }}">{{ $a }}</option>
                        @endforeach
                    </select>
                </div>
                {{-- Farm Size --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-ruler-combined"></i> FARM SIZE (HECTARES)</label>
                    <input type="number" name="farm_size" step="0.01" min="0" class="nia-input" placeholder="0.00">
                </div>
                {{-- Crop Type --}}
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-leaf"></i> CROP TYPE</label>
                    <select name="crop_type" class="nia-input">
                        <option value="">Select</option>
                        @foreach(['Rice','Corn','Vegetables','Mixed'] as $ct)
                            <option value="{{ $ct }}">{{ $ct }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            {{-- Land List Table --}}
            <div style="margin-bottom:14px;">
                <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:6px;display:flex;align-items:center;gap:6px;">
                    <i class="fas fa-table" style="color:#16a34a;"></i> LISTAHAN SANG DUTA NGA GINA-UMA (LAND LIST)
                </div>
                <div style="overflow-x:auto;">
                    <table style="width:100%;border-collapse:collapse;font-size:11px;min-width:700px;">
                        <thead>
                            <tr style="background:rgba(22,163,74,.08);">
                                @foreach([
                                    'NGALAN SANG IA',
                                    'TSAG/SECTOR NO.',
                                    'TURN-OUT NO. NGA GINAKUHAAN SANG TUBIG',
                                    'LOT NO.',
                                    'KALAPARON SANG LOTE',
                                    'KALAPARON SANG LOTE NGA MAIRIGAHAN',
                                    'KALAPARON SANG LOTE NGA INDI MAIRIGAHAN',
                                    'RASON NGAA INDI MAIRIGAHAN',
                                ] as $th)
                                    <th style="padding:6px 7px;text-align:center;border:1px solid #d1e8d9;color:#16a34a;font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.3px;line-height:1.3;">{{ $th }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @for($r = 0; $r < 3; $r++)
                            <tr>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="text"   name="land_ia_name[]"    class="nia-input" style="min-width:76px;"  placeholder="IA Name"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="text"   name="land_sector[]"     class="nia-input" style="min-width:56px;"  placeholder="Sector"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="text"   name="land_turnout[]"    class="nia-input" style="min-width:68px;"  placeholder="Turn-out"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="text"   name="land_lot_no[]"     class="nia-input" style="min-width:50px;"  placeholder="Lot No."></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="number" name="land_area_total[]" class="nia-input" style="min-width:56px;"  placeholder="0.00" step="0.01"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="number" name="land_area_irr[]"   class="nia-input" style="min-width:56px;"  placeholder="0.00" step="0.01"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="number" name="land_area_non_irr[]" class="nia-input" style="min-width:56px;" placeholder="0.00" step="0.01"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="text"   name="land_reason[]"    class="nia-input" style="min-width:76px;"  placeholder="Reason"></td>
                            </tr>
                            @endfor
                            {{-- Total row --}}
                            <tr style="background:rgba(22,163,74,.04);">
                                <td colspan="4" style="border:1px solid #e2f0e8;padding:4px 8px;font-size:11px;font-weight:700;color:#16a34a;">Total</td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="number" name="land_total_area"     class="nia-input" style="min-width:56px;" placeholder="0.00" step="0.01"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="number" name="land_total_irr"      class="nia-input" style="min-width:56px;" placeholder="0.00" step="0.01"></td>
                                <td style="border:1px solid #e2f0e8;padding:3px 4px;"><input type="number" name="land_total_non_irr" class="nia-input" style="min-width:56px;" placeholder="0.00" step="0.01"></td>
                                <td style="border:1px solid #e2f0e8;"></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- ── Sahi sang Pagpanguma (from physical form) ── --}}
            <div style="margin-bottom:12px;">
                <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">
                    SAHI SANG PAGPANGUMA:
                </div>
                <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="sahi_aktwal" value="1"
                            style="width:16px;height:16px;accent-color:#16a34a;">
                        Aktwal nga nagapanguma
                    </label>
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="sahi_ginasuhulan" value="1"
                            style="width:16px;height:16px;accent-color:#16a34a;">
                        May ginasuhulan
                    </label>
                </div>
            </div>

            {{-- ── SECTION III: Tenurial Status & Membership Fee ── --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:6px;">
                <i class="fas fa-file-signature"></i> III. Tenurial Status &amp; Membership Fee
            </div>

            {{-- Tenurial checkboxes (matches physical form exactly) --}}
            <div style="margin-bottom:10px;">
                <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">
                    TENURIAL STATUS:
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:12px 24px;margin-bottom:6px;">
                    @foreach(['Tag-iya'=>'Tag-iya','Agsador'=>'Agsador','Ariendador'=>'Ariendador','Porsientador'=>'Porsientador','Amortizing Owner'=>'Amortizing Owner'] as $val => $lbl)
                    <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                        <input type="checkbox" name="tenurial_status[]" value="{{ $val }}"
                            style="width:16px;height:16px;accent-color:#16a34a;">
                        {{ $lbl }}
                    </label>
                    @endforeach
                </div>
                {{-- Others (specify) --}}
                <div style="display:flex;align-items:center;gap:8px;margin-top:6px;">
                    <span style="font-size:12px;white-space:nowrap;">Others (specify):</span>
                    <input type="text" name="tenurial_others" class="nia-input" placeholder="Specify other tenurial status">
                </div>
            </div>

            {{-- Owner Name & Address --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-user-tie"></i> NGALAN SANG TAG-IYA (OWNER NAME)</label>
                    <input type="text" name="owner_name" class="nia-input" placeholder="Name of landowner">
                </div>
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-map-marker-alt"></i> ADDRESS SANG TAG-IYA (OWNER ADDRESS)</label>
                    <input type="text" name="owner_address" class="nia-input" placeholder="Landowner's address">
                </div>
            </div>

            {{-- Membership Fee Payment (matches physical form label) --}}
            <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">
                MEMBERSHIP FEE PAYMENT:
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-bottom:12px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-peso-sign"></i> MEMBERSHIP FEE PAID (₱)</label>
                    <input type="number" name="membership_fee_paid" step="0.01" min="0" class="nia-input" placeholder="0.00">
                </div>
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-receipt"></i> OFFICIAL RECEIPT NO.</label>
                    <input type="text" name="receipt_no" class="nia-input" value="{{ $next_receipt ?? 'C001' }}" readonly>
                </div>
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-calendar-check"></i> DATE OF PAYMENT</label>
                    <input type="date" name="date_of_payment" class="nia-input">
                </div>
            </div>

            {{-- Notes / Ginrekomenda ni --}}
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-sticky-note"></i> NOTES / PALANGITAN-AN</label>
                    <textarea name="notes" class="nia-input" rows="2" placeholder="Additional notes..."></textarea>
                </div>
                {{-- Status (admin/collector only) --}}
                @if($show_status)
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label class="nia-lbl"><i class="fas fa-toggle-on"></i> STATUS</label>
                    <select name="status" class="nia-input">
                        <option value="Active">Active</option>
                        <option value="Inactive">Inactive</option>
                    </select>
                </div>
                @else
                    <input type="hidden" name="status" value="Active">
                @endif
            </div>

            {{-- ── Ginrekomenda ni (from physical form) ── --}}
            <div style="border-top:1px dashed #d1e8d9;padding-top:10px;margin-bottom:6px;font-size:11px;color:#64748b;">
                <strong style="color:#1e293b;">Ginrekomenda ni:</strong>
                <div style="border-bottom:1.5px solid #334155;width:280px;margin:14px 0 4px;"></div>
                <div style="text-align:center;width:280px;font-size:11px;font-weight:700;color:#334155;">
                    Chairman, Membership, Education and Training Committee
                </div>
            </div>

            {{-- ── Board Approval note (from physical form) ── --}}
            <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 14px;font-size:11px;color:#92400e;line-height:1.7;margin-top:8px;">
                <i class="fas fa-info-circle" style="color:#d97706;margin-right:4px;"></i>
                Ini nga aplikasyon gina-aprobahan sang Hunta Direkta sang
                <strong id="{{ $modal_id }}_approval_area">_______________</strong>
                Irrigators' Association, Inc. sa ila miting nga ginhiwat sang
                <strong>{{ now()->format('F d, Y') }}</strong>.
            </div>

            {{-- Step 1 footer --}}
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;padding-top:12px;border-top:1px solid rgba(22,163,74,.1);">
                <button type="button" onclick="document.getElementById('{{ $modal_id }}').classList.remove('active')"
                    style="padding:9px 18px;background:rgba(0,0,0,.06);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-times"></i> Cancel
                </button>
                <button type="button" onclick="niaGoStep2('{{ $modal_id }}')"
                    style="padding:9px 22px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
            </div>

        </div>{{-- /step1 --}}

        {{-- ══════════════════════════════════════════════════════
             STEP 2 — KASUGTANAN SA PAGPAMIEMBRO
        ══════════════════════════════════════════════════════ --}}
        <div id="{{ $modal_id }}_step2" style="display:none;flex:1;overflow-y:auto;padding:20px 24px;">

            <div style="background:#fff;border:1px solid #e2f0e8;border-radius:10px;padding:28px 32px;font-size:13px;line-height:1.9;color:#1e293b;">

                <h2 style="text-align:center;font-size:15px;font-weight:900;letter-spacing:1px;margin-bottom:4px;">KASUGTANAN SA PAGPAMIEMBRO</h2>

                <p style="text-align:right;font-size:12px;color:#64748b;margin-bottom:14px;">
                    ___________________ (PETSA)
                </p>

                <p>
                    <strong>SA MGA HUNTA DIREKTIBA</strong><br>
                    <strong id="{{ $modal_id }}_kp_area">_______________</strong> Irrigators' Association, Inc.<br>
                    ___________________, Antique
                </p>

                <p><strong>MGA GINOO:</strong></p>

                <p>
                    Ako si <strong id="{{ $modal_id }}_kp_name">_______________</strong>
                    sa husto nga edad, may asawa o bana/soltero o dalaga, naga-uli sa
                    <strong id="{{ $modal_id }}_kp_addr">_______________</strong>
                    nagapasugot nga mangin miembro sang
                    <strong id="{{ $modal_id }}_kp_area2">_______________</strong>
                    Irrigators Association, Inc. nga nasakupan sang ___________________
                    Irrigation System. Ako nakapamati na sang mga paathag nga ginhatag
                    sang mga opisyales sang Irrigators' Association kag nahangpan ko ang
                    katuyuan kag mga pagsulundan sang Asosasyon.
                </p>

                <p>Bilang matuod nga miembro, ako nagapasugot sa mga masunod nga kondisyones:</p>

                <ol style="padding-left:20px;margin:10px 0;">
                    <li>Sa pagtuman sang mga probisyon, sang Artikulo sang Pag-ulolupod, Pangkasuguan (By laws) kag iban pa nga mga polisa nga gin-aprobahan sang General Assembly kag pagkasugot sang penalidad nga igahatag sa akon suno sa laye sang Asosasyon.</li>
                    <li>Sa pagtambong sang tanan nga meeting, konperensya kag mga seminar nga ginapatigayon sang Hunta Direktiba kag iban pa nga ahensya sang Gobyerno sa pagpauswag sang produksyon.</li>
                    <li>Sa pagbayad sang nakaigo nga Irrigation Service Fee (ISF) Irrigation Fee (IF), Membership Fee, Annual Dues kag iban pa nga balayran sa hunto nga tion.</li>
                    <li>Sa paghatag sang boluntaryo nga serbisyo sa pagmentinar sang mga pasilidad kag estraktura nga sakup sang asosasyon para madevelop ang "Sense of Ownership and Belongingness" sa Irrigation System.</li>
                    <li>Sa pagtuman sang mga plano sang IA nahanungod sap ag-implementar sang Cropping Calendar and Pattern of Planting (CCPP) kag Water Delivery and Distribution (WDD).</li>
                    <li>Sa pagpartisipar sa tanan nga aktibidades sang IA para sa tayuyon kag mayo nga pagdumalahan.</li>
                    <li>Sa pag-asumer sa mga responsibilidad, pagsunod kag pagsakdag sang mga kondisyones kag kasugtanan nga ginpasar sang BFIA kag IA sa pagdumala kag pagmentinar sang Irrigation system.</li>
                </ol>

                <p>Sa pagmatuod, ako nagapirma sang akon ngalan sa sin inga adlaw, petsa ___ sang ___________, ____.</p>

                {{-- Applicant signature --}}
                <div style="display:flex;justify-content:flex-end;margin-top:28px;">
                    <div style="text-align:center;min-width:220px;">
                        <div style="border-top:1.5px solid #334155;padding-top:6px;font-size:11px;color:#64748b;">Aplikante/Mangunguma</div>
                        <div style="font-weight:800;font-size:13px;margin-top:2px;" id="{{ $modal_id }}_kp_sig">_______________</div>
                    </div>
                </div>

                {{-- Witnesses --}}
                <div style="margin-top:22px;">
                    <div style="font-size:12px;font-style:italic;color:#64748b;margin-bottom:16px;">Upod ang akon pahanugot:</div>
                    <div style="display:flex;justify-content:space-between;gap:20px;">
                        <div style="text-align:center;">
                            <div style="width:200px;border-bottom:1.5px solid #334155;margin:0 0 6px;"></div>
                            <div style="font-size:11px;color:#64748b;">Bana/Asawa</div>
                        </div>
                        <div style="text-align:center;">
                            <div style="width:200px;border-bottom:1.5px solid #334155;margin:0 0 6px;"></div>
                            <div style="font-size:11px;color:#64748b;">Saksi/Tag-iya</div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Step 2 footer --}}
            <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px solid rgba(22,163,74,.1);">
                <button type="button" onclick="niaGoStep1('{{ $modal_id }}')"
                    style="padding:9px 18px;background:rgba(0,0,0,.06);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <button type="button" onclick="document.getElementById('{{ $modal_id }}').classList.remove('active')"
                        style="padding:9px 18px;background:rgba(0,0,0,.06);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                    <button type="button" onclick="niaPrintAgreement('{{ $modal_id }}')"
                        style="padding:9px 18px;background:linear-gradient(135deg,#8b5cf6,#7c3aed);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                        <i class="fas fa-print"></i> Print Agreement
                    </button>
                    <button type="submit"
                        style="padding:9px 22px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                        <i class="fas fa-save"></i> Save &amp; Register
                    </button>
                </div>
            </div>

        </div>{{-- /step2 --}}

    </form>
</div>
</div>