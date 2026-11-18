<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_saved_markup_recalculates_suggestions_and_admin_can_override(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $paper = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'unit_cost' => '40.00']);
        $data = ['name' => 'Print', 'materials' => [['raw_material_id' => $paper->id, 'quantity' => '2.500']]];

        $this->put(route('products.markup.update'), ['markup_percentage' => '20'])->assertSessionHasNoErrors();
        $this->post(route('products.store'), $data + ['use_suggested_price' => '1'])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->assertSame('120.00', $product->price);

        $this->put(route('products.markup.update'), ['markup_percentage' => '27.50'])->assertSessionHasNoErrors();
        $this->get(route('products.index'))->assertOk()->assertSee('Cost ₱ 100.00')
            ->assertSee('Mark-up 27.50%')->assertSee('Suggested ₱ 127.50');
        $this->assertSame('120.00', $product->fresh()->price);
        $this->put(route('products.update', $product), $data + ['price' => '115.00'])->assertSessionHasNoErrors();
        $this->assertSame('115.00', $product->fresh()->price);
    }

    public function test_employee_can_apply_suggestion_but_cannot_change_mark_up_or_override(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->put(route('products.markup.update'), ['markup_percentage' => '20.50'])->assertSessionHasNoErrors();
        $product = Product::create(['name' => 'Stocked product', 'price' => '125.00', 'purchase_cost' => '19.99']);

        $this->actingAs(User::factory()->create(['role' => 'employee']));
        $this->put(route('products.markup.update'), ['markup_percentage' => '0'])->assertForbidden();
        $edit = route('products.update', $product);
        $this->put($edit, ['name' => $product->name, 'price' => '110.00'])->assertSessionHasErrors('price');
        $this->put($edit, ['name' => $product->name, 'use_suggested_price' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('24.09', $product->fresh()->price);
    }
}
