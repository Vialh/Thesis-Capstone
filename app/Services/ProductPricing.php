<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RawMaterial;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;

class ProductPricing
{
    public const MAX_PRICE = '99999999.99';

    public function markup(): ?string
    {
        return DB::table('shop_settings')->where('key', 'product_markup')->value('value');
    }

    public function saveMarkup(string $percentage): void
    {
        DB::table('shop_settings')->upsert([
            ['key' => 'product_markup', 'value' => $percentage, 'created_at' => now(), 'updated_at' => now()],
        ], ['key'], ['value', 'updated_at']);
    }

    public function cost(?Product $product, ?array $recipe = null, ?string $purchaseCost = null): ?BigDecimal
    {
        if ($recipe !== null) {
            $quantities = array_map(fn ($ingredient) => $ingredient['quantity_per_unit'], $recipe);
            $unitCosts = RawMaterial::whereIn('id', array_keys($recipe))->pluck('unit_cost', 'id');
        } elseif ($product?->rawMaterials->isNotEmpty()) {
            $quantities = $product->rawMaterials->pluck('pivot.quantity_per_unit', 'id');
            $unitCosts = $product->rawMaterials->pluck('unit_cost', 'id');
        } else {
            return $purchaseCost === null ? null : BigDecimal::of($purchaseCost)->toScale(2);
        }

        $cost = BigDecimal::zero();
        foreach ($quantities as $id => $quantity) {
            $cost = $cost->plus(BigDecimal::of((string) $unitCosts[$id])->multipliedBy((string) $quantity));
        }

        return $cost->toScale(2, RoundingMode::HalfUp);
    }

    public function suggested(?BigDecimal $cost, ?string $markup): ?BigDecimal
    {
        return $cost !== null && $markup !== null
            ? $cost->multipliedBy(BigDecimal::of($markup)->multipliedBy('0.01')->plus(1))->toScale(2, RoundingMode::HalfUp)
            : null;
    }
}
