<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#16a34a">
    <meta name="description" content="NIA Contribution Record Management System">
    <title>NIA Contribution Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/public.css') }}">
</head>
<body>

<!-- ══════════════════════════════════════════════════════════
     HEADER
══════════════════════════════════════════════════════════ -->
<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="header-brand">
            <img src="{{ asset('images/nia-logo.png') }}" alt="NIA" class="header-logo">
            <div class="header-brand-text">
                <span class="brand-main">NIA Portal</span>
                <span class="brand-sub">Contribution Record System</span>
            </div>
        </a>
        <nav class="header-nav" id="headerNav">
            <a href="#search-section" class="nav-link" onclick="smoothScroll('search-section')">Check Status</a>
            <a href="#about-section" class="nav-link" onclick="smoothScroll('about-section')">About</a>
            {{-- Changed: Farmer Login → Register (opens modal) --}}
            <button onclick="openRegisterModal()" class="nav-btn-login" style="cursor:pointer;border:none;font-family:inherit;">
                <i class="fas fa-user-plus"></i> Register
            </button>
        </nav>
        <button class="hamburger" id="hamburger" aria-label="Toggle menu" onclick="toggleNav()">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>

<!-- ══════════════════════════════════════════════════════════
     HERO
══════════════════════════════════════════════════════════ -->
<section class="hero-section">
    <div class="hero-bg">
        <div class="hero-circle c1"></div>
        <div class="hero-circle c2"></div>
        <div class="hero-circle c3"></div>
    </div>
    <div class="container hero-inner">
        <div class="hero-content">
            <div class="hero-badge"><i class="fas fa-water"></i> National Irrigation Administration</div>
            <h1 class="hero-title">
                Irrigation Contribution<br>
                <span class="hero-accent">Record System</span>
            </h1>
            <p class="hero-desc">
                Easily check your water contribution status, payment history, and seasonal records.
                No login required — just search by your name or Farmer ID.
            </p>
            <div class="hero-cta">
                <a href="#search-section" class="btn-hero-primary" onclick="smoothScroll('search-section')">
                    <i class="fas fa-search"></i> Check My Status
                </a>
                <button onclick="openRegisterModal()" class="btn-hero-secondary" style="cursor:pointer;border:none;font-family:inherit;">
                    <i class="fas fa-user-plus"></i> Register as Farmer
                </button>
            </div>
        </div>
        <div class="hero-stats">
            <div class="hero-stat-card">
                <i class="fas fa-users"></i>
                <span class="hsc-num">{{ number_format($total_farmers) }}</span>
                <span class="hsc-lbl">Active Farmers</span>
            </div>
            <div class="hero-stat-card">
                <i class="fas fa-coins"></i>
                <span class="hsc-num">&#8369;{{ number_format($total_paid, 0) }}</span>
                <span class="hsc-lbl">Total Collected</span>
            </div>
            <div class="hero-stat-card">
                <i class="fas fa-map-marker-alt"></i>
                <span class="hsc-num">{{ $total_areas ?: '5' }}</span>
                <span class="hsc-lbl">Irrigation Areas</span>
            </div>
            <div class="hero-stat-card">
                <i class="fas fa-chart-line"></i>
                <span class="hsc-num">{{ $collection_rate }}%</span>
                <span class="hsc-lbl">Collection Rate</span>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     SEARCH SECTION
══════════════════════════════════════════════════════════ -->
<section class="search-section" id="search-section">
    <div class="container">
        <div class="section-heading">
            <h2>Check Your Contribution Status</h2>
            <p>Search by your name or Farmer ID to view your payment history and status.</p>
        </div>
        <div class="search-card">
            <div class="search-box-wrap">
                <div class="search-input-wrap">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="farmerSearch" class="search-input"
                        placeholder="Enter your name or Farmer ID (e.g. Juan Dela Cruz or F001)..."
                        autocomplete="off" oninput="handleSearch(this.value)">
                    <button class="search-clear" id="searchClear" onclick="clearSearch()" style="display:none;">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="search-results-dropdown" id="searchDropdown"></div>
            </div>
            <div class="search-hint">
                <i class="fas fa-info-circle"></i>
                Type at least 2 characters to search. Results show active farmers only.
            </div>
        </div>
        <!-- Farmer Detail Panel -->
        <div id="farmerDetailPanel" style="display:none;">
            <div id="fdpLoading" class="fdp-loading" style="display:none;">
                <i class="fas fa-spinner fa-spin"></i> Loading farmer data...
            </div>
            <div id="fdpContent" class="farmer-detail-panel" style="display:none;"></div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     ABOUT / HOW IT WORKS SECTION
