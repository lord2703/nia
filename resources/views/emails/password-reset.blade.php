{{-- Sent by App\Mail\PasswordResetLink from Auth\PasswordResetController::sendLink. --}}
@extends('emails.layout', ['theme' => 'green', 'badge' => 'Password Reset'])

@section('content')
    <p>Hello {{ $name }},</p>
    <p>Someone asked to reset the password for your BFIA Portal staff account. Click the button below to choose a new password.</p>

    <p style="text-align:center;margin:22px 0;">
        <a href="{{ $url }}" style="display:inline-block;background:#15803d;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 26px;border-radius:8px;">Reset Password</a>
    </p>

    <div class="note">This link works once and expires in {{ $minutes }} minutes. If you did not ask for a reset, ignore this email; your password stays the same.</div>

    <p style="font-size:12px;color:#456849;word-break:break-all;">If the button does not work, copy this address into your browser:<br>{{ $url }}</p>
@endsection
