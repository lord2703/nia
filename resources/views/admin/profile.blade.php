@extends('layouts.admin')
@section('title', 'Profile')
@section('page_title', 'My Profile')

@section('content')
<link rel="stylesheet" href="@asset('css/admin/settings.css')">

@if(request('msg'))
<div id="pageToast" style="position: fixed; top: 80px; right: 24px; background: #15803d; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-check-circle"></i>
    {{ request('msg') === 'updated' ? 'Profile updated successfully.' : 'Password changed successfully.' }}
</div>
<script>(t => setTimeout(() => t?.remove(), 3000))(document.getElementById('pageToast'))</script>
@endif

@if($errors->any())
<div id="pageErrorToast" style="position: fixed; top: 80px; right: 24px; background: #b42a1d; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
</div>
<script>(t => setTimeout(() => t?.remove(), 4000))(document.getElementById('pageErrorToast'))</script>
@endif

<section class="settings-section profile-grid">
    <div class="settings-card">
        <div class="card-header">
            <div class="card-header-icon"><i class="fas fa-user-edit" aria-hidden="true"></i></div>
            <div>
                <h3 class="card-title">Profile Information</h3>
                <p class="card-subtitle">Update your name and email address</p>
            </div>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.profile.update') }}">
                @csrf
                <div class="form-row">
                    <div class="form-group">
                        <label for="pf_username">Username</label>
                        <input id="pf_username" type="text" value="{{ $user->username }}" readonly class="input-readonly">
                    </div>
                    <div class="form-group">
                        <label for="pf_full_name">Full Name *</label>
                        <input id="pf_full_name" type="text" name="full_name" value="{{ $user->full_name }}" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="pf_email">Email *</label>
                        <input id="pf_email" type="email" name="email" value="{{ $user->email }}" required>
                    </div>
                    <div class="form-group">
                        <label for="pf_role">Role</label>
                        <input id="pf_role" type="text" value="{{ ucwords(str_replace('_', ' ', $user->role)) }}" readonly class="input-readonly">
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn-save-settings"><i class="fas fa-save"></i> Update Profile</button>
                </div>
            </form>
        </div>
    </div>

    <div class="settings-card">
        <div class="card-header">
            <div class="card-header-icon red"><i class="fas fa-key" aria-hidden="true"></i></div>
            <div>
                <h3 class="card-title">Change Password</h3>
                <p class="card-subtitle">Keep your account secure with a strong password</p>
            </div>
        </div>
        <div class="card-body">
            {{-- A normal browser submit, which is what password managers look for to offer saving the new password. --}}
            <form method="POST" action="{{ route('admin.profile.password') }}" data-full-submit>
                @csrf
                <div class="form-row">
                    <div class="form-group full-width">
                        <label for="pf_current_password">Current Password *</label>
                        <input id="pf_current_password" type="password" name="current_password" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="pf_new_password">New Password *</label>
                        <input id="pf_new_password" type="password" name="new_password" required minlength="8">
                    </div>
                    <div class="form-group">
                        <label for="pf_confirm_password">Confirm New Password *</label>
                        <input id="pf_confirm_password" type="password" name="confirm_password" required minlength="8">
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn-save-settings"><i class="fas fa-key"></i> Change Password</button>
                </div>
            </form>
        </div>
    </div>
</section>
@endsection