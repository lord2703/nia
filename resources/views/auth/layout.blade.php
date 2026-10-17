{{-- Shared shell for the staff sign-in pages: login.blade.php, auth/forgot-password.blade.php and auth/reset-password.blade.php. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | BFIA Portal</title>
    <link rel="stylesheet" href="{{ asset('css/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="@asset('css/fonts/inter.css')">
    <link rel="stylesheet" href="@asset('css/login.css')">
</head>
<body>

<canvas id="particleCanvas" aria-hidden="true"></canvas>
<div class="blob b1" aria-hidden="true"></div>
<div class="blob b2" aria-hidden="true"></div>

<main class="wrap">
    <div class="card">

        {{-- Brand --}}
        <div class="brand">
            <div class="logo-wrap">
                <div class="logo-ring"></div>
                <div class="logo-circle">
                    <img src="{{ asset('images/nia-logo.png') }}" alt="BFIA logo"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'fas fa-water\' style=\'font-size:40px;color:#00c853;\'></i>'">
                </div>
            </div>
            <div class="brand-name">BFIA PORTAL</div>
            <div class="brand-sub">Barbaza Farmers Irrigators Association</div>
            <div class="brand-badge"><span class="pulse"></span> STAFF ACCESS PORTAL</div>
        </div>

        <div class="divider"></div>

        @yield('content')

        <div class="footer-note">
            <i class="fas fa-shield-alt" aria-hidden="true"></i>
            Access is restricted to authorized BFIA staff only.
        </div>

    </div>
</main>

<script src="@asset('js/login.js')"></script>
<script src="@asset('js/shared/submit-once.js')"></script>
</body>
</html>
