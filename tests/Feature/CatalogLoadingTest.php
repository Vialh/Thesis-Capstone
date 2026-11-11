<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\ProductInventorySummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CatalogLoadingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
    }

    public function test_material_picker_loads_only_one_batch_and_can_fetch_selected_items(): void
    {
        for ($i = 1; $i <= 45; $i++) {
            RawMaterial::create(['name' => sprintf('Paper %03d', $i), 'unit' => 'sheet', 'quantity' => 100]);
        }
        $last = RawMaterial::latest('id')->first();
        $this->get('/products')->assertOk()->assertViewHas('rawMaterials', fn ($items) => $items->isEmpty())
            ->assertDontSee('Paper 045')->assertSee('data-material-picker', false);
        $first = $this->getJson('/raw-materials/options?prefix=modal');
        $first->assertOk()->assertJsonPath('count', 5);
        $this->assertSame(5, substr_count($first->json('html'), 'class="material-option"'));
        $this->assertNotNull($first->json('next'));
        $this->getJson('/raw-materials/options?prefix=modal&page=9')->assertOk()->assertJsonPath('count', 5)->assertJsonPath('next', null);
        $this->getJson('/raw-materials/options?prefix=edit&ids[]='.$last->id)->assertOk()->assertJsonPath('count', 1);
        $this->getJson('/raw-materials/options?prefix=modal&search=Paper%20045')->assertOk()->assertJsonPath('count', 1);
        $last->update(['archived_at' => now()]);
        $this->getJson('/raw-materials/options?prefix=edit&ids[]='.$last->id)->assertOk()->assertJsonPath('count', 0);
        $this->getJson('/raw-materials/options?prefix=bad%3Cscript%3E')->assertUnprocessable();
    }

    public function test_imported_product_categories_offer_their_required_materials(): void
    {
        $paper = RawMaterial::create(['name' => 'Mapping paper', 'category' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $film = RawMaterial::create(['name' => 'Mapping film', 'category' => 'Laminating Films', 'unit' => 'piece', 'quantity' => 100]);
        $ink = RawMaterial::create(['name' => 'Mapping ink', 'category' => 'Inks', 'unit' => 'ml', 'quantity' => 100]);
        $banner = RawMaterial::create(['name' => 'Mapping banner', 'category' => 'Banners & Flexible Signage', 'unit' => 'meter', 'quantity' => 100]);

        foreach (['Photocopying' => $paper, 'Photo Printing' => $paper, 'Rush ID Pictures' => $paper, 'Lamination' => $film] as $name => $requiredMaterial) {
            $category = Category::firstOrCreate(['name' => $name]);
            $response = $this->getJson('/raw-materials/options?prefix=modal&product_category='.$category->id);
            $response->assertOk()->assertJsonPath('count', 1)->assertJsonPath('next', null);
            $this->assertStringContainsString($requiredMaterial->name, $response->json('html'));
            $this->assertStringNotContainsString($ink->name, $response->json('html'));
            $this->assertStringNotContainsString($banner->name, $response->json('html'));
            $this->assertStringNotContainsString(($requiredMaterial->is($paper) ? $film : $paper)->name, $response->json('html'));
        }
    }

    public function test_sales_pages_and_search_put_available_products_first_and_keep_cart_lookups_bounded(): void
    {
        $paper = RawMaterial::create(['name' => 'Sales paper', 'unit' => 'sheet', 'quantity' => 1, 'minimum_stock' => 2]);
        for ($i = 1; $i <= 35; $i++) {
            $product = Product::create([
                'name' => sprintf('Print %03d', $i),
                'price' => 10,
                'stock' => in_array($i, [1, 3], true) ? 0 : 10,
            ]);
            if ($i === 2 || $i === 3) {
                $product->rawMaterials()->attach($paper->id, ['quantity_per_unit' => $i === 2 ? 2 : 1]);
            }
        }
        $last = Product::latest('id')->first();
        $this->get('/sales')->assertOk()->assertViewHas('products', fn ($p) => $p->count() === 12 && $p->total() === 35)
            ->assertSeeInOrder(['Print 003', 'Print 004', 'Print 014'])
            ->assertDontSee('Print 001')->assertDontSee('Print 002');
        $page = $this->getJson('/sales?page=3')->assertOk()
            ->assertSeeInOrder(['Print 035', 'Print 001', 'Print 002']);
        $this->assertSame(11, substr_count($page->json('html'), '<article class="item"'));
        $this->get('/sales?search=Print%2000')->assertSeeInOrder(['Print 003', 'Print 009', 'Print 001', 'Print 002']);
        $paper->update(['archived_at' => now()]);
        $this->get('/sales?search=Print%2000')->assertSeeInOrder(['Print 004', 'Print 009', 'Print 001', 'Print 002', 'Print 003']);
        $this->get('/sales?search=Print%20001')->assertViewHas('products', fn ($p) => $p->total() === 1);
        $this->getJson('/sales/products?ids[]='.$last->id)->assertOk()->assertJsonPath('products.0.stock', 10);
        $last->update(['archived_at' => now()]);
        $this->getJson('/sales/products?ids[]='.$last->id)->assertOk()->assertJsonCount(0, 'products');
        $this->getJson('/sales/products?'.http_build_query(['ids' => range(1, 101)]))->assertUnprocessable();
    }

    public function test_summary_matches_material_stock_rules_in_one_query(): void
    {
        $paper = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 1.125, 'minimum_stock' => 2]);
        $ink = RawMaterial::create(['name' => 'Ink', 'unit' => 'ml', 'quantity' => 0, 'minimum_stock' => 2]);
        foreach ([0.125, 1.126, 0] as $usage) {
            $product = Product::create(['name' => 'Material print', 'price' => 10, 'stock' => 100]);
            $product->rawMaterials()->attach($paper->id, ['quantity_per_unit' => $usage]);
        }
        $product = Product::create(['name' => 'Two materials', 'price' => 10]);
        $product->rawMaterials()->attach([$paper->id => ['quantity_per_unit' => 0.125], $ink->id => ['quantity_per_unit' => 1]]);
        Product::create(['name' => 'Legacy stock', 'price' => 10, 'stock' => 5, 'low_stock_threshold' => 10]);
        Product::create(['name' => 'Archived', 'price' => 10, 'stock' => 5, 'archived_at' => now()]);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $counts = app(ProductInventorySummary::class)->counts();
        $this->assertCount(1, DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertSame(['total' => 5, 'available' => 3, 'limited' => 3, 'unavailable' => 2], $counts);
        $paper->update(['archived_at' => now()]);
        $this->assertSame(1, app(ProductInventorySummary::class)->counts()['available']);
    }

    public function test_dashboard_keeps_full_counts_but_only_renders_five_items_per_group(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            RawMaterial::create(['name' => sprintf('Supply %03d', $i), 'unit' => 'sheet', 'quantity' => 100, 'minimum_stock' => 2]);
        }
        $this->get('/dashboard')->assertOk()->assertViewHas('materialCount', 30)
            ->assertViewHas('materialStockGroups', fn ($groups) => $groups['in_stock']->count() === 5)
            ->assertSee('View all 30 materials')->assertDontSee('Supply 030');
    }
}
