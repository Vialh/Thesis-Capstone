@extends('admin.accounts.layout')
@section('title', 'Raw Materials')
@section('heading', 'Raw Materials')
@section('content')
<div class="toolbar">
    <p>{{ $totalMaterials }} materials &middot; {{ $lowStockCount }} low stock (including out of stock)</p>
    <a class="button" href="{{ route('raw-materials.create') }}">Add Material</a>
</div>
<section class="panel">
    <form class="toolbar material-filters" method="GET" action="{{ route('raw-materials.index') }}">
        <div class="material-search"><label for="search">Search materials</label><div class="search-control"><input id="search" name="search" type="search" placeholder="Search by name or description" value="{{ $filters['search'] ?? '' }}"><button type="submit">Search</button></div></div>
        <div><label for="category">Category</label><select id="category" name="category" onchange="this.form.requestSubmit()"><option value="">All Categories</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>@endforeach</select></div>
        <div><label for="status">Stock Status</label><select id="status" name="status">@foreach(['all' => 'All Stocks', 'in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? 'all') === $value)>{{ $label }}</option>@endforeach</select></div>
        <a class="button secondary filter-reset" href="{{ route('raw-materials.index') }}">Reset</a>
    </form>
    <div style="overflow-x: auto;">
        <table>
            <thead><tr><th>Material</th><th>Category</th><th>Stock</th><th>Minimum Stock</th><th>Unit Cost</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($materials as $material)
                <tr>
                    <td><strong>{{ $material->name }}</strong>@if($material->roll_width_ft)<div>{{ (float) $material->roll_width_ft }} ft-wide roll &middot; stock tracked by length</div>@endif<div>{{ $material->description }}</div></td>
                    <td>{{ $material->category ?? 'Uncategorized' }}</td>
                    <td>{{ number_format((float) $material->quantity, 3) }} {{ $material->unit }}</td>
                    <td>{{ number_format((float) $material->minimum_stock, 3) }} {{ $material->unit }}</td>
                    <td>&#8369; {{ number_format((float) $material->unit_cost, 2) }}</td>
                    <td><span class="status {{ $material->quantity > $material->minimum_stock ? 'active-status' : 'inactive-status' }}">{{ $material->quantity <= 0 ? 'Out of Stock' : ($material->quantity <= $material->minimum_stock ? 'Low Stock' : 'In Stock') }}</span></td>
                    <td>
                        <a class="button secondary material-row-action" href="{{ route('raw-materials.edit', $material) }}">Edit</a>
                        <a class="button secondary material-row-action" href="{{ route('raw-materials.history', $material) }}">Stock History</a>
                        <details style="margin-top: 10px;"><summary style="cursor: pointer;">Adjust Stock</summary>
                            <form method="POST" action="{{ route('raw-materials.stock', $material) }}" class="material-stock-form" style="margin-top: 12px;">
                                @csrf
                                <label for="type-{{ $material->id }}">Movement</label><select id="type-{{ $material->id }}" name="type"><option value="stock_in">Stock In</option><option value="adjustment_out">Stock Out</option></select>
                                <label for="quantity-{{ $material->id }}">Quantity ({{ $material->unit }})</label><input id="quantity-{{ $material->id }}" name="quantity" type="number" min="0.001" max="999999999.999" step="0.001" required>
                                <label for="notes-{{ $material->id }}">Notes</label><input id="notes-{{ $material->id }}" name="notes" maxlength="1000">
                                <button type="submit" style="margin-top: 10px;">Save Stock</button>
                            </form>
                        </details>
                    </td>
                </tr>
            @empty
                <tr><td class="empty" colspan="7">No materials found. Add a material or adjust your search.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination"><span>{{ $materials->total() }} matching materials</span><div>@if($materials->previousPageUrl())<a href="{{ $materials->previousPageUrl() }}">Previous</a>@endif @if($materials->nextPageUrl())<a href="{{ $materials->nextPageUrl() }}">Next</a>@endif</div></div>
</section>
@endsection
