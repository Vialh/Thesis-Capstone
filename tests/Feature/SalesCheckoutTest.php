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

        $this->get(route('sales.payment'))
            ->assertOk()
            ->assertSee('Sale Summary')
            ->assertSee('Record Sale')
            ->assertDontSee('Cash received')
            ->assertDontSee('Change due')
            ->assertDontSee('name="amount_received"', false)
            ->assertSee('₱ 200.00')
            ->assertSee('₱ 30.00')
            ->assertSee('₱ 170.00');

        $this->post(route('sales.complete'))
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('success', 'Sale recorded.');

        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'quantity' => 2,
            'total_price' => '170.00',
        ]);
        $this->assertSame(6, $product->fresh()->stock);
        $this->assertSame(1, Sale::count());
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
            ->post(route('sales.complete'), ['amount_received' => '199.99'])
            ->assertRedirect(route('sales.payment'))
            ->assertSessionHasErrors('amount_received');

        $this->assertSame(0, Sale::count());
        $this->assertSame(8, $product->fresh()->stock);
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
            ->post(route('sales.complete'), ['amount_received' => '300.00'])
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

        $this->post(route('sales.complete'), ['amount_received' => '0.17'])
            ->assertRedirect(route('sales.index'));

        $this->assertSame(20, Sale::count());
        $this->assertSame(0, Sale::where('total_price', '<', 0)->count());
        $this->assertSame(0.17, (float) Sale::sum('total_price'));
    }
}
