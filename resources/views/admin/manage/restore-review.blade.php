@extends('layouts.app')
@section('title', 'Review Backup')
@section('heading', 'Review Backup Before Restoring')
@section('content')
<section class="panel"><h2>Backup from {{ \Carbon\Carbon::parse($createdAt)->timezone('Asia/Manila')->format('M d, Y h:i A') }}</h2>
<p>This backup contains {{ number_format($counts['users']) }} accounts, {{ number_format($counts['products']) }} products, {{ number_format($counts['raw_materials']) }} raw materials, and {{ number_format($counts['sales']) }} sale entries.</p>
<div class="account-note"><strong>Restoring replaces your current shop data.</strong><p>Changes made after this backup will no longer appear. Accounts and regular passwords return to their backed-up state. Anyone who still had a temporary password in the backup will need a new one. Current users will be signed out. Use an Admin account from the backup to sign in again.</p><p>An automatic safety copy of your current data will be saved first. Administrative activity history is kept.</p></div>
<form method="POST" action="{{ route('admin.manage.backups.restore') }}">@csrf
<input type="hidden" name="preview_id" value="{{ $previewId }}">
<label style="display:flex;align-items:flex-start;gap:10px"><input style="width:18px;min-height:18px;flex:0 0 18px;margin-top:4px" type="checkbox" name="confirm_restore" value="1" required> I understand and want to replace the current shop data with this backup.</label>
<label for="restore_password">Your current password to confirm</label><input id="restore_password" name="current_password" type="password" autocomplete="current-password" required>
<div class="form-actions"><a class="button secondary" href="{{ route('admin.manage.backups') }}">Cancel</a><button type="submit">Restore this backup</button></div>
</form></section>
@endsection
