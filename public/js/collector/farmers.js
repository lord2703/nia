function farmersCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.quick-tab-btn').forEach(function(b) { b.classList.remove('active'); });
    var tab = document.getElementById(tabId);
    if (tab) tab.classList.add('active');
    if (btn) btn.classList.add('active');
}

function openFarmerView(f) {
    var fields = [
        ['Farmer ID',       f.farmer_id],
        ['Name',            f.name],
        ['Irrigation Area', f.irrigation_area],
        ['Contact',         f.contact],
        ['Email',           f.email || '—'],
        ['Date of Birth',   f.date_of_birth || '—'],
        ['Farm Size',       f.farm_size ? f.farm_size + ' ha' : '—'],
        ['Crop Type',       f.crop_type || '—'],
        ['Civil Status',    f.civil_status || '—'],
        ['Occupation',      f.occupation || '—'],
        ['Birthplace',      f.birthplace || '—'],
        ['Address',         f.address || '—'],
        ['Spouse',          f.spouse_name || '—'],
        ['No. of Children', f.num_children ?? '—'],
        ['Tenurial Status', f.tenurial_status || '—'],
        ['Status',          '<span class="status-badge ' + (f.status||'').toLowerCase() + '">' + (f.status||'—') + '</span>'],
        ['Total Paid',      '₱' + Number(f.total_paid||0).toLocaleString('en-PH', {minimumFractionDigits:2})],
        ['Portal Account',  f.has_account ? '<span style="color:#27ae60;font-weight:700;"><i class="fas fa-check-circle"></i> Active</span>' : '<span style="color:#94a3b8;">None</span>'],
    ];
    var html = '<div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:14px;">';
    fields.forEach(function(pair) {
        html += '<div><span style="font-size:11px;font-weight:700;color:#7f8c8d;display:block;">' + pair[0] + '</span>'
              + '<span>' + (pair[1] ?? '—') + '</span></div>';
    });
    html += '</div>';
    document.getElementById('viewFarmerBody').innerHTML = html;
    document.getElementById('viewFarmerModal')?.classList.add('active');
}

function openFarmerEdit(f) {
    document.getElementById('ef_farmer_id').value  = f.farmer_id  || '';
    document.getElementById('ef_name').value        = f.name       || '';
    document.getElementById('ef_contact').value     = f.contact    || '';
    document.getElementById('ef_email').value       = f.email      || '';
    document.getElementById('ef_dob').value         = f.date_of_birth || '';
    document.getElementById('ef_address').value     = f.address    || '';
    document.getElementById('ef_farm_size').value   = f.farm_size  || '';
    document.getElementById('ef_occupation').value  = f.occupation || '';
    document.getElementById('ef_spouse').value      = f.spouse_name || '';
    document.getElementById('ef_children').value    = f.num_children ?? '';
    document.getElementById('ef_total_paid').value  = f.total_paid || '';
    document.getElementById('ef_mem_fee').value     = f.membership_fee_paid || '';
    document.getElementById('ef_receipt_no').value  = f.receipt_no || '';
    document.getElementById('ef_date_pay').value    = f.date_of_payment || '';
    document.getElementById('ef_notes').value       = f.notes || '';

    var setSelect = function(id, val) {
        var el = document.getElementById(id);
        if (el) el.value = val || '';
    };
    setSelect('ef_area',         f.irrigation_area);
    setSelect('ef_crop_type',    f.crop_type);
    setSelect('ef_status',       f.status);
    setSelect('ef_tenurial',     f.tenurial_status);
    setSelect('ef_civil_status', f.civil_status);

    // Re-check spouse field state for THIS farmer — setting .value via JS
    // doesn't fire the 'change' event, so the toggle wouldn't otherwise
    // run again when switching between farmers with different statuses.
    if (typeof applySpouseFieldState === 'function') {
        applySpouseFieldState('ef_civil_status', 'ef_spouse');
    }

    document.getElementById('editFarmerModal')?.classList.add('active');
}

