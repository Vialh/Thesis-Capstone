<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductArchivingTest extends TestCase
{
    use RefreshDatabase;

    public function test_archiving_hides_a_product_from_sales_but_keeps_its_sale_totals(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);
        $product = Product::create([
            'name' => 'Archived Flyer',
            'price' => 25,
            'stock' => 10,
            'low_stock_threshold' => 2,
        ]);
        Sale::create([
            'product_id' => $product->id,
            'quantity' => 2,
            'total_price' => 50,
            'sold_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch(route('products.archive', $product))
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertNotNull($product->archived_at);
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        $this->get(route('sales.index'))
            ->assertOk()
            ->assertDontSee('Archived Flyer');

        $this->post(route('sales.checkout'), [
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
            'customer_type' => 'regular',
        ])->assertSessionHasErrors('items.0.product_id');

        $this->assertDatabaseHas('sales', [
            'product_id' => $product->id,
            'quantity' => 2,
            'total_price' => 50,
        ]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('totalSalesThisMonth', 50.0)
            ->assertViewHas('totalOrdersThisMonth', 1);

        $this->get(route('products.archived'))
            ->assertOk()
            ->assertSee('Archived Flyer');
    }

    public function test_archive_and_restore_record_who_changed_the_product_in_shop_changes(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $product = Product::create(['name' => 'Audit Flyer', 'price' => 25]);

        $this->actingAs($employee)->patch(route('products.archive', $product))->assertRedirect(route('products.index'));
        $this->patch(route('products.archive', $product))->assertRedirect(route('products.index'));
        $this->actingAs($admin)->patch(route('products.restore', $product))->assertRedirect(route('products.archived'));
        $this->patch(route('products.restore', $product))->assertRedirect(route('products.archived'));

        $this->assertDatabaseCount('admin_audit_logs', 2);
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'product_archived', 'user_id' => $employee->id, 'subject' => $product->name,
        ]);
        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'product_restored', 'user_id' => $admin->id, 'subject' => $product->name,
        ]);
        $this->get(route('admin.backlogs.index', ['tab' => 'changes', 'search' => $product->name]))
            ->assertOk()->assertSee($employee->email)->assertSee($admin->email)
            ->assertSee('Archived product Audit Flyer.')->assertSee('Restored product Audit Flyer.');
    }

    public function test_product_delete_route_is_not_available(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);
        $product = Product::create([
            'name' => 'Permanent Record',
            'price' => 10,
            'stock' => 1,
            'low_stock_threshold' => 1,
        ]);

        $this->actingAs($admin)
            ->delete(route('products.index').'/'.$product->id)
            ->assertMethodNotAllowed();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }
}
