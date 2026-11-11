@extends('layouts.app')
@section('title', 'Password recovery requests')
@section('heading', 'Password recovery requests')
@section('content')
<div class="toolbar">
    <a class="button secondary" href="{{ route('admin.accounts.index') }}">&larr; Back to Manage Accounts</a>
</div>
<p>Verify the employee’s identity in person before approving a request. Temporary passwords expire after 24 hours and can be used for one sign-in.</p>
@if($temporaryPassword)
<section class="credential-note"><h2>Temporary password — copy it now</h2><p>Give this password privately to {{ $temporaryEmail }}. It will not be shown again.</p>
<div class="credential-copy"><input id="recoveryPassword" value="{{ $temporaryPassword }}" readonly aria-label="Temporary recovery password" autocomplete="off"><button type="button" data-copy-password="recoveryPassword">Copy password</button></div><p class="copy-status" role="status"></p></section>
<script src="{{ asset('js/account-onboarding.js') }}" defer></script>
@endif
<div class="panel"><table class="recovery-requests-table"><thead><tr><th scope="col">Employee</th><th scope="col">Email</th><th scope="col">Requested</th><th scope="col">Status</th><th scope="col">Review</th></tr></thead><tbody>
@forelse($requests as $entry)
<tr><td>{{ $entry->user->name }}</td><td>{{ $entry->user->email }}</td><td>{{ $entry->created_at->timezone('Asia/Manila')->format('M d, Y g:i A') }} PHT</td><td>{{ ucfirst($entry->status) }}</td><td>
@if($entry->status === 'pending')
<form method="POST" action="{{ route('admin.password-recovery.review', $entry) }}">@csrf
<input type="hidden" name="_recovery_id" value="{{ $entry->id }}">
<label for="review_{{ $entry->id }}">Your admin password</label><input type="password" id="review_{{ $entry->id }}" name="current_password" autocomplete="current-password" required>
@if((string) old('_recovery_id') === (string) $entry->id)
    @error('current_password')<p class="field-error" role="alert">{{ $message }}</p>@enderror
    @error('decision')<p class="field-error" role="alert">{{ $message }}</p>@enderror
@endif
<div class="actions" style="margin-top:10px"><button type="submit" name="decision" value="approve">Approve</button><button type="submit" name="decision" value="reject" class="button danger">Reject</button></div></form>
@else <span class="muted">{{ $entry->used_at ? 'Temporary password used' : 'Reviewed' }}</span> @endif
</td></tr>
@empty <tr><td colspan="5">No password recovery requests yet.</td></tr> @endforelse
</tbody></table>@include('partials.pagination', ['paginator'=>$requests, 'label'=>'Recovery request pages'])</div>
@endsection
