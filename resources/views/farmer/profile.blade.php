@extends('layouts.farmer')
@section('title', 'My Profile')
@section('page_title', 'My Profile')

@section('content')
<span data-page-title="My Profile" hidden></span>

{{-- Toast --}}
@if(request('msg') === 'updated')
    <div class="fp-toast success" id="fpToast"><i class="fas fa-check-circle"></i> Profile updated successfully.</div>
@elseif(request('msg') === 'pw_changed')
    <div class="fp-toast success" id="fpToast"><i class="fas fa-check-circle"></i> Password changed successfully.</div>
@elseif(request('err') === 'wrong_pw')
    <div class="fp-toast error" id="fpToast"><i class="fas fa-exclamation-circle"></i> Current password is incorrect.</div>
@elseif(request('err') === 'no_account')
    <div class="fp-toast error" id="fpToast"><i class="fas fa-exclamation-circle"></i> No portal account found.</div>
@endif

@if($farmer)

{{-- ── Profile Hero ── --}}
<div class="profile-hero">
    <div class="profile-avatar-lg">{{ strtoupper(substr($farmer->name, 0, 1)) }}</div>
    <div class="profile-hero-name">{{ $farmer->name }}</div>
    <div class="profile-hero-id"><i class="fas fa-id-card"></i> {{ $farmer->farmer_id }}</div>
    <div class="profile-hero-area"><i class="fas fa-map-marker-alt"></i> {{ $farmer->irrigation_area }}</div>
</div>

