<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\RawMaterial;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function admin()
    {
        if (! in_array(auth()->user()->role, ['admin', 'employee'])) {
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
        $productCount = Product::whereNull('archived_at')->count();
        $materials = RawMaterial::whereNull('archived_at')->orderBy('name')->get();
        $materialStockGroups = collect([
            'in_stock' => $materials->filter(fn ($material) => $material->quantity > 0 && $material->quantity > $material->minimum_stock),
            'low_stock' => $materials->filter(fn ($material) => $material->quantity > 0 && $material->quantity <= $material->minimum_stock),
            'out_of_stock' => $materials->filter(fn ($material) => $material->quantity <= 0),
        ]);
        $materialCount = $materials->count();
        $inStockCount = $materialStockGroups['in_stock']->count();
        $outOfStockCount = $materialStockGroups['out_of_stock']->count();
        $lowMaterialCount = $materialStockGroups['low_stock']->count();
        $lowStockCount = $lowMaterialCount + $outOfStockCount;
        $stockChartData = [$inStockCount, $lowMaterialCount, $outOfStockCount];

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

        $period = request()->validate(['period' => 'nullable|in:this_month,last_month,this_year'])['period'] ?? 'this_month';
        [$rangeStart, $rangeEnd] = match ($period) {
            'last_month' => [$monthStart->copy()->subMonth(), $monthStart->copy()],
            'this_year' => [now()->startOfYear(), now()->startOfYear()->addYear()],
            default => [$monthStart->copy(), $monthStart->copy()->addMonth()],
        };
        $rangeSales = $period === 'this_month' ? $dailySales : Sale::query()
            ->where('sold_at', '>=', $rangeStart)
            ->where('sold_at', '<', $rangeEnd)
            ->selectRaw('DATE(sold_at) as sale_date, SUM(total_price) as total')
            ->groupByRaw('DATE(sold_at)')->orderBy('sale_date')->get();
        $salesByDate = $rangeSales->keyBy('sale_date');
        $salesChartLabels = [];
        $salesChartData = [];
        for ($day = $rangeStart->copy(); $day->lt($rangeEnd); $day->addDay()) {
            $salesChartLabels[] = $day->format('M d');
            $salesChartData[] = (float) ($salesByDate->get($day->toDateString())->total ?? 0);
        }
        $hasSales = $rangeSales->isNotEmpty();

        // Rank actual sales, including historical sales of archived products.
        $topProducts = Sale::query()
            ->join('products', 'products.id', '=', 'sales.product_id')
            ->where('sales.sold_at', '>=', $rangeStart)
            ->where('sales.sold_at', '<', $rangeEnd)
            ->select('products.id', 'products.name')
            ->selectRaw('SUM(sales.quantity) as units_sold')
            ->groupBy('products.id', 'products.name')
            ->havingRaw('SUM(sales.quantity) > 0')
            ->orderByDesc('units_sold')->orderBy('products.id')
            ->limit(5)->get();
        $topProductLabels = $topProducts->pluck('name')->all();
        $topProductData = $topProducts->pluck('units_sold')->map(fn ($value) => (int) $value)->all();
        $recentSales = Sale::with('product:id,name')->orderByDesc('sold_at')->orderByDesc('id')->limit(5)->get();

        $productActivities = collect();
        $readActivityIds = collect();
        $unreadProductActivityCount = 0;
        if ($view === 'admin.dashboard' && auth()->user()->role === 'admin') {
            $productActivities = ProductActivity::latest()->take(8)->get();
            $readActivityIds = DB::table('product_activity_reads')->where('user_id', auth()->id())
                ->whereIn('product_activity_id', $productActivities->pluck('id'))->pluck('product_activity_id');
            $unreadProductActivityCount = ProductActivity::where(
                'id',
                '>',
                auth()->user()->product_activity_last_seen_id ?? 0
            )->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('product_activity_reads')
                    ->whereColumn('product_activity_reads.product_activity_id', 'product_activities.id')
                    ->where('user_id', auth()->id());
            })->count();
        }

        return view($view, compact(
            'period',
            'hasSales',
            'recentSales',
            'productCount',
            'stockChartData',
            'materialCount',
            'materialStockGroups',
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
            'readActivityIds',
            'unreadProductActivityCount'
        ));
    }

    public function openProductActivity(ProductActivity $activity)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        DB::table('product_activity_reads')->updateOrInsert(
            ['user_id' => auth()->id(), 'product_activity_id' => $activity->id],
            ['read_at' => now()]
        );

        if ($activity->product) {
            return redirect()->route('products.edit', $activity->product);
        }
        if ($activity->rawMaterial && ! $activity->rawMaterial->archived_at) {
            return redirect()->route('raw-materials.edit', $activity->rawMaterial);
        }

        return redirect()->route('admin.dashboard')->with('notification_notice', 'This notification\'s item is no longer available, or the older notification could not be linked to a specific item.');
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

        return request()->expectsJson() ? response()->noContent() : redirect()->route('admin.dashboard')->with('success', 'All notifications marked as read.');
    }
}
