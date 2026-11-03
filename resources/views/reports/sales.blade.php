<section id="sales-history" class="panel report-section">
    <h2>Sales History</h2>
    <p class="report-note">Recorded sales by product, after discounts. Date From and Date To use Philippine time. Inventory and movement type filters apply only to stock movement history.</p>
    <table class="mobile-records">
        <thead><tr><th>Transaction</th><th>Product</th><th>Quantity</th><th>Sales Amount</th><th>Sold By (Account)</th><th>Date and time</th></tr></thead>
        <tbody>
        @forelse($salesHistory as $sale)
            <tr>
                <td>{{ $sale->transaction_reference ?: 'Sale #'.$sale->id }}</td>
                <td><strong>{{ $sale->product_name ?? $sale->product?->name ?? 'Removed product' }}</strong></td>
                <td>{{ number_format($sale->quantity) }}</td>
                <td>₱ {{ number_format((float) $sale->total_price, 2) }}</td>
                <td>
                    <strong>{{ $sale->cashier_name ?: 'Not recorded' }}</strong>
                    @if($sale->cashier_email)<div>{{ $sale->cashier_email }}</div>@endif
                </td>
                <td>{{ $sale->sold_at?->timezone('Asia/Manila')->format('M d, Y h:i A') ?? 'Not recorded' }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">No sales recorded in this period.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($salesHistory instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
        @include('partials.pagination', ['paginator' => $salesHistory, 'label' => 'Sales history pages'])
    @endif
</section>