══════════════════════════════════════════════════════════ -->
<section class="about-section" id="about-section">
    <div class="container">
        <div class="section-heading">
            <h2>How It Works</h2>
            <p>Simple, transparent, and accessible — managing your irrigation contributions has never been easier.</p>
        </div>
        <div class="how-grid">
            <div class="how-card">
                <div class="how-icon green"><i class="fas fa-search"></i></div>
                <h3>Search Your Name</h3>
                <p>No account or password needed to view your contribution status.</p>
            </div>
            <div class="how-card">
                <div class="how-icon blue"><i class="fas fa-file-alt"></i></div>
                <h3>View Your Records</h3>
                <p>See your full payment history and seasonal contribution breakdown.</p>
            </div>
            <div class="how-card">
                <div class="how-icon orange"><i class="fas fa-bell"></i></div>
                <h3>Stay Updated</h3>
                <p>Know your payment status — Paid, Pending, or Overdue — at a glance.</p>
            </div>
            <div class="how-card">
                <div class="how-icon purple"><i class="fas fa-user-plus"></i></div>
                <h3>Register as Farmer</h3>
                <p>Submit your membership application and get approved by NIA admin.</p>
            </div>
        </div>
    </div>
</section>



<!-- ══════════════════════════════════════════════════════════
     FOOTER
══════════════════════════════════════════════════════════ -->
<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <img src="{{ asset('images/nia-logo.png') }}" alt="NIA" class="footer-logo">
            <div>
                <div class="footer-brand-name">NIA Portal</div>
                <div class="footer-brand-sub">National Irrigation Administration</div>
            </div>
        </div>
        <div class="footer-links">
            <a href="#search-section" onclick="smoothScroll('search-section')">Check Status</a>
            <a href="#about-section" onclick="smoothScroll('about-section')">About</a>
            <a href="{{ route('login') }}">Staff Login</a>
        </div>
        <div class="footer-copy">&copy; {{ date('Y') }} National Irrigation Administration. All rights reserved.</div>
    </div>
</footer>

<!-- ══════════════════════════════════════════════════════════
     FARMER REGISTRATION MODAL
