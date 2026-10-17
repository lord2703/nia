{{-- Result of an Import CSV "Check File" / "Import" (Admin\ImportController); flashed for one page load. --}}
@if($result = session('import_result'))
<div class="import-result {{ $result['ok'] ? 'ok' : 'bad' }}" role="{{ $result['ok'] ? 'status' : 'alert' }}">
    <div class="import-result-head">
        <i class="fas {{ $result['ok'] ? 'fa-check-circle' : 'fa-exclamation-triangle' }}" aria-hidden="true"></i>
        {{ $result['message'] }}
        <button type="button" onclick="this.closest('.import-result').remove()" aria-label="Dismiss"><i class="fas fa-times" aria-hidden="true"></i></button>
    </div>
    @if(!empty($result['errors']))
        <ul>
            @foreach($result['errors'] as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
</div>
@endif
