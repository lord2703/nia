{{--
    "Import CSV" button + dialog on admin/farmers and admin/contributions; posts to Admin\ImportController.
    $type = 'farmers' | 'contributions', $help = short note about the columns.
--}}
@php $dialogId = 'importDialog-' . $type; @endphp

<button type="button" class="btn-import" onclick="document.getElementById('{{ $dialogId }}').showModal()">
    <i class="fas fa-file-import" aria-hidden="true"></i> Import CSV
</button>

<dialog id="{{ $dialogId }}" class="import-dialog" aria-labelledby="{{ $dialogId }}-title">
    <form method="POST" action="{{ route('admin.import.store', $type) }}" enctype="multipart/form-data">
        @csrf
        <h3 id="{{ $dialogId }}-title"><i class="fas fa-file-import" aria-hidden="true"></i> Import {{ ucfirst($type) }} from CSV</h3>
        <ol>
            <li><a href="{{ route('admin.import.template', $type) }}">Download the template</a> and fill in one row per record (Excel is fine).</li>
            <li>{{ $help }}</li>
            <li>Save it in Excel with <strong>File → Save As → CSV UTF-8</strong>.</li>
            <li>Click <strong>Check File</strong> first. Nothing is saved until every row is valid and you click <strong>Import</strong>.</li>
        </ol>
        <label for="{{ $dialogId }}-file">CSV file</label>
        <input type="file" id="{{ $dialogId }}-file" name="file" accept=".csv,text/csv" required>
        <div class="import-actions">
            <button type="button" class="btn-import-cancel" onclick="this.closest('dialog').close()">Cancel</button>
            <button type="submit" name="mode" value="check" class="btn-import-check"><i class="fas fa-search" aria-hidden="true"></i> Check File</button>
            <button type="submit" name="mode" value="import" class="btn-import-go"><i class="fas fa-upload" aria-hidden="true"></i> Import</button>
        </div>
    </form>
</dialog>
