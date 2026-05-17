// public/js/collector/record.js
// updatePreview and resetPreview — previously inline in record.blade.php.
// PHP values ($next_receipt, date) are passed via data-* on #recordMeta.

(function () {

    // ── Guard: only run on the Record Payment page ────────────
    // #recordMeta only exists on record.blade.php.
    // Without this guard, DOMContentLoaded fires on every collector
    // page and crashes trying to read elements that don't exist.
    function onRecordPage() {
        return !!document.getElementById('recordMeta');
    }

    // Read PHP-generated values from the data bridge element
    function getMeta(key) {
        var el = document.getElementById('recordMeta');
        return el ? (el.dataset[key] || '') : '';
    }

    window.updatePreview = function () {
        if (!onRecordPage()) return;

        var receipt    = document.getElementById('receipt_no')?.value || '—';
        var farmerEl   = document.getElementById('farmer_id');
        var farmerName = '—';
        if (farmerEl && farmerEl.selectedIndex >= 0 && farmerEl.options[farmerEl.selectedIndex]) {
            farmerName = farmerEl.options[farmerEl.selectedIndex].dataset.name || '—';
        }
        var date    = document.getElementById('contribution_date')?.value || '—';
        var amount  = parseFloat(document.getElementById('amount')?.value) || 0;
        var status  = document.getElementById('status')?.value            || 'Paid';
        var method  = document.getElementById('payment_method')?.value    || '—';
        var season  = document.getElementById('cropping_season')?.value   || '—';

        var rvReceipt = document.getElementById('rv_receipt');
        var rvFarmer  = document.getElementById('rv_farmer');
        var rvDate    = document.getElementById('rv_date');
        var rvSeason  = document.getElementById('rv_season');
        var rvMethod  = document.getElementById('rv_method');
        var rvAmount  = document.getElementById('rv_amount');
        var rvStatus  = document.getElementById('rv_status');

        if (rvReceipt) rvReceipt.textContent = receipt;
        if (rvFarmer)  rvFarmer.textContent  = farmerName;
        if (rvDate)    rvDate.textContent     = date;
        if (rvSeason)  rvSeason.textContent   = season || '—';
        if (rvMethod)  rvMethod.textContent   = method || '—';
        if (rvAmount)  rvAmount.textContent   = '₱' + amount.toLocaleString('en-PH', { minimumFractionDigits: 2 });

        if (rvStatus) {
            rvStatus.textContent = status;
            rvStatus.className   = 'rv-' + status.toLowerCase();
        }
    };

    window.resetPreview = function () {
        if (!onRecordPage()) return;

        setTimeout(function () {
            var nextReceipt = getMeta('nextReceipt');
            var today       = getMeta('today');

            var rvReceipt = document.getElementById('rv_receipt');
            var rvFarmer  = document.getElementById('rv_farmer');
            var rvDate    = document.getElementById('rv_date');
            var rvSeason  = document.getElementById('rv_season');
            var rvMethod  = document.getElementById('rv_method');
            var rvAmount  = document.getElementById('rv_amount');
            var rvStatus  = document.getElementById('rv_status');

            if (rvReceipt) rvReceipt.textContent = nextReceipt || '—';
            if (rvFarmer)  rvFarmer.textContent  = '—';
            if (rvDate)    rvDate.textContent     = today || '—';
            if (rvSeason)  rvSeason.textContent   = '—';
            if (rvMethod)  rvMethod.textContent   = '—';
            if (rvAmount)  rvAmount.textContent   = '₱0.00';
            if (rvStatus)  { rvStatus.textContent = 'Paid'; rvStatus.className = 'rv-paid'; }
        }, 50);
    };

    // ── Init on page load (only on the record page) ───────────
    document.addEventListener('DOMContentLoaded', function () {
        if (!onRecordPage()) return;
        window.updatePreview();
    });

})();