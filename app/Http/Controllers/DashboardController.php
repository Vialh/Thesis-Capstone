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
        $products = Product::query()->whereNull('archived_at')->get();
        $productCount = $products->count();
        $lowStockCount = $products->filter(fn ($product) => $product->stock <= $product->low_stock_threshold)->count();
        $inStockCount = $products->sum('stock');
        $outOfStockCount = $products->filter(fn ($product) => $product->stock <= 0)->count();

        $salesThisMonth = Sale::query()
            ->whereMonth('sold_at', now()->month)
            ->whereYear('sold_at', now()->year)
            ->get();

        $totalSalesThisMonth = $salesThisMonth->sum('total_price');
        $totalOrdersThisMonth = $salesThisMonth->count();

        $salesChartLabels = $salesThisMonth
            ->groupBy(fn ($sale) => $sale->sold_at->format('M d'))
            ->keys()
            ->values()
            ->all();

        $salesChartData = $salesThisMonth
            ->groupBy(fn ($sale) => $sale->sold_at->format('M d'))
            ->map(fn ($group) => $group->sum('total_price'))
            ->values()
            ->all();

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
