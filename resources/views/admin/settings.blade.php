{{-- ============================================================
     settings.blade.php
============================================================ --}}
@extends('layouts.admin')
@section('title','Settings')

@section('content')
<style>
.settings-section{width:100%;}
.section-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:25px;flex-wrap:wrap;gap:12px;}
.section-title{font-size:26px;color:#0a4d8c;font-weight:600;}
.btn-save-settings{background:linear-gradient(135deg,#2ecc71,#3ddc84);color:white;border:none;padding:12px 24px;border-radius:10px;font-size:15px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;transition:all 0.3s;box-shadow:0 4px 15px rgba(46,204,113,0.3);font-family:inherit;}
.btn-save-settings:hover{transform:translateY(-2px);}
.settings-impact{display:flex;flex-wrap:wrap;gap:12px;margin-bottom:20px;}
.impact-pill{display:flex;align-items:center;gap:8px;padding:8px 16px;border-radius:20px;font-size:13px;font-weight:600;background:#fff;box-shadow:0 1px 4px rgba(0,0,0,.08);text-decoration:none;color:#2c3e50;}
.impact-pill i{font-size:14px;}
.impact-pill.green i{color:#27ae60;}
.impact-pill.red i{color:#e74c3c;}
.impact-pill.orange i{color:#e67e22;}
.live-tag{display:inline-block;padding:1px 6px;border-radius:8px;font-size:10px;font-weight:700;background:rgba(46,204,113,.15);color:#27ae60;margin-left:6px;vertical-align:middle;}
.setting-hint{font-size:12px;color:#7f8c8d;margin-top:4px;}
.settings-card{background:rgba(255,255,255,0.98);border-radius:15px;padding:0;margin-bottom:20px;box-shadow:0 5px 25px rgba(0,0,0,0.15);border:1px solid rgba(46,204,113,0.3);overflow:hidden;}
.card-header{padding:25px 30px;background:linear-gradient(135deg,rgba(10,77,140,0.05),rgba(46,204,113,0.05));border-bottom:2px solid rgba(46,204,113,0.2);}
.card-title{font-size:20px;color:#0a4d8c;font-weight:600;margin-bottom:5px;}
.card-subtitle{font-size:14px;color:#7f8c8d;margin:0;}
.card-body{padding:30px;}
.form-row{display:grid;grid-template-columns:repeat(2,1fr);gap:20px;margin-bottom:20px;}
.form-row:last-child{margin-bottom:0;}
.form-group{display:flex;flex-direction:column;gap:6px;}
.form-group label{font-size:14px;font-weight:600;color:#2c3e50;}
.form-group input,.form-group select{padding:12px 15px;border:2px solid rgba(46,204,113,0.2);border-radius:8px;font-size:14px;font-family:inherit;transition:all 0.3s;background:white;outline:none;}
.form-group input:focus,.form-group select:focus{border-color:#2ecc71;box-shadow:0 0 0 4px rgba(46,204,113,0.1);}
.input-readonly{background:#f8f9fa!important;color:#7f8c8d!important;cursor:not-allowed;}
.toggle-item{display:flex;justify-content:space-between;align-items:center;padding:20px 0;border-bottom:1px solid rgba(46,204,113,0.1);}
.toggle-item:last-child{border-bottom:none;padding-bottom:0;}
.toggle-item:first-child{padding-top:0;}
.toggle-info{flex:1;}
.toggle-title{font-size:16px;font-weight:600;color:#2c3e50;margin-bottom:4px;}
.toggle-description{font-size:13px;color:#7f8c8d;margin:0;}
.toggle-switch{position:relative;display:inline-block;width:56px;height:30px;flex-shrink:0;}
.toggle-switch input{opacity:0;width:0;height:0;position:absolute;}
.toggle-slider{position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background-color:#ccc;transition:.3s;border-radius:30px;}
.toggle-slider:before{position:absolute;content:"";height:22px;width:22px;left:4px;bottom:4px;background-color:white;transition:.3s;border-radius:50%;box-shadow:0 2px 4px rgba(0,0,0,0.2);}
.toggle-switch input:checked+.toggle-slider{background:linear-gradient(135deg,#2ecc71,#3ddc84);}
.toggle-switch input:checked+.toggle-slider:before{transform:translateX(26px);}
/* ── Area manager ── */
.area-row{display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:10px;flex-wrap:wrap;transition:background 0.2s;}
.area-row:hover{background:rgba(46,204,113,0.04);}
.area-code-badge{font-weight:800;font-size:13px;padding:3px 10px;border-radius:8px;min-width:70px;text-align:center;}
.area-code-badge.active{background:rgba(46,204,113,0.15);color:#16a34a;}
.area-code-badge.inactive{background:rgba(0,0,0,0.07);color:#7f8c8d;}
.area-status-chip{padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;}
.area-status-chip.active{background:rgba(46,204,113,0.12);color:#27ae60;}
.area-status-chip.inactive{background:rgba(149,165,166,0.15);color:#7f8c8d;}
.btn-area-toggle{padding:5px 12px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;background:transparent;transition:all 0.2s;}
.btn-area-toggle.deactivate{border:1.5px solid #e67e22;color:#e67e22;}
.btn-area-toggle.activate{border:1.5px solid #27ae60;color:#27ae60;}
.btn-area-toggle:hover{opacity:0.8;}
.btn-area-delete{width:32px;height:32px;border:none;background:rgba(231,76,60,0.10);color:#e74c3c;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;font-size:13px;transition:all 0.2s;}
.btn-area-delete:hover{background:#e74c3c;color:#fff;}
.area-input{padding:10px 13px;border:2px solid rgba(46,204,113,0.2);border-radius:8px;font-size:14px;font-family:inherit;background:white;outline:none;transition:border-color 0.2s;}
.area-input:focus{border-color:#2ecc71;box-shadow:0 0 0 3px rgba(46,204,113,0.10);}
.btn-area-add{padding:10px 20px;background:linear-gradient(135deg,#2ecc71,#27ae60);color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;height:42px;display:flex;align-items:center;gap:7px;font-family:inherit;white-space:nowrap;box-shadow:0 4px 12px rgba(46,204,113,0.30);transition:transform 0.2s,opacity 0.2s;}
.btn-area-add:hover{transform:translateY(-1px);opacity:0.92;}
.area-msg{display:none;padding:10px 14px;border-radius:8px;margin-bottom:14px;font-size:13px;font-weight:600;}
/* ── Save toast ── */
#settingsToast{position:fixed;top:80px;right:24px;z-index:9999;padding:12px 20px;border-radius:8px;font-weight:600;display:none;align-items:center;gap:8px;color:#fff;box-shadow:0 4px 20px rgba(0,0,0,0.15);font-size:14px;transition:opacity 0.3s;}
#settingsToast.show{display:flex;}
#settingsToast.success{background:#27ae60;}
#settingsToast.error{background:#e74c3c;}
</style>

{{-- Toast (replaces the page-reload msg) --}}
<div id="settingsToast">
    <i id="settingsToastIcon" class="fas fa-check-circle"></i>
    <span id="settingsToastMsg"></span>
</div>

<section class="settings-section">
    <div class="section-header">
        <h2 class="section-title">Settings</h2>
        {{-- button calls AJAX save — no form submit, no page reload --}}
        <button type="button" class="btn-save-settings" id="btnSaveSettings" onclick="saveSettings()">
            <i class="fas fa-save"></i> Save Changes
        </button>
    </div>

    <div class="settings-impact">
        <div class="impact-pill green"><i class="fas fa-coins"></i> FY{{ $fiscal_year }} Collected: &#8369;{{ number_format($annual_collected,2) }}</div>
        <a href="{{ route('admin.contributions.index') }}" style="text-decoration:none;">
            <div class="impact-pill {{ $delinquent_count>0?'red':'green' }}">
                <i class="fas fa-exclamation-circle"></i> {{ $delinquent_count }} farmer(s) below expected rate (&#8369;{{ number_format($default_rate,2) }}/ha)
            </div>
        </a>
        <a href="{{ route('admin.contributions.index') }}?filter=Overdue" style="text-decoration:none;">
            <div class="impact-pill {{ $overdue_grace_count>0?'orange':'green' }}">
                <i class="fas fa-clock"></i> {{ $overdue_grace_count }} pending past {{ $grace_period }}-day grace period
            </div>
        </a>
    </div>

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
                    <input type="text" id="s_org_code" value="NIA-001" readonly class="input-readonly">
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
        </div>
    </div>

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
                </div>
                <div class="form-group">
                    <label for="s_fiscal_year">Current Fiscal Year *</label>
                    <input type="number" id="s_fiscal_year" min="2000" max="2100" required value="{{ $settings['fiscal_year']??date('Y') }}">
                    <p class="setting-hint">&#8369;{{ number_format($annual_collected,2) }} collected.</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Notifications --}}
    <div class="settings-card">
        <div class="card-header">
            <h3 class="card-title">Notifications</h3>
            <p class="card-subtitle">Control which system events generate notifications</p>
        </div>
        <div class="card-body">
            @foreach([
                ['email_notifications', 'tog_email',      'Email Notifications',           'Receive email alerts for important system events'],
                ['payment_reminders',  'tog_reminders',   'Payment Reminders',             'Send automated reminders when contributions approach the grace period'],
                ['delinquency_alerts', 'tog_delinquency', 'Delinquency Alerts',            'Get notified when accounts become overdue past the grace period'],
                ['auto_reports',       'tog_auto_reports','Auto-generate Monthly Reports', 'Automatically queue a Monthly Collection Report on the 1st of each month'],
            ] as [$key, $inputId, $title, $desc])
            <div class="toggle-item">
                <div class="toggle-info">
                    <h4 class="toggle-title">{{ $title }}</h4>
                    <p class="toggle-description">{{ $desc }}</p>
                </div>
                <label class="toggle-switch" for="{{ $inputId }}">
                    <input type="checkbox" id="{{ $inputId }}" {{ ($settings[$key]??'0')==='1'?'checked':'' }}>
                    <span class="toggle-slider"></span>
                </label>
            </div>
            @endforeach
        </div>
    </div>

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
                    <input type="checkbox" id="darkModeToggle">
                    <span class="toggle-slider"></span>
                </label>
            </div>
        </div>
    </div>

    {{-- Irrigation Areas (AJAX — no form needed) --}}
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
                <div style="text-align:center;padding:20px;color:#7f8c8d;">
                    <i class="fas fa-spinner fa-spin"></i> Loading areas...
                </div>
            </div>
        </div>
    </div>

</section>
@endsection

@section('scripts')
<script>
// ── Dark mode ─────────────────────────────────────────────────
(function() {
    var dm = localStorage.getItem('darkMode') === 'enabled';
    document.documentElement.classList.toggle('dark-mode', dm);
    var t = document.getElementById('darkModeToggle');
    if (t) {
        t.checked = dm;
        t.addEventListener('change', function() {
            if (this.checked) {
                document.documentElement.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                document.documentElement.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'disabled');
            }
        });
    }
})();

// ── Prevent negative number inputs ───────────────────────────
document.querySelectorAll('input[type="number"]').forEach(function(inp) {
    inp.addEventListener('input', function() {
        if (parseFloat(this.value) < 0) this.value = 0;
    });
});

// ── URLs from Laravel (correct route names from web.php) ─────
var SETTINGS_SAVE_URL = '{{ route('admin.settings.save') }}';
var AREAS_GET_URL     = '{{ route('admin.settings.areas.get') }}';
var AREAS_ADD_URL     = '{{ route('admin.settings.areas.add') }}';
var AREAS_DELETE_URL  = '{{ route('admin.settings.areas.delete') }}';
var AREAS_TOGGLE_URL  = '{{ route('admin.settings.areas.toggle') }}';
var CSRF              = '{{ csrf_token() }}';

// ── Toast helper ──────────────────────────────────────────────
function showSettingsToast(msg, type) {
    var toast  = document.getElementById('settingsToast');
    var icon   = document.getElementById('settingsToastIcon');
    var msgEl  = document.getElementById('settingsToastMsg');
    toast.className = 'show ' + (type || 'success');
    icon.className  = 'fas fa-' + (type === 'error' ? 'exclamation-circle' : 'check-circle');
    msgEl.textContent = msg;
    clearTimeout(window._stTimer);
    window._stTimer = setTimeout(function() { toast.className = ''; }, 3500);
}

// ── AJAX save — no page reload ────────────────────────────────
function saveSettings() {
    var btn = document.getElementById('btnSaveSettings');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

    var body = new URLSearchParams({
        _token        : CSRF,
        org_name      : document.getElementById('s_org_name').value,
        contact_email : document.getElementById('s_contact_email').value,
        contact_phone : document.getElementById('s_contact_phone').value,
        default_rate  : document.getElementById('s_default_rate').value,
        grace_period  : document.getElementById('s_grace_period').value,
        late_penalty  : document.getElementById('s_late_penalty').value,
        fiscal_year   : document.getElementById('s_fiscal_year').value,
        email_notifications : document.getElementById('tog_email').checked      ? '1' : '0',
        payment_reminders   : document.getElementById('tog_reminders').checked  ? '1' : '0',
        delinquency_alerts  : document.getElementById('tog_delinquency').checked? '1' : '0',
        auto_reports        : document.getElementById('tog_auto_reports').checked? '1' : '0',
    });

    fetch(SETTINGS_SAVE_URL, {
        method      : 'POST',
        credentials : 'same-origin',
        headers     : {
            'Content-Type'     : 'application/x-www-form-urlencoded',
            'X-Requested-With' : 'XMLHttpRequest'
        },
        body : body.toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        showSettingsToast(data.message || 'Settings saved.', data.success ? 'success' : 'error');
    })
    .catch(function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
        showSettingsToast('Network error. Please try again.', 'error');
    });
}

// ── Irrigation Areas ──────────────────────────────────────────
function loadIrrigationAreas() {
    fetch(AREAS_GET_URL, { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) { if (data.success) renderAreas(data.areas); })
        .catch(function() {
            document.getElementById('areasList').innerHTML =
                '<div style="color:#e74c3c;padding:10px;"><i class="fas fa-exclamation-circle"></i> Failed to load areas.</div>';
        });
}

function renderAreas(areas) {
    var list = document.getElementById('areasList');
    if (!areas || !areas.length) {
        list.innerHTML = '<div style="text-align:center;padding:28px;color:#7f8c8d;">'
            + '<i class="fas fa-map-marker-alt" style="font-size:28px;opacity:.3;display:block;margin:0 auto 8px;"></i>'
            + 'No irrigation areas yet. Add one above.</div>';
        return;
    }
    var html = '<div style="display:flex;flex-direction:column;gap:6px;">';
    areas.forEach(function(a) {
        var active = a.status === 'active';
        html += '<div class="area-row" style="background:' + (active ? '#f0fdf4' : '#f8f9fa') + ';'
            + 'border:1px solid ' + (active ? 'rgba(46,204,113,0.20)' : 'rgba(0,0,0,0.07)') + ';">'
            + '<span class="area-code-badge ' + (active ? 'active' : 'inactive') + '">' + esc(a.area_code) + '</span>'
            + '<div style="flex:1;min-width:0;">'
            +   '<div style="font-weight:700;color:#1e293b;font-size:14px;">' + esc(a.area_name) + '</div>'
            +   (a.location ? '<div style="font-size:12px;color:#7f8c8d;">' + esc(a.location) + '</div>' : '')
            + '</div>'
            + '<span class="area-status-chip ' + (active ? 'active' : 'inactive') + '">' + (active ? 'Active' : 'Inactive') + '</span>'
            + '<button type="button" class="btn-area-toggle ' + (active ? 'deactivate' : 'activate') + '" '
            +   'onclick="toggleIrrigationArea(\'' + esc(a.area_code) + '\')">'
            +   '<i class="fas fa-' + (active ? 'pause' : 'play') + '"></i> ' + (active ? 'Deactivate' : 'Activate')
            + '</button>'
            + '<button type="button" class="btn-area-delete" title="Delete area" '
            +   'onclick="deleteIrrigationArea(\'' + esc(a.area_code) + '\')">'
            +   '<i class="fas fa-trash"></i>'
            + '</button>'
            + '</div>';
    });
    html += '</div>';
    list.innerHTML = html;
}

function esc(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function showAreaMsg(msg, type) {
    var el = document.getElementById('areaMsg');
    el.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + msg;
    el.style.display   = 'block';
    el.style.background = type === 'success' ? 'rgba(46,204,113,0.12)' : 'rgba(231,76,60,0.10)';
    el.style.color     = type === 'success' ? '#16a34a' : '#e74c3c';
    el.style.border    = '1px solid ' + (type === 'success' ? 'rgba(46,204,113,0.30)' : 'rgba(231,76,60,0.25)');
    setTimeout(function() { el.style.display = 'none'; }, 3500);
}

function addIrrigationArea() {
    var code = document.getElementById('new_area_code').value.trim().toUpperCase();
    var name = document.getElementById('new_area_name').value.trim();
    var loc  = document.getElementById('new_area_location').value.trim();
    if (!code || !name) { showAreaMsg('Area code and name are required.', 'error'); return; }
    var btn = document.getElementById('btnAddArea');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding…';
    fetch(AREAS_ADD_URL, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ _token: CSRF, area_code: code, area_name: name, location: loc }).toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-plus"></i> Add Area';
        showAreaMsg(data.message, data.success ? 'success' : 'error');
        if (data.success) {
            document.getElementById('new_area_code').value     = '';
            document.getElementById('new_area_name').value     = '';
            document.getElementById('new_area_location').value = '';
            loadIrrigationAreas();
        }
    })
    .catch(function() {
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-plus"></i> Add Area';
        showAreaMsg('Network error. Please try again.', 'error');
    });
}

function deleteIrrigationArea(code) {
    if (!confirm('Delete area ' + code + '? This cannot be undone.')) return;
    fetch(AREAS_DELETE_URL, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ _token: CSRF, area_code: code }).toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        showAreaMsg(data.message, data.success ? 'success' : 'error');
        if (data.success) loadIrrigationAreas();
    })
    .catch(function() { showAreaMsg('Network error.', 'error'); });
}

function toggleIrrigationArea(code) {
    fetch(AREAS_TOGGLE_URL, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ _token: CSRF, area_code: code }).toString()
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        showAreaMsg(data.message, data.success ? 'success' : 'error');
        if (data.success) loadIrrigationAreas();
    })
    .catch(function() { showAreaMsg('Network error.', 'error'); });
}

loadIrrigationAreas();
</script>
@endsection