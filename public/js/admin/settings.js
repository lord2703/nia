// Admin Settings page. Runs on every admin page,
// so each function returns early when the Settings elements aren't present.

document.addEventListener('DOMContentLoaded', function () {
    initNumberInputGuards();
    initDarkModeToggle();
    setTimeout(loadIrrigationAreas, 80);
});

// Re-run after navigate.js swaps a page in.
document.addEventListener('page:loaded', function () {
    initNumberInputGuards();
    initDarkModeToggle();
    setTimeout(loadIrrigationAreas, 80);
});

// ── Tabs ──
function settingsShowTab(name) {
    var tab = document.getElementById('settingsTab-' + name);
    if (!tab) return;

    document.querySelectorAll('.settings-tab').forEach(function (t) {
        var on = t === tab;
        t.classList.toggle('active', on);
        t.setAttribute('aria-selected', on ? 'true' : 'false');
        t.tabIndex = on ? 0 : -1;
    });
    document.querySelectorAll('.settings-pane').forEach(function (p) {
        p.hidden = p.id !== 'settingsPane-' + name;
    });

    var save = document.getElementById('btnSaveSettings');
    save.classList.toggle('is-unused', save.dataset.tabs.split(',').indexOf(name) === -1);

    // On phones the row of tabs scrolls sideways.
    tab.scrollIntoView({ block: 'nearest', inline: 'nearest' });

    // Refresh and Back return to this tab.
    var url = new URL(window.location.href);
    url.searchParams.set('tab', name);
    window.history.replaceState(Object.assign({}, window.history.state, { url: url.href }), '', url.href);
}

// Arrow keys, Home and End move between the tabs, the usual keys for a row of tabs.
function settingsTabKey(e) {
    var tabs = Array.from(document.querySelectorAll('.settings-tab'));
    var i = tabs.indexOf(document.activeElement);
    if (i === -1) return;
    var next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
    if (next === undefined) return;
    e.preventDefault();
    var tab = tabs[(next + tabs.length) % tabs.length];
    settingsShowTab(tab.id.replace('settingsTab-', ''));
    tab.focus();
}

// ── Endpoints and CSRF token from #settingsConfig (Settings page only) ──
function getSettingsConfig() {
    var el = document.getElementById('settingsConfig');
    if (!el) return null;
    return {
        saveUrl: el.dataset.saveUrl,
        areasGetUrl: el.dataset.areasGetUrl,
        areasAddUrl: el.dataset.areasAddUrl,
        areasDeleteUrl: el.dataset.areasDeleteUrl,
        areasToggleUrl: el.dataset.areasToggleUrl,
        gcashQrUploadUrl: el.dataset.gcashQrUploadUrl,
        gcashQrRemoveUrl: el.dataset.gcashQrRemoveUrl,
        csrf: el.dataset.csrf,
    };
}

// ── Prevent negative number inputs ───────────────────────────
function initNumberInputGuards() {
    document.querySelectorAll('input[type="number"]').forEach(function (inp) {
        if (inp.dataset.nonNegative) return;
        inp.dataset.nonNegative = '1';
        inp.addEventListener('input', function () {
            if (parseFloat(this.value) < 0) this.value = 0;
        });
    });
}

// ── Dark mode toggle (Appearance card); layouts/admin.blade.php applies it on load ──
function initDarkModeToggle() {
    var dm = localStorage.getItem('darkMode') === 'enabled';
    document.documentElement.classList.toggle('dark-mode', dm);
    var t = document.getElementById('darkModeToggle');
    if (!t) return;
    t.checked = dm;
    t.addEventListener('change', function () {
        if (this.checked) {
            document.documentElement.classList.add('dark-mode');
            localStorage.setItem('darkMode', 'enabled');
        } else {
            document.documentElement.classList.remove('dark-mode');
            localStorage.setItem('darkMode', 'disabled');
        }
    });
}

// ── Toast helper ──────────────────────────────────────────────
function showSettingsToast(msg, type) {
    var toast = document.getElementById('settingsToast');
    if (!toast) return;
    var icon = document.getElementById('settingsToastIcon');
    var msgEl = document.getElementById('settingsToastMsg');
    toast.className = 'show ' + (type || 'success');
    icon.className = 'fas fa-' + (type === 'error' ? 'exclamation-circle' : 'check-circle');
    msgEl.textContent = msg;
    clearTimeout(window._stTimer);
    window._stTimer = setTimeout(function () { toast.className = ''; }, 3500);
}