function openEditHistory(reg) {
    document.getElementById('eh_reg_id').value      = reg.id   || '';
    document.getElementById('eh_farmer_name').value = reg.name || '';
    document.getElementById('eh_status').value      = reg.review_status || 'pending';
    document.getElementById('eh_note').value        = reg.review_note || '';
    document.getElementById('editHistoryModal')?.classList.add('active');
}

function openViewRegForm(reg) {
    var fld = function(label, val) {
        if (!val) return '';
        return '<div style="margin-bottom:10px;">'
            + '<span style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;display:block;">' + label + '</span>'
            + '<span style="font-size:13px;font-weight:600;color:#1e293b;">' + val + '</span>'
            + '</div>';
    };
    var html = '<div style="padding:16px 20px;">'
        + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">'
        + fld('Farmer ID',      reg.farmer_id)
        + fld('Full Name',      reg.name)
        + fld('Contact',        reg.contact)
        + fld('Email',          reg.email)
        + fld('Date of Birth',  reg.date_of_birth)
        + fld('Birthplace',     reg.birthplace)
        + fld('Civil Status',   reg.civil_status)
        + fld('Occupation',     reg.occupation)
        + fld('Education',      reg.education)
        + fld('Spouse',         reg.spouse_name)
        + fld('No. of Children',reg.num_children)
        + fld('Irrigation Area',reg.irrigation_area)
        + fld('Farm Size',      reg.farm_size ? reg.farm_size + ' ha' : null)
        + fld('Crop Type',      reg.crop_type)
        + fld('Tenurial Status',reg.tenurial_status)
        + fld('Owner Name',     reg.owner_name)
        + fld('Membership Fee', reg.membership_fee_paid ? '₱' + Number(reg.membership_fee_paid).toLocaleString('en-PH', {minimumFractionDigits:2}) : null)
        + fld('Receipt No.',    reg.receipt_no)
        + fld('Date of Payment',reg.date_of_payment)
        + fld('Status',         reg.status)
        + '</div>'
        + '</div>';

    document.getElementById('viewRegFormBody').innerHTML = html;
    document.getElementById('viewRegFormModal')?.classList.add('active');
}

// ── Draft persistence for Add Farmer form ──────────────────────
// Survives an accidental refresh (or closed/reopened tab within the
// same browser session) without ever showing the browser's native
// "leave site?" prompt — the form just quietly saves as you type and
// restores itself. Uses sessionStorage rather than localStorage so it
// automatically clears once the browser is actually closed, rather
// than leaving a farmer's personal info sitting around indefinitely.
var ADD_FARMER_DRAFT_KEY = 'nia_add_farmer_draft';

function collectAddFarmerFormData() {
    var form = document.getElementById('addFarmerForm');
    if (!form) return null;
    var data = {};
    Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || el.name === 'farmer_id') return; // server-generated, never restore
        if (el.type === 'checkbox') {
            if (el.name.slice(-2) === '[]') {
                if (!data[el.name]) data[el.name] = [];
                if (el.checked) data[el.name].push(el.value);
            } else {
                data[el.name] = el.checked;
            }
        } else {
            data[el.name] = el.value;
        }
    });
    return data;
}

function saveAddFarmerDraft() {
    var data = collectAddFarmerFormData();
    if (!data) return;
    try { sessionStorage.setItem(ADD_FARMER_DRAFT_KEY, JSON.stringify(data)); } catch (e) {}
}

function restoreAddFarmerDraft() {
    var form = document.getElementById('addFarmerForm');
    if (!form) return false;
    var raw;
    try { raw = sessionStorage.getItem(ADD_FARMER_DRAFT_KEY); } catch (e) { return false; }
    if (!raw) return false;

    var data;
    try { data = JSON.parse(raw); } catch (e) { return false; }

    var restoredAnything = false;
    Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || el.name === 'farmer_id' || !(el.name in data)) return;
        if (el.type === 'checkbox') {
            if (el.name.slice(-2) === '[]') {
                el.checked = Array.isArray(data[el.name]) && data[el.name].indexOf(el.value) !== -1;
            } else {
                el.checked = !!data[el.name];
            }
        } else if (el.value !== data[el.name]) {
            el.value = data[el.name] || '';
        }
        restoredAnything = true;
    });

    // Re-sync dependent UI (e.g. Spouse field greyed out if Single) after restore
    if (typeof applySpouseFieldState === 'function') {
        applySpouseFieldState('civil_status', 'spouse_name');
    }

    return restoredAnything;
}

