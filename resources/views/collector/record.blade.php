@extends('layouts.collector')
@section('title', 'Record Payment')
@section('page_title', 'Record Payment')

{{-- No @section('styles') — record.css loaded in layout.
     updatePreview/resetPreview moved to public/js/collector/record.js
     PHP data passed via data-* attributes on #recordMeta element --}}

@section('content')

@if(request('msg') === 'success')
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#16a34a;color:#fff;padding:13px 22px;border-radius:10px;z-index:9999;font-weight:700;display:flex;align-items:center;gap:10px;box-shadow:0 6px 24px rgba(22,163,74,0.30);">
    <i class="fas fa-check-circle"></i>
    Receipt <strong>{{ request('saved_receipt') }}</strong> recorded successfully!
</div>
<script>setTimeout(()=>document.getElementById('pageToast')?.remove(), 4000)</script>
@endif

@if($errors->any())
<div class="alert alert-error" style="margin-bottom:20px;">
    <i class="fas fa-exclamation-circle"></i>
    <div>
        <strong>Please fix the following errors:</strong>
        <ul style="margin-top:6px;">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
</div>
@endif

{{--
    DATA BRIDGE: PHP variables passed to external record.js via data-* attributes.
    record.js reads: el.dataset.nextReceipt and el.dataset.today
--}}
<div id="recordMeta"
    data-next-receipt="{{ $next_receipt }}"
    data-today="{{ date('Y-m-d') }}"
    style="display:none;">
</div>

<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:22px;flex-wrap:wrap;gap:10px;">
    <div></div>
    <a href="{{ route('collector.contributions.index') }}"
       style="display:inline-flex;align-items:center;gap:7px;padding:9px 18px;background:#fff;border:1.5px solid #d1e8d9;color:#5a8060;border-radius:10px;font-size:13px;font-weight:600;text-decoration:none;transition:all .2s;">
        <i class="fas fa-list"></i> View All Contributions
    </a>
</div>

<div class="record-layout">

    {{-- ── FORM CARD ── --}}
    <div class="form-card">
        <div class="form-card-header">
            <div class="form-card-icon"><i class="fas fa-plus"></i></div>
            <div>
                <div class="form-card-title">New Contribution Record</div>
                <div class="form-card-subtitle">Fill in the details below to record a payment</div>
            </div>
        </div>

        <form method="POST" action="{{ route('collector.record.store') }}" id="recordForm">
            @csrf
            <div class="form-body">

                {{-- Receipt + Date --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">
                            <i class="fas fa-receipt"></i> Receipt Number
                        </label>
                        <input type="text" name="receipt_no" id="receipt_no"
                            class="form-input"
                            value="{{ old('receipt_no', $next_receipt) }}"
                            required autocomplete="off"
                            oninput="updatePreview()">
                    </div>
                    <div class="form-group">
                        <label class="form-label required">
                            <i class="fas fa-calendar-alt"></i> Contribution Date
                        </label>
                        <input type="date" name="contribution_date" id="contribution_date"
                            class="form-input"
                            value="{{ old('contribution_date', date('Y-m-d')) }}"
                            required onchange="updatePreview()">
                    </div>
                </div>

                {{-- Farmer — Searchable Dropdown --}}
                <div class="form-group" style="position:relative;">
                    <label class="form-label required">
                        <i class="fas fa-user"></i> Farmer
                    </label>

                    {{-- Hidden input submitted with form --}}
                    <input type="hidden" id="farmer_id" name="farmer_id" required>

                    {{-- Search box --}}
                    <div style="position:relative;">
                        <input type="text" id="collFarmerSearch"
                            placeholder="Search by name or farmer ID..."
                            autocomplete="off"
                            class="form-input"
                            style="padding-right:36px;"
                            oninput="collFilterFarmer(this.value)"
                            onfocus="collOpenFarmerDd()"
                            onkeydown="collFarmerKeydown(event)">
                        <i class="fas fa-search" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none;font-size:13px;"></i>
                    </div>

                    {{-- Dropdown list --}}
                    <div id="collFarmerDd"
                         style="display:none;position:absolute;z-index:999;width:100%;background:#fff;border:1.5px solid #d1e8d9;border-top:none;border-radius:0 0 8px 8px;max-height:200px;overflow-y:auto;box-shadow:0 6px 16px rgba(0,0,0,.12);">
                    </div>

                    {{-- Farmer data for JS --}}
                    <script id="collFarmerData" type="application/json">
                        @json($farmers->map(fn($f) => ['id' => $f->farmer_id, 'name' => $f->name]))
                    </script>
                </div>

                {{-- Amount + Status --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required">
                            <i class="fas fa-money-bill-wave"></i> Amount (₱)
                        </label>
                        <div class="input-with-prefix">
                            <span class="input-prefix">₱</span>
                            <input type="number" name="amount" id="amount"
                                class="form-input"
                                step="0.01" min="1" placeholder="0.00"
                                value="{{ old('amount') }}" required
                                oninput="updatePreview()">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label required">
                            <i class="fas fa-info-circle"></i> Status
                        </label>
                        <select name="status" id="status" class="form-input" required onchange="updatePreview()">
                            <option value="Paid"    {{ old('status','Paid')==='Paid'    ? 'selected' : '' }}>Paid</option>
                            <option value="Pending" {{ old('status')==='Pending'        ? 'selected' : '' }}>Pending</option>
                            <option value="Overdue" {{ old('status')==='Overdue'        ? 'selected' : '' }}>Overdue</option>
                        </select>
                    </div>
                </div>

                {{-- Payment Method + Season --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-credit-card"></i> Payment Method
                        </label>
                        <select name="payment_method" id="payment_method" class="form-input" onchange="updatePreview()">
                            <option value="">— Select Method —</option>
                            <option value="Cash">Cash</option>
                            <option value="GCash">GCash</option>
                            <option value="Check">Check</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">
                            <i class="fas fa-seedling"></i> Cropping Season
                        </label>
                        <select name="cropping_season" id="cropping_season" class="form-input" onchange="updatePreview()">
                            <option value="">— Select Season —</option>
                            <option value="Wet Season" {{ old('cropping_season')==='Wet Season' ? 'selected':'' }}>Wet Season</option>
                            <option value="Dry Season" {{ old('cropping_season')==='Dry Season' ? 'selected':'' }}>Dry Season</option>
                        </select>
                    </div>
                </div>

                {{-- Remarks --}}
                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-sticky-note"></i> Remarks
                    </label>
                    <textarea name="remarks" id="remarks" class="form-input" rows="2"
                        placeholder="Optional notes...">{{ old('remarks') }}</textarea>
                </div>

            </div>{{-- /form-body --}}

            <div class="form-footer">
                <button type="reset" class="btn-reset" onclick="resetPreview()">
                    <i class="fas fa-undo"></i> Reset
                </button>
                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Record Payment
                </button>
            </div>
        </form>
    </div>{{-- /form-card --}}

    {{-- ── SIDE PANEL ── --}}
    <div class="side-panel">

        {{-- Receipt Preview --}}
        <div class="preview-card">
            <div class="preview-card-header">
                <i class="fas fa-eye"></i> Receipt Preview
            </div>
            <div class="receipt-preview">
                <div class="rp-header">
                    <i class="fas fa-water rp-icon"></i>
                    <div class="rp-title">NIA PORTAL</div>
                    <div class="rp-sub">National Irrigation Administration</div>
                    <div class="rp-receipt-no" id="rv_receipt">{{ $next_receipt }}</div>
                </div>
                <div class="rp-body">
                    <div class="rp-row"><span class="rp-label">Farmer</span><span class="rp-val" id="rv_farmer">—</span></div>
                    <div class="rp-row"><span class="rp-label">Date</span><span class="rp-val" id="rv_date">{{ date('Y-m-d') }}</span></div>
                    <div class="rp-row"><span class="rp-label">Season</span><span class="rp-val" id="rv_season">—</span></div>
                    <div class="rp-row"><span class="rp-label">Method</span><span class="rp-val" id="rv_method">—</span></div>
                    <div class="rp-row rp-amount-row">
                        <span class="rp-label">Amount</span>
                        <span class="rp-val rp-amount" id="rv_amount">₱0.00</span>
                    </div>
                    <div class="rp-row">
                        <span class="rp-label">Status</span>
                        <span class="rp-val rv-paid" id="rv_status">Paid</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Summary --}}
        <div class="summary-card">
            <div class="summary-header">
                <i class="fas fa-chart-bar"></i> Today's Summary
            </div>
            <ul class="summary-list">
                <li>
                    <i class="fas fa-file-invoice" style="color:#27ae60;"></i>
                    <span><strong>{{ $today_count }}</strong> payment(s) recorded today</span>
                </li>
                <li>
                    <i class="fas fa-coins" style="color:#27ae60;"></i>
                    <span><strong>&#8369;{{ number_format($today_amount, 2) }}</strong> collected today</span>
                </li>
                <li>
                    <i class="fas fa-hourglass-half" style="color:#f39c12;"></i>
                    <span><strong>{{ $pending_count }}</strong> pending payment(s) awaiting collection</span>
                </li>
                <li>
                    <i class="fas fa-exclamation-circle" style="color:#dc2626;"></i>
                    <span><strong>{{ $overdue_count }}</strong> overdue account(s) need follow-up</span>
                </li>
            </ul>
        </div>

        {{-- Tips --}}
        <div class="tips-card">
            <div class="tips-header">
                <i class="fas fa-lightbulb"></i> Recording Tips
            </div>
            <ul class="tips-list">
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Always verify the <strong>Farmer ID</strong> before saving.</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Select the correct <strong>Cropping Season</strong> for accurate reporting.</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Use <strong>Cash</strong> or <strong>GCash</strong> for the payment method when applicable.</span>
                </li>
                <li>
                    <i class="fas fa-check-circle"></i>
                    <span>Receipt numbers are auto-generated — do not change unless needed.</span>
                </li>
            </ul>
        </div>

    </div>{{-- /side-panel --}}

</div>{{-- /record-layout --}}

@endsection

@section('scripts')
<script>
// ── Searchable farmer dropdown ────────────────────────────────────────────────
(function () {
    var _farmers = null;
    var _hi = -1;

    function getFarmers() {
        if (_farmers) return _farmers;
        try { _farmers = JSON.parse(document.getElementById('collFarmerData')?.textContent || '[]'); }
        catch (e) { _farmers = []; }
        return _farmers;
    }

    window.collOpenFarmerDd = function () {
        collFilterFarmer(document.getElementById('collFarmerSearch')?.value || '');
    };

    window.collFilterFarmer = function (query) {
        var dd      = document.getElementById('collFarmerDd');
        var farmers = getFarmers();
        var q       = query.trim().toLowerCase();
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
        document.getElementById('farmer_id').value        = id;
        document.getElementById('collFarmerSearch').value = name + ' — ' + id;
        document.getElementById('collFarmerDd').style.display = 'none';
        _hi = -1;
        if (typeof updatePreview === 'function') updatePreview();
    };

    window.collFarmerKeydown = function (e) {
        var dd    = document.getElementById('collFarmerDd');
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
        if (!e.target.closest('#collFarmerSearch') && !e.target.closest('#collFarmerDd')) {
            var dd = document.getElementById('collFarmerDd');
            if (dd) dd.style.display = 'none';
        }
    });
})();
</script>
@endsection

{{-- updatePreview/resetPreview live in record.js, reads data from #recordMeta --}}