@extends('layouts.admin')
@section('title', 'Profile')
@section('page_title', 'My Profile')

@section('content')
<link rel="stylesheet" href="{{ asset('css/admin/settings.css') }}">

@if(request('msg'))
<div id="pageToast" style="position: fixed; top: 80px; right: 24px; background: #27ae60; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-check-circle"></i>
    {{ request('msg') === 'updated' ? 'Profile updated successfully.' : 'Password changed successfully.' }}
</div>
<script>setTimeout(() => document.getElementById('pageToast')?.remove(), 3000)</script>
@endif

@if($errors->any())
<div id="pageErrorToast" style="position: fixed; top: 80px; right: 24px; background: #e74c3c; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
</div>
<script>setTimeout(() => document.getElementById('pageErrorToast')?.remove(), 4000)</script>
@endif

<section class="settings-section">
    <div class="section-header">
        <h2 class="section-title">My Profile</h2>
    </div>

    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Profile Information</h3>
            <p class="card-subtitle">Update your name and email address</p>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.profile.update') }}">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" value="{{ $user->username }}" readonly class="input-readonly">
                    </div>
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" value="{{ $user->full_name }}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" value="{{ $user->email }}" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <input type="text" value="{{ ucwords(str_replace('_', ' ', $user->role)) }}" readonly class="input-readonly">
                    </div>
                </div>
                <div style="margin-top: 16px;">
                    <button type="submit" class="btn-save-settings"><i class="fas fa-save"></i> Update Profile</button>
                </div>
            </form>
        </div>
    </div>

    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Change Password</h3>
            <p class="card-subtitle">Keep your account secure with a strong password</p>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.profile.password') }}">
                @csrf
                <div class="form-row">
                    <div class="form-group full-width">
                        <label>Current Password *</label>
                        <input type="password" name="current_password" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>New Password *</label>
                        <input type="password" name="new_password" required minlength="8">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password *</label>
                        <input type="password" name="confirm_password" required minlength="8">
                    </div>
                </div>
                <div style="margin-top: 16px;">
                    <button type="submit" class="btn-save-settings"><i class="fas fa-key"></i> Change Password</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection