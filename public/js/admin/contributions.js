function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function openModal(id) {
    document.getElementById(id)?.classList.add('active');
}

function openView(c) {
    if (!document.getElementById('viewContributionModal')) return;

    var fld = function (label, val) {
        return '<div style="margin-bottom:10px;">'
            + '<span style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;display:block;">' + label + '</span>'
            + '<span style="font-size:13px;font-weight:600;color:#1e293b;">' + (val || '—') + '</span>'
            + '</div>';
    };
    var html = '<div style="padding:16px 20px;display:grid;grid-template-columns:1fr 1fr;gap:8px;">'
        + fld('Receipt #', c.receipt_no)
        + fld('Farmer', (c.farmer_name || c.farmer_id))
        + fld('Date', c.contribution_date)
        + fld('Season', c.cropping_season)
        + fld('Amount', '₱' + Number(c.amount).toLocaleString('en-PH', { minimumFractionDigits: 2 }))
        + fld('Status', c.status)
        + fld('Payment Method', c.payment_method)
        + fld('Remarks', c.remarks)
        + '</div>';
    document.getElementById('viewBody').innerHTML = html;
    document.getElementById('viewContributionModal')?.classList.add('active');
}

function openEdit(c) {
    if (!document.getElementById('editContributionModal')) return;

    document.getElementById('e_id').value = c.id;
    document.getElementById('e_receipt').value = c.receipt_no;
    document.getElementById('e_farmer').value = c.farmer_id;
    document.getElementById('e_receipt_display').value = c.receipt_no;
    document.getElementById('e_farmer_display').value = c.farmer_id;
    document.getElementById('e_date').value = c.contribution_date;
    document.getElementById('e_amount').value = c.amount;
    document.getElementById('e_remarks').value = c.remarks || '';

    var setOpt = function (id, val) {
        var el = document.getElementById(id);
        if (el) el.value = val || '';
    };
    setOpt('e_season', c.cropping_season);
    setOpt('e_status', c.status);
    setOpt('e_method', c.payment_method);

    // Setting .value via JS doesn't fire 'change', so sync manually here —
    // otherwise the QR would only show/hide correctly for the NEXT edit,
    // not this one.
    if (typeof toggleGcashQr === 'function') {
        toggleGcashQr('e_method', 'e_gcash_qr_wrap');
    }

    document.getElementById('editContributionModal')?.classList.add('active');
}

function confirmDelete(id, receipt) {
    document.getElementById('del_id').value = id;
    document.getElementById('del_receipt').textContent = receipt;
    document.getElementById('deleteContributionModal')?.classList.add('active');
}

