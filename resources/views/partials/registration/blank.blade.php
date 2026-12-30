{{-- A fill-in blank inside the wording of the paper form (partials/registration/form.blade.php).
     'name' and 'label' (read by screen readers) required; optional 'type', 'placeholder', 'class'. --}}
<input type="{{ $type ?? 'text' }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" class="rg-fill {{ $class ?? '' }}"
       aria-label="{{ $label }}" placeholder="{{ $placeholder ?? '' }}" autocomplete="off"
       @if(($type ?? 'text') === 'text') maxlength="100" @endif @error($name) aria-invalid="true" @enderror>