══════════════════════════════════════════════════════════ -->
<div id="farmerRegModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);z-index:9999;overflow-y:auto;padding:20px 12px;">
<div style="background:#fff;border-radius:16px;max-width:800px;margin:0 auto;overflow:hidden;box-shadow:0 24px 64px rgba(0,0,0,.25);">

    {{-- Modal Header --}}
    <div style="background:linear-gradient(135deg,#0a4d8c,#16a34a);padding:18px 24px;display:flex;align-items:center;justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:12px;">
            <img src="{{ asset('images/nia-logo.png') }}" alt="NIA" style="width:36px;height:36px;object-fit:contain;background:#fff;border-radius:50%;padding:4px;">
            <div>
                <div style="font-size:15px;font-weight:800;color:#fff;">Farmer Registration</div>
                <div style="font-size:11px;color:rgba(255,255,255,.75);">Aplikasyon sa Pagpamiembro — NIA</div>
            </div>
        </div>
        <button onclick="closeRegisterModal()" style="background:rgba(255,255,255,.15);border:none;color:#fff;width:34px;height:34px;border-radius:50%;cursor:pointer;font-size:16px;display:flex;align-items:center;justify-content:center;">
            <i class="fas fa-times"></i>
        </button>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
    <div style="background:#f0fdf4;border-bottom:1px solid #bbf7d0;padding:12px 24px;display:flex;align-items:center;gap:10px;color:#166534;font-size:13px;font-weight:600;">
        <i class="fas fa-check-circle" style="color:#16a34a;font-size:16px;"></i> {{ session('success') }}
    </div>
    @endif
    @if($errors->any())
    <div style="background:#fff1f2;border-bottom:1px solid #fecdd3;padding:12px 24px;display:flex;align-items:center;gap:10px;color:#be123c;font-size:13px;font-weight:600;">
        <i class="fas fa-exclamation-circle" style="font-size:16px;"></i> {{ $errors->first() }}
    </div>
    @endif

    {{-- Stepper --}}
    <div style="display:flex;align-items:center;padding:14px 32px;border-bottom:1px solid #e2f0e8;gap:0;">
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;">
            <div id="hmStep1Num" style="width:30px;height:30px;border-radius:50%;background:linear-gradient(135deg,#2ecc71,#16a34a);color:#fff;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 8px rgba(46,204,113,.35);">1</div>
            <div style="font-size:9px;font-weight:700;text-transform:uppercase;color:#16a34a;text-align:center;">Aplikasyon sa<br>Pagpamiembro</div>
        </div>
        <div style="flex:1;height:2px;background:#e2e8f0;margin-top:-12px;" id="hmStepLine"></div>
        <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;">
            <div id="hmStep2Num" style="width:30px;height:30px;border-radius:50%;background:#e2e8f0;color:#94a3b8;font-size:13px;font-weight:800;display:flex;align-items:center;justify-content:center;">2</div>
            <div id="hmStep2Lbl" style="font-size:9px;font-weight:700;text-transform:uppercase;color:#94a3b8;text-align:center;">Kasugtanan sa<br>Pagpamiembro</div>
        </div>
    </div>

    <form method="POST" action="{{ route('farmer.register') }}" id="hmRegForm" novalidate>
        @csrf

        {{-- STEP 1 --}}
        <div id="hmStep1" style="padding:18px 24px;max-height:62vh;overflow-y:auto;">

            <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:10px 14px;margin-bottom:14px;font-size:11.5px;line-height:1.7;color:#1e293b;">
                Ako buot magpasakop bilang katapo sang <strong id="hm_pledge_area">_______________</strong>
                Irrigators' Association, Inc. nagapasugot nga magtuman sing hugot sa mga regulasyon/polisa,
                Kasugtanan sa Pagpamiembro, Artikulo sang Pag-ulolupod, Kasuguan (By laws) kag mga pamat-od
                nga ginkasugtan sang bug-os nga katapo sang asosasyon.
            </div>

            {{-- Section I --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;">
                <i class="fas fa-user"></i> I. Personal Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                @include('partials.nia-form-field',['name'=>'name','label'=>'NGALAN SANG MANGUNGUMA (FULL NAME)','placeholder'=>'Juan Dela Cruz','required'=>true,'span'=>2,'id'=>'hm_name'])
                @include('partials.nia-form-field',['name'=>'date_of_birth','label'=>'PETSA (DATE OF BIRTH)','type'=>'date','required'=>true,'id'=>'hm_dob'])
                @include('partials.nia-form-field',['name'=>'birthplace','label'=>'DUOG NGA NATAWHAN (BIRTHPLACE)','placeholder'=>'Municipality, Province'])
                @include('partials.nia-form-select',['name'=>'civil_status','label'=>'ESTADO (CIVIL STATUS)','options'=>['Single','Married','Widowed','Separated']])
                @include('partials.nia-form-field',['name'=>'occupation','label'=>'TRABAHO (OCCUPATION)','placeholder'=>'Farmer'])
                @include('partials.nia-form-field',['name'=>'age','label'=>'EDAD (AGE)','type'=>'number','placeholder'=>'0','id'=>'hm_age'])
                @include('partials.nia-form-field',['name'=>'education','label'=>'EDUKASYON (EDUCATION)','placeholder'=>'Elementary / High School / College'])
                @include('partials.nia-form-field',['name'=>'spouse_name','label'=>'NGALAN SANG ASAWA (SPOUSE NAME)','placeholder'=>'Spouse full name'])
                @include('partials.nia-form-field',['name'=>'num_children','label'=>'PILA ANG KABATAAN (NO. OF CHILDREN)','type'=>'number','placeholder'=>'0'])
                @include('partials.nia-form-field',['name'=>'address','label'=>'PULOY-AN / ADDRESS','placeholder'=>'Complete address','required'=>true,'span'=>2])
                @include('partials.nia-form-field',['name'=>'contact','label'=>'CONTACT NUMBER','placeholder'=>'09XXXXXXXXX','required'=>true,'id'=>'hm_contact'])
                @include('partials.nia-form-field',['name'=>'email','label'=>'EMAIL ADDRESS','type'=>'email','placeholder'=>'yourname@gmail.com'])
            </div>

            {{-- Section II --}}
            <div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.6px;padding:6px 0 5px;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:10px;display:flex;align-items:center;gap:5px;margin-top:6px;">
                <i class="fas fa-seedling"></i> II. Farm Information
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:8px;">
                <div style="display:flex;flex-direction:column;gap:4px;">
                    <label style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">IRRIGATION AREA <span style="color:#e74c3c;">*</span></label>
                    <select name="irrigation_area" required id="hm_area" style="padding:7px 9px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;background:#f8fffe;outline:none;width:100%;">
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
                    <span style="font-size:12px;white-space:nowrap;">Others:</span>
                    <input type="text" name="tenurial_others" placeholder="Specify..." style="padding:7px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;outline:none;flex:1;background:#f8fffe;">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px;">
                @include('partials.nia-form-field',['name'=>'owner_name','label'=>'NGALAN SANG TAG-IYA (OWNER NAME)','placeholder'=>'Name of landowner'])
                @include('partials.nia-form-field',['name'=>'owner_address','label'=>'ADDRESS SANG TAG-IYA','placeholder'=>"Landowner's address"])
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin-bottom:10px;">
                @include('partials.nia-form-field',['name'=>'membership_fee_paid','label'=>'MEMBERSHIP FEE PAID (₱)','type'=>'number','placeholder'=>'0.00','step'=>'0.01'])
                @include('partials.nia-form-field',['name'=>'receipt_no','label'=>'OFFICIAL RECEIPT NO.','placeholder'=>'Receipt number'])
                @include('partials.nia-form-field',['name'=>'date_of_payment','label'=>'DATE OF PAYMENT','type'=>'date'])
                <input type="hidden" name="status" value="Active">
            </div>

            <div style="display:flex;justify-content:flex-end;padding-top:12px;border-top:1px solid rgba(22,163,74,.1);">
                <button type="button" onclick="hmGoStep2()"
                    style="padding:10px 24px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:7px;">
                    Next <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>{{-- /hmStep1 --}}

        {{-- STEP 2 --}}
        <div id="hmStep2" style="display:none;padding:18px 24px;">
            <div style="background:#fff;border:1px solid #e2f0e8;border-radius:10px;padding:20px 24px;font-size:12px;line-height:1.8;color:#1e293b;max-height:380px;overflow-y:auto;margin-bottom:14px;">
                <h2 style="text-align:center;font-size:14px;font-weight:900;letter-spacing:1px;margin-bottom:3px;">KASUGTANAN SA PAGPAMIEMBRO</h2>
                <p style="text-align:center;font-size:11px;color:#64748b;margin-bottom:12px;">Irrigators' Association, Inc.</p>
                <p style="text-align:right;font-size:11px;color:#64748b;" id="hm_ag_petsa">___________ (PETSA)</p>
                <p><strong>SA MGA HUNTA DIREKTIBA</strong><br><strong id="hm_ag_area">_______________</strong><br>___________________, Antique</p>
                <p><strong>MGA GINOO:</strong></p>
                <p>Ako si <strong id="hm_ag_name">_______________</strong> sa husto nga edad, naga-uli sa <strong id="hm_ag_addr">_______________</strong> nagapasugot nga mangin miembro sang <strong id="hm_ag_area2">_______________</strong> Irrigators Association, Inc.</p>
                <ol>
                    <li>Sa pagtuman sang mga probisyon, sang Artikulo sang Pag-ulolupod, Pangkasuguan (By laws) kag iban pa nga mga polisa.</li>
                    <li>Sa pagtambong sang tanan nga meeting, konperensya kag mga seminar.</li>
                    <li>Sa pagbayad sang nakaigo nga ISF, Membership Fee, Annual Dues kag iban pa nga balayran.</li>
                    <li>Sa paghatag sang boluntaryo nga serbisyo sa pagmentinar sang mga pasilidad kag estraktura.</li>
                    <li>Sa pagpartisipar sa tanan nga aktibidades sang IA para sa tayuyon kag mayo nga pagdumalahan.</li>
                    <li>Sa pag-asumer sa mga responsibilidad, pagsunod kag pagsakdag sang mga kondisyones kag kasugtanan nga ginpasar sang NIA kag IA.</li>
                </ol>
                <p>Sa pagmatuod, ako nagapirma sang akon ngalan sa sining adlaw, petsa ___ sang ___________, ____.</p>
                <div style="display:flex;justify-content:space-between;margin-top:20px;padding-top:16px;border-top:1px dashed #d1e8d9;">
                    <div style="text-align:center;">
                        <div style="width:180px;border-bottom:1.5px solid #334155;margin-bottom:4px;"></div>
                        <div style="font-size:11px;color:#64748b;">NIA Representative</div>
                    </div>
                    <div style="text-align:center;">
                        <div style="width:180px;border-bottom:1.5px solid #334155;margin-bottom:4px;"></div>
                        <div style="font-size:11px;color:#64748b;">Aplikante/Mangunguma</div>
                        <div style="font-size:12px;font-weight:700;" id="hm_ag_sig">_______________</div>
                    </div>
                </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" onclick="hmGoStep1()" style="padding:10px 18px;background:rgba(0,0,0,.05);color:#4a5568;border:1px solid rgba(0,0,0,.10);border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:6px;">
                    <i class="fas fa-arrow-left"></i> Back
                </button>
                <button type="submit" style="padding:11px 28px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;font-family:inherit;display:inline-flex;align-items:center;gap:8px;">
                    <i class="fas fa-paper-plane"></i> Submit Registration
                </button>
            </div>
        </div>{{-- /hmStep2 --}}

    </form>
</div>
</div>{{-- /farmerRegModal --}}

<!-- ══ SCRIPTS ══════════════════════════════════════════════ -->
<script>
// ── Header scroll effect ──────────────────────────────────────
window.addEventListener('scroll', function () {
    document.getElementById('siteHeader')?.classList.toggle('scrolled', window.scrollY > 50);
});

// ── Mobile nav toggle ─────────────────────────────────────────
function toggleNav() {
    document.getElementById('headerNav')?.classList.toggle('open');
    document.getElementById('hamburger')?.classList.toggle('open');
}

// ── Smooth scroll ─────────────────────────────────────────────
function smoothScroll(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
}

// ── Farmer search ─────────────────────────────────────────────
var searchTimer;
function handleSearch(val) {
    clearTimeout(searchTimer);
    var clear = document.getElementById('searchClear');
    var dd    = document.getElementById('searchDropdown');
    if (clear) clear.style.display = val ? 'block' : 'none';
    if (val.length < 2) { dd.innerHTML = ''; dd.style.display = 'none'; return; }
    searchTimer = setTimeout(function () { fetchSearch(val); }, 300);
}

function fetchSearch(q) {
    var dd = document.getElementById('searchDropdown');
    dd.innerHTML = '<div style="padding:14px 18px;display:flex;align-items:center;gap:10px;color:#64748b;font-size:13px;"><i class="fas fa-spinner fa-spin" style="color:#16a34a;"></i> Searching…</div>';
    dd.style.display = 'block';

    fetch('{{ route('public.search') }}?q=' + encodeURIComponent(q))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (!data.length) {
                dd.innerHTML = '<div style="padding:20px 18px;text-align:center;">'
                    + '<i class="fas fa-user-slash" style="font-size:28px;color:#cbd5e1;display:block;margin-bottom:8px;"></i>'
                    + '<div style="font-size:13px;font-weight:600;color:#64748b;">No farmers found</div>'
                    + '<div style="font-size:12px;color:#94a3b8;margin-top:3px;">Try a different name or Farmer ID</div>'
                    + '</div>';
                dd.style.display = 'block';
                return;
            }
            dd.innerHTML = '<div style="padding:8px 12px 4px;font-size:10px;font-weight:800;color:#94a3b8;text-transform:uppercase;letter-spacing:.8px;">'
                + data.length + ' result' + (data.length > 1 ? 's' : '') + ' found</div>'
                + data.map(function(f) {
                    var initials = f.name.split(' ').slice(0,2).map(function(w){return w[0]||'';}).join('').toUpperCase();
                    var colors   = ['#16a34a','#0891b2','#7c3aed','#dc2626','#d97706'];
                    var color    = colors[f.farmer_id.charCodeAt(f.farmer_id.length-1) % colors.length];
                    return '<div class="sr-item" onclick="loadFarmerDetail(\'' + f.farmer_id + '\')">'
                        + '<div class="sr-avatar" style="background:' + color + ';">' + initials + '</div>'
                        + '<div class="sr-body">'
                        +   '<div class="sr-name">' + f.name + '</div>'
                        +   '<div class="sr-meta">'
                        +     '<span><i class="fas fa-id-card"></i> ' + f.farmer_id + '</span>'
                        +     '<span><i class="fas fa-map-marker-alt"></i> ' + f.irrigation_area + '</span>'
                        +     '<span class="sr-status ' + f.status.toLowerCase() + '">' + f.status + '</span>'
                        +   '</div>'
                        + '</div>'
                        + '<i class="fas fa-chevron-right sr-arrow"></i>'
                        + '</div>';
                }).join('')
                + '<div style="padding:8px 14px;border-top:1px solid #f1f5f9;font-size:11px;color:#94a3b8;text-align:center;">'
                +   '<i class="fas fa-mouse-pointer"></i> Click a result to view contribution history'
                + '</div>';
            dd.style.display = 'block';
        }).catch(function() {
            dd.innerHTML = '<div style="padding:16px 18px;text-align:center;color:#ef4444;font-size:13px;">'
                + '<i class="fas fa-exclamation-circle"></i> Search failed. Please try again.</div>';
        });
}

