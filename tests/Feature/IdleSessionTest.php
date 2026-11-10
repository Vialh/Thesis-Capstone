<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdleSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_session_expires_at_three_minutes_before_a_request_can_renew_it(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($user)->withSession(['user_last_activity' => now()->timestamp - 180])
            ->postJson(route('session.activity'), ['idle_seconds' => 0])
            ->assertUnauthorized();
        $this->assertGuest();
        $this->assertFalse(session()->has('user_last_activity'));
    }

    public function test_activity_updates_the_server_clock_to_the_last_user_interaction(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $now = now()->startOfSecond();
        $this->travelTo($now);
        $this->actingAs($user)->withSession(['user_last_activity' => $now->timestamp - 100])
            ->postJson(route('session.activity'), ['idle_seconds' => 12])
            ->assertNoContent()
            ->assertSessionHas('user_last_activity', $now->timestamp - 12);
    }

    public function test_background_requests_do_not_renew_the_idle_deadline(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $lastActivity = now()->timestamp - 100;
        $this->actingAs($user)->withSession(['user_last_activity' => $lastActivity])
            ->getJson('/')
            ->assertRedirect()
            ->assertSessionHas('user_last_activity', $lastActivity);
    }

    public function test_expired_page_requests_redirect_to_the_correct_sign_in_page(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($user)->withSession(['user_last_activity' => now()->timestamp - 181])
            ->get('/')
            ->assertRedirect(route('login.admin'));
        $this->assertGuest();
    }
}
