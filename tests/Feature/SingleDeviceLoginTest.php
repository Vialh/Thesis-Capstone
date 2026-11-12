<?php

namespace Tests\Feature;

use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SingleDeviceLoginTest extends TestCase
{
    use RefreshDatabase;

    private function anotherDevice(): void
    {
        $this->flushSession();
        $this->app['auth']->forgetGuards();
    }

    public function test_normal_login_pages_do_not_show_the_account_in_use_modal(): void
    {
        foreach (['/login', '/login/admin'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('data-account-in-use-dialog', false);
        }
    }

    public function test_a_second_device_is_blocked_for_every_role_without_ending_the_first_login(): void
    {
        foreach (['employee', 'admin', 'super_admin'] as $role) {
            $this->anotherDevice();
            $user = User::factory()->create(['role' => $role, 'status' => 'active', 'password' => 'Original123!']);
            $url = $role === 'employee' ? '/login' : '/login/admin';
            $credentials = ['email' => $user->email, 'password' => 'Original123!'];
            $this->post($url, $credentials)->assertSessionHasNoErrors()->assertRedirect();
            $first = session()->all();
            $id = session('login_log_id');
            $this->anotherDevice();
            $blocked = $this->from($url)->post($url, $credentials)->assertRedirect($url)->assertSessionHasErrors('email')->assertSessionHas('account_in_use', true);
            $this->assertGuest();
            $this->assertSame(1, LoginLog::where('user_id', $user->id)->count());
            $this->assertNull(LoginLog::findOrFail($id)->signed_out_at);
            $this->withCookie(config('session.cookie'), $blocked->getCookie(config('session.cookie'))->getValue())
                ->get($url)->assertOk()->assertSee('data-account-in-use-dialog', false)
                ->assertSee('Account already signed in')->assertSee('Got it');
            $this->anotherDevice();
            $this->withSession($first)->get('/dashboard')->assertOk();
            $this->assertAuthenticatedAs($user);
            $this->post('/logout')->assertRedirect();
            $this->anotherDevice();
            $this->post($url, $credentials)->assertSessionHasNoErrors()->assertRedirect();
            $this->assertAuthenticatedAs($user);
        }
    }

    public function test_an_abandoned_session_expires_and_cannot_resume_after_another_device_signs_in(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Original123!']);
        $credentials = ['email' => $user->email, 'password' => 'Original123!'];
        $this->post('/login', $credentials)->assertSessionHasNoErrors();
        $first = session()->all();
        $firstId = session('login_log_id');
        $this->travel(180)->seconds();
        $this->anotherDevice();
        $this->post('/login', $credentials)->assertSessionHasNoErrors();
        $secondId = session('login_log_id');
        $this->assertNotSame($firstId, $secondId);
        $this->assertNotNull(LoginLog::findOrFail($firstId)->signed_out_at);
        $this->anotherDevice();
        // Even a delayed old request with a fresh local idle timer cannot revive its closed login.
        $this->withSession(array_replace($first, ['user_last_activity' => now()->timestamp]))
            ->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull(LoginLog::findOrFail($secondId)->signed_out_at);
    }

    public function test_background_requests_do_not_extend_the_device_reservation(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Original123!']);
        $this->post('/login', ['email' => $user->email, 'password' => 'Original123!']);
        $id = session('login_log_id');
        $activity = LoginLog::findOrFail($id)->updated_at->timestamp;
        $this->travel(120)->seconds();
        $this->getJson('/dashboard')->assertOk();
        $this->assertSame($activity, LoginLog::findOrFail($id)->updated_at->timestamp);
    }
}
