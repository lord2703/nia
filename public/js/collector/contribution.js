// Collector Contributions page and the Dashboard's Recent Contributions table
// (collector/contributions.blade.php, collector/dashboard.blade.php).
// The receipt markup and pagination helpers live in layout.js.

function collContribCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function collContribOpenReceipt(c) {
    document.getElementById('receiptBody').innerHTML = collectorReceiptHtml(c);
    document.getElementById('receiptModal').classList.add('active');
}

function collContribPrintReceipt() {
    collectorPrintReceipt();
}

// "Update Status" modal; posts to Collector\ContributionController or Collector\DashboardController.
function collContribOpenUpdateStatus(c) {
    document.getElementById('us_id').value = c.id;
    document.getElementById('us_receipt').textContent = c.receipt_no;
    document.getElementById('us_status').value = c.status;
    document.getElementById('statusModal').classList.add('active');
}

// ── Filters ───────────────────────────────────────────────────
function collContribToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

function collContribSetParam(key, val) {
    var url = new URL(window.location.href);
    if (val && val !== 'all') url.searchParams.set(key, val);
    else url.searchParams.delete(key);
    url.searchParams.delete('page');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

function collContribSetStatus(val, btn) {
    document.querySelectorAll('#statusFilter .filter-chip').forEach(function (c) { c.classList.remove('active'); });
    btn.classList.add('active');
    collContribSetParam('status', val);
}

function collContribSetSeason(val, btn) {
    document.querySelectorAll('#seasonFilter .filter-chip').forEach(function (c) { c.classList.remove('active'); });
    btn.classList.add('active');
    collContribSetParam('season', val);
}

// Search and dates narrow the rows already on the page.
function collContribApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo = document.getElementById('dateTo')?.value || '';
    document.querySelectorAll('#contributionsTable tbody tr[data-date]').forEach(function (row) {
        var date = row.dataset.date || '';
        var show = (!search || row.textContent.toUpperCase().includes(search))
            && (!dateFrom || date >= dateFrom)
            && (!dateTo || date <= dateTo);
        row.style.display = show ? '' : 'none';
    });
}

function collContribClearDateFilter() {
    ['dateFrom', 'dateTo'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.value = '';
    });
    collContribApplyFilters();
}

function collContribGoPage(page) {
    collectorGoPage(page);
}

document.addEventListener('click', function (e) {
    ['receiptModal', 'statusModal'].forEach(function (id) {
        var m = document.getElementById(id);
        if (m && e.target === m) m.classList.remove('active');
    });
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') ['receiptModal', 'statusModal'].forEach(collContribCloseModal);
});
