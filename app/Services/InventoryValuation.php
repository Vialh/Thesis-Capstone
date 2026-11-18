<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RawMaterial;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

class InventoryValuation
{
    private const SETTINGS_KEY = 'inventory_valuation';

    public function summary(): array
    {
        $settings = json_decode(DB::table('shop_settings')->where('key', self::SETTINGS_KEY)->value('value') ?? '{}', true);
        $materials = RawMaterial::whereNull('archived_at')->where('quantity', '>', 0)
            ->selectRaw('COALESCE(SUM(quantity * unit_cost), 0) AS value')->first()->value;
        $stockedProducts = Product::physical()->whereNull('archived_at')->where('stock', '>', 0)->whereDoesntHave('rawMaterials');
        $products = (clone $stockedProducts)->selectRaw('COALESCE(SUM(stock * purchase_cost), 0) AS value')->first()->value;
        $productsMissingCost = $stockedProducts->whereNull('purchase_cost')->orderBy('name')->orderBy('id')->get(['id', 'name']);

        $stock = BigDecimal::of((string) $materials)->plus((string) $products)->toScale(2, RoundingMode::HalfUp);
        $planning = isset($settings['planning_value']) ? BigDecimal::of($settings['planning_value'])->toScale(2) : null;
        $ceiling = isset($settings['ceiling_value']) ? BigDecimal::of($settings['ceiling_value'])->toScale(2) : null;
        $difference = $ceiling?->minus($stock);
        $status = match (true) {
            $ceiling === null => 'unset',
            $stock->isGreaterThan($ceiling) => 'exceeded',
            $stock->isEqualTo($ceiling) => 'reached',
            $stock->isGreaterThanOrEqualTo($ceiling->multipliedBy('0.90')) => 'approaching',
            default => 'below',
        };

        return compact('planning', 'stock', 'ceiling', 'difference', 'status', 'productsMissingCost');
    }

    public function save(array $values): void
    {
        DB::table('shop_settings')->upsert([
            ['key' => self::SETTINGS_KEY, 'value' => json_encode($values), 'created_at' => now(), 'updated_at' => now()],
        ], ['key'], ['value', 'updated_at']);
    }
}
