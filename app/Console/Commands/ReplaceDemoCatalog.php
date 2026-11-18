<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use Database\Seeders\RawMaterialCatalogSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ReplaceDemoCatalog extends Command
{
    protected $signature = 'shop:replace-demo-catalog {--apply : Archive demo products and materials and add missing catalog entries}';
    protected $description = 'Replace marked demo products and materials in the active print-shop catalog';

    private const CATALOG = [
        'Tarpaulin' => ['Tarpaulin', '/\btarpaulins?\b/i'],
        'Photocopy' => ['Photocopying', '/\bphotocopy(?:ing)?\b/i'],
        'Rush ID' => ['Rush ID Pictures', '/\brush[ -]+id\b/i'],
        'Mug Printing' => ['Mug Printing', '/\bmugs?\b/i'],
        'Stickers' => ['Stickers', '/\bstickers?\b/i'],
        'T-shirt Printing' => ['T-shirt Printing', '/\bt[ -]?shirts?\b/i'],
        'Souvenirs' => ['Souvenirs', '/\bsouvenirs?\b/i'],
        'Photo Printing' => ['Photo Printing', '/\bphoto[ -]+print(?:s|ing)?\b/i'],
    ];

    public function handle(): int
    {
        if (! $this->option('apply')) {
            $this->updateCatalog(false);
            $this->info('Preview only. Use --apply to update the active catalog.');

            return self::SUCCESS;
        }

        Cache::lock('shop-data-write', 120)->block(10, fn () => DB::transaction(fn () => $this->updateCatalog(true)));

        return self::SUCCESS;
    }

    private function updateCatalog(bool $apply): void
    {
        $products = Product::with('category:id,name')->whereNull('archived_at')->get();
        $demo = $products->filter(fn (Product $product) => preg_match('/^\[DEMO-PR-\d{4,}\] /', $product->name) === 1);
        $regular = $products->diff($demo);
        $this->line($demo->count().' marked demo product(s) '.($apply ? 'archived.' : 'to archive.'));
        $demoMaterials = RawMaterial::whereNull('archived_at')->where('name', 'like', '[DEMO-RM-%')->get(['id', 'name'])
            ->filter(fn (RawMaterial $material) => preg_match('/^\[DEMO-RM-\d{4,}\] /', $material->name) === 1);
        $materialIds = $demoMaterials->modelKeys();
        $affected = Product::whereKey($regular->modelKeys())->whereHas('rawMaterials', fn ($query) => $query->whereIn('raw_materials.id', $materialIds))->pluck('name');
        $this->line($demoMaterials->count().' marked demo raw material(s) '.($apply ? 'archived.' : 'to archive.'));

        if ($apply) {
            Product::whereKey($demo->modelKeys())->whereNull('archived_at')->update(['archived_at' => now()]);
            RawMaterial::whereKey($materialIds)->whereNull('archived_at')->update(['archived_at' => now()]);
            (new RawMaterialCatalogSeeder)->run();
        }

        $this->line($apply ? 'Print-shop supplies added where missing.' : 'Will add missing print-shop supplies.');
        foreach ($affected as $name) {
            $this->warn('Replace the demo material links for: '.$name);
        }

        foreach (self::CATALOG as $name => [$category, $pattern]) {
            if ($regular->contains(fn (Product $product) => strcasecmp($product->category?->name ?? '', $category) === 0
                || preg_match($pattern, $product->name) === 1)) {
                $this->line('Already in catalog: '.$name);
                continue;
            }

            if ($apply) {
                Product::create([
                    'name' => $name, 'category_id' => Category::firstOrCreate(['name' => $category])->id,
                    'product_type' => Product::inferLegacyType($name),
                    'description' => 'Set the selling price and inventory before accepting orders for this item.',
                    'price' => '0.00', 'stock' => 0, 'low_stock_threshold' => 0,
                ]);
            }
            $this->line(($apply ? 'Added for setup: ' : 'Will add for setup: ').$name);
        }
    }
}
