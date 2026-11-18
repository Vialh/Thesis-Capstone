<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSpecificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_optional_specifications_survive_checkout_and_later_catalog_edits(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $paper = RawMaterial::create(['name' => 'Long paper', 'quantity' => 100, 'unit' => 'sheet', 'unit_cost' => 1]);
        $fields = [
            'name' => 'Photocopy', 'description' => 'Double-sided on request', 'price' => 5,
            'materials' => [['raw_material_id' => $paper->id, 'quantity' => 1]],
        ];
        $specifications = [
            ['label' => 'Paper Size', 'value' => 'Long'],
            ['label' => 'Print Type', 'value' => 'Black and White'],
        ];
        $this->post(route('products.store'), $fields + ['specifications' => $specifications])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->assertSame($specifications, $product->specifications);
        $this->get(route('products.index'))->assertOk()->assertSee('Black and White');
        $this->get(route('products.edit', $product))->assertOk()->assertSee('value="Black and White"', false);

        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 10]],
        ])->assertSessionHasNoErrors();
        $this->get(route('sales.payment'))->assertOk()->assertSee('Black and White');
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $sale = Sale::firstOrFail();
        $this->assertSame($specifications, $sale->product_specifications);
        $this->assertSame('Double-sided on request', $sale->product_description);
        $this->assertSame(10, $sale->quantity);

        $this->put(route('products.update', $product), $fields + ['specifications_present' => '1'])->assertSessionHasNoErrors();
        $this->assertNull($product->fresh()->specifications);
        $this->get(route('reports.index', ['tab' => 'sales']))->assertOk()->assertSee('Black and White');
        $this->get(route('reports.print'))->assertOk()->assertSee('Black and White');
        $this->get(route('admin.backlogs.index'))->assertOk()->assertSee('Double-sided on request')->assertSee('Black and White');
    }

    public function test_specifications_require_a_label_and_value_and_are_snapshotted_on_purchase_orders(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $product = Product::create(['name' => 'Ready-made frame', 'price' => 100]);
        $fields = ['name' => $product->name, 'price' => 100];
        $edit = route('products.update', $product);
        $this->put($edit, $fields + ['specifications' => [['label' => 'Variant']]])
            ->assertSessionHasErrors('specifications.0.value');
        $this->put($edit, $fields + ['specifications' => [
            ['label' => 'Variant', 'value' => 'Small'], ['label' => 'variant', 'value' => 'Large'],
        ]])->assertSessionHasErrors('specifications.1.label');
        $this->put($edit, $fields + ['specifications' => [['label' => 'Variant', 'value' => 'Small']]])
            ->assertSessionHasNoErrors();
        $this->post(route('purchase-orders.store'), [
            'order_date' => '2026-11-18', 'expected_delivery_date' => '2026-11-21', 'supplier' => 'Print Supply',
            'inventory_item' => 'product:'.$product->id, 'quantity_ordered' => 2, 'unit_cost' => 20,
        ])->assertSessionHasNoErrors();
        $order = PurchaseOrder::firstOrFail();
        $this->assertSame([['label' => 'Variant', 'value' => 'Small']], $order->product_specifications);
        $this->get(route('purchase-orders.print', $order))->assertOk()->assertSee('Small');
    }
}
