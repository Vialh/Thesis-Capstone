<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCategoryFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_standard_printing_categories_are_available_for_products_and_filters(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);
        $flyers = Category::where('name', 'Flyers')->firstOrFail();
        $businessCards = Category::where('name', 'Business Card')->firstOrFail();

        Product::create([
            'name' => 'Event Flyer',
            'price' => 10,
            'stock' => 20,
            'low_stock_threshold' => 5,
            'category_id' => $flyers->id,
        ]);
        Product::create([
            'name' => 'Name Card',
            'price' => 20,
            'stock' => 15,
            'low_stock_threshold' => 5,
            'category_id' => $businessCards->id,
        ]);

        $createPage = $this->actingAs($admin)->get('/products/create');
        $createPage->assertOk()
            ->assertViewIs('products.index')
            ->assertViewHas('openAddItem', true)
            ->assertSee('id="addItemModal"', false)
            ->assertSee('role="dialog"', false);

        $productsPage = $this->get('/products');
        $productsPage->assertOk()
            ->assertSee('data-category-id="'.$flyers->id.'"', false)
            ->assertSee('Event Flyer')
            ->assertSee('Name Card');

        foreach (['Business Card', 'Flyers', 'Tarpaulins', 'Stickers', 'Other Printing Products'] as $categoryName) {
            $category = Category::where('name', $categoryName)->firstOrFail();

            $createPage->assertSee($categoryName)
                ->assertSee('value="'.$category->id.'"', false);
            $productsPage->assertSee('value="'.$category->id.'"', false);
        }

        $filterCategories = [
            'Business Cards' => $businessCards,
            'Flyers' => $flyers,
            'Tarpaulin' => Category::where('name', 'Tarpaulins')->firstOrFail(),
            'Stickers' => Category::where('name', 'Stickers')->firstOrFail(),
        ];

        foreach ($filterCategories as $label => $category) {
            $productsPage->assertSee($label)
                ->assertSee('data-category-filter="'.$category->id.'"', false);
        }
    }
}
