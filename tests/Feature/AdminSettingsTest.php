<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_availability_checks_both_roles_and_excludes_the_current_account(): void
    {
        $other = User::factory()->create(['email' => 'taken@example.test', 'username' => 'login@example.test']);
        foreach (['admin', 'super_admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'status' => 'active']);
            $this->actingAs($user);
            $route = $role === 'admin' ? 'admin.settings.verify-email' : 'super-admin.settings.verify-email';
            if ($role === 'super_admin') {
                $this->postJson(route($route), ['email' => $user->email])->assertForbidden();
                $user->forceFill(['settings_pin' => Hash::make('012345')])->save();
                $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect();
            }
            foreach ([$other->email, $other->username, 'invalid'] as $email) {
                $this->postJson(route($route), ['email' => $email])->assertOk()->assertJson(['available' => false]);
            }
            foreach ([$user->email, 'available@example.test'] as $email) {
                $this->postJson(route($route), ['email' => $email])->assertOk()->assertJson(['available' => true]);
            }
        }
    }

    public function test_current_password_check_requires_admin_and_checks_password(): void
    {
        $this->postJson(route('admin.settings.verify-password'), [])->assertUnauthorized();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'Original123!']);
        $this->actingAs($admin)->postJson(route('admin.settings.verify-password'), ['current_password' => 'wrong'])
            ->assertOk()->assertJson(['valid' => false]);
        $this->postJson(route('admin.settings.verify-password'), ['current_password' => 'Original123!'])
            ->assertOk()->assertJson(['valid' => true])->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_admin_menu_links_to_own_settings_and_profile_save_cannot_change_access_or_another_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'Original123!']);
        $other = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $oldHash = $admin->password;
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Admin Settings')->assertDontSee('Super Admin Settings');
        $this->get('/admin/settings')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->put('/admin/settings', ['name' => 'Updated Administrator', 'email' => $admin->email,
            'current_password' => 'Original123!', 'role' => 'super_admin', 'user_id' => $other->id, 'status' => 'inactive'])
            ->assertRedirect('/admin/settings')->assertSessionHasNoErrors();
        $this->assertSame('Updated Administrator', $admin->fresh()->name);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertSame('active', $admin->fresh()->status);
        $this->assertSame($oldHash, $admin->fresh()->password);
        $this->assertNotSame('Updated Administrator', $other->fresh()->name);
        $this->get('/super-admin/settings')->assertForbidden();
    }

    public function test_admin_can_change_own_login_with_current_password_and_no_secrets_in_audit(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'Original123!']);
        $this->actingAs($admin)->put('/admin/settings', ['name' => $admin->name, 'email' => 'updated-admin@example.test',
            'current_password' => 'Original123!', 'password' => 'Different123!', 'password_confirmation' => 'Different123!'])
            ->assertRedirect('/admin/settings')->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Different123!', $admin->fresh()->password));
        $this->assertSame('updated-admin@example.test', $admin->fresh()->username);
        $log = AdminAuditLog::sole();
        $this->assertNull($log->changes);
        $this->assertStringNotContainsString('Original123!', $log->toJson());
        $this->assertStringNotContainsString('Different123!', $log->toJson());
        $this->post('/logout')->assertRedirect('/login/admin');
        $this->post('/login/admin', ['email' => 'updated-admin@example.test', 'password' => 'Different123!'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_settings_reject_wrong_password_duplicate_email_and_weak_or_mismatched_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'Original123!']);
        $other = User::factory()->create();
        $this->actingAs($admin);
        $data = ['name' => 'New Name', 'email' => $admin->email, 'current_password' => 'Original123!'];
        $this->put('/admin/settings', array_replace($data, ['current_password' => 'wrong']))
            ->assertSessionHasErrors('current_password')->assertSessionMissing('_old_input.current_password');
        $this->put('/admin/settings', array_replace($data, ['email' => $other->email]))->assertSessionHasErrors('email');
        $this->put('/admin/settings', $data + ['password_confirmation' => 'Different123!'])->assertSessionHasErrors('password');
        $this->put('/admin/settings', $data + ['password' => '', 'password_confirmation' => 'Different123!'])->assertSessionHasErrors('password');
        $this->put('/admin/settings', $data + ['password' => 'weakpassword', 'password_confirmation' => 'weakpassword'])
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $this->put('/admin/settings', $data + ['password' => 'Different123!', 'password_confirmation' => 'Mismatch123!'])
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password_confirmation');
        $this->assertNotSame('New Name', $admin->fresh()->name);
        $this->assertTrue(Hash::check('Original123!', $admin->fresh()->password));
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_guests_employees_and_super_admins_do_not_use_admin_only_settings(): void
    {
        $this->get('/admin/settings')->assertRedirect('/login');
        foreach (['employee', 'super_admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'active']));
            $this->get('/admin/settings')->assertForbidden();
            $this->put('/admin/settings', [])->assertForbidden();
            $page = $this->get('/dashboard')->assertOk();
            $page->assertDontSee('href="'.route('admin.settings').'"', false);
            if ($role === 'super_admin') $page->assertSee('Super Admin Settings');
        }
    }
}
