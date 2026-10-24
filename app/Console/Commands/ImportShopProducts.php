<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ImportShopProducts extends Command
{
    protected $signature = 'shop:import-products';
    protected $description = 'Add priced shop products with recipes using existing materials, without replacing products';

    public function handle(): int
    {
        $materials = RawMaterial::whereNull('archived_at')->get()->keyBy('name');
        $created = 0;
        DB::transaction(function () use ($materials, &$created) {
            $add = function ($name, $price, $category, $description, $recipe) use ($materials, &$created) {
                if (Product::where('name', $name)->exists()) return;
                foreach ($recipe as $materialName => $amount) {
                    if (!isset($materials[$materialName])) {
                        $this->warn("Skipped $name: missing $materialName.");
                        return;
                    }
                    $expectedUnit = str_contains($materialName, 'Ink') ? 'ml' : 'sheet';
                    if ($materials[$materialName]->unit !== $expectedUnit) {
                        $this->warn("Skipped $name: $materialName must be recorded in $expectedUnit.");
                        return;
                    }
                }
                $product = Product::create([
                    'name' => $name, 'price' => $price, 'stock' => 0, 'low_stock_threshold' => 0,
                    'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'description' => $description,
                ]);
                $links = [];
                foreach ($recipe as $materialName => $amount) {
                    $links[$materials[$materialName]->id] = ['quantity_per_unit' => $amount];
                }
                $product->rawMaterials()->sync($links);
                $created++;
            };
            // Provisional planning allowances, not measured printer yields.
            $sizes = ['Short' => ['Short Bond Paper', .94, '8.5 x 11 in'], 'Long' => ['Long Bond Paper', 1.11, '8.5 x 13 in'], 'A4' => ['A4 Bond Paper', 1, '210 x 297 mm'], 'Legal' => ['Legal Bond Paper', 1.20, '8.5 x 14 in']];
            foreach ($sizes as $size => [$paper, $factor, $dimensions]) {
                foreach (['Black-and-white' => [3, false, 1], 'Colored' => [5, true, 1], 'Back-to-back' => [5, false, 2]] as $service => [$price, $color, $sides]) {
                    $recipe = [$paper => 1];
                    foreach ($color ? ['Cyan Ink (C)', 'Magenta Ink (M)', 'Yellow Ink (Y)', 'Black Ink (K)'] : ['Black Ink (K)'] as $ink) {
                        $recipe[$ink] = round(($color ? .010 : .012) * $factor * $sides, 3);
                    }
                    $add("Photocopy - $service - $size", $price, 'Photocopying',
                        "$size ($dimensions). Price per sheet; ".($sides === 2 ? 'two black-and-white sides' : 'one printed side').'. Ink usage is a provisional estimate; calibrate to your printer and coverage.', $recipe);
                }
            }
            $add('Lamination - ID', 20, 'Lamination', 'One ID-size laminating pouch per item. No ink consumed.', ['Laminating Film (ID size)' => 1]);
            $add('Lamination - A4', 60, 'Lamination', 'One A4 laminating pouch per item. No ink consumed.', ['Laminating Film (A4 size)' => 1]);
            // Whole A4 sheets are reserved per sale; offcuts are not tracked as reusable stock.
            // Sell minimum photo quantities as explicit packs so checkout cannot bypass them.
            $photo = function ($name, $price, $description, $sheets, $area) use ($add) {
                $recipe = ['Photo Paper (Glossy)' => $sheets];
                $perChannel = round(.100 * $area / 96.673, 3);
                foreach (['Cyan Ink (C)', 'Magenta Ink (M)', 'Yellow Ink (Y)', 'Black Ink (K)'] as $ink) {
                    $recipe[$ink] = $perChannel;
                }
                $add($name, $price, str_starts_with($name, 'Rush ID') ? 'Rush ID Pictures' : 'Photo Printing',
                    $description." Uses $sheets whole A4 glossy sheet(s) per sale; unused offcuts are not tracked. Ink is a provisional coverage estimate; calibrate to your printer.", $recipe);
            };
            $photo('Photo Print - 8R', 80, 'One 8 x 10 inch photo.', 1, 80);
            $photo('Photo Print - A4', 80, 'One A4 photo.', 1, 96.673);
            $photo('Photo Print - 5R', 30, 'One 5 x 7 inch photo.', 1, 35);
            $photo('Photo Print - 4R (3-print pack)', 30, '3 photos, 4 x 6 inches each. Minimum order: 3 prints at PHP 10 each. Quantity 1 buys one pack.', 2, 72);
            $photo('Photo Print - 3R (4-print pack)', 32, '4 photos, 3.5 x 5 inches each. Minimum order: 4 prints at PHP 8 each. Quantity 1 buys one pack.', 1, 70);
            $photo('Photo Print - Wallet (9-print pack)', 45, '9 wallet photos; assumed 2 x 3 inches each. Minimum order: 9 prints at PHP 5 each. Quantity 1 buys one pack.', 1, 54);
            $packages = [
                1 => [30, '4 pcs 2 x 2 + 8 pcs 1 x 1', 24],
                2 => [40, '6 pcs 2 x 2 + 8 pcs 1 x 1', 32],
                3 => [40, '6 passport-size photos + 9 pcs 1 x 1', 29],
                4 => [50, '8 pcs 2 x 2 + 8 pcs 1 x 1', 40],
                5 => [60, '6 passport-size photos + 4 pcs 2 x 2 + 9 pcs 1 x 1', 45],
                6 => [60, '12 pcs 2 x 2 + 16 pcs 1 x 1', 64],
                7 => [60, '4 pcs 3R whole-body photos', 70],
                8 => [70, '2 pcs 3R whole-body photos + 4 pcs 2 x 2 + 8 pcs 1 x 1', 59],
            ];
            foreach ($packages as $number => [$price, $contents, $area]) {
                $photo("Rush ID - Package $number", $price, $contents.'. Price and material use are per complete package. Passport ink allowance assumes 35 x 45 mm; 3R assumes 3.5 x 5 inches.', 1, $area);
            }
        });
        $this->info("Added $created products. Existing products and material stock were preserved.");
        return self::SUCCESS;
    }
}