function setStatus(status, btn) {
    document.querySelectorAll('.filter-chip').forEach(function (c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    var url = new URL(window.location.href);
    if (status === 'all') url.searchParams.delete('status');
    else url.searchParams.set('status', status);
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function applyFilters() {
    var search = document.getElementById('searchInput')?.value || '';
    var from = document.getElementById('dateFrom')?.value || '';
    var to = document.getElementById('dateTo')?.value || '';
    var url = new URL(window.location.href);
    if (search) url.searchParams.set('search', search); else url.searchParams.delete('search');
    if (from) url.searchParams.set('from', from); else url.searchParams.delete('from');
    if (to) url.searchParams.set('to', to); else url.searchParams.delete('to');
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

function clearDateFilter() {
    var url = new URL(window.location.href);
    url.searchParams.delete('from');
    url.searchParams.delete('to');
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
}

// ── Pagination (fixed: previous version referenced a nonexistent #totalPages element) ──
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

// ── Add-Contribution farmer search dropdown ──────────────────
var _farmerData = [];
var _farmerHighlight = -1;

// FIX: this used to be a bare IIFE that only ran once, when contributions.js
// was first parsed by the browser. Since this script loads once globally
// and never re-fetches on AJAX navigation, arriving at this page via the
// sidebar (rather than a hard refresh) meant #farmerData either didn't
// exist yet or held stale/empty data from whatever page loaded first —
// so the dropdown always said "No farmers found" regardless of how many
// farmers actually existed. Now it re-reads on every page load and every
// AJAX navigation, always picking up the current page's actual data.
function initFarmerData() {
    var el = document.getElementById('farmerData');
    if (!el) return; // not on a page with this dropdown
    try {
        _farmerData = JSON.parse(el.textContent);
    } catch (e) {
        _farmerData = [];
    }
}

document.addEventListener('DOMContentLoaded', initFarmerData);
document.addEventListener('page:loaded', initFarmerData);

function openFarmerDropdown() {
    filterFarmerDropdown(document.getElementById('farmerSearch').value);
}

function filterFarmerDropdown(q) {
    var dd = document.getElementById('farmerDropdown');
    var term = q.trim().toLowerCase();
    var matches = term === ''
        ? _farmerData
        : _farmerData.filter(function (f) {
            return f.name.toLowerCase().includes(term) || f.id.toLowerCase().includes(term);
        });

    _farmerHighlight = -1;

    if (matches.length === 0) {
        dd.innerHTML = '<div class="farmer-dropdown-empty">No farmers found.</div>';
    } else {
        dd.innerHTML = matches.map(function (f, idx) {
            return '<div class="farmer-dropdown-item" data-id="' + f.id + '" data-name="' + f.name + '" data-idx="' + idx + '" onmousedown="selectFarmer(\'' + f.id.replace(/'/g, "\\'") + '\',\'' + f.name.replace(/'/g, "\\'") + '\')">'
                + '<span class="fdi-name">' + f.name + '</span>'
                + '<span class="fdi-id">' + f.id + '</span>'
                + '</div>';
        }).join('');
    }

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
            var el = items[_farmerHighlight];
            selectFarmer(el.dataset.id, el.dataset.name);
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
    var wrap = document.getElementById('farmerSearch')?.closest('div[style*="position:relative"]')?.parentElement;
    if (wrap && !wrap.contains(e.target)) {
        var dd = document.getElementById('farmerDropdown');
        if (dd) dd.style.display = 'none';
    }
});

function updateAddPreview() {
    var receipt = document.getElementById('a_receipt_no')?.value || '—';
    var date = document.getElementById('a_date')?.value || '—';
    var season = document.getElementById('a_season')?.value || '—';
    var method = document.getElementById('a_method')?.value || '—';
    var remarks = document.getElementById('a_remarks')?.value || '';
    var status = document.getElementById('a_status')?.value || 'Paid';
    var amount = parseFloat(document.getElementById('a_amount')?.value) || 0;
    var farmerId = document.getElementById('a_farmer_id')?.value || '';
    var farmerSearch = document.getElementById('farmerSearch')?.value || '';
    var farmerTxt = farmerId ? farmerSearch : '—';

    document.getElementById('arv_receipt').textContent = receipt;
    document.getElementById('arv_farmer').textContent = farmerTxt;
    document.getElementById('arv_date').textContent = date;
    document.getElementById('arv_season').textContent = season || '—';
    document.getElementById('arv_method').textContent = method || '—';
    document.getElementById('arv_amount').textContent = '₱' + amount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    var statusEl = document.getElementById('arv_status');
    statusEl.textContent = status;
    statusEl.className = '';
    if (status === 'Paid') statusEl.className = 'rv-paid';
    if (status === 'Pending') statusEl.className = 'rv-pending';
    if (status === 'Overdue') statusEl.className = 'rv-overdue';

    var remarksRow = document.getElementById('arv_remarks_row');
    if (remarks.trim()) {
        remarksRow.style.display = 'flex';
        document.getElementById('arv_remarks').textContent = remarks;
    } else {
        remarksRow.style.display = 'none';
    }
}

function openAdd() {
    document.getElementById('a_farmer_id').value = '';
    document.getElementById('farmerSearch').value = '';
    var dd = document.getElementById('farmerDropdown');
    if (dd) dd.style.display = 'none';
    openModal('addContributionModal');
    updateAddPreview();
    if (typeof toggleGcashQr === 'function') {
        toggleGcashQr('a_method', 'a_gcash_qr_wrap');
    }
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        ['addContributionModal', 'editContributionModal', 'deleteContributionModal', 'viewContributionModal']
            .forEach(function (id) {
                document.getElementById(id)?.classList.remove('active');
            });
    }
});

// ── Show/hide the GCash QR reference when payment method changes ──
function toggleGcashQr(methodSelectId, wrapId) {
    var select = document.getElementById(methodSelectId);
    var wrap = document.getElementById(wrapId);
    if (!select || !wrap) return;
    wrap.style.display = select.value === 'GCash' ? 'block' : 'none';
}