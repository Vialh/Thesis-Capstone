<?php
namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\PasswordRecoveryRequest;
use App\Models\Product;
use App\Models\User;
use App\Models\Sale;
use App\Services\ShopBackup;
use App\Services\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShopManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
    }

    public function test_employees_cannot_access_or_change_shop_controls(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($employee);
        foreach (['/admin/manage', '/admin/manage/settings', '/admin/manage/access', '/admin/manage/password', '/admin/manage/backups'] as $path) $this->get($path)->assertForbidden();
        $this->put('/admin/manage/settings', [])->assertForbidden();
        $this->patch('/admin/manage/access/'.$employee->id, ['role' => 'admin'])->assertForbidden();
        $this->post('/admin/manage/backups/download')->assertForbidden();
        $this->post('/admin/manage/backups/review')->assertForbidden();
        $this->post('/admin/manage/backups/restore')->assertForbidden();
        $this->put('/admin/manage/password')->assertForbidden();
    }

    public function test_admin_pages_render_without_super_admin_controls(): void
    {
        $this->actingAs($this->admin());
        foreach (['/admin/manage', '/admin/manage/settings', '/admin/accounts', '/admin/manage/backups', '/admin/backlogs?tab=changes'] as $path) $this->get($path)->assertOk()->assertSee('Manage Shop')->assertDontSee('Super Admin');
    }

    public function test_manage_accounts_combines_details_access_and_archive_controls(): void
    {
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($admin)->get('/admin/accounts')->assertOk()->assertSee('Manage Accounts')->assertSee($otherAdmin->email)->assertSee($employee->email)->assertSee('Edit details')->assertSee('Archived Accounts')
            ->assertDontSee('data-access-url="'.route('admin.manage.access.update', $otherAdmin).'"', false)
            ->assertDontSee('data-access-url="'.route('admin.manage.access.update', $employee).'"', false)
            ->assertDontSee('<option value="admin">', false);
        $this->get('/admin/manage/access?search=Example')->assertRedirect(route('admin.accounts.index', ['search' => 'Example']));
        $this->put(route('admin.accounts.update', $otherAdmin), ['first_name' => 'Updated', 'last_name' => 'Administrator', 'email' => $otherAdmin->email])->assertSessionHasNoErrors();
        $this->assertSame('admin', $otherAdmin->fresh()->role);
        $this->patch(route('admin.accounts.archive', $admin))->assertSessionHasErrors('status');
        $this->assertSame('active', $admin->fresh()->status);
        $this->patch(route('admin.accounts.archive', $otherAdmin))->assertSessionHasNoErrors();
        $this->get('/admin/accounts/archived')->assertOk()->assertSee($otherAdmin->email);
        $this->patch(route('admin.accounts.restore', $otherAdmin))->assertSessionHasNoErrors();
        $this->assertSame('admin', $otherAdmin->fresh()->role);
        $this->assertSame('active', $otherAdmin->fresh()->status);
        $this->get('/admin/manage')->assertOk()->assertSee('Manage Accounts')->assertDontSee('Manage account access')->assertDontSee('Manage employees');
    }

    public function test_admin_cannot_change_account_access_or_see_the_button(): void
    {
        $admin = $this->admin();
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($admin)->get('/admin/accounts')->assertOk()->assertDontSee('data-change-access', false);
        $this->patch('/admin/manage/access/'.$employee->id, ['role' => 'admin', 'current_password' => 'OwnerPassword123!'])->assertForbidden();
        $this->assertSame('employee', $employee->fresh()->role);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'access_changed', 'subject' => $employee->email]);
        $this->patch('/admin/manage/access/'.$admin->id, ['role' => 'employee', 'current_password' => 'OwnerPassword123!'])->assertForbidden();
        $otherAdmin = $this->admin();
        $this->patch('/admin/manage/access/'.$otherAdmin->id, ['role' => 'employee', 'current_password' => 'OwnerPassword123!'])->assertForbidden();
        $this->assertSame('admin', $otherAdmin->fresh()->role);
    }

    public function test_super_admin_can_grant_admin_access_after_confirming_password(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($superAdmin)->get('/admin/accounts')->assertOk()
            ->assertSee('data-access-url="'.route('admin.manage.access.update', $employee).'"', false)
            ->assertSee('<option value="admin">', false);
        $this->patch('/admin/manage/access/'.$employee->id, ['role' => 'admin', 'current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame('employee', $employee->fresh()->role);
        $this->patch('/admin/manage/access/'.$employee->id, ['role' => 'admin', 'current_password' => 'OwnerPassword123!'])->assertSessionHasNoErrors();
        $this->assertSame('admin', $employee->fresh()->role);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'access_changed', 'subject' => $employee->email]);
    }

    public function test_discount_is_used_by_frontend_and_payment_and_is_frozen_at_checkout(): void
    {
        $admin = $this->admin();
        $product = Product::create(['name' => 'Photo print', 'price' => 100, 'stock' => 10]);
        $this->actingAs($admin)->put('/admin/manage/settings', ['reseller_discount' => 20])->assertSessionHasNoErrors();
        $this->get('/sales')->assertOk()->assertSee('Reseller (20% off)');
        $this->post('/sales/checkout', ['customer_type' => 'reseller', 'items' => [['product_id' => $product->id, 'quantity' => 1]]])->assertSessionHasNoErrors();
        ShopSettings::save(array_replace(ShopSettings::get(), ['reseller_discount' => 10]));
        $this->get('/sales/payment')->assertOk()->assertDontSee('My Print Shop')->assertSee('20%')->assertSee('80.00');
        $this->post('/sales/payment', ['order_id' => session('sales_order.order_id'), 'amount_received' => 100])->assertSessionHasNoErrors();
        $this->assertSame('80.00', Sale::sole()->total_price);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'settings_updated']);
    }

    public function test_password_change_checks_current_password_and_never_logs_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $this->actingAs($admin)->put('/admin/manage/password', ['current_password' => 'wrong', 'password' => 'DifferentPassword123!', 'password_confirmation' => 'DifferentPassword123!'])->assertSessionHasErrors('current_password');
        $this->put('/admin/manage/password', ['current_password' => 'OwnerPassword123!', 'password' => 'DifferentPassword123!', 'password_confirmation' => 'DifferentPassword123!'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('DifferentPassword123!', $admin->fresh()->password));
        $log = AdminAuditLog::where('action', 'password_changed')->sole();
        $this->assertNull($log->changes);
        $this->assertStringNotContainsString('DifferentPassword123!', $log->toJson());
    }

    public function test_backups_are_encrypted_and_review_does_not_change_data(): void
    {
        Storage::fake('local'); Storage::fake('public');
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $this->actingAs($this->admin());
        Storage::disk('public')->put('products/test.png', 'sample photo');
        Product::create(['name' => 'Backed-up product', 'price' => 20, 'stock' => 5, 'image' => 'products/test.png']);
        $download = $this->post('/admin/manage/backups/download')->assertOk();
        $contents = $download->getContent();
        $this->assertStringNotContainsString('Backed-up product', $contents);
        $data = app(ShopBackup::class)->inspect($contents);
        $this->assertSame('sample photo', base64_decode($data['images']['products/test.png']));
        Product::first()->update(['name' => 'Current product']);
        $this->post('/admin/manage/backups/review', ['backup' => UploadedFile::fake()->createWithContent('shop.cmt', $contents)])->assertOk()->assertSee('Restoring replaces your current shop data.');
        $this->assertDatabaseHas('products', ['name' => 'Current product']);
        $this->post('/admin/manage/backups/restore', ['current_password' => 'wrong', 'confirm_restore' => 1])->assertForbidden();
        $this->assertDatabaseHas('products', ['name' => 'Current product']);
        $this->post('/admin/manage/backups/review', ['backup' => UploadedFile::fake()->createWithContent('bad.cmt', 'invalid')])->assertSessionHasErrors('backup');
    }

    public function test_database_only_photos_survive_backup_and_restore(): void
    {
        Storage::fake('public');
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $bytes = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
        $path = 'products/database-only.gif';
        \App\Services\ProductImageStore::save($path, $bytes);
        Storage::disk('public')->put($path, 'outdated file');
        $product = Product::create(['name' => 'Photo product', 'price' => 20, 'stock' => 5, 'image' => $path]);
        $backup = app(ShopBackup::class);
        $data = $backup->inspect($backup->export());
        $this->assertSame($bytes, base64_decode($data['images'][$path]));

        \Illuminate\Support\Facades\DB::table('product_images')->delete();
        Storage::disk('public')->delete($path);
        $backup->restore($data);
        $restoredPath = $product->fresh()->image;
        $this->assertNotSame($path, $restoredPath);
        $this->assertDatabaseHas('product_images', [
            'path' => $restoredPath, 'mime_type' => 'image/gif', 'contents' => base64_encode($bytes),
        ]);
        $this->assertSame($bytes, Storage::disk('public')->get($restoredPath));
        $this->assertSame(base64_encode($bytes), $backup->inspect($backup->export())['images'][$restoredPath]);
    }

    public function test_repair_migration_rollback_preserves_existing_user_columns(): void
    {
        $admin = $this->admin();
        $migration = require database_path('migrations/2026_08_26_134030_force_add_role_status_to_users_table.php');
        $migration->up();
        $migration->down();
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('active', $admin->fresh()->status);
    }

    public function test_restore_recovers_data_and_photos_keeps_audit_and_creates_safety_copy(): void
    {
        Storage::fake('local'); Storage::fake('public');
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']); $this->actingAs($admin);
        Storage::disk('public')->put('products/test.png', 'old photo');
        $product = Product::create(['name' => 'Original product', 'price' => 20, 'stock' => 5, 'image' => 'products/test.png']);
        $contents = app(ShopBackup::class)->export();
        $product->update(['name' => 'Latest product']);
        Storage::disk('public')->put('products/test.png', 'latest photo');
        $preview = $this->post('/admin/manage/backups/review', ['backup' => UploadedFile::fake()->createWithContent('shop.cmt', $contents)])->assertOk();
        $this->post('/admin/manage/backups/restore', [
            'preview_id' => $preview->viewData('previewId'), 'current_password' => 'OwnerPassword123!', 'confirm_restore' => 1,
        ])->assertRedirect('/login/admin')->assertSessionHasNoErrors();
        $restored = Product::findOrFail($product->id);
        $this->assertSame('Original product', $restored->name);
        $this->assertSame('old photo', Storage::disk('public')->get($restored->image));
        $this->assertGuest();
        $safety = AdminAuditLog::where('action', 'backup_safety_copy')->sole();
        $path = 'shop-backups/safety-'.$safety->changes['token'].'.cmt';
        Storage::disk('local')->assertExists($path);
        $safetyData = app(ShopBackup::class)->inspect(Storage::disk('local')->get($path));
        $this->assertSame('Latest product', $safetyData['tables']['products'][0]['name']);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'backup_restored']);
        $this->post('/login/admin', ['email' => $admin->email, 'password' => 'OwnerPassword123!'])->assertSessionHasNoErrors();
        $this->get('/admin/manage')->assertOk();
    }

    public function test_an_older_backup_preview_cannot_restore_a_different_file(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $this->actingAs($admin)->withCookie(config('session.cookie'), session()->getId());
        $backup = app(ShopBackup::class);
        Product::create(['name' => 'First snapshot', 'price' => 10]);
        $first = $backup->export();
        Product::create(['name' => 'Second snapshot only', 'price' => 10]);
        $second = $backup->export();
        Product::create(['name' => 'Current only', 'price' => 10]);

        $firstPreview = $this->post(route('admin.manage.backups.review'), [
            'backup' => UploadedFile::fake()->createWithContent('first.cmt', $first),
        ])->assertOk()->assertSee('1 products');
        $firstPreviewId = $firstPreview->viewData('previewId');
        $firstPreview->assertSee('name="preview_id" value="'.$firstPreviewId.'"', false);
        $secondPreview = $this->post(route('admin.manage.backups.review'), [
            'backup' => UploadedFile::fake()->createWithContent('second.cmt', $second),
        ])->assertOk()->assertSee('2 products');
        $this->assertNotSame($firstPreviewId, $secondPreview->viewData('previewId'));

        $this->post(route('admin.manage.backups.restore'), [
            'preview_id' => $firstPreviewId, 'current_password' => 'OwnerPassword123!', 'confirm_restore' => 1,
        ])->assertRedirect(route('admin.manage.backups'))->assertSessionHasErrors('backup');
        $this->assertDatabaseHas('products', ['name' => 'Current only']);
        $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'backup_safety_copy']);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_restoring_a_backup_invalidates_temporary_passwords_but_keeps_regular_ones(): void
    {
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $temporary = 'Expired-Temporary-123!';
        $employee = User::factory()->create([
            'role' => 'employee', 'status' => 'active', 'password' => $temporary, 'must_change_password' => true,
        ]);
        $regularEmployee = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Regular123!']);
        PasswordRecoveryRequest::create(['user_id' => $employee->id, 'status' => 'approved', 'expires_at' => now()->subHour()]);
        $backup = app(ShopBackup::class);
        $saved = $backup->inspect($backup->export());
        $backup->restore($saved);

        $this->post('/login', ['email' => $employee->email, 'password' => $temporary])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/forgot-password', ['email' => $employee->email])->assertSessionHas('success');
        $this->assertDatabaseHas('password_recovery_requests', ['user_id' => $employee->id, 'status' => 'pending']);
        $this->post('/login', ['email' => $regularEmployee->email, 'password' => 'Regular123!'])->assertRedirect(route('employee.dashboard'));
    }
}
