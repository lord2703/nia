{{-- Sent by App\Mail\PaymentReceived from App\Observers\ContributionObserver when a contribution becomes Paid. --}}
@extends('emails.layout', ['theme' => 'green', 'badge' => '✓ Payment Received'])

@section('content')
    <p>Hello {{ $farmerName }},</p>
    <p>We've received your irrigation contribution payment. Thank you!</p>

    <div class="amt">
        <div class="num">&#8369;{{ number_format($contribution->amount, 2) }}</div>
        <div class="lbl">Amount</div>
    </div>

    <div class="row"><span>Receipt No.</span>{{ $contribution->receipt_no }}</div>
    @if($contribution->invoice_no)
        <div class="row"><span>Invoice No.</span>{{ $contribution->invoice_no }}</div>
    @endif
    <div class="row"><span>Date</span>{{ $contribution->contribution_date }}</div>
    <div class="row"><span>Payment Method</span>{{ $contribution->payment_method ?: 'Not specified' }}</div>
    @if(trim((string) $contribution->remarks) !== '')
        <div class="row"><span>Remarks</span>{{ $contribution->remarks }}</div>
    @endif

    <p style="margin-top:18px;">You can check your full contribution history anytime using your name or Farmer ID on the BFIA Portal.</p>
@endsection
