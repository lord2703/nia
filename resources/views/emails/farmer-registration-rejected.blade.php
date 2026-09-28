{{-- Sent by App\Mail\FarmerRegistrationRejected from Admin\FarmerController::reject(). --}}
@extends('emails.layout', ['theme' => 'red', 'badge' => 'Registration Not Approved'])

@section('content')
    <p>Hello {{ $name }},</p>
    <p>Your farmer membership registration (ID: <strong>{{ $farmerId }}</strong>) was reviewed but could not be approved at this time.</p>

    @if($reviewNote)
        <div class="note"><strong>Reason:</strong><br>{{ $reviewNote }}</div>
    @endif

    <p style="margin-top:18px;">If you believe this was a mistake, or would like to correct and resubmit your application, please visit your local Irrigators' Association office or contact BFIA directly.</p>
@endsection
