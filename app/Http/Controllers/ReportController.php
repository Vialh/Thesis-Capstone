<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\RawMaterial;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $filters = array_replace(['inventory' => 'products', 'status' => 'all', 'movement' => 'all', 'customer_type' => 'all', 'from' => null, 'to' => null], $request->validate([
            'customer_type' => 'sometimes|in:all,regular,reseller',
            'inventory' => 'sometimes|in:products,materials',
            'status' => 'sometimes|in:all,in_stock,low_stock,out_of_stock',
            'movement' => 'sometimes|in:all,in,out',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ], ['to.after_or_equal' => 'Date To must be on or after Date From.'], [
            'from' => 'Date From', 'to' => 'Date To', 'customer_type' => 'Reseller Discount',
            'inventory' => 'Inventory', 'status' => 'Stock Status', 'movement' => 'Movement Type',
        ]));
        $printing = $request->routeIs('reports.print');
        if ($filters['inventory'] === 'products') {
            $service = app(\App\Services\ProductInventorySummary::class);
            $counts = $service->counts();
            $summary = ['total' => $counts['total'], 'quantity' => $counts['available'], 'low' => $counts['limited'], 'out' => $counts['unavailable']];
            $inventory = Product::physical()->with(['category:id,name', 'rawMaterials'])->whereNull('archived_at');
            if ($filters['status'] !== 'all') $inventory->whereIn('id', $service->matchingIds($filters['status']));
            $mapRow = fn ($product) => [
                'name' => $product->name, 'category' => $product->category?->name ?? 'Uncategorized',
                'price' => $product->price, 'quantity' => $product->availableQuantity(), 'unit' => 'items',
                'threshold' => $product->rawMaterials->isEmpty() ? $product->low_stock_threshold : 'Managed by raw materials',
                'status' => $product->availableQuantity() <= 0 ? 'out_of_stock' : ($product->hasLowStock() ? 'low_stock' : 'in_stock'),
            ];
        } else {
            $inventory = RawMaterial::whereNull('archived_at');
            $totals = (clone $inventory)->selectRaw('COUNT(*) AS total, COUNT(DISTINCT unit) AS units,
                COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= minimum_stock THEN 1 ELSE 0 END), 0) AS low,
                COALESCE(SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END), 0) AS unavailable')->first();
            $summary = ['total' => (int) $totals->total, 'quantity' => (int) $totals->units, 'low' => (int) $totals->low, 'out' => (int) $totals->unavailable];
            match ($filters['status']) {
                'out_of_stock' => $inventory->where('quantity', '<=', 0),
                'low_stock' => $inventory->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'minimum_stock'),
                'in_stock' => $inventory->where('quantity', '>', 0)->whereColumn('quantity', '>', 'minimum_stock'),
                default => null,
            };
            $mapRow = fn ($material) => [
                'name' => $material->name, 'category' => $material->category ?: 'Uncategorized',
                'price' => $material->unit_cost, 'quantity' => $material->quantity, 'unit' => $material->unit,
                'threshold' => $material->minimum_stock,
                'status' => $material->quantity <= 0 ? 'out_of_stock' : ($material->quantity <= $material->minimum_stock ? 'low_stock' : 'in_stock'),
            ];
        }
        $inventory->orderBy('name')->orderBy('id');
        $rows = $printing ? $inventory->get()->map($mapRow)
            : $inventory->paginate(5, ['*'], 'inventory_page')->withQueryString()->through($mapRow);

        // Material usage is the stock movement for products linked to materials.
        $rawMovements = DB::table('raw_material_movements as movement')
            ->leftJoin('raw_materials as item', 'item.id', '=', 'movement.raw_material_id')
            ->selectRaw("movement.id, item.name, COALESCE(movement.stock_unit, item.unit) as unit, movement.quantity, movement.notes as remarks, movement.created_at, 'Raw material' as source, CASE WHEN movement.type IN ('stock_in', 'adjustment_in') THEN 'in' ELSE 'out' END as direction");
        $productMovements = DB::table('stock_movements as movement')
            ->leftJoin('products as item', 'item.id', '=', 'movement.product_id')
            ->selectRaw("movement.id, item.name, 'items' as unit, movement.quantity, movement.remarks, movement.created_at, 'Product' as source, movement.type as direction");
        $query = DB::query()->fromSub($filters['inventory'] === 'materials' ? $rawMovements : $rawMovements->unionAll($productMovements), 'history');
        if ($filters['movement'] !== 'all') {
            $query->where('direction', $filters['movement']);
        }
        if ($filters['from']) {
            $query->where('created_at', '>=', Carbon::parse($filters['from'], 'Asia/Manila')->startOfDay()->utc());
        }
        if ($filters['to']) {
            $query->where('created_at', '<', Carbon::parse($filters['to'], 'Asia/Manila')->addDay()->startOfDay()->utc());
        }
        $query->orderByDesc('created_at')->orderBy('source')->orderByDesc('id');
        $movements = $printing ? $query->get() : $query->paginate(5, ['*'], 'movement_page')->withQueryString();

        return view($printing ? 'reports.print' : 'reports.index', compact('filters', 'summary', 'rows', 'movements') + app(\App\Services\RestockReport::class)->data($filters, $printing));
    }
}
