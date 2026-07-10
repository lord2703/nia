@extends('layouts.admin')
@section('title', 'Profile')

@section('content')
<style>
.settings-section {
    width: 100%;
}

.section-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
    flex-wrap: wrap;
    gap: 12px;
}

.section-title {
    font-size: 26px;
    color: #0a4d8c;
    font-weight: 600;
}

.settings-card {
    background: rgba(255, 255, 255, 0.98);
    border-radius: 15px;
    padding: 0;
    margin-bottom: 20px;
    box-shadow: 0 5px 25px rgba(0, 0, 0, 0.15);
    border: 1px solid rgba(46, 204, 113, 0.3);
    overflow: hidden;
}

.card-header {
    padding: 25px 30px;
    background: linear-gradient(135deg, rgba(10, 77, 140, 0.05), rgba(46, 204, 113, 0.05));
    border-bottom: 2px solid rgba(46, 204, 113, 0.2);
}

.card-title {
    font-size: 20px;
    color: #0a4d8c;
    font-weight: 600;
    margin-bottom: 5px;
}

.card-subtitle {
    font-size: 14px;
    color: #7f8c8d;
    margin: 0;
}

.card-body {
    padding: 30px;
}

.form-row {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
    margin-bottom: 20px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full-width {
    grid-column: 1 / -1;
}

.form-group label {
    font-size: 14px;
    font-weight: 600;
    color: #2c3e50;
    margin-bottom: 8px;
}

.form-group input {
    padding: 12px 15px;
    border: 2px solid rgba(46, 204, 113, 0.2);
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    transition: all 0.3s;
    background: white;
    outline: none;
}

.form-group input:focus {
    border-color: #2ecc71;
    box-shadow: 0 0 0 4px rgba(46, 204, 113, 0.1);
}

.input-readonly {
    background: #f8f9fa !important;
    color: #7f8c8d !important;
    cursor: not-allowed;
}

.btn-save-settings {
    background: linear-gradient(135deg, #2ecc71, #3ddc84);
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 10px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
    transition: all 0.3s;
    box-shadow: 0 4px 15px rgba(46, 204, 113, 0.3);
    font-family: inherit;
}

.btn-save-settings:hover {
    transform: translateY(-2px);
}
</style>

@if(request('msg'))
<div id="pageToast" style="position: fixed; top: 80px; right: 24px; background: #27ae60; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-check-circle"></i>
    {{ request('msg') === 'updated' ? 'Profile updated successfully.' : 'Password changed successfully.' }}
</div>
<script>setTimeout(() => document.getElementById('pageToast')?.remove(), 3000)</script>
@endif

@if(request('err'))
<div id="pageToast" style="position: fixed; top: 80px; right: 24px; background: #e74c3c; color: #fff; padding: 12px 20px; border-radius: 8px; z-index: 9999; font-weight: 600; display: flex; align-items: center; gap: 8px;">
    <i class="fas fa-exclamation-circle"></i>
    {{ request('err') === 'mismatch' ? 'New passwords do not match.' : 'Current password is incorrect.' }}
</div>
<script>setTimeout(() => document.getElementById('pageToast')?.remove(), 3000)</script>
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