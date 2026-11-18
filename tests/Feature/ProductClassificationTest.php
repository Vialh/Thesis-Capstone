<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\InventoryValuation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductClassificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_and_services_have_distinct_inventory_and_transaction_behavior(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $this->post(route('products.store'), [
            'name' => 'Keychain', 'product_type' => 'product', 'stock' => 12, 'purchase_cost' => '10.00', 'price' => '25.00',
        ])->assertSessionHasNoErrors();
        $this->post(route('products.store'), [
            'name' => 'Document Formatting', 'product_type' => 'service', 'stock' => 50, 'purchase_cost' => '9.00', 'price' => '20.00',
        ])->assertSessionHasNoErrors()->assertRedirect(route('products.index', ['type' => 'service']));
        $product = Product::where('name', 'Keychain')->firstOrFail();
        $service = Product::where('name', 'Document Formatting')->firstOrFail();
        // Legacy stock on a classified service is ignored.
        $service->update(['stock' => 50, 'purchase_cost' => '9.00']);

        $this->get(route('products.index'))->assertOk()->assertSee('Keychain')->assertDontSee('Document Formatting');
        $this->get(route('products.index', ['type' => 'service']))->assertOk()->assertSee('Document Formatting')->assertDontSee('Keychain');
        $this->get(route('stock.in'))->assertOk()->assertDontSee('Document Formatting');
        $this->post(route('stock.in.store'), ['product_id' => $service->id, 'quantity' => 5])->assertSessionHasErrors('product_id');
        $this->assertSame('120.00', (string) app(InventoryValuation::class)->summary()['stock']);

        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [
                ['product_id' => $product->id, 'quantity' => 2], ['product_id' => $service->id, 'quantity' => 3],
            ],
        ])->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $this->assertSame(10, $product->fresh()->stock);
        $this->assertSame(50, $service->fresh()->stock);
        $this->assertSame(0, $service->stockMovements()->count());
        $this->assertSame('service', Sale::where('product_id', $service->id)->firstOrFail()->product_type);
        $service->update(['product_type' => 'product']);
        $this->get(route('reports.index', ['tab' => 'sales']))->assertOk()->assertSee('Services performed: 3');
    }
}