// ── Save button → SettingController::save() ───────────────────
function saveSettings() {
    var cfg = getSettingsConfig();
    if (!cfg) return;

    // Browser-side check of the required/min/max attributes before posting. A hidden field can't show its
    // message, so its tab opens first.
    var fieldsToCheck = ['s_org_name', 's_contact_email', 's_dpo_email', 's_default_rate', 's_grace_period', 's_late_penalty', 's_fiscal_year', 's_login_attempts', 's_session_timeout'];
    for (var i = 0; i < fieldsToCheck.length; i++) {
        var el = document.getElementById(fieldsToCheck[i]);
        if (el && !el.checkValidity()) {
            settingsShowTab(el.closest('.settings-pane').id.replace('settingsPane-', ''));
            el.reportValidity();
            return;
        }
    }

    var btn = document.getElementById('btnSaveSettings');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…';

    var body = new URLSearchParams({
        _token: cfg.csrf,
        org_name: document.getElementById('s_org_name').value,
        contact_email: document.getElementById('s_contact_email').value,
        contact_phone: document.getElementById('s_contact_phone').value,
        dpo_name: document.getElementById('s_dpo_name').value,
        dpo_email: document.getElementById('s_dpo_email').value,
        data_location: document.getElementById('s_data_location').value,
        default_rate: document.getElementById('s_default_rate').value,
        grace_period: document.getElementById('s_grace_period').value,
        late_penalty: document.getElementById('s_late_penalty').value,
        fiscal_year: document.getElementById('s_fiscal_year').value,
        login_attempts: document.getElementById('s_login_attempts').value,
        session_timeout: document.getElementById('s_session_timeout').value,
        public_lookup: document.getElementById('s_public_lookup').value,
        email_notifications: document.getElementById('tog_email').checked ? '1' : '0',
        payment_reminders: document.getElementById('tog_reminders').checked ? '1' : '0',
        delinquency_alerts: document.getElementById('tog_delinquency').checked ? '1' : '0',
        auto_reports: document.getElementById('tog_auto_reports').checked ? '1' : '0',
        backup_email: document.getElementById('tog_backup_email').checked ? '1' : '0',
    });

    fetch(cfg.saveUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: body.toString()
    })
        .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
        .then(function (res) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
            var data = res.data;
            if (res.ok && data.success) {
                showSettingsToast(data.message || 'Settings saved.', 'success');
                return;
            }
            // 422 validation responses carry an "errors" object; show its first message.
            var firstError = data.errors ? Object.values(data.errors)[0][0] : null;
            showSettingsToast(firstError || data.message || 'Could not save settings.', 'error');
        })
        .catch(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-save"></i> Save Changes';
            showSettingsToast('Network error. Please try again.', 'error');
        });
}

// ── Irrigation Areas ──────────────────────────────────────────
function loadIrrigationAreas() {
    var cfg = getSettingsConfig();
    if (!cfg) return;

    var list = document.getElementById('areasList');
    if (!list) return;

    list.innerHTML = Skeleton.list(3, 'Loading areas...');

    fetch(cfg.areasGetUrl, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) { if (data.success) renderAreas(data.areas); })
        .catch(function () {
            list.innerHTML = '<div style="color:#b42a1d;padding:10px;">'
                + '<i class="fas fa-exclamation-circle"></i> Failed to load areas. '
                + '<a href="#" onclick="loadIrrigationAreas();return false;">Retry</a></div>';
        });
}

function renderAreas(areas) {
    var list = document.getElementById('areasList');
    if (!list) return;
    if (!areas || !areas.length) {
        list.innerHTML = '<div style="display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;padding:28px;color:#566566;">'
            + '<i class="fas fa-map-marker-alt" style="font-size:28px;opacity:.3;margin-bottom:8px;"></i>'
            + 'No irrigation areas yet. Add one above.</div>';
        return;
    }
    var html = '<div style="display:flex;flex-direction:column;gap:6px;">';
    areas.forEach(function (a) {
        var active = a.status === 'active';
        html += '<div class="area-row ' + (active ? 'active' : 'inactive') + '">'
            + '<span class="area-code-badge ' + (active ? 'active' : 'inactive') + '">' + settingsEsc(a.area_code) + '</span>'
            + '<div style="flex:1;min-width:0;">'
            + '<div class="area-row-name">' + settingsEsc(a.area_name) + '</div>'
            + (a.location ? '<div class="area-row-location">' + settingsEsc(a.location) + '</div>' : '')
            + '</div>'
            + '<span class="area-status-chip ' + (active ? 'active' : 'inactive') + '">' + (active ? 'Active' : 'Inactive') + '</span>'
            + '<button type="button" class="btn-area-toggle ' + (active ? 'deactivate' : 'activate') + '" '
            + 'data-code="' + settingsEsc(a.area_code) + '" onclick="toggleIrrigationArea(this.dataset.code)">'
            + '<i class="fas fa-' + (active ? 'pause' : 'play') + '"></i> ' + (active ? 'Deactivate' : 'Activate')
            + '</button>'
            + '<button type="button" class="btn-area-delete" title="Delete area" '
            + 'data-code="' + settingsEsc(a.area_code) + '" onclick="deleteIrrigationArea(this.dataset.code)">'
            + '<i class="fas fa-trash"></i>'
            + '</button>'
            + '</div>';
    });
    html += '</div>';
    list.innerHTML = html;
}

