// Admin Contributions page (resources/views/admin/contributions.blade.php).
// Filters reload the page with query strings read by Admin\ContributionController::index().

function contributionsEsc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function contributionsMoney(n) {
    return '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function contributionsOpenModal(id) {
    document.getElementById(id)?.classList.add('active');
}

function contributionsCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

// ── View modal ────────────────────────────────────────────────
function openView(c) {
    if (!document.getElementById('viewContributionModal')) return;

    // Kept for printViewContribution().
    window._lastViewedContribution = c;

    var fld = function (label, val) {
        return '<div style="margin-bottom:10px;">'
            + '<span style="font-size:10px;font-weight:700;color:#475569;text-transform:uppercase;display:block;">' + label + '</span>'
            + '<span style="font-size:13px;font-weight:600;color:#1e293b;">' + contributionsEsc(val || '—') + '</span>'
            + '</div>';
    };
    document.getElementById('viewBody').innerHTML = '<div style="padding:16px 20px;display:grid;grid-template-columns:1fr 1fr;gap:8px;">'
        + fld('Receipt #', c.receipt_no)
        + fld('Invoice No.', c.invoice_no)
        + fld('Farmer', c.farmer_name || c.farmer_id)
        + fld('Date', c.contribution_date)
        + fld('Season', c.cropping_season)
        + fld('Amount', contributionsMoney(c.amount))
        + fld('Status', c.status)
        + fld('Payment Method', c.payment_method)
        + fld('Remarks', c.remarks)
        + (c.status === 'Voided' ? fld('Void Reason', c.void_reason) + fld('Voided On', (c.voided_at || '').slice(0, 10)) : '')
        + '</div>';
    contributionsOpenModal('viewContributionModal');
}

// ── Printable receipt (View modal and Add-modal preview) ──────
function buildPrintableReceiptHtml(data) {
    var row = function (label, val) {
        if (!val) return '';
        return '<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;border-bottom:1px dotted #e2f0e8;">'
            + '<span style="color:#456849;">' + label + '</span>'
            + '<span style="font-weight:700;color:#1a2e1a;text-align:right;max-width:60%;">' + contributionsEsc(val) + '</span></div>';
    };
    var css = [
        '@page { size: 8.5in 4.25in; margin: 0.25in; }',
        'body { font-family: "Courier New", monospace; margin: 0; color: #1a2e1a; font-size: 11px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }',
        '.wrap { display: flex; gap: 18px; }',
        '.col { flex: 1; }',
        '.hd { text-align: center; border-bottom: 2px dashed #d1e8d9; padding-bottom: 8px; margin-bottom: 8px; }',
        '.hd img { width: 34px; height: 34px; object-fit: contain; }',
        '.hd h1 { font-size: 15px; color: #166534; letter-spacing: 1.5px; margin: 2px 0; }',
        '.hd p { font-size: 9px; color: #475569; margin: 0; }',
        '.hd .rcpt { font-size: 12px; font-weight: 800; color: #15803d; margin-top: 5px; letter-spacing: 1px; }',
        '.hd .inv { font-size: 8.5px; color: #5b6676; margin-top: 1px; letter-spacing: .5px; }',
        '.total { display: flex; justify-content: space-between; align-items: center; margin-top: 8px; padding-top: 8px; border-top: 2px dashed #d1e8d9; font-size: 13px; font-weight: 900; }',
        '.total .amt { color: #166534; }',
        '.void { margin-bottom: 8px; padding: 6px; border: 2px solid #b42a1d; color: #b42a1d; font-size: 14px; font-weight: 900; text-align: center; letter-spacing: 3px; }',
    ].join('\n');

    return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Receipt ' + contributionsEsc(data.receipt_no) + '</title>'
        + '<style>' + css + '</style></head><body>'
        // A voided receipt can still be reprinted for the record, clearly marked so it isn't mistaken for a valid one.
        + (data.status === 'Voided' ? '<div class="void">VOIDED' + (data.void_reason ? ' — ' + contributionsEsc(data.void_reason) : '') + '</div>' : '')
        + '<div class="wrap"><div class="col">'
        + '<div class="hd"><img src="' + printLogoUrl() + '" alt="BFIA"><h1>BFIA PORTAL</h1><p>Barbaza Farmers Irrigators Association</p>'
        + '<div class="rcpt">' + contributionsEsc(data.receipt_no) + '</div>'
        + (data.invoice_no ? '<div class="inv">Invoice No. ' + contributionsEsc(data.invoice_no) + '</div>' : '')
        + '</div>'
        + row('Farmer', data.farmer_name || data.farmer_id)
        + row('Date', data.contribution_date)
        + row('Season', data.cropping_season)
        + '</div><div class="col">'
        + row('Payment Method', data.payment_method)
        + row('Status', data.status)
        + row('Remarks', data.remarks)
        + '<div class="total"><span>Amount</span><span class="amt">' + contributionsMoney(data.amount) + '</span></div>'
        + '</div></div></body></html>';
}

