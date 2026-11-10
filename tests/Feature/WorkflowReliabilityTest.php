<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowReliabilityTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): User
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($user);

        return $user;
    }

    public function test_archiving_an_already_signed_in_account_blocks_its_next_request(): void
    {
        $user = $this->employee();
        $this->get('/sales')->assertOk();
        $user->update(['status' => 'inactive', 'archived_at' => now()]);
        $this->post('/products', ['name' => 'Unauthorized item'])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_direct_product_links_open_the_existing_edit_or_archived_page(): void
    {
        $this->employee();
        $product = Product::create(['name' => 'Print', 'price' => 10]);
        $this->get(route('products.show', $product))->assertRedirect(route('products.edit', $product));
        $product->update(['archived_at' => now()]);
        $this->get(route('products.show', $product))->assertRedirect(route('products.archived'));
    }

    public function test_material_products_cannot_use_legacy_stock_adjustments(): void
    {
        $this->employee();
        $paper = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $product = Product::create(['name' => 'Material Print', 'price' => 10, 'stock' => 0]);
        $product->rawMaterials()->attach($paper, ['quantity_per_unit' => 1]);
        $this->get('/stock/in')->assertOk()->assertDontSee('Material Print');
        $this->post(route('stock.in.store'), ['product_id' => $product->id, 'quantity' => 5])->assertSessionHasErrors('product_id');
        $this->post(route('stock.out.store'), ['product_id' => $product->id, 'quantity' => 5])->assertSessionHasErrors('product_id');
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertSame('100.000', $paper->fresh()->quantity);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_legacy_stock_adjustments_record_history_and_reject_underflow_or_overflow(): void
    {
        $this->employee();
        $product = Product::create(['name' => 'Legacy Print', 'price' => 10, 'stock' => 5]);
        $this->post(route('stock.in.store'), ['product_id' => $product->id, 'quantity' => 2])->assertSessionHasNoErrors();
        $this->assertSame(7, $product->fresh()->stock);
        $this->post(route('stock.out.store'), ['product_id' => $product->id, 'quantity' => 8])->assertSessionHasErrors('quantity');
        $this->post(route('stock.in.store'), ['product_id' => $product->id, 'quantity' => 2147483647])->assertSessionHasErrors('quantity');
        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseHas('product_activities', ['product_id' => $product->id, 'action' => 'stock_in']);
    }

    public function test_price_changes_after_checkout_cannot_silently_change_the_payment(): void
    {
        $this->employee();
        $product = Product::create(['name' => 'Print', 'price' => 10, 'stock' => 5]);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 2]]])->assertSessionHasNoErrors();
        $product->update(['price' => 12]);
        $this->from(route('sales.payment'))->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 30])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(5, $product->fresh()->stock);
        $this->get(route('sales.payment'))->assertRedirect(route('sales.index'))->assertSessionHas('error')->assertSessionMissing('sales_order');
    }

    public function test_zero_price_products_can_complete_payment_with_zero_cash(): void
    {
        $this->employee();
        $product = Product::create(['name' => 'Complimentary print', 'price' => 0, 'stock' => 5]);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 0])->assertSessionHasNoErrors()->assertRedirect(route('sales.index'));
        $this->assertDatabaseHas('sales', ['product_id' => $product->id, 'total_price' => 0]);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_invalid_product_prices_are_rejected_before_the_database_write(): void
    {
        $this->employee();
        $product = Product::create(['name' => 'Print', 'price' => 10, 'stock' => 5]);
        foreach ([100000000, '10.999'] as $price) {
            $this->put(route('products.update', $product), ['name' => 'Print', 'price' => $price])->assertSessionHasErrors('price');
        }
        $this->assertSame('10.00', $product->fresh()->price);
    }
}
