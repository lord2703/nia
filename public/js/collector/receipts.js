// public/js/collector/receipts.js

function receiptsCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function receiptsOpenReceipt(r) {
    var statusColor = r.status === 'Paid' ? '#27ae60' : (r.status === 'Overdue' ? '#e74c3c' : '#e67e22');
    document.getElementById('receiptBody').innerHTML =
        '<div style="padding:20px 24px;font-family:inherit;">'
        + '<div style="display:flex;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px;">'
        +   '<div><div style="font-size:11px;font-weight:700;color:#7f8c8d;text-transform:uppercase;">Receipt #</div>'
        +     '<div style="font-size:18px;font-weight:800;color:#1e293b;">' + receiptsEsc(r.receipt_no) + '</div></div>'
        +   '<div style="text-align:right;"><div style="font-size:11px;font-weight:700;color:#7f8c8d;text-transform:uppercase;">Status</div>'
        +     '<div style="font-weight:700;color:' + statusColor + ';font-size:15px;">' + receiptsEsc(r.status) + '</div></div>'
        + '</div>'
        + '<hr style="border:none;border-top:1px solid rgba(0,0,0,0.08);margin-bottom:14px;">'
        + receiptsDRow('Farmer',  r.farmer_name || r.farmer_id)
        + receiptsDRow('Area',    r.irrigation_area || '—')
        + receiptsDRow('Date',    r.contribution_date)
        + receiptsDRow('Season',  r.cropping_season || '—')
        + receiptsDRow('Method',  r.payment_method || '—')
        + receiptsDRow('Remarks', r.remarks || '—')
        + '<hr style="border:none;border-top:1px solid rgba(0,0,0,0.08);margin:14px 0;">'
        + '<div style="display:flex;justify-content:space-between;align-items:center;">'
        +   '<span style="font-size:13px;font-weight:700;color:#7f8c8d;text-transform:uppercase;">Amount</span>'
        +   '<span style="font-size:22px;font-weight:800;color:#27ae60;">&#8369;'
        +     Number(r.amount).toLocaleString('en-PH', {minimumFractionDigits:2})
        +   '</span>'
        + '</div></div>';
    document.getElementById('receiptModal').classList.add('active');
}

function receiptsDRow(label, val) {
    return '<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;border-bottom:1px solid rgba(0,0,0,0.04);">'
        + '<span style="color:#7f8c8d;font-weight:600;">' + label + '</span>'
        + '<span style="color:#1e293b;font-weight:600;text-align:right;max-width:60%;">'
        + receiptsEsc(String(val ?? '—')) + '</span></div>';
}

function receiptsEsc(str) {
    return String(str ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function receiptsPrintReceipt() {
    var content = document.getElementById('receiptBody')?.innerHTML || '';
    var win = window.open('', '_blank', 'width=420,height=620');
    win.document.write('<html><head><title>Receipt</title>'
        + '<style>body{font-family:Arial,sans-serif;padding:20px;font-size:13px;}'
        + 'hr{border:none;border-top:1px solid #eee;margin:12px 0;}</style>'
        + '</head><body>' + content + '</body></html>');
    win.document.close();
    win.print();
}

function receiptsToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

// FIXED: uses window.navigate instead of window.location.href
function receiptsSetStatus(val, btn) {
    document.querySelectorAll('.status-filter .filter-chip, #statusFilter .filter-chip').forEach(function(c) {
        c.classList.remove('active');
    });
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

function receiptsApplyFilters() {
    var search   = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo   = document.getElementById('dateTo')?.value   || '';
    document.querySelectorAll('#receiptsTable tbody tr').forEach(function(row) {
        var date  = row.dataset.date || '';
        var match = (!search || row.textContent.toUpperCase().includes(search));
        var dm    = true;
        if (dateFrom) dm = dm && (date >= dateFrom);
        if (dateTo)   dm = dm && (date <= dateTo);
        row.style.display = (match && dm) ? '' : 'none';
    });
}

function receiptsClearDateFilter() {
    var f = document.getElementById('dateFrom');
    var t = document.getElementById('dateTo');
    if (f) f.value = '';
    if (t) t.value = '';
    receiptsApplyFilters();
}

document.addEventListener('click', function(e) {
    var m = document.getElementById('receiptModal');
    if (m && e.target === m) m.classList.remove('active');
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') document.getElementById('receiptModal')?.classList.remove('active');
});