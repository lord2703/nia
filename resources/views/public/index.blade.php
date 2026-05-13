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
            <a href="#app-section" class="nav-link" onclick="smoothScroll('app-section')">Get App</a>
            <a href="{{ route('farmer.login') }}" class="nav-btn-login">
                <i class="fas fa-sign-in-alt"></i> Farmer Login
            </a>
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
                <a href="#app-section" class="btn-hero-secondary" onclick="smoothScroll('app-section')">
                    <i class="fas fa-mobile-alt"></i> Download App
                </a>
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

        <!-- Farmer Detail Panel (shown after search) -->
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
                <p>No account or password needed to view your status.</p>
            </div>
            <div class="how-card">
                <div class="how-icon blue"><i class="fas fa-file-invoice"></i></div>
                <h3>View Your History</h3>
                <p>See all your contribution records per cropping season — paid, pending, and overdue payments.</p>
            </div>
            <div class="how-card">
                <div class="how-icon orange"><i class="fas fa-bell"></i></div>
                <h3>Get Notified</h3>
                <p>Download the NIA Farmer App to receive smart push notifications for upcoming dues and overdue alerts.</p>
            </div>
            <div class="how-card">
                <div class="how-icon purple"><i class="fas fa-mobile-alt"></i></div>
                <h3>App Access</h3>
                <p>Login through the app for a personalized dashboard, receipt viewing, and seasonal summaries on the go.</p>
            </div>
        </div>
    </div>
</section>

<!-- ══════════════════════════════════════════════════════════
     APP SECTION
══════════════════════════════════════════════════════════ -->
<section class="app-section" id="app-section">
    <div class="container app-inner">
        <div class="app-content">
            <div class="app-badge"><i class="fas fa-star"></i> NIA Farmer Mobile App</div>
            <h2>Stay Updated Anywhere</h2>
            <p>Download the NIA Farmer Portal app to get smart push notifications, view digital receipts, and manage your contribution records from your smartphone.</p>
            <ul class="app-features">
                <li><i class="fas fa-bell"></i> Push notifications for overdue &amp; pending payments</li>
                <li><i class="fas fa-receipt"></i> Digital receipts &amp; payment history</li>
                <li><i class="fas fa-chart-bar"></i> Seasonal contribution summaries</li>
                <li><i class="fas fa-user-circle"></i> Personal farmer dashboard</li>
            </ul>
            <div class="app-download-btns">
                <a href="{{ route('farmer.login') }}" class="btn-download-app">
                    <i class="fas fa-sign-in-alt"></i>
                    <div>
                        <span class="btn-dl-small">Access via</span>
                        <span class="btn-dl-big">Farmer Login</span>
                    </div>
                </a>
            </div>
            <div class="app-note">
                <i class="fas fa-info-circle"></i>
                <span>Register as a farmer first. Your account will be reviewed and approved by NIA admin before you can log in.</span>
            </div>
        </div>
        <div class="app-mockup">
            <div class="phone-frame">
                <div class="phone-screen">
                    <div class="phone-topbar">
                        <div class="phone-logo-row">
                            <img src="{{ asset('images/nia-logo.png') }}" alt="NIA"
                                style="width:24px;height:24px;object-fit:contain;">
                            <span style="color:#fff;font-weight:800;font-size:13px;">NIA Portal</span>
                        </div>
                    </div>
                    <div class="phone-body">
                        <div class="phone-greeting">Hello, Farmer! 👋</div>
                        <div class="phone-card green">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <div style="font-size:11px;font-weight:700;">Total Paid</div>
                                <div style="font-size:16px;font-weight:900;">&#8369;12,500.00</div>
                            </div>
                        </div>
                        <div class="phone-card orange">
                            <i class="fas fa-clock"></i>
                            <div>
                                <div style="font-size:11px;font-weight:700;">Pending</div>
                                <div style="font-size:16px;font-weight:900;">&#8369;1,500.00</div>
                            </div>
                        </div>
                        <div class="phone-notif">
                            <i class="fas fa-bell" style="color:#d97706;"></i>
                            <span>1 payment due soon!</span>
                        </div>
                    </div>
                </div>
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
            <img src="{{ asset('images/nia-logo.png') }}" alt="NIA"
                style="width:40px;height:40px;object-fit:contain;">
            <div>
                <div class="footer-brand-name">NIA Portal</div>
                <div class="footer-brand-sub">National Irrigation Administration</div>
            </div>
        </div>
        <div class="footer-links">
            <div class="footer-col">
                <h4>Quick Links</h4>
                <a href="#search-section" onclick="smoothScroll('search-section')">Check Status</a>
                <a href="{{ route('farmer.login') }}">Farmer Login</a>
            </div>
            <div class="footer-col">
                <h4>Information</h4>
                <a href="#about-section" onclick="smoothScroll('about-section')">About</a>
                <a href="#app-section" onclick="smoothScroll('app-section')">Download App</a>
            </div>
            <div class="footer-col">
                <h4>Contact NIA</h4>
                <span><i class="fas fa-envelope"></i> info@nia.gov.ph</span>
                <span><i class="fas fa-phone"></i> (02) 8929-6071</span>
            </div>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">
            <span>&copy; {{ date('Y') }} National Irrigation Administration. All rights reserved.</span>
        </div>
    </div>
</footer>

<!-- ══════════════════════════════════════════════════════════
     RECEIPT MODAL
══════════════════════════════════════════════════════════ -->
<div class="receipt-overlay" id="receiptOverlay" onclick="if(event.target===this)closeReceipt()">
    <div class="receipt-modal" id="receiptModal"></div>
</div>

<!-- ══════════════════════════════════════════════════════════
     SCRIPTS
     FIX: PHP route URLs passed as JS vars (data bridge).
     All functions (handleSearch, loadFarmerDetail, smoothScroll,
     toggleNav, renderSearchResults, renderFarmerDetail,
     clearSearch, closeReceipt, openPublicReceipt) live in
     public/js/public.js — NO inline function definitions here.
══════════════════════════════════════════════════════════ -->
<script>
    var PUBLIC_SEARCH_URL = '{{ route('public.search') }}';
    var PUBLIC_FARMER_URL = '{{ route('public.farmer') }}';
</script>
<script src="{{ asset('js/public.js') }}"></script>

</body>
</html>