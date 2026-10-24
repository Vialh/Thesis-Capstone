<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopProductImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_links_size_specific_paper_and_ink_without_changing_stock_or_duplicating_products(): void
    {
        foreach (['Short Bond Paper', 'Long Bond Paper', 'A4 Bond Paper', 'Legal Bond Paper', 'Laminating Film (ID size)', 'Laminating Film (A4 size)'] as $name) {
            RawMaterial::create(['name' => $name, 'unit' => 'sheet', 'quantity' => 100]);
        }
        foreach (['Cyan Ink (C)', 'Magenta Ink (M)', 'Yellow Ink (Y)', 'Black Ink (K)'] as $name) {
            RawMaterial::create(['name' => $name, 'unit' => 'ml', 'quantity' => 10]);
        }
        $this->artisan('shop:import-products')->assertSuccessful();
        $this->assertDatabaseCount('products', 14);
        foreach (['Short', 'Long', 'A4', 'Legal'] as $size) {
            foreach (['Black-and-white', 'Colored', 'Back-to-back'] as $service) {
                $product = Product::where('name', "Photocopy - $service - $size")->firstOrFail();
                $paper = $product->rawMaterials->firstWhere('unit', 'sheet');
                $this->assertSame("$size Bond Paper", $paper->name);
                $this->assertEquals(1, $paper->pivot->quantity_per_unit);
                $this->assertCount($service === 'Colored' ? 5 : 2, $product->rawMaterials);
            }
        }
        $duplex = Product::where('name', 'Photocopy - Back-to-back - A4')->firstOrFail();
        $this->assertEquals(.024, $duplex->rawMaterials->firstWhere('unit', 'ml')->pivot->quantity_per_unit);
        $duplex->update(['price' => 7]);
        $this->artisan('shop:import-products')->assertSuccessful();
        $this->assertDatabaseCount('products', 14);
        $this->assertSame('7.00', $duplex->fresh()->price);
        $this->assertSame('100.000', RawMaterial::where('name', 'A4 Bond Paper')->firstOrFail()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 0);
    }

    public function test_incomplete_recipes_are_not_added(): void
    {
        RawMaterial::create(['name' => 'A4 Bond Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $this->artisan('shop:import-products')->assertSuccessful();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_photo_packs_use_whole_a4_sheets_and_all_four_inks_and_preserve_prices_on_repeat(): void
    {
        RawMaterial::create(['name' => 'Photo Paper (Glossy)', 'unit' => 'sheet', 'quantity' => 100]);
        foreach (['Cyan Ink (C)', 'Magenta Ink (M)', 'Yellow Ink (Y)', 'Black Ink (K)'] as $name) {
            RawMaterial::create(['name' => $name, 'unit' => 'ml', 'quantity' => 10]);
        }
        $this->artisan('shop:import-products')->assertSuccessful();
        $this->assertDatabaseCount('products', 14);
        $pack = Product::where('name', 'Photo Print - 4R (3-print pack)')->firstOrFail();
        $this->assertSame('30.00', $pack->price);
        $this->assertCount(5, $pack->rawMaterials);
        $this->assertEquals(2, $pack->rawMaterials->firstWhere('unit', 'sheet')->pivot->quantity_per_unit);
        $this->assertEquals(.074, $pack->rawMaterials->firstWhere('unit', 'ml')->pivot->quantity_per_unit);
        $this->assertSame(50, $pack->availableQuantity());
        $this->assertSame('32.00', Product::where('name', 'Photo Print - 3R (4-print pack)')->firstOrFail()->price);
        $this->assertSame('45.00', Product::where('name', 'Photo Print - Wallet (9-print pack)')->firstOrFail()->price);
        $this->assertSame('70.00', Product::where('name', 'Rush ID - Package 8')->firstOrFail()->price);
        $this->artisan('shop:import-products')->assertSuccessful();
        $this->assertDatabaseCount('products', 14);
        $this->assertSame('100.000', RawMaterial::where('name', 'Photo Paper (Glossy)')->firstOrFail()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 0);
    }
}
