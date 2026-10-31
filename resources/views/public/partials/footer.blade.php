{{-- Site footer for the public pages (public/index, public/register). --}}
<footer class="ftr-main">
    <div class="container ftr-grid">

        <div class="ftr-brand">
            <div class="ftr-brand-row">
                <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA" class="ftr-logo">
                <div>
                    <div class="ftr-brand-name">BFIA Portal</div>
                    <div class="ftr-brand-sub">Barbaza Farmers Irrigators Association</div>
                </div>
            </div>
            <p class="ftr-desc" data-en="A transparent, self-service portal for irrigators to check contribution status, review payment history, and register for membership — no login required."
                data-kry="Isa ka klaro kag self-service nga portal para sa mga mangunguma nga tan-awon ang status sang kontribusyon, i-review ang history sang bayad, kag magpa-miembro — wala kinahanglan mag-login.">
                A transparent, self-service portal for irrigators to check contribution
                status, review payment history, and register for membership — no login required.
            </p>
        </div>

        <div class="ftr-col">
            <div class="ftr-col-title" data-en="Quick Links" data-kry="Dalikyat nga Links">Quick Links</div>
            <a href="{{ route('home') }}#search-section" data-en="Check Status" data-kry="Tan-awa ang Status" onclick="smoothScroll('search-section')">Check Status</a>
            <a href="{{ route('home') }}#about-section" data-en="How It Works" data-kry="Paano Ini Ginahimo" onclick="smoothScroll('about-section')">How It Works</a>
            <a href="{{ route('farmer.registration') }}" data-en="Register as Farmer" data-kry="Magpa-miembro Bilang Mangunguma">Register as Farmer</a>
            <a href="{{ route('privacy') }}" data-en="Privacy Notice &amp; Terms" data-kry="Pahibalo sa Privacy kag Termino">Privacy Notice &amp; Terms</a>
        </div>

        <div class="ftr-col">
            <div class="ftr-col-title" data-en="For Staff" data-kry="Para sa Staff">For Staff</div>
            <a href="{{ route('login') }}" data-en="Staff Login" data-kry="Login sang Staff">Staff Login</a>
            <span class="ftr-note"><i class="fas fa-lock"></i> <span data-en="Admin &amp; Collector access only" data-kry="Admin kag Collector lang">Admin &amp; Collector access only</span></span>
        </div>

    </div>

    <div class="ftr-bottom">
        <div class="container ftr-bottom-inner">
            <span data-en="&copy; {{ date('Y') }} Barbaza Farmers Irrigators Association. All rights reserved."
                data-kry="&copy; {{ date('Y') }} Barbaza Farmers Irrigators Association. Tanan nga kinamatarung ginatipigan.">&copy; {{ date('Y') }} Barbaza Farmers Irrigators Association. All rights reserved.</span>
            <span class="ftr-bottom-tag"><i class="fas fa-water"></i> <span data-en="Serving irrigators since 1963" data-kry="Nagaalagad sa mga mangunguma sadtong 1963">Serving irrigators since 1963</span></span>
        </div>
    </div>
</footer>
