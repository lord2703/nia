// ============================================================
// FILE: public/js/admin/farmers.js
// All admin farmers page functions
// ============================================================

// ── Modal helpers ─────────────────────────────────────────────
function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

// ── Tab switching (All / Pending / History) ───────────────────
function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function(t) { t.classList.remove('active'); });
    document.querySelectorAll('.quick-tab-btn').forEach(function(b) { b.classList.remove('active'); });
    var tab = document.getElementById(tabId);
    if (tab) tab.classList.add('active');
    if (btn) btn.classList.add('active');
}

// ── View farmer details ───────────────────────────────────────
function openView(f) {
    var fields = [
        ['Farmer ID',       f.farmer_id],
        ['Name',            f.name],
        ['Irrigation Area', f.irrigation_area],
        ['Contact',         f.contact],
        ['Email',           f.email || '—'],
        ['Farm Size',       f.farm_size ? f.farm_size + ' ha' : '—'],
        ['Crop Type',       f.crop_type || '—'],
        ['Civil Status',    f.civil_status || '—'],
        ['Occupation',      f.occupation || '—'],
        ['Birthplace',      f.birthplace || '—'],
        ['Address',         f.address || '—'],
        ['Tenurial Status', f.tenurial_status || '—'],
        ['Status',          '<span class="status-badge ' + (f.status||'').toLowerCase() + '">' + (f.status||'—') + '</span>'],
        ['Total Paid',      '₱' + Number(f.total_paid||0).toLocaleString('en-PH', {minimumFractionDigits:2})],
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

// ── Edit farmer — populate modal ─────────────────────────────
function openEdit(f) {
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

    document.getElementById('editFarmerModal')?.classList.add('active');
}

// ── Edit registration history ─────────────────────────────────
function openEditHistory(reg) {
    document.getElementById('eh_reg_id').value      = reg.id   || '';
    document.getElementById('eh_farmer_name').value = reg.name || '';
    document.getElementById('eh_status').value      = reg.review_status || 'pending';
    document.getElementById('eh_note').value        = reg.review_note || '';
    document.getElementById('editHistoryModal')?.classList.add('active');
}

// ── Reject registration ───────────────────────────────────────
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

// ── Status filter chips ───────────────────────────────────────
function setFarmerStatus(status, btn) {
    document.querySelectorAll('#statusFilterAll .filter-chip').forEach(function(c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#farmersTable tbody tr').forEach(function(row) {
        var rowStatus = row.dataset.status || '';
        row.style.display = (status === 'all' || rowStatus === status) ? '' : 'none';
    });
}

// ── Search/filter ─────────────────────────────────────────────
function applyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr').forEach(function(row) {
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

// ── Age helper: calculate from date_of_birth string ──────────
// Used in openViewRegForm() — there is no 'age' column in DB.
function calcAge(dob) {
    if (!dob) return null;
    var age = Math.floor((Date.now() - new Date(dob)) / (365.25 * 24 * 3600 * 1000));
    return age > 0 ? String(age) : null;
}

// ── View submitted registration form (read-only) ─────────────
function openViewRegForm(reg) {
    var body = document.getElementById('viewRegFormBody');
    if (!body) return;

    var fld = function(label, val) {
        return '<div><span style="font-size:10px;font-weight:700;color:#64748b;display:block;text-transform:uppercase;letter-spacing:.4px;">'
             + label + '</span><span style="font-size:13px;color:#1e293b;font-weight:600;">' + (val || '—') + '</span></div>';
    };

    body.innerHTML =
        '<div style="padding:20px 24px;">'
        + '<div style="background:linear-gradient(135deg,#16a34a,#2ecc71);color:#fff;border-radius:10px;padding:14px 18px;margin-bottom:16px;display:flex;align-items:center;gap:12px;">'
        + '<div style="width:42px;height:42px;background:rgba(255,255,255,.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:900;flex-shrink:0;">'
        + (reg.name || '?').charAt(0).toUpperCase()
        + '</div>'
        + '<div><div style="font-size:15px;font-weight:800;">' + (reg.name || '—') + '</div>'
        + '<div style="font-size:12px;opacity:.85;">' + (reg.farmer_id || '—') + ' · ' + (reg.irrigation_area || '—') + '</div></div>'
        + '</div>'

        // ── Section I: Personal Information ──
        + '<div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:6px 0;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:12px;">Personal Information</div>'
        + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">'
        + fld('Farmer ID',       reg.farmer_id)
        + fld('Full Name',       reg.name)
        + fld('Date of Birth',   reg.date_of_birth)
        + fld('Age',             calcAge(reg.date_of_birth))   // ← FIXED: computed from DOB, not reg.age
        + fld('Civil Status',    reg.civil_status)
        + fld('Birthplace',      reg.birthplace)
        + fld('Contact',         reg.contact)
        + fld('Email',           reg.email)
        + '<div style="grid-column:span 2;">' + fld('Address', reg.address) + '</div>'
        + fld('Occupation',      reg.occupation)
        + fld('Education',       reg.education)
        + fld('Spouse Name',     reg.spouse_name)
        + fld('No. of Children', reg.num_children)
        + '</div>'

        // ── Section II: Farm Information ──
        + '<div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:6px 0;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:12px;">Farm Information</div>'
        + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:14px;">'
        + fld('Irrigation Area', reg.irrigation_area)
        + fld('Farm Size',       reg.farm_size ? reg.farm_size + ' ha' : null)
        + fld('Crop Type',       reg.crop_type)
        + fld('Position in IA',  reg.position_in_ia)
        + '</div>'

        // ── Section III: Tenurial & Membership ──
        + '<div style="font-size:10px;font-weight:800;color:#16a34a;text-transform:uppercase;letter-spacing:.8px;padding:6px 0;border-bottom:2px solid rgba(22,163,74,.15);margin-bottom:12px;">Tenurial &amp; Membership</div>'
        + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">'
        + fld('Tenurial Status', reg.tenurial_status)
        + fld('Owner Name',      reg.owner_name)
        + fld('Membership Fee',  reg.membership_fee_paid ? '₱' + Number(reg.membership_fee_paid).toLocaleString('en-PH', {minimumFractionDigits:2}) : null)
        + fld('Receipt No.',     reg.receipt_no)
        + fld('Date of Payment', reg.date_of_payment)
        + fld('Status',          reg.status)
        + '</div>'
        + '</div>';

    document.getElementById('viewRegFormModal')?.classList.add('active');
}

// ── Add Farmer: open modal + reset to step 1 ─────────────────
function openAddFarmerModal() {
    var form = document.getElementById('addFarmerForm');
    if (form) form.reset();
    niaAdminGoStep1();
    document.getElementById('addFarmerModal')?.classList.add('active');
}

// ── NIA 2-step: go to step 2 ─────────────────────────────────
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

    // Auto-calc age
    var dob = document.getElementById('admin_reg_dob')?.value;
    if (dob) {
        var age = Math.floor((Date.now() - new Date(dob)) / (365.25 * 24 * 3600 * 1000));
        var ageEl = document.getElementById('admin_reg_age');
        if (ageEl) ageEl.value = age;
    }

    // Fill agreement placeholders
    var name    = document.getElementById('admin_reg_name')?.value    || '_______________';
    var areaVal = document.getElementById('admin_reg_area')?.value    || '_______________';
    ['ag2_name', 'ag2_name2', 'ag2_sig'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.textContent = name;
    });
    ['ag2_area', 'ag2_area2'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.textContent = areaVal + " Irrigators' Association, Inc.";
    });

    // Show step 2
    document.getElementById('niaAdminStep1').style.display       = 'none';
    document.getElementById('niaAdminStep2').style.display       = 'block';
    document.getElementById('niaAdminStep1Btns').style.display   = 'none';
    document.getElementById('niaAdminStep2Btns').style.display   = 'flex';

    // Update stepper UI
    var s2  = document.getElementById('niaStep2Indicator')?.querySelector('div');
    var lbl = document.getElementById('niaStep2Indicator')?.querySelectorAll('div')[1];
    var ln  = document.getElementById('niaStepLine');
    if (s2)  { s2.style.background = 'linear-gradient(135deg,#2ecc71,#16a34a)'; s2.style.color = '#fff'; s2.style.boxShadow = '0 3px 10px rgba(46,204,113,.35)'; }
    if (lbl) lbl.style.color = '#16a34a';
    if (ln)  ln.style.background = '#86efac';
}

