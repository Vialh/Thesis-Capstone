<section class="dashboard-intro" aria-label="Dashboard overview">
    <div class="dashboard-welcome">
        <span class="dashboard-welcome-icon"><x-icon name="home" /></span>
        <div>
            <p class="dashboard-kicker">PRINTING SERVICES OVERVIEW</p>
            <h1>Welcome Back, {{ auth()->user()->name }}!</h1>
            <p>Here’s what’s happening in your print shop today.</p>
        </div>
    </div>

    <div class="dashboard-metrics">
        <a class="dashboard-metric metric-products" href="{{ route('products.index') }}">
            <span class="metric-icon"><x-icon name="package" /></span>
            <span class="metric-label">Total Products</span>
            <strong>{{ number_format($productCount) }}</strong>
            <small>Active products</small>
        </a>
        <a class="dashboard-metric metric-materials" href="{{ route('raw-materials.index', ['status' => 'low_stock']) }}">
            <span class="metric-icon"><x-icon name="layers" /></span>
            <span class="metric-label">Low Stock Materials</span>
            <strong>{{ number_format($lowStockCount) }}</strong>
            <small>{{ $lowStockCount > 0 ? 'Need attention' : 'All materials stocked' }}</small>
        </a>
        <div class="dashboard-metric metric-sales">
            <span class="metric-icon"><x-icon name="chart" /></span>
            <span class="metric-label">Sales This Month</span>
            <strong>₱ {{ number_format((float) $totalSalesThisMonth, 2) }}</strong>
            <small>Paid sales</small>
        </div>
        <div class="dashboard-metric metric-orders">
            <span class="metric-icon"><x-icon name="cart" /></span>
            <span class="metric-label">Sale Entries (This Month)</span>
            <strong>{{ number_format($totalOrdersThisMonth) }}</strong>
            <small>Completed orders</small>
        </div>
    </div>
</section>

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
            @if($materialCount > 0)
                <div class="dashboard-doughnut"><canvas id="stockChart" role="img" aria-label="Raw material stock status"></canvas><div class="dashboard-doughnut-total"><strong>{{ $materialCount }}</strong><span>Total Materials</span></div></div>
            @else
                <div class="workspace-empty">No active raw materials yet.</div>
            @endif
            <div class="dashboard-stock-key">
                @foreach(['In Stock', 'Low Stock', 'Out of Stock'] as $index => $label)
                    <div><span class="stock-key-dot stock-key-{{ $index }}"></span><span>{{ $label }}</span><strong>{{ $stockChartData[$index] }}</strong></div>
                @endforeach
            </div>
        </div>
        @include('partials.material-stock-list')
    </div>
</section>

<section class="dashboard-bottom-grid" aria-label="Latest activity">
    <div class="dashboard-panel dashboard-list-panel">
        <div class="dashboard-panel-heading"><div class="dashboard-panel-title"><span class="panel-icon"><x-icon name="cart" /></span><h2>Recent Sales</h2></div><a class="dashboard-panel-link" href="{{ route('sales.index') }}">View all</a></div>
        <div class="dashboard-list">
            @forelse($recentSales->take(3) as $sale)
                <div class="dashboard-list-item">
                    <span class="list-symbol"><x-icon name="package" /></span>
                    <div class="list-copy"><strong>{{ $sale->product->name ?? 'Deleted product' }}</strong><small>{{ number_format($sale->quantity) }} {{ $sale->quantity === 1 ? 'item' : 'items' }} · {{ $sale->sold_at->format('M d, Y') }}</small></div>
                    <div class="list-value"><strong>₱ {{ number_format((float) $sale->total_price, 2) }}</strong><small>Paid</small></div>
                </div>
            @empty
                <p class="dashboard-list-empty">No completed sales yet.</p>
            @endforelse
        </div>
    </div>

    <div class="dashboard-panel dashboard-list-panel">
        <div class="dashboard-panel-heading"><div class="dashboard-panel-title"><span class="panel-icon panel-icon-alert"><x-icon name="alert" /></span><h2>Material Alerts</h2></div><a class="dashboard-panel-link" href="{{ route('raw-materials.index', ['status' => 'low_stock']) }}">View all</a></div>
        <div class="dashboard-list">
            @forelse($materialStockGroups['out_of_stock']->concat($materialStockGroups['low_stock'])->take(3) as $material)
                <a class="dashboard-list-item" href="{{ route('raw-materials.history', $material) }}">
                    <span class="list-symbol {{ $material->quantity <= 0 ? 'list-symbol-danger' : 'list-symbol-warning' }}"><x-icon name="layers" /></span>
                    <div class="list-copy"><strong>{{ $material->name }}</strong><small>{{ (float) $material->quantity == 0 ? '0' : number_format((float) $material->quantity, 2) }} {{ $material->unit }} remaining</small></div>
                    <span class="material-alert-badge {{ $material->quantity <= 0 ? 'alert-out' : 'alert-low' }}">{{ $material->quantity <= 0 ? 'Out of Stock' : 'Low Stock' }}</span>
                </a>
            @empty
                <p class="dashboard-list-empty">No materials need attention.</p>
            @endforelse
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
