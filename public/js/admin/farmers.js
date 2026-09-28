// Admin Farmers page (resources/views/admin/farmers.blade.php): tabs, filters,
// Register Farmer modal (posts to Admin\FarmerController::store) and the view/edit modals.

function farmersEsc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function farmersCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function (t) { t.classList.remove('active'); });
    document.querySelectorAll('.quick-tab-btn').forEach(function (b) { b.classList.remove('active'); });
    document.getElementById(tabId)?.classList.add('active');
    if (btn) btn.classList.add('active');
}

// ── View / edit modals ────────────────────────────────────────
function openFarmerView(f) {
    var status = f.status || '—';
    var fields = [
        ['Farmer ID', f.farmer_id],
        ['Name', f.name],
        ['Irrigation Area', f.irrigation_area],
        ['Contact', f.contact],
        ['Email', f.email],
        ['Date of Birth', f.date_of_birth],
        ['Farm Size', f.farm_size ? f.farm_size + ' ha' : ''],
        ['Crop Type', f.crop_type],
        ['Civil Status', f.civil_status],
        ['Occupation', f.occupation],
        ['Education', f.education],
        ['Birthplace', f.birthplace],
        ['Address', f.address],
        ['Spouse', f.spouse_name],
        ['No. of Children', f.num_children],
        ['Tenurial Status', f.tenurial_status],
        ['Membership', f.membership_status],
        ['Total Paid', '₱' + Number(f.total_paid || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })],
    ];
    var html = '<div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:14px;">';
    fields.forEach(function (pair) {
        html += '<div><span style="font-size:11px;font-weight:700;color:#7f8c8d;display:block;">' + pair[0] + '</span>'
            + '<span>' + farmersEsc(pair[1] === null || pair[1] === undefined || pair[1] === '' ? '—' : pair[1]) + '</span></div>';
    });
    html += '<div><span style="font-size:11px;font-weight:700;color:#7f8c8d;display:block;">Status</span>'
        + '<span class="status-badge ' + farmersEsc(status.toLowerCase()) + '">' + farmersEsc(status) + '</span></div>';
    document.getElementById('viewFarmerBody').innerHTML = html + '</div>';
    document.getElementById('viewFarmerModal')?.classList.add('active');
}

function openFarmerEdit(f) {
    var set = function (id, value) {
        var el = document.getElementById(id);
        if (el) el.value = value ?? '';
    };
    set('ef_farmer_id', f.farmer_id);
    set('ef_name', f.name);
    set('ef_contact', f.contact);
    set('ef_email', f.email);
    set('ef_dob', f.date_of_birth);
    set('ef_address', f.address);
    set('ef_farm_size', f.farm_size);
    set('ef_occupation', f.occupation);
    set('ef_spouse', f.spouse_name);
    set('ef_children', f.num_children);
    set('ef_total_paid', f.total_paid);
    set('ef_mem_fee', f.membership_fee_paid);
    set('ef_receipt_no', f.receipt_no);
    set('ef_date_pay', f.date_of_payment);
    set('ef_notes', f.notes);
    set('ef_tenurial', f.tenurial_status);
    set('ef_crop_type', f.crop_type);
    set('ef_status', f.status);
    set('ef_civil_status', f.civil_status);

    // The area list only holds active areas; a farmer in a deactivated area keeps theirs.
    var area = document.getElementById('ef_area');
    if (area && f.irrigation_area && !Array.from(area.options).some(function (o) { return o.value === f.irrigation_area; })) {
        area.add(new Option(f.irrigation_area + ' (inactive)', f.irrigation_area));
    }
    set('ef_area', f.irrigation_area);

    // Setting .value doesn't fire "change", so the Spouse field state is synced here.
    applySpouseFieldState('ef_civil_status', 'ef_spouse');
    if (f.spouse_name && !document.getElementById('ef_spouse').disabled) set('ef_spouse', f.spouse_name);

    document.getElementById('editFarmerModal')?.classList.add('active');
}

// Deleting a farmer also deletes their contributions (foreign key cascade), so the prompt says so.
function farmersConfirmDelete(form) {
    var count = parseInt(form.dataset.contributions, 10) || 0;
    var message = 'Delete ' + form.dataset.name + '?';
    if (count > 0) {
        message += '\n\nThis also permanently deletes their ' + count + ' contribution record(s) and payment history.';
    }
    return confirm(message);
}

