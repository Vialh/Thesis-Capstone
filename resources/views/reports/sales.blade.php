<section id="sales-history" class="panel report-section">
    <h2>Sales History</h2>
    <p>Services performed: {{ number_format($servicesPerformed) }}</p>

    <table class="mobile-records">
        <thead><tr><th>Product or Service</th><th>Type</th><th>Quantity</th><th>Sales Amount</th><th>Sold By (Account)</th><th>Date and time</th></tr></thead>
        <tbody>
        @forelse($salesHistory as $sale)
            <tr>
                <td>
                    <strong>{{ $sale->product_name ?? $sale->product?->name ?? 'Removed product' }}</strong>
                    @if(filled($sale->product_description))<div class="product-sale-description">{{ $sale->product_description }}</div>@endif
                    @include('partials.product-specifications', ['specifications' => $sale->product_specifications])
                </td>
                <td>{{ \App\Models\Product::TYPES[$sale->product_type] }}</td>
                <td>{{ number_format($sale->quantity) }}</td>
                <td>₱ {{ number_format((float) $sale->total_price, 2) }}</td>
                <td>
                    <strong>{{ $sale->cashier_name ?: 'Not recorded' }}</strong>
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
