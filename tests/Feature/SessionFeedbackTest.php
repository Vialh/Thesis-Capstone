<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\PasswordRecoveryStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SessionFeedbackTest extends TestCase
{
    use RefreshDatabase;

    public function test_error_pages_and_json_preserve_the_correct_sign_in_destination(): void
    {
        Route::middleware('web')->get('/feedback-expired-form', fn () => abort(419));
        foreach (['admin' => 'login.admin', 'super_admin' => 'login.admin', 'employee' => 'login'] as $role => $login) {
            $this->actingAs(User::factory()->create(['role' => $role, 'status' => 'active']));
            $this->get('/feedback-expired-form')->assertStatus(419)->assertSee('href="'.route($login).'"', false);
            $this->getJson('/feedback-expired-form')->assertStatus(419)->assertJsonPath('login_url', route($login));
        }
    }

    public function test_search_expiry_logs_out_admin_and_retains_admin_sign_in_for_the_next_error_page(): void
    {
        Route::middleware('web')->get('/feedback-expired-form', fn () => abort(419));
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->withSession(['user_last_activity' => now()->timestamp - 181])
            ->getJson('/sales?search=paper')->assertUnauthorized()->assertJsonPath('login_url', route('login.admin'));
        $this->assertGuest();
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());
        $this->get('/feedback-expired-form')->assertStatus(419)->assertSee('href="'.route('login.admin').'"', false);
        $this->getJson('/raw-materials/options?search=paper')->assertUnauthorized()
            ->assertJsonPath('login_url', route('login.admin'));
        $this->get('/products')->assertRedirect(route('login.admin'));
    }

    public function test_expired_mark_as_read_does_not_change_notifications_but_confirmed_request_does(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $admin->notify(new PasswordRecoveryStatus('Test unread notification', true));
        $this->actingAs($admin)->withSession(['user_last_activity' => now()->timestamp - 181])
            ->postJson('/notifications/read')->assertUnauthorized()->assertJsonPath('login_url', route('login.admin'));
        $this->assertGuest();
        $this->assertSame(1, $admin->unreadNotifications()->count());
        $this->actingAs($admin)->withSession(['user_last_activity' => now()->timestamp])
            ->postJson('/notifications/read')->assertNoContent();
        $this->assertSame(0, $admin->unreadNotifications()->count());
    }

    public function test_archived_admin_search_is_denied_with_correct_sign_in_and_no_external_redirect(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'inactive']);
        $this->actingAs($admin)->getJson('/raw-materials/options?search=paper')->assertUnauthorized()
            ->assertJsonPath('login_url', route('login.admin'));
        $this->assertGuest();
        Route::middleware('web')->get('/feedback-expired-form', fn () => abort(419));
        $this->withSession(['login_route' => 'https://untrusted.example'])->getJson('/feedback-expired-form')
            ->assertStatus(419)->assertJsonPath('login_url', route('login'));
    }
}
