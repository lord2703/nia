{{-- Sent by App\Mail\MonthlyReportReady from the reports:auto-generate command (app/Console/Commands/AutoGenerateReports.php). --}}
@extends('emails.layout', ['theme' => 'green', 'badge' => 'Monthly Report'])

@section('content')
    <p>Hello,</p>
    <p>The <strong>{{ $title }}</strong> for {{ $periodFrom }} to {{ $periodTo }} has been generated. The full report is attached as a CSV file.</p>

    <div class="amt">
        <div class="num">&#8369;{{ number_format($totalCollected, 2) }}</div>
        <div class="lbl">Collected from {{ $recordCount }} paid {{ $recordCount === 1 ? 'contribution' : 'contributions' }}</div>
    </div>

    <p style="margin-top:18px;">You can turn this off under Settings → Notifications → Auto-generate Monthly Reports.</p>
@endsection
