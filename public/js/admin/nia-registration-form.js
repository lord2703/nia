// ============================================================
// public/js/admin/nia-registration-form.js
// Shared by admin/farmers.blade.php and collector/farmers.blade.php
// ============================================================

// ── Auto-calculate age from DOB ───────────────────────────────
function niaCalcAge(modalId) {
    var dob = document.getElementById(modalId + '_dob')?.value;
    if (!dob) return;
    var age = Math.floor((Date.now() - new Date(dob)) / (365.25 * 24 * 3600 * 1000));
    var el  = document.getElementById(modalId + '_age');
    if (el && age > 0) el.value = age;
}

// ── Update pledge area text (intro paragraph) ────────────────
function niaUpdatePledgeArea(modalId) {
    var area    = document.getElementById(modalId + '_area')?.value || '_______________';
    var pledgeEl = document.getElementById(modalId + '_pledge_area');
    var approvalEl = document.getElementById(modalId + '_approval_area');
    if (pledgeEl)   pledgeEl.textContent   = area;
    if (approvalEl) approvalEl.textContent = area;
}

// ── Go to Step 2 ─────────────────────────────────────────────
function niaGoStep2(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;

    // Validate required fields
    var required = {
        [modalId + '_name']:      'Ngalan sang Mangunguma (Full Name)',
        [modalId + '_address']:   'Puloy-an / Address',
        [modalId + '_contact']:   'Contact Number',
        [modalId + '_email']:     'Email Address',
        [modalId + '_dob']:       'Petsa (Date of Birth)',
        [modalId + '_area']:      'Irrigation Area',
    };
    var missing = Object.keys(required).filter(function(id) {
        var el = document.getElementById(id);
        return !el || !el.value.trim();
    });
    if (missing.length > 0) {
        alert('Please fill in required fields:\n• ' + missing.map(function(id) { return required[id]; }).join('\n• '));
        return;
    }

    // Auto-calculate age if not yet set
    niaCalcAge(modalId);

    // Populate agreement (Step 2) with live values
    var name    = document.getElementById(modalId + '_name')?.value.trim()    || '_______________';
    var address = document.getElementById(modalId + '_address')?.value.trim() || '_______________';
    var area    = document.getElementById(modalId + '_area')?.value            || '_______________';

    _niaSet(modalId + '_kp_name',  name);
    _niaSet(modalId + '_kp_addr',  address);
    _niaSet(modalId + '_kp_area',  area);
    _niaSet(modalId + '_kp_area2', area);
    _niaSet(modalId + '_kp_sig',   name);

    // Switch steps
    document.getElementById(modalId + '_step1').style.display = 'none';
    document.getElementById(modalId + '_step2').style.display = 'block';

    // Update stepper UI
    _niaStepperActivate(modalId, 2);

    // Scroll to top of modal content
    var step2 = document.getElementById(modalId + '_step2');
    if (step2) step2.scrollTop = 0;
}

// ── Go back to Step 1 ────────────────────────────────────────
function niaGoStep1(modalId) {
    document.getElementById(modalId + '_step1').style.display = 'block';
    document.getElementById(modalId + '_step2').style.display = 'none';
    _niaStepperActivate(modalId, 1);
}

// ── Update stepper indicator ──────────────────────────────────
function _niaStepperActivate(modalId, step) {
    var s2num = document.getElementById(modalId + '_s2num');
    var s2lbl = document.getElementById(modalId + '_s2lbl');
    var line  = document.getElementById(modalId + '_sline');

    if (step === 2) {
        if (s2num) {
            s2num.style.background = 'linear-gradient(135deg,#2ecc71,#16a34a)';
            s2num.style.color      = '#fff';
            s2num.style.boxShadow  = '0 3px 8px rgba(46,204,113,.35)';
        }
        if (s2lbl) s2lbl.style.color      = '#16a34a';
        if (line)  line.style.background  = '#86efac';
    } else {
        if (s2num) {
            s2num.style.background = '#e2e8f0';
            s2num.style.color      = '#94a3b8';
            s2num.style.boxShadow  = 'none';
        }
        if (s2lbl) s2lbl.style.color     = '#94a3b8';
        if (line)  line.style.background = '#e2e8f0';
    }
}

// ── Set text content safely ───────────────────────────────────
function _niaSet(id, text) {
    var el = document.getElementById(id);
    if (el) el.textContent = text;
}

// ── Open the modal (reset to step 1) ─────────────────────────
function openNiaRegModal(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    var form = document.getElementById(modalId + '_form');
    if (form) form.reset();
    niaGoStep1(modalId);
    modal.classList.add('active');
}

// ── Print the agreement (Step 2 content) ─────────────────────
function niaPrintAgreement(modalId) {
    var step2 = document.getElementById(modalId + '_step2');
    if (!step2) return;
    var win = window.open('', '_blank', 'width=820,height:960');
    win.document.write(
        '<!DOCTYPE html><html><head>'
        + '<meta charset="UTF-8"><title>Kasugtanan sa Pagpamiembro</title>'
        + '<style>'
        + 'body{font-family:Georgia,serif;font-size:13px;line-height:1.9;color:#1e293b;padding:40px 60px;}'
        + 'h2{text-align:center;letter-spacing:1px;margin-bottom:4px;}'
        + 'ol{padding-left:20px;}ol li{margin-bottom:8px;}'
        + '.sig-row{display:flex;justify-content:space-between;margin-top:40px;}'
        + '.sig-box{text-align:center;min-width:200px;}'
        + '.sig-line{border-top:1.5px solid #334155;padding-top:6px;font-size:11px;color:#64748b;}'
        + '</style>'
        + '</head><body>' + step2.querySelector('div').innerHTML + '</body></html>'
    );
    win.document.close();
    win.focus();
    win.print();
}

// ── Close all NIA modals on ESC ───────────────────────────────
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.active').forEach(function(m) {
            m.classList.remove('active');
        });
    }
});