@include('partials.stock-feedback')
<script type="application/json" data-live-charts>{!! json_encode([
    'salesChart' => ['labels' => $salesChartLabels, 'data' => $salesChartData],
    'productsChart' => ['labels' => $topProductLabels, 'data' => $topProductData],
    'stockChart' => ['labels' => ['In Stock', 'Low Stock', 'Out of Stock'], 'data' => $stockChartData],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<section class="dashboard-intro" aria-label="Dashboard overview">
    <div class="dashboard-welcome">
        <div>
            <p class="dashboard-kicker">PRINTING SERVICES OVERVIEW</p>
            <h1>Welcome Back, {{ auth()->user()->name }}!</h1>

        </div>
        @php($dashboardNow = now('Asia/Manila'))
        <time class="dashboard-clock" data-dashboard-clock data-time-zone="{{ $dashboardNow->timezoneName }}" datetime="{{ $dashboardNow->toIso8601String() }}">
            <span data-dashboard-date>{{ $dashboardNow->format('F j, Y') }}</span>
            <strong data-dashboard-time>{{ $dashboardNow->format('g:i:s A') }}</strong>
        </time>
    </div>

    <div class="dashboard-metrics" data-live-region="dashboard-metrics">
        <a class="dashboard-metric metric-products" href="{{ route('products.index') }}">
            <span class="metric-icon"><x-icon name="package" /></span>
            <span class="metric-label">Total Products</span>
            <strong>{{ number_format($productCount) }}</strong>

        </a>
        <a class="dashboard-metric metric-materials" href="{{ route('raw-materials.index', ['status' => 'low_stock']) }}">
            <span class="metric-icon"><x-icon name="layers" /></span>
            <span class="metric-label">Low Stock Materials</span>
            <strong data-stock-low-count>{{ number_format($lowStockCount) }}</strong>
            <small data-stock-low-caption>{{ $lowStockCount > 0 ? 'Need attention' : 'No low stock materials' }}</small>
        </a>
        <a class="dashboard-metric metric-sales" href="{{ route('reports.index', ['tab' => 'sales']) }}#sales-history">
            <span class="metric-icon"><x-icon name="file" /></span>
            <span class="metric-label">Sales This Month</span>
            <strong>₱ {{ number_format((float) $totalSalesThisMonth, 2) }}</strong>

        </a>
        <a class="dashboard-metric metric-orders" href="{{ route('reports.index', ['tab' => 'sales']) }}#sales-history">
            <span class="metric-icon"><x-icon name="cart" /></span>
            <span class="metric-label">Sale Entries (This Month)</span>
            <strong>{{ number_format($totalOrdersThisMonth) }}</strong>

        </a>
    </div>
</section>
<script src="{{ asset('js/dashboard-clock.js') }}" defer></script>

<section class="dashboard-main-grid" aria-label="Sales and material stock">
    <div class="dashboard-panel dashboard-sales-overview">
        <div class="dashboard-panel-heading">
            <div class="dashboard-panel-title"><span class="panel-icon"><x-icon name="chart" /></span><h2>Sales Overview</h2></div>
            <form method="GET">
                <select class="period-select" name="period" aria-label="Sales reporting period" onchange="this.form.requestSubmit()">
                    <option value="this_month" @selected($period === 'this_month')>This Month</option>
                    <option value="last_month" @selected($period === 'last_month')>Last Month</option>
                    <option value="this_year" @selected($period === 'this_year')>This Year</option>
                </select>
                <noscript><button type="submit">Apply</button></noscript>
            </form>
        </div>
        <div class="dashboard-chart-area">
            <canvas id="salesChart" role="img" aria-label="Sales revenue by day"></canvas>
            @unless($hasSales)<p class="dashboard-chart-empty">No completed sales in this period.</p>@endunless
        </div>
    </div>

    <div class="dashboard-panel dashboard-stock-overview">
        <div class="dashboard-panel-heading">
            <div class="dashboard-panel-title"><span class="panel-icon"><x-icon name="layers" /></span><h2>Raw Material Stock</h2></div>
            <a class="dashboard-panel-link" href="{{ route('raw-materials.index') }}">View materials</a>
        </div>
        <div class="dashboard-stock-visual">
                <div class="dashboard-doughnut"><canvas id="stockChart" role="img" aria-label="Raw material stock status"></canvas><div class="dashboard-doughnut-total"><strong data-live-region="material-total" data-stock-total>{{ $materialCount }}</strong><span>Total Materials</span></div></div>
            <div class="dashboard-stock-key" data-live-region="stock-key">
                @foreach(['In Stock', 'Low Stock', 'Out of Stock'] as $index => $label)
                    <div><span class="stock-key-dot stock-key-{{ $index }}"></span><span>{{ $label }}</span><strong data-stock-chart-count="{{ $index }}">{{ $stockChartData[$index] }}</strong></div>
                @endforeach
            </div>
        </div>
        <div data-stock-groups data-live-region="stock-groups">@include('partials.material-stock-list')</div>
    </div>
</section>

<section class="dashboard-bottom-grid" aria-label="Latest activity">
    <div class="dashboard-panel dashboard-list-panel">
        <div class="dashboard-panel-heading"><div class="dashboard-panel-title"><span class="panel-icon"><x-icon name="cart" /></span><h2>Recent Sales</h2></div><a class="dashboard-panel-link" href="{{ auth()->user()?->isAdmin() ? route('admin.backlogs.index') : route('sales.index') }}">View all</a></div>
        <div class="dashboard-list" data-live-region="recent-sales">
            @forelse($recentSales->take(3) as $sale)
                <div class="dashboard-list-item">
                    <span class="list-symbol"><x-icon name="package" /></span>
                    <div class="list-copy"><strong>{{ $sale->product->name ?? 'Deleted product' }}</strong><small>{{ number_format($sale->quantity) }} {{ $sale->quantity === 1 ? 'item' : 'items' }} · {{ $sale->sold_at->timezone('Asia/Manila')->format('M d, Y') }}</small></div>
                    <div class="list-value"><strong>₱ {{ number_format((float) $sale->total_price, 2) }}</strong><small>Paid</small></div>
                </div>
            @empty
                <p class="dashboard-list-empty">No completed sales yet.</p>
            @endforelse
        </div>
    </div>

    <div class="dashboard-panel dashboard-list-panel">
        <div class="dashboard-panel-heading"><div class="dashboard-panel-title"><span class="panel-icon panel-icon-alert"><x-icon name="alert" /></span><h2>Material Alerts</h2></div><a class="dashboard-panel-link" href="{{ route('raw-materials.index', ['status' => 'out_of_stock']) }}">View all</a></div>
        <div class="dashboard-list" data-material-alerts data-live-region="material-alerts">
            @include('partials.material-alerts')
        </div>
    </div>

    <div class="dashboard-panel dashboard-list-panel">
        <div class="dashboard-panel-heading"><div class="dashboard-panel-title"><span class="panel-icon"><x-icon name="trending-up" /></span><h2>Top Selling Products</h2></div><a class="dashboard-panel-link" href="{{ route('reports.index') }}">Reports</a></div>
        <div class="dashboard-top-products">
            <canvas id="productsChart" role="img" aria-label="Top products by units sold"></canvas>
            @if(empty($topProductLabels))<p class="dashboard-chart-empty">No products sold in this period.</p>@endif
        </div>
    </div>
</section>

@include('partials.stock-adjustment')

<dialog id="materialStockDialog" class="material-stock-dialog" aria-labelledby="materialStockTitle">
    <div class="stock-adjust-header">
        <h2 id="materialStockTitle">Material Stock</h2>
        <button type="button" class="popup-close" data-material-stock-close aria-label="Close material stock">&times;</button>
    </div>
    <div class="stock-adjust-body" data-material-stock-content></div>
</dialog>
