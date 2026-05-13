@extends('layouts.farmer')
@section('title', 'My Payments')
@section('page_title', 'My Payments')
@section('back_url', route('farmer.dashboard'))

@section('content')

{{-- farmer/dashboard.blade.php --}}
<span data-page-title="Dashboard" hidden></span>

{{-- farmer/contributions.blade.php --}}
<span data-page-title="My Payments" hidden></span>

{{-- farmer/notifications.blade.php --}}
<span data-page-title="Notifications" hidden></span>

{{-- farmer/profile.blade.php --}}
<span data-page-title="My Profile" hidden></span>

<div class="page-header">
    <div class="filter-chips-row">
        @foreach(['all'=>'All','Paid'=>'✓ Paid','Pending'=>'⏳ Pending','Overdue'=>'⚠ Overdue'] as $val=>$lbl)
        <a href="{{ route('farmer.contributions.index') }}?status={{ $val }}"
           class="fchip {{ $filter===$val?'active':'' }}">{{ $lbl }}</a>
        @endforeach
    </div>
</div>

<div class="contrib-full-list">
    @if($contribs->isEmpty())
    <div class="section-card">
        <div class="empty-msg"><i class="fas fa-inbox"></i> No records found.</div>
    </div>
    @else
    <div class="section-card">
        <div class="contrib-list">
            @foreach($contribs as $c)
            @php $sl=strtolower($c->status); $ic=$c->status==='Paid'?'check':($c->status==='Overdue'?'exclamation':'clock'); @endphp
            <div class="contrib-item" onclick="openReceipt({{ json_encode($c) }})">
                <div class="contrib-left">
                    <div class="contrib-icon status-{{ $sl }}"><i class="fas fa-{{ $ic }}"></i></div>
                    <div>
                        <div class="contrib-receipt">{{ $c->receipt_no }}</div>
                        <div class="contrib-meta">
                            {{ $c->contribution_date }}
                            @if($c->cropping_season) · {{ $c->cropping_season }}@endif
                        </div>
                    </div>
                </div>
                <div class="contrib-right">
                    <div class="contrib-amount">₱{{ number_format($c->amount,2) }}</div>
                    <span class="status-chip {{ $sl }}">{{ $c->status }}</span>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
</div>
@endsection
