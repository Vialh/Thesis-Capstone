<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\Sale;

class DashboardController extends Controller
{
    public function admin()
    {
        if (!in_array(auth()->user()->role, ['admin', 'employee'])) {
            abort(403, 'Unauthorized access.');
        }

        return $this->dashboard('admin.dashboard');
    }

    public function employee()
    {
        if (auth()->user()->role !== 'employee') {
            abort(403, 'Unauthorized access.');
        }

        return $this->dashboard('employee.dashboard');
    }

    protected function dashboard(string $view)
    {
        // Aggregate in SQL rather than loading every product and sale into PHP.
        $inventory = Product::query()->whereNull('archived_at')
            ->selectRaw('COUNT(*) as product_count, COALESCE(SUM(stock), 0) as stock_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock <= low_stock_threshold THEN 1 ELSE 0 END), 0) as low_stock_count')
            ->selectRaw('COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->first();
        $productCount = (int) $inventory->product_count;
        $lowStockCount = (int) $inventory->low_stock_count;
        $inStockCount = (int) $inventory->stock_count;
        $outOfStockCount = (int) $inventory->out_of_stock_count;

        $monthStart = now()->startOfMonth();
        $dailySales = Sale::query()
            ->where('sold_at', '>=', $monthStart)
            ->where('sold_at', '<', $monthStart->copy()->addMonth())
            ->selectRaw('DATE(sold_at) as sale_date, SUM(total_price) as total, COUNT(*) as order_count')
            ->groupByRaw('DATE(sold_at)')
            ->orderBy('sale_date')
            ->get();

        $totalSalesThisMonth = $dailySales->sum('total');
        $totalOrdersThisMonth = (int) $dailySales->sum('order_count');
        $salesChartLabels = $dailySales->map(fn ($day) => \Illuminate\Support\Carbon::parse($day->sale_date)->format('M d'))->all();
        $salesChartData = $dailySales->map(fn ($day) => (float) $day->total)->all();

        $topProducts = Product::query()
            ->whereNull('archived_at')
            ->withSum('sales', 'quantity')
            ->orderByDesc('sales_sum_quantity')
            ->take(5)
            ->get();

        $topProductLabels = $topProducts->pluck('name')->all();
        $topProductData = $topProducts->pluck('sales_sum_quantity')->map(fn ($value) => (int) $value)->all();

        $productActivities = collect();
        $unreadProductActivityCount = 0;
        if ($view === 'admin.dashboard' && auth()->user()->role === 'admin') {
            $productActivities = ProductActivity::latest()->take(8)->get();
            $unreadProductActivityCount = ProductActivity::where(
                'id',
                '>',
                auth()->user()->product_activity_last_seen_id ?? 0
            )->count();
        }

        return view($view, compact(
            'productCount',
            'lowStockCount',
            'inStockCount',
            'outOfStockCount',
            'totalSalesThisMonth',
            'totalOrdersThisMonth',
            'salesChartLabels',
            'salesChartData',
            'topProductLabels',
            'topProductData',
            'productActivities',
            'unreadProductActivityCount'
        ));
    }

    public function markProductActivitiesRead()
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized access.');
        }

        $latestActivityId = ProductActivity::max('id');
        if ($latestActivityId) {
            auth()->user()->forceFill([
                'product_activity_last_seen_id' => $latestActivityId,
            ])->save();
        }

        return response()->noContent();
    }
}
