<section class="panel report-section">
    <h2>Purchases &amp; Estimated Gross Profit</h2>
    <p class="report-note">Uses Date From and Date To (Philippine time), across all products and materials. Inventory status and movement type do not filter these figures.</p>
    <div class="report-financial-grid">
        <div><span>Recorded restocking purchases</span><strong>₱ {{ number_format($financial['purchases'], 2) }}</strong></div>
        <div><span>Sales after discounts</span><strong>₱ {{ number_format($financial['sales'], 2) }}</strong></div>
        <div><span>Materials used in costed sales</span><strong>₱ {{ number_format($financial['material_cost'], 2) }}</strong></div>
        <div><span>Estimated gross {{ $financial['gross_profit'] < 0 ? 'loss' : 'profit' }} (costed sales)</span><strong>{{ $financial['costed_count'] ? '₱ '.number_format($financial['gross_profit'], 2) : 'Not available yet' }}</strong></div>
    </div>
    <p class="report-note">Gross profit uses ₱ {{ number_format($financial['costed_sales'], 2) }} in sales with saved material costs. It excludes wages, electricity, rent, and other expenses, so it is not net profit. Purchased materials still in stock are not deducted as materials used.</p>
    @if($financial['uncosted_count'])<p class="report-cost-warning">{{ number_format($financial['uncosted_count']) }} sale line(s) have no saved material cost and are excluded from estimated gross profit. This includes older sales and products without linked raw materials.</p>@endif
    <h3>Restocking History</h3>
    <p class="report-note">Supplier and purchase prices are saved per delivery. Only deliveries recorded through Bulk Restock are included in purchase totals.</p>
    <table class="mobile-records">
        <thead><tr><th>Batch / Date</th><th>Supplier / Reference</th><th>Materials &amp; Purchase Costs</th><th>Total Cost</th><th>Recorded By</th></tr></thead>
        <tbody>
        @forelse($restocks as $batch)
            <tr><td>#{{ $batch->id }}<br>{{ $batch->created_at->timezone('Asia/Manila')->format('M d, Y h:i A') }}</td>
            <td>{{ $batch->supplier }}<br>{{ $batch->reference ?: 'No reference' }}@if($batch->notes)<p>{{ $batch->notes }}</p>@endif</td>
            <td>@foreach($batch->movements as $entry)<div class="restock-report-line"><strong>{{ $entry->material_name }}</strong><br>{{ (float) $entry->quantity }} {{ $entry->stock_unit }} × ₱ {{ number_format($entry->unit_cost, 2) }} = ₱ {{ number_format($entry->purchase_total, 2) }}<br><small>Stock: {{ (float) $entry->quantity_before }} → {{ (float) $entry->quantity_after }} {{ $entry->stock_unit }}</small></div>@endforeach</td>
            <td>₱ {{ number_format($batch->total_cost, 2) }}</td><td>{{ $batch->recorded_by_name }}</td></tr>
        @empty
            <tr><td colspan="5" class="empty">No bulk restocking deliveries recorded in this period.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($restocks instanceof \Illuminate\Contracts\Pagination\Paginator)
        @include('partials.pagination', ['paginator' => $restocks, 'label' => 'Restocking report pages'])
    @endif
</section>