function clearAddFarmerDraft() {
    try { sessionStorage.removeItem(ADD_FARMER_DRAFT_KEY); } catch (e) {}
}

function initAddFarmerDraftPersistence() {
    var form = document.getElementById('addFarmerForm');
    if (!form || form.dataset.draftBound) return;
    form.dataset.draftBound = '1';

    form.addEventListener('input', saveAddFarmerDraft);
    form.addEventListener('change', saveAddFarmerDraft);
    form.addEventListener('submit', clearAddFarmerDraft); // saved for real — draft no longer needed

    // If a draft exists (e.g. this is a reload after an accidental refresh),
    // restore it and reopen the modal automatically — no action needed from
    // the person, their entries are just still there.
    if (restoreAddFarmerDraft()) {
        document.getElementById('addFarmerModal')?.classList.add('active');
    }
}

document.addEventListener('DOMContentLoaded', initAddFarmerDraftPersistence);
document.addEventListener('page:loaded', initAddFarmerDraftPersistence);

function openAddFarmerModal() {
    // FIX: this used to call form.reset() unconditionally every time,
    // which meant an accidental outside-click close + reopen wiped
    // everything the person had typed. Now it only resets if the form
    // is already empty (i.e. this really is a fresh open), so
    // accidentally closing and reopening preserves your entries.
    var form = document.getElementById('addFarmerForm');
    if (form && !hasUnsavedFarmerData()) {
        form.reset();
        niaAdminGoStep1();
        clearAddFarmerDraft();
    }
    document.getElementById('addFarmerModal')?.classList.add('active');
}

// ── Detect unsaved data so we don't nag on an already-empty form ──
function hasUnsavedFarmerData() {
    var form = document.getElementById('addFarmerForm');
    if (!form) return false;
    var fields = form.querySelectorAll('input[type="text"], input[type="date"], input[type="number"], input[type="email"], input[type="tel"], textarea, select');
    for (var i = 0; i < fields.length; i++) {
        var f = fields[i];
        if (f.id === 'admin_reg_farmer_id') continue; // auto-filled, doesn't count
        if (f.type === 'checkbox' || f.type === 'radio') continue;
        if (f.tagName === 'SELECT' && f.selectedIndex > 0 && f.value) return true;
        if (f.tagName !== 'SELECT' && f.value && f.value.trim() !== '') return true;
    }
    var checkboxes = form.querySelectorAll('input[type="checkbox"]:checked');
    return checkboxes.length > 0;
}

// ── Close with a confirmation if there's unsaved data ─────────────
function closeAddFarmerModal() {
    if (hasUnsavedFarmerData()) {
        if (!confirm('You have unsaved entries. Close this form anyway?')) return;
        clearAddFarmerDraft(); // they explicitly chose to discard — don't restore it next time
    }
    farmersCloseModal('addFarmerModal');
}

function niaAdminGoStep1() {
    document.getElementById('niaAdminStep1').style.display = 'block';
    document.getElementById('niaAdminStep2').style.display = 'none';
    document.getElementById('niaAdminStep1Btns').style.display = 'flex';
    document.getElementById('niaAdminStep2Btns').style.display = 'none';
}

