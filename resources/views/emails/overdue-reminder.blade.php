{{-- Sent by App\Mail\OverdueReminder from the reminders:overdue command (app/Console/Commands/SendOverdueReminders.php). --}}
@extends('emails.layout', ['theme' => 'orange', 'badge' => 'Payment Reminder'])

@section('content')
    <p>Hello {{ $farmerName }},</p>
    <p>Our records show you currently have <strong>{{ $overdueCount }} overdue {{ $overdueCount === 1 ? 'contribution' : 'contributions' }}</strong> (Farmer ID: {{ $farmerId }}).</p>

    <div class="amt">
        <div class="num">&#8369;{{ number_format($overdueTotal, 2) }}</div>
        <div class="lbl">Total Amount Overdue</div>
    </div>

    @if($penaltyRate > 0)
        @php $penalty = round($overdueTotal * $penaltyRate / 100, 2); @endphp
        <div class="row"><span>Late Payment Penalty ({{ rtrim(rtrim(number_format($penaltyRate, 2), '0'), '.') }}%)</span>&#8369;{{ number_format($penalty, 2) }}</div>
        <div class="row"><span>Total Due With Penalty</span><strong>&#8369;{{ number_format($overdueTotal + $penalty, 2) }}</strong></div>
    @endif

    <p>Please settle this with your local collector or Irrigators' Association office at your earliest convenience. If you've already paid recently, please disregard this message — it may not yet be reflected in our records.</p>
@endsection
