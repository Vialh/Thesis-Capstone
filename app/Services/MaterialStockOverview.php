<?php
namespace App\Services;
use App\Models\RawMaterial;
class MaterialStockOverview
{
    public function data(): array
    {
        $activeMaterials = RawMaterial::whereNull('archived_at');
        $totals = (clone $activeMaterials)->selectRaw('COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN quantity > 0 AND quantity > minimum_stock THEN 1 ELSE 0 END), 0) AS in_stock,
            COALESCE(SUM(CASE WHEN quantity > 0 AND quantity <= minimum_stock THEN 1 ELSE 0 END), 0) AS low_stock,
            COALESCE(SUM(CASE WHEN quantity <= 0 THEN 1 ELSE 0 END), 0) AS out_of_stock')->first();
        $materialCount = (int) $totals->total;
        $inStockCount = (int) $totals->in_stock;
        $lowMaterialCount = (int) $totals->low_stock;
        $outOfStockCount = (int) $totals->out_of_stock;
        $materialStockCounts = ['in_stock' => $inStockCount, 'low_stock' => $lowMaterialCount, 'out_of_stock' => $outOfStockCount];
        $materialStockGroups = collect([
            'in_stock' => (clone $activeMaterials)->where('quantity', '>', 0)->whereColumn('quantity', '>', 'minimum_stock')->orderBy('name')->limit(5)->get(),
            'low_stock' => (clone $activeMaterials)->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'minimum_stock')->orderBy('name')->limit(5)->get(),
            'out_of_stock' => (clone $activeMaterials)->where('quantity', '<=', 0)->orderBy('name')->limit(5)->get(),
        ]);
        $lowStockCount = $lowMaterialCount + $outOfStockCount;
        $stockChartData = [$inStockCount, $lowMaterialCount, $outOfStockCount];


        return compact('materialCount', 'inStockCount', 'lowMaterialCount', 'outOfStockCount', 'materialStockCounts', 'materialStockGroups', 'lowStockCount', 'stockChartData');
    }
}
