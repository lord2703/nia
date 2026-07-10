{{--
    resources/views/partials/nia-form-select.blade.php
    SELECT dropdowns only. For text/number/date use nia-form-field.blade.php
    
    Usage: @include('partials.nia-form-select', [
        'name'    => 'field_name',           // required
        'label'   => 'Field Label',          // required
        'options' => ['Option1','Option2'],  // required - array of option strings
        'default' => 'Option1',              // optional - pre-selected value
        'required'=> false,                  // optional
        'span'    => 2,                      // optional, for grid-column span
    ])
--}}
@php
    $sId      = $id ?? $name;
    $sReq     = $required ?? false;
    $sDefault = $default  ?? '';
    $sSpan    = $span     ?? null;
    // $options MUST be passed — if missing, blade will error. Always pass it.
@endphp
<div style="display:flex;flex-direction:column;gap:4px;{{ $sSpan ? 'grid-column:span '.$sSpan.';' : '' }}">
    <label for="{{ $sId }}" style="font-size:10px;font-weight:700;color:#5a8060;text-transform:uppercase;letter-spacing:.4px;">
        {{ $label }}@if($sReq)<span style="color:#e74c3c;margin-left:2px;">*</span>@endif
    </label>
    <select
        id="{{ $sId }}"
        name="{{ $name }}"
        {{ $sReq ? 'required' : '' }}
        style="padding:8px 10px;border:1.5px solid #d1e8d9;border-radius:8px;font-size:12px;
               font-family:inherit;background:#f8fffe;color:#1a2e1a;
               outline:none;width:100%;cursor:pointer;box-sizing:border-box;"
    >
        <option value="">Select</option>
        @foreach($options as $opt)
            <option value="{{ $opt }}" {{ $sDefault === $opt ? 'selected' : '' }}>{{ $opt }}</option>
        @endforeach
    </select>
</div>