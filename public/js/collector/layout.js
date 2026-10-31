// Collector layout chrome (layouts/collector.blade.php) and helpers shared by the collector page scripts.

document.getElementById('mobileMenuToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar')?.classList.toggle('active');
});

document.getElementById('topbarUser')?.addEventListener('click', function (e) {
    e.stopPropagation();
    this.classList.toggle('open');
});
document.addEventListener('click', function () {
    document.getElementById('topbarUser')?.classList.remove('open');
});

function collectorEsc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

// Receipt body for the "Official Receipt" modal on Dashboard, Contributions (contribution.js) and Receipts (receipts.js).
function collectorReceiptHtml(c) {
    var statusColor = { Paid: '#166534', Overdue: '#b42a1d', Pending: '#9c4a07', Voided: '#5b6676' }[c.status] || '#1e293b';
    var row = function (label, val) {
        return '<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;border-bottom:1px solid rgba(0,0,0,0.04);">'
            + '<span style="color:#566566;font-weight:600;">' + label + '</span>'
            + '<span style="color:#1e293b;font-weight:600;text-align:right;max-width:60%;">' + collectorEsc(val || '—') + '</span>'
            + '</div>';
    };

    return '<div style="padding:20px 24px;font-family:inherit;">'
        + (c.status === 'Voided' ? '<div style="margin-bottom:12px;padding:6px;border:2px solid #b42a1d;color:#b42a1d;font-weight:900;text-align:center;letter-spacing:3px;">VOIDED</div>' : '')
        + '<div style="display:flex;justify-content:space-between;margin-bottom:14px;flex-wrap:wrap;gap:8px;">'
        + '<div><div style="font-size:11px;font-weight:700;color:#566566;text-transform:uppercase;">Receipt #</div>'
        + '<div style="font-size:18px;font-weight:800;color:#1e293b;">' + collectorEsc(c.receipt_no) + '</div>'
        + (c.invoice_no ? '<div style="font-size:11px;color:#5b6676;">Invoice No. ' + collectorEsc(c.invoice_no) + '</div>' : '')
        + '</div>'
        + '<div style="text-align:right;"><div style="font-size:11px;font-weight:700;color:#566566;text-transform:uppercase;">Status</div>'
        + '<div style="font-weight:700;color:' + statusColor + ';font-size:15px;">' + collectorEsc(c.status) + '</div></div>'
        + '</div>'
        + '<hr style="border:none;border-top:1px solid rgba(0,0,0,0.08);margin-bottom:14px;">'
        + row('Farmer', c.farmer_name || c.farmer_id)
        + (c.irrigation_area !== undefined ? row('Area', c.irrigation_area) : '')
        + row('Date', c.contribution_date)
        + row('Season', c.cropping_season)
        + row('Payment Method', c.payment_method)
        + row('Remarks', c.remarks)
        + (c.status === 'Voided' ? row('Void Reason', c.void_reason) : '')
        + '<hr style="border:none;border-top:1px solid rgba(0,0,0,0.08);margin:14px 0;">'
        + '<div style="display:flex;justify-content:space-between;align-items:center;">'
        + '<span style="font-size:13px;font-weight:700;color:#566566;text-transform:uppercase;">Amount</span>'
        + '<span style="font-size:22px;font-weight:800;color:#166534;">&#8369;'
        + Number(c.amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })
        + '</span></div></div>';
}

function collectorPrintReceipt() {
    var content = document.getElementById('receiptBody')?.innerHTML || '';
    printHtmlInPopup('<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Receipt</title>'
        + '<style>body { font-family: Arial, sans-serif; padding: 20px; font-size: 13px; } hr { border: none; border-top: 1px solid #eee; margin: 12px 0; }'
        + ' .hd { text-align: center; padding-bottom: 8px; border-bottom: 2px dashed #d1e8d9; }'
        + ' .hd img { width: 40px; height: 40px; object-fit: contain; } .hd h1 { font-size: 16px; color: #166534; margin: 2px 0; } .hd p { font-size: 10px; color: #475569; margin: 0; }</style>'
        + '</head><body><div class="hd"><img src="' + printLogoUrl() + '" alt="BFIA"><h1>BFIA PORTAL</h1><p>Barbaza Farmers Irrigators Association</p></div>'
        + content + '</body></html>', 'width=420,height=620');
}

// Moves to another page of a paginated collector table, keeping the current filters.
function collectorGoPage(page) {
    if (page < 1) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}
