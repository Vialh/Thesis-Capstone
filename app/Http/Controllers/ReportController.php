<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Validate report filters
        $filters = $request->validate([
            'status' => 'nullable|in:all,in_stock,low_stock,out_of_stock',
            'movement_type' => 'nullable|in:all,in,out',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
        ]);

        // Overall inventory summary
        $totalProducts = Product::count();
        $totalStock = Product::sum('stock');

        $lowStockCount = Product::where('stock', '>', 0)
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->count();

        $outOfStockCount = Product::where('stock', '<=', 0)->count();

        // Current inventory, filtered by status
        $productQuery = Product::with('category')->orderBy('name');

        $status = $filters['status'] ?? 'all';

        if ($status === 'in_stock') {
            $productQuery
                ->where('stock', '>', 0)
                ->whereColumn('stock', '>', 'low_stock_threshold');
        } elseif ($status === 'low_stock') {
            $productQuery
                ->where('stock', '>', 0)
                ->whereColumn('stock', '<=', 'low_stock_threshold');
        } elseif ($status === 'out_of_stock') {
            $productQuery->where('stock', '<=', 0);
        }

        $products = $productQuery->get();

        // Inventory alerts: out-of-stock and low-stock products
        $inventoryAlerts = Product::with('category')
            ->where(function ($query) {
                $query->where('stock', '<=', 0)
                    ->orWhere(function ($subQuery) {
                        $subQuery->where('stock', '>', 0)
                            ->whereColumn(
                                'stock',
                                '<=',
                                'low_stock_threshold'
                            );
                    });
            })
            ->orderBy('stock')
            ->orderBy('name')
            ->get();

        // Stock movement history
        $movementQuery = StockMovement::with('product');

        $movementType = $filters['movement_type'] ?? 'all';

        if ($movementType !== 'all') {
            $movementQuery->where('type', $movementType);
        }

        if (!empty($filters['date_from'])) {
            $movementQuery->whereDate(
                'created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $movementQuery->whereDate(
                'created_at',
                '<=',
                $filters['date_to']
            );
        }

        $movements = $movementQuery
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('reports.index', compact(
            'totalProducts',
            'totalStock',
            'lowStockCount',
            'outOfStockCount',
            'products',
            'inventoryAlerts',
            'movements',
            'filters'
        ));
    }
}