@if($summary['out'] > 0 || $summary['low'] > 0)
<aside class="report-stock-warning" aria-labelledby="reportStockWarningTitle">
    <div class="report-warning-heading"><x-icon name="alert" /><div><h2 id="reportStockWarningTitle">Stock needs attention</h2><p>These counts cover all active {{ $filters['inventory'] === 'products' ? 'products' : 'raw materials' }}. Review stock on the Products or Raw Materials page.</p></div></div>
    <div class="report-warning-links">
        <a class="report-warning-item report-warning-unavailable" href="{{ $filters['inventory'] === 'products' ? route('products.index') : route('raw-materials.index', ['status' => 'out_of_stock']) }}">
            <strong>{{ number_format($summary['out']) }} {{ $filters['inventory'] === 'products' ? ($summary['out'] === 1 ? 'product unavailable' : 'products unavailable') : ($summary['out'] === 1 ? 'material out of stock' : 'materials out of stock') }}</strong>
            <span>{{ $filters['inventory'] === 'products' ? 'Required materials are unavailable or product stock is empty.' : 'These materials have no stock remaining.' }}</span><span class="report-warning-action">Review inventory &rarr;</span>
        </a>
        <a class="report-warning-item report-warning-low" href="{{ $filters['inventory'] === 'products' ? route('products.index') : route('raw-materials.index', ['status' => 'low_stock']) }}">
            <strong>{{ number_format($summary['low']) }} {{ $filters['inventory'] === 'products' ? ($summary['low'] === 1 ? 'product with low stock' : 'products with low stock') : ($summary['low'] === 1 ? 'material low on stock' : 'materials low on stock') }}</strong>
            <span>{{ $filters['inventory'] === 'products' ? 'Stock is available, but linked materials or product stock are running low.' : 'Stock is at or below the minimum level.' }}</span><span class="report-warning-action">Review inventory &rarr;</span>
        </a>
    </div>
</aside>
@endif
