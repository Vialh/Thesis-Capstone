<?php

namespace App\Services;

use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ProductMaterials
{
    // Quantities use integer thousandths to match inventory precision.
    public function requirements(array $items, Collection $products): array
    {
        $needed = [];
        foreach ($items as $item) {
            $product = $products->get($item['product_id']);
            foreach ($product->rawMaterials as $material) {
                $needed[$material->id] = ($needed[$material->id] ?? 0)
                    + (int) round((float) $material->pivot->quantity_per_unit * 1000) * $item['quantity'];
            }
        }

        return $needed;
    }

    public function recipeSignature(Product $product): string
    {
        $recipe = $product->rawMaterials->sortBy('id')->map(fn ($material) => [
            'id' => $material->id,
            'quantity' => (int) round((float) $material->pivot->quantity_per_unit * 1000),
        ])->values()->all();

        return hash('sha256', json_encode($recipe));
    }

    public function check(array $items, Collection $products, bool $lock = false): Collection
    {
        $needed = $this->requirements($items, $products);
        $query = RawMaterial::whereIn('id', array_keys($needed))->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $materials = $query->get()->keyBy('id');
        foreach ($needed as $id => $quantity) {
            $material = $materials->get($id);
            if (! $material || $material->archived_at || (int) round((float) $material->quantity * 1000) < $quantity) {
                throw ValidationException::withMessages(['items' => 'Not enough raw material: '.($material?->name ?? 'unavailable material').'. Please update the order or restock.']);
            }
        }

        return $materials;
    }

    public function consume(array $items, Collection $products, Collection $materials): void
    {
        foreach ($this->requirements($items, $products) as $id => $quantity) {
            $material = $materials->get($id);
            $before = (int) round((float) $material->quantity * 1000);
            $after = $before - $quantity;
            $material->update(['quantity' => number_format($after / 1000, 3, '.', '')]);
            $material->movements()->create([
                'type' => 'job_usage',
                'quantity' => number_format($quantity / 1000, 3, '.', ''),
                'quantity_before' => number_format($before / 1000, 3, '.', ''),
                'quantity_after' => number_format($after / 1000, 3, '.', ''),
                'unit_cost' => $material->unit_cost,
                'notes' => 'Completed sale: '.collect($items)
                    ->filter(fn ($item) => $products->get($item['product_id'])->rawMaterials->contains('id', $id))
                    ->map(fn ($item) => $item['quantity'].' x '.$products->get($item['product_id'])->name)->implode(', '),
            ]);
        }
    }
}
