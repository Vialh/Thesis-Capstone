<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ShopBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SingleSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_account_requests_cannot_archive_demote_or_delete_the_owner(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        foreach (['admin', 'employee', 'super_admin'] as $role) {
            $actor = $role === 'super_admin' ? $owner : User::factory()->create(['role' => $role, 'status' => 'active']);
            $this->actingAs($actor);
            $this->patch('/admin/accounts/'.$owner->id.'/archive')->assertStatus($role === 'employee' ? 403 : 404);
            $this->put('/admin/accounts/'.$owner->id, [
                'first_name' => 'Changed', 'last_name' => 'Owner', 'email' => $owner->email,
                'status' => 'inactive', 'role' => 'employee', 'current_password' => 'Owner123!',
            ])->assertStatus($role === 'employee' ? 403 : 404);
            $this->patch('/admin/manage/access/'.$owner->id, ['role' => 'employee', 'current_password' => 'Owner123!'])
                ->assertStatus($role === 'employee' ? 403 : 404);
            $this->delete('/admin/accounts/'.$owner->id)->assertStatus(405);
            $this->assertSame('super_admin', $owner->fresh()->role);
            $this->assertSame('active', $owner->fresh()->status);
            $this->assertNull($owner->fresh()->archived_at);
        }
    }

    public function test_model_operations_also_protect_the_owner(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        foreach ([['role' => 'admin'], ['role' => 'employee'], ['status' => 'inactive'], ['archived_at' => now()], null] as $changes) {
            try {
                $account = $owner->fresh();
                $changes === null ? $account->delete() : $account->update($changes);
                $this->fail('An operation that removes Super Admin access must be rejected.');
            } catch (ValidationException $error) {
                $this->assertNotEmpty($error->errors());
            }
            $this->assertSame('super_admin', $owner->fresh()->role);
            $this->assertSame('active', $owner->fresh()->status);
            $this->assertNull($owner->fresh()->archived_at);
        }
    }

    public function test_even_the_owner_cannot_promote_or_create_another_super_admin(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        $this->actingAs($owner)->get('/admin/accounts')->assertOk()->assertDontSee('<option value="super_admin">', false);
        foreach (['admin', 'employee'] as $role) {
            $target = User::factory()->create(['role' => $role, 'status' => 'active']);
            $this->patch('/admin/manage/access/'.$target->id, ['role' => 'super_admin', 'current_password' => 'Owner123!'])
                ->assertSessionHasErrors('role');
            $this->assertSame($role, $target->fresh()->role);
            $this->assertDatabaseMissing('admin_audit_logs', ['action' => 'access_changed', 'subject' => $target->email]);
        }
        $this->post('/admin/accounts', ['first_name' => 'Second', 'last_name' => 'Owner', 'email' => 'second@example.test', 'role' => 'super_admin'])
            ->assertSessionHasErrors('role');
        $this->assertSame(1, User::where('role', 'super_admin')->count());
        $this->artisan('app:create-owner')->assertFailed();
        $this->assertSame(1, User::where('role', 'super_admin')->count());
    }

    public function test_a_backup_with_multiple_super_admins_is_rejected(): void
    {
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        // Represent a legacy backup made before the single-owner restriction.
        User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $backup = app(ShopBackup::class);
        $contents = $backup->export();
        $data = json_decode(gzdecode(base64_decode(\Illuminate\Support\Facades\Crypt::decryptString($contents))), true);
        $data['tables']['users'][1]['role'] = 'super_admin';
        $contents = \Illuminate\Support\Facades\Crypt::encryptString(base64_encode(gzencode(json_encode($data))));
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Only one Super Admin is allowed.');
        $backup->inspect($contents);
    }
}
