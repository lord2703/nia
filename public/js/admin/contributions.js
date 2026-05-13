// ============================================================
// FILE: public/js/admin/contributions.js
// FIXES:
//   1. Searchable farmer dropdown (shows 5, scrollable, full search)
//   2. updateAddPreview() reads from hidden input + search box
//   3. Seasons: Wet Season / Dry Season only
//   4. Payment Method: no Bank Transfer
// ============================================================

// ── Modal helpers ─────────────────────────────────────────────
function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

// Alias — some blade templates call openModal() instead of closeModal/openAdd
// This prevents "openModal is not defined" ReferenceError
function openModal(id) {
    document.getElementById(id)?.classList.add('active');
}

function openAdd() {
    // Reset form
    var form = document.getElementById('addContribForm');
    if (form) form.reset();
    // Reset custom farmer dropdown
    document.getElementById('farmerSearch').value = '';
    document.getElementById('a_farmer_id').value  = '';
    document.getElementById('farmerDropdown').style.display = 'none';
    // Reset preview
    updateAddPreview();
    document.getElementById('addContributionModal')?.classList.add('active');
}

// ── View contribution ─────────────────────────────────────────
function openView(c) {
    var fld = function(label, val) {
        return '<div style="margin-bottom:10px;">'
            + '<span style="font-size:10px;font-weight:700;color:#64748b;text-transform:uppercase;display:block;">' + label + '</span>'
            + '<span style="font-size:13px;font-weight:600;color:#1e293b;">' + (val || '—') + '</span>'
            + '</div>';
    };
    var html = '<div style="padding:16px 20px;display:grid;grid-template-columns:1fr 1fr;gap:8px;">'
        + fld('Receipt #',      c.receipt_no)
        + fld('Farmer',         (c.farmer_name || c.farmer_id))
        + fld('Date',           c.contribution_date)
        + fld('Season',         c.cropping_season)
        + fld('Amount',         '₱' + Number(c.amount).toLocaleString('en-PH', {minimumFractionDigits:2}))
        + fld('Status',         c.status)
        + fld('Payment Method', c.payment_method)
        + fld('Remarks',        c.remarks)
        + '</div>';
    document.getElementById('viewBody').innerHTML = html;
    document.getElementById('viewContributionModal')?.classList.add('active');
}

// ── Edit contribution ─────────────────────────────────────────
function openEdit(c) {
    document.getElementById('e_id').value             = c.id;
    document.getElementById('e_receipt').value         = c.receipt_no;
    document.getElementById('e_farmer').value          = c.farmer_id;
    document.getElementById('e_receipt_display').value = c.receipt_no;
    document.getElementById('e_farmer_display').value  = c.farmer_id;
    document.getElementById('e_date').value            = c.contribution_date;
    document.getElementById('e_amount').value          = c.amount;
    document.getElementById('e_remarks').value         = c.remarks || '';

    var setOpt = function(id, val) {
        var el = document.getElementById(id);
        if (el) el.value = val || '';
    };
    setOpt('e_season', c.cropping_season);
    setOpt('e_status', c.status);
    setOpt('e_method', c.payment_method);

    document.getElementById('editContributionModal')?.classList.add('active');
}

// ── Delete contribution ───────────────────────────────────────
function openDelete(id, receipt) {
    document.getElementById('del_id').value      = id;
    document.getElementById('del_receipt').textContent = receipt;
    document.getElementById('deleteContributionModal')?.classList.add('active');
}

// ── Live receipt preview (Add modal) ─────────────────────────
function updateAddPreview() {
    var receipt  = document.getElementById('a_receipt_no')?.value  || '—';
    var date     = document.getElementById('a_date')?.value         || '—';
    var season   = document.getElementById('a_season')?.value       || '—';
    var method   = document.getElementById('a_method')?.value       || '—';
    var status   = document.getElementById('a_status')?.value       || 'Paid';
    var amount   = parseFloat(document.getElementById('a_amount')?.value) || 0;

    // Farmer name comes from the search box display text
    var farmerTxt = document.getElementById('farmerSearch')?.value.trim() || '—';

    var setTxt = function(id, val) {
        var el = document.getElementById(id);
        if (el) el.textContent = val;
    };

    setTxt('prev_receipt', receipt);
    setTxt('prev_farmer',  farmerTxt);
    setTxt('prev_date',    date);
    setTxt('prev_season',  season || '—');
    setTxt('prev_method',  method || '—');
    setTxt('prev_amount',  '₱' + amount.toLocaleString('en-PH', {minimumFractionDigits:2}));
    setTxt('prev_status',  status);

    // Status colour
    var statusEl = document.getElementById('prev_status');
    if (statusEl) {
        statusEl.style.color = status === 'Paid' ? '#16a34a' : status === 'Overdue' ? '#e74c3c' : '#f59e0b';
    }
}

// ── Searchable Farmer Dropdown ────────────────────────────────
var _allFarmers = null; // cached once

