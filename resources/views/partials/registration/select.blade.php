{{--
    One labelled dropdown of the registration form (partials/registration/form.blade.php).
    'name', 'label', 'options' required. 'options' is a plain list (value = text) or [value => text].
    Optional 'id', 'required'.
--}}
@php
    $sId      = $id ?? $name;
    $sErr     = $errors->first($name);
    $sCurrent = (string) old($name, '');
    $sOptions = array_is_list($options) ? array_combine($options, $options) : $options;
@endphp
<div class="rg-field{{ $sErr ? ' is-invalid' : '' }}" data-label="{{ $label }}">
    <label for="{{ $sId }}" class="rg-label">{{ $label }}@if($required ?? false)<span class="rg-req" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $sId }}" name="{{ $name }}" class="rg-input rg-select" aria-describedby="{{ $sId }}_err"
        @if($required ?? false) required @endif @if($sErr) aria-invalid="true" @endif>
        <option value="">Select</option>
        @foreach($sOptions as $value => $text)
            <option value="{{ $value }}" @selected($sCurrent === (string) $value)>{{ $text }}</option>
        @endforeach
    </select>
    <p class="rg-field-error" id="{{ $sId }}_err">{{ $sErr }}</p>
</div>
