<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesCheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_minimum_order_quantity_is_validated_before_checkout_and_payment(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Business Cards', 'price' => 5, 'stock' => 100]);
        $edit = route('products.update', $product);
        $fields = ['name' => $product->name, 'price' => '5.00'];
        $specifications = fn (string $value) => ['specifications' => [['label' => Product::MINIMUM_ORDER_SPECIFICATION, 'value' => $value]]];
        $this->put($edit, $fields + $specifications('2.5'))->assertSessionHasErrors('specifications.0.value');
        $this->put($edit, $fields + $specifications('10'))->assertSessionHasNoErrors();
        $order = fn (int $quantity) => [
            'customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => $quantity]],
        ];
        $this->post(route('sales.checkout'), $order(9))->assertSessionHasErrors('items');
        $this->post(route('sales.checkout'), $order(10))->assertSessionHasNoErrors();
        $this->put($edit, $fields + $specifications('20'))->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_photocopy_override_is_used_for_payment_and_sale_without_changing_default(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Photocopy - Black & White - A4', 'price' => 5, 'stock' => 20]);
        $this->post(route('sales.checkout'), [
            'customer_type' => 'reseller',
            'items' => [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => '2.50']],
        ])->assertRedirect(route('sales.payment'))->assertSessionHasNoErrors();
        $orderId = session('sales_order.order_id');
        $this->get(route('sales.payment'))->assertOk()
            ->assertViewHas('subtotal', '7.50')->assertViewHas('total', '6.37');
        $this->post(route('sales.complete'), ['order_id' => $orderId])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sales', ['product_id' => $product->id, 'quantity' => 3, 'total_price' => '6.37']);
        $this->assertSame('5.00', $product->fresh()->price);
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors();
        $this->get(route('sales.payment'))->assertViewHas('total', '5.00');
    }

    public function test_sale_price_override_is_rejected_for_other_products(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Mug', 'price' => 100, 'stock' => 10]);
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular',
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => '1.00']],
        ])->assertSessionHasErrors('items.0.unit_price');
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_invalid_photocopy_prices_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Photocopy - A4', 'price' => 5, 'stock' => 10]);
        foreach (['-1', '1.234', '1000000', 'invalid', ''] as $price) {
            $this->post(route('sales.checkout'), [
                'customer_type' => 'regular',
                'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => $price]],
            ])->assertSessionHasErrors('items.0.unit_price');
        }
    }

    public function test_cash_checkout_records_sale_without_cash_received(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'status' => 'active',
        ]);
        $product = Product::create([
            'name' => 'Photo Print',
            'price' => 100,
            'stock' => 8,
            'low_stock_threshold' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('sales.checkout'), [
                'customer_type' => 'reseller',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                ],
            ])
            ->assertRedirect(route('sales.payment'));

        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);

        $order = session('sales_order');
        $this->get(route('sales.payment'))
            ->assertOk()
            ->assertSee('Sale Summary')
            ->assertSee('Record Sale')
            ->assertSee('name="order_id" value="'.$order['order_id'].'"', false)
            ->assertDontSee('Cash received')
            ->assertDontSee('Change due')
            ->assertDontSee('name="amount_received"', false)
            ->assertSee('₱ 200.00')
            ->assertSee('₱ 30.00')
            ->assertSee('₱ 170.00');

        $this->post(route('sales.complete'), ['order_id' => $order['order_id']])
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('success', 'Sale recorded.');

        $this->assertDatabaseHas('sales', [
            'transaction_reference' => $order['order_id'],
            'product_id' => $product->id,
            'quantity' => 2,
            'total_price' => '170.00',
        ]);
        $this->assertSame(6, $product->fresh()->stock);
        $this->assertSame(1, Sale::count());
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => 2,
            'remarks' => 'Sold',
        ]);
        $this->get(route('stock.index'))->assertOk()->assertSee('Photo Print')->assertSee('STOCK OUT')->assertSee('Sold');
        $this->get(route('reports.index', ['movement' => 'out']))->assertOk()
            ->assertViewHas('movements', fn ($movements) => $movements->total() === 1)
            ->assertSee('Sold');

        // A retry can still have the original cart if the session was not cleared after the sale committed.
        $this->withSession(['sales_order' => $order])
            ->post(route('sales.complete'), ['order_id' => $order['order_id']])
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('success', 'This sale was already recorded.')
            ->assertSessionMissing('sales_order');
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_an_older_sale_summary_cannot_record_a_newer_order(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $this->withCookie(config('session.cookie'), session()->getId());
        $first = Product::create(['name' => 'Mug', 'price' => 50, 'stock' => 10]);
        $second = Product::create(['name' => 'Shirt', 'price' => 100, 'stock' => 10]);

        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $first->id, 'quantity' => 2]],
        ])->assertRedirect(route('sales.payment'));
        $firstOrderId = $this->get(route('sales.payment'))->assertOk()->viewData('orderId');

        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $second->id, 'quantity' => 5]],
        ])->assertRedirect(route('sales.payment'));
        $secondOrderId = session('sales_order.order_id');
        $this->assertNotSame($firstOrderId, $secondOrderId);

        $this->post(route('sales.complete'), ['order_id' => $firstOrderId])
            ->assertRedirect(route('sales.payment'))
            ->assertSessionHasErrors('order_id')
            ->assertSessionHas('sales_order.order_id', $secondOrderId);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertSame(10, $first->fresh()->stock);
        $this->assertSame(10, $second->fresh()->stock);

        $this->get(route('sales.payment'))->assertOk()->assertViewHas('orderId', $secondOrderId)
            ->assertSee('This sale summary is out of date. Review the current order before recording the sale.');
        $this->post(route('sales.complete'), ['order_id' => $secondOrderId])->assertRedirect(route('sales.index'));
        $this->assertDatabaseHas('sales', ['product_id' => $second->id, 'quantity' => 5]);
        $this->assertSame(5, $second->fresh()->stock);
    }

    public function test_a_summary_opened_before_order_ids_were_added_must_be_reviewed_again(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Mug', 'price' => 50, 'stock' => 10]);
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertRedirect(route('sales.payment'));
        $legacyOrder = session('sales_order');
        unset($legacyOrder['order_id']);

        $this->withSession(['sales_order' => $legacyOrder])->post(route('sales.complete'))
            ->assertRedirect(route('sales.payment'))->assertSessionHasErrors('order_id');
        $this->assertDatabaseCount('sales', 0);

        $review = $this->get(route('sales.payment'))->assertOk()->assertSee('Mug');
        $orderId = $review->viewData('orderId');
        $review->assertSessionHas('sales_order.order_id', $orderId);
        $this->post(route('sales.complete'), ['order_id' => $orderId])->assertRedirect(route('sales.index'));
        $this->assertDatabaseHas('sales', ['product_id' => $product->id, 'quantity' => 2]);
    }

    public function test_checkout_rejects_underpayment_without_recording_the_sale(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'status' => 'active',
        ]);
        $product = Product::create([
            'name' => 'Photo Print',
            'price' => 100,
            'stock' => 8,
            'low_stock_threshold' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('sales.checkout'), [
                'customer_type' => 'regular',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                ],
            ]);

        $this->from(route('sales.payment'))
            ->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => '199.99'])
            ->assertRedirect(route('sales.payment'))
            ->assertSessionHasErrors('amount_received');

        $this->assertSame(0, Sale::count());
        $this->assertSame(8, $product->fresh()->stock);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_checkout_rechecks_stock_before_recording_sale(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'status' => 'active',
        ]);
        $product = Product::create([
            'name' => 'Photo Print',
            'price' => 100,
            'stock' => 3,
            'low_stock_threshold' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('sales.checkout'), [
                'customer_type' => 'regular',
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 3],
                ],
            ])
            ->assertRedirect(route('sales.payment'));

        $product->decrement('stock');

        $this->from(route('sales.payment'))
            ->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => '300.00'])
            ->assertRedirect(route('sales.payment'))
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Sale::count());
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_reseller_discount_is_allocated_without_negative_sale_lines(): void
    {
        $user = User::factory()->create([
            'role' => 'employee',
            'status' => 'active',
        ]);
        $items = [];

        for ($index = 0; $index < 20; $index++) {
            $product = Product::create([
                'name' => 'Low-cost item '.$index,
                'price' => 0.01,
                'stock' => 1,
                'low_stock_threshold' => 0,
            ]);
            $items[] = ['product_id' => $product->id, 'quantity' => 1];
        }

        $this->actingAs($user)
            ->post(route('sales.checkout'), [
                'customer_type' => 'reseller',
                'items' => $items,
            ])
            ->assertRedirect(route('sales.payment'));

        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => '0.17'])
            ->assertRedirect(route('sales.index'));

        $this->assertSame(20, Sale::count());
        $this->assertSame(0, Sale::where('total_price', '<', 0)->count());
        $this->assertSame(0.17, (float) Sale::sum('total_price'));
    }
}
