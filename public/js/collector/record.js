// Collector Record Payment page; the form posts to Collector\RecordController::store().
// Next receipt/invoice numbers come from #recordMeta, the farmer list from <script id="collFarmerData">.
(function () {

    function onRecordPage() {
        return !!document.getElementById('recordMeta');
    }

    function getMeta(key) {
        return document.getElementById('recordMeta')?.dataset[key] || '';
    }

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    // ── Receipt preview ───────────────────────────────────────
    window.updatePreview = function () {
        if (!onRecordPage()) return;

        var val = function (id) { return document.getElementById(id)?.value || ''; };
        var amount = parseFloat(val('amount')) || 0;
        var status = val('status') || 'Paid';

        setText('rv_receipt', val('receipt_no') || '—');
        setText('rv_farmer', val('farmer_id') ? (val('collFarmerSearch') || '—') : '—');
        setText('rv_date', val('contribution_date') || '—');
        setText('rv_season', val('cropping_season') || '—');
        setText('rv_method', val('payment_method') || '—');
        setText('rv_amount', '₱' + amount.toLocaleString('en-PH', { minimumFractionDigits: 2 }));

        var rvStatus = document.getElementById('rv_status');
        if (rvStatus) {
            rvStatus.textContent = status;
            rvStatus.className = 'rp-val rv-' + status.toLowerCase();
        }

        var qr = document.getElementById('gcashQrWrap');
        if (qr) qr.style.display = val('payment_method') === 'GCash' ? 'block' : 'none';
    };

    // Runs after the form's native reset has cleared the inputs.
    window.resetPreview = function () {
        if (!onRecordPage()) return;

        setTimeout(function () {
            var farmerId = document.getElementById('farmer_id');
            var farmerSearch = document.getElementById('collFarmerSearch');
            if (farmerId) farmerId.value = '';
            if (farmerSearch) farmerSearch.value = '';
            setText('rv_invoice', getMeta('nextInvoice') ? 'Invoice No. ' + getMeta('nextInvoice') : '');

            statusOverridden = false;
            var hint = document.getElementById('statusAutoHint');
            if (hint) hint.style.display = '';
            window.autoSetStatus();
            window.updatePreview();
        }, 50);
    };

    // ── Farmer search dropdown ────────────────────────────────
    var farmers = null;
    var highlighted = -1;

    function getFarmers() {
        if (farmers) return farmers;
        try {
            farmers = JSON.parse(document.getElementById('collFarmerData')?.textContent || '[]');
        } catch (e) {
            farmers = [];
        }
        return farmers;
    }

    window.collOpenFarmerDd = function () {
        if (!onRecordPage()) return;
        renderFarmerDropdown(document.getElementById('collFarmerSearch')?.value || '');
    };

    // Typing clears a previous pick until a farmer is chosen from the list again.
    window.collFilterFarmer = function (query) {
        if (!onRecordPage()) return;
        document.getElementById('farmer_id').value = '';
        renderFarmerDropdown(query);
        window.updatePreview();
    };

    function renderFarmerDropdown(query) {
        var dd = document.getElementById('collFarmerDd');
        if (!dd) return;
        var q = query.trim().toLowerCase();
        var matched = getFarmers().filter(function (f) {
            return !q || f.name.toLowerCase().includes(q) || f.id.toLowerCase().includes(q) || (f.name + ' — ' + f.id).toLowerCase() === q;
        });

        dd.innerHTML = !matched.length
            ? '<div style="padding:10px 14px;color:var(--text-soft);font-size:13px;text-align:center;">No farmers found</div>'
            : matched.map(function (f) {
                return '<div class="coll-dd-item" data-id="' + collectorEsc(f.id) + '" data-name="' + collectorEsc(f.name) + '"'
                    + ' style="padding:9px 14px;cursor:pointer;font-size:13px;border-bottom:1px solid #f0f9f4;display:flex;align-items:center;justify-content:space-between;"'
                    + ' onmousedown="collSelectFarmer(this.dataset.id, this.dataset.name)"'
                    + ' onmouseover="this.style.background=\'#f0fdf4\'" onmouseout="this.style.background=\'#fff\'">'
                    + '<span style="font-weight:600;color:var(--text);">' + collectorEsc(f.name) + '</span>'
                    + '<span style="font-size:11px;color:var(--text-soft);background:var(--surface-3);padding:2px 7px;border-radius:10px;">' + collectorEsc(f.id) + '</span>'
                    + '</div>';
            }).join('');
        dd.style.display = 'block';
        highlighted = -1;
    }

    window.collSelectFarmer = function (id, name) {
        document.getElementById('farmer_id').value = id;
        document.getElementById('collFarmerSearch').value = name + ' — ' + id;
        document.getElementById('collFarmerDd').style.display = 'none';
        highlighted = -1;
        window.updatePreview();
    };

    window.collFarmerKeydown = function (e) {
        var dd = document.getElementById('collFarmerDd');
        if (!dd) return;
        var items = dd.querySelectorAll('.coll-dd-item');
        if (e.key === 'Escape') {
            dd.style.display = 'none';
            return;
        }
        if (!items.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlighted = Math.min(highlighted + 1, items.length - 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlighted = Math.max(highlighted - 1, 0);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (highlighted >= 0) window.collSelectFarmer(items[highlighted].dataset.id, items[highlighted].dataset.name);
            return;
        } else {
            return;
        }
        items.forEach(function (it, i) { it.style.background = i === highlighted ? '#f0fdf4' : '#fff'; });
        items[highlighted].scrollIntoView({ block: 'nearest' });
    };

    document.addEventListener('click', function (e) {
        if (!onRecordPage()) return;
        if (!e.target.closest('#collFarmerSearch') && !e.target.closest('#collFarmerDd')) {
            var dd = document.getElementById('collFarmerDd');
            if (dd) dd.style.display = 'none';
        }
    });

    // The hidden farmer_id input can't use "required", so the pick is checked before submitting.
    window.collValidateRecord = function (form) {
        if (!form.querySelector('#farmer_id').value) {
            alert('Please select a farmer from the list.');
            document.getElementById('collFarmerSearch')?.focus();
            return false;
        }
        return true;
    };

    // ── Status follows the date until the collector picks one ─
    // Today or earlier → Paid; a future date → Pending.
    var statusOverridden = false;

    window.markStatusOverridden = function () {
        statusOverridden = true;
        var hint = document.getElementById('statusAutoHint');
        if (hint) hint.style.display = 'none';
    };

    window.autoSetStatus = function () {
        if (!onRecordPage() || statusOverridden) return;

        var dateEl = document.getElementById('contribution_date');
        var statusEl = document.getElementById('status');
        if (!dateEl || !statusEl) return;

        var today = new Date();
        today.setHours(0, 0, 0, 0);
        var picked = dateEl.value ? new Date(dateEl.value + 'T00:00:00') : today;
        statusEl.value = picked > today ? 'Pending' : 'Paid';
    };

    function initRecordPage() {
        if (!onRecordPage()) return;
        statusOverridden = document.getElementById('recordMeta').dataset.oldStatus === '1';
        farmers = null;
        window.autoSetStatus();
        window.updatePreview();
    }

    document.addEventListener('DOMContentLoaded', initRecordPage);
    document.addEventListener('page:loaded', initRecordPage);

})();
