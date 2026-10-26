<?php

namespace Tests\Feature;

use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageUploadTest extends TestCase
{
    use RefreshDatabase;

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
            'image' => UploadedFile::fake()->createWithContent('product.gif', base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')),
        ]);

        $response->assertRedirect('/products');
        $this->assertDatabaseHas('products', ['name' => 'Sample Product']);
    }
}