// ── NIA 2-step: go back to step 1 ────────────────────────────
function niaAdminGoStep1() {
    document.getElementById('niaAdminStep1').style.display     = 'block';
    document.getElementById('niaAdminStep2').style.display     = 'none';
    document.getElementById('niaAdminStep1Btns').style.display = 'flex';
    document.getElementById('niaAdminStep2Btns').style.display = 'none';

    // Reset stepper UI
    var s2  = document.getElementById('niaStep2Indicator')?.querySelector('div');
    var lbl = document.getElementById('niaStep2Indicator')?.querySelectorAll('div')[1];
    var ln  = document.getElementById('niaStepLine');
    if (s2)  { s2.style.background = '#e2e8f0'; s2.style.color = '#94a3b8'; s2.style.boxShadow = 'none'; }
    if (lbl) lbl.style.color = '#94a3b8';
    if (ln)  ln.style.background = '#e2e8f0';
}

// ── Close modals on outside click / Escape ────────────────────
document.addEventListener('click', function(e) {
    ['viewFarmerModal','editFarmerModal','addFarmerModal','editHistoryModal','viewRegFormModal'].forEach(function(id) {
        var m = document.getElementById(id);
        if (m && e.target === m) m.classList.remove('active');
    });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        ['viewFarmerModal','editFarmerModal','addFarmerModal','editHistoryModal','viewRegFormModal'].forEach(function(id) {
            document.getElementById(id)?.classList.remove('active');
        });
    }
});

// ── Tab init from URL param ───────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    var tab = new URLSearchParams(window.location.search).get('tab');
    if (tab === 'pending') {
        var btn = document.querySelector('[onclick*="tab-pending"]');
        if (btn) switchTab('tab-pending', btn);
    } else if (tab === 'history') {
        var btn = document.querySelector('[onclick*="tab-history"]');
        if (btn) switchTab('tab-history', btn);
    }
});