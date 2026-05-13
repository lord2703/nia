@extends('layouts.farmer')
@section('title', 'Notifications')
@section('page_title', 'Notifications')
@section('back_url', route('farmer.dashboard'))

@section('styles')
<style>
.notif-page-list{max-width:520px;margin:0 auto;padding:14px 16px;}
.notif-entry{background:#fff;border-radius:14px;padding:14px 16px;margin-bottom:10px;box-shadow:0 2px 8px rgba(0,0,0,.06);display:flex;gap:12px;align-items:flex-start;border-left:4px solid #e2e8f0;transition:all .2s;}
.notif-entry.unread{border-left-color:var(--green);background:#f0fdf4;}
.notif-entry.overdue_reminder{border-left-color:var(--red);}
.notif-entry.overdue_reminder.unread{background:#fff1f1;}
.notif-entry.pending_reminder{border-left-color:var(--orange);}
.notif-entry.pending_reminder.unread{background:#fffbeb;}
.notif-icon-wrap{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;}
.notif-icon-wrap.overdue_reminder,.notif-icon-wrap.rejected{background:#fee2e2;color:var(--red);}
.notif-icon-wrap.pending_reminder{background:#fef3c7;color:var(--orange);}
.notif-icon-wrap.approved,.notif-icon-wrap.info{background:#dcfce7;color:var(--green);}
.notif-icon-wrap.default{background:#f1f5f9;color:#64748b;}
.notif-body{flex:1;min-width:0;}
.notif-title{font-size:14px;font-weight:700;color:#1e293b;margin-bottom:3px;}
.notif-msg{font-size:13px;color:#64748b;line-height:1.5;}
.notif-time{font-size:11px;color:#94a3b8;margin-top:5px;display:flex;align-items:center;gap:4px;}
.notif-unread-dot{width:8px;height:8px;border-radius:50%;background:var(--green);flex-shrink:0;margin-top:4px;}
.notif-action-link{display:inline-flex;align-items:center;gap:5px;margin-top:6px;font-size:12px;font-weight:700;color:var(--green);text-decoration:none;}
.empty-notif{text-align:center;padding:48px 24px;color:#94a3b8;}
.empty-notif i{font-size:48px;opacity:.3;display:block;margin-bottom:12px;}
</style>
@endsection

@section('content')
{{-- farmer/dashboard.blade.php --}}
<span data-page-title="Dashboard" hidden></span>

{{-- farmer/contributions.blade.php --}}
<span data-page-title="My Payments" hidden></span>

{{-- farmer/notifications.blade.php --}}
<span data-page-title="Notifications" hidden></span>

{{-- farmer/profile.blade.php --}}
<span data-page-title="My Profile" hidden></span>

<div style="max-width:520px;margin:0 auto;padding:14px 16px 0;display:flex;align-items:center;justify-content:space-between;">
    <div style="font-size:14px;font-weight:700;color:#475569;">
        {{ $notifs->count() }} notification{{ $notifs->count()!==1?'s':'' }}
    </div>
</div>

<div class="notif-page-list">
    @forelse($notifs as $n)
    @php
        $type = $n->type ?? 'default';
        $icons = ['overdue_reminder'=>'exclamation-triangle','pending_reminder'=>'clock','approved'=>'check-circle','rejected'=>'times-circle','info'=>'info-circle'];
        $icon = $icons[$type] ?? 'bell';
        $isUnread = !$n->is_read;
    @endphp
    <div class="notif-entry {{ $type }} {{ $isUnread?'unread':'' }}">
        <div class="notif-icon-wrap {{ $type }}">
            <i class="fas fa-{{ $icon }}"></i>
        </div>
        <div class="notif-body">
            <div class="notif-title">{{ $n->title }}</div>
            <div class="notif-msg">{{ $n->message }}</div>
            @if($n->link)
            <a href="{{ $n->link }}" class="notif-action-link"><i class="fas fa-arrow-right"></i> View details</a>
            @endif
            <div class="notif-time"><i class="fas fa-clock"></i> {{ date('M d, Y g:i A', strtotime($n->created_at)) }}</div>
        </div>
        @if($isUnread)<div class="notif-unread-dot"></div>@endif
    </div>
    @empty
    <div class="empty-notif">
        <i class="fas fa-bell-slash"></i>
        <p>No notifications yet.<br>You'll be alerted about overdue or pending contributions here.</p>
    </div>
    @endforelse
</div>
@endsection
