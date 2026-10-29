<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_signs_in_and_can_access_all_admin_sections(): void
    {
        $owner = User::factory()->create(['role'=>'super_admin','status'=>'active','password'=>'Owner123!']);
        $this->post('/login/admin', ['email'=>$owner->email,'password'=>'Owner123!'])->assertRedirect(route('admin.dashboard'));
        foreach (['/dashboard','/admin/manage','/admin/accounts','/admin/manage/password','/admin/password-recovery','/admin/backlogs','/admin/manage/backups'] as $path) $this->get($path)->assertOk();
    }

    public function test_admin_cannot_change_any_account_password_or_manage_super_admin(): void
    {
        $admin = User::factory()->create(['role'=>'admin','status'=>'active']);
        $owner = User::factory()->create(['role'=>'super_admin','status'=>'active']);
        $employee = User::factory()->create(['role'=>'employee','status'=>'active']);
        $hash = $employee->password;
        $this->actingAs($admin)->get('/admin/manage/password')->assertForbidden();
        $this->put('/admin/manage/password', [])->assertForbidden();
        $this->get('/admin/password-recovery')->assertForbidden();
        $recovery = \App\Models\PasswordRecoveryRequest::create(['user_id'=>$employee->id]);
        $this->post('/admin/password-recovery/'.$recovery->id, ['decision'=>'approve'])->assertForbidden();
        $this->post('/admin/manage/backups/restore', [])->assertForbidden();
        $this->patch(route('admin.manage.access.update',$employee), ['role'=>'super_admin','current_password'=>'test'])->assertSessionHasErrors('role');
        $this->get(route('admin.accounts.edit',$employee))->assertOk()->assertDontSee('name="password"',false);
        $this->get('/admin/manage')->assertDontSee('Change my password');
        $this->put(route('admin.accounts.update',$employee), ['first_name'=>'Test','last_name'=>'Employee','email'=>$employee->email,'password'=>'Changed123!','password_confirmation'=>'Changed123!'])->assertForbidden();
        $this->assertSame($hash,$employee->fresh()->password);
        $this->get(route('admin.accounts.edit',$owner))->assertForbidden();
        $this->patch(route('admin.manage.access.update',$owner), ['role'=>'admin'])->assertForbidden();
    }

    public function test_super_admin_can_change_passwords_for_every_role(): void
    {
        $owner = User::factory()->create(['role'=>'super_admin','status'=>'active']);
        $this->actingAs($owner);
        foreach (['employee','admin','super_admin'] as $role) {
            $target = User::factory()->create(['role'=>$role,'status'=>'active']);
            $this->put(route('admin.accounts.update',$target), ['first_name'=>'Test','last_name'=>'Account','email'=>$target->email,'password'=>'Changed123!','password_confirmation'=>'Changed123!'])->assertRedirect(route('admin.accounts.index'))->assertSessionHasNoErrors();
            $this->assertTrue(Hash::check('Changed123!',$target->fresh()->password));
        }
    }
}
