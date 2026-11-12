<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_password_check_requires_unlocked_super_admin_settings(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Original123!']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $this->actingAs($owner)->postJson(route('super-admin.settings.verify-password'), ['current_password' => 'Original123!'])->assertForbidden();
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect();
        $this->postJson(route('super-admin.settings.verify-password'), ['current_password' => 'wrong'])->assertOk()->assertJson(['valid' => false]);
        $this->postJson(route('super-admin.settings.verify-password'), ['current_password' => 'Original123!'])->assertOk()->assertJson(['valid' => true]);
    }

    public function test_name_email_password_and_pin_changes_work_through_login_and_settings(): void
    {
        $owner = User::factory()->create(['name' => 'Original Owner', 'email' => 'original@example.test', 'role' => 'super_admin', 'status' => 'active', 'password' => 'OriginalPassword123!']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $this->actingAs($owner);

        // Save a name change without supplying a replacement password.
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->put(route('super-admin.settings.update'), ['name' => 'Renamed Owner', 'email' => $owner->email, 'current_password' => 'OriginalPassword123!'])
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasNoErrors();
        $this->get('/dashboard')->assertOk()->assertSee('Renamed Owner');
        $this->assertTrue(Hash::check('OriginalPassword123!', $owner->fresh()->password));

        // Change only the email and verify that it becomes the login address.
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->put(route('super-admin.settings.update'), ['name' => 'Renamed Owner', 'email' => 'renamed@example.test', 'current_password' => 'OriginalPassword123!'])
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasNoErrors();
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login.admin.submit'), ['email' => 'original@example.test', 'password' => 'OriginalPassword123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.admin.submit'), ['email' => 'renamed@example.test', 'password' => 'OriginalPassword123!'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($owner);

        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->put(route('super-admin.settings.update'), ['name' => 'Renamed Owner', 'email' => 'renamed@example.test', 'current_password' => 'OriginalPassword123!', 'password' => 'ReplacementPassword123!', 'password_confirmation' => 'ReplacementPassword123!'])
            ->assertRedirect(route('admin.dashboard'))->assertSessionHasNoErrors();
        $this->post(route('logout'))->assertRedirect();
        $this->post(route('login.admin.submit'), ['email' => 'renamed@example.test', 'password' => 'OriginalPassword123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post(route('login.admin.submit'), ['email' => 'renamed@example.test', 'password' => 'ReplacementPassword123!'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($owner);

        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->put(route('super-admin.settings.pin'), ['current_password' => 'ReplacementPassword123!', 'pin' => '001234', 'pin_confirmation' => '001234'])
            ->assertRedirect(route('super-admin.settings'))->assertSessionHasNoErrors();
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertSessionHasErrors('pin');
        $this->post(route('super-admin.settings.unlock'), ['pin' => '001234'])->assertRedirect(route('super-admin.settings.edit'));
        $this->get(route('super-admin.settings.edit'))->assertOk()->assertSee('renamed@example.test')->assertSee('Renamed Owner');
        $this->get(route('admin.accounts.index'))->assertOk()->assertDontSee('renamed@example.test');
        $this->get(route('admin.manage.index'))->assertOk()->assertDontSee('Change my password');
    }

    public function test_invalid_profile_changes_do_not_modify_the_account(): void
    {
        $owner = User::factory()->create(['name' => 'Original Owner', 'email' => 'original@example.test', 'role' => 'super_admin', 'status' => 'active', 'password' => 'OriginalPassword123!']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $this->actingAs($owner)->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $data = ['name' => 'Changed', 'email' => 'changed@example.test', 'current_password' => 'OriginalPassword123!'];
        foreach ([['name' => ''], ['email' => 'invalid'], ['password_confirmation' => 'NewPassword123!'], ['password' => '', 'password_confirmation' => 'NewPassword123!'], ['password' => 'short', 'password_confirmation' => 'short'], ['password' => 'NewPassword123!', 'password_confirmation' => 'Different123!']] as $invalid) {
            $this->put(route('super-admin.settings.update'), array_replace($data, $invalid))->assertSessionHasErrors();
            $this->assertSame('Original Owner', $owner->fresh()->name);
            $this->assertSame('original@example.test', $owner->fresh()->email);
            $this->assertTrue(Hash::check('OriginalPassword123!', $owner->fresh()->password));
        }
    }

    public function test_only_super_admin_can_see_or_access_settings(): void
    {
        $this->get(route('super-admin.settings'))->assertRedirect('/login');
        foreach (['admin', 'employee'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'active']));
            $this->get('/dashboard')->assertDontSee('Super Admin Settings');
            $this->get(route('super-admin.settings'))->assertForbidden();
            $this->get(route('super-admin.settings.edit'))->assertForbidden();
            $this->post(route('super-admin.settings.unlock'), [])->assertForbidden();
            $this->put(route('super-admin.settings.update'), [])->assertForbidden();
            $this->put(route('super-admin.settings.pin'), [])->assertForbidden();
            $this->get(route('super-admin.settings.pin.forgot'))->assertForbidden();
            $this->post(route('super-admin.settings.pin.reset'), [])->assertForbidden();
        }
    }

    public function test_pin_setup_requires_password_and_six_matching_digits_and_cannot_overwrite_pin(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $this->actingAs($owner)->get('/dashboard')->assertSee('Super Admin Settings');
        $this->get(route('super-admin.settings.edit'))->assertRedirect(route('super-admin.settings'));
        $this->post(route('super-admin.settings.unlock'), ['current_password' => 'wrong', 'pin' => '012345', 'pin_confirmation' => '012345'])->assertSessionHasErrors('current_password');
        $this->assertNull($owner->fresh()->settings_pin);
        $this->post(route('super-admin.settings.unlock'), ['current_password' => 'OwnerPassword123!', 'pin' => '12345', 'pin_confirmation' => '12345'])->assertSessionHasErrors('pin');
        $this->assertArrayNotHasKey('pin', session()->getOldInput());
        $this->post(route('super-admin.settings.unlock'), ['current_password' => 'OwnerPassword123!', 'pin' => '012345', 'pin_confirmation' => '012346'])->assertSessionHasErrors('pin');
        $this->post(route('super-admin.settings.unlock'), ['current_password' => 'OwnerPassword123!', 'pin' => '012345', 'pin_confirmation' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->assertTrue(Hash::check('012345', $owner->fresh()->settings_pin));
        $this->assertArrayNotHasKey('settings_pin', $owner->fresh()->toArray());
        $this->get(route('super-admin.settings.edit'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('super-admin.settings'))->assertOk()->assertSee('Enter your six-digit PIN');
        $this->get(route('super-admin.settings.edit'))->assertRedirect(route('super-admin.settings'));
        $this->post(route('super-admin.settings.unlock'), ['current_password' => 'OwnerPassword123!', 'pin' => '999999', 'pin_confirmation' => '999999'])->assertSessionHasErrors('pin');
        $this->assertTrue(Hash::check('012345', $owner->fresh()->settings_pin));
    }

    public function test_unlock_update_expiry_and_attempt_limit(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $other = User::factory()->create(['email' => 'taken@example.test']);
        $this->actingAs($owner);
        $data = ['name' => 'Updated Owner', 'email' => 'newowner@example.test', 'current_password' => 'OwnerPassword123!', 'password' => 'NewOwnerPassword123!', 'password_confirmation' => 'NewOwnerPassword123!'];
        $this->put(route('super-admin.settings.update'), $data)->assertRedirect(route('super-admin.settings'));
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->put(route('super-admin.settings.update'), array_replace($data, ['email' => $other->email]))->assertSessionHasErrors('email');
        $this->put(route('super-admin.settings.update'), array_replace($data, ['current_password' => 'wrong']))->assertSessionHasErrors('current_password');
        $this->put(route('super-admin.settings.update'), $data)->assertRedirect(route('admin.dashboard'));
        $owner->refresh();
        $this->assertSame('Updated Owner', $owner->name);
        $this->assertSame('newowner@example.test', $owner->email);
        $this->assertSame($owner->email, $owner->username);
        $this->assertTrue(Hash::check('NewOwnerPassword123!', $owner->password));
        $this->assertSame('super_admin', $owner->role);
        $this->get(route('super-admin.settings.edit'))->assertRedirect(route('super-admin.settings'));
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->travel(6)->minutes();
        $this->withSession(['user_last_activity' => now()->timestamp]);
        $this->put(route('super-admin.settings.update'), $data)->assertRedirect(route('super-admin.settings'));
        for ($i = 0; $i < 5; $i++) $this->post(route('super-admin.settings.unlock'), ['pin' => '999999'])->assertSessionHasErrors('pin');
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertSessionHasErrors('pin');
        $this->travel(6)->minutes();
        $this->withSession(['user_last_activity' => now()->timestamp]);
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
    }

    public function test_change_pin_requires_unlocked_settings_password_and_matching_six_digits(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $this->actingAs($owner);
        $data = ['current_password' => 'OwnerPassword123!', 'pin' => '001234', 'pin_confirmation' => '001234'];
        $this->put(route('super-admin.settings.pin'), $data)->assertRedirect(route('super-admin.settings'));
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->get(route('super-admin.settings.edit'))->assertOk()->assertSee('Change PIN');
        $this->put(route('super-admin.settings.pin'), array_replace($data, ['current_password' => 'wrong']))->assertSessionHasErrors('current_password');
        $this->put(route('super-admin.settings.pin'), array_replace($data, ['pin' => '12345']))->assertSessionHasErrors('pin');
        $this->put(route('super-admin.settings.pin'), array_replace($data, ['pin_confirmation' => '123456']))->assertSessionHasErrors('pin');
        $this->assertTrue(Hash::check('012345', $owner->fresh()->settings_pin));
        $this->assertArrayNotHasKey('pin', session()->getOldInput());
        $this->assertArrayNotHasKey('pin_confirmation', session()->getOldInput());
        // The endpoint limits password attempts to five per five minutes.
        $this->travel(6)->minutes();
        $this->withSession(['user_last_activity' => now()->timestamp]);
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->put(route('super-admin.settings.pin'), $data)->assertRedirect(route('super-admin.settings'));
        $this->assertTrue(Hash::check('001234', $owner->fresh()->settings_pin));
        $this->get(route('super-admin.settings.edit'))->assertRedirect(route('super-admin.settings'));
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertSessionHasErrors('pin');
        $this->post(route('super-admin.settings.unlock'), ['pin' => '001234'])->assertRedirect(route('super-admin.settings.edit'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'account_pin_changed']);
    }

    public function test_forgot_pin_resets_with_password_without_knowing_old_pin(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $this->actingAs($owner)->get(route('super-admin.settings'))->assertOk()->assertSee('Forgot PIN?');
        $this->get(route('super-admin.settings.pin.forgot'))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $data = ['current_password' => 'OwnerPassword123!', 'pin' => '001234', 'pin_confirmation' => '001234'];
        $this->post(route('super-admin.settings.pin.reset'), array_replace($data, ['current_password' => 'wrong']))->assertSessionHasErrors('current_password');
        $this->post(route('super-admin.settings.pin.reset'), array_replace($data, ['pin' => '12345']))->assertSessionHasErrors('pin');
        $this->post(route('super-admin.settings.pin.reset'), array_replace($data, ['pin_confirmation' => '999999']))->assertSessionHasErrors('pin');
        $this->assertTrue(Hash::check('012345', $owner->fresh()->settings_pin));
        $this->assertArrayNotHasKey('pin', session()->getOldInput());
        $this->post(route('super-admin.settings.pin.reset'), $data)->assertRedirect(route('super-admin.settings'))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('001234', $owner->fresh()->settings_pin));
        $this->get(route('super-admin.settings.edit'))->assertRedirect(route('super-admin.settings'));
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertSessionHasErrors('pin');
        $this->post(route('super-admin.settings.unlock'), ['pin' => '001234'])->assertRedirect(route('super-admin.settings.edit'));
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'account_pin_reset']);
        $this->post(route('super-admin.settings.pin.reset'), array_replace($data, ['current_password' => 'wrong']))->assertSessionHasErrors('current_password');
        $this->postJson(route('super-admin.settings.pin.reset'), $data)->assertStatus(429);
    }

    public function test_switching_away_locks_settings_and_blocks_writes_until_pin_is_entered_again(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $name = $owner->name;
        $this->actingAs($owner)->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect();
        $token = session('super_admin_settings_lock_token');
        $this->get(route('super-admin.settings.edit'))->assertOk()->assertSee('data-super-settings-lock', false)
            ->assertSee($token)->assertSee('super-admin-settings-lock.js');
        $this->post(route('super-admin.settings.lock'), ['lock_token' => $token])->assertNoContent()
            ->assertSessionMissing('super_admin_settings_until')->assertSessionMissing('super_admin_settings_pin_hash')
            ->assertSessionMissing('super_admin_settings_lock_token');
        $this->get(route('super-admin.settings.edit'))->assertRedirect(route('super-admin.settings'));
        $this->put(route('super-admin.settings.update'), [
            'name' => 'Should not save', 'email' => $owner->email, 'current_password' => 'Owner123!',
        ])->assertRedirect(route('super-admin.settings'));
        $this->put(route('super-admin.settings.pin'), [
            'current_password' => 'Owner123!', 'pin' => '654321', 'pin_confirmation' => '654321',
        ])->assertRedirect(route('super-admin.settings'));
        $this->assertSame($name, $owner->fresh()->name);
        $this->assertTrue(Hash::check('012345', $owner->fresh()->settings_pin));
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345'])->assertRedirect(route('super-admin.settings.edit'));
        $this->get(route('super-admin.settings.edit'))->assertOk();
    }

    public function test_a_delayed_lock_request_from_an_older_unlock_does_not_lock_the_new_unlock(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $owner->forceFill(['settings_pin' => Hash::make('012345')])->save();
        $this->actingAs($owner)->post(route('super-admin.settings.unlock'), ['pin' => '012345']);
        $oldToken = session('super_admin_settings_lock_token');
        $this->post(route('super-admin.settings.unlock'), ['pin' => '012345']);
        $newToken = session('super_admin_settings_lock_token');
        $this->assertNotSame($oldToken, $newToken);
        $this->post(route('super-admin.settings.lock'), ['lock_token' => $oldToken])->assertNoContent();
        $this->get(route('super-admin.settings.edit'))->assertOk()->assertSessionHas('super_admin_settings_lock_token', $newToken);
    }

    public function test_only_an_authenticated_super_admin_can_lock_settings(): void
    {
        $this->post(route('super-admin.settings.lock'), ['lock_token' => 'probe'])->assertRedirect(route('login'));
        foreach (['employee', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'active']))
                ->post(route('super-admin.settings.lock'), ['lock_token' => 'probe'])->assertForbidden();
        }
    }
}
