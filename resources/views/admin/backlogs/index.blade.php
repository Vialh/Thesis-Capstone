@extends('layouts.app')
@section('title', 'Activity History')
@section('heading', 'Activity History')
@section('content')
<link rel="stylesheet" href="{{ asset('css/backlogs.css') }}?v={{ filemtime(public_path('css/backlogs.css')) }}">
<p class="backlog-intro">Trace completed sales to the person who recorded them and review account sign-ins. Times are shown in Philippine time.</p>
<nav class="backlog-tabs" aria-label="Backlog history">
    <a class="button {{ $isSales ? '' : 'secondary' }}" href="{{ route('admin.backlogs.index', ['tab' => 'sales']) }}" @if($isSales) aria-current="page" @endif>Sales History</a>
    <a class="button {{ !$isSales && !$isChanges ? '' : 'secondary' }}" href="{{ route('admin.backlogs.index', ['tab' => 'logins']) }}" @if(!$isSales && !$isChanges) aria-current="page" @endif>Login History</a>
    <a class="button {{ $isChanges ? '' : 'secondary' }}" href="{{ route('admin.backlogs.index', ['tab' => 'changes']) }}" @if($isChanges) aria-current="page" @endif>Shop Changes</a>
</nav>
<section class="panel">
    <form method="GET" action="{{ route('admin.backlogs.index') }}" class="backlog-filters filter-form">
        <input type="hidden" name="tab" value="{{ $filters['tab'] }}">
        @if($isSales && $filters['login'])<input type="hidden" name="login" value="{{ $filters['login'] }}">@endif
        <div class="filter-fields">
            <div class="backlog-search"><label for="backlog_search">Search {{ $isSales ? 'cashier, product, or reference' : ($isChanges ? 'person or change' : 'name or email') }}</label><input id="backlog_search" type="search" name="search" value="{{ $filters['search'] }}" maxlength="255"></div>
            <div><label for="backlog_from">Date From</label><input id="backlog_from" type="date" name="from" value="{{ $filters['from'] }}"></div>
            <div><label for="backlog_to">Date To</label><input id="backlog_to" type="date" name="to" value="{{ $filters['to'] }}"></div>
        </div>
        <div class="filter-actions">
            <button type="submit">Apply Filters</button>
            <a class="button secondary" href="{{ route('admin.backlogs.index', ['tab' => $filters['tab']]) }}">Reset</a>
        </div>
    </form>
    @if($isSales)
        <p class="backlog-note">Each row is a sold item. Items paid together share a transaction reference. Older sales without cashier details are marked Not recorded.</p>
        @if($filters['login'])<p class="backlog-note">Showing sales linked to login #{{ $filters['login'] }}. <a href="{{ route('admin.backlogs.index') }}">Show all sales</a></p>@endif
        <table class="backlog-table">
            <thead><tr><th>Sale / Transaction</th><th>Recorded By</th><th>Product</th><th>Quantity</th><th>Amount</th><th>Date and Time</th><th>Login</th></tr></thead>
            <tbody>
            @forelse($entries as $sale)
                <tr>
                    <td><strong>#{{ $sale->id }}</strong><small class="backlog-reference">{{ $sale->transaction_reference ?? 'Legacy sale' }}</small></td>
                    <td><strong>{{ $sale->cashier_name ?? 'Not recorded' }}</strong>@if($sale->cashier_email)<small>{{ $sale->cashier_email }}</small><small>{{ ucfirst($sale->cashier_role) }}@if($sale->user_id) &middot; User #{{ $sale->user_id }}@endif</small>@endif</td>
                    <td>{{ $sale->product_name ?? $sale->product?->name ?? 'Removed product' }}</td>
                    <td>{{ $sale->quantity }}</td>
                    <td class="backlog-amount">&#8369; {{ number_format((float) $sale->total_price, 2) }}</td>
                    <td>{{ $sale->sold_at?->timezone('Asia/Manila')->format('M d, Y h:i A') ?? 'Not recorded' }}</td>
                    <td>{{ $sale->login_log_id ? '#'.$sale->login_log_id : 'Not recorded' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty">No sales match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    @elseif($isChanges)
        <p class="backlog-note">Read-only history of account access, shop settings, backups, stock changes, and product archiving and restoration. Passwords and backup contents are never displayed here.</p>
        <table class="backlog-table"><thead><tr><th>Date and Time</th><th>Changed By</th><th>Item</th><th>What Happened</th></tr></thead><tbody>
        @forelse($entries as $entry)<tr><td>{{ $entry->created_at->timezone('Asia/Manila')->format('M d, Y h:i A') }}</td><td><strong>{{ $entry->actor_name }}</strong><small>{{ $entry->actor_email }}</small></td><td>{{ $entry->subject }}</td><td>{{ $entry->summary }}</td></tr>@empty<tr><td colspan="4" class="empty">No shop changes match these filters.</td></tr>@endforelse
        </tbody></table>
    @else
        <p class="backlog-note">Successful sign-ins are recorded from the time this module was added. No sign-out recorded may mean the browser was closed or the session expired.</p>
        <table class="backlog-table">
            <thead><tr><th>Login</th><th>Account</th><th>Role</th><th>Signed In</th><th>Signed Out</th><th>Sales</th></tr></thead>
            <tbody>
            @forelse($entries as $login)
                <tr>
                    <td>#{{ $login->id }}</td>
                    <td><strong>{{ $login->user_name }}</strong><small>{{ $login->user_email }}</small>@if($login->user_id)<small>User #{{ $login->user_id }}</small>@endif</td>
                    <td>{{ ucfirst($login->user_role) }}</td>
                    <td>{{ $login->signed_in_at->timezone('Asia/Manila')->format('M d, Y h:i A') }}</td>
                    <td>{{ $login->signed_out_at?->timezone('Asia/Manila')->format('M d, Y h:i A') ?? 'No sign-out recorded' }}</td>
                    <td><a href="{{ route('admin.backlogs.index', ['tab' => 'sales', 'login' => $login->id]) }}">{{ $login->sales_count }} sale {{ $login->sales_count === 1 ? 'entry' : 'entries' }}</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">No sign-ins match these filters.</td></tr>
            @endforelse
            </tbody>
        </table>
    @endif
    @include('partials.pagination', ['paginator' => $entries, 'label' => 'Backlog pages'])
</section>
@endsection
