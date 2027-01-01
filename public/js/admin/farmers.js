// Admin Farmers page: tabs, filters and the view/edit modals.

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

// ── Paper Form tab of the two view windows ────────────────────
var farmersViewed = {}; // window id → the farmer or registration it shows

function farmersShowTab(modalId, tab) {
    var modal = document.getElementById(modalId);
    var frame = modal.querySelector('.paper-view');
    var paper = tab === 'paper';
    if (paper) frame.srcdoc = RegisterForm.paperFormHtml(farmersViewed[modalId]);
    frame.hidden = !paper;
    modal.querySelector('.modal-body').hidden = paper;
    modal.querySelector('.modal-content').classList.toggle('shows-paper', paper);
    modal.querySelectorAll('[data-view-tab]').forEach(function (button) {
        button.setAttribute('aria-pressed', String(button.dataset.viewTab === tab));
    });
}

function farmersPrintPaper(modalId) {
    printHtmlInPopup(RegisterForm.paperFormHtml(farmersViewed[modalId]), 'width=840,height=920');
}

// ── View / edit modals ────────────────────────────────────────
function farmersSahi(f) {
    return [f.sahi_aktwal ? 'Aktwal nga nagapanguma' : '', f.sahi_ginasuhulan ? 'May ginasuhulan' : ''].filter(Boolean).join(', ');
}

function farmersLandHtml(rows) {
    if (!rows || !rows.length) return '';
    var head = ['Ngalan sang IA', 'TSAG/ Sector No.', 'Turn-out No.', 'Lot No.', 'Kalaparon sang lote', 'Mairigahan', 'Indi mairigahan', 'Rason'];
    var keys = ['ia_name', 'sector_no', 'turnout_no', 'lot_no', 'area', 'irrigated', 'not_irrigated', 'reason'];
    return '<div style="padding:0 24px 20px;overflow-x:auto;"><div style="font-size:11px;font-weight:700;color:#566566;margin-bottom:6px;">Listahan sang duta nga gina-uma</div>'
        + '<table style="width:100%;min-width:620px;border-collapse:collapse;font-size:12px;"><thead><tr>'
        + head.map(function (h) { return '<th style="padding:6px;border:1px solid rgba(120,140,130,.45);text-align:left;">' + h + '</th>'; }).join('')
        + '</tr></thead><tbody>'
        + rows.map(function (row) {
            return '<tr>' + keys.map(function (k) { return '<td style="padding:6px;border:1px solid rgba(120,140,130,.45);">' + farmersEsc(row[k] || '') + '</td>'; }).join('') + '</tr>';
        }).join('')
        + '</tbody></table></div>';
}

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
        ['Edad (Asawa)', f.spouse_age],
        ['No. of Children', f.num_children],
        ['Posisyon sa IA', f.position_in_ia],
        ['Palangitan-an magluwas sa pagpanguma', f.other_livelihood],
        ['Sahi sang Pagpanguma', farmersSahi(f)],
        ['Tenurial Status', f.tenurial_status],
        ['Irrigators\' Association', f.association_name],
        ['Pirma sang Aplikante', f.applicant_signature],
        ['Ginrekomenda ni', f.recommended_by],
        ['Miting sang Hunta Direkta', f.board_meeting_date],
        ['Petsa sang Kasugtanan', f.agreement_date],
        ['Banwa (Kasugtanan)', f.agreement_town],
        ['Irrigation System', f.irrigation_system],
        ['Pirma sang Bana/Asawa', f.spouse_signature],
        ['Pirma sang Saksi/Tag-iya', f.witness_signature],
        ['Membership', f.membership_status],
        ['Total Paid', '₱' + Number(f.total_paid || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })],
    ];
    var html = '<div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:14px;">';
    fields.forEach(function (pair) {
        html += '<div><span style="font-size:11px;font-weight:700;color:#566566;display:block;">' + pair[0] + '</span>'
            + '<span>' + farmersEsc(pair[1] === null || pair[1] === undefined || pair[1] === '' ? '—' : pair[1]) + '</span></div>';
    });
    html += '<div><span style="font-size:11px;font-weight:700;color:#566566;display:block;">Status</span>'
        + '<span class="status-badge ' + farmersEsc(status.toLowerCase()) + '">' + farmersEsc(status) + '</span></div>';
    document.getElementById('viewFarmerBody').innerHTML = html + '</div>' + farmersLandHtml(f.land_parcels);
    farmersViewed.viewFarmerModal = f;
    farmersShowTab('viewFarmerModal', 'details');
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
    set('ef_position', f.position_in_ia);
    set('ef_spouse_age', f.spouse_age);
    set('ef_livelihood', f.other_livelihood);
    set('ef_association', f.association_name);
    set('ef_signature', f.applicant_signature);
    set('ef_recommended', f.recommended_by);
    set('ef_board_date', f.board_meeting_date);
    set('ef_agreement_date', f.agreement_date);
    set('ef_agreement_town', f.agreement_town);
    set('ef_irrigation_system', f.irrigation_system);
    set('ef_spouse_signature', f.spouse_signature);
    set('ef_witness_signature', f.witness_signature);
    document.getElementById('ef_sahi_aktwal').checked = !!f.sahi_aktwal;
    document.getElementById('ef_sahi_ginasuhulan').checked = !!f.sahi_ginasuhulan;

    var landRows = f.land_parcels || [];
    document.querySelectorAll('#ef_land input').forEach(function (input) {
        var match = /land_parcels\[(\d+)\]\[(\w+)\]/.exec(input.name);
        input.value = (landRows[match[1]] && landRows[match[1]][match[2]]) || '';
    });
    RegisterForm.landTotals(document.querySelector('#ef_land [data-land-table]'));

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

