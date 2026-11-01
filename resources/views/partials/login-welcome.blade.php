{{-- Logo and welcome animation, shown once right after a correct login (LoginController::login() flashes login_welcome). --}}
@if (session('login_welcome'))
    <div class="login-welcome" id="loginWelcome" role="status">
        <div class="login-welcome-mark" id="loginWelcomeMark" aria-hidden="true">
            <span class="login-welcome-ripple"></span>
            <span class="login-welcome-logo"><img src="{{ asset('images/nia-logo.png') }}" alt=""></span>
        </div>
        <div class="login-welcome-text">
            <div class="login-welcome-hello">Welcome back,</div>
            <div class="login-welcome-name">{{ session('admin_name') }}</div>
            <div class="login-welcome-line" aria-hidden="true"></div>
        </div>
    </div>
@endif
