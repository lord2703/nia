// Collector Farmers page (collector/farmers.blade.php): All Farmers / My Submissions tabs and the
// Register Farmer modal, which posts to Collector\FarmerController::store() for admin review.

function collFarmersCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function collFarmersSwitchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function (t) { t.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
    document.getElementById(tabId)?.classList.add('active');
    if (btn) btn.classList.add('active');
}

function viewFarmer(f) {
    var rows = [
        ['Farmer ID', f.farmer_id],
        ['Name', f.name],
        ['Irrigation Area', f.irrigation_area],
        ['Contact', f.contact],
        ['Status', f.status || 'Active'],
        ['Farm Size', f.farm_size ? f.farm_size + ' ha' : ''],
        ['Crop Type', f.crop_type],
        ['Address', f.address],
        ['Total Paid', '₱' + parseFloat(f.total_paid || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })],
    ];
    document.getElementById('viewFarmerBody').innerHTML = '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
        + rows.map(function (r) {
            return '<tr style="border-bottom:1px solid #f0f7f2;">'
                + '<td style="padding:8px 10px;color:#566566;font-weight:600;white-space:nowrap;">' + r[0] + '</td>'
                + '<td style="padding:8px 10px;color:#1a2e1a;font-weight:500;">' + collectorEsc(r[1] || '—') + '</td>'
                + '</tr>';
        }).join('')
        + '</table>';
    document.getElementById('viewFarmerModal').classList.add('active');
}

// Activate/Deactivate button; posts #statusForm to Collector\FarmerController::updateStatus().
function toggleStatus(farmerId, current) {
    var newStatus = current === 'Active' ? 'Inactive' : 'Active';
    if (!confirm('Change status to ' + newStatus + '?')) return;
    document.getElementById('sf_farmer_id').value = farmerId;
    document.getElementById('sf_status').value = newStatus;
    document.getElementById('statusForm').submit();
}

// Status chips reload the list with ?status= (filtered on the server, paginated).
function collFarmerSetFilter(key, val, btn) {
    document.querySelectorAll('#statusFilter .filter-chip').forEach(function (c) { c.classList.remove('active'); });
    btn.classList.add('active');
    var url = new URL(window.location.href);
    if (val) url.searchParams.set(key, val);
    else url.searchParams.delete(key);
    url.searchParams.delete('page');
    url.searchParams.delete('tab');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

// Search narrows the rows already on the page.
function collFarmersApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr[data-farmer]').forEach(function (row) {
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

// ── Register Farmer modal ─────────────────────────────────────
function openRegisterModal() {
    document.getElementById('collRegForm')?.reset();
    collRegGoStep1();
    document.getElementById('coll_reg_pledge_area').textContent = '_______________';
    document.getElementById('coll_reg_approval_area').textContent = '_______________';
    collApplySpouseFieldState();
    document.getElementById('registerModal').classList.add('active');
}

function collSetStepper(step) {
    var num = document.getElementById('collStep2Num');
    var lbl = document.getElementById('collStep2Lbl');
    var line = document.getElementById('collStepLine');
    var active = step === 2;
    if (num) {
        num.style.background = active ? 'linear-gradient(135deg,#15803d,#166534)' : '#e2e8f0';
        num.style.color = active ? '#fff' : '#94a3b8';
        num.style.boxShadow = active ? '0 3px 8px rgba(46,204,113,.35)' : 'none';
    }
    if (lbl) lbl.style.color = active ? '#16a34a' : '#94a3b8';
    if (line) line.style.background = active ? '#86efac' : '#e2e8f0';
}

function collCalcAge() {
    var dob = document.getElementById('coll_reg_dob');
    var ageEl = document.getElementById('coll_reg_age');
    if (!dob || !ageEl || !dob.value) return;
    var age = Math.floor((Date.now() - new Date(dob.value)) / (365.25 * 24 * 3600 * 1000));
    if (age > 0) ageEl.value = age;
}

function collRegGoStep2() {
    var labels = {
        coll_reg_name: 'Full Name',
        coll_reg_address: 'Address',
        coll_reg_contact: 'Contact',
        coll_reg_dob: 'Date of Birth',
        coll_reg_birthplace: 'Birthplace',
        coll_reg_area: 'Irrigation Area',
    };
    var missing = Object.keys(labels).filter(function (id) {
        var el = document.getElementById(id);
        return !el || !el.value.trim();
    });
    if (missing.length > 0) {
        alert('Please fill in: ' + missing.map(function (id) { return labels[id]; }).join(', '));
        return;
    }

    collCalcAge();

    var name = document.getElementById('coll_reg_name').value.trim();
    var area = document.getElementById('coll_reg_area').value;
    var set = function (id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value;
    };
    set('coll_ag_name', name);
    set('coll_ag_addr', document.getElementById('coll_reg_address').value.trim());
    set('coll_ag_area', area + " Irrigators' Association, Inc.");
    set('coll_ag_area2', area);
    set('coll_ag_sig', name);

    document.getElementById('collRegStep1').style.display = 'none';
    document.getElementById('collRegStep2').style.display = 'block';
    document.getElementById('collStep1Btns').style.display = 'none';
    document.getElementById('collStep2Btns').style.display = 'flex';
    collSetStepper(2);
}

function collRegGoStep1() {
    document.getElementById('collRegStep1').style.display = 'block';
    document.getElementById('collRegStep2').style.display = 'none';
    document.getElementById('collStep1Btns').style.display = 'flex';
    document.getElementById('collStep2Btns').style.display = 'none';
    collSetStepper(1);
}

// "Single" (or blank) civil status disables the Spouse Name field.
function collApplySpouseFieldState() {
    var statusEl = document.getElementById('civil_status');
    var spouseEl = document.getElementById('spouse_name');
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

function initCollectorFarmersPage() {
    var form = document.getElementById('collRegForm');
    if (!form || form.dataset.bound) return;
    form.dataset.bound = '1';

    document.getElementById('coll_reg_dob')?.addEventListener('change', collCalcAge);
    document.getElementById('civil_status')?.addEventListener('change', collApplySpouseFieldState);
    document.getElementById('coll_reg_area')?.addEventListener('change', function () {
        var area = this.value || '_______________';
        document.getElementById('coll_reg_pledge_area').textContent = area;
        document.getElementById('coll_reg_approval_area').textContent = area;
    });
    collApplySpouseFieldState();

    // Reopen the modal after a failed submit so the error and the typed values are visible.
    if (form.dataset.hasErrors === '1') {
        document.getElementById('registerModal').classList.add('active');
    }
}

document.addEventListener('DOMContentLoaded', initCollectorFarmersPage);
document.addEventListener('page:loaded', initCollectorFarmersPage);

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') ['viewFarmerModal', 'registerModal'].forEach(collFarmersCloseModal);
});
