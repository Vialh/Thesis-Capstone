@extends('layouts.app')
@section('title', 'Reports')
@section('heading', 'Reports')
@section('content')
<link rel="stylesheet" href="{{ asset('css/reports.css') }}?v={{ filemtime(public_path('css/reports.css')) }}">
<div class="toolbar"><div><h2>Inventory Reports</h2><p class="report-note">Live inventory and stock movement history for your print shop.</p></div></div>
@include('reports.summary')
@include('reports.stock-warning')
<section class="panel report-section">
    <h2>Filter Reports</h2>
    <form method="GET" action="{{ route('reports.index') }}" class="report-filters">
        <div><label for="report_inventory">Inventory</label><select id="report_inventory" name="inventory">@foreach(['products' => 'Products', 'materials' => 'Raw Materials'] as $value => $label)<option value="{{ $value }}" @selected($filters['inventory'] === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="report_status">Inventory Status</label><select id="report_status" name="status">@foreach(['all' => 'All Items', 'in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'] as $value => $label)<option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="report_movement">Movement Type</label><select id="report_movement" name="movement">@foreach(['all' => 'All Movements', 'in' => 'Stock In', 'out' => 'Stock Out'] as $value => $label)<option value="{{ $value }}" @selected($filters['movement'] === $value)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="report_from">Date From</label><input id="report_from" type="date" name="from" value="{{ $filters['from'] }}"></div>
        <div><label for="report_to">Date To</label><input id="report_to" type="date" name="to" value="{{ $filters['to'] }}"></div>
        <div class="actions"><button type="submit">Apply Filters</button><a class="button secondary" href="{{ route('reports.index') }}">Reset</a><a class="button secondary" href="{{ route('reports.print', $filters) }}" target="_blank" rel="noopener"><x-icon name="file" /> Print / Save PDF</a></div>
    </form>
    <p class="report-note">Summary cards cover all active items in the selected inventory. Stock status filters the inventory table; dates and movement type filter history.</p>
</section>
@include('reports.tables')
@include('reports.restocking')
@endsection
