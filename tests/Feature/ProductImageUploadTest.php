<?php

namespace Tests\Feature;

use App\Models\RawMaterial;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_gif_uploads_are_rejected_when_creating_and_updating_products(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $material = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $product = Product::create(['name' => 'Existing product', 'price' => 12.50]);
        $payload = [
            'name' => 'Rejected GIF', 'price' => 12.50,
            'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]],
        ];

        foreach (['product.gif', 'disguised.png'] as $filename) {
            $image = fn () => UploadedFile::fake()->createWithContent($filename, base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));
            $this->actingAs($user)->post(route('products.store'), $payload + ['image' => $image()])
                ->assertSessionHasErrors('image');
            $this->put(route('products.update', $product), $payload + ['image' => $image()])
                ->assertSessionHasErrors('image');
        }

        $this->assertDatabaseMissing('products', ['name' => 'Rejected GIF']);
        $this->assertSame('Existing product', $product->fresh()->name);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_saved_photo_can_be_removed_without_replacement(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/original.gif', 'photo');
        $product = Product::create(['name' => 'Photo product', 'price' => 12.50, 'image' => 'products/original.gif']);
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($user)->put(route('products.update', $product), [
            'name' => $product->name, 'price' => '12.50', 'remove_image' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertNull($product->fresh()->image);
        Storage::disk('public')->assertMissing('products/original.gif');
        $this->assertSame('Photo product', $product->fresh()->name);
    }

    public function test_failed_update_does_not_remove_photo_and_unchecked_removal_keeps_it(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/keep.gif', 'photo');
        $product = Product::create(['name' => 'Keep photo', 'price' => 12.50, 'image' => 'products/keep.gif']);
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($user)->put(route('products.update', $product), [
            'name' => '', 'price' => '12.50', 'remove_image' => 1,
        ])->assertSessionHasErrors('name');
        $this->assertSame('products/keep.gif', $product->fresh()->image);
        Storage::disk('public')->assertExists('products/keep.gif');
        $this->put(route('products.update', $product), [
            'name' => 'Updated name', 'price' => '12.50', 'remove_image' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertSame('products/keep.gif', $product->fresh()->image);
        Storage::disk('public')->assertExists('products/keep.gif');
    }

    public function test_product_can_be_created_with_an_image(): void
    {
        $user = User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
        ]);

        Storage::fake('public');

        $material = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $response = $this->actingAs($user)->post('/products', [
            'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]],
            'name' => 'Sample Product',
            'description' => 'Sample description',
            'price' => 12.50,
            'stock' => 10,
            'low_stock_threshold' => 5,
            'category_id' => null,
            'image' => UploadedFile::fake()->createWithContent('product.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC')),
        ]);

        $response->assertRedirect('/products');
        $this->assertDatabaseHas('products', ['name' => 'Sample Product']);
        $product = Product::where('name', 'Sample Product')->firstOrFail();
        $stored = \Illuminate\Support\Facades\DB::table('product_images')->where('path', $product->image)->first();
        $this->assertNotNull($stored);
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->get(route('products.image', $product))->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertContent(base64_decode($stored->contents));

        $replacement = UploadedFile::fake()->createWithContent('replacement.png', base64_decode($stored->contents));
        $this->put(route('products.update', $product), [
            'name' => $product->name, 'price' => '12.50',
            'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]],
            'image' => $replacement,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('product_images', ['path' => $product->image]);
        $product->refresh();
        $this->get(route('products.image', $product))->assertOk();
        $this->put(route('products.update', $product), [
            'name' => $product->name, 'price' => '12.50',
            'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]],
            'remove_image' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('product_images', 0);
        $this->get(route('products.image', $product))->assertNotFound();
    }
}
