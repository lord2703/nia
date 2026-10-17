{{--
    resources/views/partials/nia-form-field.blade.php
    INPUT fields only. For select dropdowns use nia-form-select.blade.php
    
    Usage: @include('partials.nia-form-field', [
        'name'        => 'field_name',       // required
        'label'       => 'Field Label',      // required
        'id'          => 'field_id',         // optional, defaults to field_name
        'type'        => 'text',             // optional, default: 'text'
        'placeholder' => 'hint...',          // optional
        'value'       => '',                 // optional
        'required'    => true,               // optional
        'readonly'    => false,              // optional
        'step'        => '0.01',             // optional, for number inputs
        'min' / 'max' => '0' / '999',        // optional, for number inputs
        'span'        => 2,                  // optional, for grid-column span
    ])
--}}
@php
    $fId      = $id ?? $name;
    $fType    = $type ?? 'text';
    $fReq     = $required ?? false;
    $fRO      = $readonly ?? false;
    $fVal     = old($name, $value ?? '');
    $fPH      = $placeholder ?? '';
    $fStep    = $step ?? null;
    $fMin     = $min ?? null;
    $fMax     = $max ?? null;
    $fSpan    = $span ?? null;
@endphp
<div style="display:flex;flex-direction:column;gap:4px;{{ $fSpan ? 'grid-column:span '.$fSpan.';' : '' }}">
    <label for="{{ $fId }}" style="font-size:10px;font-weight:700;color:#456849;text-transform:uppercase;letter-spacing:.4px;">
        {{ $label }}@if($fReq)<span style="color:#b42a1d;margin-left:2px;">*</span>@endif
    </label>
    <input
        type="{{ $fType }}"
        id="{{ $fId }}"
        name="{{ $name }}"
        value="{{ $fVal }}"
        placeholder="{{ $fPH }}"
        autocomplete="off"
        {{ $fReq ? 'required' : '' }}
        {{ $fRO  ? 'readonly' : '' }}
        @if($fStep !== null) step="{{ $fStep }}" @endif
        @if($fMin !== null) min="{{ $fMin }}" @endif
        @if($fMax !== null) max="{{ $fMax }}" @endif
        style="padding:8px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;font-family:inherit;
               background:{{ $fRO ? '#f1f5f9' : '#f8fffe' }};
               color:{{ $fRO ? '#475569' : '#1a2e1a' }};
               outline:none;width:100%;box-sizing:border-box;"
    >
</div>