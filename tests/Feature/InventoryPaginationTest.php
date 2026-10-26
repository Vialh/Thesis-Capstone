<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_are_paged_and_filters_search_the_entire_catalog(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $category = Category::where('name', 'Flyers')->firstOrFail();
        for ($i = 1; $i <= 32; $i++) {
            Product::create(['name' => sprintf('Flyer %03d', $i), 'price' => 10, 'stock' => 20, 'category_id' => $category->id]);
        }
        Product::create(['name' => 'Other item', 'price' => 15, 'stock' => 0]);
        $first = $this->actingAs($admin)->get('/products?search=Flyer&category='.$category->id);
        $first->assertOk()->assertViewHas('products', fn ($p) => $p->total() === 32 && $p->count() === 15)
            ->assertViewHas('productStats', fn ($stats) => $stats['total'] === 33 && $stats['available'] === 32 && $stats['unavailable'] === 1)
            ->assertSee('Flyer 032')->assertDontSee('Flyer 001')->assertSee('page=2', false);
        $second = $this->get('/products?search=Flyer&category='.$category->id.'&page=2');
        $second->assertOk()->assertViewHas('products', fn ($p) => $p->currentPage() === 2 && $p->count() === 15)
            ->assertSee('Flyer 003')->assertDontSee('Flyer 032');
        $this->assertStringContainsString('search=Flyer', $second->viewData('products')->nextPageUrl());
        $this->assertStringContainsString('category='.$category->id, $second->viewData('products')->nextPageUrl());
        $this->get('/products?search=Flyer%20001')->assertOk()
            ->assertViewHas('products', fn ($p) => $p->total() === 1)->assertSee('Flyer 001');
        $this->get('/products?search=Missing')->assertOk()
            ->assertViewHas('products', fn ($p) => $p->total() === 0)->assertSee('No products found.');
    }
}
