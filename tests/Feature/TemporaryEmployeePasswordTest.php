<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TemporaryEmployeePasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_created_employee_must_change_the_generated_password_before_using_protected_routes(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('admin.accounts.store'), [
            'first_name' => 'Jamie',
            'last_name' => 'Employee',
            'email' => 'jamie@example.com',
        ]);

        $response->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('temporary_password');

        $employee = User::where('email', 'jamie@example.com')->firstOrFail();
        $temporaryPassword = $response->getSession()->get('temporary_password');

        $this->assertSame('employee', $employee->role);
        $this->assertTrue($employee->must_change_password);
        $this->assertNotSame($temporaryPassword, $employee->password);
        $this->assertTrue(Hash::check($temporaryPassword, $employee->password));

        $this->post(route('login.submit'), [
            'username' => $employee->username,
            'password' => $temporaryPassword,
        ])->assertRedirect(route('password.change'));

        $this->get('/products')->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk();
    }

    public function test_employee_must_supply_temporary_password_and_choose_a_different_confirmed_password(): void
    {
        $employee = User::factory()->create([
            'role' => 'employee',
            'must_change_password' => true,
            'password' => 'temporary-password',
        ]);

        $this->actingAs($employee)
            ->post(route('password.change.update'), [
                'current_password' => 'incorrect-password',
                'new_password' => 'replacement-password',
                'new_password_confirmation' => 'replacement-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->post(route('password.change.update'), [
            'current_password' => 'temporary-password',
            'new_password' => 'temporary-password',
            'new_password_confirmation' => 'temporary-password',
        ])->assertSessionHasErrors('new_password');

        $this->post(route('password.change.update'), [
            'current_password' => 'temporary-password',
            'new_password' => 'replacement-password',
            'new_password_confirmation' => 'replacement-password',
        ])->assertRedirect(route('employee.dashboard'));

        $employee->refresh();
        $this->assertFalse($employee->must_change_password);
        $this->assertTrue(Hash::check('replacement-password', $employee->password));
        $this->get(route('employee.dashboard'))->assertOk()->assertSee('Your password has been changed successfully.');
    }

    public function test_admin_cannot_reset_or_change_an_employee_password(): void
    {
        $admin = $this->createAdmin();
        $employee = User::factory()->create([
            'role' => 'employee',
            'password' => 'employee-password',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)
            ->patch("/admin/accounts/{$employee->id}/reset-password")
            ->assertNotFound();

        $this->put(route('admin.accounts.update', $employee), [
            'first_name' => 'Updated',
            'last_name' => 'Employee',
            'email' => $employee->email,
            'password' => 'admin-set-password',
            'password_confirmation' => 'admin-set-password',
        ])->assertSessionHasErrors('password');

        $employee->refresh();
        $this->assertFalse($employee->must_change_password);
        $this->assertTrue(Hash::check('employee-password', $employee->password));
    }

    public function test_admin_login_and_employee_ownership_rules_are_preserved(): void
    {
        $admin = $this->createAdmin();
        $employee = User::factory()->create(['role' => 'employee']);

        $this->actingAs($employee)
            ->get(route('admin.accounts.index'))
            ->assertForbidden();

        auth()->logout();

        $this->post(route('login.submit'), [
            'username' => $admin->username,
            'password' => 'administrator-password',
        ])->assertRedirect(route('admin.dashboard'));
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => 'administrator-password',
            'role' => 'admin',
            'must_change_password' => false,
        ]);
    }
}
