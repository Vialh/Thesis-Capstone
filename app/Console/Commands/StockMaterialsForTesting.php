<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\RawMaterial;
use Brick\Math\BigDecimal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class StockMaterialsForTesting extends Command
{
    protected $signature = 'shop:stock-for-testing';
    protected $description = 'Top up active raw materials and directly stocked products for local order testing';

    public function handle(): int
    {
        if (! app()->environment('local', 'testing')) {
            $this->error('Test stock is only available in a local or testing environment.');

            return self::FAILURE;
        }

        [$materialCount, $productCount] = DB::transaction(function () {
            $products = Product::physical()->whereNull('archived_at')->whereDoesntHave('rawMaterials')
                ->where('stock', '<', 100)->orderBy('id')->lockForUpdate()->get();
            foreach ($products as $product) {
                $quantity = 100 - $product->stock;
                $product->update(['stock' => 100]);
                $product->stockMovements()->create([
                    'type' => 'in', 'quantity' => $quantity, 'remarks' => 'Test stock top-up for checking orders.',
                ]);
            }

            $materials = RawMaterial::whereNull('archived_at')->orderBy('id')->lockForUpdate()->get();
            $adjusted = 0;
            foreach ($materials as $material) {
                $target = BigDecimal::of(match (strtolower(trim($material->unit))) {
                    'sheet', 'sheets' => 200,
                    'meter', 'meters', 'metre', 'metres', 'm' => 50,
                    'liter', 'liters', 'litre', 'litres', 'l' => 2,
                    default => 100,
                })->toScale(3);
                $before = BigDecimal::of($material->quantity);
                if ($before->isGreaterThanOrEqualTo($target)) {
                    continue;
                }

                $material->update(['quantity' => (string) $target]);
                $material->movements()->create([
                    'type' => 'adjustment_in',
                    'quantity' => (string) $target->minus($before),
                    'quantity_before' => (string) $before,
                    'quantity_after' => (string) $target,
                    'unit_cost' => $material->unit_cost,
                    'material_name' => $material->name,
                    'stock_unit' => $material->unit,
                    'notes' => 'Test stock top-up for checking orders.',
                ]);
                $adjusted++;
            }

            return [$adjusted, $products->count()];
        }, 3);

        $this->info("Topped up {$materialCount} active raw materials and {$productCount} directly stocked products.");

        return self::SUCCESS;
    }
}
