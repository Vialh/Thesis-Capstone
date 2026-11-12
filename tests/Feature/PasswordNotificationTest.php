<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasswordNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_password_changes_notify_only_the_account_owner(): void
    {
        $owner = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Temporary123!', 'must_change_password' => true]);
        $other = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($owner)->get('/change-password')->assertOk()->assertSee('password-setup.css');
        $this->post('/change-password', ['current_password' => 'Temporary123!', 'password' => 'MyNewPassword123!', 'password_confirmation' => 'MyNewPassword123!'])->assertSessionHasNoErrors();
        $this->assertSame(1, $owner->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());
        $this->get('/employee/dashboard')->assertOk()->assertSee('Your password was changed successfully.');
        $this->post('/logout');
        $this->post('/login/admin', ['email' => $other->email, 'password' => 'password'])->assertSessionHasNoErrors();
        $this->get('/products')->assertOk()->assertDontSee('Your password was changed successfully.');
        $this->post('/notifications/read');
        $this->assertSame(1, $owner->unreadNotifications()->count());
        $this->post('/logout');
        $this->post('/login', ['email' => $owner->email, 'password' => 'MyNewPassword123!'])->assertSessionHasNoErrors();
        $this->post('/notifications/read');
        $this->assertSame(0, $owner->unreadNotifications()->count());
        $this->assertStringNotContainsString('MyNewPassword123!', json_encode($owner->notifications()->first()->data));
    }

    public function test_admin_password_change_notifies_only_that_admin(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'OldPassword123!']);
        $other = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->put('/admin/manage/password', ['current_password' => 'OldPassword123!', 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'])->assertSessionHasNoErrors();
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $other->notifications()->count());
        $this->get('/admin/manage')->assertOk()->assertSee('Your password was changed successfully.');
    }

    public function test_failed_password_change_does_not_send_notification(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active', 'must_change_password' => true]);
        $this->actingAs($user)->post('/change-password', ['current_password' => 'wrong', 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'])->assertSessionHasErrors('current_password');
        $this->assertSame(0, $user->notifications()->count());
    }
    public function test_first_login_rejects_passwords_missing_a_required_character_type(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Temporary123!', 'must_change_password' => true]);
        $this->actingAs($user);
        foreach (['lowercase123!', 'NoNumbersHere!', 'NoSymbols123'] as $password) {
            $this->post('/change-password', ['current_password' => 'Temporary123!', 'password' => $password, 'password_confirmation' => $password])->assertSessionHasErrors('password');
            $this->assertTrue($user->fresh()->must_change_password);
        }
        $this->assertSame(0, $user->notifications()->count());
    }
}
