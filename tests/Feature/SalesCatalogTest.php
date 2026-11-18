<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SalesCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_catalog_filters_products_and_grouped_services(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));

        Product::create(['name' => 'Glossy Sticker', 'product_type' => 'product', 'price' => 20, 'stock' => 10]);
        Product::create(['name' => 'Glossy Lamination', 'product_type' => 'service', 'price' => 30]);
        Product::create(['name' => 'Photocopy', 'product_type' => 'service', 'price' => 5]);

        $this->get('/sales?product_type=product')->assertOk()
            ->assertSee('data-type="product" value="" aria-pressed="true"', false)
            ->assertSee('Glossy Sticker')->assertDontSee('Glossy Lamination')->assertDontSee('class="item photocopy-item"', false);

        $services = $this->getJson('/sales?product_type=service')->assertOk()->json('html');
        $this->assertStringContainsString('Glossy Lamination', $services);
        $this->assertStringContainsString('class="item photocopy-item"', $services);
        $this->assertStringNotContainsString('Glossy Sticker', $services);

        $search = $this->getJson('/sales?product_type=service&search=Glossy')->assertOk()->json('html');
        $this->assertStringContainsString('Glossy Lamination', $search);
        $this->assertStringNotContainsString('Glossy Sticker', $search);
        $this->assertStringNotContainsString('class="item photocopy-item"', $search);
    }

    public function test_sales_catalog_shows_saved_products_with_price_stock_and_image(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        $flyer = Product::create([
            'name' => 'Catalog Flyer',
            'price' => 180,
            'stock' => 7,
            'low_stock_threshold' => 2,
        ]);
        Product::create([
            'name' => 'Sold Out Sticker',
            'price' => 230,
            'stock' => 0,
            'low_stock_threshold' => 2,
        ]);

        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC');
        $this->actingAs($user)->put(route('products.update', $flyer), [
            'name' => $flyer->name,
            'price' => $flyer->price,
            'image' => UploadedFile::fake()->createWithContent('flyer.png', $bytes),
        ])->assertSessionHasNoErrors();

        $imageUrl = route('products.image', $flyer, false);
        $response = $this->get('/sales');

        $response->assertOk()
            ->assertSee('Catalog Flyer')
            ->assertSee('₱ 180.00')
            ->assertSee('In stock: 7')
            ->assertSee('src="'.$imageUrl.'"', false)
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
            ->assertSee('Reseller (15% off)');
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($bytes);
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
