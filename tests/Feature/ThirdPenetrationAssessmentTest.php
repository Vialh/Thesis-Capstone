<?php

namespace Tests\Feature;

use App\Models\PasswordRecoveryRequest;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ThirdPenetrationAssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function resetClient(): void
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app->forgetInstance('redirect');
    }

    public static function resetScenarios(): array
    {
        return [
            'database/direct reset' => ['database', false],
            'database/recovery' => ['database', true],
            'file/direct reset' => ['file', false],
            'file/recovery' => ['file', true],
        ];
    }

    #[DataProvider('resetScenarios')]
    public function test_old_cookie_is_revoked_after_password_reset(string $driver, bool $recovery): void
    {
        Storage::fake('third-session-probe');
        config(['session.driver' => $driver, 'session.encrypt' => false,
            'session.files' => Storage::disk('third-session-probe')->path('')]);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Employee123!']);
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        $cookieName = config('session.cookie');
        $this->resetClient();
        $oldCookie = $this->post('/login', ['email' => $employee->email, 'password' => 'Employee123!'])
            ->assertRedirect(route('employee.dashboard'))->getCookie($cookieName)->getValue();
        $this->resetClient();
        $ownerCookie = $this->post('/login/admin', ['email' => $owner->email, 'password' => 'Owner123!'])
            ->assertRedirect(route('admin.dashboard'))->getCookie($cookieName)->getValue();
        $this->resetClient();
        $this->withCookie($cookieName, $ownerCookie);
        if ($recovery) {
            $entry = PasswordRecoveryRequest::create(['user_id' => $employee->id]);
            $this->post('/admin/password-recovery/'.$entry->id, ['decision' => 'approve', 'current_password' => 'Owner123!'])
                ->assertRedirect(route('admin.password-recovery.index'))->assertSessionHasNoErrors()->assertSessionHas('recovery_password');
            $temporary = \Illuminate\Support\Facades\Crypt::decryptString(session('recovery_password'));
            $this->resetClient();
            // A legitimate employee completes recovery using the issued temporary password.
            $recoveryCookie = $this->withCookie($cookieName, Str::random(40))->post('/login', [
                'email' => $employee->email, 'password' => $temporary,
            ])->assertRedirect(route('password.change'))->getCookie($cookieName)->getValue();
            $this->resetClient();
            $changed = $this->withCookie($cookieName, $recoveryCookie)->post('/change-password', [
                'current_password' => $temporary, 'password' => 'Replacement123!', 'password_confirmation' => 'Replacement123!',
            ])->assertSessionHasNoErrors()->assertRedirect(route('employee.dashboard'));
            $freshCookie = $changed->getCookie($cookieName)->getValue();
            $this->resetClient();
            $this->withCookie($cookieName, $freshCookie)->get('/employee/dashboard')->assertOk();
            // The recovered account must sign out before another device can sign in.
            $this->post('/logout')->assertRedirect();
        } else {
            $this->put('/admin/accounts/'.$employee->id, [
                'first_name' => 'Reset', 'last_name' => 'Employee', 'email' => $employee->email,
                'current_password' => 'Owner123!', 'password' => 'Replacement123!', 'password_confirmation' => 'Replacement123!',
            ])->assertSessionHasNoErrors();
        }
        $this->assertFalse($employee->fresh()->must_change_password);
        $this->resetClient();
        $response = $this->withCookie($cookieName, $oldCookie)->get('/employee/dashboard');
        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->resetClient();
        $this->withCookie($cookieName, Str::random(40))->post('/login', [
            'email' => $employee->email, 'password' => 'Replacement123!',
        ])->assertRedirect(route('employee.dashboard'))->assertSessionHasNoErrors();
    }

    public static function validPasswordBoundaries(): array
    {
        return ['ASCII 72 bytes' => [str_repeat('a', 69).'A1!'],
            'multibyte 72 bytes' => [str_repeat('é', 34).'Aa1!']];
    }

    #[DataProvider('validPasswordBoundaries')]
    public function test_bcrypt_password_length_is_checked_before_saving_or_authenticating(string $valid): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $originalHash = $admin->password;
        $prefix = str_repeat('a', 72);
        $this->actingAs($owner)->put('/admin/accounts/'.$admin->id, [
            'first_name' => 'Long', 'last_name' => 'Password', 'email' => $admin->email,
            'current_password' => 'Owner123!', 'password' => $prefix.'A1!', 'password_confirmation' => $prefix.'A1!',
        ])->assertSessionHasErrors('password');
        $this->assertSame($originalHash, $admin->fresh()->password);
        $this->flushSession();
        $this->put('/admin/accounts/'.$admin->id, [
            'first_name' => 'Long', 'last_name' => 'Password', 'email' => $admin->email,
            'current_password' => 'Owner123!', 'password' => $valid, 'password_confirmation' => $valid,
        ])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login/admin', ['email' => $admin->email, 'password' => $prefix])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login/admin', ['email' => $admin->email, 'password' => $valid.'suffix'])
            ->assertSessionHasErrors('password');
        $this->assertGuest();
        $this->post('/login/admin', ['email' => $admin->email, 'password' => $valid])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public static function largeOrderDiscounts(): array
    {
        return ['15 percent' => [15, '85000000.00'], '100 percent' => [100, '0.00']];
    }

    #[DataProvider('largeOrderDiscounts')]
    public function test_large_reseller_order_records_with_exact_discount_and_no_duplicate_stock_change(int $discount, string $total): void
    {
        ShopSettings::save(['reseller_discount' => $discount]);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $product = Product::create(['name' => 'Large order probe', 'price' => 1000, 'stock' => 100000]);
        $this->actingAs($employee)->post('/sales/checkout', [
            'customer_type' => 'reseller', 'items' => [['product_id' => $product->id, 'quantity' => 100000]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('sales.payment'));
        $orderId = session('sales_order.order_id');
        $this->get('/sales/payment')->assertOk();
        $this->post('/sales/payment', ['order_id' => $orderId])->assertRedirect(route('sales.index'))->assertSessionHasNoErrors();
        $this->assertSame($total, Sale::sole()->total_price);
        $this->assertSame(0, $product->fresh()->stock);
        $this->post('/sales/payment', ['order_id' => $orderId])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('stock_movements', 1);
    }

    public static function selfPasswordScenarios(): array
    {
        $cases = [];
        foreach (['database', 'file'] as $driver) {
            foreach (['/admin/settings', '/super-admin/settings', '/admin/manage/password'] as $path) {
                $cases[$driver.' / '.$path] = [$driver, $path];
            }
        }
        return $cases;
    }

    #[DataProvider('selfPasswordScenarios')]
    public function test_self_password_change_keeps_current_session_and_revokes_another(string $driver, string $path): void
    {
        Storage::fake('self-password-sessions');
        config(['session.driver' => $driver, 'session.encrypt' => false,
            'session.files' => Storage::disk('self-password-sessions')->path('')]);
        $user = User::factory()->create(['role' => $path === '/admin/settings' ? 'admin' : 'super_admin',
            'status' => 'active', 'password' => 'Original123!']);
        $cookieName = config('session.cookie');
        $this->resetClient();
        $oldCookie = $this->post('/login/admin', ['email' => $user->email, 'password' => 'Original123!'])
            ->assertRedirect()->getCookie($cookieName)->getValue();
        $legacySession = session()->all();
        $this->resetClient();
        // Simulate an additional session created before the one-device rule was introduced.
        // New logins can no longer create this state, but password revocation must still cover it.
        $currentCookie = Str::random(40);
        $store = $this->app['session']->driver();
        $store->setId($currentCookie);
        $store->start();
        $store->replace($legacySession);
        $store->save();
        $this->resetClient();
        if ($path === '/super-admin/settings') {
            $user->forceFill(['settings_pin' => \Illuminate\Support\Facades\Hash::make('123456')])->save();
            $currentCookie = $this->withCookie($cookieName, $currentCookie)->post('/super-admin/settings/unlock', ['pin' => '123456'])
                ->assertSessionHasNoErrors()->getCookie($cookieName)->getValue();
            $this->resetClient();
        }
        $newCookie = $this->withCookie($cookieName, $currentCookie)->put($path, [
            'name' => $user->name, 'email' => $user->email, 'current_password' => 'Original123!',
            'password' => 'Replacement123!', 'password_confirmation' => 'Replacement123!',
        ])->assertSessionHasNoErrors()->getCookie($cookieName)->getValue();
        $this->assertNotSame($currentCookie, $newCookie);
        $this->resetClient();
        $this->withCookie($cookieName, $newCookie)->get('/dashboard')->assertOk();
        $this->assertAuthenticatedAs($user);
        $this->resetClient();
        $this->withCookie($cookieName, $oldCookie)->get('/dashboard')->assertRedirect(route($driver === 'database' ? 'login' : 'login.admin'));
        $this->assertGuest();
    }

    public static function invalidPasswordInputs(): array
    {
        return ['ASCII over limit' => [str_repeat('a', 72).'A1!'],
            'multibyte over limit' => [str_repeat('é', 35).'A1!'], 'null byte' => ["Password1!\0tail"]];
    }

    #[DataProvider('invalidPasswordInputs')]
    public function test_unsafe_password_inputs_do_not_change_the_hash(string $password): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        $target = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $hash = $target->password;
        $this->actingAs($owner)->put('/admin/accounts/'.$target->id, [
            'first_name' => 'Target', 'last_name' => 'Admin', 'email' => $target->email, 'current_password' => 'Owner123!',
            'password' => $password, 'password_confirmation' => $password,
        ])->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $this->assertSame($hash, $target->fresh()->password);
    }

    public function test_unsupported_order_totals_are_rejected_at_checkout_and_when_rechecking_a_saved_cart(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Limit probe', 'price' => '99999999.99', 'stock' => 2]);
        $this->post('/sales/checkout', ['customer_type' => 'regular',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertSessionHasErrors('items')->assertSessionMissing('sales_order');
        $this->flushSession();
        $this->post('/sales/checkout', ['customer_type' => 'regular',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors();
        $cart = session('sales_order');
        $cart['items'][0]['quantity'] = 2;
        $this->withSession(['sales_order' => $cart])->get('/sales/payment')->assertSessionHasErrors('items');
        $this->post('/sales/payment', ['order_id' => $cart['order_id']])->assertSessionHasErrors('items');
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_quantity_price_product_beyond_native_integer_range_is_a_validation_error(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Overflow guard', 'price' => '99999999.99', 'stock' => 2147483647]);
        $this->post('/sales/checkout', ['customer_type' => 'reseller',
            'items' => [['product_id' => $product->id, 'quantity' => 2147483647]],
        ])->assertSessionHasErrors('items')->assertSessionMissing('sales_order');
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(2147483647, $product->fresh()->stock);
    }

    public function test_large_multiline_discount_preserves_the_exact_total_and_nonnegative_lines(): void
    {
        ShopSettings::save(['reseller_discount' => 15]);
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $first = Product::create(['name' => 'Large line one', 'price' => 1000, 'stock' => 80000]);
        $second = Product::create(['name' => 'Large line two', 'price' => 1000, 'stock' => 30000]);
        $third = Product::create(['name' => 'Rounding line', 'price' => '0.01', 'stock' => 1]);
        $this->post('/sales/checkout', ['customer_type' => 'reseller', 'items' => [
            ['product_id' => $first->id, 'quantity' => 80000],
            ['product_id' => $second->id, 'quantity' => 30000],
            ['product_id' => $third->id, 'quantity' => 1],
        ]])->assertSessionHasNoErrors();
        $this->get('/sales/payment')->assertViewHas('total', '93500000.01');
        $this->post('/sales/payment', ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales', 3);
        $this->assertSame(9350000001, Sale::all()->sum(fn ($sale) => (int) round((float) $sale->total_price * 100)));
        $this->assertSame(0, Sale::where('total_price', '<', 0)->count());
        foreach ([$first, $second, $third] as $product) $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_malformed_login_attempts_still_consume_the_network_budget(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/login', ['email' => 'bad-'.$i, 'password' => []])->assertSessionHasErrors('email');
        }
        $this->postJson('/login', ['email' => 'another@example.test', 'password' => 'wrong'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_material_adjustment_reference_cannot_be_replayed_by_another_employee(): void
    {
        $first = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $second = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $material = RawMaterial::create(['name' => 'Replay paper', 'unit' => 'sheet', 'quantity' => 10]);
        $data = ['type' => 'stock_in', 'quantity' => 2, 'request_key' => (string) Str::uuid()];
        $this->actingAs($first)->post('/raw-materials/'.$material->id.'/stock', $data)->assertSessionHasNoErrors();
        $this->actingAs($second)->post('/raw-materials/'.$material->id.'/stock', $data)->assertSessionHasErrors('quantity');
        $this->assertEquals(12, (float) $material->fresh()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 1);
    }

    public function test_employee_cannot_clear_another_users_private_notifications(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $owner->notify(new \App\Notifications\PasswordChanged());
        $this->actingAs($employee)->post('/notifications/read', ['user_id' => $owner->id])->assertRedirect();
        $this->assertSame(1, $owner->unreadNotifications()->count());
    }
}
