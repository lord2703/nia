<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0b2418">
    <meta name="description" content="BFIA Contribution Record Management System">
    <title>BFIA Contribution Portal</title>
    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="@asset('css/fonts/inter.css')">
    <link rel="stylesheet" href="@asset('css/public.css')">
    <link rel="stylesheet" href="@asset('css/shared/skeleton.css')">
    <script src="@asset('js/shared/skeleton.js')"></script>
</head>
<body data-search-url="{{ route('public.search') }}"
      data-farmer-url="{{ route('public.farmer') }}">

<script>Skeleton.boot('home');</script>
<a href="#search-section" class="skip-link">Skip to search</a>
@include('public.partials.header')

<section class="hero-section">
    <div class="container">
        <div class="hero-content">
            <div class="hero-badge"><i class="fas fa-water" aria-hidden="true"></i> <span data-en="Barbaza Farmers Irrigators Association" data-kry="Barbaza Farmers Irrigators Association">Barbaza Farmers Irrigators Association</span></div>
            <h1 class="hero-title">
                <span data-en="Irrigation Contribution" data-kry="Kontribusyon sa Irigasyon">Irrigation Contribution</span><br>
                <span class="hero-accent" data-en="Record System" data-kry="Sistema sang Record">Record System</span>
            </h1>
            <p class="hero-desc" data-en="Easily check your water contribution status, payment history, and seasonal records. No login required — just search by your name or Farmer ID."
                data-kry="Mahapos nga tan-awon ang imo status sa kontribusyon, history sang bayad, kag mga record kada season. Wala kinahanglan mag-login — pangitaon lang ang imo ngalan ukon Farmer ID.">
                Easily check your water contribution status, payment history, and seasonal records.
                No login required — just search by your name or Farmer ID.
            </p>
            <div class="hero-cta">
                <a href="#search-section" class="btn-hero-primary" onclick="smoothScroll('search-section')">
                    <i class="fas fa-search"></i> <span data-en="Check My Status" data-kry="Tan-awa ang Akon Status">Check My Status</span>
                </a>
                <a href="{{ route('farmer.registration') }}" class="btn-hero-secondary">
                    <i class="fas fa-user-plus"></i> <span data-en="Register as Farmer" data-kry="Magpa-miembro Bilang Mangunguma">Register as Farmer</span>
                </a>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <div class="stats-band">
        <div class="stat-item">
            <span class="stat-icon"><i class="fas fa-users" aria-hidden="true"></i></span>
            <span class="stat-text">
                <span class="stat-num">{{ number_format($total_farmers) }}</span>
                <span class="stat-lbl" data-en="Active Farmers" data-kry="Aktibo nga Mangunguma">Active Farmers</span>
            </span>
        </div>
        <div class="stat-item">
            <span class="stat-icon"><i class="fas fa-coins" aria-hidden="true"></i></span>
            <span class="stat-text">
                <span class="stat-num">&#8369;{{ number_format($total_paid, 0) }}</span>
                <span class="stat-lbl" data-en="Total Collected" data-kry="Kabilugan nga Nakolekta">Total Collected</span>
            </span>
        </div>
        <div class="stat-item">
            <span class="stat-icon"><i class="fas fa-map-marker-alt" aria-hidden="true"></i></span>
            <span class="stat-text">
                <span class="stat-num">{{ $total_areas }}</span>
                <span class="stat-lbl" data-en="Irrigation Areas" data-kry="Lugar sang Irigasyon">Irrigation Areas</span>
            </span>
        </div>
        <div class="stat-item">
            <span class="stat-icon"><i class="fas fa-chart-line" aria-hidden="true"></i></span>
            <span class="stat-text">
                <span class="stat-num">{{ $collection_rate }}%</span>
                <span class="stat-lbl" data-en="Collection Rate" data-kry="Rate sang Kolekta">Collection Rate</span>
            </span>
        </div>
    </div>
</div>