function printReceiptHtml(data) {
    printHtmlInPopup(buildPrintableReceiptHtml(data), 'width=780,height=420');
}

function printViewContribution() {
    if (window._lastViewedContribution) printReceiptHtml(window._lastViewedContribution);
}

// Prints what is currently typed in the Add Contribution form (nothing is saved yet).
function printAddPreview() {
    var val = function (id) { return document.getElementById(id)?.value || ''; };
    printReceiptHtml({
        receipt_no: val('a_receipt_no'),
        invoice_no: val('a_invoice_no'),
        farmer_name: val('a_farmer_id') ? val('farmerSearch') : '',
        contribution_date: val('a_date'),
        cropping_season: val('a_season'),
        payment_method: val('a_method'),
        status: val('a_status') || 'Paid',
        remarks: val('a_remarks'),
        amount: parseFloat(val('a_amount')) || 0,
    });
}

// ── Edit / delete modals ──────────────────────────────────────
function openEdit(c) {
    if (!document.getElementById('editContributionModal')) return;

    var set = function (id, value) {
        var el = document.getElementById(id);
        if (el) el.value = value ?? '';
    };
    set('e_id', c.id);
    set('e_receipt_display', c.receipt_no);
    set('e_farmer_display', c.farmer_id);
    set('e_date', c.contribution_date);
    set('e_amount', c.amount);
    set('e_remarks', c.remarks);
    set('e_season', c.cropping_season);
    set('e_status', c.status);
    set('e_method', c.payment_method);

    // Setting .value doesn't fire "change", so the QR box is synced here.
    toggleGcashQr('e_method', 'e_gcash_qr_wrap');
    contributionsOpenModal('editContributionModal');
}

// "Void" button in the contributions table (voidContributionModal, posts to Admin\ContributionController::void).
function contributionsConfirmVoid(id, receipt) {
    document.getElementById('void_id').value = id;
    document.getElementById('void_receipt').textContent = receipt;
    document.getElementById('void_reason').value = '';
    contributionsOpenModal('voidContributionModal');
}

