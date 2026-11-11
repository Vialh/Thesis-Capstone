<?php

namespace Tests\Feature;

use App\Models\PasswordRecoveryRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecoveryFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_heartbeat_does_not_consume_recovery_errors_before_the_redirect_lands(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $entry = PasswordRecoveryRequest::create(['user_id' => $employee->id]);
        $this->actingAs($owner)->from('/admin/password-recovery')->post('/admin/password-recovery/'.$entry->id, [
            'decision' => 'reject', 'current_password' => 'incorrect',
        ])->assertSessionHasErrors('current_password');
        $expectedErrors = session('errors')->getBag('default')->getMessages();
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $this->postJson('/session/activity', ['idle_seconds' => 0])->assertNoContent()
            ->assertSessionHasErrors('current_password');
        $this->assertSame($expectedErrors, session('errors')->getBag('default')->getMessages());
        $this->assertSame('pending', $entry->fresh()->status);
        $this->assertSame((string) $entry->id, session()->getOldInput('_recovery_id'));
        $this->assertArrayNotHasKey('current_password', session()->getOldInput());
        $this->get('/admin/password-recovery')->assertOk()->assertSee('The password is incorrect.');
        $this->assertFalse(session()->has('errors'), 'Normal navigation should consume the feedback.');
    }

    public function test_background_requests_preserve_one_time_recovery_password_until_navigation(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OwnerPassword123!']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $entry = PasswordRecoveryRequest::create(['user_id' => $employee->id]);
        $this->actingAs($owner)->post('/admin/password-recovery/'.$entry->id, [
            'decision' => 'approve', 'current_password' => 'OwnerPassword123!',
        ])->assertSessionHasNoErrors();
        $encrypted = session('recovery_password');
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $temporary = \Illuminate\Support\Facades\Crypt::decryptString($encrypted);
        $this->postJson('/session/activity', ['idle_seconds' => 0])->assertNoContent()
            ->assertSessionHas('recovery_password', $encrypted);
        $this->getJson('/sales')->assertOk()->assertSessionHas('recovery_password', $encrypted);
        $this->get('/admin/password-recovery')->assertOk()->assertViewHas('temporaryPassword', $temporary);
        $this->get('/admin/password-recovery')->assertOk()->assertViewHas('temporaryPassword', null);
    }
}
