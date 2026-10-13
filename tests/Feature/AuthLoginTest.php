<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_log_in_with_email_or_username(): void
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
            'username' => 'admin@camayo.com',
            'password' => '321admin',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }
}
