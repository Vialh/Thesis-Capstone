<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;

class ProductInventorySummary
{
    public function flagsQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return Product::physical()->whereNull('products.archived_at')
            ->select(['products.id', 'products.stock', 'products.low_stock_threshold'])
            ->withExists([
                'rawMaterials as has_materials',
                'rawMaterials as missing_materials' => fn ($query) => $query->where(function ($query) {
                    $query->whereNotNull('raw_materials.archived_at')
                        ->orWhere('product_raw_material.quantity_per_unit', '<=', 0)
                        ->orWhereColumn('raw_materials.quantity', '<', 'product_raw_material.quantity_per_unit');
                }),
                'rawMaterials as low_materials' => fn ($query) => $query->where(function ($query) {
                    $query->whereNotNull('raw_materials.archived_at')
                        ->orWhereColumn('raw_materials.quantity', '<=', 'raw_materials.minimum_stock');
                }),
            ]);
    }

    public function matchingIds(string $status): \Illuminate\Database\Query\Builder
    {
        $available = '(CASE WHEN has_materials = TRUE THEN missing_materials = FALSE ELSE stock > 0 END)';
        $low = '(CASE WHEN has_materials = TRUE THEN low_materials = TRUE ELSE stock <= low_stock_threshold END)';
        $query = DB::query()->fromSub($this->flagsQuery(), 'inventory')->select('id');
        return match ($status) {
            'out_of_stock' => $query->whereRaw('NOT '.$available),
            'available' => $query->whereRaw($available),
            'low_stock' => $query->whereRaw($available.' AND '.$low),
            'in_stock' => $query->whereRaw($available.' AND NOT '.$low),
            default => $query,
        };
    }

    public function counts(): array
    {
        $flags = $this->flagsQuery();
        $available = '(CASE WHEN has_materials = TRUE THEN missing_materials = FALSE ELSE stock > 0 END)';
        $low = '(CASE WHEN has_materials = TRUE THEN low_materials = TRUE ELSE stock <= low_stock_threshold END)';
        $row = DB::query()->fromSub($flags, 'inventory')->selectRaw("COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN {$available} THEN 1 ELSE 0 END), 0) AS available,
            COALESCE(SUM(CASE WHEN {$available} AND {$low} THEN 1 ELSE 0 END), 0) AS limited")->first();

        return ['total' => (int) $row->total, 'available' => (int) $row->available,
            'limited' => (int) $row->limited, 'unavailable' => (int) $row->total - (int) $row->available];
    }
}
