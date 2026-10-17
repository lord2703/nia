{{-- "Forgot password?" link on the login page; handled by Auth\PasswordResetController. --}}
@extends('auth.layout')

@section('title', 'Forgot Password')

@section('content')
        <div class="sign-in-title">
            <h1>Forgot Password</h1>
            <p>Enter the email address on your staff account and we'll send you a reset link.</p>
        </div>

        @include('auth.messages', ['field' => 'email'])

        <form method="POST" action="{{ route('password.email') }}" novalidate>
            @csrf

            <div class="fld">
                <label for="email"><i class="fas fa-envelope" aria-hidden="true"></i> EMAIL ADDRESS</label>
                <input type="email" id="email" name="email" required autocomplete="email"
                    placeholder="you@example.com" value="{{ old('email') }}">
            </div>

            <button type="submit" class="submit-btn">
                <span class="lbl"><i class="fas fa-paper-plane" aria-hidden="true"></i> Send Reset Link</span>
                <span class="ldg" style="display:none;"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Sending…</span>
            </button>
        </form>

        <a href="{{ route('login') }}" class="aux-link center">&larr; Back to sign in</a>
@endsection
