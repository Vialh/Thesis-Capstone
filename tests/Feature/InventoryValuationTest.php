<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryValuationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valuation_uses_purchase_cost_and_counts_shared_materials_once(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $material = RawMaterial::create(['name' => 'Paper', 'unit' => 'ream', 'quantity' => '2.125', 'unit_cost' => '40.20']);
        RawMaterial::create(['name' => 'Archived paper', 'unit' => 'ream', 'quantity' => 20, 'unit_cost' => 50, 'archived_at' => now()]);
        for ($i = 1; $i <= 2; $i++) {
            Product::create(['name' => "Print {$i}", 'price' => 500, 'stock' => 25, 'purchase_cost' => 80])
                ->rawMaterials()->attach($material, ['quantity_per_unit' => 1]);
        }
        $product = Product::create(['name' => 'Stocked product', 'price' => 500, 'stock' => 3]);
        $this->put(route('products.update', $product), ['name' => $product->name, 'price' => 500, 'purchase_cost' => '2.50'])
            ->assertSessionHasNoErrors();
        $unknownCost = Product::create(['name' => 'Unknown cost', 'price' => 999, 'stock' => 1]);

        $this->put(route('raw-materials.valuation.update'), ['planning_value' => '95', 'ceiling_value' => '100.00'])
            ->assertRedirect(route('raw-materials.index'));
        $this->get(route('raw-materials.index', ['search' => 'missing']))
            ->assertOk()
            ->assertSee('₱ 95.00')
            ->assertSee('₱ 92.93')
            ->assertSee('₱ 7.07')
            ->assertSee('Approaching ceiling')
            ->assertSee('1 stocked product is missing a purchase cost')
            ->assertSee('Edit Unknown cost')
            ->assertSee(route('products.edit', $unknownCost).'#purchase_cost')
            ->assertDontSee(route('products.edit', $product).'#purchase_cost');
        $this->get(route('products.edit', $unknownCost))->assertOk()->assertSee('id="purchase_cost"', false);

        $this->put(route('raw-materials.valuation.update'), ['ceiling_value' => '90.00'])->assertSessionHasNoErrors();
        $this->get(route('raw-materials.index'))
            ->assertOk()->assertSee('Amount Over Ceiling')->assertSee('₱ 2.93')->assertSee('Stock value exceeds the ceiling.');
    }

    public function test_only_administrators_can_configure_inventory_values(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $this->put(route('raw-materials.valuation.update'), ['ceiling_value' => 100])->assertForbidden();
        $this->get(route('raw-materials.index'))->assertOk()
            ->assertSee('Inventory Value Summary')->assertDontSee('Edit planning and ceiling values');
    }
}
