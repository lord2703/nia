// public/js/collector/contributions.js

function collContribCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function collContribOpenReceipt(c) {
    var statusColor = c.status === 'Paid' ? '#27ae60' : (c.status === 'Overdue' ? '#e74c3c' : '#e67e22');
    document.getElementById('receiptBody').innerHTML =
        '<div style="padding:20px 24px;font-family:inherit;">'
        + '<div style="display:flex;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px;">'
        +   '<div><div style="font-size:11px;font-weight:700;color:#7f8c8d;text-transform:uppercase;">Receipt #</div>'
        +     '<div style="font-size:18px;font-weight:800;color:#1e293b;">' + collContribEsc(c.receipt_no) + '</div></div>'
        +   '<div style="text-align:right;"><div style="font-size:11px;font-weight:700;color:#7f8c8d;text-transform:uppercase;">Status</div>'
        +     '<div style="font-weight:700;color:' + statusColor + ';font-size:15px;">' + collContribEsc(c.status) + '</div></div>'
        + '</div>'
        + '<hr style="border:none;border-top:1px solid rgba(0,0,0,0.08);margin-bottom:14px;">'
        + collContribDetailRow('Farmer', (c.farmer_name || c.farmer_id))
        + collContribDetailRow('Date', c.contribution_date)
        + collContribDetailRow('Season', c.cropping_season || '—')
        + collContribDetailRow('Payment Method', c.payment_method || '—')
        + collContribDetailRow('Remarks', c.remarks || '—')
        + '<hr style="border:none;border-top:1px solid rgba(0,0,0,0.08);margin:14px 0;">'
        + '<div style="display:flex;justify-content:space-between;align-items:center;">'
        +   '<span style="font-size:13px;font-weight:700;color:#7f8c8d;text-transform:uppercase;">Amount</span>'
        +   '<span style="font-size:22px;font-weight:800;color:#27ae60;">₱' + Number(c.amount).toLocaleString('en-PH', {minimumFractionDigits:2}) + '</span>'
        + '</div>'
        + '</div>';
    document.getElementById('receiptModal').classList.add('active');
}

function collContribDetailRow(label, val) {
    return '<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;">'
        + '<span style="color:#7f8c8d;font-weight:600;">' + label + '</span>'
        + '<span style="color:#1e293b;font-weight:600;text-align:right;max-width:60%;">' + collContribEsc(String(val ?? '—')) + '</span>'
        + '</div>';
}

function collContribEsc(str) {
    return String(str ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function collContribPrintReceipt() {
    var content = document.getElementById('receiptBody')?.innerHTML || '';
    var win = window.open('', '_blank', 'width=420,height=600');
    win.document.write('<html><head><title>Receipt</title>'
        + '<style>body{font-family:Arial,sans-serif;padding:20px;font-size:13px;}hr{border:none;border-top:1px solid #eee;margin:12px 0;}</style>'
        + '</head><body>' + content + '</body></html>');
    win.document.close();
    win.print();
}

function collContribOpenUpdateStatus(c) {
    document.getElementById('us_id').value = c.id;
    document.getElementById('us_receipt').textContent = 'Receipt: ' + c.receipt_no;
    var sel = document.getElementById('us_status');
    if (sel) Array.from(sel.options).forEach(function(o) { o.selected = o.value === c.status; });
    document.getElementById('statusModal').classList.add('active');
}

// ── Filters ───────────────────────────────────────────────────
function collContribToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

// FIXED: uses window.navigate instead of window.location.href
function collContribSetStatus(val, btn) {
    document.querySelectorAll('.status-filter .filter-chip').forEach(function(c) { c.classList.remove('active'); });
    btn.classList.add('active');
    var url = new URL(window.location.href);
    if (val && val !== 'all') url.searchParams.set('status', val);
    else url.searchParams.delete('status');
    url.searchParams.delete('page');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

// FIXED: uses window.navigate instead of window.location.href
function collContribSetSeason(val, btn) {
    document.querySelectorAll('#seasonFilter .filter-chip').forEach(function(c) { c.classList.remove('active'); });
    btn.classList.add('active');
    var url = new URL(window.location.href);
    if (val) url.searchParams.set('season', val);
    else url.searchParams.delete('season');
    url.searchParams.delete('page');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

function collContribApplyFilters() {
    var search   = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo   = document.getElementById('dateTo')?.value   || '';
    document.querySelectorAll('#contributionsTable tbody tr').forEach(function(row) {
        var date  = row.dataset.date || '';
        var match = (!search || row.textContent.toUpperCase().includes(search));
        var dm    = true;
        if (dateFrom) dm = dm && (date >= dateFrom);
        if (dateTo)   dm = dm && (date <= dateTo);
        row.style.display = (match && dm) ? '' : 'none';
    });
}

function collContribClearDateFilter() {
    var f = document.getElementById('dateFrom');
    var t = document.getElementById('dateTo');
    if (f) f.value = '';
    if (t) t.value = '';
    collContribApplyFilters();
}

// NOTE: collContribGoPage() already exists further down in your real
// contribution.js file — keep it exactly as it is. I don't have its
// original source in front of me, so I'm not guessing at it here to
// avoid overwriting working pagination logic. Just paste everything
// above this line over the top of your existing file, and leave your
// existing collContribGoPage() function where it is.

// Close on outside click
document.addEventListener('click', function(e) {
    ['receiptModal','statusModal'].forEach(function(id) {
        var m = document.getElementById(id);
        if (m && e.target === m) m.classList.remove('active');
    });
});