function niaAdminGoStep2() {
    var required = [
        'admin_reg_farmer_id', 'admin_reg_name', 'admin_reg_address',
        'admin_reg_contact',   'admin_reg_dob',  'admin_reg_birthplace', 'admin_reg_area'
    ];
    var labels = {
        admin_reg_farmer_id:  'Farmer ID',
        admin_reg_name:       'Full Name',
        admin_reg_address:    'Address',
        admin_reg_contact:    'Contact Number',
        admin_reg_dob:        'Date of Birth',
        admin_reg_birthplace: 'Birthplace',
        admin_reg_area:       'Irrigation Area',
    };
    var missing = required.filter(function(id) {
        var el = document.getElementById(id);
        return !el || !el.value.trim();
    });
    if (missing.length > 0) {
        alert('Please fill in: ' + missing.map(function(id) { return labels[id]; }).join(', '));
        return;
    }

    var username = (document.getElementById('admin_reg_username')?.value || '').trim();
    var password = document.getElementById('admin_reg_password')?.value || '';
    var confirm  = document.getElementById('admin_reg_confirm')?.value  || '';
    if (username) {
        if (!password) {
            alert('Please enter a password for the portal account.');
            return;
        }
        if (password.length < 6) {
            alert('Password must be at least 6 characters.');
            return;
        }
        if (password !== confirm) {
            alert('Passwords do not match.');
            return;
        }
    }

    var dob = document.getElementById('admin_reg_dob')?.value;
    if (dob) {
        var age = Math.floor((Date.now() - new Date(dob)) / (365.25 * 24 * 3600 * 1000));
        var ageEl = document.getElementById('admin_reg_age');
        if (ageEl && (!ageEl.value || parseInt(ageEl.value) === 0)) {
            ageEl.value = age > 0 ? age : '';
        }
    }

    var name    = document.getElementById('admin_reg_name')?.value.trim()    || '_______________';
    var address = document.getElementById('admin_reg_address')?.value.trim() || '_______________';
    var area    = document.getElementById('admin_reg_area')?.value            || '_______________';

    var setEl = function(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val;
    };
    setEl('ag2_name',             name);
    setEl('ag2_addr',             address);
    setEl('ag2_area',             area);
    setEl('ag2_area2',            area);
    setEl('ag2_sig',              name);
    setEl('admin_reg_pledge_area',   area);
    setEl('admin_reg_approval_area', area);

    document.getElementById('niaAdminStep1').style.display = 'none';
    document.getElementById('niaAdminStep2').style.display = 'block';
    document.getElementById('niaAdminStep1Btns').style.display = 'none';
    document.getElementById('niaAdminStep2Btns').style.display = 'flex';
}

function rejectReg(regId) {
    var note = prompt('Reason for rejection (optional):');
    if (note === null) return;
    var form = document.getElementById('approveForm' + regId);
    if (!form) return;
    var rejectUrl = form.dataset.rejectUrl;
    if (rejectUrl) form.action = rejectUrl;
    var noteInput = form.querySelector('input[name=review_note]');
    if (noteInput) noteInput.value = note;
    form.submit();
}

function setFarmerStatus(status, btn) {
    document.querySelectorAll('#statusFilterAll .filter-chip').forEach(function(c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#farmersTable tbody tr').forEach(function(row) {
        var rowStatus = row.dataset.status || '';
        row.style.display = (status === 'all' || rowStatus === status) ? '' : 'none';
    });
}

function farmersApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr').forEach(function(row) {
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

function farmersToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        // addFarmerModal goes through the guarded close (confirms if there's
        // unsaved data) — this was the main way people lost entered data,
        // since Escape used to close it unconditionally like the others.
        if (document.getElementById('addFarmerModal')?.classList.contains('active')) {
            closeAddFarmerModal();
            return;
        }
        ['viewFarmerModal','editFarmerModal',
         'editHistoryModal','viewRegFormModal']
            .forEach(function(id) {
                document.getElementById(id)?.classList.remove('active');
            });
    }
});

// ── Registration history bulk-select (moved from farmers.blade.php inline script) ──
function toggleAllHistory(masterCb) {
    document.querySelectorAll('.history-cb').forEach(function(cb) { cb.checked = masterCb.checked; });
    updateHistorySelection();
}

function updateHistorySelection() {
    var checked = document.querySelectorAll('.history-cb:checked');
    var all     = document.querySelectorAll('.history-cb');
    var bar     = document.getElementById('historyBulkBar');
    var master  = document.getElementById('selectAllHistory');
    document.getElementById('historySelectedCount').textContent = checked.length + ' selected';
    bar.style.display = checked.length > 0 ? 'flex' : 'none';
    document.getElementById('historyDeleteIds').value = Array.from(checked).map(function(c) { return c.value; }).join(',');
    if (master) master.checked = all.length > 0 && checked.length === all.length;
}