function settingsEsc(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function showAreaMsg(msg, type) {
    var el = document.getElementById('areaMsg');
    if (!el) return;
    el.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + settingsEsc(msg);
    el.style.display = 'block';
    el.style.background = type === 'success' ? 'rgba(46,204,113,0.12)' : 'rgba(231,76,60,0.10)';
    el.style.color = type === 'success' ? '#166534' : '#b42a1d';
    el.style.border = '1px solid ' + (type === 'success' ? 'rgba(46,204,113,0.30)' : 'rgba(231,76,60,0.25)');
    setTimeout(function () { el.style.display = 'none'; }, 3500);
}

function addIrrigationArea() {
    var cfg = getSettingsConfig();
    if (!cfg) return;

    var code = document.getElementById('new_area_code').value.trim().toUpperCase();
    var name = document.getElementById('new_area_name').value.trim();
    var loc = document.getElementById('new_area_location').value.trim();
    if (!code || !name) { showAreaMsg('Area code and name are required.', 'error'); return; }
    var btn = document.getElementById('btnAddArea');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding…';
    fetch(cfg.areasAddUrl, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ _token: cfg.csrf, area_code: code, area_name: name, location: loc }).toString()
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus"></i> Add Area';
            showAreaMsg(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                document.getElementById('new_area_code').value = '';
                document.getElementById('new_area_name').value = '';
                document.getElementById('new_area_location').value = '';
                loadIrrigationAreas();
            }
        })
        .catch(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-plus"></i> Add Area';
            showAreaMsg('Network error. Please try again.', 'error');
        });
}

function deleteIrrigationArea(code) {
    var cfg = getSettingsConfig();
    if (!cfg) return;
    if (!confirm('Delete area ' + code + '? This cannot be undone.')) return;
    fetch(cfg.areasDeleteUrl, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ _token: cfg.csrf, area_code: code }).toString()
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            showAreaMsg(data.message, data.success ? 'success' : 'error');
            if (data.success) loadIrrigationAreas();
        })
        .catch(function () { showAreaMsg('Network error.', 'error'); });
}

function toggleIrrigationArea(code) {
    var cfg = getSettingsConfig();
    if (!cfg) return;
    fetch(cfg.areasToggleUrl, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ _token: cfg.csrf, area_code: code }).toString()
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            showAreaMsg(data.message, data.success ? 'success' : 'error');
            if (data.success) loadIrrigationAreas();
        })
        .catch(function () { showAreaMsg('Network error.', 'error'); });
}

// ── GCash QR upload/remove ─────────────────────────────────────
function showGcashQrMsg(msg, type) {
    var el = document.getElementById('gcashQrMsg');
    if (!el) return;
    el.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + settingsEsc(msg);
    el.style.display = 'block';
    el.style.marginTop = '4px';
    el.style.fontSize = '12px';
    el.style.color = type === 'success' ? '#166534' : '#b42a1d';
    setTimeout(function () { el.style.display = 'none'; }, 3500);
}

function uploadGcashQr() {
    var cfg = getSettingsConfig();
    if (!cfg) return;

    var input = document.getElementById('gcashQrInput');
    if (!input || !input.files || !input.files[0]) {
        showGcashQrMsg('Please choose an image first.', 'error');
        return;
    }

    var file = input.files[0];
    var allowedTypes = ['image/png', 'image/jpeg'];
    if (allowedTypes.indexOf(file.type) === -1) {
        showGcashQrMsg('Only PNG or JPG images are allowed.', 'error');
        return;
    }
    if (file.size > 2 * 1024 * 1024) {
        showGcashQrMsg('Image is too large — max 2MB.', 'error');
        return;
    }

    var btn = document.getElementById('btnUploadGcashQr');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Uploading…';

    var formData = new FormData();
    formData.append('_token', cfg.csrf);
    formData.append('qr_image', file);

    fetch(cfg.gcashQrUploadUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
    })
        .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
        .then(function (res) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-upload"></i> Upload';
            var data = res.data;
            if (res.ok && data.success && data.qr) {
                showGcashQrMsg(data.message, 'success');
                var img = document.getElementById('gcashQrPreview');
                var empty = document.getElementById('gcashQrEmptyState');
                if (img) { img.src = data.qr; img.style.display = ''; }
                if (empty) empty.style.display = 'none';
                input.value = '';
                return;
            }
            var firstError = data.errors ? Object.values(data.errors)[0][0] : null;
            showGcashQrMsg(firstError || data.message || 'Upload failed.', 'error');
        })
        .catch(function () {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-upload"></i> Upload';
            showGcashQrMsg('Network error. Please try again.', 'error');
        });
}

function removeGcashQr() {
    var cfg = getSettingsConfig();
    if (!cfg) return;
    if (!confirm('Remove the GCash QR code? Collectors will no longer see it when recording GCash payments.')) return;

    fetch(cfg.gcashQrRemoveUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ _token: cfg.csrf }).toString()
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            showGcashQrMsg(data.message, data.success ? 'success' : 'error');
            if (data.success) {
                var img = document.getElementById('gcashQrPreview');
                var empty = document.getElementById('gcashQrEmptyState');
                if (img) { img.src = ''; img.style.display = 'none'; }
                if (empty) empty.style.display = '';
            }
        })
        .catch(function () { showGcashQrMsg('Network error.', 'error'); });
}