<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InkConsumptionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
    }

    public function test_sale_consumes_paper_but_never_ink_even_with_legacy_ink_links(): void
    {
        $ink = RawMaterial::create(['name' => 'Black Ink', 'category' => 'Inks', 'unit' => 'liter', 'quantity' => 0]);
        $paper = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 20, 'unit_cost' => 1]);
        $product = Product::create(['name' => 'Photocopy - A4', 'price' => 5, 'stock' => 0]);
        $product->rawMaterials()->attach($paper->id, ['quantity_per_unit' => 1]);
        $product->rawMaterials()->attach($ink->id, ['quantity_per_unit' => .1]);
        $this->assertSame(20, $product->fresh()->availableQuantity());
        $this->assertTrue(app(\App\Services\ProductInventorySummary::class)->matchingIds('available')->where('id', $product->id)->exists());
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 3]]])->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $this->assertSame('0.000', $ink->fresh()->quantity);
        $this->assertSame('17.000', $paper->fresh()->quantity);
        $this->assertSame(0, $ink->movements()->count());
        $this->assertDatabaseHas('sales', ['product_id' => $product->id, 'material_cost' => '3.00']);
    }

    public function test_empty_bottle_is_deducted_manually_in_liters_with_history(): void
    {
        $ink = RawMaterial::create(['name' => 'Cyan Ink', 'category' => 'Inks', 'unit' => 'liter', 'quantity' => 3]);
        $this->post(route('raw-materials.stock', $ink), ['type' => 'adjustment_out', 'quantity' => 1, 'notes' => 'One empty 1-liter bottle'])->assertSessionHasNoErrors();
        $this->assertSame('2.000', $ink->fresh()->quantity);
        $this->assertDatabaseHas('raw_material_movements', ['raw_material_id' => $ink->id, 'quantity' => 1, 'quantity_before' => 3, 'quantity_after' => 2]);
        $this->post(route('raw-materials.stock', $ink), ['type' => 'adjustment_out', 'quantity' => 3])->assertSessionHasErrors('quantity');
        $this->assertSame('2.000', $ink->fresh()->quantity);
    }

    public function test_ink_creation_requires_liters(): void
    {
        $data = ['name' => 'Magenta Ink', 'category' => 'Inks', 'quantity' => 2, 'minimum_stock' => .5, 'unit_cost' => 750];
        $this->post(route('raw-materials.store'), $data + ['unit' => 'ml'])->assertSessionHasErrors('unit');
        $this->post(route('raw-materials.store'), $data + ['unit' => 'liter'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('raw_materials', ['name' => 'Magenta Ink', 'unit' => 'liter', 'quantity' => 2]);
    }

    public function test_migration_converts_legacy_stock_cost_threshold_and_history_once(): void
    {
        $ink = RawMaterial::create(['name' => 'Black Ink', 'unit' => 'ml', 'quantity' => 2500, 'minimum_stock' => 500, 'unit_cost' => .75]);
        $movement = $ink->movements()->create(['type' => 'stock_in', 'quantity' => 2500, 'quantity_before' => 0, 'quantity_after' => 2500, 'unit_cost' => .75, 'stock_unit' => 'ml']);
        $migration = require database_path('migrations/2026_11_11_000003_convert_ink_stock_to_liters.php');
        $migration->up();
        $migration->up();
        $this->assertSame('liter', $ink->fresh()->unit);
        $this->assertSame('2.500', $ink->fresh()->quantity);
        $this->assertSame('0.500', $ink->fresh()->minimum_stock);
        $this->assertSame('750.00', $ink->fresh()->unit_cost);
        $this->assertSame('2.500', $movement->fresh()->quantity);
        $this->assertEquals(750, $movement->fresh()->unit_cost);
    }
}