var editHistoryOriginalStatus = '';

function openEditHistory(reg) {
    editHistoryOriginalStatus = reg.review_status || '';
    document.getElementById('eh_reg_id').value = reg.id || '';
    document.getElementById('eh_farmer_name').value = reg.name || '';
    document.getElementById('eh_status').value = reg.review_status || 'pending';
    document.getElementById('eh_note').value = reg.review_note || '';
    document.getElementById('editHistoryModal')?.classList.add('active');
}

function openViewRegForm(reg) {
    var fld = function (label, val) {
        if (val === null || val === undefined || val === '') return '';
        return '<div style="margin-bottom:10px;">'
            + '<span style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;display:block;">' + label + '</span>'
            + '<span style="font-size:13px;font-weight:600;color:#1e293b;">' + farmersEsc(val) + '</span>'
            + '</div>';
    };
    document.getElementById('viewRegFormBody').innerHTML = '<div style="padding:16px 20px;">'
        + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">'
        + fld('Farmer ID', reg.farmer_id)
        + fld('Full Name', reg.name)
        + fld('Contact', reg.contact)
        + fld('Email', reg.email)
        + fld('Date of Birth', reg.date_of_birth)
        + fld('Birthplace', reg.birthplace)
        + fld('Civil Status', reg.civil_status)
        + fld('Occupation', reg.occupation)
        + fld('Education', reg.education)
        + fld('Spouse', reg.spouse_name)
        + fld('No. of Children', reg.num_children)
        + fld('Address', reg.address)
        + fld('Irrigation Area', reg.irrigation_area)
        + fld('Farm Size', reg.farm_size ? reg.farm_size + ' ha' : null)
        + fld('Crop Type', reg.crop_type)
        + fld('Tenurial Status', reg.tenurial_status)
        + fld('Owner Name', reg.owner_name)
        + fld('Owner Address', reg.owner_address)
        + fld('Membership Fee', reg.membership_fee_paid ? '₱' + Number(reg.membership_fee_paid).toLocaleString('en-PH', { minimumFractionDigits: 2 }) : null)
        + fld('Receipt No.', reg.receipt_no)
        + fld('Date of Payment', reg.date_of_payment)
        + fld('Review Note', reg.review_note)
        + '</div></div>';
    document.getElementById('viewRegFormModal')?.classList.add('active');
}

// Admin\FarmerController::editHistory() deletes the farmer (and their contributions)
// when an approved registration is changed to Rejected.
function farmersConfirmHistoryChange() {
    var newStatus = document.getElementById('eh_status').value;
    if (editHistoryOriginalStatus === 'approved' && newStatus === 'rejected') {
        return confirm('Rejecting an approved registration removes ' + document.getElementById('eh_farmer_name').value
            + ' from the farmers list and permanently deletes all of their contribution records. Continue?');
    }
    return true;
}

// ── Register Farmer draft ─────────────────────────────────────
// The form is saved to sessionStorage as it is typed, so a page refresh doesn't lose it.
// sessionStorage is cleared when the browser closes.
var ADD_FARMER_DRAFT_KEY = 'nia_add_farmer_draft';

function saveAddFarmerDraft() {
    var form = document.getElementById('addFarmerForm');
    if (!form) return;
    var data = {};
    Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || el.name === 'farmer_id' || el.name === '_token' || el.name === 'receipt_no') return;
        if (el.type === 'checkbox') {
            if (el.name.slice(-2) === '[]') {
                data[el.name] = data[el.name] || [];
                if (el.checked) data[el.name].push(el.value);
            } else {
                data[el.name] = el.checked;
            }
        } else {
            data[el.name] = el.value;
        }
    });
    try {
        sessionStorage.setItem(ADD_FARMER_DRAFT_KEY, JSON.stringify(data));
    } catch (e) {}
}

