<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Services\ShopBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupRestoreSafetyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('public');
        $this->actingAs(User::factory()->create([
            'role' => 'super_admin', 'status' => 'active', 'password' => 'IsolatedTest123!',
        ]));
    }

    private function preview(): array
    {
        $product = Product::create(['name' => 'Original snapshot', 'price' => 20, 'stock' => 10]);
        $contents = app(ShopBackup::class)->export();
        $product->update(['name' => 'Preserve current product', 'stock' => 12]);
        $this->post('/admin/manage/backups/review', [
            'backup' => UploadedFile::fake()->createWithContent('test.cmt', $contents),
        ])->assertOk();
        return session('restore_preview');
    }

    private function assertCurrentDataKept(): void
    {
        $this->assertDatabaseHas('products', ['name' => 'Preserve current product', 'stock' => 12]);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'backup_restored']);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'backup_safety_copy']);
    }

    public function test_expired_review_cannot_restore_or_write_a_safety_copy(): void
    {
        $preview = $this->preview();
        $this->withSession(['restore_preview' => array_replace($preview, ['expires' => now()->subSecond()->timestamp])]);
        $this->post('/admin/manage/backups/restore', [
            'preview_id' => $preview['id'], 'current_password' => 'IsolatedTest123!', 'confirm_restore' => 1,
        ])->assertSessionHasErrors(['backup' => 'The review has expired. Choose your backup again.']);
        $this->assertCurrentDataKept();
    }

    public function test_changed_preview_file_cannot_restore_or_write_a_safety_copy(): void
    {
        $preview = $this->preview();
        Storage::disk('local')->put($preview['path'], 'tampered file');
        $this->post('/admin/manage/backups/restore', [
            'preview_id' => $preview['id'], 'current_password' => 'IsolatedTest123!', 'confirm_restore' => 1,
        ])->assertSessionHasErrors(['backup' => 'The backup file changed. Choose it again.']);
        $this->assertCurrentDataKept();
    }

    public function test_restore_requires_password_and_explicit_confirmation(): void
    {
        $preview = $this->preview();
        $this->post('/admin/manage/backups/restore', [
            'preview_id' => $preview['id'], 'current_password' => 'wrong', 'confirm_restore' => 1,
        ])->assertRedirect('/admin/manage/backups/review')->assertSessionHasErrors('current_password')->assertSessionMissing('_old_input.current_password');
        $this->get('/admin/manage/backups/review')->assertOk()->assertViewHas('previewId', $preview['id']);
        $this->post('/admin/manage/backups/restore', [
            'preview_id' => $preview['id'], 'current_password' => 'IsolatedTest123!', 'confirm_restore' => 0,
        ])->assertSessionHasErrors('confirm_restore');
        $this->assertCurrentDataKept();
    }

    public function test_review_return_url_checks_expiry_hash_and_permissions(): void
    {
        $this->get('/admin/manage/backups/review')->assertRedirect('/admin/manage/backups')->assertSessionHasErrors('backup');
        $preview = $this->preview();
        Storage::disk('local')->put($preview['path'], 'changed');
        $this->get('/admin/manage/backups/review')->assertRedirect('/admin/manage/backups')
            ->assertSessionHasErrors(['backup' => 'The backup file changed. Choose it again.']);
        $this->withSession(['restore_preview' => array_replace($preview, ['expires' => now()->timestamp])]);
        $this->get('/admin/manage/backups/review')->assertRedirect('/admin/manage/backups')
            ->assertSessionHasErrors(['backup' => 'The review has expired. Choose your backup again.']);
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']))
            ->get('/admin/manage/backups/review')->assertForbidden();
        $this->assertCurrentDataKept();
    }

    public function test_changing_pin_invalidates_an_existing_unlock(): void
    {
        $owner = auth()->user();
        $oldHash = Hash::make('012345');
        $owner->forceFill(['settings_pin' => Hash::make('654321')])->save();
        $this->withSession(['super_admin_settings_until' => now()->addMinutes(5)->timestamp,
            'super_admin_settings_pin_hash' => $oldHash]);
        $this->get('/super-admin/settings/edit')->assertRedirect('/super-admin/settings');
        $this->put('/super-admin/settings', [
            'name' => 'Should not be saved', 'email' => $owner->email, 'current_password' => 'IsolatedTest123!',
        ])->assertRedirect('/super-admin/settings');
        $this->assertNotSame('Should not be saved', $owner->fresh()->name);
    }
}
