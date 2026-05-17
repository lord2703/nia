<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#16a34a">
    <title>Farmer Login | NIA Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/farmer/farmer.css') }}">
</head>

<body class="auth-page">
<div class="auth-bg">
    <div class="auth-bg-circle c1"></div>
    <div class="auth-bg-circle c2"></div>
    <div class="auth-bg-circle c3"></div>
</div>

<a href="{{ route('home') }}" class="auth-back-link">
    <i class="fas fa-arrow-left"></i> Back to Website
</a>

<div class="auth-container {{ session('tab','') === 'register' ? 'wide' : '' }}" id="authContainer">

    {{-- Logo --}}
    <div class="auth-logo-wrap">
        <img src="{{ asset('images/nia-logo.png') }}" alt="NIA" class="auth-logo">
        <div class="auth-brand">
            <h1>NIA Farmer Portal</h1>
            <p>Irrigation Contribution System</p>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="auth-tabs">
        <button class="auth-tab {{ session('tab','login') !== 'register' ? 'active' : '' }}" onclick="switchTab('login')">
            <i class="fas fa-sign-in-alt"></i> Log In
        </button>
        <button class="auth-tab {{ session('tab','') === 'register' ? 'active' : '' }}" onclick="switchTab('register')">
            <i class="fas fa-user-plus"></i> Register
        </button>
    </div>

    {{-- Alerts --}}
    @if($errors->has('login'))
        <div class="auth-alert error"><i class="fas fa-exclamation-circle"></i> {{ $errors->first('login') }}</div>
    @endif
    @if($errors->has('portal_username'))
        <div class="auth-alert error"><i class="fas fa-exclamation-circle"></i> {{ $errors->first('portal_username') }}</div>
    @endif
    @if($errors->has('portal_password'))
        <div class="auth-alert error"><i class="fas fa-exclamation-circle"></i> {{ $errors->first('portal_password') }}</div>
    @endif
    @if(session('success'))
        <div class="auth-alert success"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>
    @endif

    {{-- ══════════════════════════════════════════
         LOGIN PANEL
    ══════════════════════════════════════════ --}}
    <div class="auth-panel {{ session('tab','login') !== 'register' ? 'active' : '' }}" id="panel-login">
        <form method="POST" action="{{ route('farmer.login.post') }}">
            @csrf
            <div class="form-group">
                <label><i class="fas fa-user"></i> Username</label>
                <input type="text" name="username" required autocomplete="username"
                    placeholder="Your username" class="form-input">
            </div>
            <div class="form-group">
                <label><i class="fas fa-lock"></i> Password</label>
                <div class="pw-wrap">
                    <input type="password" name="password" id="loginPw" required
                        autocomplete="current-password" placeholder="Your password" class="form-input">
                    <button type="button" class="pw-toggle" onclick="togglePw('loginPw',this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-auth">
                <i class="fas fa-sign-in-alt"></i> Log In
            </button>
        </form>
        <div class="auth-divider"><span>or</span></div>
        <div class="auth-public-hint">
            <i class="fas fa-search"></i>
            <div>
                <strong>No login needed to check your status.</strong><br>
                <a href="{{ route('home') }}#search-section">Search your Farmer ID or name</a> on our public website.
            </div>
        </div>
        <p class="auth-hint">Don't have an account? <a href="#" onclick="switchTab('register')">Register here</a></p>
    </div>

    {{-- ══════════════════════════════════════════
         REGISTER PANEL — NIA 2-Step Form
    ══════════════════════════════════════════ --}}
    <div class="auth-panel {{ session('tab','') === 'register' ? 'active' : '' }}" id="panel-register">

        {{-- Stepper --}}
        <div style="display:flex;align-items:center;justify-content:center;gap:0;margin-bottom:18px;padding:0 10px;">
            <div style="display:flex;flex-direction:column;align-items:center;gap:5px;flex:1;">
                <div id="farmerStep1Num" style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,#2ecc71,#16a34a);color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 8px rgba(46,204,113,.35);">1</div>
                <div style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#16a34a;text-align:center;">Aplikasyon sa<br>Pagpamiembro</div>
            </div>
            <div style="flex:1;height:2px;background:#e2e8f0;margin-top:-14px;" id="farmerStepLine"></div>
            <div style="display:flex;flex-direction:column;align-items:center;gap:5px;flex:1;">
                <div id="farmerStep2Num" style="width:32px;height:32px;border-radius:50%;background:#e2e8f0;color:#94a3b8;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;">2</div>
                <div id="farmerStep2Lbl" style="font-size:9px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#94a3b8;text-align:center;">Kasugtanan sa<br>Pagpamiembro</div>
            </div>
        </div>

        <form method="POST" action="{{ route('farmer.register') }}" id="farmerRegForm" novalidate>
            @csrf

            {{-- ══ STEP 1 ══ --}}
            <div id="farmerRegStep1">

                <div style="text-align:center;margin-bottom:10px;">
                    <div style="font-size:14px;font-weight:900;letter-spacing:1px;color:#1e293b;text-transform:uppercase;">Aplikasyon sa Pagpamiembro</div>
                    <div style="font-size:11px;color:#64748b;">Irrigators' Association, Inc.</div>
                </div>

                {{-- Pledge statement --}}
                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:11.5px;line-height:1.7;color:#1e293b;">
                    Ako buot magpasakop bilang katapo sang
                    <strong id="fr_pledge_area">_______________</strong>
                    Irrigators' Association, Inc. nagapasugot nga magtuman sing hugot sa mga regulasyon/polisa,
                    Kasugtanan sa Pagpamiembro, Artikulo sang Pag-ulolupod, Kasuguan (By laws) kag mga pamat-od
                    nga ginkasugtan sang bug-os nga katapo sang asosasyon.
                </div>

                {{-- Section I: Personal Information --}}
                <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;">
                    <i class="fas fa-user"></i> I. Personal Information
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    @include('partials.nia-form-field',['name'=>'name','label'=>'NGALAN SANG MANGUNGUMA (FULL NAME)','placeholder'=>'Juan Dela Cruz','required'=>true,'span'=>2,'id'=>'fr_name'])
                    @include('partials.nia-form-field',['name'=>'date_of_birth','label'=>'PETSA (DATE OF BIRTH)','type'=>'date','required'=>true,'id'=>'fr_dob'])
                    @include('partials.nia-form-field',['name'=>'birthplace','label'=>'DUOG NGA NATAWHAN (BIRTHPLACE)','placeholder'=>'Municipality, Province','id'=>'fr_birthplace'])
                    @include('partials.nia-form-select',['name'=>'civil_status','label'=>'ESTADO (CIVIL STATUS)','options'=>['Single','Married','Widowed','Separated']])
                    @include('partials.nia-form-field',['name'=>'occupation','label'=>'TRABAHO (OCCUPATION)','placeholder'=>'Farmer'])
                    @include('partials.nia-form-field',['name'=>'age','label'=>'EDAD (AGE)','type'=>'number','placeholder'=>'0','id'=>'fr_age'])
                    @include('partials.nia-form-field',['name'=>'education','label'=>'EDUKASYON (EDUCATION)','placeholder'=>'Elementary / High School / College'])
                    @include('partials.nia-form-field',['name'=>'spouse_name','label'=>'NGALAN SANG ASAWA (SPOUSE NAME)','placeholder'=>'Spouse full name'])
                    @include('partials.nia-form-field',['name'=>'num_children','label'=>'PILA ANG KABATAAN (NO. OF CHILDREN)','type'=>'number','placeholder'=>'0'])
                    @include('partials.nia-form-field',['name'=>'address','label'=>'PULOY-AN / ADDRESS','placeholder'=>'Complete address','required'=>true,'span'=>2])
                    @include('partials.nia-form-field',['name'=>'contact','label'=>'CONTACT NUMBER','placeholder'=>'09XXXXXXXXX','required'=>true,'id'=>'fr_contact'])

                    {{-- Email --}}
                    <div style="display:flex;flex-direction:column;gap:4px;">
                        <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">
                            EMAIL ADDRESS <span style="color:#e74c3c;">*</span>
                        </label>
                        <input type="email" name="email" id="fr_email" required
                            placeholder="yourname@gmail.com"
                            style="padding:8px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;background:#f8fffe;transition:border .2s;">
                        <div style="font-size:10px;color:#64748b;margin-top:2px;">
                            <i class="fas fa-info-circle" style="color:#16a34a;font-size:9px;"></i>
                            Gamiton para sa mga notipikasyon
                        </div>
                    </div>
                </div>

                {{-- Section II: Farm Information --}}
                <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;margin-top:6px;">
                    <i class="fas fa-seedling"></i> II. Farm Information
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:8px;">
                    <div style="display:flex;flex-direction:column;gap:4px;">
                        <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">
                            IRRIGATION AREA <span style="color:#e74c3c;">*</span>
                        </label>
                        <select name="irrigation_area" required id="fr_area"
                            style="padding:7px 9px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;background:#f8fffe;outline:none;width:100%;">
                            <option value="">Select</option>
                            @foreach($areas as $a)
                                <option value="{{ $a }}" {{ old('irrigation_area')===$a ? 'selected' : '' }}>{{ $a }}</option>
                            @endforeach
                        </select>
                    </div>
                    @include('partials.nia-form-field',['name'=>'farm_size','label'=>'FARM SIZE (HECTARES)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                    @include('partials.nia-form-select',['name'=>'crop_type','label'=>'CROP TYPE','options'=>['Rice','Corn','Vegetables','Mixed']])
                </div>

                {{-- Section III: Tenurial Status & Membership Fee --}}
                <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;margin-top:6px;">
                    <i class="fas fa-file-signature"></i> III. Tenurial Status kag Membership Fee
                </div>

                <div style="margin-bottom:10px;">
                    <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">SAHI SANG PAGPANGUMA:</div>
                    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="sahi_aktwal" value="1" style="width:16px;height:16px;accent-color:#16a34a;">
                            Aktwal nga nagapanguma
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="sahi_ginasuhulan" value="1" style="width:16px;height:16px;accent-color:#16a34a;">
                            May ginasuhulan
                        </label>
                    </div>
                </div>

                <div style="margin-bottom:10px;">
                    <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">TENURIAL STATUS:</div>
                    <div style="display:flex;flex-wrap:wrap;gap:10px 20px;margin-bottom:8px;">
                        @foreach(['Tag-iya','Agsador','Ariendador','Porsientador','Amortizing Owner'] as $ts)
                        <label style="display:flex;align-items:center;gap:6px;font-size:12px;cursor:pointer;">
                            <input type="checkbox" name="tenurial_status[]" value="{{ $ts }}" style="width:16px;height:16px;accent-color:#16a34a;">
                            {{ $ts }}
                        </label>
                        @endforeach
                    </div>
                    <div style="display:flex;align-items:center;gap:8px;">
                        <span style="font-size:12px;white-space:nowrap;">Others (specify):</span>
                        <input type="text" name="tenurial_others" placeholder="Specify other..."
                            style="padding:7px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;outline:none;flex:1;background:#f8fffe;">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                    @include('partials.nia-form-field',['name'=>'owner_name','label'=>'NGALAN SANG TAG-IYA (OWNER NAME)','placeholder'=>'Name of landowner'])
                    @include('partials.nia-form-field',['name'=>'owner_address','label'=>'ADDRESS SANG TAG-IYA (OWNER ADDRESS)','placeholder'=>"Landowner's address"])
                </div>

                <div style="font-size:10.5px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.6px;margin-bottom:8px;">MEMBERSHIP FEE PAYMENT:</div>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:12px;">
                    @include('partials.nia-form-field',['name'=>'membership_fee_paid','label'=>'MEMBERSHIP FEE PAID (₱)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                    @include('partials.nia-form-field',['name'=>'receipt_no','label'=>'OFFICIAL RECEIPT NO.','placeholder'=>'Receipt number'])
                    @include('partials.nia-form-field',['name'=>'date_of_payment','label'=>'DATE OF PAYMENT','type'=>'date'])
                    <input type="hidden" name="status" value="Active">
                </div>

                {{-- Ginrekomenda --}}
                <div style="border-top:1px dashed #d1e8d9;padding-top:10px;margin-bottom:8px;font-size:11px;color:#64748b;">
                    <strong style="color:#1e293b;">Ginrekomenda ni:</strong>
                    <div style="border-bottom:1.5px solid #334155;width:260px;margin:14px 0 4px;"></div>
                    <div style="width:260px;text-align:center;font-size:11px;font-weight:700;color:#334155;">Chairman, Membership, Education and Training Committee</div>
                </div>

                {{-- Approval notice --}}
                <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:10px 14px;font-size:11px;color:#92400e;line-height:1.7;margin-bottom:12px;">
                    <i class="fas fa-info-circle" style="color:#d97706;margin-right:4px;"></i>
                    Ini nga aplikasyon gina-aprobahan sang Hunta Direkta sang
                    <strong id="fr_approval_area">_______________</strong>
                    Irrigators' Association, Inc. sa ila miting nga ginhiwat sang
                    <strong>{{ now()->format('F d, Y') }}</strong>.
                </div>

                {{-- ══════════════════════════════════════════
                     Section IV: PAGHIMO SANG IYO ACCOUNT
                ══════════════════════════════════════════ --}}
                <div style="font-size:10px;font-weight:800;color:#0a4d8c;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(10,77,140,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;margin-top:6px;">
                    <i class="fas fa-key"></i> IV. Paghimo sang Imo Account
                </div>
                <p style="font-size:11px;color:#64748b;margin:0 0 10px;line-height:1.6;">
                    <i class="fas fa-info-circle" style="color:#0a4d8c;"></i>
                    Pilion ang imo username kag password para gamiton sa pag-login pagkatapos ma-approve ang imo aplikasyon.
                </p>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px;">

                    {{-- Username (full width) --}}
                    <div style="display:flex;flex-direction:column;gap:4px;grid-column:span 2;">
                        <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">
                            USERNAME <span style="color:#e74c3c;">*</span>
                        </label>
                        <input type="text" name="portal_username" id="fr_username" required
                            autocomplete="new-password"
                            placeholder="e.g. juandelacruz"
                            value="{{ old('portal_username') }}"
                            style="padding:8px 10px;border:1.5px solid #bfdbfe;border-radius:8px;font-size:12px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;background:#f0f9ff;">
                        <div style="font-size:10px;color:#64748b;margin-top:2px;">
                            <i class="fas fa-info-circle" style="color:#0a4d8c;font-size:9px;"></i>
                            Letters, numbers, kag underscore lang. Min. 4 characters.
                        </div>
                    </div>

                    {{-- Password --}}
                    <div style="display:flex;flex-direction:column;gap:4px;">
                        <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">
                            PASSWORD <span style="color:#e74c3c;">*</span>
                        </label>
                        <div style="position:relative;">
                            <input type="password" name="portal_password" id="fr_password" required
                                autocomplete="new-password"
                                placeholder="Min. 6 characters"
                                style="padding:8px 36px 8px 10px;border:1.5px solid #bfdbfe;border-radius:8px;font-size:12px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;background:#f0f9ff;">
                            <button type="button" onclick="frTogglePw('fr_password',this)"
                                style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#64748b;font-size:13px;padding:0;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Confirm Password --}}
                    <div style="display:flex;flex-direction:column;gap:4px;">
                        <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">
                            CONFIRM PASSWORD <span style="color:#e74c3c;">*</span>
                        </label>
                        <div style="position:relative;">
                            <input type="password" id="fr_confirm" required
                                autocomplete="new-password"
                                placeholder="Re-enter password"
                                style="padding:8px 36px 8px 10px;border:1.5px solid #bfdbfe;border-radius:8px;font-size:12px;font-family:inherit;outline:none;width:100%;box-sizing:border-box;background:#f0f9ff;">
                            <button type="button" onclick="frTogglePw('fr_confirm',this)"
                                style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#64748b;font-size:13px;padding:0;">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                </div>

                {{-- Next button --}}
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px;padding-top:12px;border-top:1px solid rgba(22,163,74,.1);">
                    <p style="font-size:12px;color:#94a3b8;margin:0;">
                        Already have an account? <a href="#" onclick="switchTab('login')" style="color:#16a34a;font-weight:700;">Log in here</a>
                    </p>
                    <button type="button" onclick="farmerRegGoStep2()"
                        style="padding:10px 22px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                        Next <i class="fas fa-arrow-right"></i>
                    </button>
                </div>

            </div>{{-- /farmerRegStep1 --}}

            {{-- ══ STEP 2: Kasugtanan sa Pagpamiembro ══ --}}
            <div id="farmerRegStep2" style="display:none;">

                <div style="background:#fff;border:1px solid #e2f0e8;border-radius:10px;padding:20px 24px;font-size:12px;line-height:1.8;color:#1e293b;max-height:420px;overflow-y:auto;margin-bottom:14px;">
                    <h2 style="text-align:center;font-size:14px;font-weight:900;letter-spacing:1px;margin-bottom:3px;">KASUGTANAN SA PAGPAMIEMBRO</h2>
                    <p style="text-align:center;font-size:11px;color:#64748b;margin-bottom:12px;">Irrigators' Association, Inc.</p>
                    <p style="text-align:right;font-size:11px;color:#64748b;margin-bottom:8px;" id="fr_ag_petsa">___________ (PETSA)</p>

                    <p><strong>SA MGA HUNTA DIREKTIBA</strong><br>
                    <strong id="fr_ag_area">IA-001 Irrigators' Association, Inc.</strong><br>
                    ___________________, Antique</p>

                    <p><strong>MGA GINOO:</strong></p>

                    <p>Ako si <strong id="fr_ag_name">_______________</strong> sa husto nga edad, may asawa o bana/soltero o dalaga, naga-uli sa <strong id="fr_ag_addr">_______________</strong> nagapasugot nga mangin miembro sang <strong id="fr_ag_area2">_______________</strong> Irrigators Association, Inc. nga nasakupan sang ___________________ Irrigation System.</p>

                    <p>Bilang matuod nga miembro, ako nagapasugot sa mga masunod nga kondisyones:</p>
                    <ol>
                        <li>Sa pagtuman sang mga probisyon, sang Artikulo sang Pag-ulolupod, Pangkasuguan (By laws) kag iban pa nga mga polisa.</li>
                        <li>Sa pagtambong sang tanan nga meeting, konperensya kag mga seminar.</li>
                        <li>Sa pagbayad sang nakaigo nga Irrigation Service Fee (ISF), Membership Fee, Annual Dues kag iban pa nga balayran.</li>
                        <li>Sa paghatag sang boluntaryo nga serbisyo sa pagmentinar sang mga pasilidad kag estraktura.</li>
                        <li>Sa pagtuman sang mga plano sang IA nahanungod sa Cropping Calendar and Pattern of Planting (CCPP) kag Water Delivery and Distribution (WDD).</li>
                        <li>Sa pagpartisipar sa tanan nga aktibidades sang IA para sa tayuyon kag mayo nga pagdumalahan.</li>
                        <li>Sa pag-asumer sa mga responsibilidad, pagsunod kag pagsakdag sang mga kondisyones kag kasugtanan nga ginpasar sang NIA kag IA.</li>
                    </ol>

                    <p>Sa pagmatuod, ako nagapirma sang akon ngalan sa sining adlaw, petsa ___ sang ___________, ____.</p>

                    <div style="display:flex;justify-content:space-between;margin-top:20px;padding-top:16px;border-top:1px dashed #d1e8d9;">
                        <div style="text-align:center;">
                            <div style="width:200px;border-bottom:1.5px solid #334155;margin-bottom:4px;"></div>
                            <div style="font-size:11px;color:#64748b;">NIA Representative</div>
                            <div style="font-size:12px;font-weight:700;color:#1e293b;">_______________</div>
                        </div>
                        <div style="text-align:center;">
                            <div style="width:200px;border-bottom:1.5px solid #334155;margin-bottom:4px;"></div>
                            <div style="font-size:11px;color:#64748b;">Aplikante/Mangunguma</div>
                            <div style="font-size:12px;font-weight:700;color:#1e293b;" id="fr_ag_sig">_______________</div>
                        </div>
                    </div>
                </div>

                {{-- Step 2 buttons --}}
                <div style="display:flex;gap:8px;justify-content:flex-end;">
                    <button type="button" onclick="farmerRegGoStep1()"
                        style="padding:10px 18px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                        <i class="fas fa-arrow-left"></i> Back
                    </button>
                    <button type="submit"
                        style="flex:1;padding:11px 20px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;justify-content:center;gap:8px;">
                        <i class="fas fa-paper-plane"></i> Submit Registration
                    </button>
                </div>

            </div>{{-- /farmerRegStep2 --}}

        </form>
    </div>{{-- /panel-register --}}

</div>{{-- /auth-container --}}

<script src="{{ asset('js/farmer/farmer.js') }}"></script>
<script>
// ── Toggle password visibility (registration fields) ──────────
function frTogglePw(inputId, btn) {
    var inp = document.getElementById(inputId);
    if (!inp) return;
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    var icon = btn.querySelector('i');
    if (icon) icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
}

// ── Step 2: validate then show agreement ──────────────────────
function farmerRegGoStep2() {
    // Required personal fields
    var required = ['fr_name', 'fr_dob', 'fr_contact', 'fr_email'];
    var labels   = {
        fr_name:    'Ngalan sang Mangunguma (Full Name)',
        fr_dob:     'Petsa (Date of Birth)',
        fr_contact: 'Contact Number',
        fr_email:   'Email Address',
    };
    var missing = required.filter(function(id) {
        var el = document.getElementById(id);
        return !el || !el.value.trim();
    });
    if (missing.length > 0) {
        alert('Please fill in:\n• ' + missing.map(function(id) { return labels[id]; }).join('\n• '));
        return;
    }

    var area = document.getElementById('fr_area');
    if (!area || !area.value) { alert('Please select Irrigation Area.'); return; }

    // Portal credentials validation
    var username = (document.getElementById('fr_username')?.value || '').trim();
    var password = document.getElementById('fr_password')?.value  || '';
    var confirm  = document.getElementById('fr_confirm')?.value   || '';

    if (!username) { alert('Please enter a username for your account.'); return; }
    if (username.length < 4) { alert('Username must be at least 4 characters.'); return; }
    if (!/^[a-zA-Z0-9_]+$/.test(username)) { alert('Username can only contain letters, numbers, and underscores.'); return; }
    if (!password) { alert('Please enter a password.'); return; }
    if (password.length < 6) { alert('Password must be at least 6 characters.'); return; }
    if (password !== confirm) { alert('Passwords do not match. Please re-enter.'); return; }

    // Auto-calculate age
    var dob = document.getElementById('fr_dob').value;
    if (dob) {
        var age = Math.floor((Date.now() - new Date(dob)) / (365.25 * 24 * 3600 * 1000));
        var ageEl = document.getElementById('fr_age');
        if (ageEl && age > 0) ageEl.value = age;
    }

    // Populate agreement fields
    var name    = document.getElementById('fr_name').value.trim()          || '_______________';
    var address = document.querySelector('[name="address"]')?.value.trim() || '_______________';
    var areaVal = area.value                                               || '_______________';
    var months  = ['Enero','Pebrero','Marso','Abril','Mayo','Hunyo',
                   'Hulyo','Agosto','Setyembre','Oktubre','Nobyembre','Disyembre'];
    var today   = new Date();
    var petsa   = today.getDate() + ' sang ' + months[today.getMonth()] + ', ' + today.getFullYear();

    function s(id, v) { var e = document.getElementById(id); if (e) e.textContent = v; }
    s('fr_ag_petsa',      petsa);
    s('fr_ag_name',       name);
    s('fr_ag_addr',       address);
    s('fr_ag_area',       areaVal + ' Irrigators\' Association, Inc.');
    s('fr_ag_area2',      areaVal);
    s('fr_ag_sig',        name);
    s('fr_pledge_area',   areaVal);
    s('fr_approval_area', areaVal);

    document.getElementById('farmerRegStep1').style.display = 'none';
    document.getElementById('farmerRegStep2').style.display = 'block';

    // Stepper UI
    var s2n = document.getElementById('farmerStep2Num');
    var s2l = document.getElementById('farmerStep2Lbl');
    var ln  = document.getElementById('farmerStepLine');
    if (s2n) { s2n.style.background = 'linear-gradient(135deg,#2ecc71,#16a34a)'; s2n.style.color = '#fff'; s2n.style.boxShadow = '0 3px 8px rgba(46,204,113,.35)'; }
    if (s2l) s2l.style.color = '#16a34a';
    if (ln)  ln.style.background = '#86efac';

    document.getElementById('authContainer').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// ── Step 1: go back ───────────────────────────────────────────
function farmerRegGoStep1() {
    document.getElementById('farmerRegStep1').style.display = 'block';
    document.getElementById('farmerRegStep2').style.display = 'none';

    var s2n = document.getElementById('farmerStep2Num');
    var s2l = document.getElementById('farmerStep2Lbl');
    var ln  = document.getElementById('farmerStepLine');
    if (s2n) { s2n.style.background = '#e2e8f0'; s2n.style.color = '#94a3b8'; s2n.style.boxShadow = 'none'; }
    if (s2l) s2l.style.color = '#94a3b8';
    if (ln)  ln.style.background = '#e2e8f0';

    document.getElementById('authContainer').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// ── Auto-calculate age when DOB changes ──────────────────────
document.addEventListener('DOMContentLoaded', function () {
    var dobEl  = document.getElementById('fr_dob');
    var areaEl = document.getElementById('fr_area');

    if (dobEl) {
        dobEl.addEventListener('change', function () {
            var age = Math.floor((Date.now() - new Date(this.value)) / (365.25 * 24 * 3600 * 1000));
            var ageEl = document.getElementById('fr_age');
            if (ageEl && age > 0) ageEl.value = age;
        });
    }

    if (areaEl) {
        areaEl.addEventListener('change', function () {
            var val = this.value || '_______________';
            ['fr_pledge_area','fr_approval_area'].forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.textContent = val;
            });
        });
    }

    // Warn on accidental page leave when form is dirty
    var dirty = false;
    var form  = document.getElementById('farmerRegForm');
    if (form) {
        form.addEventListener('input',  function () { dirty = true; });
        form.addEventListener('change', function () { dirty = true; });
        form.addEventListener('submit', function () { dirty = false; });
    }
    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
});
</script>
</body>
</html>