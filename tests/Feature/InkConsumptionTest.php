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

    private function material(string $name, string $unit, float $quantity): RawMaterial
    {
        return RawMaterial::create(compact('name', 'unit', 'quantity'));
    }

    private function product(string $name, array $materials): Product
    {
        $this->post('/products', ['name' => $name, 'price' => 10, 'materials' => $materials])->assertSessionHasNoErrors();

        return Product::where('name', $name)->firstOrFail();
    }

    public function test_mixed_print_order_deducts_shared_inks_paper_and_roll_and_records_correct_history(): void
    {
        $black = $this->material('Black Ink', 'ml', 10);
        $cyan = $this->material('Cyan Ink', 'ml', 5);
        $paper = $this->material('Bond Paper', 'sheet', 100);
        $photo = $this->material('Photo Paper', 'sheet', 20);
        $roll = $this->material('Tarpaulin', 'meter', 10);
        $roll->update(['roll_width_ft' => 6]);
        $xerox = $this->product('Xerox', [['raw_material_id' => $paper->id, 'quantity' => 1], ['raw_material_id' => $black->id, 'quantity' => 0.012]]);
        $document = $this->product('Document Print', [['raw_material_id' => $paper->id, 'quantity' => 1], ['raw_material_id' => $black->id, 'quantity' => 0.025], ['raw_material_id' => $cyan->id, 'quantity' => 0.010]]);
        $picture = $this->product('Photo Print', [['raw_material_id' => $photo->id, 'quantity' => 1], ['raw_material_id' => $black->id, 'quantity' => 0.1], ['raw_material_id' => $cyan->id, 'quantity' => 0.2]]);
        $tarpaulin = $this->product('Tarpaulin Print', [['raw_material_id' => $roll->id, 'mode' => 'size', 'print_width_ft' => 3, 'print_height_ft' => 4], ['raw_material_id' => $black->id, 'quantity' => 0.3], ['raw_material_id' => $cyan->id, 'quantity' => 0.4]]);
        $items = [['product_id' => $xerox->id, 'quantity' => 3], ['product_id' => $document->id, 'quantity' => 2], ['product_id' => $picture->id, 'quantity' => 1], ['product_id' => $tarpaulin->id, 'quantity' => 1]];
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => $items])->assertSessionHasNoErrors();
        $this->assertSame('10.000', $black->fresh()->quantity);
        $this->get(route('sales.payment'))->assertOk();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 70])->assertSessionHasNoErrors();
        $this->assertSame('9.514', $black->fresh()->quantity);
        $this->assertSame('4.380', $cyan->fresh()->quantity);
        $this->assertSame('95.000', $paper->fresh()->quantity);
        $this->assertSame('19.000', $photo->fresh()->quantity);
        $this->assertSame('9.085', $roll->fresh()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 5);
        $cyanNotes = $cyan->movements()->firstOrFail()->notes;
        $this->assertStringNotContainsString('Xerox', $cyanNotes);
        $this->assertStringContainsString('Document Print', $cyanNotes);
        $this->assertStringNotContainsString('Tarpaulin Print', $paper->movements()->firstOrFail()->notes);
        $this->assertDatabaseCount('sales', 4);
    }

    public function test_insufficient_shared_ink_blocks_the_order_without_consuming_any_material(): void
    {
        $ink = $this->material('Ink', 'ml', 0.1);
        $first = $this->product('Print A', [['raw_material_id' => $ink->id, 'quantity' => 0.06]]);
        $second = $this->product('Print B', [['raw_material_id' => $ink->id, 'quantity' => 0.06]]);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $first->id, 'quantity' => 1], ['product_id' => $second->id, 'quantity' => 1]]])->assertSessionHasErrors('items');
        $this->assertSame('0.100', $ink->fresh()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 0);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_changed_ink_usage_requires_checkout_again_before_any_deduction(): void
    {
        $ink = $this->material('Ink', 'ml', 1);
        $print = $this->product('Print', [['raw_material_id' => $ink->id, 'quantity' => 0.05]]);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $print->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $this->get(route('sales.payment'))->assertOk();
        $print->rawMaterials()->updateExistingPivot($ink->id, ['quantity_per_unit' => 0.1]);
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 10])->assertSessionHasErrors('items');
        $this->assertSame('1.000', $ink->fresh()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 0);
        $this->assertDatabaseCount('sales', 0);
        $this->get(route('sales.payment'))->assertRedirect(route('sales.index'))->assertSessionHas('error')->assertSessionMissing('sales_order');
    }

    public function test_small_ink_quantities_deduct_exactly_without_negative_stock(): void
    {
        $ink = $this->material('Ink', 'ml', 0.003);
        $print = $this->product('Print', [['raw_material_id' => $ink->id, 'quantity' => 0.001]]);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $print->id, 'quantity' => 3]]])->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 30])->assertSessionHasNoErrors();
        $this->assertSame('0.000', $ink->fresh()->quantity);
        $this->assertSame(0, $print->fresh()->availableQuantity());
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $print->id, 'quantity' => 1]]])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('raw_material_movements', 1);
    }
}
