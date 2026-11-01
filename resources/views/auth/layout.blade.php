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
    <link rel="stylesheet" href="@asset('css/shared/skeleton.css')">
    <script src="@asset('js/shared/skeleton.js')"></script>
</head>
<body>

<script>Skeleton.boot('auth');</script>
<main class="auth">
    <aside class="auth-side">
        <div class="auth-side-top">
            <a href="{{ route('home') }}" class="logo-circle" aria-label="BFIA Portal homepage">
                <img src="{{ asset('images/nia-logo.png') }}" alt="">
            </a>
            <div class="brand-badge"><i class="fas fa-shield-alt" aria-hidden="true"></i> Staff Access Portal</div>
        </div>

        <div class="brand">
            <div class="brand-name">BFIA Portal</div>
            <div class="brand-sub">Barbaza Farmers Irrigators Association</div>
            <div class="auth-copy">&copy; {{ date('Y') }} Barbaza Farmers Irrigators Association. All rights reserved.</div>
        </div>
    </aside>

    <section class="auth-panel">
        <div class="auth-card">
            @yield('content')

            <div class="footer-note">
                <i class="fas fa-shield-alt" aria-hidden="true"></i>
                <span>Access is restricted to authorized BFIA staff only.</span>
            </div>
        </div>
    </section>
</main>

<script src="@asset('js/login.js')"></script>
<script src="@asset('js/shared/submit-once.js')"></script>
</body>
</html>
