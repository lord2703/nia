@extends('layouts.farmer')
@section('title', 'My Dashboard')
@section('page_title', 'Dashboard')

@section('content')
<span data-page-title="Dashboard" hidden></span>

@php
    $farmerId   = session('farmer_id');
    $farmerArea = session('farmer_area');
    $firstName  = explode(' ', session('farmer_name', 'Farmer'))[0];
    $hasOverdue = $stats->overdue_count > 0;
    $hasPending = $stats->pending_count > 0;
@endphp

{{-- ── Greeting Card ── --}}
<div class="greeting-card">
    <div class="greeting-left">
        <div class="greeting-avatar">{{ strtoupper(substr(session('farmer_name','F'),0,1)) }}</div>
        <div>
            <div class="greeting-name">Hello, {{ $firstName }}!</div>
            <div class="greeting-id">
                <i class="fas fa-id-card"></i> {{ $farmerId }}
                &nbsp;·&nbsp;
                <i class="fas fa-map-marker-alt"></i> {{ $farmerArea }}
            </div>
        </div>
    </div>
    @if($hasOverdue)
        <div class="greeting-alert overdue"><i class="fas fa-exclamation-circle"></i> {{ $stats->overdue_count }} overdue</div>
    @elseif($hasPending)
        <div class="greeting-alert pending"><i class="fas fa-clock"></i> {{ $stats->pending_count }} pending</div>
    @else
        <div class="greeting-alert good"><i class="fas fa-check-circle"></i> All paid</div>
    @endif
</div>

{{-- ── Stats Row ── --}}
<div class="stats-row">
    <div class="stat-pill green">
        <i class="fas fa-check-circle"></i>
        <div>
            <span class="stat-num">₱{{ number_format($stats->paid_amt, 0) }}</span>
            <span class="stat-lbl">Total Paid</span>
        </div>
    </div>
    <div class="stat-pill orange">
        <i class="fas fa-hourglass-half"></i>
        <div>
            <span class="stat-num">₱{{ number_format($stats->pending_amt, 0) }}</span>
            <span class="stat-lbl">Pending</span>
        </div>
    </div>
    <div class="stat-pill red">
        <i class="fas fa-exclamation-circle"></i>
        <div>
            <span class="stat-num">₱{{ number_format($stats->overdue_amt, 0) }}</span>
            <span class="stat-lbl">Overdue</span>
        </div>
    </div>
</div>

{{-- ── Alert Banner ── --}}
@if($hasOverdue)
<div class="alert-banner overdue">
    <i class="fas fa-exclamation-triangle"></i>
    <div>
        <strong>Action Required:</strong>
        You have {{ $stats->overdue_count }} overdue contribution(s) totaling
        <strong>₱{{ number_format($stats->overdue_amt, 2) }}</strong>.
        Please contact your NIA collector immediately.
    </div>
</div>
@elseif($hasPending)
<div class="alert-banner pending">
    <i class="fas fa-clock"></i>
    <div>
        You have {{ $stats->pending_count }} pending contribution(s) totaling
        <strong>₱{{ number_format($stats->pending_amt, 2) }}</strong>.
        Please settle before the due date.
    </div>
</div>
@endif

{{-- ── Quick Actions — 2 cols mobile / 4 cols desktop ── --}}
<div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:16px;" class="qa-grid">
    <a href="{{ route('farmer.contributions.index') }}" class="qa-btn green">
        <i class="fas fa-coins"></i><span>My Payments</span>
    </a>
    <a href="{{ route('farmer.notifications.index') }}" class="qa-btn orange">
        <i class="fas fa-bell"></i>
        <span>Notifications{{ $notif_count > 0 ? ' ('.$notif_count.')' : '' }}</span>
    </a>
    <a href="{{ route('farmer.profile.index') }}" class="qa-btn blue">
        <i class="fas fa-user-circle"></i><span>My Profile</span>
    </a>
    <a href="{{ route('farmer.contributions.index') }}?status=Overdue" class="qa-btn purple">
        <i class="fas fa-exclamation-triangle"></i><span>Overdue ({{ $stats->overdue_count }})</span>
    </a>
</div>

{{-- ── Desktop: 2-column layout for cards ── --}}
<div class="farmer-desktop-grid">

    {{-- Season Summary --}}
    @if($seasonal->count() > 0)
    <div class="section-card">
        <div class="section-card-title">
            <span><i class="fas fa-seedling"></i> Season Summary</span>
        </div>
        <div class="season-list">
            @foreach($seasonal as $s)
            <div class="season-item">
                <div class="season-name">{{ $s->cropping_season }}</div>
                <div class="season-bars">
                    @if($s->paid > 0)<span class="season-pill paid">✓ ₱{{ number_format($s->paid,0) }}</span>@endif
                    @if($s->pending > 0)<span class="season-pill pending">⏳ ₱{{ number_format($s->pending,0) }}</span>@endif
                    @if($s->overdue > 0)<span class="season-pill overdue">⚠ ₱{{ number_format($s->overdue,0) }}</span>@endif
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Recent Transactions --}}
    <div class="section-card">
        <div class="section-card-title">
            <span><i class="fas fa-history"></i> Recent Transactions</span>
            <a href="{{ route('farmer.contributions.index') }}" class="see-all-link">See all →</a>
        </div>
        @forelse($recent as $c)
        @php
            $sl = strtolower($c->status);
            $ic = $c->status === 'Paid' ? 'check' : ($c->status === 'Overdue' ? 'exclamation-triangle' : 'clock');
        @endphp
        <div class="contrib-item">
            <div class="ci-icon {{ $sl }}">
                <i class="fas fa-{{ $ic }}"></i>
            </div>
            <div class="ci-info">
                <div class="ci-receipt">{{ $c->receipt_no }}</div>
                <div class="ci-meta">{{ $c->contribution_date }}@if($c->cropping_season) · {{ $c->cropping_season }}@endif</div>
            </div>
            <div class="ci-right">
                <div class="ci-amount">₱{{ number_format($c->amount, 2) }}</div>
                <div class="ci-status {{ $sl }}">{{ $c->status }}</div>
            </div>
        </div>
        @empty
        <div style="padding:28px 20px;text-align:center;color:#94a3b8;font-size:13px;">
            <i class="fas fa-receipt" style="font-size:32px;opacity:0.3;display:block;margin-bottom:8px;"></i>
            No transactions yet.
        </div>
        @endforelse
    </div>

</div>{{-- /farmer-desktop-grid --}}

@endsection

@section('styles')
<style>
/* ── Mobile: 2 cols for quick actions ── */
.qa-grid { grid-template-columns: repeat(2, 1fr) !important; }

/* ── Desktop: 4 cols for quick actions ── */
@media (min-width: 900px) {
    .qa-grid { grid-template-columns: repeat(4, 1fr) !important; }
    .farmer-desktop-grid { grid-template-columns: 1fr 1fr; }
}
</style>
@endsection