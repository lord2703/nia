// public/js/collector/record.js
// updatePreview/resetPreview + farmer search dropdown.
// PHP values ($next_receipt, date) are passed via data-* on #recordMeta.
// Farmer list is passed via #collFarmerData (JSON script tag).
//
// IMPORTANT: all of this used to be split between this file and an
// inline <script> inside @section('scripts') in record.blade.php.
// @section('scripts') renders OUTSIDE the AJAX-swap target (.page-body),
// so navigating here via the sidebar (not a hard refresh) meant the
// farmer search dropdown functions never existed — clicking/typing in
// the search box called functions that simply weren't defined yet.
// Moving everything into this externally-loaded file fixes that.

(function () {

    // ── Guard: only run on the Record Payment page ────────────
    function onRecordPage() {
        return !!document.getElementById('recordMeta');
    }

    function getMeta(key) {
        var el = document.getElementById('recordMeta');
        return el ? (el.dataset[key] || '') : '';
    }

    // ── Receipt preview ─────────────────────────────────────────
    window.updatePreview = function () {
        if (!onRecordPage()) return;

        var receipt = document.getElementById('receipt_no')?.value || '—';

        // FIX: farmer_id is a hidden <input>, not a <select> — it has no
        // .selectedIndex/.options. The farmer's display name lives in the
        // visible search box instead, set by collSelectFarmer() below.
        var farmerId     = document.getElementById('farmer_id')?.value || '';
        var farmerSearch = document.getElementById('collFarmerSearch')?.value || '';
        var farmerName   = farmerId ? (farmerSearch || '—') : '—';

        var date   = document.getElementById('contribution_date')?.value || '—';
        var amount = parseFloat(document.getElementById('amount')?.value) || 0;
        var status = document.getElementById('status')?.value            || 'Paid';
        var method = document.getElementById('payment_method')?.value    || '—';
        var season = document.getElementById('cropping_season')?.value   || '—';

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
            var nextInvoice = getMeta('nextInvoice');
            var today       = getMeta('today');

            var rvReceipt = document.getElementById('rv_receipt');
            var rvInvoice = document.getElementById('rv_invoice');
            var rvFarmer  = document.getElementById('rv_farmer');
            var rvDate    = document.getElementById('rv_date');
            var rvSeason  = document.getElementById('rv_season');
            var rvMethod  = document.getElementById('rv_method');
            var rvAmount  = document.getElementById('rv_amount');
            var rvStatus  = document.getElementById('rv_status');

            if (rvReceipt) rvReceipt.textContent = nextReceipt || '—';
            if (rvInvoice) rvInvoice.textContent = nextInvoice ? ('Invoice No. ' + nextInvoice) : '';
            if (rvFarmer)  rvFarmer.textContent  = '—';
            if (rvDate)    rvDate.textContent     = today || '—';
            if (rvSeason)  rvSeason.textContent   = '—';
            if (rvMethod)  rvMethod.textContent   = '—';
            if (rvAmount)  rvAmount.textContent   = '₱0.00';
            if (rvStatus)  { rvStatus.textContent = 'Paid'; rvStatus.className = 'rv-paid'; }

            // Also clear the farmer search box + hidden id on reset
            var farmerId     = document.getElementById('farmer_id');
            var farmerSearch = document.getElementById('collFarmerSearch');
            if (farmerId)     farmerId.value = '';
            if (farmerSearch) farmerSearch.value = '';

            // Reset auto-status tracking so it re-applies after the reset
            _statusOverridden = false;
            var hint = document.getElementById('statusAutoHint');
            if (hint) hint.style.display = '';
            setTimeout(window.autoSetStatus, 10);
        }, 50);
    };

    // ── Farmer search dropdown ───────────────────────────────────
    var _farmers = null;
    var _hi = -1;

    function getFarmers() {
        if (_farmers) return _farmers;
        try { _farmers = JSON.parse(document.getElementById('collFarmerData')?.textContent || '[]'); }
        catch (e) { _farmers = []; }
        return _farmers;
    }

    window.collOpenFarmerDd = function () {
        if (!onRecordPage()) return;
        collFilterFarmer(document.getElementById('collFarmerSearch')?.value || '');
    };

    window.collFilterFarmer = function (query) {
        if (!onRecordPage()) return;
        var dd = document.getElementById('collFarmerDd');
        if (!dd) return;
        var farmers = getFarmers();
        var q = query.trim().toLowerCase();
        var matched = q ? farmers.filter(function (f) {
            return f.name.toLowerCase().includes(q) || f.id.toLowerCase().includes(q);
        }) : farmers;

        if (!matched.length) {
            dd.innerHTML = '<div style="padding:10px 14px;color:#94a3b8;font-size:13px;text-align:center;">No farmers found</div>';
        } else {
            dd.innerHTML = matched.map(function (f) {
                return '<div class="coll-dd-item" data-id="' + f.id + '" data-name="' + f.name.replace(/'/g, "\\'") + '"'
                    + ' style="padding:9px 14px;cursor:pointer;font-size:13px;border-bottom:1px solid #f0f9f4;'
                    + 'display:flex;align-items:center;justify-content:space-between;"'
                    + ' onmousedown="collSelectFarmer(\'' + f.id + '\',\'' + f.name.replace(/'/g, "\\'") + '\')"'
                    + ' onmouseover="this.style.background=\'#f0fdf4\'"'
                    + ' onmouseout="this.style.background=\'#fff\'">'
                    + '<span style="font-weight:600;color:#1e293b;">' + f.name + '</span>'
                    + '<span style="font-size:11px;color:#94a3b8;background:#f1f5f9;padding:2px 7px;border-radius:10px;">' + f.id + '</span>'
                    + '</div>';
            }).join('');
        }
        dd.style.display = 'block';
        _hi = -1;
    };

    window.collSelectFarmer = function (id, name) {
        var farmerIdEl = document.getElementById('farmer_id');
        var searchEl   = document.getElementById('collFarmerSearch');
        var dd         = document.getElementById('collFarmerDd');
        if (farmerIdEl) farmerIdEl.value = id;
        if (searchEl)   searchEl.value   = name + ' — ' + id;
        if (dd)         dd.style.display = 'none';
        _hi = -1;
        if (typeof updatePreview === 'function') updatePreview();
    };

    window.collFarmerKeydown = function (e) {
        var dd = document.getElementById('collFarmerDd');
        if (!dd) return;
        var items = dd.querySelectorAll('.coll-dd-item');
        if (!items.length) return;
        if (e.key === 'ArrowDown')      { e.preventDefault(); _hi = Math.min(_hi + 1, items.length - 1); }
        else if (e.key === 'ArrowUp')   { e.preventDefault(); _hi = Math.max(_hi - 1, 0); }
        else if (e.key === 'Enter')     { e.preventDefault(); if (_hi >= 0) { var it = items[_hi]; collSelectFarmer(it.dataset.id, it.dataset.name); } return; }
        else if (e.key === 'Escape')    { dd.style.display = 'none'; return; }
        items.forEach(function (it, i) { it.style.background = i === _hi ? '#f0fdf4' : '#fff'; });
        if (_hi >= 0) items[_hi].scrollIntoView({ block: 'nearest' });
    };

    document.addEventListener('click', function (e) {
        if (!onRecordPage()) return;
        if (!e.target.closest('#collFarmerSearch') && !e.target.closest('#collFarmerDd')) {
            var dd = document.getElementById('collFarmerDd');
            if (dd) dd.style.display = 'none';
        }
    });

    // ── Auto status from date ─────────────────────────────────────
    // Default: today or earlier → Paid (the collector is recording money
    // they just received). Future date → Pending (can't already be paid
    // for something not due yet). Collector can still override manually —
    // once they do, we stop touching it so we don't clobber their choice.
    var _statusOverridden = false;

    window.markStatusOverridden = function () {
        _statusOverridden = true;
        var hint = document.getElementById('statusAutoHint');
        if (hint) hint.style.display = 'none';
    };

    window.autoSetStatus = function () {
        if (!onRecordPage()) return;
        if (_statusOverridden) return;

        var dateEl   = document.getElementById('contribution_date');
        var statusEl = document.getElementById('status');
        if (!dateEl || !statusEl) return;

        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var picked = dateEl.value ? new Date(dateEl.value + 'T00:00:00') : today;

        statusEl.value = picked > today ? 'Pending' : 'Paid';
    };

    // ── Init on page load ──────────────────────────────────────
    document.addEventListener('DOMContentLoaded', function () {
        if (!onRecordPage()) return;
        _statusOverridden = false;
        _farmers = null; // force re-read of farmer list on fresh load
        window.autoSetStatus();
        window.updatePreview();
    });

    // Re-init when AJAX navigation lands on this page
    document.addEventListener('page:loaded', function () {
        if (!onRecordPage()) return;
        _statusOverridden = false;
        _farmers = null; // farmer list may differ, force re-read
        window.autoSetStatus();
        window.updatePreview();
    });

})();