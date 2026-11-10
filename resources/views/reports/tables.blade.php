<section class="panel report-section">
    <h2>Recent Stock Movements</h2>
    <p class="report-note">{{ $filters['inventory'] === 'products' ? 'Includes raw-material usage from paid sales and existing product stock movements.' : 'Includes stock additions, adjustments, and raw materials consumed by paid sales.' }} Date and movement filters apply to this history.</p>
    <table class="mobile-records">
        <thead><tr><th>Item</th><th>Source</th><th>Movement type</th><th>Quantity</th><th>Remarks</th><th>Date and time</th></tr></thead>
        <tbody>
        @forelse($movements as $movement)
            <tr><td><strong>{{ $movement->name ?? 'Removed item' }}</strong></td><td>{{ $movement->source }}</td><td><span class="report-status {{ $movement->direction === 'in' ? 'in_stock' : 'movement-out' }}">{{ $movement->direction === 'in' ? 'Stock In' : 'Stock Out' }}</span></td><td>{{ \App\Services\MaterialQuantity::format($movement->quantity) }} {{ $movement->unit }}</td><td>{{ $movement->remarks ?: '—' }}</td><td>{{ \Carbon\Carbon::parse($movement->created_at, 'UTC')->timezone('Asia/Manila')->format('M d, Y h:i A') }}</td></tr>
        @empty
            <tr><td colspan="6" class="empty">No stock movements match these filters.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($movements instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        @include('partials.pagination', ['paginator' => $movements, 'label' => 'Report movement pages'])
    @endif
</section>
