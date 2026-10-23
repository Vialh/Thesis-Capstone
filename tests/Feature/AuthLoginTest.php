<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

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

        $this->post('/login', [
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
}
