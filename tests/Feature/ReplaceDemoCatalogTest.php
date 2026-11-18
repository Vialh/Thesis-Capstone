<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReplaceDemoCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_replacement_archives_only_demo_records_and_is_repeatable(): void
    {
        $demoProduct = Product::create(['name' => '[DEMO-PR-0001] Birthday Tarpaulin', 'price' => 180, 'stock' => 5]);
        $demoMaterial = RawMaterial::create(['name' => '[DEMO-RM-0001] Paper', 'unit' => 'sheet', 'unit_cost' => 3, 'quantity' => 50]);
        $paper = RawMaterial::create(['name' => 'A4 Bond Paper', 'unit' => 'sheet', 'unit_cost' => 4, 'quantity' => 25]);
        $photocopy = Product::create(['name' => 'Photocopy - Colored - A4', 'price' => 8]);
        $photocopy->rawMaterials()->attach($paper, ['quantity_per_unit' => 1]);
        $sale = Sale::create(['product_id' => $demoProduct->id, 'quantity' => 1, 'total_price' => 180, 'sold_at' => now()]);

        $this->artisan('shop:replace-demo-catalog')->assertSuccessful();
        $this->assertNull($demoProduct->fresh()->archived_at);
        $this->assertNull($demoMaterial->fresh()->archived_at);
        $this->artisan('shop:replace-demo-catalog', ['--apply' => true])->assertSuccessful();
        $this->artisan('shop:replace-demo-catalog', ['--apply' => true])->assertSuccessful();

        $this->assertNotNull($demoProduct->fresh()->archived_at);
        $this->assertNotNull($demoMaterial->fresh()->archived_at);
        $this->assertSame($demoProduct->id, $sale->fresh()->product_id);
        $this->assertSame('25.000', $paper->fresh()->quantity);
        $this->assertSame('4.00', $paper->fresh()->unit_cost);
        $this->assertSame('8.00', $photocopy->fresh()->price);
        $this->assertSame(1, Product::where('name', 'Tarpaulin')->count());
        $this->assertDatabaseHas('products', ['name' => 'Mug Printing', 'stock' => 0]);
        $this->assertDatabaseHas('raw_materials', ['name' => 'Blank Sublimation Mug', 'quantity' => 0]);
        $this->assertSame(8, Product::whereNull('archived_at')->count());
    }
}
