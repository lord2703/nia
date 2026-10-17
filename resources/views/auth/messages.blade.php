{{-- Error/success boxes for the auth/layout pages; $field is the error key the page's controller uses. --}}
@if($errors->has($field))
<div class="err-box" role="alert">
    <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
    {{ $errors->first($field) }}
    <button onclick="this.parentElement.remove()" type="button" aria-label="Dismiss"><i class="fas fa-times" aria-hidden="true"></i></button>
</div>
@endif

@if(session('status'))
<div class="ok-box" role="status">
    <i class="fas fa-check-circle" aria-hidden="true"></i>
    {{ session('status') }}
</div>
@endif