{{-- ── Two-column grid ── --}}
<div class="fp-grid">

    {{-- LEFT COLUMN: Read-only info --}}
    <div>

        {{-- Personal Info --}}
        <div class="fp-card">
            <div class="fp-card-head"><i class="fas fa-user-circle"></i> Personal Information</div>
            <div class="fp-rows">
                @php
                    $personal = [
                        'Contact'       => $farmer->contact,
                        'Email'         => $farmer->email,
                        'Date of Birth' => $farmer->date_of_birth,
                        'Civil Status'  => $farmer->civil_status,
                        'Occupation'    => $farmer->occupation,
                        'Education'     => $farmer->education,
                        'Spouse Name'   => $farmer->spouse_name,
                        'No. of Children' => $farmer->num_children,
                        'Address'       => $farmer->address,
                        'Birthplace'    => $farmer->birthplace,
                    ];
                @endphp
                @foreach($personal as $label => $value)
                <div class="fp-row">
                    <span class="fp-label">{{ $label }}</span>
                    <span class="fp-val">{{ $value ?: '—' }}</span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Farm Info --}}
        <div class="fp-card">
            <div class="fp-card-head"><i class="fas fa-seedling"></i> Farm Information</div>
            <div class="fp-rows">
                @php
                    $farm = [
                        'Farm Size'       => $farmer->farm_size ? number_format($farmer->farm_size, 2).' ha' : null,
                        'Crop Type'       => $farmer->crop_type,
                        'Tenurial Status' => $farmer->tenurial_status,
                        'Owner Name'      => $farmer->owner_name,
                        'Owner Address'   => $farmer->owner_address,
                        'Position in IA'  => $farmer->position_in_ia,
                    ];
                @endphp
                @foreach($farm as $label => $value)
                <div class="fp-row">
                    <span class="fp-label">{{ $label }}</span>
                    <span class="fp-val">{{ $value ?: '—' }}</span>
                </div>
                @endforeach
                <div class="fp-row">
                    <span class="fp-label">Status</span>
                    <span class="fp-val">
                        <span class="fp-badge {{ strtolower($farmer->status) }}">{{ $farmer->status }}</span>
                    </span>
                </div>
                <div class="fp-row">
                    <span class="fp-label">Total Paid</span>
                    <span class="fp-val" style="color:#16a34a;font-weight:800;">₱{{ number_format($farmer->total_paid, 2) }}</span>
                </div>
            </div>
        </div>

        {{-- Membership Fee --}}
        <div class="fp-card">
            <div class="fp-card-head"><i class="fas fa-receipt"></i> Membership Fee</div>
            <div class="fp-rows">
                <div class="fp-row"><span class="fp-label">Fee Paid</span><span class="fp-val">{{ $farmer->membership_fee_paid ? '₱'.number_format($farmer->membership_fee_paid,2) : '—' }}</span></div>
                <div class="fp-row"><span class="fp-label">Receipt No.</span><span class="fp-val">{{ $farmer->receipt_no ?: '—' }}</span></div>
                <div class="fp-row"><span class="fp-label">Date of Payment</span><span class="fp-val">{{ $farmer->date_of_payment ?: '—' }}</span></div>
            </div>
        </div>

    </div>

    {{-- RIGHT COLUMN: Edit forms --}}
    <div>

        {{-- Edit Contact & Personal Info --}}
        <div class="fp-card">
            <div class="fp-card-head"><i class="fas fa-edit"></i> Edit Personal Info</div>
            <form method="POST" action="{{ route('farmer.profile.update') }}">
                @csrf

                <div class="fp-form-grid">
                    {{-- Contact --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">Contact Number *</label>
                        <input type="text" name="contact" class="fp-input"
                               value="{{ old('contact', $farmer->contact) }}"
                               placeholder="09XXXXXXXXX" required>
                    </div>

                    {{-- Email --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">Email Address *</label>
                        <input type="email" name="email" class="fp-input"
                               value="{{ old('email', $farmer->email) }}"
                               placeholder="yourname@gmail.com" required>
                        <span class="fp-hint"><i class="fas fa-info-circle" style="color:#16a34a;"></i> Also used for portal login.</span>
                    </div>

                    {{-- Address --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">Address</label>
                        <input type="text" name="address" class="fp-input"
                               value="{{ old('address', $farmer->address) }}"
                               placeholder="Your complete address">
                    </div>

                    {{-- Civil Status --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">Civil Status</label>
                        <select name="civil_status" class="fp-input">
                            <option value="">— Select —</option>
                            @foreach(['Single','Married','Widowed','Separated'] as $cs)
                                <option value="{{ $cs }}" {{ old('civil_status', $farmer->civil_status) === $cs ? 'selected' : '' }}>{{ $cs }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Occupation --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">Occupation</label>
                        <input type="text" name="occupation" class="fp-input"
                               value="{{ old('occupation', $farmer->occupation) }}"
                               placeholder="e.g. Farmer">
                    </div>

                    {{-- Spouse Name --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">Spouse Name</label>
                        <input type="text" name="spouse_name" class="fp-input"
                               value="{{ old('spouse_name', $farmer->spouse_name) }}"
                               placeholder="Spouse full name">
                    </div>

                    {{-- No. of Children --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">No. of Children</label>
                        <input type="number" name="num_children" class="fp-input" min="0"
                               value="{{ old('num_children', $farmer->num_children) }}"
                               placeholder="0">
                    </div>

                    {{-- Education --}}
                    <div class="fp-form-group">
                        <label class="fp-form-label">Education</label>
                        <input type="text" name="education" class="fp-input"
                               value="{{ old('education', $farmer->education) }}"
                               placeholder="Elementary / High School / College">
                    </div>
                </div>

                <button type="submit" class="fp-btn-save" style="background:linear-gradient(135deg,#16a34a,#15803d);box-shadow:0 4px 14px rgba(22,163,74,0.3);">
                    <i class="fas fa-save"></i> Save Changes
                </button>
            </form>
        </div>

        {{-- Change Password --}}
        @if($user)
        <div class="fp-card">
            <div class="fp-card-head"><i class="fas fa-lock"></i> Change Password</div>
            <form method="POST" action="{{ route('farmer.profile.password') }}">
                @csrf
                <div class="fp-form-group">
                    <label class="fp-form-label">Current Password *</label>
                    <div class="fp-pw-wrap">
                        <input type="password" name="current_password" id="fpPw1" class="fp-input" placeholder="Current password" required>
                        <button type="button" class="fp-pw-toggle" onclick="fpTogglePw('fpPw1',this)"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <div class="fp-form-group">
                    <label class="fp-form-label">New Password *</label>
                    <div class="fp-pw-wrap">
                        <input type="password" name="new_password" id="fpPw2" class="fp-input" placeholder="Min. 8 characters" minlength="8" required>
                        <button type="button" class="fp-pw-toggle" onclick="fpTogglePw('fpPw2',this)"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <div class="fp-form-group">
                    <label class="fp-form-label">Confirm New Password *</label>
                    <div class="fp-pw-wrap">
                        <input type="password" name="new_password_confirmation" id="fpPw3" class="fp-input" placeholder="Repeat new password" minlength="8" required>
                        <button type="button" class="fp-pw-toggle" onclick="fpTogglePw('fpPw3',this)"><i class="fas fa-eye"></i></button>
                    </div>
                </div>
                <button type="submit" class="fp-btn-save" style="background:linear-gradient(135deg,#0a4d8c,#1e5fa8);box-shadow:0 4px 14px rgba(10,77,140,0.3);">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>
        @endif

    </div>
</div>{{-- /fp-grid --}}

@else
<div style="text-align:center;padding:60px 20px;color:#94a3b8;">
    <i class="fas fa-user-slash" style="font-size:48px;opacity:.3;display:block;margin-bottom:12px;"></i>
    <p>Farmer profile not found.</p>
</div>
@endif

@endsection

@section('styles')
<style>
/* ── Toast ── */
.fp-toast {
    position: fixed;
    top: 70px; right: 20px;
    z-index: 9999;
    padding: 12px 20px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.15);
    animation: fpIn 0.3s ease;
    pointer-events: none;
}
.fp-toast.success { background: #16a34a; color: #fff; }
.fp-toast.error   { background: #dc2626; color: #fff; }
@keyframes fpIn {
    from { transform: translateY(-16px); opacity: 0; }
    to   { transform: translateY(0);     opacity: 1; }
}

/* ── Profile hero override ── */
.profile-hero {
    border-radius: 14px !important;
    margin-bottom: 16px !important;
}
@media (min-width: 900px) {
    .profile-hero { margin-bottom: 20px !important; }
}

/* ── Two-column grid ── */
.fp-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 16px;
}
@media (min-width: 900px) {
    .fp-grid { grid-template-columns: 1fr 1fr; gap: 20px; }
}

/* ── Card ── */
.fp-card {
    background: #fff;
    border-radius: 14px;
    border: 1px solid #e2f0e8;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    margin-bottom: 16px;
    overflow: hidden;
}
.fp-card:last-child { margin-bottom: 0; }

.fp-card-head {
    padding: 13px 18px;
    font-size: 12px;
    font-weight: 800;
    color: #166534;
    background: #f0fdf4;
    border-bottom: 1px solid #e2f0e8;
    display: flex;
    align-items: center;
    gap: 8px;
    text-transform: uppercase;
    letter-spacing: .5px;
}

/* ── Read-only rows ── */
.fp-rows { padding: 4px 0; }
.fp-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    padding: 10px 18px;
    border-bottom: 1px solid #f0f7f2;
    gap: 12px;
    font-size: 13px;
}
.fp-row:last-child { border-bottom: none; }
.fp-label { color: #6b7280; font-weight: 600; flex-shrink: 0; font-size: 12px; }
.fp-val   { font-weight: 700; color: #1e293b; text-align: right; word-break: break-word; }

.fp-badge { padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
.fp-badge.active   { background: #dcfce7; color: #166534; }
.fp-badge.inactive { background: #f1f5f9; color: #6b7280; }

/* ── Edit form ── */
.fp-form-grid { padding: 14px 18px 0; }
.fp-form-group { margin-bottom: 14px; }

.fp-form-label {
    display: block;
    font-size: 11px;
    font-weight: 700;
    color: #374151;
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: .4px;
}

.fp-input {
    display: block;
    width: 100%;
    padding: 10px 13px;
    border: 1.5px solid #d1e8d9;
    border-radius: 9px;
    font-size: 13px;
    font-family: inherit;
    color: #1e293b;
    background: #f8fffe;
    outline: none;
    box-sizing: border-box;
    transition: border-color .2s, background .2s;
}
.fp-input:focus {
    border-color: #16a34a;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(22,163,74,0.1);
}

.fp-hint {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 4px;
}

/* ── Password toggle ── */
.fp-pw-wrap {
    position: relative;
}
.fp-pw-wrap .fp-input {
    padding-right: 44px;
}
.fp-pw-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #94a3b8;
    cursor: pointer;
    font-size: 15px;
    padding: 0;
    line-height: 1;
}
.fp-pw-toggle:hover { color: #16a34a; }

/* ── Save / submit buttons ── */
.fp-btn-save {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: calc(100% - 36px);
    margin: 4px 18px 18px;
    padding: 12px;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    font-family: inherit;
    transition: all .2s;
    box-shadow: 0 4px 14px rgba(0,0,0,0.15);
}
.fp-btn-save:hover { transform: translateY(-1px); }

/* password form groups need same padding as edit form */
.fp-card form .fp-form-group {
    padding: 0 18px;
    margin-bottom: 14px;
}
.fp-card form .fp-form-group:first-of-type { padding-top: 14px; }
</style>
@endsection

@section('scripts')
<script>
// Auto-dismiss toast
setTimeout(function() {
    var t = document.getElementById('fpToast');
    if (t) { t.style.opacity='0'; t.style.transition='opacity .4s'; setTimeout(function(){ t.remove(); },400); }
}, 3500);

// Toggle password visibility
function fpTogglePw(id, btn) {
    var inp = document.getElementById(id);
    if (!inp) return;
    inp.type = inp.type === 'text' ? 'password' : 'text';
    var i = btn.querySelector('i');
    if (i) i.className = inp.type === 'text' ? 'fas fa-eye-slash' : 'fas fa-eye';
}
</script>
@endsection