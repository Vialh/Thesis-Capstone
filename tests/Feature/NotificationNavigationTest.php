<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_notification_opens_correct_item_even_after_rename(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $material = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $data = ['materials' => [['raw_material_id' => $material->id, 'quantity' => 1]], 'name' => 'Original Item', 'price' => 100, 'stock' => 20, 'low_stock_threshold' => 2];
        $this->actingAs($employee)->post('/products', $data)->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $activity = ProductActivity::firstOrFail();
        $this->assertSame($product->id, $activity->product_id);
        $this->put(route('products.update', $product), array_replace($data, ['name' => 'Renamed Item']))->assertSessionHasNoErrors();
        $this->assertSame($product->id, ProductActivity::latest('id')->firstOrFail()->product_id);

        $url = route('admin.product-activities.open', $activity);
        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('href="'.$url.'"', false);
        $this->get($url)->assertRedirect(route('products.edit', $product));
        $this->get(route('products.edit', $product))->assertOk()->assertSee('Renamed Item');
        $this->actingAs($employee)->get($url)->assertForbidden();

        $product->delete();
        $this->actingAs($admin)->get($url)->assertRedirect(route('admin.dashboard'))->assertSessionHas('notification_notice');
        $this->get('/admin/dashboard')->assertSee('no longer available');
    }

    public function test_material_changes_link_to_the_changed_material(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($employee)->post('/raw-materials', ['name' => 'Paper', 'unit' => 'ream', 'quantity' => 10, 'minimum_stock' => 2, 'unit_cost' => 50])->assertSessionHasNoErrors();
        $material = RawMaterial::firstOrFail();
        $this->post(route('raw-materials.stock', $material), ['type' => 'stock_in', 'quantity' => 1])->assertSessionHasNoErrors();
        $activity = ProductActivity::latest('id')->firstOrFail();
        $this->assertSame($material->id, $activity->raw_material_id);
        $this->actingAs($admin)->get(route('admin.product-activities.open', $activity))->assertRedirect(route('raw-materials.edit', $material));
        $material->update(['archived_at' => now()]);
        $this->get(route('admin.product-activities.open', $activity))->assertRedirect(route('admin.dashboard'))->assertSessionHas('notification_notice');
    }

    public function test_unlinked_legacy_notification_has_a_clear_fallback(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $activity = ProductActivity::create(['actor_name' => 'Employee', 'action' => 'updated', 'product_name' => 'Unknown Item', 'message' => 'Changed an item.']);
        $this->actingAs($admin)->get(route('admin.product-activities.open', $activity))->assertRedirect(route('admin.dashboard'))->assertSessionHas('notification_notice');
    }
}
