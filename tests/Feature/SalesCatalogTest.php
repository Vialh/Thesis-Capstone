<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_catalog_shows_saved_products_with_price_stock_and_image(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        Product::create([
            'name' => 'Catalog Flyer',
            'price' => 180,
            'stock' => 7,
            'low_stock_threshold' => 2,
            'image' => 'products/flyer.jpg',
        ]);
        Product::create([
            'name' => 'Sold Out Sticker',
            'price' => 230,
            'stock' => 0,
            'low_stock_threshold' => 2,
        ]);

        $response = $this->actingAs($user)->get('/sales');

        $response->assertOk()
            ->assertSee('Catalog Flyer')
            ->assertSee('₱ 180.00')
            ->assertSee('In stock: 7')
            ->assertSee('src="'.asset('storage/products/flyer.jpg').'"', false)
            ->assertSee('data-product-name="Catalog Flyer"', false)
            ->assertSee('data-price="180.00"', false)
            ->assertSee('Sold Out Sticker')
            ->assertSee('₱ 230.00')
            ->assertSee('Out of stock')
            ->assertSee('disabled', false)
            ->assertDontSee('Premium Business Card')
            ->assertDontSee('Print Fee')
            ->assertDontSee('Business Card</strong>')
            ->assertSee('id="orderEmpty"', false)
            ->assertSee('id="subtotal"', false)
            ->assertSee('value="regular"', false)
            ->assertSee('value="reseller"', false)
            ->assertSee('Reseller (15% off)')
            ->assertSee('discountCents = isReseller ? Math.round(subtotalCents * 0.15) : 0');
    }

    public function test_sales_catalog_shows_an_empty_state_when_no_products_exist(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get('/sales')
            ->assertOk()
            ->assertSee('No products have been added yet.')
            ->assertSee('No items added yet.')
            ->assertSee('₱ 0.00')
            ->assertDontSee('Print Fee');
    }
}