// A farmer with payment records can't be deleted (the server refuses too), because the records would go with them.
function farmersConfirmDelete(form) {
    var count = parseInt(form.dataset.contributions, 10) || 0;
    if (count > 0) {
        alert(form.dataset.name + ' has ' + count + ' payment record(s), which must be kept, so they can\'t be deleted.'
            + '\n\nTo remove them from active use, click Edit and set their status to Inactive.');
        return false;
    }
    return confirm('Delete ' + form.dataset.name + '? This cannot be undone.');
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
            + '<span style="font-size:10px;font-weight:700;color:#475569;text-transform:uppercase;display:block;">' + label + '</span>'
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
        + fld('Edad (Asawa)', reg.spouse_age)
        + fld('No. of Children', reg.num_children)
        + fld('Posisyon sa IA', reg.position_in_ia)
        + fld('Palangitan-an magluwas sa pagpanguma', reg.other_livelihood)
        + fld('Sahi sang Pagpanguma', farmersSahi(reg))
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
        + fld('Irrigators\' Association', reg.association_name)
        + fld('Pirma sang Aplikante', reg.applicant_signature)
        + fld('Ginrekomenda ni', reg.recommended_by)
        + fld('Miting sang Hunta Direkta', reg.board_meeting_date)
        + fld('Petsa sang Kasugtanan', reg.agreement_date)
        + fld('Banwa (Kasugtanan)', reg.agreement_town)
        + fld('Irrigation System', reg.irrigation_system)
        + fld('Pirma sang Bana/Asawa', reg.spouse_signature)
        + fld('Pirma sang Saksi/Tag-iya', reg.witness_signature)
        + fld('Review Note', reg.review_note)
        + '</div>' + farmersLandHtml(reg.land_parcels) + '</div>';
    farmersViewed.viewRegFormModal = reg;
    farmersShowTab('viewRegFormModal', 'details');
    document.getElementById('viewRegFormModal')?.classList.add('active');
}

// Changing an approved registration to Rejected removes the farmer, unless they already have payment records.
function farmersConfirmHistoryChange() {
    var newStatus = document.getElementById('eh_status').value;
    if (editHistoryOriginalStatus === 'approved' && newStatus === 'rejected') {
        return confirm('Rejecting an approved registration removes ' + document.getElementById('eh_farmer_name').value
            + ' from the farmers list. If they already have payment records, this is refused and nothing changes. Continue?');
    }
    return true;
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
    form.requestSubmit();
}

// ── All Farmers filters ───────────────────────────────────────
var farmersStatusFilter = '';

function setFarmerStatus(status) {
    farmersStatusFilter = status;
    farmersApplyFilters();
}

function farmersApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr[data-status]').forEach(function (row) {
        var show = (!search || row.textContent.toUpperCase().includes(search))
            && (!farmersStatusFilter || row.dataset.status === farmersStatusFilter);
        row.style.display = show ? '' : 'none';
    });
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
    initSpouseFieldToggle('ef_civil_status', 'ef_spouse');
    farmersStatusFilter = '';
    // Links such as the dashboard's "Farmer" button arrive with ?search=F001.
    if (document.getElementById('searchInput')?.value) farmersApplyFilters();
}

document.addEventListener('DOMContentLoaded', initFarmersPage);
document.addEventListener('page:loaded', initFarmersPage);

document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    ['viewFarmerModal', 'editFarmerModal', 'editHistoryModal', 'viewRegFormModal'].forEach(farmersCloseModal);
});
