@extends('layouts.admin')
@section('title','Settings')
@section('page_title','Settings')

@section('content')
@php
    // key => label, icon. The tab named by ?tab= opens; settingsShowTab() in settings.js switches between them.
    $settingsTabs = [
        'organisation'  => ['Organisation', 'fa-building'],
        'contributions' => ['Contributions', 'fa-coins'],
        'areas'         => ['Irrigation Areas', 'fa-water'],
        'security'      => ['Security', 'fa-shield-alt'],
        'notifications' => ['Notifications', 'fa-bell'],
        'appearance'    => ['Appearance', 'fa-palette'],
        'backups'       => ['Backups', 'fa-database'],
    ];
    // Save Changes saves these tabs; the others apply at once or have their own buttons.
    $savedTabs = ['organisation', 'contributions', 'security', 'notifications'];
    $requestedTab = request('tab');
    $activeTab = is_string($requestedTab) && isset($settingsTabs[$requestedTab]) ? $requestedTab : 'organisation';
@endphp
<link rel="stylesheet" href="@asset('css/admin/settings.css')">

{{-- Endpoints read by getSettingsConfig() in settings.js. --}}
<div id="settingsConfig" style="display:none;"
     data-save-url="{{ route('admin.settings.save') }}"
     data-areas-get-url="{{ route('admin.settings.areas.get') }}"
     data-areas-add-url="{{ route('admin.settings.areas.add') }}"
     data-areas-delete-url="{{ route('admin.settings.areas.delete') }}"
     data-areas-toggle-url="{{ route('admin.settings.areas.toggle') }}"
     data-gcash-qr-upload-url="{{ route('admin.settings.gcashQr.upload') }}"
     data-gcash-qr-remove-url="{{ route('admin.settings.gcashQr.remove') }}"
     data-csrf="{{ csrf_token() }}"></div>

{{-- Filled by showSettingsToast() in settings.js. --}}
<div id="settingsToast">
    <i id="settingsToastIcon" class="fas fa-check-circle"></i>
    <span id="settingsToastMsg"></span>
</div>

