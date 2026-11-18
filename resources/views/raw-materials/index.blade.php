@extends('admin.accounts.layout')
@section('title', 'Raw Materials')
@section('heading', 'Raw Materials')
@section('content')
@include('partials.stock-feedback')
@include('raw-materials.inventory-valuation')
<div class="toolbar">
    <p data-live-region="material-counts"><span data-stock-total>{{ $totalMaterials }}</span> materials &middot; <span data-stock-low-count>{{ $lowStockCount }}</span> low stock (including out of stock)</p>
    <div class="actions"><button type="button" data-bulk-restock-open aria-haspopup="dialog" aria-controls="bulkRestockDialog">Bulk Restock</button><a class="button secondary" href="{{ route('raw-materials.create') }}">Add Material</a></div>
</div>
<section class="panel">
    <form class="toolbar material-filters" method="GET" action="{{ route('raw-materials.index') }}">
        <div class="material-search"><label for="search">Search materials</label><div class="search-control"><input id="search" name="search" type="search" placeholder="Search by name or description" value="{{ $filters['search'] ?? '' }}"><button type="submit">Search</button></div></div>
        <div><label for="category">Category</label><select id="category" name="category" onchange="this.form.requestSubmit()"><option value="">All Categories</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>@endforeach</select></div>
        <div><label for="status">Stock Status</label><select id="status" name="status" onchange="this.form.requestSubmit()">@foreach(['all' => 'All Stocks', 'in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>@endforeach</select></div>
        <a class="button secondary filter-reset" href="{{ route('raw-materials.index') }}">Reset</a>
    </form>
    <div data-material-results data-live-region="materials">
    <div style="overflow-x: auto;">
        <table class="materials-table centered-details-table">
            <thead><tr><th>Material</th><th>Category</th><th>Stock</th><th>Minimum Stock</th><th>Unit Cost</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($materials as $material)
                @php
                    $unitLabel = in_array(strtolower(trim($material->unit)), ['ml', 'l', 'g', 'kg', 'mg', 'mm', 'cm', 'm', 'km', 'ft', 'in', 'oz', 'lb', 'pcs', 'sqm', 'sq ft', 'sq. ft.'], true) ? $material->unit : ucfirst($material->unit);
                @endphp
                <tr data-material-row="{{ $material->id }}">
                    <td><strong>{{ $material->name }}</strong>@if($material->roll_width_ft)<div>{{ (float) $material->roll_width_ft }} ft-wide roll &middot; stock tracked by length</div>@endif
                        @include('partials.floating-description', ['descriptionItem' => $material, 'recipeMaterials' => null, 'descriptionContext' => 'raw-material'])
                    </td>
                    <td>{{ $material->category ?? 'Uncategorized' }}</td>
                    <td>{{ \App\Services\MaterialQuantity::format($material->quantity) }} {{ $unitLabel }}</td>
                    <td>{{ \App\Services\MaterialQuantity::format($material->minimum_stock) }} {{ $unitLabel }}</td>
                    <td>&#8369; {{ number_format((float) $material->unit_cost, 2) }}</td>
                    <td><span class="status {{ $material->quantity > $material->minimum_stock ? 'active-status' : 'inactive-status' }}">{{ $material->quantity <= 0 ? 'Out of Stock' : ($material->quantity <= $material->minimum_stock ? 'Low Stock' : 'In Stock') }}</span></td>
                    <td><div class="material-actions">
                        <a class="button secondary material-row-action" href="{{ route('raw-materials.edit', $material) }}">Edit</a>
                        <a class="button secondary material-row-action" href="{{ route('raw-materials.history', $material) }}">History</a>
                        <button type="button" class="material-row-action" data-stock-material="{{ json_encode($material->only(['id', 'name', 'quantity', 'unit', 'minimum_stock'])) }}" data-stock-url="{{ route('raw-materials.stock', $material) }}" data-stock-history="{{ route('raw-materials.history', $material) }}" aria-haspopup="dialog" aria-controls="stockAdjustDialog">Adjust</button>
                    </div></td>
                </tr>
            @empty
                <tr><td class="empty" colspan="7">No materials found. Add a material or adjust your search.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @include('partials.pagination', ['paginator' => $materials, 'label' => 'Raw material pages'])
    </div>
</section>

@include('partials.stock-adjustment')
@include('partials.bulk-restock')
@endsection
