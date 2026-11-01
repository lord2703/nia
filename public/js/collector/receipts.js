// Collector Receipts page.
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

function receiptsApplyFilters() {
    LiveSearch.load();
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
