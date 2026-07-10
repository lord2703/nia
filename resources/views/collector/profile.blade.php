@extends('layouts.collector')
@section('title', 'My Profile')
@section('page_title', 'My Profile')

@section('styles')
<link rel="stylesheet" href="{{ asset('css/collector/profile.css') }}">
@endsection

@section('content')

@if(request('msg'))
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#16a34a;color:#fff;padding:12px 20px;border-radius:10px;z-index:9999;font-weight:700;display:flex;align-items:center;gap:8px;box-shadow:0 4px 20px rgba(22,163,74,0.3);">
    <i class="fas fa-check-circle"></i>
    {{ request('msg') === 'profile_updated' ? 'Profile updated successfully.' : 'Password changed successfully.' }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),3000)</script>
@endif

@if($errors->any())
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#dc2626;color:#fff;padding:12px 20px;border-radius:10px;z-index:9999;font-weight:700;display:flex;align-items:center;gap:8px;">
    <i class="fas fa-exclamation-circle"></i>
    {{ $errors->first() }}
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(),4000)</script>
@endif

{{-- ── Stats row ── --}}
<div class="stats-grid" style="margin-bottom:22px;">
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Collected</div>
            <div class="stat-value">&#8369;{{ number_format($total_collected, 0) }}</div>
            <div class="stat-sub"><i class="fas fa-coins"></i> All time</div>
        </div>
        <div class="stat-icon green"><i class="fas fa-coins"></i></div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">This Month</div>
            <div class="stat-value">&#8369;{{ number_format($month_collected, 0) }}</div>
            <div class="stat-sub"><i class="fas fa-calendar-check"></i> {{ now()->format('M Y') }}</div>
        </div>
        <div class="stat-icon blue"><i class="fas fa-calendar-check"></i></div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Farmers</div>
            <div class="stat-value">{{ $total_farmers }}</div>
            <div class="stat-sub"><i class="fas fa-users"></i> Registered</div>
        </div>
        <div class="stat-icon purple"><i class="fas fa-users"></i></div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Pending</div>
            <div class="stat-value">{{ $pending_count }}</div>
            <div class="stat-sub"><i class="fas fa-hourglass-half"></i> Unpaid</div>
        </div>
        <div class="stat-icon orange"><i class="fas fa-hourglass-half"></i></div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Overdue</div>
            <div class="stat-value">{{ $overdue_count }}</div>
            <div class="stat-sub"><i class="fas fa-exclamation-circle"></i> Needs follow-up</div>
        </div>
        <div class="stat-icon" style="background:#fff1f2;color:#be123c;"><i class="fas fa-exclamation-circle"></i></div>
    </div>
    <div class="stat-card">
        <div>
            <div class="stat-label">Total Records</div>
            <div class="stat-value">{{ $total_records }}</div>
            <div class="stat-sub"><i class="fas fa-database"></i> Contributions</div>
        </div>
        <div class="stat-icon green"><i class="fas fa-database"></i></div>
    </div>
</div>

