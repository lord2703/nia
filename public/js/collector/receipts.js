// Collector Receipts page (collector/receipts.blade.php).
// The receipt markup and pagination helpers live in layout.js.

function receiptsCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function receiptsOpenReceipt(r) {
    document.getElementById('receiptBody').innerHTML = collectorReceiptHtml(r);
    document.getElementById('receiptModal').classList.add('active');
}

function receiptsPrintReceipt() {
    collectorPrintReceipt();
}

function receiptsToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

// Status chips reload the page with ?status= (Collector\ReceiptController::index()).
function receiptsSetStatus(val, btn) {
    document.querySelectorAll('#statusFilter .filter-chip').forEach(function (c) { c.classList.remove('active'); });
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

// Search and dates narrow the rows already on the page.
function receiptsApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo = document.getElementById('dateTo')?.value || '';
    document.querySelectorAll('#receiptsTable tbody tr[data-date]').forEach(function (row) {
        var date = row.dataset.date || '';
        var show = (!search || row.textContent.toUpperCase().includes(search))
            && (!dateFrom || date >= dateFrom)
            && (!dateTo || date <= dateTo);
        row.style.display = show ? '' : 'none';
    });
}

function receiptsClearDateFilter() {
    ['dateFrom', 'dateTo'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.value = '';
    });
    receiptsApplyFilters();
}

function collReceiptsGoPage(page) {
    collectorGoPage(page);
}
