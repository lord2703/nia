<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login | NIA Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
    <style>
        .bg-base {
            background-image: url('https://images.unsplash.com/photo-1500382017468-9049fed747ef?w=1920&q=80') !important;
        }

        /* Page loader shown only on successful login */
        #pageLoader {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: linear-gradient(135deg, #052e16, #0a3850, #041e0f);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 24px;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
        }

        #pageLoader.show {
            opacity: 1;
            pointer-events: all;
        }

        .loader-logo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #fff;
            border: 3px solid rgba(0, 200, 83, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 40px rgba(0, 200, 83, 0.4);
            animation: loaderPulse 1.5s ease-in-out infinite;
        }

        .loader-logo img {
            width: 50px;
            height: 50px;
            object-fit: contain;
        }

        @keyframes loaderPulse {
            0%, 100% { box-shadow: 0 0 40px rgba(0, 200, 83, 0.4); }
            50%       { box-shadow: 0 0 70px rgba(0, 200, 83, 0.8); }
        }

        .loader-text {
            color: #69f0ae;
            font-family: 'Inter', sans-serif;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 1px;
            animation: fadeInOut 1.5s ease-in-out infinite;
        }

        @keyframes fadeInOut {
            0%, 100% { opacity: 0.4; }
            50%       { opacity: 1; }
        }

        .loader-bar-wrap {
            width: 200px;
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 99px;
            overflow: hidden;
        }

        .loader-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #00c853, #40c4ff);
            border-radius: 99px;
            animation: loadBar 1.2s ease forwards;
        }

        @keyframes loadBar {
            to { width: 100%; }
        }
    </style>
</head>
<body>

{{-- Full page loader, only shown on successful login --}}
<div id="pageLoader">
    <div class="loader-logo">
        <img src="{{ asset('images/nia-logo.png') }}" alt="NIA"
             onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'fas fa-water\' style=\'font-size:32px;color:#00c853;\'></i>'">
    </div>
    <div class="loader-text">Signing you in...</div>
    <div class="loader-bar-wrap">
        <div class="loader-bar"></div>
    </div>
</div>

<div class="bg-base"></div>
<div class="bg-overlay"></div>
<canvas id="particleCanvas" class="particle-canvas"></canvas>
<div class="blob blob1"></div>
<div class="blob blob2"></div>
<div class="blob blob3"></div>

<div class="login-scene">
    <div class="login-card">

        {{-- Left branding panel --}}
        <div class="card-left">
            <div class="brand-block">
                <div class="logo-wrap">
                    <div class="logo-ring-outer"></div>
                    <div class="logo-ring-inner">
                        <img src="{{ asset('images/nia-logo.png') }}" alt="NIA Logo"
                             onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'fas fa-water\' style=\'font-size:48px;color:#00c853;\'></i>'">
                    </div>
                </div>
                <div class="brand-name">NIA PORTAL</div>
                <div class="brand-tagline">National Irrigation Administration</div>
                <div class="brand-badge">
                    <span class="badge-pulse"></span>
                    STAFF ACCESS PORTAL
                </div>
            </div>

            <div class="info-pills">
                <div class="info-pill">
                    <i class="fas fa-shield-alt"></i>
                    <span>Admins &amp; Collectors Only</span>
                </div>
                <div class="info-pill">
                    <i class="fas fa-lock"></i>
                    <span>Encrypted Sessions</span>
                </div>
                <div class="info-pill">
                    <i class="fas fa-chart-line"></i>
                    <span>Activity Logging</span>
                </div>
            </div>

            <div class="contact-line">
                <i class="fas fa-phone-alt"></i>
                Emergency Hotline: (02) 8929-6071
            </div>
        </div>

        {{-- Right form panel --}}
        <div class="card-right">
            <div class="form-header">
                <h2>Staff Sign In</h2>
                <p>For Administrators &amp; Collectors only</p>
            </div>

            @if($errors->has('login'))
            <div class="alert-error" id="errorAlert">
                <i class="fas fa-exclamation-circle"></i>
                <span>{{ $errors->first('login') }}</span>
                <button class="alert-close" onclick="this.parentElement.remove()" type="button">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
                @csrf

                <div class="field-group">
                    <label class="field-label">Username</label>
                    <div class="field-wrap">
                        <span class="field-icon"><i class="fas fa-user"></i></span>
                        <input class="field-input"
                               type="text"
                               name="username"
                               id="username"
                               placeholder="Enter your username"
                               value="{{ old('username') }}"
                               autocomplete="username"
                               autofocus>
                    </div>
                </div>

                <div class="field-group">
                    <label class="field-label">Password</label>
                    <div class="field-wrap">
                        <span class="field-icon"><i class="fas fa-lock"></i></span>
                        <input class="field-input"
                               type="password"
                               name="password"
                               id="password"
                               placeholder="Enter your password"
                               autocomplete="current-password">
                        <button class="toggle-pw" type="button" id="togglePw" aria-label="Show or hide password">
                            <i class="fas fa-eye" id="togglePwIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login" id="btnLogin">
                    <span class="btn-label" id="btnLabel">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </span>
                    <span class="btn-loading" id="btnLoading" style="display:none;">
                        <i class="fas fa-circle-notch fa-spin"></i> Verifying...
                    </span>
                </button>
            </form>

            <div class="form-footer">
                <i class="fas fa-info-circle"></i>
                Access is restricted to authorized NIA staff only.
            </div>
        </div>

    </div>
</div>

<script src="{{ asset('js/login.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Password show/hide toggle
    const toggleBtn  = document.getElementById('togglePw');
    const pwInput    = document.getElementById('password');
    const toggleIcon = document.getElementById('togglePwIcon');

    if (toggleBtn && pwInput) {
        toggleBtn.addEventListener('click', function () {
            const isVisible = pwInput.type === 'text';
            pwInput.type    = isVisible ? 'password' : 'text';
            toggleIcon.className = isVisible ? 'fas fa-eye' : 'fas fa-eye-slash';
        });
    }

    // On form submit — show loader only when both fields are filled
    const form       = document.getElementById('loginForm');
    const btnLogin   = document.getElementById('btnLogin');
    const btnLabel   = document.getElementById('btnLabel');
    const btnLoading = document.getElementById('btnLoading');
    const loader     = document.getElementById('pageLoader');

    if (form) {
        form.addEventListener('submit', function () {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value.trim();

            // If fields are empty, let the server handle validation — no loader
            if (!username || !password) return;

            // Show button spinner immediately
            btnLabel.style.display   = 'none';
            btnLoading.style.display = 'flex';
            btnLogin.disabled        = true;

            // Show full page loader after a short delay so it feels natural
            setTimeout(function () {
                loader.classList.add('show');
            }, 300);

            // Note: if Laravel returns a login error, the page reloads
            // and the loader disappears automatically — no extra logic needed
        });
    }

});
</script>

</body>
</html>