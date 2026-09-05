<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_selling_a_product_reduces_stock(): void
    {
        $product = Product::create([
            'name' => 'Candle Set',
            'description' => 'Aroma candle pack',
            'price' => 150.00,
            'stock' => 10,
            'low_stock_threshold' => 5,
        ]);

        Sale::create([
            'product_id' => $product->id,
            'quantity' => 3,
            'total_price' => 450.00,
            'sold_at' => now(),
        ]);

        $this->assertSame(7, $product->fresh()->stock);
        $this->assertDatabaseHas('sales', ['product_id' => $product->id, 'quantity' => 3]);
    }

    public function test_dashboard_uses_live_product_and_sale_data(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $product = Product::create([
            'name' => 'Beauty Kit',
            'description' => 'Complete beauty set',
            'price' => 500.00,
            'stock' => 12,
            'low_stock_threshold' => 4,
        ]);

        Sale::create([
            'product_id' => $product->id,
            'quantity' => 2,
            'total_price' => 1000.00,
            'sold_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('1');
        $response->assertSee('₱ 1,000.00');
    }
}
