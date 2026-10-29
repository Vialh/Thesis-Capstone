<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class CreateOwnerTest extends TestCase {
    use RefreshDatabase;
    public function test_initial_owner_is_created_with_a_hashed_password(): void {
        $this->artisan('app:create-owner', ['--name'=>'Shop Owner','--email'=>'owner@example.test'])
            ->expectsQuestion('Choose a password (8+ characters, uppercase, number and symbol)','Private123!')
            ->expectsQuestion('Confirm password','Private123!')->assertSuccessful();
        $user=User::where('email','owner@example.test')->sole();
        $this->assertSame('super_admin',$user->role);
        $this->assertTrue(Hash::check('Private123!',$user->password));
        $this->assertFalse($user->must_change_password);
        $this->assertSame(0,$user->notifications()->count());
    }
    public function test_existing_owner_is_not_overwritten(): void {
        User::factory()->create(['role'=>'super_admin']);
        $this->artisan('app:create-owner')->assertFailed();
        $this->assertDatabaseCount('users',1);
    }
    public function test_weak_password_does_not_create_account(): void {
        $this->artisan('app:create-owner', ['--name'=>'Owner','--email'=>'owner@example.test'])
            ->expectsQuestion('Choose a password (8+ characters, uppercase, number and symbol)','weakpass')
            ->expectsQuestion('Confirm password','weakpass')->assertFailed();
        $this->assertDatabaseCount('users',0);
    }
}
