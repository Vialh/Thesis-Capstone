<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackgroundRefreshTest extends TestCase
{
    use RefreshDatabase;

    public function test_background_reads_reflect_other_devices_without_changing_the_order(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $material = RawMaterial::create(['name' => 'Shared paper', 'unit' => 'sheet', 'quantity' => 20, 'minimum_stock' => 5]);
        $product = Product::create(['name' => 'Shared print', 'price' => 10, 'stock' => 0]);
        $product->rawMaterials()->attach($material, ['quantity_per_unit' => 2]);
        $order = ['items' => [['product_id' => $product->id, 'quantity' => 3]], 'customer_type' => 'regular'];
        $url = route('sales.products', ['ids' => [$product->id]]);
        $this->actingAs($user)->withSession(['sales_order' => $order])->getJson($url)
            ->assertOk()->assertJsonPath('products.0.stock', 10)->assertSessionHas('sales_order', $order);
        $material->update(['quantity' => 4]);
        $product->update(['price' => 15]);
        $this->getJson($url)->assertOk()->assertJsonPath('products.0.stock', 2)
            ->assertJsonPath('products.0.price', '15.00')->assertSessionHas('sales_order', $order);
        $product->update(['archived_at' => now()]);
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'products')->assertSessionHas('sales_order', $order);
    }

    public function test_refresh_regions_render_and_catalog_requests_keep_filters(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        Product::create(['name' => 'Matching print', 'price' => 10, 'stock' => 3]);
        Product::create(['name' => 'Other print', 'price' => 20, 'stock' => 3]);
        $this->actingAs($user)->get('/products')->assertOk()->assertSee('data-live-region="products"', false);
        $this->get('/raw-materials')->assertOk()->assertSee('data-live-region="materials"', false);
        $this->get('/dashboard')->assertOk()->assertSee('data-live-charts', false);
        $response = $this->getJson('/sales?search=Matching')->assertOk();
        $this->assertStringContainsString('Matching print', $response->json('html'));
        $this->assertStringNotContainsString('Other print', $response->json('html'));
    }
}
