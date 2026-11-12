<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Regression checks for the weaknesses reproduced in the local assessment. */
class PenetrationAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_forwarded_address_rotation_cannot_bypass_login_lockout(): void
    {
        $data = ['email' => 'probe@example.test', 'password' => 'incorrect'];
        for ($i = 0; $i < 6; $i++) {
            $this->withHeader('X-Forwarded-For', '192.0.2.10')->postJson('/login', $data)->assertStatus(302);
        }
        $this->withHeader('X-Forwarded-For', '192.0.2.10')->postJson('/login', $data)->assertStatus(429);
        $this->withHeader('X-Forwarded-For', '192.0.2.11')->postJson('/login', $data)->assertStatus(429);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.12'])->postJson('/login', $data)->assertStatus(429);
    }

    public function test_public_recovery_has_the_same_response_for_known_unknown_and_pending_accounts(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->post('/forgot-password', ['email' => 'absent@example.test'])->assertSessionHasNoErrors()->assertSessionHas('success');
        $message = session('success');
        $this->flushSession();
        $this->post('/forgot-password', ['email' => $employee->email])->assertSessionHasNoErrors()->assertSessionHas('success', $message);
        $this->post('/forgot-password', ['email' => $employee->email])->assertSessionHasNoErrors()->assertSessionHas('success', $message);
        $this->assertDatabaseCount('password_recovery_requests', 1);
        $employee->update(['status' => 'inactive']);
        $this->post('/forgot-password', ['email' => $employee->email])->assertSessionHasNoErrors()->assertSessionHas('success', $message);
    }

    public function test_owner_password_attempt_limit_is_shared_across_sensitive_actions(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($owner);
        for ($i = 0; $i < 6; $i++) {
            $this->patch('/admin/manage/access/'.$employee->id, ['role' => 'admin', 'current_password' => 'wrong'])
                ->assertStatus(302)->assertSessionHasErrors('current_password');
        }
        $this->patchJson('/admin/manage/access/'.$employee->id, ['role' => 'admin', 'current_password' => 'wrong'])
            ->assertStatus(429)->assertHeader('Retry-After');
        $this->putJson('/admin/manage/password', ['current_password' => 'wrong'])->assertStatus(429);
        $this->postJson('/admin/manage/backups/restore', ['current_password' => 'wrong'])->assertStatus(429);
        $this->travel(301)->seconds();
        $this->withSession(['user_last_activity' => now()->timestamp])->patch('/admin/manage/access/'.$employee->id, ['role' => 'admin', 'current_password' => 'wrong'])
            ->assertStatus(302)->assertSessionHasErrors('current_password');
        $this->assertSame('employee', $employee->fresh()->role);
    }

    public function test_admin_account_edit_requires_password_confirmation_for_email_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'Admin123!']);
        $originalEmail = $admin->email;
        $this->actingAs($admin)->put('/admin/settings', ['name' => 'Changed Admin', 'email' => 'changed@example.test'])
            ->assertSessionHasErrors('current_password');
        $this->flushSession();
        $this->put('/admin/accounts/'.$admin->id, ['first_name' => 'Changed', 'last_name' => 'Admin', 'email' => 'changed@example.test'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame($originalEmail, $admin->fresh()->email);
        $this->put('/admin/accounts/'.$admin->id, ['first_name' => 'Changed', 'last_name' => 'Admin', 'email' => 'changed@example.test', 'current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame($originalEmail, $admin->fresh()->email);
        $this->flushSession();
        $this->put('/admin/accounts/'.$admin->id, ['first_name' => 'Changed', 'last_name' => 'Admin', 'email' => 'changed@example.test', 'current_password' => 'Admin123!'])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.accounts.index'));
        $this->assertSame('changed@example.test', $admin->fresh()->email);
    }

    public function test_untrusted_forwarded_host_and_scheme_are_ignored(): void
    {
        $this->withHeaders(['X-Forwarded-Host' => 'attacker.example', 'X-Forwarded-Proto' => 'https'])
            ->get('/login')->assertOk()->assertDontSee('attacker.example');
        $this->assertFalse(request()->isSecure());
    }

    public function test_configured_proxy_works_but_client_address_rotation_still_cannot_reset_account_budget(): void
    {
        config(['trustedproxy.proxies' => ['192.0.2.100']]);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.100'])
            ->withHeaders(['X-Forwarded-For' => '198.51.100.10', 'X-Forwarded-Proto' => 'https'])
            ->get('/login')->assertOk();
        $this->assertSame('198.51.100.10', request()->ip());
        $this->assertTrue(request()->isSecure());

        for ($i = 0; $i < 6; $i++) {
            $this->withHeader('X-Forwarded-For', '198.51.100.'.($i + 10))
                ->postJson('/login/admin', ['email' => 'owner@example.test', 'password' => 'wrong'])->assertStatus(302);
        }
        $this->withHeader('X-Forwarded-For', '198.51.100.99')
            ->postJson('/login/admin', ['email' => 'owner@example.test', 'password' => 'wrong'])->assertStatus(429);
    }
}
