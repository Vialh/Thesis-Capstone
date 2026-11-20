<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\RawMaterial;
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
        $this->assertSame(1, substr_count($response->getContent(), 'data-dashboard-clock'));
        $response->assertSee('1');
        $response->assertSee('₱ 1,000.00');
    }

    public function test_admin_dashboard_notifies_about_employee_product_changes(): void
    {
        $employee = User::factory()->create([
            'name' => 'Jamie Employee',
            'role' => 'employee',
            'status' => 'active',
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $material = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $createResponse = $this->actingAs($employee)->post('/products', [
            'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]],
            'name' => 'Sample Product',
            'description' => 'Sample description',
            'price' => 12.50,
            'stock' => 10,
            'low_stock_threshold' => 5,
            'category_id' => null,
        ]);

        $createResponse->assertRedirect('/products');
        $product = Product::where('name', 'Sample Product')->firstOrFail();

        $updateResponse = $this->actingAs($employee)->put('/products/'.$product->id, [
            'materials' => [['raw_material_id' => $material->id, 'quantity' => 2]],
            'name' => 'Sample Product',
            'description' => 'Sample description',
            'price' => 17.75,
            'stock' => 7,
            'low_stock_threshold' => 5,
            'category_id' => null,
        ]);

        $updateResponse->assertRedirect('/products');
        $this->assertDatabaseCount('product_activities', 2);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Recent item activity');
        $response->assertSee('Jamie Employee');
        $response->assertSee('price changed from ₱12.50 to ₱17.75');
        $response->assertSee('raw materials updated');
        $response->assertSee('class="notification-count">2</span>', false);
        $this->assertSame('Sample Product', ProductActivity::latest()->firstOrFail()->product_name);
        foreach (['/products', '/raw-materials', '/sales', '/reports', '/admin/accounts', '/admin/manage', '/admin/backlogs'] as $path) {
            $page = $this->get($path)->assertOk();
            $page->assertSee('workspace-header-actions')->assertSee('Recent item activity')
                ->assertSee('class="notification-count">2</span>', false);
            $this->assertSame(1, substr_count($page->getContent(), 'id="notificationMenu"'));
            $this->assertSame(1, substr_count($page->getContent(), 'data-dashboard-clock'));
            $page->assertSee('data-time-zone="Asia/Manila"', false);
        }


        $this->postJson(route('admin.product-activities.read'))->assertNoContent();
        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'product_activity_last_seen_id' => ProductActivity::max('id'),
        ]);
        $this->get('/admin/dashboard')->assertDontSee('class="notification-count"', false);

        ProductActivity::create([
            'actor_id' => $employee->id,
            'actor_name' => $employee->name,
            'action' => 'created',
            'product_name' => 'Another Product',
            'message' => 'Jamie Employee created Another Product.',
        ]);
        $this->get('/admin/dashboard')->assertSee('class="notification-count">1</span>', false);

        $employeeDashboard = $this->actingAs($employee)->get('/employee/dashboard');
        $employeeDashboard->assertDontSee('Recent item activity');
    }
}
