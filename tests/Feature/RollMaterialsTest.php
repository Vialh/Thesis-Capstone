<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RollMaterialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
    }

    private function roll(): RawMaterial
    {
        return RawMaterial::create(['name' => 'Standard Tarpaulin', 'unit' => 'meter', 'quantity' => 50, 'minimum_stock' => 5, 'roll_width_ft' => 6]);
    }

    private function data(RawMaterial $roll, float $width, float $height, float $allowance = 0): array
    {
        return ['name' => "Tarpaulin $width x $height", 'price' => 100, 'materials' => [
            ['raw_material_id' => $roll->id, 'mode' => 'size', 'print_width_ft' => $width, 'print_height_ft' => $height, 'allowance_cm' => $allowance, 'quantity' => 0.001],
        ]];
    }

    public function test_one_roll_supplies_multiple_sizes_with_server_calculated_consumption(): void
    {
        $roll = $this->roll();
        $this->post('/products', $this->data($roll, 3, 4, 2))->assertSessionHasNoErrors();
        $this->post('/products', $this->data($roll, 4, 6))->assertSessionHasNoErrors();
        $products = Product::orderBy('id')->get();
        $this->assertDatabaseHas('product_raw_material', ['product_id' => $products[0]->id, 'raw_material_id' => $roll->id, 'quantity_per_unit' => 0.935, 'print_width_ft' => 3, 'print_height_ft' => 4, 'allowance_cm' => 2]);
        $this->assertDatabaseHas('product_raw_material', ['product_id' => $products[1]->id, 'raw_material_id' => $roll->id, 'quantity_per_unit' => 1.220]);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [
            ['product_id' => $products[0]->id, 'quantity' => 2], ['product_id' => $products[1]->id, 'quantity' => 1],
        ]])->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 300])->assertSessionHasNoErrors();
        $this->assertSame('46.910', $roll->fresh()->quantity);
        $this->assertDatabaseCount('raw_materials', 1);
        $this->assertDatabaseCount('raw_material_movements', 1);
    }

    public function test_print_must_fit_roll_and_dimensions_must_be_complete(): void
    {
        $roll = $this->roll();
        $this->post('/products', $this->data($roll, 7, 8))->assertSessionHasErrors('materials.0.print_width_ft');
        $data = $this->data($roll, 3, 4);
        unset($data['materials'][0]['print_height_ft']);
        $this->post('/products', $data)->assertSessionHasErrors('materials.0.print_width_ft');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_regular_materials_cannot_use_roll_calculation_and_fixed_quantity_is_required(): void
    {
        $paper = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 50]);
        $this->post('/products', $this->data($paper, 3, 4))->assertSessionHasErrors('materials.0.raw_material_id');
        $this->post('/products', ['name' => 'Paper Print', 'price' => 5, 'materials' => [['raw_material_id' => $paper->id]]])->assertSessionHasErrors('materials.0.quantity');
    }

    public function test_roll_creation_requires_meter_units_and_linked_width_cannot_change(): void
    {
        $data = ['name' => 'Tarpaulin', 'unit' => 'roll', 'quantity' => 50, 'minimum_stock' => 5, 'unit_cost' => 10, 'roll_width_ft' => 6];
        $this->post('/raw-materials', $data)->assertSessionHasErrors('unit');
        $data['unit'] = 'meter';
        $this->post('/raw-materials', $data)->assertSessionHasNoErrors();
        $roll = RawMaterial::firstOrFail();
        $this->post('/products', $this->data($roll, 3, 4))->assertSessionHasNoErrors();
        $data['roll_width_ft'] = 4;
        $this->put(route('raw-materials.update', $roll), $data)->assertSessionHasErrors('roll_width_ft');
        $this->assertSame('6.000', $roll->fresh()->roll_width_ft);
    }

    public function test_stocked_tarpaulin_with_legacy_meter_unit_can_save_its_first_width(): void
    {
        $roll = RawMaterial::create([
            'name' => '10 oz tarpaulin', 'category' => 'Banners & Flexible Signage',
            'unit' => 'Meter', 'quantity' => 260, 'unit_cost' => 2.50,
        ]);
        $product = Product::create(['name' => 'Existing print', 'price' => 100]);
        $product->rawMaterials()->attach($roll, ['quantity_per_unit' => 1.5]);

        $this->get(route('raw-materials.edit', $roll))->assertOk()
            ->assertSee('value="roll" selected', false)->assertSee('Roll Width (feet)');

        $this->put(route('raw-materials.update', $roll), [
            'name' => $roll->name, 'category' => $roll->category, 'unit' => 'Meter',
            'minimum_stock' => 0, 'unit_cost' => 2.50, 'roll_width_ft' => 6,
        ])->assertSessionHasNoErrors();

        $this->assertSame('6.000', $roll->fresh()->roll_width_ft);
        $this->assertSame('260.000', $roll->fresh()->quantity);
        $this->assertSame(1.5, (float) $product->rawMaterials()->firstOrFail()->pivot->quantity_per_unit);
        $this->post('/products', $this->data($roll->fresh(), 3, 4))->assertSessionHasNoErrors();
    }

    public function test_edit_recalculates_and_preserves_dimensions(): void
    {
        $roll = $this->roll();
        $this->post('/products', $this->data($roll, 3, 4))->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->put(route('products.update', $product), $this->data($roll, 4, 6, 5))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_raw_material', ['product_id' => $product->id, 'quantity_per_unit' => 1.270, 'print_width_ft' => 4, 'print_height_ft' => 6, 'allowance_cm' => 5]);
        $this->get(route('products.edit', $product))->assertOk()->assertSee('Calculate from print size')->assertSee('6 ft-wide roll');
    }
}