function _getFarmers() {
    if (_allFarmers) return _allFarmers;
    try {
        var raw = document.getElementById('farmerData')?.textContent;
        _allFarmers = raw ? JSON.parse(raw) : [];
    } catch(e) { _allFarmers = []; }
    return _allFarmers;
}

var _ddHighlight = -1; // keyboard nav index

function openFarmerDropdown() {
    filterFarmerDropdown(document.getElementById('farmerSearch')?.value || '');
}

function filterFarmerDropdown(query) {
    var dd      = document.getElementById('farmerDropdown');
    var farmers = _getFarmers();
    var q       = query.trim().toLowerCase();

    // Filter: match name or farmer_id
    var matched = q
        ? farmers.filter(function(f) {
            return f.name.toLowerCase().includes(q) || f.id.toLowerCase().includes(q);
          })
        : farmers;

    if (!matched.length) {
        dd.innerHTML = '<div style="padding:10px 14px;color:#94a3b8;font-size:13px;text-align:center;">No farmers found</div>';
        dd.style.display = 'block';
        _ddHighlight = -1;
        return;
    }

    // Build list — each item is 40px tall, show 5 visible = 200px max-height
    var html = '';
    matched.forEach(function(f, i) {
        html += '<div class="farmer-dd-item" data-id="' + f.id + '" data-name="' + f.name + '"'
              + ' style="padding:9px 14px;cursor:pointer;font-size:13px;border-bottom:1px solid #f0f9f4;'
              + 'display:flex;align-items:center;justify-content:space-between;"'
              + ' onmousedown="selectFarmer(\'' + f.id + '\',\'' + f.name.replace(/'/g,"\\'") + '\')"'
              + ' onmouseover="highlightDdItem(this)">'
              + '<span style="font-weight:600;color:#1e293b;">' + f.name + '</span>'
              + '<span style="font-size:11px;color:#94a3b8;background:#f1f5f9;padding:2px 7px;border-radius:10px;">' + f.id + '</span>'
              + '</div>';
    });

    dd.innerHTML  = html;
    dd.style.display = 'block';
    _ddHighlight = -1;
}

function selectFarmer(id, name) {
    document.getElementById('a_farmer_id').value  = id;
    document.getElementById('farmerSearch').value  = name + ' — ' + id;
    document.getElementById('farmerDropdown').style.display = 'none';
    _ddHighlight = -1;
    updateAddPreview();
}

function highlightDdItem(el) {
    document.querySelectorAll('.farmer-dd-item').forEach(function(item) {
        item.style.background = '#fff';
    });
    el.style.background = '#f0fdf4';
}

// Keyboard navigation (↑ ↓ Enter Escape)
function farmerSearchKeydown(e) {
    var dd    = document.getElementById('farmerDropdown');
    var items = dd.querySelectorAll('.farmer-dd-item');
    if (!items.length) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        _ddHighlight = Math.min(_ddHighlight + 1, items.length - 1);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        _ddHighlight = Math.max(_ddHighlight - 1, 0);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (_ddHighlight >= 0) {
            var item = items[_ddHighlight];
            selectFarmer(item.dataset.id, item.dataset.name);
        }
        return;
    } else if (e.key === 'Escape') {
        dd.style.display = 'none';
        return;
    }

    items.forEach(function(it, i) {
        it.style.background = i === _ddHighlight ? '#f0fdf4' : '#fff';
    });
    // Scroll highlighted item into view
    if (_ddHighlight >= 0) items[_ddHighlight].scrollIntoView({ block: 'nearest' });
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('#farmerSearch') && !e.target.closest('#farmerDropdown')) {
        var dd = document.getElementById('farmerDropdown');
        if (dd) dd.style.display = 'none';
    }
});

// ── Status filter chips ───────────────────────────────────────
function setStatus(status, btn) {
    document.querySelectorAll('.filter-chip').forEach(function(c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
}

// ── Date filter ───────────────────────────────────────────────
function applyFilters() {
    var from   = document.getElementById('dateFrom')?.value || '';
    var to     = document.getElementById('dateTo')?.value   || '';
    var url    = new URL(window.location.href);
    if (from) url.searchParams.set('from', from);
    if (to)   url.searchParams.set('to',   to);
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

// ── AJAX pagination ───────────────────────────────────────────
function adminContribGoPage(page) {
    var total = parseInt(document.getElementById('totalPages')?.dataset.total || '1');
    if (page < 1 || page > total) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    window.location.href = url.toString();
}

// ── Close modals on ESC ───────────────────────────────────────
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        ['addContributionModal','editContributionModal','deleteContributionModal','viewContributionModal']
            .forEach(function(id) {
                document.getElementById(id)?.classList.remove('active');
            });
    }
});

// ── Init preview on page load ─────────────────────────────────
document.addEventListener('DOMContentLoaded', function() {
    updateAddPreview();
});