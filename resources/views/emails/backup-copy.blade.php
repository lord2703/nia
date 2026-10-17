{{-- Sent by App\Mail\BackupCopy from the backup:run --email command (weekly, if switched on in Settings). --}}
@extends('emails.layout', ['theme' => 'green', 'badge' => 'Weekly Backup'])

@section('content')
    <p>Hello,</p>
    <p>Attached is this week's encrypted backup of the BFIA Portal database: <strong>{{ $fileName }}</strong>.</p>
    <div class="note">Keep this email. If the server is ever lost, this file and the <strong>BACKUP_KEY</strong> (kept in a safe place, never in email) are what is needed to restore the records. See docs/backup-and-recovery.md.</div>
    <p>The file is encrypted. It cannot be opened or read without the backup key.</p>
@endsection
