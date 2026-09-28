{{-- Sent by App\Mail\FarmerRegistrationApproved from Admin\FarmerController::approve(). --}}
@extends('emails.layout', ['theme' => 'green', 'badge' => '✓ Registration Approved'])

@section('content')
    <p>Hello {{ $name }},</p>
    <p>Good news — your farmer membership registration has been reviewed and <strong>approved</strong> by the BFIA administrator.</p>

    <div class="row"><span>Farmer ID</span>{{ $farmerId }}</div>
    <div class="row"><span>Irrigation Area</span>{{ $area ?: '—' }}</div>

    @if($reviewNote)
        <div class="note"><strong>Note from admin:</strong><br>{{ $reviewNote }}</div>
    @endif

    <p style="margin-top:18px;">You can now check your contribution status anytime using your name or Farmer ID on the BFIA Portal — no account or login needed.</p>
@endsection
