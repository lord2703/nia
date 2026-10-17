{{-- Sent by App\Mail\ErrorAlertMail (App\Support\ErrorAlert) to ERROR_ALERT_EMAIL. --}}
@extends('emails.layout', ['theme' => 'red', 'badge' => 'Error Alert'])

@section('content')
    <p>The BFIA Portal hit an unexpected error at {{ \App\Helpers\DateHelper::now()->format('M d, Y g:i A') }}.</p>
    <div class="row"><span>Error</span>{{ $errorClass }}</div>
    <div class="row"><span>Message</span>{{ $errorMessage ?: '(none)' }}</div>
    <div class="row"><span>Location</span>{{ $location }}</div>
    <div class="row"><span>Request</span>{{ $where }}</div>
    <div class="note">The full details are in storage/logs/laravel-{{ now()->format('Y-m-d') }}.log on the server. If this error happens again in the next 30 minutes, no further email will be sent.</div>
@endsection
