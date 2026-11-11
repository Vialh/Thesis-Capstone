<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_and_admin_login_limits_last_five_minutes(): void
    {
        $this->travelTo(now()->startOfSecond());
        foreach (['/login', '/login/admin'] as $path) {
            $data = ['email' => 'lockout@example.test', 'password' => 'incorrect'];
            for ($attempt = 0; $attempt < 6; $attempt++) $this->postJson($path, $data)->assertSessionHasErrors('email');
            $this->postJson($path, $data)->assertStatus(429)->assertHeader('Retry-After', '300')
                ->assertJsonPath('retry_after', 300);
            $this->travel(61)->seconds();
            $this->postJson($path, $data)->assertStatus(429)->assertHeader('Retry-After', '239');
            $this->travel(239)->seconds();
            $this->postJson($path, $data)->assertStatus(302)->assertSessionHasErrors('email');
        }
    }

    public function test_admin_can_log_in_with_email(): void
    {
        User::factory()->create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@camayo.com',
            'password' => '321admin',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->post('/login/admin', [
            'email' => 'admin@camayo.com',
            'password' => '321admin',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_login_requires_an_email_and_does_not_accept_a_username(): void
    {
        User::factory()->create(['username' => 'admin', 'email' => 'admin@camayo.com', 'password' => '321admin', 'role' => 'admin', 'status' => 'active']);
        $this->post('/login', ['username' => 'admin', 'password' => '321admin'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'admin', 'password' => '321admin'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_failed_login_preserves_email_and_uses_an_email_error(): void
    {
        $this->post('/login', ['email' => 'unknown@example.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email')->assertSessionHasInput('email', 'unknown@example.test');
        $this->assertGuest();
    }
    public function test_each_login_page_posts_to_its_own_endpoint(): void
    {
        $this->get('/login')->assertOk()->assertSee('Employee sign in')->assertSee(route('login.submit'));
        $this->get('/login/admin')->assertOk()->assertSee('Admin sign in')->assertSee(route('login.admin.submit'));
    }

    public function test_accounts_cannot_use_the_other_roles_login_even_with_a_forged_role(): void
    {
        foreach (['admin' => '/login', 'employee' => '/login/admin'] as $role => $path) {
            $user = User::factory()->create(['role' => $role, 'status' => 'active', 'password' => 'Password123!']);
            $this->post($path, ['email' => $user->email, 'password' => 'Password123!', 'role' => $role])
                ->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->assertDatabaseCount('login_logs', 0);
    }

    public function test_employee_can_sign_in_and_admin_signs_out_to_admin_login(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Password123!']);
        $this->post('/login', ['email' => $employee->email, 'password' => 'Password123!'])
            ->assertRedirect(route('employee.dashboard'));
        $this->assertAuthenticatedAs($employee);
        $this->post('/logout')->assertRedirect('/login');

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'Password123!']);
        $this->post('/login/admin', ['email' => $admin->email, 'password' => 'Password123!'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post('/logout')->assertRedirect('/login/admin');
    }
}
