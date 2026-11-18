<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhotocopyOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_rush_id_sets_share_a_card_and_record_the_selected_package(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        Product::create(['name' => 'Rush ID', 'product_type' => 'service', 'price' => 50]);
        $legacy = Product::create(['name' => 'Rush ID - Package 8', 'product_type' => 'service', 'price' => 65]);
        $paper = RawMaterial::create(['name' => 'Photo Paper (Glossy)', 'unit' => 'sheet', 'quantity' => 10]);
        $this->get(route('sales.index'))->assertOk()->assertSee('Configure Rush ID Sets');
        $this->put(route('sales.rush-id-sets.update'), ['rush_id_paper' => $paper->id])->assertSessionHasNoErrors();
        $this->get(route('sales.index'))->assertOk()->assertViewHas('sizedGroups', fn ($groups) => collect($groups['rush-id']['options'])->pluck('price', 'size')->sortKeys()->all()
            === ['Set 1' => '30.00', 'Set 2' => '40.00', 'Set 3' => '40.00', 'Set 4' => '50.00', 'Set 5' => '60.00', 'Set 6' => '60.00', 'Set 7' => '60.00', 'Set 8' => '70.00']);
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $legacy->id, 'quantity' => 2]],
        ])->assertSessionHasNoErrors();
        $this->get(route('sales.payment'))->assertViewHas('total', '140.00')->assertSee('Set Contents');
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $this->assertSame('Set 8', Sale::firstOrFail()->product_specifications[0]['value']);
        $this->assertSame('8.000', $paper->fresh()->quantity);
    }

    public function test_photo_printing_prices_minimum_sets_and_stock_match_the_catalog(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        Product::create(['name' => 'Photo Printing', 'price' => 0, 'stock' => 10]);
        $paper = RawMaterial::create(['name' => 'Photo Paper (Glossy)', 'unit' => 'sheet', 'quantity' => 10]);

        $this->get(route('sales.index'))->assertOk()->assertSee('Configure Photo Printing Sizes')
            ->assertViewHas('sizedGroups', fn ($groups) => $groups['photo-printing']['options'] === []);
        $this->put(route('sales.photo-printing-sizes.update'), ['photo_paper' => $paper->id])->assertSessionHasNoErrors();
        $this->get(route('sales.index'))->assertOk()->assertViewHas('sizedGroups', function ($groups) {
            $options = collect($groups['photo-printing']['options'])->pluck('price', 'size');

            return $options->count() === 6 && $options->get('8R') === '80.00' && $options->get('A4') === '80.00'
                && $options->get('5R') === '30.00' && $options->get('4R') === '30.00'
                && $options->get('3R') === '32.00' && $options->get('Wallet') === '45.00';
        });
        $product = Product::where('name', 'Photo Print - 3R (4-print pack)')->firstOrFail();
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertSessionHasNoErrors();
        $this->get(route('sales.payment'))->assertViewHas('total', '64.00')->assertSee('Copies per Set');
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $this->assertSame('8.000', $paper->fresh()->quantity);
        $this->assertSame('4', Sale::firstOrFail()->product_specifications[1]['value']);
    }

    public function test_base_catalog_items_open_variant_options_and_admin_can_price_them(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        Product::create(['name' => 'Photocopy', 'price' => 5, 'stock' => 20]);
        Product::create(['name' => 'Tarpaulin', 'price' => 200, 'stock' => 14]);
        $paper = RawMaterial::create(['name' => 'Long Bond Paper', 'unit' => 'sheet', 'quantity' => 50]);
        $roll = RawMaterial::create(['name' => '10 oz tarpaulin', 'unit' => 'meter', 'roll_width_ft' => 6, 'quantity' => 30]);

        $this->get(route('sales.index'))->assertOk()
            ->assertViewHas('showPhotocopy', true)
            ->assertViewHas('sizedGroups', fn ($groups) => $groups['tarpaulin']['options'][0]['size'] === 'Standard')
            ->assertSee('id="orderOptionsDialog"', false);
        $this->put(route('sales.photocopy-prices.update'), [
            'paper_size' => 'Long', 'print_type' => 'duplex_color', 'variant_price' => '8.00',
        ])->assertSessionHasNoErrors();
        $this->assertSame($paper->id, Product::where('name', 'Photocopy - Back-to-back Colored - Long')->firstOrFail()->rawMaterials->sole()->id);

        $this->put(route('sales.tarpaulin-sizes.update'), [
            'tarpaulin_roll' => $roll->id, 'starting_price' => '200.00',
        ])->assertSessionHasNoErrors();
        $small = Product::where('name', 'Tarpaulin 2 x 3 ft')->firstOrFail();
        $larger = Product::where('name', 'Tarpaulin 2 x 4 ft')->firstOrFail();
        $this->assertSame('200.00', $small->price);
        $this->assertSame('220.00', $larger->price);
        $this->assertSame($roll->id, $larger->rawMaterials->sole()->id);
        $this->get(route('sales.index'))->assertOk()->assertViewHas('sizedGroups',
            fn ($groups) => collect($groups['tarpaulin']['options'])->contains(fn ($option) => $option['size'] === '2 x 4 ft' && $option['price'] === '220.00'));
    }

    public function test_other_size_variants_share_a_card_and_preserve_individual_prices_and_stock(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        Product::create(['name' => 'Lamination - ID', 'price' => '20.00', 'stock' => 5]);
        $a4 = Product::create(['name' => 'Lamination - A4', 'price' => '60.00', 'stock' => 8]);
        Product::create(['name' => 'Small display', 'price' => 40, 'stock' => 3, 'specifications' => [
            ['label' => 'Product Family', 'value' => 'Display Stand'], ['label' => 'Size', 'value' => 'Custom 240'],
        ]]);
        Product::create(['name' => 'Large display', 'price' => 70, 'stock' => 5, 'specifications' => [
            ['label' => 'Product Family', 'value' => 'Display Stand'], ['label' => 'Size', 'value' => 'Custom 400'],
        ]]);
        Product::create(['name' => 'Unsized item', 'price' => 5, 'stock' => 2]);
        $html = $this->getJson(route('sales.index'))->assertOk()->json('html');
        $this->assertSame(2, substr_count($html, 'class="item sized-product-item"'));
        $this->assertStringContainsString('Custom 400', $html);
        $this->get(route('sales.index', ['search' => 'Lamination']))->assertOk()
            ->assertViewHas('sizedGroups', fn ($groups) => array_column(reset($groups)['options'], 'price') === ['60.00', '20.00']);
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $a4->id, 'quantity' => 2]],
        ])->assertSessionHasNoErrors();
        $this->get(route('sales.payment'))->assertOk()->assertViewHas('total', '120.00');
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $this->assertSame(6, $a4->fresh()->stock);
        $this->assertSame([['label' => 'Size', 'value' => 'A4']], Sale::firstOrFail()->product_specifications);
    }

    public function test_photocopy_variants_share_one_card_and_checkout_uses_the_selected_variant(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $paper = RawMaterial::create(['name' => 'Long paper', 'unit' => 'sheet', 'quantity' => 50]);
        $long = Product::create(['name' => 'Photocopy - Back-to-back - Long', 'price' => '5.00']);
        $long->rawMaterials()->attach($paper, ['quantity_per_unit' => 1]);
        Product::create(['name' => 'Photocopy - Colored - A4', 'price' => '9.00', 'stock' => 50]);
        $prices = route('sales.photocopy-prices.update');
        $this->put($prices, ['paper_size' => 'Long', 'print_type' => 'duplex_color', 'variant_price' => '12.50'])
            ->assertSessionHasNoErrors();
        $variant = Product::where('name', 'Photocopy - Back-to-back Colored - Long')->firstOrFail();
        $this->assertSame($paper->id, $variant->rawMaterials->sole()->id);
        $this->assertSame('12.50', $variant->price);
        $this->get(route('sales.index'))->assertOk()
            ->assertViewHas('products', fn ($products) => $products->total() === 0)
            ->assertViewHas('photocopyOptions', fn ($options) => $options['A4']['color']['price'] === '9.00'
                && $options['Long']['duplex_color']['id'] === (string) $variant->id);
        $html = $this->getJson(route('sales.index'))->assertOk()->json('html');
        $this->assertSame(1, substr_count($html, 'class="item photocopy-item"'));

        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $this->put($prices, ['paper_size' => 'Long', 'print_type' => 'duplex_color', 'variant_price' => '1.00'])->assertForbidden();
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $variant->id, 'quantity' => 10]],
        ])->assertSessionHasNoErrors();
        $this->get(route('sales.payment'))->assertOk()->assertSee('Back-to-back Colored')->assertViewHas('total', '125.00');
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $sale = Sale::firstOrFail();
        $this->assertSame(10, $sale->quantity);
        $this->assertSame('40.000', $paper->fresh()->quantity);
        $this->assertSame([
            ['label' => 'Paper Size', 'value' => 'Long'],
            ['label' => 'Print Type', 'value' => 'Back-to-back Colored'],
        ], $sale->product_specifications);
    }
}
