{{-- Opened from the link in emails/password-reset.blade.php; handled by Auth\PasswordResetController. --}}
@extends('auth.layout')

@section('title', 'Reset Password')

@section('content')
        <div class="sign-in-title">
            <h1>Set a New Password</h1>
            <p>Account: <strong>{{ $username }}</strong></p>
        </div>

        @include('auth.messages', ['field' => 'password'])

        <form method="POST" action="{{ route('password.update') }}" novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="fld">
                <label for="password"><i class="fas fa-lock" aria-hidden="true"></i> NEW PASSWORD</label>
                <div class="pw-wrap">
                    <input type="password" id="password" name="password" required minlength="8"
                        autocomplete="new-password" placeholder="At least 8 characters" aria-describedby="pwHint">
                    <button type="button" class="pw-toggle" aria-label="Show password"><i class="fas fa-eye" aria-hidden="true"></i></button>
                </div>
                <span class="hint" id="pwHint">Use at least 8 characters.</span>
            </div>

            <div class="fld">
                <label for="password_confirmation"><i class="fas fa-lock" aria-hidden="true"></i> CONFIRM PASSWORD</label>
                <div class="pw-wrap">
                    <input type="password" id="password_confirmation" name="password_confirmation" required
                        autocomplete="new-password" placeholder="Type it again">
                    <button type="button" class="pw-toggle" aria-label="Show password"><i class="fas fa-eye" aria-hidden="true"></i></button>
                </div>
            </div>

            <button type="submit" class="submit-btn">
                <span class="lbl"><i class="fas fa-key" aria-hidden="true"></i> Save New Password</span>
                <span class="ldg" style="display:none;"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> Saving…</span>
            </button>
        </form>

        <a href="{{ route('login') }}" class="aux-link center">&larr; Back to sign in</a>
@endsection
