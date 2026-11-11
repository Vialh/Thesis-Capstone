<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductMaterialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
    }

    private function material(string $name = 'Paper', float $quantity = 10): RawMaterial
    {
        return RawMaterial::create(['name' => $name, 'unit' => 'sheet', 'quantity' => $quantity, 'minimum_stock' => 2, 'unit_cost' => 1]);
    }

    private function product(RawMaterial $material, float $usage = 1): Product
    {
        $product = Product::create(['name' => 'Print', 'price' => 10, 'stock' => 0]);
        $product->rawMaterials()->attach($material, ['quantity_per_unit' => $usage]);

        return $product;
    }

    public function test_add_product_requires_materials_and_saves_quantities_without_product_stock(): void
    {
        $paper = $this->material();
        $adhesive = $this->material('Adhesive', 1);
        $this->post('/products', ['name' => 'Print', 'price' => 10])->assertSessionHasErrors('materials');
        $this->post('/products', ['name' => 'Print', 'price' => 10, 'stock' => 999, 'materials' => [
            ['raw_material_id' => $paper->id, 'quantity' => 2],
            ['raw_material_id' => $adhesive->id, 'quantity' => 0.125],
        ]])->assertSessionHasNoErrors()->assertRedirect('/products');
        $product = Product::firstOrFail();
        $this->assertSame(0, $product->stock);
        $this->assertSame(5, $product->availableQuantity());
        $this->assertCount(2, $product->rawMaterials);
        $this->assertDatabaseHas('product_raw_material', ['product_id' => $product->id, 'raw_material_id' => $adhesive->id, 'quantity_per_unit' => 0.125]);
        $this->get('/products')->assertOk()->assertSee('Raw materials')->assertDontSee('id="modal_stock"', false)->assertDontSee('id="modal_low_stock_threshold"', false);
        $this->get('/sales')->assertOk()->assertSee('data-stock="5"', false);
        $this->get('/admin/dashboard')->assertViewHas('inStockCount', 1)->assertViewHas('lowStockCount', 1)->assertViewHas('outOfStockCount', 0);
    }

    public function test_invalid_duplicate_or_archived_materials_cannot_be_linked(): void
    {
        $material = $this->material();
        $this->post('/products', ['name' => 'Print', 'price' => 10, 'materials' => [
            ['raw_material_id' => $material->id, 'quantity' => 1],
            ['raw_material_id' => $material->id, 'quantity' => 1],
        ]])->assertSessionHasErrors('materials.0.raw_material_id');
        $this->post('/products', ['name' => 'Print', 'price' => 10, 'materials' => [
            ['raw_material_id' => $material->id, 'quantity' => 0.0001],
        ]])->assertSessionHasErrors('materials.0.quantity');
        $material->update(['archived_at' => now()]);
        $this->post('/products', ['name' => 'Print', 'price' => 10, 'materials' => [
            ['raw_material_id' => $material->id, 'quantity' => 1],
        ]])->assertSessionHasErrors('materials.0.raw_material_id');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_edit_can_replace_materials_and_cannot_clear_a_recipe(): void
    {
        $paper = $this->material();
        $adhesive = $this->material('Adhesive');
        $product = $this->product($paper);
        $this->put(route('products.update', $product), ['name' => 'Print', 'price' => 12, 'material_editor' => 1])
            ->assertSessionHasErrors('materials');
        $this->assertDatabaseHas('product_raw_material', ['product_id' => $product->id, 'raw_material_id' => $paper->id]);
        $this->put(route('products.update', $product), ['name' => 'Print', 'price' => 12, 'materials' => [
            ['raw_material_id' => $adhesive->id, 'quantity' => 0.25],
        ]])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('product_raw_material', ['product_id' => $product->id, 'raw_material_id' => $paper->id]);
        $this->assertSame(40, $product->fresh()->availableQuantity());
    }

    public function test_paid_sale_deducts_fractional_materials_and_records_history(): void
    {
        $paper = $this->material('Paper', 1);
        $product = $this->product($paper, 0.125);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 3]]])
            ->assertSessionHasNoErrors()->assertRedirect(route('sales.payment'));
        $this->assertSame('1.000', $paper->fresh()->quantity);
        $orderId = session('sales_order.order_id');
        $this->post(route('sales.complete'), ['order_id' => $orderId, 'amount_received' => 30])->assertSessionHasNoErrors()->assertRedirect(route('sales.index'));
        $this->assertSame('0.625', $paper->fresh()->quantity);
        $this->assertSame(0, $product->fresh()->stock);
        $this->assertDatabaseHas('raw_material_movements', ['raw_material_id' => $paper->id, 'type' => 'job_usage', 'quantity' => 0.375, 'quantity_before' => 1, 'quantity_after' => 0.625]);
        $this->assertDatabaseCount('stock_movements', 0);
        $this->assertDatabaseCount('sales', 1);
        $this->post(route('sales.complete'), ['order_id' => $orderId, 'amount_received' => 30])
            ->assertSessionHas('success', 'This sale was already recorded.');
        $this->assertSame('0.625', $paper->fresh()->quantity);
        $this->assertDatabaseCount('sales', 1);
    }

    public function test_shared_materials_are_checked_for_the_entire_cart(): void
    {
        $paper = $this->material('Paper', 5);
        $first = $this->product($paper, 2);
        $second = $this->product($paper, 2);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [
            ['product_id' => $first->id, 'quantity' => 2], ['product_id' => $second->id, 'quantity' => 1],
        ]])->assertSessionHasErrors('items');
        $this->assertSame('5.000', $paper->fresh()->quantity);
        $this->assertDatabaseCount('sales', 0);
    }

    public function test_successful_shared_material_order_consumes_the_combined_quantity_once(): void
    {
        $paper = $this->material('Paper', 5);
        $first = $this->product($paper, 0.125);
        $second = $this->product($paper, 0.25);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [
            ['product_id' => $first->id, 'quantity' => 2], ['product_id' => $second->id, 'quantity' => 3],
        ]])->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 50])->assertSessionHasNoErrors();
        $this->assertSame('4.000', $paper->fresh()->quantity);
        $this->assertDatabaseCount('sales', 2);
        $this->assertDatabaseCount('raw_material_movements', 1);
        $this->assertDatabaseHas('raw_material_movements', ['raw_material_id' => $paper->id, 'quantity' => 1]);
    }

    public function test_payment_rechecks_material_stock_and_underpayment_does_not_consume_it(): void
    {
        $paper = $this->material();
        $product = $this->product($paper, 2);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 3]]]);
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 1])->assertSessionHasErrors('amount_received');
        $this->assertSame('10.000', $paper->fresh()->quantity);
        $paper->update(['quantity' => 5]);
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 30])->assertSessionHasErrors('items');
        $this->assertSame('5.000', $paper->fresh()->quantity);
        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('raw_material_movements', 0);
        $paper->update(['quantity' => 10, 'archived_at' => now()]);
        $this->assertSame(0, $product->fresh()->availableQuantity());
    }
    public function test_product_image_rejects_non_images_even_with_an_image_extension(): void
    {
        $paper = $this->material();
        $payload = ['name' => 'Image test', 'price' => 10, 'materials' => [
            ['raw_material_id' => $paper->id, 'quantity' => 1],
        ]];
        foreach (['document.pdf', 'fake.jpg'] as $filename) {
            $this->post('/products', $payload + ['image' => \Illuminate\Http\UploadedFile::fake()->createWithContent($filename, 'This is not an image.')])
                ->assertSessionHasErrors('image');
        }
        $this->assertDatabaseMissing('products', ['name' => 'Image test']);
    }

    public function test_product_image_accepts_a_real_image(): void
    {
        $paper = $this->material();
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC');
        $image = \Illuminate\Http\UploadedFile::fake()->createWithContent('product.png', $bytes);
        $this->post('/products', ['name' => 'Image test', 'price' => 10, 'materials' => [
            ['raw_material_id' => $paper->id, 'quantity' => 1],
        ], 'image' => $image])->assertSessionHasNoErrors();
        $product = Product::where('name', 'Image test')->firstOrFail();
        $this->assertDatabaseHas('product_images', ['path' => $product->image, 'mime_type' => 'image/png']);
        $this->get(route('products.image', $product))->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent($bytes);
    }
}