function clearHistorySelection() {
    document.querySelectorAll('.history-cb').forEach(function(cb) { cb.checked = false; });
    var master = document.getElementById('selectAllHistory');
    if (master) master.checked = false;
    updateHistorySelection();
}

function prepareHistoryDelete(form) {
    var ids = document.getElementById('historyDeleteIds').value;
    if (!ids) { alert('Please select at least one record.'); return false; }
    return confirm('Delete ' + document.querySelectorAll('.history-cb:checked').length + ' selected record(s)?');
}

// ── Live age calculation (Register New Farmer modal) ───────────
// The nia-form-field partial doesn't support a custom onchange attribute,
// so this attaches the listener via JS instead of touching that shared
// partial (used across admin/collector/public — don't want to risk it).
function calcAgeFromDob(dobId, ageId) {
    var dobEl = document.getElementById(dobId);
    var ageEl = document.getElementById(ageId);
    if (!dobEl || !ageEl || !dobEl.value) return;
    var age = Math.floor((Date.now() - new Date(dobEl.value)) / (365.25 * 24 * 3600 * 1000));
    if (age > 0) ageEl.value = age;
}

function initAgeAutoCalc() {
    var dobEl = document.getElementById('admin_reg_dob');
    if (!dobEl || dobEl.dataset.ageAutoCalcBound) return; // avoid double-binding
    dobEl.dataset.ageAutoCalcBound = '1';
    dobEl.addEventListener('change', function () {
        calcAgeFromDob('admin_reg_dob', 'admin_reg_age');
    });
}

document.addEventListener('DOMContentLoaded', initAgeAutoCalc);
document.addEventListener('page:loaded', initAgeAutoCalc);

// ── Spouse field reacts to Civil Status; children field never does ──
// "Single" (or blank) disables + clears Spouse Name, since a single
// person has no spouse to record. No. of Children is deliberately left
// alone regardless of civil status — a single person can still have
// children (e.g. through adoption), so that field always stays optional
// and editable no matter what Civil Status is selected.
function applySpouseFieldState(statusId, spouseId) {
    var statusEl = document.getElementById(statusId);
    var spouseEl = document.getElementById(spouseId);
    if (!statusEl || !spouseEl) return;

    var isSingle = statusEl.value === 'Single' || statusEl.value === '';
    spouseEl.disabled = isSingle;
    if (isSingle) {
        spouseEl.value = '';
        spouseEl.placeholder = 'N/A — not applicable for Single';
        spouseEl.style.background = '#f1f5f9';
        spouseEl.style.cursor = 'not-allowed';
    } else {
        spouseEl.placeholder = 'Spouse full name';
        spouseEl.style.background = '';
        spouseEl.style.cursor = '';
    }
}

function initSpouseFieldToggle(statusId, spouseId) {
    var statusEl = document.getElementById(statusId);
    if (!statusEl || statusEl.dataset.spouseToggleBound) return; // avoid double-binding
    statusEl.dataset.spouseToggleBound = '1';
    statusEl.addEventListener('change', function () {
        applySpouseFieldState(statusId, spouseId);
    });
    applySpouseFieldState(statusId, spouseId); // run once on load too
}

function initAllSpouseToggles() {
    initSpouseFieldToggle('civil_status', 'spouse_name');       // Add Farmer modal
    initSpouseFieldToggle('ef_civil_status', 'ef_spouse');      // Edit Farmer modal
}

document.addEventListener('DOMContentLoaded', initAllSpouseToggles);
document.addEventListener('page:loaded', initAllSpouseToggles);

