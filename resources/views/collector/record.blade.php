@extends('layouts.collector')
@section('title', 'Record Payment')
@section('page_title', 'Record Payment')

@section('content')

@if(request('msg') === 'success')
<div id="pageToast" style="position:fixed;top:80px;right:24px;background:#15803d;color:#fff;padding:13px 22px;border-radius:10px;z-index:9999;font-weight:700;display:flex;align-items:center;gap:10px;box-shadow:0 6px 24px rgba(22,163,74,0.30);">
    <i class="fas fa-check-circle"></i>
    Receipt <strong>{{ request('saved_receipt') }}</strong> recorded successfully!
</div>
<script>(t => setTimeout(() => t?.remove(), 4000))(document.getElementById('pageToast'))</script>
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

{{-- Read by record.js. --}}
<div id="recordMeta"
    data-next-receipt="{{ $next_receipt }}"
    data-next-invoice="{{ $next_invoice }}"
    data-old-status="{{ old('status') ? '1' : '0' }}"
    style="display:none;">
</div>

<div class="record-layout">

    {{-- ── FORM CARD ── --}}
    <div class="form-card">
        <div class="card-header">
            <div class="card-header-icon"><i class="fas fa-plus"></i></div>
            <div>
                <div class="card-title">New Contribution Record</div>
                <div class="card-subtitle">Fill in the details below to record a payment</div>
            </div>
        </div>

        <form method="POST" action="{{ route('collector.record.store') }}" id="recordForm" onsubmit="return collValidateRecord(this)">
            @csrf
            <div class="form-body">

                {{-- Receipt + Date --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required" for="receipt_no">
                            <i class="fas fa-receipt"></i> Receipt Number
                        </label>
                        <input type="text" name="receipt_no" id="receipt_no"
                            class="form-input"
                            value="{{ old('receipt_no', $next_receipt) }}"
                            required autocomplete="off"
                            oninput="updatePreview()">
                        <input type="hidden" name="invoice_no" id="invoice_no"
                            value="{{ old('invoice_no', $next_invoice) }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label required" for="contribution_date">
                            <i class="fas fa-calendar-alt"></i> Contribution Date
                        </label>
                        <input type="date" name="contribution_date" id="contribution_date"
                            class="form-input"
                            value="{{ old('contribution_date', \App\Helpers\DateHelper::now()->toDateString()) }}"
                            required onchange="autoSetStatus(); updatePreview()">
                    </div>
                </div>

                {{-- Farmer — Searchable Dropdown --}}
                <div class="form-group" style="position:relative;">
                    <label class="form-label required" for="collFarmerSearch">
                        <i class="fas fa-user"></i> Farmer
                    </label>

                    @php $oldFarmer = $farmers->firstWhere('farmer_id', old('farmer_id')); @endphp
                    <input type="hidden" id="farmer_id" name="farmer_id" value="{{ $oldFarmer?->farmer_id }}">

                    <div style="position:relative;">
                        <input type="text" id="collFarmerSearch"
                            placeholder="Search by name or farmer ID..."
                            value="{{ $oldFarmer ? $oldFarmer->name . ' — ' . $oldFarmer->farmer_id : '' }}"
                            autocomplete="off"
                            class="form-input"
                            style="padding-right:36px;"
                            oninput="collFilterFarmer(this.value)"
                            onfocus="collOpenFarmerDd()"
                            onkeydown="collFarmerKeydown(event)">
                        <i class="fas fa-search" style="position:absolute;right:12px;top:50%;transform:translateY(-50%);color:var(--text-soft);pointer-events:none;font-size:13px;"></i>

                        <div id="collFarmerDd"
                             style="display:none;position:absolute;top:100%;left:0;margin-top:2px;z-index:999;width:100%;background:var(--surface);border:1.5px solid var(--line-strong);border-radius:8px;max-height:200px;overflow-y:auto;box-shadow:0 6px 16px rgba(0,0,0,.12);">
                        </div>
                    </div>

                    {{-- Farmer list for the search dropdown in record.js --}}
                    {{-- Built first: @json() splits its argument on commas, which would drop its safe-encoding flags. --}}
                    @php($farmerOptions = $farmers->map(fn ($f) => ['id' => $f->farmer_id, 'name' => $f->name]))
                    <script id="collFarmerData" type="application/json">
                        @json($farmerOptions)
                    </script>
                </div>

                {{-- Amount + Status --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label required" for="amount">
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
                        <label class="form-label required" for="status">
                            <i class="fas fa-info-circle"></i> Status
                            <span id="statusAutoHint" style="font-weight:600;color:var(--text-soft);text-transform:none;letter-spacing:0;">(auto-set from date)</span>
                        </label>
                        <select name="status" id="status" class="form-input" required onchange="markStatusOverridden(); updatePreview()">
                            <option value="Paid"    {{ old('status','Paid')==='Paid'    ? 'selected' : '' }}>Paid</option>
                            <option value="Pending" {{ old('status')==='Pending'        ? 'selected' : '' }}>Pending</option>
                            <option value="Overdue" {{ old('status')==='Overdue'        ? 'selected' : '' }}>Overdue</option>
                        </select>
                    </div>
                </div>

                {{-- Payment Method + Season --}}
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="payment_method">
                            <i class="fas fa-credit-card"></i> Payment Method
                        </label>
                        <select name="payment_method" id="payment_method" class="form-input" onchange="updatePreview()">
                            <option value="">— Select Method —</option>
                            <option value="Cash" {{ old('payment_method')==='Cash' ? 'selected':'' }}>Cash</option>
                            <option value="GCash" {{ old('payment_method')==='GCash' ? 'selected':'' }}>GCash</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="cropping_season">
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
                <div class="form-group remarks-group">
                    <label class="form-label" for="remarks">
                        <i class="fas fa-sticky-note"></i> Remarks
                    </label>
                    <textarea name="remarks" id="remarks" class="form-input" rows="2"
                        placeholder="Optional notes...">{{ old('remarks') }}</textarea>
                </div>

                {{-- GCash QR uploaded on the admin Settings page; shown by updatePreview() when GCash is selected. --}}
                <div id="gcashQrWrap" style="display:none;margin-bottom:12px;padding:14px;background:var(--surface-2);border:1px solid var(--green-line-soft);border-radius:10px;text-align:center;">
                    <div style="font-size:11px;font-weight:700;color:var(--brand-text);text-transform:uppercase;margin-bottom:8px;">
                        <i class="fas fa-qrcode"></i> Scan to Pay via GCash
                    </div>
                    @if(!empty($gcash_qr_image))
                        <img src="{{ $gcash_qr_image }}" alt="GCash QR" style="width:140px;height:140px;object-fit:contain;background:var(--surface);border-radius:8px;padding:6px;border:1px solid var(--line-strong);">
                    @else
                        <div style="font-size:12px;color:var(--text-soft);padding:10px;">No GCash QR code has been uploaded yet. Ask an admin to add one in Settings.</div>
                    @endif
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

    {{-- ── RECEIPT PREVIEW ── --}}
    <div class="preview-card">
        <div class="card-header">
            <div class="card-header-icon"><i class="fas fa-eye"></i></div>
            <div>
                <div class="card-title">Receipt Preview</div>
                <div class="card-subtitle">Updates as you type</div>
            </div>
        </div>
        <div class="preview-body">
            <div class="receipt-preview">
                <div class="rp-header">
                    <i class="fas fa-water rp-icon"></i>
                    <div class="rp-title">BFIA PORTAL</div>
                    <div class="rp-sub">Barbaza Farmers Irrigators Association</div>
                    <div class="rp-receipt-no" id="rv_receipt">{{ $next_receipt }}</div>
                    <div style="font-size:10px;color:var(--text-soft);margin-top:2px;letter-spacing:1px;" id="rv_invoice">Invoice No. {{ $next_invoice }}</div>
                </div>
                <div class="rp-body">
                    <div class="rp-row"><span class="rp-label">Farmer</span><span class="rp-val" id="rv_farmer">—</span></div>
                    <div class="rp-row"><span class="rp-label">Date</span><span class="rp-val" id="rv_date">{{ \App\Helpers\DateHelper::now()->toDateString() }}</span></div>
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
    </div>

</div>{{-- /record-layout --}}

@endsection
