<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MissingAssetsAndRecoveryNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_missing_photo_keeps_404_and_all_product_views_supply_fallback(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $product = Product::create(['name' => 'Missing photo product', 'price' => 10, 'stock' => 10, 'image' => 'products/missing.png']);
        $this->get(route('products.image', $product))->assertRedirect('/login');
        $this->actingAs($admin)->get(route('products.image', $product))->assertNotFound();
        foreach (['/products', '/sales', '/products/'.$product->id.'/edit'] as $url) {
            $this->get($url)->assertOk()->assertSee('data-product-image="'.asset('images/product-placeholder.svg').'"', false)
                ->assertSee('js/product-images.js');
        }
        $this->getJson('/sales')->assertOk()->assertJsonStructure(['html']);
        $this->assertSame('products/missing.png', $product->fresh()->image);
    }

    public function test_missing_backups_explain_unavailability_without_weakening_access(): void
    {
        $paths = ['/admin/manage/backups/safety/'.Str::uuid(), '/admin/manage/backups/weekly/camayo-weekly-2026-11-08.cmt'];
        foreach ($paths as $path) $this->get($path)->assertRedirect('/login');
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        foreach ($paths as $path) $this->actingAs($employee)->get($path)->assertForbidden()->assertDontSee('Backup unavailable');
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        foreach ($paths as $path) {
            $this->actingAs($admin)->get($path)->assertNotFound()->assertSee('Backup unavailable')
                ->assertSee('This backup is no longer available.')
                ->assertSee('href="'.route('admin.manage.backups').'"', false)->assertHeader('Cache-Control', 'no-store, private');
            $this->getJson($path)->assertNotFound()->assertJsonPath('message', 'This backup is no longer available. Return to Back Up & Recover and choose another backup.');
        }
        $this->get('/unrelated-missing-page')->assertNotFound()->assertDontSee('Backup unavailable');
    }

    public function test_only_active_unarchived_admins_and_super_admins_receive_request_notifications(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $otherEmployee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $recipients = [];
        $excluded = [$employee, $otherEmployee];
        foreach (['admin', 'super_admin'] as $role) {
            $recipients[] = User::factory()->create(['role' => $role, 'status' => 'active']);
            if ($role === 'admin') {
                $excluded[] = User::factory()->create(['role' => $role, 'status' => 'inactive']);
                $excluded[] = User::factory()->create(['role' => $role, 'status' => 'active', 'archived_at' => now()]);
            }
        }
        $this->post('/forgot-password', ['email' => $employee->email])->assertSessionHasNoErrors();
        $this->post('/forgot-password', ['email' => $employee->email])->assertSessionHasNoErrors()->assertSessionHas('success');
        foreach ($recipients as $recipient) {
            $this->assertSame(1, $recipient->notifications()->count());
            $this->assertSame(route('admin.password-recovery.index'), $recipient->notifications()->sole()->data['url']);
            $this->actingAs($recipient)->get('/dashboard')->assertOk()->assertSee('Review recovery requests');
            $this->get('/admin/password-recovery')->assertOk();
        }
        foreach ($excluded as $user) $this->assertSame(0, $user->notifications()->count());
        $this->actingAs($otherEmployee)->get('/dashboard')->assertOk()->assertDontSee('Review recovery requests');
        $this->get('/admin/password-recovery')->assertForbidden();
    }
}