function clearSearch() {
    document.getElementById('farmerSearch').value = '';
    document.getElementById('searchClear').style.display = 'none';
    document.getElementById('searchDropdown').innerHTML = '';
    document.getElementById('searchDropdown').style.display = 'none';
    document.getElementById('farmerDetailPanel').style.display = 'none';
}

function loadFarmerDetail(id) {
    document.getElementById('searchDropdown').style.display = 'none';
    document.getElementById('farmerDetailPanel').style.display = 'block';
    document.getElementById('fdpLoading').style.display = 'block';
    document.getElementById('fdpContent').style.display = 'none';

    fetch('{{ route('public.farmer') }}?id=' + encodeURIComponent(id))
        .then(function(r) { return r.json(); })
        .then(function(data) {
            document.getElementById('fdpLoading').style.display = 'none';
            if (data.error) {
                document.getElementById('fdpContent').innerHTML = '<p style="color:#e74c3c;padding:20px;">' + data.error + '</p>';
                document.getElementById('fdpContent').style.display = 'block';
                return;
            }
            var f = data.farmer, s = data.stats;
            var statusColor = { Paid:'#16a34a', Pending:'#d97706', Overdue:'#dc2626' };
            var html = '<div style="padding:24px;">'
                + '<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px;">'
                + '<div><div style="font-size:20px;font-weight:800;color:#1e293b;">' + f.name + '</div>'
                + '<div style="font-size:13px;color:#64748b;margin-top:2px;">' + f.farmer_id + ' &bull; ' + f.irrigation_area + '</div></div>'
                + '<span style="padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;background:#dcfce7;color:#166534;">' + f.status + '</span>'
                + '</div>'
                + '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:20px;">'
                + '<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:14px;text-align:center;">'
                + '<div style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;">Total Paid</div>'
                + '<div style="font-size:18px;font-weight:800;color:#16a34a;">&#8369;' + Number(s.paid_amt).toLocaleString('en-PH',{minimumFractionDigits:2}) + '</div></div>'
                + '<div style="background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:14px;text-align:center;">'
                + '<div style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;">Pending</div>'
                + '<div style="font-size:18px;font-weight:800;color:#d97706;">&#8369;' + Number(s.pending_amt).toLocaleString('en-PH',{minimumFractionDigits:2}) + '</div></div>'
                + '<div style="background:#fff1f2;border:1px solid #fecdd3;border-radius:10px;padding:14px;text-align:center;">'
                + '<div style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;">Overdue</div>'
                + '<div style="font-size:18px;font-weight:800;color:#dc2626;">&#8369;' + Number(s.overdue_amt).toLocaleString('en-PH',{minimumFractionDigits:2}) + '</div></div>'
                + '</div>';

            if (data.contributions && data.contributions.length) {
                html += '<div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.4px;margin-bottom:10px;">Payment History</div>'
                    + '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;font-size:13px;">'
                    + '<thead><tr style="background:#f8fafc;">'
                    + '<th style="padding:8px 12px;text-align:left;font-size:11px;color:#64748b;font-weight:700;">Receipt</th>'
                    + '<th style="padding:8px 12px;text-align:left;font-size:11px;color:#64748b;font-weight:700;">Date</th>'
                    + '<th style="padding:8px 12px;text-align:left;font-size:11px;color:#64748b;font-weight:700;">Season</th>'
                    + '<th style="padding:8px 12px;text-align:right;font-size:11px;color:#64748b;font-weight:700;">Amount</th>'
                    + '<th style="padding:8px 12px;text-align:center;font-size:11px;color:#64748b;font-weight:700;">Status</th>'
                    + '</tr></thead><tbody>';
                data.contributions.forEach(function(c) {
                    var sc = statusColor[c.status] || '#64748b';
                    html += '<tr style="border-top:1px solid #f1f5f9;">'
                        + '<td style="padding:9px 12px;font-weight:600;">' + c.receipt_no + '</td>'
                        + '<td style="padding:9px 12px;color:#64748b;">' + c.contribution_date + '</td>'
                        + '<td style="padding:9px 12px;color:#64748b;">' + (c.cropping_season||'—') + '</td>'
                        + '<td style="padding:9px 12px;text-align:right;font-weight:700;">&#8369;' + Number(c.amount).toLocaleString('en-PH',{minimumFractionDigits:2}) + '</td>'
                        + '<td style="padding:9px 12px;text-align:center;"><span style="padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;color:#fff;background:' + sc + ';">' + c.status + '</span></td>'
                        + '</tr>';
                });
                html += '</tbody></table></div>';
            } else {
                html += '<p style="color:#94a3b8;text-align:center;padding:20px;">No contribution records found.</p>';
            }

            html += '</div>';
            document.getElementById('fdpContent').innerHTML = html;
            document.getElementById('fdpContent').style.display = 'block';
            document.getElementById('farmerDetailPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
        }).catch(function() {
            document.getElementById('fdpLoading').style.display = 'none';
            document.getElementById('fdpContent').innerHTML = '<p style="color:#e74c3c;padding:20px;">Failed to load farmer data. Please try again.</p>';
            document.getElementById('fdpContent').style.display = 'block';
        });
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('#farmerSearch') && !e.target.closest('#searchDropdown')) {
        var dd = document.getElementById('searchDropdown');
        if (dd) { dd.innerHTML = ''; dd.style.display = 'none'; }
    }
});

