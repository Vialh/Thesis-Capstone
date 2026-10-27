<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceUsabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_edit_retains_the_correct_product_and_submitted_values(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $product = Product::create(['name' => 'Original', 'price' => 20, 'stock' => 5, 'low_stock_threshold' => 2]);
        $this->actingAs($admin)->from('/products')->put(route('products.update', $product), [
            'name' => 'Changed name', 'price' => -5, 'stock' => 3, 'low_stock_threshold' => 2,
            '_product_form' => 'create', '_product_id' => 999,
        ])->assertRedirect('/products')->assertSessionHasErrors('price')
            ->assertSessionHasInput('_product_form', 'edit')
            ->assertSessionHasInput('_product_id', $product->id)
            ->assertSessionHasInput('name', 'Changed name');
        $this->assertSame('Original', $product->fresh()->name);
    }

    public function test_account_status_is_saved_and_archive_state_stays_consistent(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $data = ['first_name' => 'Jamie', 'last_name' => 'Employee', 'email' => $employee->email, 'status' => 'inactive'];
        $this->actingAs($admin)->put(route('admin.accounts.update', $employee), $data)->assertSessionHasNoErrors();
        $this->assertSame('inactive', $employee->fresh()->status);
        $this->assertNotNull($employee->fresh()->archived_at);
        $this->put(route('admin.accounts.update', $employee), array_replace($data, ['status' => 'active']))->assertSessionHasNoErrors();
        $this->assertSame('active', $employee->fresh()->status);
        $this->assertNull($employee->fresh()->archived_at);
    }

    public function test_opening_one_notification_does_not_mark_the_others_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $otherAdmin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $product = Product::create(['name' => 'Flyer', 'price' => 20, 'stock' => 5, 'low_stock_threshold' => 2]);
        $first = ProductActivity::create(['actor_name' => 'Employee', 'product_name' => 'Flyer', 'action' => 'updated', 'message' => 'Changed price', 'product_id' => $product->id]);
        ProductActivity::create(['actor_name' => 'Employee', 'product_name' => 'Flyer', 'action' => 'updated', 'message' => 'Changed stock', 'product_id' => $product->id]);
        $this->actingAs($admin)->get('/dashboard')->assertViewHas('unreadProductActivityCount', 2);
        $this->get(route('admin.product-activities.open', $first))->assertRedirect(route('products.edit', $product));
        $this->get('/dashboard')->assertViewHas('unreadProductActivityCount', 1);
        $this->actingAs($otherAdmin)->get('/dashboard')->assertViewHas('unreadProductActivityCount', 2);
        $this->actingAs($admin)->post(route('admin.product-activities.read'))->assertRedirect(route('admin.dashboard'));
        $this->get('/dashboard')->assertViewHas('unreadProductActivityCount', 0);
    }

    public function test_material_history_shows_recorded_quantities_and_notes(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $material = RawMaterial::create(['name' => 'Ink', 'unit' => 'liter', 'quantity' => 2, 'minimum_stock' => 1, 'unit_cost' => 100]);
        $this->actingAs($employee)->post(route('raw-materials.stock', $material), ['type' => 'stock_in', 'quantity' => '1.250', 'notes' => 'Supplier delivery'])->assertSessionHasNoErrors();
        $this->get(route('raw-materials.history', $material))->assertOk()->assertSee('Ink')->assertSee('Supplier delivery')->assertSee('1.25 liter')->assertSee('3.25')->assertDontSee('1.250 liter');
        $this->get('/dashboard')->assertSee('Sale Entries (This Month)')->assertDontSee('Total Orders');
    }
}
