<section class="panel report-section">
    <h2>Current Inventory</h2>
    <p class="report-note">{{ $filters['inventory'] === 'products' ? 'Product availability uses linked raw-material quantities. Low-stock status follows those materials.' : 'Raw-material stock is shown in its own unit of measure.' }} Current stock is shown regardless of the movement date range.</p>
    <table class="mobile-records report-inventory-table">
        <thead><tr><th>{{ $filters['inventory'] === 'products' ? 'Product' : 'Raw material' }}</th><th>Category</th><th>{{ $filters['inventory'] === 'products' ? 'Price' : 'Unit cost' }}</th>@if($filters['inventory'] === 'materials')<th>Current stock</th><th>Low-stock threshold</th>@endif<th>{{ $filters['inventory'] === 'products' ? 'Material availability' : 'Status' }}</th></tr></thead>
        <tbody>
        @forelse($rows as $row)
            <tr class="report-stock-row report-stock-{{ $row['status'] }}"><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['category'] }}</td><td>₱ {{ number_format((float) $row['price'], 2) }}</td>@if($filters['inventory'] === 'materials')<td>{{ \App\Services\MaterialQuantity::format($row['quantity']) }} {{ $row['unit'] }}</td><td>{{ \App\Services\MaterialQuantity::format($row['threshold']) }}</td>@endif<td><span class="report-status {{ $row['status'] }}">{{ ($filters['inventory'] === 'products' ? ['in_stock' => 'Available', 'low_stock' => 'Materials Low', 'out_of_stock' => 'Materials Unavailable'] : ['in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'])[$row['status']] }}</span></td></tr>
        @empty
            <tr><td colspan="{{ $filters['inventory'] === 'products' ? 4 : 6 }}" class="empty">No inventory matches the selected status.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($rows instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        @include('partials.pagination', ['paginator' => $rows, 'label' => 'Report inventory pages'])
    @endif
</section>
<section class="panel report-section">
    <h2>Recent Stock Movements</h2>
    <p class="report-note">{{ $filters['inventory'] === 'products' ? 'Includes raw-material usage from paid sales and existing product stock movements.' : 'Includes stock additions, adjustments, and raw materials consumed by paid sales.' }} Date and movement filters apply to this history.</p>
    <table class="mobile-records">
        <thead><tr><th>Item</th><th>Source</th><th>Movement type</th><th>Quantity</th><th>Remarks</th><th>Date and time</th></tr></thead>
        <tbody>
        @forelse($movements as $movement)
            <tr><td><strong>{{ $movement->name ?? 'Removed item' }}</strong></td><td>{{ $movement->source }}</td><td><span class="report-status {{ $movement->direction === 'in' ? 'in_stock' : 'movement-out' }}">{{ $movement->direction === 'in' ? 'Stock In' : 'Stock Out' }}</span></td><td>{{ \App\Services\MaterialQuantity::format($movement->quantity) }} {{ $movement->unit }}</td><td>{{ $movement->remarks ?: '—' }}</td><td>{{ \Carbon\Carbon::parse($movement->created_at)->format('M d, Y h:i A') }}</td></tr>
        @empty
            <tr><td colspan="6" class="empty">No stock movements match these filters.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($movements instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        @include('partials.pagination', ['paginator' => $movements, 'label' => 'Report movement pages'])
    @endif
</section>