<section class="settings-section">
    <div class="section-header">
        <div class="settings-impact">
            <div class="impact-pill green"><i class="fas fa-coins"></i> FY{{ $fiscal_year }} Collected: &#8369;{{ number_format($annual_collected,2) }}</div>
            <a href="{{ route('admin.contributions.index') }}" style="text-decoration:none;">
                <div class="impact-pill {{ $delinquent_count>0?'red':'green' }}">
                    <i class="fas fa-exclamation-circle"></i> {{ $delinquent_count }} farmer(s) below expected rate (&#8369;{{ number_format($default_rate,2) }}/ha)
                </div>
            </a>
            <a href="{{ route('admin.contributions.index', ['status' => 'Pending']) }}" style="text-decoration:none;">
                <div class="impact-pill {{ $overdue_grace_count>0?'orange':'green' }}">
                    <i class="fas fa-clock"></i> {{ $overdue_grace_count }} pending past {{ $grace_period }}-day grace period
                </div>
            </a>
        </div>
        {{-- saveSettings() posts the fields of the $savedTabs tabs to SettingController::save(). --}}
        <button type="button" class="btn-save-settings {{ in_array($activeTab, $savedTabs) ? '' : 'is-unused' }}" id="btnSaveSettings" data-tabs="{{ implode(',', $savedTabs) }}" onclick="saveSettings()">
            <i class="fas fa-save"></i> Save Changes
        </button>
    </div>

    <div class="settings-tabs" role="tablist" aria-label="Settings sections" onkeydown="settingsTabKey(event)">
        @foreach($settingsTabs as $key => [$label, $icon])
            <button type="button" role="tab" class="settings-tab {{ $activeTab === $key ? 'active' : '' }}" id="settingsTab-{{ $key }}"
                    aria-controls="settingsPane-{{ $key }}" aria-selected="{{ $activeTab === $key ? 'true' : 'false' }}" tabindex="{{ $activeTab === $key ? '0' : '-1' }}"
                    onclick="settingsShowTab('{{ $key }}')">
                <i class="fas {{ $icon }}" aria-hidden="true"></i> {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="settings-pane" id="settingsPane-organisation" role="tabpanel" aria-labelledby="settingsTab-organisation" tabindex="0" @if($activeTab !== 'organisation') hidden @endif>
    {{-- Organisation Details --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Organisation Details</h3>
            <p class="card-subtitle">Shown on reports and printed documents</p>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label for="s_org_name">Organisation Name</label>
                    <input type="text" id="s_org_name" value="{{ $settings['site_name']??'' }}">
                </div>
                <div class="form-group">
                    <label for="s_org_code">Organisation Code</label>
                    <input type="text" id="s_org_code" value="BFIA-001" readonly class="input-readonly">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="s_contact_email">Contact Email</label>
                    <input type="email" id="s_contact_email" value="{{ $settings['site_email']??'' }}">
                </div>
                <div class="form-group">
                    <label for="s_contact_phone">Contact Phone / Hotline</label>
                    <input type="tel" id="s_contact_phone" value="{{ $settings['hotline']??'' }}">
                </div>
            </div>
            {{-- Shown in the contact section of the public Privacy Notice (/privacy). --}}
            <div class="form-row">
                <div class="form-group">
                    <label for="s_dpo_name">Data Protection Officer</label>
                    <input type="text" id="s_dpo_name" maxlength="100" placeholder="Name of the person handling privacy requests" value="{{ $settings['dpo_name']??'' }}">
                </div>
                <div class="form-group">
                    <label for="s_dpo_email">Data Protection Officer Email</label>
                    <input type="email" id="s_dpo_email" maxlength="100" placeholder="Uses the Contact Email if blank" value="{{ $settings['dpo_email']??'' }}">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="s_data_location">Data Storage Location</label>
                    <input type="text" id="s_data_location" maxlength="100" placeholder="Hosting region, e.g. Singapore" value="{{ $settings['data_location']??'' }}">
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="settings-pane" id="settingsPane-contributions" role="tabpanel" aria-labelledby="settingsTab-contributions" tabindex="0" @if($activeTab !== 'contributions') hidden @endif>
    {{-- Contribution Settings --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Contribution Settings <span class="live-tag">LIVE</span></h3>
            <p class="card-subtitle">Used by dashboard, reports, and delinquency calculations</p>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label for="s_default_rate">Default Rate (₱/ha) *</label>
                    <input type="number" id="s_default_rate" step="0.01" min="0" required value="{{ $settings['default_rate']??'1500' }}">
                    <p class="setting-hint">{{ $delinquent_count }} farmer(s) below target.</p>
                </div>
                <div class="form-group">
                    <label for="s_grace_period">Grace Period (days) *</label>
                    <input type="number" id="s_grace_period" min="0" required value="{{ $settings['grace_period']??'30' }}">
                    <p class="setting-hint">{{ $overdue_grace_count }} contribution(s) exceed this limit.</p>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="s_late_penalty">Late Payment Penalty (%) *</label>
                    <input type="number" id="s_late_penalty" step="0.1" min="0" required value="{{ $settings['late_penalty']??'2' }}">
                    <p class="setting-hint">Added on top of overdue totals on the collector Overdue page and in reminder emails.</p>
                </div>
                <div class="form-group">
                    <label for="s_fiscal_year">Current Fiscal Year *</label>
                    <input type="number" id="s_fiscal_year" min="2000" max="2100" required value="{{ $settings['fiscal_year']??date('Y') }}">
                    <p class="setting-hint">&#8369;{{ number_format($annual_collected,2) }} collected.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- GCash QR Code: uploaded by uploadGcashQr() in settings.js, shown in admin Contributions and collector Record Payment --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">GCash Payment QR Code</h3>
            <p class="card-subtitle">Upload your organization's GCash QR code — this is shown to collectors when recording a GCash payment, so they know where the money should be sent</p>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:24px;align-items:flex-start;flex-wrap:wrap;">
                <div id="gcashQrPreviewWrap" style="width:180px;height:180px;border:2px dashed #d1e8d9;border-radius:12px;display:flex;align-items:center;justify-content:center;background:#f8fffe;overflow:hidden;flex-shrink:0;">
                    <img id="gcashQrPreview" src="{{ $gcash_qr_image ?? '' }}" alt="GCash QR" style="width:100%;height:100%;object-fit:contain;{{ empty($gcash_qr_image) ? 'display:none;' : '' }}">
                    <div id="gcashQrEmptyState" style="{{ !empty($gcash_qr_image) ? 'display:none;' : '' }}text-align:center;color:#5b6676;font-size:12px;padding:10px;">
                        <i class="fas fa-qrcode" style="font-size:32px;opacity:.3;display:block;margin-bottom:8px;"></i>
                        No QR code uploaded yet
                    </div>
                </div>
                <div style="flex:1;min-width:220px;display:flex;flex-direction:column;gap:10px;">
                    <label for="gcashQrInput" style="font-size:13px;font-weight:600;color:#2c3e50;">Upload QR Image (PNG or JPG, max 2MB)</label>
                    <input type="file" id="gcashQrInput" accept="image/png,image/jpeg" style="font-size:13px;">
                    <div style="display:flex;gap:8px;">
                        <button type="button" onclick="uploadGcashQr()" id="btnUploadGcashQr" class="btn-area-add">
                            <i class="fas fa-upload"></i> Upload
                        </button>
                        <button type="button" onclick="removeGcashQr()" id="btnRemoveGcashQr" style="padding:8px 16px;background:rgba(231,76,60,.08);color:#b42a1d;border:1px solid rgba(231,76,60,.25);border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </div>
                    <div class="area-msg" id="gcashQrMsg"></div>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="settings-pane" id="settingsPane-areas" role="tabpanel" aria-labelledby="settingsTab-areas" tabindex="0" @if($activeTab !== 'areas') hidden @endif>
    {{-- Irrigation Areas: listed and edited through the settings.areas.* routes by settings.js --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Irrigation Areas</h3>
            <p class="card-subtitle">Manage the irrigation areas available for farmer registration</p>
        </div>
        <div class="card-body">
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;align-items:flex-end;">
                <div style="display:flex;flex-direction:column;gap:5px;flex:0 0 130px;">
                    <label for="new_area_code" style="font-size:13px;font-weight:600;color:#2c3e50;">Area Code *</label>
                    <input type="text" id="new_area_code" class="area-input" placeholder="e.g. IA-006"
                        style="width:100%;" oninput="this.value=this.value.toUpperCase()">
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex:1;min-width:160px;">
                    <label for="new_area_name" style="font-size:13px;font-weight:600;color:#2c3e50;">Area Name *</label>
                    <input type="text" id="new_area_name" class="area-input" placeholder="e.g. secret area" style="width:100%;">
                </div>
                <div style="display:flex;flex-direction:column;gap:5px;flex:1;min-width:130px;">
                    <label for="new_area_location" style="font-size:13px;font-weight:600;color:#2c3e50;">Location</label>
                    <input type="text" id="new_area_location" class="area-input" placeholder="e.g. Capoyuan" style="width:100%;">
                </div>
                <button type="button" onclick="addIrrigationArea()" id="btnAddArea" class="btn-area-add">
                    <i class="fas fa-plus"></i> Add Area
                </button>
            </div>
            <div class="area-msg" id="areaMsg"></div>
            <div id="areasList">
                @include('partials.skeleton-list', ['label' => 'Loading areas...'])
            </div>
        </div>
    </div>
    </div>

    <div class="settings-pane" id="settingsPane-security" role="tabpanel" aria-labelledby="settingsTab-security" tabindex="0" @if($activeTab !== 'security') hidden @endif>
    {{-- Security: used by LoginController (attempt limit) and EnforcesSessionTimeout (idle sign-out) --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Security</h3>
            <p class="card-subtitle">Sign-in protection for admin and collector accounts</p>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label for="s_login_attempts">Max Login Attempts *</label>
                    <input type="number" id="s_login_attempts" min="1" max="20" required value="{{ $settings['login_attempts'] ?? 5 }}">
                    <p class="setting-hint">Failed sign-ins allowed before the account is locked for 5 minutes on that device.</p>
                </div>
                <div class="form-group">
                    <label for="s_session_timeout">Session Timeout (minutes) *</label>
                    <input type="number" id="s_session_timeout" min="5" max="1440" required value="{{ (int) round(($settings['session_timeout'] ?? 3600) / 60) }}">
                    <p class="setting-hint">Users are signed out after this long with no activity.</p>
                </div>
            </div>
            {{-- Read by PublicController for the homepage "Check Status" search. --}}
            <div class="form-row">
                <div class="form-group">
                    <label for="s_public_lookup">Public "Check Status" lookup</label>
                    <select id="s_public_lookup">
                        <option value="name" {{ ($settings['public_lookup'] ?? 'name') === 'name' ? 'selected' : '' }}>By name or Farmer ID (anyone can look up any member)</option>
                        <option value="id_contact" {{ ($settings['public_lookup'] ?? 'name') === 'id_contact' ? 'selected' : '' }}>Farmer ID + last 4 digits of contact number (more private)</option>
                    </select>
                    <p class="setting-hint">The private option stops anyone from listing members by name; each member needs their own Farmer ID and phone number.</p>
                </div>
            </div>
        </div>
    </div>
    </div>

    <div class="settings-pane" id="settingsPane-notifications" role="tabpanel" aria-labelledby="settingsTab-notifications" tabindex="0" @if($activeTab !== 'notifications') hidden @endif>
    {{-- Notifications --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Notifications</h3>
            <p class="card-subtitle">Control which system events generate notifications</p>
        </div>
        <div class="card-body">
            @foreach([
                ['email_notifications', 'tog_email',      'Email Notifications',           'Email farmers their payment receipts and registration results'],
                ['payment_reminders',  'tog_reminders',   'Payment Reminders',             'Email farmers a weekly reminder about their overdue contributions'],
                ['delinquency_alerts', 'tog_delinquency', 'Delinquency Alerts',            'Get notified when accounts become overdue past the grace period'],
                ['auto_reports',       'tog_auto_reports','Auto-generate Monthly Reports', "Email last month's Monthly Collection Report (CSV) to all admins on the 1st of each month"],
                ['backup_email',       'tog_backup_email','Email Weekly Backup',           'Every Sunday, email the encrypted database backup to all admins as an off-site copy'],
            ] as [$key, $inputId, $title, $desc])
            <div class="toggle-item">
                <div class="toggle-info">
                    <h4 class="toggle-title">{{ $title }}</h4>
                    <p class="toggle-description">{{ $desc }}</p>
                </div>
                <label class="toggle-switch" for="{{ $inputId }}">
                    <input type="checkbox" id="{{ $inputId }}" aria-label="{{ $title }}" {{ ($settings[$key]??'0')==='1'?'checked':'' }}>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            @endforeach
        </div>
    </div>
    </div>

    <div class="settings-pane" id="settingsPane-appearance" role="tabpanel" aria-labelledby="settingsTab-appearance" tabindex="0" @if($activeTab !== 'appearance') hidden @endif>
    {{-- Appearance --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Appearance</h3>
            <p class="card-subtitle">Customise your interface (saved locally per browser)</p>
        </div>
        <div class="card-body">
            <div class="toggle-item">
                <div class="toggle-info">
                    <h4 class="toggle-title">Dark Mode</h4>
                    <p class="toggle-description">Enable dark theme across all pages</p>
                </div>
                <label class="toggle-switch" for="darkModeToggle">
                    <input type="checkbox" id="darkModeToggle" aria-label="Dark mode">
                    <span class="toggle-slider"></span>
                </label>
            </div>
        </div>
    </div>
    </div>

    <div class="settings-pane" id="settingsPane-backups" role="tabpanel" aria-labelledby="settingsTab-backups" tabindex="0" @if($activeTab !== 'backups') hidden @endif>
    {{-- Backups: made daily by "php artisan backup:run" (routes/console.php) and by Back Up Now (SettingController::backupNow). --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Database Backups</h3>
            <p class="card-subtitle">An encrypted backup is made every night at 1:00 AM and checked after it is written. The newest {{ config('backup.keep') }} are kept. Download one now and then and keep it somewhere other than the server.</p>
        </div>
        <div class="card-body">
            @if(session('backup_msg'))
                <div class="area-msg" style="display:block;" role="status">{{ session('backup_msg') }}</div>
            @endif
            <form method="POST" action="{{ route('admin.settings.backup.run') }}" style="margin-bottom:14px;">
                @csrf
                <button type="submit" class="btn-area-add"><i class="fas fa-database" aria-hidden="true"></i> Back Up Now</button>
            </form>
            @if(empty($backups))
                <p style="color:#475569;font-size:13px;">No backups yet.</p>
            @else
                <div style="overflow-x:auto;position:relative;">
                    <table class="backup-table">
                        <thead><tr><th scope="col">File</th><th scope="col">Made</th><th scope="col">Size</th><th scope="col"><span class="sr-only">Download</span></th></tr></thead>
                        <tbody>
                            @foreach($backups as $b)
                                <tr>
                                    <td>{{ $b['name'] }}</td>
                                    <td>{{ \App\Helpers\DateHelper::local('@' . $b['time'])->format('M d, Y g:i A') }}</td>
                                    <td>{{ number_format($b['size'] / 1024, 1) }} KB</td>
                                    <td><a href="{{ route('admin.settings.backup.download', $b['name']) }}" class="backup-dl"><i class="fas fa-download" aria-hidden="true"></i> Download</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    </div>

</section>
@endsection