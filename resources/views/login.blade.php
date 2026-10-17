@extends('auth.layout')

@section('title', 'Staff Login')

@section('content')
        <div class="sign-in-title">
            <h1>Staff Sign In</h1>
            <p>For Administrators &amp; Collectors only</p>
        </div>

        @include('auth.messages', ['field' => 'login'])

        <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
            @csrf

            <div class="fld">
                <label for="username"><i class="fas fa-user" aria-hidden="true"></i> USERNAME</label>
                <input type="text" id="username" name="username" required autocomplete="username"
                    placeholder="Enter your username" value="{{ old('username') }}">
            </div>

            <div class="fld">
                <label for="pw"><i class="fas fa-lock" aria-hidden="true"></i> PASSWORD</label>
                <div class="pw-wrap">
                    <input type="password" id="pw" name="password" required
                        autocomplete="current-password" placeholder="Enter your password">
                    <button type="button" class="pw-toggle" aria-label="Show password"><i class="fas fa-eye" aria-hidden="true"></i></button>
                </div>
            </div>

            <a href="{{ route('password.request') }}" class="aux-link">Forgot password?</a>

            <button type="submit" class="submit-btn">
                <span class="lbl"><i class="fas fa-sign-in-alt" aria-hidden="true"></i> Sign In</span>
                <span class="ldg" style="display:none;"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Signing in…</span>
            </button>
        </form>
@endsection
