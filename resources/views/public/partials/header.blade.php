{{-- Site header for the public pages (public/index, public/register); public.js runs the menu and language toggle. --}}
<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a href="{{ route('home') }}" class="header-brand">
            <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA" class="header-logo">
            <div class="header-brand-text">
                <span class="brand-main">BFIA Portal</span>
                <span class="brand-sub">Contribution Record System</span>
            </div>
        </a>
        <nav class="header-nav" id="headerNav">
            <a href="{{ route('home') }}#search-section" class="nav-link" data-en="Check Status" data-kry="Tan-awa ang Status" onclick="smoothScroll('search-section')">Check Status</a>
            <a href="{{ route('home') }}#about-section" class="nav-link" data-en="About" data-kry="Parte Sini" onclick="smoothScroll('about-section')">About</a>
            <button class="lang-toggle" id="langToggle" onclick="toggleLanguage()" type="button">
                <i class="fas fa-language" aria-hidden="true"></i> <span id="langToggleLabel">Kinaray-a</span>
            </button>
            <a href="{{ route('farmer.registration') }}" class="nav-btn-login">
                <i class="fas fa-user-plus" aria-hidden="true"></i> <span data-en="Register" data-kry="Magpa-miembro">Register</span>
            </a>
        </nav>
        <button type="button" class="hamburger" id="hamburger" aria-label="Toggle menu" aria-expanded="false" aria-controls="headerNav" onclick="toggleNav()">
            <span></span><span></span><span></span>
        </button>
    </div>
</header>
