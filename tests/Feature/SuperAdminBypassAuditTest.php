<?php
namespace Tests\Feature;

use App\Models\User;
use App\Services\ShopBackup;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SuperAdminBypassAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_restore_rejects_a_backup_without_an_owner_even_when_called_directly(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $backup = app(ShopBackup::class);
        $data = $backup->inspect($backup->export());
        $data['tables']['users'] = [];
        try { $backup->restore($data); $this->fail('Missing owner must be rejected.'); }
        catch (ValidationException $error) { $this->assertArrayHasKey('backup', $error->errors()); }
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'super_admin']);
    }

    public function test_restore_rejects_a_different_owner_and_keeps_current_credentials_for_the_same_owner(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Original123!']);
        $backup = app(ShopBackup::class);
        $data = $backup->inspect($backup->export());
        $different = $data;
        $different['tables']['users'][0]['id'] = $owner->id + 100;
        try { $backup->restore($different); $this->fail('Replacement owner must be rejected.'); }
        catch (ValidationException $error) { $this->assertArrayHasKey('backup', $error->errors()); }
        $owner->update(['password' => 'Replacement123!', 'email' => 'current-owner@example.test', 'username' => 'current-owner@example.test']);
        $current = $owner->fresh()->getAttributes();
        $backup->restore($data);
        foreach (['id', 'role', 'status', 'archived_at', 'password', 'email', 'username', 'settings_pin'] as $key) {
            $this->assertSame($current[$key], $owner->fresh()->getAttributes()[$key]);
        }
    }

    public function test_model_promotion_and_second_owner_creation_are_rejected(): void
    {
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        foreach ([fn () => $admin->update(['role' => 'super_admin']), fn () => User::factory()->create(['role' => 'super_admin', 'status' => 'active'])] as $operation) {
            try { $operation(); $this->fail('Additional owners must be rejected.'); }
            catch (ValidationException $error) { $this->assertArrayHasKey('role', $error->errors()); }
        }
        $this->assertSame(1, User::where('role', 'super_admin')->count());
    }

    public function test_database_guards_block_bulk_and_quiet_operations(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $duplicate = $admin->getAttributes();
        unset($duplicate['id']);
        $duplicate['role'] = 'super_admin';
        $duplicate['email'] = $duplicate['username'] = 'duplicate@example.test';
        $operations = [
            fn () => User::whereKey($owner->id)->update(['role' => 'employee']),
            fn () => DB::table('users')->where('id', $owner->id)->update(['status' => 'inactive']),
            fn () => DB::table('users')->where('id', $owner->id)->update(['role' => 'SUPER_ADMIN']),
            fn () => DB::table('users')->where('id', $owner->id)->update(['status' => 'ACTIVE']),
            fn () => DB::table('users')->where('id', $owner->id)->update(['archived_at' => now()]),
            fn () => DB::table('users')->where('id', $owner->id)->update(['id' => $owner->id + 100]),
            fn () => DB::table('users')->where('id', $owner->id)->delete(),
            fn () => $owner->fresh()->deleteQuietly(),
            fn () => User::whereKey($admin->id)->update(['role' => 'super_admin']),
            fn () => DB::table('users')->insert($duplicate),
            fn () => DB::table('users')->insertOrIgnore($duplicate),
        ];
        if (DB::getDriverName() === 'sqlite') {
            $operations[] = fn () => DB::statement('INSERT OR REPLACE INTO users (id, name, username, email, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$owner->id, 'Replacement', $owner->username, $owner->email, $owner->password, 'admin', 'active']);
            $operations[] = fn () => DB::statement('UPDATE OR REPLACE users SET email = ? WHERE id = ?', [$owner->email, $admin->id]);
        }
        foreach ($operations as $operation) {
            try { $operation(); $this->fail('Database protection must reject this write.'); }
            catch (QueryException $error) { $this->assertNotEmpty($error->getMessage()); }
            $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'super_admin', 'status' => 'active', 'archived_at' => null]);
            $this->assertSame(1, User::where('role', 'super_admin')->count());
        }
    }

    public function test_demo_cleanup_preserves_owner_with_demo_identifiers_and_removes_ordinary_demo_users(): void
    {
        Storage::fake('local');
        User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'username' => 'demo_user_001', 'email' => 'demo_user_001@example.test']);
        $demo = User::factory()->create(['role' => 'employee', 'status' => 'active', 'username' => 'demo_user_002', 'email' => 'demo_user_002@example.test']);
        $this->artisan('demo:remove', ['--execute' => true])->assertSuccessful();
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'super_admin']);
        $this->assertDatabaseMissing('users', ['id' => $demo->id]);
    }
}