function restoreAddFarmerDraft() {
    var form = document.getElementById('addFarmerForm');
    var data = null;
    try {
        data = JSON.parse(sessionStorage.getItem(ADD_FARMER_DRAFT_KEY) || 'null');
    } catch (e) {}
    if (!form || !data) return false;

    var restored = false;
    Array.prototype.forEach.call(form.elements, function (el) {
        if (!el.name || !(el.name in data)) return;
        if (el.type === 'checkbox') {
            el.checked = el.name.slice(-2) === '[]'
                ? Array.isArray(data[el.name]) && data[el.name].indexOf(el.value) !== -1
                : !!data[el.name];
            if (el.checked) restored = true;
        } else {
            el.value = data[el.name] || '';
            if (el.value && el.tagName !== 'SELECT') restored = true;
        }
    });
    applySpouseFieldState('civil_status', 'spouse_name');
    return restored;
}

function clearAddFarmerDraft() {
    try {
        sessionStorage.removeItem(ADD_FARMER_DRAFT_KEY);
    } catch (e) {}
}

function initAddFarmerForm() {
    var form = document.getElementById('addFarmerForm');
    if (!form || form.dataset.bound) return;
    form.dataset.bound = '1';

    form.addEventListener('input', saveAddFarmerDraft);
    form.addEventListener('change', saveAddFarmerDraft);
    form.addEventListener('submit', clearAddFarmerDraft);

    document.getElementById('admin_reg_dob')?.addEventListener('change', function () {
        calcAgeFromDob('admin_reg_dob', 'admin_reg_age');
    });
    document.getElementById('admin_reg_area')?.addEventListener('change', function () {
        var area = this.value || '_______________';
        document.getElementById('admin_reg_pledge_area').textContent = area;
        document.getElementById('admin_reg_approval_area').textContent = area;
    });

    if (restoreAddFarmerDraft()) {
        document.getElementById('addFarmerModal')?.classList.add('active');
    }
}

// ── Register Farmer modal ─────────────────────────────────────
function openAddFarmerModal() {
    // Reopening keeps what was typed; only an empty form is reset.
    var form = document.getElementById('addFarmerForm');
    if (form && !hasUnsavedFarmerData()) {
        form.reset();
        clearAddFarmerDraft();
    }
    niaAdminGoStep1();
    document.getElementById('addFarmerModal')?.classList.add('active');
}

function hasUnsavedFarmerData() {
    var form = document.getElementById('addFarmerForm');
    if (!form) return false;
    var fields = form.querySelectorAll('input[type="text"], input[type="date"], input[type="number"], input[type="email"], input[type="tel"], textarea, select');
    for (var i = 0; i < fields.length; i++) {
        var f = fields[i];
        if (f.readOnly || f.name === 'status') continue;
        if (f.tagName === 'SELECT' ? (f.selectedIndex > 0 && f.value) : f.value.trim() !== '') return true;
    }
    return form.querySelectorAll('input[type="checkbox"]:checked').length > 0;
}

function closeAddFarmerModal() {
    if (hasUnsavedFarmerData()) {
        if (!confirm('You have unsaved entries. Close this form anyway?')) return;
        document.getElementById('addFarmerForm')?.reset();
        clearAddFarmerDraft();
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
    var labels = {
        admin_reg_name: 'Full Name',
        admin_reg_address: 'Address',
        admin_reg_contact: 'Contact Number',
        admin_reg_dob: 'Date of Birth',
        admin_reg_birthplace: 'Birthplace',
        admin_reg_area: 'Irrigation Area',
    };
    var missing = Object.keys(labels).filter(function (id) {
        var el = document.getElementById(id);
        return !el || !el.value.trim();
    });
    if (missing.length > 0) {
        alert('Please fill in: ' + missing.map(function (id) { return labels[id]; }).join(', '));
        return;
    }

    calcAgeFromDob('admin_reg_dob', 'admin_reg_age');

    var name = document.getElementById('admin_reg_name').value.trim();
    var address = document.getElementById('admin_reg_address').value.trim();
    var area = document.getElementById('admin_reg_area').value;
    var set = function (id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val;
    };
    set('ag2_name', name);
    set('ag2_addr', address);
    set('ag2_area', area);
    set('ag2_area2', area);
    set('ag2_sig', name);
    set('admin_reg_pledge_area', area);
    set('admin_reg_approval_area', area);

    document.getElementById('niaAdminStep1').style.display = 'none';
    document.getElementById('niaAdminStep2').style.display = 'block';
    document.getElementById('niaAdminStep1Btns').style.display = 'none';
    document.getElementById('niaAdminStep2Btns').style.display = 'flex';
}

function calcAgeFromDob(dobId, ageId) {
    var dobEl = document.getElementById(dobId);
    var ageEl = document.getElementById(ageId);
    if (!dobEl || !ageEl || !dobEl.value) return;
    var age = Math.floor((Date.now() - new Date(dobEl.value)) / (365.25 * 24 * 3600 * 1000));
    if (age > 0) ageEl.value = age;
}

// "Single" (or blank) civil status disables the Spouse Name field; No. of Children stays editable.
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
    if (!statusEl || statusEl.dataset.spouseToggleBound) return;
    statusEl.dataset.spouseToggleBound = '1';
    statusEl.addEventListener('change', function () {
        applySpouseFieldState(statusId, spouseId);
    });
    applySpouseFieldState(statusId, spouseId);
}

