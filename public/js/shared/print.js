// Loaded by layouts/admin.blade.php and layouts/collector.blade.php for the printable receipts
// (admin/contributions.js printReceiptHtml, collector/layout.js collectorPrintReceipt).

// Logo for printed headers, from the same public/images file the sidebar uses.
function printLogoUrl() {
    return document.body.dataset.baseUrl.replace(/\/+$/, '') + '/images/nia-logo.png';
}

// Opens a pop-up with the given HTML and prints it once its images (the logo) have loaded,
// so the logo is not missing from the first printout.
function printHtmlInPopup(html, features) {
    var win = window.open('', '_blank', features);
    if (!win) {
        alert('Please allow pop-ups to print this receipt.');
        return;
    }
    win.document.write(html);
    win.document.close();

    var print = function () { win.focus(); win.print(); };
    var pending = Array.prototype.filter.call(win.document.images, function (img) { return !img.complete; });
    if (!pending.length) {
        print();
        return;
    }
    var left = pending.length;
    pending.forEach(function (img) {
        img.onload = img.onerror = function () { if (--left === 0) print(); };
    });
}
