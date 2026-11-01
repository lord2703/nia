{{--
    One labelled input of the registration form (partials/registration/form.blade.php).
    'name', 'label' required; optional 'id', 'type', 'placeholder', 'value', 'required', 'readonly', 'step', 'min', 'max',
    'wide' (spans two grid columns), 'digits' (numbers only, up to 20) and 'auto' (browser autocomplete token; staff forms pass none so the browser
    doesn't offer the staff member's own details). A server error for the field shows under it; register-form.js
    uses the same spot for "Please fill in this field."
--}}
@php
    $fId  = $id ?? $name;
    $fErr = $errors->first($name);
@endphp
<div class="rg-field{{ ($wide ?? false) ? ' rg-span-2' : '' }}{{ $fErr ? ' is-invalid' : '' }}" data-label="{{ $label }}">
    <label for="{{ $fId }}" class="rg-label">{{ $label }}@if($required ?? false)<span class="rg-req" aria-hidden="true">*</span>@endif</label>
    <input
        type="{{ $type ?? 'text' }}"
        id="{{ $fId }}"
        name="{{ $name }}"
        value="{{ old($name, $value ?? '') }}"
        placeholder="{{ $placeholder ?? '' }}"
        autocomplete="{{ $auto ?? 'off' }}"
        class="rg-input"
        aria-describedby="{{ $fId }}_err"
        @if($required ?? false) required @endif
        @if($readonly ?? false) readonly @endif
        @if($fErr) aria-invalid="true" @endif
        @isset($step) step="{{ $step }}" @endisset
        @isset($min) min="{{ $min }}" @endisset
        @isset($max) max="{{ $max }}" @endisset
        @if($digits ?? false) data-digits-only inputmode="numeric" maxlength="20" @endif
    >
    <p class="rg-field-error" id="{{ $fId }}_err">{{ $fErr }}</p>
</div>
