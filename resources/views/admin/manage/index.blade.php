@extends('layouts.app')
@section('title', 'Manage Shop')
@section('heading', 'Manage Shop')
@section('content')
<link rel="stylesheet" href="{{ asset('css/shop-management.css') }}?v={{ filemtime(public_path('css/shop-management.css')) }}">
<p class="shop-intro">Manage your shop in a few simple steps. Choose what you want to do below.</p>
<div class="shop-stats"><span><strong>{{ $adminCount }}</strong> active Admin {{ $adminCount === 1 ? 'account' : 'accounts' }}</span><span><strong>{{ $employeeCount }}</strong> active employees</span><span>Reseller discount: <strong>{{ $settings['reseller_discount'] }}%</strong></span></div>
<div class="shop-tools">
    @foreach([
        ['admin.manage.settings', 'file', 'Sales discount', 'Set the reseller discount and keep a record of changes.'],
        ['admin.backlogs.index', 'chart', 'View activity history', 'See who made a sale, signed in, or changed shop settings.'],
        ['admin.manage.backups', 'archive', 'Back up or recover shop data', 'Save a copy of your data or review a backup before restoring it.'],
        ['admin.manage.password', 'eye', 'Change my password', 'Update the password you use to sign in.'],
    ] as [$route, $icon, $title, $description])
    @if($route !== 'admin.manage.password' || auth()->user()->isSuperAdmin())
    <a class="panel shop-tool" href="{{ route($route) }}"><span class="shop-tool-icon"><x-icon :name="$icon" /></span><div><h2>{{ $title }}</h2><p>{{ $description }}</p><span>Open &rarr;</span></div></a>
    @endif
    @endforeach
</div>
<p class="shop-help">Only Admin accounts can use these controls. Employee accounts continue to use their existing workspace.</p>
@endsection