// ══════════════════════════════════════════════════════════════
// Farmers page (All Farmers / My Submissions tabs, Register Farmer
// modal) — merged in here instead of a separate file. Behavior is
// unchanged from before; this used to live inline in farmers.blade.php.
//
// NOTE: this redefines switchTab() below, replacing the earlier
// switchTab() further up this file (the one targeting .quick-tab-btn).
// That earlier version was already unused dead code on this page —
// the collector Farmers page markup uses .tab-btn/.tab-content, not
// .quick-tab-btn — so this is an intentional, harmless override, not
// a new bug. Leaving both in place rather than deleting the earlier
// one, since I haven't confirmed no other page still relies on it.
// ══════════════════════════════════════════════════════════════

// ── Tab switching (Farmers page) ───────────────────────────────
function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function(t){ t.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function(b){ b.classList.remove('active'); });
    document.getElementById(tabId).classList.add('active');
    if (btn) btn.classList.add('active');
}

// ── View farmer ───────────────────────────────────────────────
function viewFarmer(f) {
    var rows = [
        ['Farmer ID', f.farmer_id],
        ['Name', f.name],
        ['Irrigation Area', f.irrigation_area || '—'],
        ['Contact', f.contact || '—'],
        ['Status', f.status || 'Active'],
        ['Farm Size', f.farm_size ? f.farm_size + ' ha' : '—'],
        ['Crop Type', f.crop_type || '—'],
        ['Address', f.address || '—'],
        ['Total Paid', '₱' + parseFloat(f.total_paid || 0).toLocaleString('en-PH', {minimumFractionDigits:2})],
    ];
    document.getElementById('viewFarmerBody').innerHTML =
        '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
        + rows.map(function(r){
            return '<tr style="border-bottom:1px solid #f0f7f2;">'
                + '<td style="padding:8px 10px;color:#7f8c8d;font-weight:600;white-space:nowrap;">' + r[0] + '</td>'
                + '<td style="padding:8px 10px;color:#1a2e1a;font-weight:500;">' + r[1] + '</td>'
                + '</tr>';
          }).join('')
        + '</table>';
    document.getElementById('viewFarmerModal').classList.add('active');
}

// ── Toggle farmer status ──────────────────────────────────────
function toggleStatus(farmerId, current) {
    var newStatus = current === 'Active' ? 'Inactive' : 'Active';
    if (!confirm('Change status to ' + newStatus + '?')) return;
    document.getElementById('sf_farmer_id').value = farmerId;
    document.getElementById('sf_status').value    = newStatus;
    document.getElementById('statusForm').submit();
}

