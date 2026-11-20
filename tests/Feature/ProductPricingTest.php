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

        $this->post(route('products.store'), $data + ['markup_percentage' => '20', 'use_suggested_price' => '1'])->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $other = Product::create(['name' => 'Other product', 'price' => 15, 'markup_percentage' => '10']);
        $this->assertSame('120.00', $product->price);

        $this->put(route('products.update', $product), $data + ['markup_percentage' => '27.50', 'price' => '120'])->assertSessionHasNoErrors();
        $this->assertSame('10.00', $other->fresh()->markup_percentage);
        $this->get(route('products.index'))->assertOk()->assertSee('Cost ₱ 100.00')
            ->assertSee('Mark-up 27.50%')->assertSee('Suggested ₱ 127.50');
        $this->assertSame('120.00', $product->fresh()->price);
        $this->put(route('products.update', $product), $data + ['price' => '115.00'])->assertSessionHasNoErrors();
        $this->assertSame('115.00', $product->fresh()->price);
    }

    public function test_employee_can_apply_suggestion_but_cannot_change_mark_up_or_override(): void
    {
        $product = Product::create(['name' => 'Stocked product', 'price' => '125.00', 'purchase_cost' => '19.99', 'markup_percentage' => '20.50']);

        $this->actingAs(User::factory()->create(['role' => 'employee']));
        $edit = route('products.update', $product);
        $this->put($edit, ['name' => $product->name, 'price' => $product->price, 'markup_percentage' => '0'])->assertSessionHasErrors('markup_percentage');
        $this->put($edit, ['name' => $product->name, 'price' => '110.00'])->assertSessionHasErrors('price');
        $this->put($edit, ['name' => $product->name, 'use_suggested_price' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('24.09', $product->fresh()->price);
    }

    public function test_services_use_their_own_markup_and_base_cost(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $product = Product::create(['name' => 'Print', 'price' => 15, 'markup_percentage' => 25]);
        $service = ['name' => 'Layout Service', 'product_type' => 'service', 'markup_percentage' => 30, 'purchase_cost' => 40, 'use_suggested_price' => '1'];

        $this->post(route('products.store'), $service)->assertSessionHasNoErrors();
        $saved = Product::where('name', 'Layout Service')->firstOrFail();
        $this->assertSame('30.00', $saved->markup_percentage);
        $this->assertSame('52.00', $saved->price);
        $this->assertSame('25.00', $product->fresh()->markup_percentage);
        $this->get(route('products.index', ['type' => 'service']))->assertOk()
            ->assertSee('Mark-up 30.00%')->assertViewHas('products', fn ($products) => $products->pluck('id')->all() === [$saved->id]);

        $paper = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'unit_cost' => '10.00']);
        $this->put(route('products.update', $saved), $service + [
            'materials' => [['raw_material_id' => $paper->id, 'quantity' => 2]],
        ])->assertSessionHasNoErrors();
        $this->assertSame('26.00', $saved->fresh()->price);
    }
}
