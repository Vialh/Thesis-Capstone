<?php

namespace App\Services;

use App\Models\RestockBatch;
use App\Models\Sale;
use Carbon\Carbon;

class RestockReport
{
    public function data(array $filters, bool $printing): array
    {
        $period = function ($query, string $column) use ($filters) {
            if ($filters['from']) $query->where($column, '>=', Carbon::parse($filters['from'], 'Asia/Manila')->startOfDay()->utc());
            if ($filters['to']) $query->where($column, '<', Carbon::parse($filters['to'], 'Asia/Manila')->addDay()->startOfDay()->utc());
            return $query;
        };
        $batches = $period(RestockBatch::query(), 'created_at');
        $sales = $period(Sale::query(), 'sold_at');
        if (($filters['customer_type'] ?? 'all') !== 'all') {
            $sales->where('customer_type', $filters['customer_type']);
        }
        $costed = (clone $sales)->whereNotNull('material_cost');
        $servicesPerformed = (clone $sales)->where('product_type', 'service')->sum('quantity');
        $revenue = (clone $costed)->sum('total_price');
        $cost = (clone $costed)->sum('material_cost');
        $financial = [
            'purchases' => (clone $batches)->sum('total_cost'),
            'sales' => (clone $sales)->sum('total_price'),
            'costed_sales' => $revenue, 'material_cost' => $cost,
            'gross_profit' => (float) $revenue - (float) $cost,
            'uncosted_count' => (clone $sales)->whereNull('material_cost')->count(),
            'costed_count' => (clone $costed)->count(),
        ];
        $batches->with('movements')->latest('created_at')->orderByDesc('id');
        $restocks = $printing ? $batches->get() : $batches->paginate(5, ['*'], 'restock_page')->withQueryString();
        $sales->with('product:id,name')->latest('sold_at')->orderByDesc('id');
        $salesHistory = $printing ? $sales->get() : $sales->paginate(5, ['*'], 'sales_page')->withQueryString();
        return compact('financial', 'restocks', 'salesHistory', 'servicesPerformed');
    }
}
