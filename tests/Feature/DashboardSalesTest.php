<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardSalesTest extends TestCase
{
    use RefreshDatabase;

    public function test_completed_checkout_updates_both_dashboards(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(10)->setTime(12, 0));
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $product = Product::create(['name' => 'Photo Print', 'price' => 100, 'stock' => 20, 'low_stock_threshold' => 2]);
        Product::create(['name' => 'Unsold Product', 'price' => 50, 'stock' => 20, 'low_stock_threshold' => 2]);

        $this->actingAs($user)->post(route('sales.checkout'), [
            'customer_type' => 'reseller',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertRedirect(route('sales.payment'));
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 200])->assertSessionHasNoErrors();

        foreach (['/admin/dashboard', '/employee/dashboard'] as $url) {
            $this->get($url)->assertOk()
                ->assertViewHas('totalSalesThisMonth', 170)
                ->assertViewHas('topProductLabels', ['Photo Print'])
                ->assertViewHas('topProductData', [2])
                ->assertViewHas('salesChartData', fn ($data) => $data[10] === 170.0 && $data[0] === 0.0)
                ->assertViewHas('recentSales', fn ($sales) => $sales->count() === 1 && $sales->first()->product_id === $product->id)
                ->assertSee('Photo Print')->assertSee('₱ 170.00')->assertSee('Paid');
        }
    }

    public function test_reporting_period_filters_charts_and_preserves_archived_product_sales(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(10));
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $product = Product::create(['name' => 'Archived Print', 'price' => 100, 'stock' => 20, 'low_stock_threshold' => 2, 'archived_at' => now()]);
        Sale::create(['product_id' => $product->id, 'quantity' => 3, 'total_price' => 300, 'sold_at' => now()->startOfMonth()->subDay()]);

        $this->actingAs($user)->get('/admin/dashboard?period=last_month')->assertOk()
            ->assertViewHas('topProductLabels', ['Archived Print'])
            ->assertViewHas('topProductData', [3])
            ->assertViewHas('salesChartData', fn ($data) => array_sum($data) === 300.0)
            ->assertViewHas('totalSalesThisMonth', 0);
        $this->get('/admin/dashboard')->assertOk()
            ->assertViewHas('topProductLabels', [])
            ->assertSee('No completed sales in this period.')
            ->assertSee('No products sold in this period.');
    }
}
