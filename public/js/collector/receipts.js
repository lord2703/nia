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

// The Status filter reloads the page with ?status= (Collector\ReceiptController::index()).
function receiptsSetStatus(val) {
    var url = new URL(window.location.href);
    if (val) url.searchParams.set('status', val);
    else url.searchParams.delete('status');
    url.searchParams.delete('page');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

function collReceiptsGoPage(page) {
    collectorGoPage(page);
}
