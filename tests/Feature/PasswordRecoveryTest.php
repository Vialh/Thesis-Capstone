<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\PasswordRecoveryRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;
class PasswordRecoveryTest extends TestCase {
    use RefreshDatabase;
    private function employee() { return User::factory()->create(['role'=>'employee','status'=>'active','password'=>'Original123!']); }
    private function admin() { return User::factory()->create(['role'=>'super_admin','status'=>'active','password'=>'Owner123!']); }
    public function test_regular_admin_receives_and_can_approve_employee_recovery(): void {
        $employee = $this->employee();
        $owner = $this->admin();
        $admin = User::factory()->create(['role'=>'admin','status'=>'active','password'=>'Admin123!']);
        $inactive = User::factory()->create(['role'=>'admin','status'=>'inactive']);
        $this->post('/forgot-password', ['email'=>$employee->email])->assertSessionHas('success');
        foreach ([$admin, $owner] as $recipient) {
            $this->assertSame(1, $recipient->notifications()->count());
            $this->assertSame(route('admin.password-recovery.index'), $recipient->notifications()->first()->data['url']);
        }
        $this->assertSame(0, $inactive->notifications()->count());
        $entry = PasswordRecoveryRequest::where('user_id',$employee->id)->firstOrFail();
        $this->actingAs($admin)->get('/admin/accounts')->assertOk()->assertSee('Password recovery requests');
        $this->get('/admin/password-recovery')->assertOk()->assertSee($employee->email);
        $this->post('/admin/password-recovery/'.$entry->id, ['decision'=>'approve','current_password'=>'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame('pending', $entry->fresh()->status);
        $this->post('/admin/password-recovery/'.$entry->id, ['decision'=>'approve','current_password'=>'Admin123!'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $entry->fresh()->status);
        $this->assertSame($admin->id, $entry->fresh()->reviewed_by);
        $temporary = Crypt::decryptString(session('recovery_password'));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($temporary, $employee->fresh()->password));
        $this->get('/admin/password-recovery')->assertOk()->assertSee($temporary);
    }
    public function test_registered_employee_request_notifies_admin_and_blocks_duplicates(): void {
        $employee=$this->employee(); $admin=$this->admin();
        $this->get('/forgot-password')->assertOk()->assertSee('employee');
        $this->post('/forgot-password',['email'=>$employee->email])->assertSessionHas('success');
        $this->assertDatabaseCount('password_recovery_requests',1);
        $this->assertSame(1,$admin->notifications()->count());
        $this->assertSame(0,$employee->notifications()->count());
        $this->post('/forgot-password',['email'=>$employee->email])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseCount('password_recovery_requests',1);
    }
    public function test_unknown_admin_and_inactive_emails_cannot_submit(): void {
        $admin=$this->admin(); $inactive=$this->employee(); $inactive->update(['status'=>'inactive']);
        foreach (['unknown@example.test',$admin->email,$inactive->email] as $email) $this->post('/forgot-password',['email'=>$email])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertDatabaseCount('password_recovery_requests',0);
        $this->assertSame(0,$admin->notifications()->count());
    }
    public function test_approval_creates_one_use_password_and_requires_password_change(): void {
        $employee=$this->employee(); $admin=$this->admin();
        $entry=PasswordRecoveryRequest::create(['user_id'=>$employee->id]);
        $this->actingAs($admin)->post('/admin/password-recovery/'.$entry->id,['decision'=>'approve','current_password'=>'Owner123!'])->assertSessionHasNoErrors();
        $temporary=Crypt::decryptString(session('recovery_password'));
        $this->get('/admin/password-recovery')->assertOk()->assertSee($temporary)
            ->assertSee('Verify the employee’s identity')
            ->assertSee('Temporary password — copy it now');
        $this->get('/admin/password-recovery')->assertDontSee($temporary);
        $this->post('/logout');
        $this->post('/login',['email'=>$employee->email,'password'=>$temporary])->assertRedirect(route('password.change'));
        $this->assertNotNull($entry->fresh()->used_at);
        $this->get('/sales')->assertRedirect(route('password.change'));
        $this->post('/change-password',['current_password'=>$temporary,'password'=>'EmployeeNew123!','password_confirmation'=>'EmployeeNew123!'])->assertSessionHasNoErrors()->assertRedirect(route('employee.dashboard'));
        $this->post('/logout');
        $this->post('/login',['email'=>$employee->email,'password'=>$temporary])->assertSessionHasErrors('email');
        $this->post('/login',['email'=>$employee->email,'password'=>'EmployeeNew123!'])->assertRedirect(route('employee.dashboard'));
    }
    public function test_rejection_notifies_only_employee_and_does_not_change_password(): void {
        $employee=$this->employee(); $other=$this->employee(); $admin=$this->admin(); $hash=$employee->password;
        $entry=PasswordRecoveryRequest::create(['user_id'=>$employee->id]);
        $this->actingAs($admin)->post('/admin/password-recovery/'.$entry->id,['decision'=>'reject','current_password'=>'Owner123!'])->assertSessionHasNoErrors();
        $this->assertSame('rejected',$entry->fresh()->status);
        $this->assertSame($hash,$employee->fresh()->password);
        $this->assertSame(1,$employee->notifications()->count());
        $this->assertSame(0,$other->notifications()->count());
        $this->actingAs($employee)->get('/employee/dashboard')->assertOk()->assertSee('Your password recovery request was rejected.');
        $this->actingAs($other)->get('/employee/dashboard')->assertDontSee('Your password recovery request was rejected.');
    }
    public function test_only_admin_can_review_and_only_once_with_correct_password(): void {
        $employee=$this->employee(); $admin=$this->admin(); $entry=PasswordRecoveryRequest::create(['user_id'=>$employee->id]);
        $this->actingAs($employee)->get('/admin/password-recovery')->assertForbidden();
        $this->post('/admin/password-recovery/'.$entry->id,['decision'=>'approve','current_password'=>'Original123!'])->assertForbidden();
        $this->actingAs($admin)->post('/admin/password-recovery/'.$entry->id,['decision'=>'approve','current_password'=>'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame('pending',$entry->fresh()->status);
        $this->post('/admin/password-recovery/'.$entry->id,['decision'=>'reject','current_password'=>'Owner123!'])->assertSessionHasNoErrors();
        $this->post('/admin/password-recovery/'.$entry->id,['decision'=>'approve','current_password'=>'Owner123!'])->assertSessionHasErrors('decision');
    }
    public function test_expired_or_previously_used_temporary_password_cannot_sign_in(): void {
        $employee=$this->employee(); $employee->update(['must_change_password'=>true]);
        $entry=PasswordRecoveryRequest::create(['user_id'=>$employee->id,'status'=>'approved','expires_at'=>now()->subMinute()]);
        $this->post('/login',['email'=>$employee->email,'password'=>'Original123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $entry->update(['expires_at'=>now()->addHour(),'used_at'=>now()]);
        $this->post('/login',['email'=>$employee->email,'password'=>'Original123!'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
