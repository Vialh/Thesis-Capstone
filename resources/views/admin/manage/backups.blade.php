@extends('layouts.app')
@section('title', 'Back Up & Recover')
@section('heading', 'Back Up & Recover')
@section('content')
<a class="button secondary" href="{{ route('admin.manage.index') }}">&larr; Manage Shop</a>
<section class="panel" style="margin-top:20px"><h2>Weekly backups</h2><p>Saved weekly copies include accounts, products, materials, sales, stock and activity history, settings, notifications, password recovery records, and product photos. Download a copy here and use the recovery form below to restore it.</p>
@forelse($weeklyBackups as $weeklyBackup)
<p>{{ $weeklyBackup['created_at']->format('M d, Y h:i A') }} &middot; <a href="{{ route('admin.manage.backups.weekly', $weeklyBackup['name']) }}">Download weekly backup</a></p>
@empty<p>No weekly backups have been saved yet.</p>@endforelse
</section>
<section class="panel" style="margin-top:20px"><h2>1. Save a backup</h2><p>Save a protected copy of your accounts, products, materials, sales, activity history, shop settings, and product photos. Keep it somewhere safe.</p><p>This backup can be restored to this installation of your shop system. It does not include the application software.</p><form method="POST" action="{{ route('admin.manage.backups.download') }}" data-download>@csrf<button type="submit">Download shop backup</button></form></section>
@if(auth()->user()->isSuperAdmin())
<section class="panel" style="margin-top:20px"><h2>2. Recover from a backup</h2><p>Choose a backup file you previously downloaded. You will review its date and contents before any data changes.</p><form method="POST" enctype="multipart/form-data" action="{{ route('admin.manage.backups.review') }}">@csrf<label for="shop_backup">Choose a shop backup (.cmt)</label><input id="shop_backup" name="backup" type="file" accept=".cmt" required><div class="form-actions"><button type="submit">Review backup</button></div></form></section>
@endif
<section class="panel" style="margin-top:20px"><h2>Automatic safety copies</h2><p>A safety copy is saved before every restore, so the previous shop data can be recovered.</p>@forelse($copies as $copy)<p>{{ $copy->created_at->timezone('Asia/Manila')->format('M d, Y h:i A') }} &middot; {{ $copy->actor_name }} &middot; <a href="{{ route('admin.manage.backups.safety', $copy->changes['token']) }}">Download safety copy</a></p>@empty<p>No restores have been performed yet.</p>@endforelse</section>
@endsection