// ── Filters (Farmers page) ─────────────────────────────────────
function collFarmerSetFilter(key, val, btn) {
    document.querySelectorAll('#statusFilter .filter-chip').forEach(function(c){ c.classList.remove('active'); });
    btn.classList.add('active');
    var url = new URL(window.location.href);
    if (val) url.searchParams.set(key, val);
    else url.searchParams.delete(key);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

function applyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr').forEach(function(row){
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

// ── Open registration modal ───────────────────────────────────
function openRegisterModal() {
    document.getElementById('collRegForm')?.reset();
    collRegGoStep1();
    document.getElementById('registerModal').classList.add('active');
    // Reset pledge area texts
    document.getElementById('coll_reg_pledge_area').textContent   = '_______________';
    document.getElementById('coll_reg_approval_area').textContent = '_______________';
}

// ── NIA Step 2 ────────────────────────────────────────────────
function collRegGoStep2() {
    var required = ['coll_reg_farmer_id','coll_reg_name','coll_reg_address','coll_reg_contact','coll_reg_dob','coll_reg_birthplace'];
    var labels   = {
        coll_reg_farmer_id: 'Farmer ID', coll_reg_name: 'Full Name',
        coll_reg_address: 'Address',     coll_reg_contact: 'Contact',
        coll_reg_dob: 'Date of Birth',   coll_reg_birthplace: 'Birthplace'
    };
    var missing = required.filter(function(id){ var el=document.getElementById(id); return !el||!el.value.trim(); });
    if (missing.length > 0) { alert('Please fill in: ' + missing.map(function(id){ return labels[id]; }).join(', ')); return; }

    var area = document.getElementById('coll_reg_area');
    if (!area || !area.value) { alert('Please select Irrigation Area.'); return; }

    // Auto-calc age
    var dob = document.getElementById('coll_reg_dob')?.value;
    if (dob) {
        var age = Math.floor((Date.now() - new Date(dob)) / (365.25*24*3600*1000));
        var ageEl = document.getElementById('coll_reg_age');
        if (ageEl && age > 0) ageEl.value = age;
    }

    // Fill agreement placeholders
    var name    = document.getElementById('coll_reg_name')?.value.trim()    || '_______________';
    var address = document.getElementById('coll_reg_address')?.value.trim() || '_______________';
    var areaVal = area.value || '_______________';

    function s(id, v){ var e=document.getElementById(id); if(e) e.textContent=v; }
    s('coll_ag_name',  name);
    s('coll_ag_addr',  address);
    s('coll_ag_area',  areaVal + " Irrigators' Association, Inc.");
    s('coll_ag_area2', areaVal);
    s('coll_ag_sig',   name);

    document.getElementById('collRegStep1').style.display = 'none';
    document.getElementById('collRegStep2').style.display = 'block';
    document.getElementById('collStep1Btns').style.display = 'none';
    document.getElementById('collStep2Btns').style.display = 'flex';

    var s2n=document.getElementById('collStep2Num'), s2l=document.getElementById('collStep2Lbl'), ln=document.getElementById('collStepLine');
    if(s2n){ s2n.style.background='linear-gradient(135deg,#2ecc71,#16a34a)'; s2n.style.color='#fff'; s2n.style.boxShadow='0 3px 8px rgba(46,204,113,.35)'; }
    if(s2l) s2l.style.color='#16a34a';
    if(ln)  ln.style.background='#86efac';
}

// ── NIA Step 1 (back) ─────────────────────────────────────────
function collRegGoStep1() {
    document.getElementById('collRegStep1').style.display = 'block';
    document.getElementById('collRegStep2').style.display = 'none';
    document.getElementById('collStep1Btns').style.display = 'flex';
    document.getElementById('collStep2Btns').style.display = 'none';

    var s2n=document.getElementById('collStep2Num'), s2l=document.getElementById('collStep2Lbl'), ln=document.getElementById('collStepLine');
    if(s2n){ s2n.style.background='#e2e8f0'; s2n.style.color='#94a3b8'; s2n.style.boxShadow='none'; }
    if(s2l) s2l.style.color='#94a3b8';
    if(ln)  ln.style.background='#e2e8f0';
}

// ── Tab restore from URL (Farmers page) ────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    var tab = new URLSearchParams(window.location.search).get('tab');
    if (tab === 'submissions') {
        var btn = document.querySelector('[onclick*="tab-submissions"]');
        if (btn) switchTab('tab-submissions', btn);
    }
});

// ── Live age auto-calc as soon as Date of Birth is picked (Register Farmer modal) ─────
// Reuses the same calcAgeFromDob(dobId, ageId) helper defined above
// for the admin form — just wired to this modal's own coll_reg_dob /
// coll_reg_age fields. The field stays editable afterward; this only
// pre-fills it, same as the admin form does.
function initCollAgeAutoCalc() {
    var dobEl = document.getElementById('coll_reg_dob');
    if (!dobEl || dobEl.dataset.ageAutoCalcBound) return; // avoid double-binding
    dobEl.dataset.ageAutoCalcBound = '1';
    dobEl.addEventListener('change', function () {
        if (typeof calcAgeFromDob === 'function') {
            calcAgeFromDob('coll_reg_dob', 'coll_reg_age');
        }
    });
}
document.addEventListener('DOMContentLoaded', initCollAgeAutoCalc);
document.addEventListener('page:loaded', initCollAgeAutoCalc);

// ── Close modal on ESC (Farmers page) ──────────────────────────
document.addEventListener('keydown', function(e){
    if (e.key==='Escape'){
        ['viewFarmerModal','registerModal'].forEach(function(id){
            document.getElementById(id)?.classList.remove('active');
        });
    }
});

function closeModal(id){ document.getElementById(id)?.classList.remove('active'); }