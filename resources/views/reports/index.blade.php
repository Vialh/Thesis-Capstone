@extends('layouts.app')
@section('title', 'Reports')
@section('heading', 'Reports')
@section('content')
@php
    $reportTabs = [
        'movements' => ['label' => 'Recent Stock Movements', 'view' => 'reports.tables'],
        'sales' => ['label' => 'Sales History', 'view' => 'reports.sales'],
        'purchases' => ['label' => 'Purchases & Estimated Gross Profit', 'view' => 'reports.purchases'],
        'restocking' => ['label' => 'Restocking History', 'view' => 'reports.restocking'],
    ];
    $requestedTab = old('tab', request()->query('tab'));
    $activeTab = is_string($requestedTab) && isset($reportTabs[$requestedTab]) ? $requestedTab : 'movements';
    // Rejected form entries belong in the controls, never in the report query.
    $filterInput = fn ($key) => is_string(old($key)) ? old($key) : $filters[$key];
@endphp
<link rel="stylesheet" href="{{ asset('css/reports.css') }}?v={{ filemtime(public_path('css/reports.css')) }}">
<div class="toolbar"><div><h2>Stock Movement &amp; Sales Reports</h2><p class="report-note">Stock movement history, sales, and restocking purchases for your print shop.</p></div></div>
<section class="panel report-section">
    <h2>Filter Reports</h2>
    <form method="GET" action="{{ route('reports.index') }}" class="report-filters filter-form">
        <input type="hidden" name="tab" value="{{ $activeTab }}">
        <div class="filter-fields">
            <div><label for="report_customer_type">Reseller Discount</label><select id="report_customer_type" name="customer_type">@foreach(['all' => 'All Sales', 'regular' => 'Without Reseller Discount', 'reseller' => 'With Reseller Discount'] as $value => $label)<option value="{{ $value }}" @selected($filterInput('customer_type') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="report_inventory">Inventory</label><select id="report_inventory" name="inventory">@foreach(['products' => 'Products', 'materials' => 'Raw Materials'] as $value => $label)<option value="{{ $value }}" @selected($filterInput('inventory') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="report_movement">Movement Type</label><select id="report_movement" name="movement">@foreach(['all' => 'All Movements', 'in' => 'Stock In', 'out' => 'Stock Out'] as $value => $label)<option value="{{ $value }}" @selected($filterInput('movement') === $value)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="report_from">Date From</label><input id="report_from" type="date" name="from" value="{{ $filterInput('from') }}"></div>
            <div><label for="report_to">Date To</label><input id="report_to" type="date" name="to" value="{{ $filterInput('to') }}"></div>
        </div>
        <div class="filter-actions">
            <button type="submit">Apply Filters</button>
            <a class="button secondary" href="{{ route('reports.index', ['tab' => $activeTab]) }}">Reset</a>
            <a class="button secondary" href="{{ route('reports.print', $filters) }}" target="_blank" rel="noopener"><x-icon name="file" /> Print / Save PDF</a>
        </div>
    </form>
</section>
<nav class="report-tabs" aria-label="Report sections">
    @foreach($reportTabs as $key => $tab)
        <a class="report-tab" href="{{ route('reports.index', array_merge(request()->query(), ['tab' => $key])) }}" @if($activeTab === $key) aria-current="page" @endif>{{ $tab['label'] }}</a>
    @endforeach
</nav>
<div class="report-tab-content">
    @foreach($reportTabs as $key => $tab)
        <div data-report-panel="{{ $key }}" @if($activeTab !== $key) hidden @endif>
            @include($tab['view'])
        </div>
    @endforeach
</div>
<script src="{{ asset('js/report-tabs.js') }}?v={{ filemtime(public_path('js/report-tabs.js')) }}" defer></script>
@endsection
