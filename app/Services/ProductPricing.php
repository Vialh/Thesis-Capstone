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
    public const MARKUP_LIMIT_MESSAGE = 'Mark-up must be less than 50% of the selling price.';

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
            ? $cost->plus($markup)->toScale(2)
            : null;
    }

    public function convertLegacyMarkups(): void
    {
        Product::query()->whereNotNull('markup_percentage')->whereNull('markup_amount')
            ->with('rawMaterials')->chunkById(200, function ($products) {
                foreach ($products as $product) {
                    $cost = $this->cost($product, purchaseCost: $product->purchase_cost);
                    if ($cost === null) {
                        continue;
                    }

                    $amount = $cost->multipliedBy((string) $product->markup_percentage)
                        ->multipliedBy('0.01')->toScale(2, RoundingMode::HalfUp);
                    if ($amount->isLessThanOrEqualTo(self::MAX_PRICE)) {
                        DB::table('products')->where('id', $product->id)->update(['markup_amount' => (string) $amount]);
                    }
                }
            });
    }
}
