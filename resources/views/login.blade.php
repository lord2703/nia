<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login | BFIA Portal</title>
    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fonts/inter.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>

<canvas id="particleCanvas"></canvas>
<div class="blob b1"></div>
<div class="blob b2"></div>

<div class="wrap">
    <div class="card">

        {{-- Brand --}}
        <div class="brand">
            <div class="logo-wrap">
                <div class="logo-ring"></div>
                <div class="logo-circle">
                    <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'fas fa-water\' style=\'font-size:40px;color:#00c853;\'></i>'">
                </div>
            </div>
            <div class="brand-name">BFIA PORTAL</div>
            <div class="brand-sub">Barbaza Farmers Irrigators Association</div>
            <div class="brand-badge"><span class="pulse"></span> STAFF ACCESS PORTAL</div>
        </div>

        <div class="divider"></div>

        {{-- Form --}}
        <div class="sign-in-title">
            <h2>Staff Sign In</h2>
            <p>For Administrators &amp; Collectors only</p>
        </div>

        @if($errors->has('login'))
        <div class="err-box">
            <i class="fas fa-exclamation-circle"></i>
            {{ $errors->first('login') }}
            <button onclick="this.parentElement.remove()" type="button"><i class="fas fa-times"></i></button>
        </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
            @csrf

            <div class="fld">
                <label for="username"><i class="fas fa-user"></i> USERNAME</label>
                <input type="text" id="username" name="username" required autocomplete="username"
                    placeholder="Enter your username" value="{{ old('username') }}">
            </div>

            <div class="fld">
                <label for="pw"><i class="fas fa-lock"></i> PASSWORD</label>
                <div class="pw-wrap">
                    <input type="password" id="pw" name="password" required
                        autocomplete="current-password" placeholder="Enter your password">
                    <button type="button" id="pwBtn"><i class="fas fa-eye" id="pwIco"></i></button>
                </div>
            </div>

            <button type="submit" class="submit-btn" id="submitBtn">
                <span class="lbl"><i class="fas fa-sign-in-alt"></i> Sign In</span>
                <span class="ldg" style="display:none;"><i class="fas fa-spinner fa-spin"></i> Signing in…</span>
            </button>
        </form>

        <div class="footer-note">
            <i class="fas fa-shield-alt"></i>
            Access is restricted to authorized BFIA staff only.
        </div>

    </div>
</div>


<script src="{{ asset('js/login.js') }}"></script>
</body>
</html>