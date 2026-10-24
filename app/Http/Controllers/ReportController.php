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
        $filters = array_replace(['inventory' => 'products', 'status' => 'all', 'movement' => 'all', 'from' => null, 'to' => null], $request->validate([
            'inventory' => 'sometimes|in:products,materials',
            'status' => 'sometimes|in:all,in_stock,low_stock,out_of_stock',
            'movement' => 'sometimes|in:all,in,out',
            'from' => 'nullable|date_format:Y-m-d',
            'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
        ]));
        $printing = $request->routeIs('reports.print');
        $products = $filters['inventory'] === 'products'
            ? Product::with(['category:id,name', 'rawMaterials'])->whereNull('archived_at')->orderBy('name')->get()
            : collect();
        $materials = $filters['inventory'] === 'materials'
            ? RawMaterial::whereNull('archived_at')->orderBy('name')->get()
            : collect();
        $rows = $filters['inventory'] === 'products'
            ? $products->map(fn ($product) => [
                'name' => $product->name, 'category' => $product->category?->name ?? 'Uncategorized',
                'price' => $product->price, 'quantity' => $product->availableQuantity(), 'unit' => 'items',
                'threshold' => $product->rawMaterials->isEmpty() ? $product->low_stock_threshold : 'Managed by raw materials',
                'status' => $product->availableQuantity() <= 0 ? 'out_of_stock' : ($product->hasLowStock() ? 'low_stock' : 'in_stock'),
            ])
            : $materials->map(fn ($material) => [
                'name' => $material->name, 'category' => $material->category ?: 'Uncategorized',
                'price' => $material->unit_cost, 'quantity' => $material->quantity, 'unit' => $material->unit,
                'threshold' => $material->minimum_stock,
                'status' => $material->quantity <= 0 ? 'out_of_stock' : ($material->quantity <= $material->minimum_stock ? 'low_stock' : 'in_stock'),
            ]);
        $summary = [
            'total' => $rows->count(),
            // Material units differ (e.g. sheets and liters), so do not add them together.
            'quantity' => $filters['inventory'] === 'products' ? $rows->where('status', '!=', 'out_of_stock')->count() : $materials->pluck('unit')->unique()->count(),
            'low' => $rows->where('status', 'low_stock')->count(),
            'out' => $rows->where('status', 'out_of_stock')->count(),
        ];
        if ($filters['status'] !== 'all') {
            $rows = $rows->where('status', $filters['status']);
        }

        // Material usage is the stock movement for products linked to materials.
        $rawMovements = DB::table('raw_material_movements as movement')
            ->leftJoin('raw_materials as item', 'item.id', '=', 'movement.raw_material_id')
            ->selectRaw("movement.id, item.name, item.unit, movement.quantity, movement.notes as remarks, movement.created_at, 'Raw material' as source, CASE WHEN movement.type IN ('stock_in', 'adjustment_in') THEN 'in' ELSE 'out' END as direction");
        $productMovements = DB::table('stock_movements as movement')
            ->leftJoin('products as item', 'item.id', '=', 'movement.product_id')
            ->selectRaw("movement.id, item.name, 'items' as unit, movement.quantity, movement.remarks, movement.created_at, 'Product' as source, movement.type as direction");
        $query = DB::query()->fromSub($filters['inventory'] === 'materials' ? $rawMovements : $rawMovements->unionAll($productMovements), 'history');
        if ($filters['movement'] !== 'all') {
            $query->where('direction', $filters['movement']);
        }
        if ($filters['from']) {
            $query->where('created_at', '>=', $filters['from'].' 00:00:00');
        }
        if ($filters['to']) {
            $query->where('created_at', '<', Carbon::parse($filters['to'])->addDay()->toDateString());
        }
        $query->orderByDesc('created_at')->orderBy('source')->orderByDesc('id');
        $movements = $printing ? $query->get() : $query->paginate(20)->withQueryString();

        return view($printing ? 'reports.print' : 'reports.index', compact('filters', 'summary', 'rows', 'movements'));
    }
}
