<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_employee_with_generated_password_shown_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->get(route('admin.accounts.create'))->assertOk()
            ->assertSee('A temporary password is generated for you.')
            ->assertDontSee('name="password"', false);
        $this->post(route('admin.accounts.store'), [
            'first_name' => 'New', 'last_name' => 'Employee', 'email' => 'new@example.test',
            'password' => 'chosen-by-client', 'role' => 'admin',
        ])->assertRedirect(route('admin.accounts.index'))->assertSessionHasNoErrors();

        $encrypted = session('temporary_password');
        $temporary = Crypt::decryptString($encrypted);
        $employee = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame(20, strlen($temporary));
        $this->assertNotSame($encrypted, $temporary);
        $this->assertTrue(Hash::check($temporary, $employee->password));
        $this->assertFalse(Hash::check('chosen-by-client', $employee->password));
        $this->assertTrue($employee->must_change_password);
        $this->assertSame('employee', $employee->role);
        $this->get(route('admin.accounts.index'))->assertOk()->assertSee($temporary)
            ->assertSee('Copy password')->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('admin.accounts.index'))->assertOk()->assertDontSee($temporary)
            ->assertDontSee('Temporary password — copy it now');
    }

    public function test_first_login_requires_change_before_any_workspace_access(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Temporary-Password-1', 'must_change_password' => true]);
        $this->post('/login', ['username' => $user->email, 'password' => 'Temporary-Password-1'])->assertRedirect(route('password.change'));
        foreach (['/dashboard', '/employee/dashboard', '/products', '/sales', '/raw-materials'] as $url) {
            $this->get($url)->assertRedirect(route('password.change'));
        }
        $this->post('/products', [])->assertRedirect(route('password.change'));
        $this->get('/login')->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk()->assertSee('Choose your password.');
        $this->post(route('password.change.store'), [
            'current_password' => 'Temporary-Password-1', 'password' => 'My-new-password-2', 'password_confirmation' => 'My-new-password-2',
        ])->assertRedirect(route('employee.dashboard'))->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('My-new-password-2', $user->fresh()->password));
        $this->assertFalse(Hash::check('Temporary-Password-1', $user->fresh()->password));
        $this->get('/employee/dashboard')->assertOk()->assertSee('Your password has been changed successfully.');

        $this->post('/logout');
        $this->post('/login', ['username' => $user->email, 'password' => 'My-new-password-2'])->assertRedirect(route('employee.dashboard'));
    }

    public function test_password_change_checks_current_password_difference_length_and_confirmation(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Temporary-Password-1', 'must_change_password' => true]);
        $this->actingAs($user);
        $this->post(route('password.change.store'), [
            'current_password' => 'wrong', 'password' => 'Replacement-Password-2', 'password_confirmation' => 'Replacement-Password-2',
        ])->assertSessionHasErrors('current_password');
        $this->post(route('password.change.store'), [
            'current_password' => 'Temporary-Password-1', 'password' => 'Temporary-Password-1', 'password_confirmation' => 'Temporary-Password-1',
        ])->assertSessionHasErrors('password');
        $this->post(route('password.change.store'), [
            'current_password' => 'Temporary-Password-1', 'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->must_change_password);
        $this->assertTrue(Hash::check('Temporary-Password-1', $user->fresh()->password));
    }

    public function test_existing_users_are_unaffected_and_employee_cannot_create_accounts(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($user)->get('/employee/dashboard')->assertOk();
        $this->get(route('password.change'))->assertRedirect(route('employee.dashboard'));
        $this->post(route('admin.accounts.store'), ['first_name' => 'Unauthorized'])->assertForbidden();
        $this->post('/logout')->assertRedirect(route('login'));
        $this->get(route('password.change'))->assertRedirect(route('login'));
    }
}
