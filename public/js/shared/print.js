// Logo for printed headers, from the same public/images file the sidebar uses.
function printLogoUrl() {
    return document.body.dataset.baseUrl.replace(/\/+$/, '') + '/images/nia-logo.png';
}

// Opens a pop-up with the given HTML and prints it once its images (the logo) have loaded,
// so the logo is not missing from the first printout.
function printHtmlInPopup(html, features) {
    var win = window.open('', '_blank', features);
    if (!win) {
        alert('Please allow pop-ups to print.');
        return;
    }
    win.document.write(html);
    win.document.close();

    // The pop-up has done its job once the print dialog closes.
    win.addEventListener('afterprint', function () { win.close(); });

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

function printEsc(value) {
    return String(value ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

// No custom paper size: printers without one shrink the page to fit. Margin 0 leaves the browser no room for
// its date and "about:blank" lines, so the body's padding gives the white edge instead.
var RECEIPT_CSS = [
    '@page { size: portrait; margin: 0; }',
    '* { box-sizing: border-box; }',
    'body { margin: 0; padding: 0.55in 0.6in; background: #fff; color: #1a2e23; font-family: Arial, Helvetica, sans-serif; font-size: 13.5px; line-height: 1.4; -webkit-print-color-adjust: exact; print-color-adjust: exact; }',
    '.receipt { position: relative; max-width: 6.4in; margin: 0 auto; padding: 26px 30px 22px; overflow: hidden; border: 1.5px solid #1f6b42; border-radius: 10px; break-inside: avoid; }',
    '.head { display: flex; align-items: center; gap: 14px; padding-bottom: 16px; border-bottom: 2px solid #1f6b42; }',
    '.head img { flex: none; width: 58px; height: 58px; object-fit: contain; }',
    '.org { flex: 1; min-width: 0; }',
    '.org strong { display: block; font-size: 16px; line-height: 1.25; color: #14532d; }',
    '.org span { display: block; margin-top: 2px; font-size: 12px; letter-spacing: 0.8px; color: #44554b; }',
    '.no { flex: none; text-align: right; }',
    '.no span { display: block; font-size: 10.5px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #44554b; }',
    '.no strong { display: block; margin-top: 2px; font-size: 22px; line-height: 1.15; color: #14532d; overflow-wrap: anywhere; }',
    '.no small { display: block; margin-top: 2px; font-size: 11px; color: #44554b; }',
    '.void { margin-top: 14px; padding: 8px 12px; border: 2px solid #b42a1d; border-radius: 6px; color: #b42a1d; font-weight: 700; text-align: center; overflow-wrap: anywhere; }',
    '.void b { letter-spacing: 3px; }',
    '.stamp { position: absolute; top: 50%; left: 50%; font-size: 92px; font-weight: 900; letter-spacing: 8px; color: rgba(180, 42, 29, 0.10); transform: translate(-50%, -50%) rotate(-24deg); pointer-events: none; }',
    '.rows { margin: 14px 0 0; }',
    '.rows div { display: flex; justify-content: space-between; gap: 24px; padding: 8px 0; border-bottom: 1px solid #dfe8e2; }',
    '.rows dt { flex: none; color: #44554b; }',
    '.rows dd { margin: 0; min-width: 0; font-weight: 700; text-align: right; overflow-wrap: anywhere; }',
    '.total { display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-top: 16px; padding: 12px 16px; border-radius: 8px; background: #ecf8f0; }',
    '.total span { font-size: 12px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; color: #14532d; }',
    '.total strong { font-size: 25px; line-height: 1.15; color: #14532d; }',
    '.sign { width: 2.5in; margin: 44px 0 0 auto; padding-top: 5px; border-top: 1px solid #1a2e23; font-size: 12px; text-align: center; color: #44554b; }',
    '.printed { margin-top: 18px; font-size: 10.5px; color: #5b6b62; }',
].join('\n');

var AGREEMENT_CSS = [
    '@page { size: portrait; margin: 0; }',
    '* { box-sizing: border-box; }',
    'body { margin: 0; padding: 0.65in 0.9in; background: #fff; color: #111; font-family: Georgia, "Times New Roman", serif; font-size: 12pt; line-height: 1.5; }',
    'p { margin: 0 0 11px; }',
    'ol { margin: 0 0 13px; padding-left: 24px; }',
    'li { margin-bottom: 5px; }',
    'strong { overflow-wrap: anywhere; }',
    '.rg-paper-head { margin-bottom: 20px; padding-bottom: 14px; border-bottom: 2px solid #111; text-align: center; }',
    '.rg-paper-title { margin: 0; font-size: 15pt; font-weight: 700; letter-spacing: 0.08em; }',
    '.rg-paper-sub { margin: 4px 0 0; font-size: 11.5pt; }',
    '.rg-paper-date { text-align: right; }',
    '.rg-signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 44px; margin-top: 60px; break-inside: avoid; }',
    '.rg-signature { min-width: 0; text-align: center; }',
    '.rg-signature-line { margin-bottom: 6px; border-bottom: 1.5px solid #111; }',
    '.rg-signature-role { font-family: Arial, Helvetica, sans-serif; font-size: 10pt; }',
    '.rg-signature-name { font-size: 11.5pt; font-weight: 700; overflow-wrap: anywhere; }',
].join('\n');

// Prints the agreement as it stands on the page, ready for signing. Its text is already escaped, since it comes
// from the page's own elements.
function printAgreement(paper) {
    printHtmlInPopup('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Kasugtanan sa Pagpamiembro</title>'
        + '<style>' + AGREEMENT_CSS + '</style></head><body>' + paper.outerHTML + '</body></html>', 'width=820,height=900');
}

// data: receipt_no, invoice_no, farmer_name, farmer_id, irrigation_area, contribution_date, cropping_season,
// payment_method, status, remarks, void_reason, amount. Blank ones are left out.
function printReceipt(data) {
    var row = function (label, value) {
        return value ? '<div><dt>' + label + '</dt><dd>' + printEsc(value) + '</dd></div>' : '';
    };
    var voided = data.status === 'Voided';
    var farmer = data.farmer_name && data.farmer_id && data.farmer_name !== data.farmer_id
        ? data.farmer_name + ' (' + data.farmer_id + ')'
        : (data.farmer_name || data.farmer_id);
    var amount = '&#8369;' + Number(data.amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var printed = new Date().toLocaleString('en-PH', { timeZone: 'Asia/Manila', dateStyle: 'medium', timeStyle: 'short' });

    printHtmlInPopup('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Receipt ' + printEsc(data.receipt_no) + '</title>'
        + '<style>' + RECEIPT_CSS + '</style></head><body><div class="receipt">'
        // A voided receipt can still be reprinted for the record, clearly marked so it isn't mistaken for a valid one.
        + (voided ? '<div class="stamp" aria-hidden="true">VOIDED</div>' : '')
        + '<div class="head"><img src="' + printLogoUrl() + '" alt="BFIA">'
        + '<div class="org"><strong>Barbaza Farmers Irrigators Association</strong><span>BFIA PORTAL</span></div>'
        + '<div class="no"><span>Official Receipt</span><strong>' + printEsc(data.receipt_no) + '</strong>'
        + (data.invoice_no ? '<small>Invoice No. ' + printEsc(data.invoice_no) + '</small>' : '')
        + '</div></div>'
        + (voided ? '<div class="void"><b>VOIDED</b>' + (data.void_reason ? ' &mdash; ' + printEsc(data.void_reason) : '') + '</div>' : '')
        + '<dl class="rows">'
        + row('Farmer', farmer)
        + row('Area', data.irrigation_area)
        + row('Date', data.contribution_date)
        + row('Season', data.cropping_season)
        + row('Payment Method', data.payment_method)
        + row('Status', data.status)
        + row('Remarks', data.remarks)
        + '</dl>'
        + '<div class="total"><span>Amount</span><strong>' + amount + '</strong></div>'
        + '<div class="sign">Received by</div>'
        + '<div class="printed">Printed ' + printEsc(printed) + '</div>'
        + '</div></body></html>', 'width=760,height=820');
}