{{-- ── Profile Layout ── --}}
<div class="profile-layout">

    {{-- Left: Profile Card --}}
    <div>
        <div class="profile-card">
            <div class="profile-card-header">
                <div class="profile-avatar-wrap">
                    <div class="profile-avatar">
                        {{ strtoupper(substr($user->full_name, 0, 1)) }}
                    </div>
                    <div class="avatar-badge"><i class="fas fa-check"></i></div>
                </div>
                <div class="profile-name">{{ $user->full_name }}</div>
                {{-- FIX: "@{{ $user->username }}" was Blade's literal-output escape
                     syntax, so it printed the raw text "{{ $user->username }}"
                     instead of the actual value. Concatenating the @ in PHP
                     instead avoids Blade parsing it as an escape directive. --}}
                <div class="profile-username">{{ '@'.$user->username }}</div>
                <div class="profile-role-badge"><i class="fas fa-user-tie"></i> Collector</div>
            </div>
            <div class="profile-card-body">
                <div class="info-row">
                    <div class="info-icon"><i class="fas fa-user"></i></div>
                    <div>
                        <div class="info-label">Username</div>
                        <div class="info-value">{{ $user->username }}</div>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-icon"><i class="fas fa-envelope"></i></div>
                    <div>
                        <div class="info-label">Email</div>
                        <div class="info-value">{{ $user->email }}</div>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-icon"><i class="fas fa-shield-alt"></i></div>
                    <div>
                        <div class="info-label">Role</div>
                        <div class="info-value">Collector</div>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-icon"><i class="fas fa-circle"></i></div>
                    <div>
                        <div class="info-label">Status</div>
                        <div class="info-value">
                            <span class="status-badge status-{{ $user->status }}">
                                {{ ucfirst($user->status) }}
                            </span>
                        </div>
                    </div>
                </div>
                <div class="info-row">
                    <div class="info-icon"><i class="fas fa-clock"></i></div>
                    <div>
                        <div class="info-label">Last Login</div>
                        <div class="info-value">
                            {{ $user->last_login ? date('M d, Y h:i A', strtotime($user->last_login)) : 'Never' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Right: Forms + Activity --}}
    <div>

        {{-- Profile Info Form --}}
        <div class="section-card">
            <div class="card-header">
                <div class="card-header-left">
                    <div class="card-header-icon"><i class="fas fa-user-edit"></i></div>
                    <div>
                        <div class="card-title">Profile Information</div>
                        <div class="card-subtitle">Update your name and email address</div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('collector.profile.update') }}">
                    @csrf
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label" for="pf_username">Username</label>
                            <input type="text" id="pf_username" class="form-input" value="{{ $user->username }}" readonly autocomplete="username">
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="pf_full_name">Full Name</label>
                            <input type="text" id="pf_full_name" name="full_name" class="form-input" value="{{ $user->full_name }}" required autocomplete="name">
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="pf_email">Email</label>
                            <input type="email" id="pf_email" name="email" class="form-input" value="{{ $user->email }}" required autocomplete="email">
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="pf_role">Role</label>
                            <input type="text" id="pf_role" class="form-input" value="Collector" readonly autocomplete="off">
                        </div>
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn-submit">
                            <i class="fas fa-save"></i> Update Profile
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Change Password --}}
        <div class="section-card">
            <div class="card-header">
                <div class="card-header-left">
                    <div class="card-header-icon red"><i class="fas fa-key"></i></div>
                    <div>
                        <div class="card-title">Change Password</div>
                        <div class="card-subtitle">Keep your account secure with a strong password</div>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('collector.profile.password') }}">
                    @csrf
                    <div class="form-grid col-1">
                        <div class="form-group">
                            <label class="form-label required" for="pf_current_password">Current Password</label>
                            <input type="password" id="pf_current_password" name="current_password" class="form-input" required autocomplete="current-password">
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label required" for="pf_new_password">New Password</label>
                            <input type="password" id="pf_new_password" name="new_password" class="form-input" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="form-group">
                            <label class="form-label required" for="pf_confirm_password">Confirm New Password</label>
                            <input type="password" id="pf_confirm_password" name="confirm_password" class="form-input" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="form-footer">
                        <button type="submit" class="btn-submit btn-danger-submit">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Login History --}}
        @if($logs->count() > 0)
        <div class="section-card">
            <div class="card-header">
                <div class="card-header-left">
                    <div class="card-header-icon"><i class="fas fa-history"></i></div>
                    <div>
                        <div class="card-title">Recent Login History</div>
                        <div class="card-subtitle">Last {{ $logs->count() }} sessions</div>
                    </div>
                </div>
            </div>
            <div class="activity-list">
                @foreach($logs as $log)
                @php
                    $isLogout  = str_contains($log->username, '[LOGOUT]');
                    $isSuccess = $log->login_status === 'success';
                    $iconClass = $isLogout ? 'logout' : ($isSuccess ? 'success' : 'fail');
                    $icon      = $isLogout ? 'fa-sign-out-alt' : ($isSuccess ? 'fa-sign-in-alt' : 'fa-times-circle');
                    $badge     = $isLogout ? 'badge-logout' : ($isSuccess ? 'badge-success' : 'badge-fail');
                    $label     = $isLogout ? 'Logout' : ($isSuccess ? 'Login' : 'Failed');
                @endphp
                <div class="activity-item">
                    <div class="activity-icon {{ $iconClass }}">
                        <i class="fas {{ $icon }}"></i>
                    </div>
                    <div class="activity-detail">
                        <div class="activity-action">{{ $isLogout ? 'Signed out' : ($isSuccess ? 'Signed in' : 'Failed login attempt') }}</div>
                        <div class="activity-time">{{ date('M d, Y h:i A', strtotime($log->login_time)) }}</div>
                    </div>
                    <span class="activity-badge {{ $badge }}">{{ $label }}</span>
                </div>
                @endforeach
            </div>
        </div>
        @endif

    </div>
</div>

@endsection