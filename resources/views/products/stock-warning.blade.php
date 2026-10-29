@if($productStats['unavailable'] > 0 || $productStats['limited'] > 0)
<aside class="report-stock-warning" aria-labelledby="reportStockWarningTitle">
    <div class="report-warning-heading"><x-icon name="alert" /><div><h2 id="reportStockWarningTitle">Stock needs attention</h2><p>These counts cover all active products. Select a warning to view the affected products.</p></div></div>
    <div class="report-warning-links">
        <a class="report-warning-item report-warning-unavailable" href="{{ route('products.index', ['status' => 'out_of_stock']) }}">
            <strong>{{ number_format($productStats['unavailable']) }} {{ $productStats['unavailable'] === 1 ? 'product unavailable' : 'products unavailable' }}</strong>
            <span>Required materials are unavailable or product stock is empty.</span><span class="report-warning-action">Review inventory &rarr;</span>
        </a>
        <a class="report-warning-item report-warning-low" href="{{ route('products.index', ['status' => 'low_stock']) }}">
            <strong>{{ number_format($productStats['limited']) }} {{ $productStats['limited'] === 1 ? 'product with low stock' : 'products with low stock' }}</strong>
            <span>Stock is available, but linked materials or product stock are running low.</span><span class="report-warning-action">Review inventory &rarr;</span>
        </a>
    </div>
</aside>
@endif
