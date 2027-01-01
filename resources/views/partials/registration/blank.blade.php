{{-- A fill-in blank inside the wording of the paper form (partials/registration/form.blade.php and agreement.blade.php).
     'name' and 'label' (read by screen readers) required; optional 'type', 'placeholder', 'class', 'max'.
     'copy' => true: the same detail is asked elsewhere on the form, so this one isn't submitted; register-form.js keeps
     the two alike. 'print' is what the printed form shows when the blank is empty. --}}
<input type="{{ $type ?? 'text' }}" @if($copy ?? false) data-copy="{{ $name }}" @else id="{{ $name }}" name="{{ $name }}" @endif
       value="{{ old($name) }}" class="rg-fill {{ $class ?? '' }}" aria-label="{{ $label }}" placeholder="{{ $placeholder ?? '' }}"
       autocomplete="off" @isset($print) data-print-blank="{{ $print }}" @endisset
       @if(($type ?? 'text') === 'text') maxlength="{{ $max ?? 100 }}" @endif @error($name) aria-invalid="true" @enderror>