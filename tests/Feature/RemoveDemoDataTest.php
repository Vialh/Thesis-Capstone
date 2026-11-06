<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RemoveDemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleanup_previews_then_removes_only_marked_records_with_recovery_snapshot(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $demo = User::factory()->create(['username' => 'demo_user_001', 'email' => 'demo_user_001@example.test']);
        $real = Product::create(['name' => 'Real product', 'stock' => 10]);
        $product = Product::create(['name' => '[DEMO-PR-0001] Sample', 'stock' => 10]);
        $material = RawMaterial::create(['name' => '[DEMO-RM-0001] Sample', 'unit' => 'sheet', 'quantity' => 50]);
        $realMaterial = RawMaterial::create(['name' => 'Real paper', 'unit' => 'sheet', 'quantity' => 25]);
        $real->rawMaterials()->attach($material, ['quantity_per_unit' => 1]);
        $real->rawMaterials()->attach($realMaterial, ['quantity_per_unit' => 2]);
        $product->rawMaterials()->attach($material, ['quantity_per_unit' => 1]);
        $material->movements()->create(['type' => 'stock_in', 'quantity' => 50, 'quantity_before' => 0, 'quantity_after' => 50]);
        DB::table('sales')->insert([
            ['product_id' => $product->id, 'quantity' => 1, 'total_price' => 10],
            ['product_id' => $real->id, 'quantity' => 1, 'total_price' => 20],
        ]);
        $this->artisan('demo:remove')->assertSuccessful();
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('products', 2);
        $this->assertEmpty(Storage::disk('local')->allFiles('demo-cleanup'));
        $this->artisan('demo:remove', ['--execute' => true])->assertSuccessful();
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseMissing('users', ['id' => $demo->id]);
        $this->assertDatabaseHas('products', ['id' => $real->id, 'stock' => 10]);
        $this->assertDatabaseHas('raw_materials', ['id' => $realMaterial->id, 'quantity' => 25]);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('raw_material_movements', 0);
        $this->assertSame([$realMaterial->id], $real->rawMaterials()->pluck('raw_materials.id')->all());
        $files = Storage::disk('local')->allFiles('demo-cleanup');
        $this->assertCount(1, $files);
        $data = json_decode(Crypt::decryptString(Storage::disk('local')->get($files[0])), true);
        $this->assertCount(2, $data['tables']['products']);
        $this->assertCount(2, $data['tables']['users']);
        $this->artisan('demo:remove', ['--execute' => true])->assertSuccessful();
        $this->assertCount(1, Storage::disk('local')->allFiles('demo-cleanup'));
    }

    public function test_cleanup_preserves_similarly_named_real_accounts_and_refuses_to_remove_last_admin(): void
    {
        Storage::fake('local');
        $real = User::factory()->create(['username' => 'demo_user_002', 'email' => 'real@example.com', 'role' => 'employee']);
        User::factory()->create(['username' => 'demo_user_001', 'email' => 'demo_user_001@example.test', 'role' => 'admin']);
        $this->artisan('demo:remove', ['--execute' => true])->assertFailed();
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', ['id' => $real->id]);
        $this->assertEmpty(Storage::disk('local')->allFiles('demo-cleanup'));
    }
}
