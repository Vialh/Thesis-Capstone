<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use App\Notifications\PasswordChanged;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemainingReviewFixesTest extends TestCase
{
    use RefreshDatabase;

    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWNgYGAAAAAEAAGjChXjAAAAAElFTkSuQmCC');
    }

    public function test_damaged_images_cannot_create_or_replace_a_saved_photo(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $material = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $product = Product::create(['name' => 'Original product', 'price' => 10, 'image' => 'products/keep.png']);
        Storage::disk('public')->put($product->image, $this->png());
        $payload = ['name' => 'Rejected damaged image', 'price' => 20, 'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]]];
        $badCrc = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aX1sAAAAASUVORK5CYII=');
        foreach ([substr($this->png(), 0, 33), substr($this->png(), 0, 70), $badCrc] as $bytes) {
            $file = fn () => UploadedFile::fake()->createWithContent('damaged.png', $bytes);
            $this->from('/products')->post('/products', $payload + ['image' => $file()])->assertSessionHasErrors('image');
            $this->from('/products/'.$product->id.'/edit')->put('/products/'.$product->id, $payload + ['image' => $file(), 'remove_image' => 1])->assertSessionHasErrors('image');
            $this->assertSame('Original product', $product->fresh()->name);
            $this->assertSame('products/keep.png', $product->fresh()->image);
            $this->assertSame($this->png(), Storage::disk('public')->get('products/keep.png'));
        }
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_separate_edit_page_supports_replacement_and_preserves_photo_on_size_error(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $product = Product::create(['name' => 'Edit photo', 'price' => 10]);
        $url = '/products/'.$product->id.'/edit';
        $this->get($url)->assertOk()->assertSee('enctype="multipart/form-data"', false)->assertSee('name="image" type="file"', false);
        $this->from($url)->put('/products/'.$product->id, ['name' => $product->name, 'price' => 10, 'image' => UploadedFile::fake()->createWithContent('valid.png', $this->png())])->assertSessionHasNoErrors();
        $path = $product->fresh()->image;
        $this->assertNotNull($path);
        $this->get(route('products.image', $product))->assertOk()->assertContent($this->png());
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->from($url)->put('/products/'.$product->id, ['name' => $product->name, 'price' => 10, 'image' => UploadedFile::fake()->createWithContent('large.png', $this->png().str_repeat('x', 2097152))])->assertSessionHasErrors('image');
        $this->assertSame($path, $product->fresh()->image);
        $this->get($url)->assertOk()->assertSee('The product image must not exceed 2 MB.')->assertSee('id="image_error"', false);
    }

    public function test_midnight_boundary_dates_use_philippine_time_in_all_affected_views(): void
    {
        $this->travelTo(Carbon::parse('2026-11-11 17:42:00', 'UTC'));
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $owner->notify(new PasswordChanged);
        $product = Product::create(['name' => 'Dated product', 'price' => 10, 'stock' => 10]);
        Sale::create(['product_id' => $product->id, 'quantity' => 1, 'total_price' => 10, 'sold_at' => now()]);
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('Nov 12, 2026 1:42 AM')->assertDontSee('Nov 11, 2026');
        $this->get('/admin/accounts')->assertOk()->assertSee('Nov 12, 2026')->assertDontSee('Nov 11, 2026');
        $employee->update(['archived_at' => now(), 'status' => 'inactive']);
        $this->get('/admin/accounts/archived')->assertOk()->assertSee('Nov 12, 2026')->assertDontSee('Nov 11, 2026');
        $product->update(['archived_at' => now()]);
        $this->get('/products/archived')->assertOk()->assertSee('Nov 12, 2026')->assertDontSee('Nov 11, 2026');
    }

    public function test_real_jpeg_png_and_webp_uploads_still_work_and_oversized_dimensions_are_rejected(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $material = RawMaterial::create(['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 100]);
        $payload = ['price' => 10, 'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]]];
        foreach (['jpg' => 'imagejpeg', 'png' => 'imagepng', 'webp' => 'imagewebp'] as $ext => $encode) {
            $image = imagecreatetruecolor(2, 2);
            ob_start();
            $encode($image);
            $bytes = ob_get_clean();
            unset($image);
            $this->post('/products', $payload + ['name' => 'Valid '.$ext, 'image' => UploadedFile::fake()->createWithContent('real.'.$ext, $bytes)])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('products', ['name' => 'Valid '.$ext]);
        }
        $ihdr = 'IHDR'.pack('NNCCCCC', 9000, 9000, 8, 2, 0, 0, 0);
        $bytes = "\x89PNG\r\n\x1a\n".pack('N', 13).$ihdr.pack('N', crc32($ihdr));
        $this->post('/products', $payload + ['name' => 'Too many pixels', 'image' => UploadedFile::fake()->createWithContent('large-dimensions.png',$bytes)])->assertSessionHasErrors('image');
        $this->assertDatabaseMissing('products',['name' => 'Too many pixels']);
    }
}