// ── Filters ───────────────────────────────────────────────────
function contributionsReload(url) {
    url.searchParams.delete('filter');
    url.searchParams.set('page', 1);
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

function setStatus(status, btn) {
    document.querySelectorAll('.filter-chip').forEach(function (c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    var url = new URL(window.location.href);
    if (status === 'all') url.searchParams.delete('status');
    else url.searchParams.set('status', status);
    contributionsReload(url);
}

function contributionsApplyFilters() {
    var url = new URL(window.location.href);
    var params = { search: 'searchInput', from: 'dateFrom', to: 'dateTo' };
    Object.keys(params).forEach(function (key) {
        var value = (document.getElementById(params[key])?.value || '').trim();
        if (value) url.searchParams.set(key, value);
        else url.searchParams.delete(key);
    });
    contributionsReload(url);
}

function contributionsSearchKeydown(e) {
    if (e.key === 'Enter') contributionsApplyFilters();
}

function contributionsClearDateFilter() {
    var url = new URL(window.location.href);
    url.searchParams.delete('from');
    url.searchParams.delete('to');
    contributionsReload(url);
}

function adminContribGoPage(page) {
    if (page < 1) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

// ── Farmer search dropdown in the Add Contribution modal ──────
// The farmer list is printed into <script id="farmerData" type="application/json"> by the view.
var _farmerData = [];
var _farmerHighlight = -1;

function initFarmerData() {
    var el = document.getElementById('farmerData');
    if (!el) return;
    try {
        _farmerData = JSON.parse(el.textContent);
    } catch (e) {
        _farmerData = [];
    }
}

document.addEventListener('DOMContentLoaded', initFarmerData);
document.addEventListener('page:loaded', initFarmerData);

// Focus shows the list without touching the current pick.
function openFarmerDropdown() {
    renderFarmerDropdown(document.getElementById('farmerSearch').value);
}

// Typing clears a previous pick until a farmer is chosen from the list again.
function filterFarmerDropdown(q) {
    document.getElementById('a_farmer_id').value = '';
    renderFarmerDropdown(q);
    updateAddPreview();
}

function renderFarmerDropdown(q) {
    var dd = document.getElementById('farmerDropdown');
    var term = q.trim().toLowerCase();
    var matches = term === ''
        ? _farmerData
        : _farmerData.filter(function (f) {
            return f.name.toLowerCase().includes(term) || f.id.toLowerCase().includes(term);
        });

    _farmerHighlight = -1;

    dd.innerHTML = matches.length === 0
        ? '<div class="farmer-dropdown-empty">No farmers found.</div>'
        : matches.map(function (f) {
            return '<div class="farmer-dropdown-item" data-id="' + contributionsEsc(f.id) + '" data-name="' + contributionsEsc(f.name) + '"'
                + ' onmousedown="selectFarmer(this.dataset.id, this.dataset.name)">'
                + '<span class="fdi-name">' + contributionsEsc(f.name) + '</span>'
                + '<span class="fdi-id">' + contributionsEsc(f.id) + '</span>'
                + '</div>';
        }).join('');

    dd.style.display = 'block';
}

function selectFarmer(id, name) {
    document.getElementById('a_farmer_id').value = id;
    document.getElementById('farmerSearch').value = name;
    document.getElementById('farmerDropdown').style.display = 'none';
    updateAddPreview();
}

function farmerSearchKeydown(e) {
    var dd = document.getElementById('farmerDropdown');
    if (dd.style.display === 'none') return;
    var items = dd.querySelectorAll('.farmer-dropdown-item');
    if (!items.length) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        _farmerHighlight = Math.min(_farmerHighlight + 1, items.length - 1);
        highlightFarmerItem(items);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        _farmerHighlight = Math.max(_farmerHighlight - 1, 0);
        highlightFarmerItem(items);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (_farmerHighlight >= 0 && items[_farmerHighlight]) {
            selectFarmer(items[_farmerHighlight].dataset.id, items[_farmerHighlight].dataset.name);
        }
    } else if (e.key === 'Escape') {
        dd.style.display = 'none';
    }
}

function highlightFarmerItem(items) {
    items.forEach(function (el, i) {
        el.classList.toggle('highlighted', i === _farmerHighlight);
        if (i === _farmerHighlight) el.scrollIntoView({ block: 'nearest' });
    });
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('#farmerSearch') && !e.target.closest('#farmerDropdown')) {
        var dd = document.getElementById('farmerDropdown');
        if (dd) dd.style.display = 'none';
    }
});

// ── Add modal + live receipt preview ──────────────────────────
function updateAddPreview() {
    if (!document.getElementById('arv_receipt')) return;

    var val = function (id) { return document.getElementById(id)?.value || ''; };
    var status = val('a_status') || 'Paid';
    var remarks = val('a_remarks').trim();

    document.getElementById('arv_receipt').textContent = val('a_receipt_no') || '—';
    document.getElementById('arv_farmer').textContent = val('a_farmer_id') ? val('farmerSearch') : '—';
    document.getElementById('arv_date').textContent = val('a_date') || '—';
    document.getElementById('arv_season').textContent = val('a_season') || '—';
    document.getElementById('arv_method').textContent = val('a_method') || '—';
    document.getElementById('arv_amount').textContent = contributionsMoney(parseFloat(val('a_amount')) || 0);

    var statusEl = document.getElementById('arv_status');
    statusEl.textContent = status;
    statusEl.className = 'rv-' + status.toLowerCase();

    document.getElementById('arv_remarks_row').style.display = remarks ? 'flex' : 'none';
    document.getElementById('arv_remarks').textContent = remarks;
}

function openAdd() {
    document.getElementById('a_farmer_id').value = '';
    document.getElementById('farmerSearch').value = '';
    var dd = document.getElementById('farmerDropdown');
    if (dd) dd.style.display = 'none';
    contributionsOpenModal('addContributionModal');
    updateAddPreview();
    toggleGcashQr('a_method', 'a_gcash_qr_wrap');
}

// The Add form needs a farmer picked from the list; the hidden a_farmer_id input can't use "required".
function contributionsValidateAdd(form) {
    if (!form.querySelector('#a_farmer_id').value) {
        alert('Please select a farmer from the list.');
        document.getElementById('farmerSearch')?.focus();
        return false;
    }
    return true;
}

// Shows the GCash QR uploaded on the Settings page when GCash is the payment method.
function toggleGcashQr(methodSelectId, wrapId) {
    var select = document.getElementById(methodSelectId);
    var wrap = document.getElementById(wrapId);
    if (!select || !wrap) return;
    wrap.style.display = select.value === 'GCash' ? 'block' : 'none';
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        ['addContributionModal', 'editContributionModal', 'voidContributionModal', 'viewContributionModal']
            .forEach(contributionsCloseModal);
    }
});
