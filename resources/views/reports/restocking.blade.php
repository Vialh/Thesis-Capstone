<section class="panel report-section">
    <h2>Restocking History</h2>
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
