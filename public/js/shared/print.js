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

var MEMBERSHIP_CSS = [
    '@page { size: portrait; margin: 0; }',
    '* { box-sizing: border-box; }',
    'body { margin: 0; background: #fff; color: #111; font-family: Georgia, "Times New Roman", serif; }',
    '.page { padding: 0.45in 0.7in 0.25in; font-size: 10pt; line-height: 1.32; break-after: page; }',
    '.page:last-child { break-after: auto; }',
    '@media screen { .page { min-width: 740px; } }', // on a phone it scrolls sideways instead of squeezing
    '.title { margin: 0 0 12px; font-size: 12.5pt; font-weight: 700; text-align: center; }',
    '.pledge { margin: 0; text-indent: 36px; }',
    '.sign { width: 3in; margin: 20px 0 8px auto; border-top: 1px solid #111; padding-top: 3px; text-align: center; }',
    '.sign, .role { position: relative; }',
    '.by { position: absolute; bottom: 100%; left: 0; right: 0; font-weight: 700; }',
    '.ln { display: flex; gap: 12px; margin-top: 5px; }',
    '.f { display: flex; flex: 1; gap: 5px; min-width: 0; align-items: flex-end; }',
    '.f b { flex: none; font-weight: 400; }',
    '.f span { flex: 1; min-width: 12px; min-height: 16px; padding: 0 3px; border-bottom: 1px solid #111; font-weight: 700; overflow-wrap: anywhere; }',
    '.f.short { flex: 0 0 26%; }',
    'table { width: 100%; margin-top: 3px; border-collapse: collapse; table-layout: fixed; font-size: 8.5pt; line-height: 1.2; }',
    'th:last-child { width: 24%; }',
    '.tcap { margin-top: 8px; }',
    'th, td { height: 19px; padding: 1px 3px; border: 1px solid #111; font-weight: 400; text-align: center; overflow-wrap: anywhere; }',
    '.boxes { display: flex; flex-wrap: wrap; gap: 6px 20px; align-items: center; margin-top: 7px; }',
    '.boxes b { flex: 0 0 1.45in; font-weight: 400; }',
    '.box { display: inline-block; width: 13px; height: 13px; margin-right: 5px; border: 1px solid #111; font: 700 11px/12px Arial, sans-serif; text-align: center; vertical-align: -2px; }',
    '.head { margin-top: 8px; font-weight: 700; }',
    '.approve { margin: 12px 0 0; text-indent: 36px; font-weight: 700; }',
    '.role { width: 4.6in; margin: 20px auto 0; border-top: 1px solid #111; padding-top: 3px; font-weight: 700; text-align: center; }',
    '.rg-paper { font-size: 10.5pt; line-height: 1.38; }',
    '.rg-paper p { margin: 0 0 9px; }',
    '.rg-paper ol { margin: 0 0 11px; padding-left: 24px; }',
    '.rg-paper li { margin-bottom: 4px; }',
    '.rg-paper strong { overflow-wrap: anywhere; }',
    '.rg-paper-head { margin-bottom: 8px; text-align: center; }',
    '.rg-paper-title { margin: 0; font-size: 12.5pt; font-weight: 700; }',
    '.rg-paper-date { width: 2in; margin: 0 0 10px auto; text-align: center; }',
    '.rg-paper-date-line { display: block; font-weight: 700; height: 20px; border-bottom: 1px solid #111; }',
    '.rg-signatures { display: grid; grid-template-columns: 1fr 1fr; gap: 44px; margin-top: 22px; break-inside: avoid; }',
    '.rg-signature { min-width: 0; text-align: center; }',
    '.rg-signature-line { min-height: 17px; font-weight: 700; margin-bottom: 4px; border-bottom: 1px solid #111; }',
    '.rg-paper .rg-paper-consent { margin: 16px 0 0; }',
].join('\n');

// Both pages of the paper membership form, filled in with what has been typed so far, ready for signing.
// paper is the agreement already on the page; its text comes from the page's own elements, so it is already escaped.
function printMembershipForm(d, paper) {
    printHtmlInPopup(membershipFormHtml(d, paper), 'width=840,height=920');
}