<section class="search-section" id="search-section">
    <div class="container">
        <div class="section-heading">
            <h2 data-en="Check Your Contribution Status" data-kry="Tan-awa ang Imo Status sa Kontribusyon">Check Your Contribution Status</h2>
            <p data-en="Search by your name or Farmer ID to view your payment history and status."
                data-kry="Pangitaon ang imo ngalan ukon Farmer ID para makita ang history kag status sang imo bayad.">
                Search by your name or Farmer ID to view your payment history and status.
            </p>
        </div>
        @if($private_lookup)
        {{-- Private lookup (Settings → Security): Farmer ID + last 4 digits of the contact number, no name search. --}}
        <div class="search-card">
            <form class="private-lookup" onsubmit="event.preventDefault(); loadFarmerDetail(this.fid.value.trim(), this.pin.value.trim());">
                <div class="private-lookup-field">
                    <label for="lookupFid">Farmer ID</label>
                    <input type="text" id="lookupFid" name="fid" class="lookup-input" placeholder="e.g. F012" required autocomplete="off" maxlength="20">
                </div>
                <div class="private-lookup-field">
                    <label for="lookupPin" data-en="Last 4 digits of your contact number" data-kry="Katapusan nga 4 ka numero sang imo contact number">Last 4 digits of your contact number</label>
                    <input type="text" id="lookupPin" name="pin" class="lookup-input" placeholder="e.g. 4567" required inputmode="numeric" pattern="[0-9]{4}" maxlength="4" autocomplete="off">
                </div>
                <button type="submit" class="private-lookup-btn"><i class="fas fa-search" aria-hidden="true"></i> <span data-en="Check Status" data-kry="Tan-awa ang Status">Check Status</span></button>
            </form>
            <div class="search-hint">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <span data-en="Your Farmer ID is on your official receipt and membership form. Ask your collector if you don't know it."
                    data-kry="Ang imo Farmer ID ara sa imo official receipt kag membership form. Pamangkuta ang imo collector kon wala mo nahibaluan.">Your Farmer ID is on your official receipt and membership form. Ask your collector if you don't know it.</span>
            </div>
        </div>
        @else
        <div class="search-card">
            <div class="search-box-wrap" role="search">
                <div class="search-input-wrap">
                    <label for="farmerSearch" class="sr-only">Search by name or Farmer ID</label>
                    <i class="fas fa-search search-icon" aria-hidden="true"></i>
                    <input type="text" id="farmerSearch" class="search-input"
                        placeholder="Enter your name or Farmer ID (e.g. Juan Dela Cruz or F001)..."
                        data-ph-en="Enter your name or Farmer ID (e.g. Juan Dela Cruz or F001)..."
                        data-ph-kry="Isulat ang imo ngalan ukon Farmer ID (halimbawa Juan Dela Cruz ukon F001)..."
                        autocomplete="off" oninput="handleSearch(this.value)" onkeydown="searchKeydown(event)">
                    <button type="button" class="search-clear" id="searchClear" onclick="clearSearch()" hidden aria-label="Clear search"><i class="fas fa-times" aria-hidden="true"></i></button>
                    <button type="button" class="search-go" onclick="runSearch()" aria-label="Search">
                        <i class="fas fa-search" aria-hidden="true"></i> <span data-en="Search" data-kry="Pangita">Search</span>
                    </button>
                </div>
                <div class="search-results-dropdown" id="searchDropdown"></div>
            </div>
            <div class="search-hint">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <span data-en="Type at least 2 characters to search. Results show active farmers only."
                    data-kry="Mag-type sang di-magkubos sa 2 letra para mangita. Ang resulta aktibo lang nga mangunguma.">
                    Type at least 2 characters to search. Results show active farmers only.
                </span>
            </div>
        </div>
        @endif
        <!-- Farmer Detail Panel -->
        <div id="farmerDetailPanel" style="display:none;">
            <div id="fdpLoading" class="fdp-loading" role="status" style="display:none;">
                <span class="skel-sr" data-en="Loading farmer data..." data-kry="Ginakarga ang datos sang mangunguma...">Loading farmer data...</span>
                <div class="skel-stack" aria-hidden="true">
                    <span class="skel-bar" style="width:46%;height:24px"></span>
                    <span class="skel-bar" style="width:30%;height:13px"></span>
                    <span class="skel-bar" style="width:100%;height:64px"></span>
                    <span class="skel-bar" style="width:100%;height:13px"></span>
                    <span class="skel-bar" style="width:88%;height:13px"></span>
                    <span class="skel-bar" style="width:72%;height:13px"></span>
                </div>
            </div>
            <div id="fdpContent" style="display:none;"></div>
        </div>
    </div>
</section>

<section class="about-section" id="about-section">
    <div class="container">
        <div class="section-heading">
            <h2 data-en="How It Works" data-kry="Paano Ini Ginahimo">How It Works</h2>
            <p data-en="Simple, transparent, and accessible — managing your irrigation contributions has never been easier."
                data-kry="Simple, klaro, kag mahapos abuton — ang pagdumala sang imo kontribusyon sa irigasyon wala na sing mabudlay.">
                Simple, transparent, and accessible — managing your irrigation contributions has never been easier.
            </p>
        </div>
        <div class="how-grid">
            <div class="how-card">
                <div class="how-icon"><i class="fas fa-search" aria-hidden="true"></i></div>
                <h3 data-en="Search Your Name" data-kry="Pangitaon ang Imo Ngalan">Search Your Name</h3>
                <p data-en="No account or password needed to view your contribution status."
                    data-kry="Wala kinahanglan account ukon password para tan-awon ang imo status sa kontribusyon.">
                    No account or password needed to view your contribution status.
                </p>
            </div>
            <div class="how-card">
                <div class="how-icon"><i class="fas fa-file-alt" aria-hidden="true"></i></div>
                <h3 data-en="View Your Records" data-kry="Tan-awa ang Imo Records">View Your Records</h3>
                <p data-en="See your full payment history and seasonal contribution breakdown."
                    data-kry="Makita ang bug-os nga history sang bayad kag breakdown sang kontribusyon kada season.">
                    See your full payment history and seasonal contribution breakdown.
                </p>
            </div>
            <div class="how-card">
                <div class="how-icon"><i class="fas fa-bell" aria-hidden="true"></i></div>
                <h3 data-en="Stay Updated" data-kry="Manatili nga Updated">Stay Updated</h3>
                <p data-en="Know your payment status — Paid, Pending, or Overdue — at a glance."
                    data-kry="Mahibaluan dayon ang status sang imo bayad — Bayad na, Ara pa, ukon Lapaw na sa Petsa.">
                    Know your payment status — Paid, Pending, or Overdue — at a glance.
                </p>
            </div>
            <div class="how-card">
                <div class="how-icon"><i class="fas fa-user-plus" aria-hidden="true"></i></div>
                <h3 data-en="Register as Farmer" data-kry="Magpa-miembro Bilang Mangunguma">Register as Farmer</h3>
                <p data-en="Submit your membership application and get approved by BFIA admin."
                    data-kry="I-submit ang imo aplikasyon sa pagpamiembro kag hulaton ang aprubar sang BFIA admin.">
                    Submit your membership application and get approved by BFIA admin.
                </p>
            </div>
        </div>
    </div>
</section>

@include('public.partials.footer')
<script src="@asset('js/public.js')"></script>
<script src="@asset('js/shared/submit-once.js')"></script>
<script src="@asset('js/shared/keyboard.js')"></script>


</body>
</html>