// ── Registration Modal ────────────────────────────────────────
function openRegisterModal() {
    document.getElementById('farmerRegModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}
function closeRegisterModal() {
    document.getElementById('farmerRegModal').style.display = 'none';
    document.body.style.overflow = '';
}
document.getElementById('farmerRegModal').addEventListener('click', function(e) {
    if (e.target === this) closeRegisterModal();
});

// ── Step navigation ───────────────────────────────────────────
function hmGoStep2() {
    var req = ['hm_name','hm_dob','hm_contact'];
    var lbl = {hm_name:'Full Name',hm_dob:'Date of Birth',hm_contact:'Contact Number'};
    var mis = req.filter(function(id){ var el=document.getElementById(id); return !el||!el.value.trim(); });
    if (mis.length) { alert('Please fill in:\n• ' + mis.map(function(id){return lbl[id];}).join('\n• ')); return; }
    var area = document.getElementById('hm_area');
    if (!area||!area.value) { alert('Please select Irrigation Area.'); return; }

    var dob=document.getElementById('hm_dob').value;
    if(dob){ var age=Math.floor((Date.now()-new Date(dob))/(365.25*24*3600*1000)); var ageEl=document.getElementById('hm_age'); if(ageEl&&age>0) ageEl.value=age; }

    var name=document.getElementById('hm_name').value.trim()||'_______________';
    var addr=document.querySelector('#hmStep1 [name="address"]')?.value.trim()||'_______________';
    var av=area.value||'_______________';
    var months=['Enero','Pebrero','Marso','Abril','Mayo','Hunyo','Hulyo','Agosto','Setyembre','Oktubre','Nobyembre','Disyembre'];
    var t=new Date(), petsa=t.getDate()+' sang '+months[t.getMonth()]+', '+t.getFullYear();

    function s(id,v){var e=document.getElementById(id);if(e)e.textContent=v;}
    s('hm_ag_petsa',petsa); s('hm_ag_name',name); s('hm_ag_addr',addr);
    s('hm_ag_area',av+" Irrigators' Association, Inc."); s('hm_ag_area2',av);
    s('hm_ag_sig',name); s('hm_pledge_area',av);

    document.getElementById('hmStep1').style.display='none';
    document.getElementById('hmStep2').style.display='block';
    var s2n=document.getElementById('hmStep2Num'),s2l=document.getElementById('hmStep2Lbl'),ln=document.getElementById('hmStepLine');
    if(s2n){s2n.style.background='linear-gradient(135deg,#2ecc71,#16a34a)';s2n.style.color='#fff';s2n.style.boxShadow='0 3px 8px rgba(46,204,113,.35)';}
    if(s2l) s2l.style.color='#16a34a';
    if(ln)  ln.style.background='#86efac';
}
function hmGoStep1() {
    document.getElementById('hmStep1').style.display='block';
    document.getElementById('hmStep2').style.display='none';
    var s2n=document.getElementById('hmStep2Num'),s2l=document.getElementById('hmStep2Lbl'),ln=document.getElementById('hmStepLine');
    if(s2n){s2n.style.background='#e2e8f0';s2n.style.color='#94a3b8';s2n.style.boxShadow='none';}
    if(s2l) s2l.style.color='#94a3b8';
    if(ln)  ln.style.background='#e2e8f0';
}

// Area dropdown auto-updates pledge text
document.getElementById('hm_area')?.addEventListener('change', function(){
    var el=document.getElementById('hm_pledge_area'); if(el) el.textContent=this.value||'_______________';
});

// Auto-open modal if there's a validation error or success from registration
@if(session('success') || $errors->any())
document.addEventListener('DOMContentLoaded', function(){ openRegisterModal(); });
@endif

// Close modal on ESC
document.addEventListener('keydown', function(e){ if(e.key==='Escape') closeRegisterModal(); });
</script>

<style>
/* ── Search dropdown ──────────────────────────────────────── */
#searchDropdown {
    position: absolute;
    top: calc(100% + 6px);
    left: 0; right: 0;
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 12px 48px rgba(0,0,0,0.13), 0 2px 8px rgba(0,0,0,0.06);
    z-index: 999;
    overflow: hidden;
    animation: dropIn 0.18s cubic-bezier(0.22,1,0.36,1);
}
@keyframes dropIn {
    from { opacity:0; transform:translateY(-8px) scale(0.98); }
    to   { opacity:1; transform:none; }
}

/* Search result item */
.sr-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 11px 14px;
    cursor: pointer;
    border-bottom: 1px solid #f8fafc;
    transition: background 0.15s;
}
.sr-item:last-of-type { border-bottom: none; }
.sr-item:hover {
    background: linear-gradient(90deg, #f0fdf4, #f8fafc);
}
.sr-item:hover .sr-arrow { opacity: 1; transform: translateX(0); }

/* Avatar */
.sr-avatar {
    width: 38px; height: 38px; border-radius: 50%;
    color: #fff; font-size: 14px; font-weight: 800;
    display: flex; align-items: center; justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

/* Body */
.sr-body { flex: 1; min-width: 0; }
.sr-name {
    font-size: 14px; font-weight: 700; color: #1e293b;
    white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.sr-meta {
    display: flex; align-items: center; gap: 10px;
    font-size: 11px; color: #64748b; margin-top: 2px;
    flex-wrap: wrap;
}
.sr-meta i { color: #94a3b8; font-size: 10px; margin-right: 2px; }
.sr-status {
    padding: 1px 8px; border-radius: 20px;
    font-size: 10px; font-weight: 700; text-transform: capitalize;
}
.sr-status.active   { background: #dcfce7; color: #166534; }
.sr-status.inactive { background: #f1f5f9; color: #64748b; }

/* Arrow */
.sr-arrow {
    color: #cbd5e1; font-size: 11px;
    opacity: 0; transform: translateX(-4px);
    transition: opacity 0.15s, transform 0.15s;
    flex-shrink: 0;
}

/* Search input wrapper needs position:relative */
.search-input-wrap { position: relative; }
</style>

</body>
</html>