// The same two pages as HTML, also shown on screen in Admin → Farmers.
function membershipFormHtml(d, paper) {
    var f = function (label, value, cls) {
        return '<div class="f' + (cls ? ' ' + cls : '') + '"><b>' + label + '</b><span>' + printEsc(value) + '</span></div>';
    };
    var box = function (on, label) {
        return '<span><span class="box">' + (on ? '&#10003;' : '') + '</span>' + label + '</span>';
    };
    var total = function (key) {
        var typed = d.land.filter(function (row) { return row[key]; });
        var sum = typed.reduce(function (all, row) { return all + (parseFloat(row[key]) || 0); }, 0);
        return typed.length ? String(Math.round(sum * 100) / 100) : '';
    };
    var rows = d.land.map(function (row) {
        return '<tr>' + ['ia_name', 'sector_no', 'turnout_no', 'lot_no', 'area', 'irrigated', 'not_irrigated', 'reason'].map(function (key) {
            return '<td>' + printEsc(row[key]) + '</td>';
        }).join('') + '</tr>';
    }).join('');
    var by = function (name) { return name ? '<span class="by">' + printEsc(name) + '</span>' : ''; };
    // Left empty, the date stays a blank to write on.
    var meeting = '_______________, 20____';
    var date = /^(\d{4})-(\d{2})-(\d{2})$/.exec(d.board_meeting_date || '');
    if (date) {
        meeting = '<strong>' + new Date(+date[1], date[2] - 1, +date[3]).toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' }) + '</strong>';
    }
    var tenurial = ['Tag-iya', 'Agsador', 'Ariendador', 'Porsientador', 'Amortizing Owner'];
    var application = '<section class="page"><h1 class="title">APLIKASYON SA PAGPAMIEMBRO</h1>'
        + '<p class="pledge">Ako buot magpasakop bilang katapo sang <strong>' + (printEsc(d.ia_name) || '_______________') + '</strong> Irrigators&rsquo; Association, Inc nagapasugot nga magtuman sing hugot sa mga regulasyon/polisa, Kasugtanan sa Pagpamiembro, Artikulo sang Pag-ulolupod, Kasuguan (By laws) kag mga pamat-od nga ginkasugtan sang bug-os nga katapo sang asosasyon</p>'
        + '<div class="sign">' + by(d.applicant_signature) + 'Pirma sang Aplikante/Mangunguma</div>'
        + '<div class="ln">' + f('Ngalan sang Mangunguma:', d.name) + '</div>'
        + '<div class="ln">' + f('Posisyon sa IA:', d.position_in_ia) + '</div>'
        + '<div class="ln">' + f('Puloy-an (Address):', d.address) + '</div>'
        + '<div class="ln">' + f('Duog nga Natawhan:', d.birthplace) + f('Petsa ng Kapanganakan:', d.date_of_birth) + '</div>'
        + '<div class="ln">' + f('Edad:', d.age, 'short') + f('Estado:', d.civil_status) + f('Trabaho:', d.occupation) + '</div>'
        + '<div class="ln">' + f('Edukasyon:', d.education) + '</div>'
        + '<div class="ln">' + f('Ngalan sang Asawa:', d.spouse_name) + f('Edad:', d.spouse_age, 'short') + f('Pila ang Kabataan:', d.num_children, 'short') + '</div>'
        + '<div class="ln">' + f('Palangitan-an magluwas sa pagpanguma:', d.other_livelihood) + '</div>'
        + '<div class="tcap">Listahan sang duta nga gina-uma:</div><table><thead><tr><th>Ngalan sang IA</th><th>TSAG/ Sector No.</th><th>Turn-out No. nga Ginakuhaan sang Tubig</th><th>Lot No.</th><th>Kalaparon sang lote</th><th>Kalaparon sang lote nga mairigahan</th><th>Kalaparon sang lote nga indi mairigahan</th><th>Rason ngaa indi mairigahan</th></tr></thead>'
        + '<tbody>' + rows + '<tr><td colspan="4" style="text-align:left">Total</td><td>' + total('area') + '</td><td>' + total('irrigated') + '</td><td>' + total('not_irrigated') + '</td><td></td></tr></tbody></table>'
        + '<div class="boxes"><b>Sahi sang Pagpanguma:</b>' + box(d.sahi_aktwal, 'Aktwal nga nagapanguma') + box(d.sahi_ginasuhulan, 'May ginasuhulan') + '</div>'
        + '<div class="boxes"><b>Tenurial Status:</b>' + tenurial.map(function (t) { return box(d.tenurial.indexOf(t) !== -1, t); }).join('') + '</div>'
        + '<div class="ln">' + f('Others (specify):', d.tenurial_others) + '</div>'
        + '<div class="ln">' + f('Ngalan sang tag-iya:', d.owner_name) + f('Address:', d.owner_address) + '</div>'
        + '<div class="head">Membership Fee Payment</div>'
        + '<div class="ln" style="margin-top:2px">' + f('Amount Paid:', d.membership_fee_paid) + f('Official Receipt No.:', d.receipt_no) + f('Date of Payment:', d.date_of_payment) + '</div>'
        + '<div class="head">Ginrekomenda ni:</div><div class="role">' + by(d.recommended_by) + 'Chairman, Membership, Education and Training Committee</div>'
        + '<p class="approve">Ini nga aplikasyon gina-aprobahan sang Hunta Direkta sang <strong>' + (printEsc(d.ia_name) || '_______________') + '</strong> Irrigators&rsquo; Association, Inc. sa ila miting nga ginhiwat sang ' + meeting + '.</p>'
        + '</section>';
    return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Aplikasyon kag Kasugtanan sa Pagpamiembro</title>'
        + '<style>' + MEMBERSHIP_CSS + '</style></head><body>' + application
        + '<section class="page">' + paper.outerHTML + '</section></body></html>';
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