// ── Pending registrations ─────────────────────────────────────
// Reuses the approve form of that registration, pointed at Admin\FarmerController::reject().
function rejectReg(regId) {
    var note = prompt('Reason for rejection (optional):');
    if (note === null) return;
    var form = document.getElementById('approveForm' + regId);
    if (!form) return;
    form.action = form.dataset.rejectUrl;
    var noteInput = form.querySelector('input[name=review_note]');
    if (noteInput) noteInput.value = note;
    form.submit();
}

// ── All Farmers filters ───────────────────────────────────────
var farmersStatusFilter = 'all';

function setFarmerStatus(status, btn) {
    document.querySelectorAll('#statusFilterAll .filter-chip').forEach(function (c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    farmersStatusFilter = status;
    farmersApplyFilters();
}

function farmersApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr[data-status]').forEach(function (row) {
        var show = (!search || row.textContent.toUpperCase().includes(search))
            && (farmersStatusFilter === 'all' || row.dataset.status === farmersStatusFilter);
        row.style.display = show ? '' : 'none';
    });
}

function farmersToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

// ── Registration history bulk delete ──────────────────────────
function toggleAllHistory(masterCb) {
    document.querySelectorAll('.history-cb').forEach(function (cb) { cb.checked = masterCb.checked; });
    updateHistorySelection();
}

function updateHistorySelection() {
    var checked = document.querySelectorAll('.history-cb:checked');
    var all = document.querySelectorAll('.history-cb');
    var master = document.getElementById('selectAllHistory');
    document.getElementById('historySelectedCount').textContent = checked.length + ' selected';
    document.getElementById('historyBulkBar').style.display = checked.length > 0 ? 'flex' : 'none';
    document.getElementById('historyDeleteIds').value = Array.from(checked).map(function (c) { return c.value; }).join(',');
    if (master) master.checked = all.length > 0 && checked.length === all.length;
}

function clearHistorySelection() {
    document.querySelectorAll('.history-cb').forEach(function (cb) { cb.checked = false; });
    var master = document.getElementById('selectAllHistory');
    if (master) master.checked = false;
    updateHistorySelection();
}

function prepareHistoryDelete() {
    if (!document.getElementById('historyDeleteIds').value) {
        alert('Please select at least one record.');
        return false;
    }
    return confirm('Delete ' + document.querySelectorAll('.history-cb:checked').length + ' selected record(s)?');
}

// ── Page init (first load and after navigate.js swaps) ────────
function initFarmersPage() {
    if (!document.getElementById('farmersTable')) return;
    initAddFarmerForm();
    initSpouseFieldToggle('civil_status', 'spouse_name');
    initSpouseFieldToggle('ef_civil_status', 'ef_spouse');
    farmersStatusFilter = 'all';
    // Links such as the dashboard's "Farmer" button arrive with ?search=F001.
    if (document.getElementById('searchInput')?.value) farmersApplyFilters();
}

document.addEventListener('DOMContentLoaded', initFarmersPage);
document.addEventListener('page:loaded', initFarmersPage);

document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    if (document.getElementById('addFarmerModal')?.classList.contains('active')) {
        closeAddFarmerModal();
        return;
    }
    ['viewFarmerModal', 'editFarmerModal', 'editHistoryModal', 'viewRegFormModal'].forEach(farmersCloseModal);
});
