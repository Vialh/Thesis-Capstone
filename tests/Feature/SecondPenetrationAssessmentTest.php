<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\LoginLog;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShopBackup;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecondPenetrationAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_cannot_invoke_admin_or_owner_actions(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($employee);
        foreach ([
            ['GET', '/admin/accounts'], ['POST', '/admin/accounts'],
            ['PUT', '/admin/accounts/'.$admin->id], ['PATCH', '/admin/accounts/'.$admin->id.'/archive'],
            ['POST', '/admin/manage/backups/download'], ['POST', '/admin/manage/backups/review'],
            ['POST', '/admin/manage/backups/restore'], ['PUT', '/admin/manage/password'],
            ['PATCH', '/admin/manage/access/'.$employee->id], ['POST', '/super-admin/settings/unlock'],
            ['PUT', '/super-admin/settings'], ['POST', '/super-admin/settings/reset-pin'],
        ] as [$method, $path]) {
            $this->call($method, $path)->assertForbidden();
        }
        $this->assertSame('employee', $employee->fresh()->role);
        $this->assertSame('active', $admin->fresh()->status);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_regular_admin_cannot_invoke_owner_settings_or_reset_peer_passwords(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $peer = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $hash = $peer->password;
        $this->actingAs($admin)->put('/admin/accounts/'.$peer->id, [
            'first_name' => 'Peer', 'last_name' => 'Admin', 'email' => $peer->email,
            'password' => 'Attacker123!', 'password_confirmation' => 'Attacker123!',
        ])->assertForbidden();
        $this->get('/super-admin/settings/edit')->assertForbidden();
        $this->post('/super-admin/settings/unlock', ['pin' => '123456'])->assertForbidden();
        $this->assertSame($hash, $peer->fresh()->password);
    }

    public function test_cross_site_requests_without_tokens_are_rejected_with_csrf_actually_enabled(): void
    {
        $this->app->bind(PreventRequestForgery::class, function ($app) {
            return new class($app, $app['encrypter']) extends PreventRequestForgery {
                protected function runningUnitTests() { return false; }
            };
        });
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->withHeader('Sec-Fetch-Site', 'cross-site')
            ->post('/categories', ['name' => 'Cross-site probe'])->assertStatus(419);
        $this->assertDatabaseMissing('categories', ['name' => 'Cross-site probe']);
        $this->withSession(['_token' => 'security-probe-token'])->post('/categories', [
            'name' => 'Valid token probe', '_token' => 'security-probe-token',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('categories', ['name' => 'Valid token probe']);
    }

    public function test_stored_html_is_escaped_in_category_and_sales_output(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $payload = '<img src=x onerror=alert("probe")>';
        $this->post('/categories', ['name' => $payload, 'description' => $payload])->assertSessionHasNoErrors();
        $category = Category::where('name', $payload)->firstOrFail();
        $this->get('/categories/'.$category->id)->assertOk()->assertSee(e($payload), false)->assertDontSee($payload, false);
        Product::create(['name' => $payload, 'price' => 10, 'stock' => 2]);
        $this->get('/sales')->assertOk()->assertDontSee($payload, false)->assertSee(e($payload), false);
    }

    public function test_search_and_filter_injection_payloads_do_not_expand_results(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        Product::create(['name' => 'Private catalog sentinel', 'price' => 10, 'stock' => 1]);
        $this->get('/products?'.http_build_query(['search' => "' OR 1=1 --"]))
            ->assertOk()->assertViewHas('products', fn ($products) => $products->total() === 0);
        $this->get('/reports?'.http_build_query(['inventory' => "products' OR 1=1 --"]))
            ->assertSessionHasErrors('inventory');
        $this->assertDatabaseHas('products', ['name' => 'Private catalog sentinel']);
    }

    public function test_sales_ignore_forged_identity_and_totals_and_reject_duplicate_payment(): void
    {
        $cashier = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $product = Product::create(['name' => 'Security probe mug', 'price' => 100, 'stock' => 5]);
        $this->actingAs($cashier)->post('/sales/checkout', [
            'customer_type' => 'regular', 'discount_percent' => 100, 'total' => 0,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertSessionHasNoErrors();
        $orderId = session('sales_order.order_id');
        $payload = ['order_id' => $orderId, 'total_price' => 0, 'user_id' => $owner->id,
            'cashier_role' => 'super_admin', 'amount_received' => 100];
        $this->post('/sales/payment', $payload)->assertSessionHasNoErrors();
        $this->post('/sales/payment', $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('sales', 1);
        $sale = Sale::sole();
        $this->assertSame($cashier->id, $sale->user_id);
        $this->assertSame('employee', $sale->cashier_role);
        $this->assertSame('100.00', $sale->total_price);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_svg_and_php_disguised_as_images_are_rejected(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $material = RawMaterial::create(['name' => 'Probe paper', 'unit' => 'sheet', 'quantity' => 10]);
        foreach ([
            'image.svg' => '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"></svg>',
            'image.png' => '<?php echo "probe"; ?>',
        ] as $name => $contents) {
            $this->post('/products', [
                'name' => 'Rejected payload', 'price' => 10,
                'materials' => [['raw_material_id' => $material->id, 'quantity' => 1]],
                'image' => UploadedFile::fake()->createWithContent($name, $contents),
            ])->assertSessionHasErrors('image');
        }
        $this->assertDatabaseMissing('products', ['name' => 'Rejected payload']);
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_tampered_encrypted_backup_cannot_be_reviewed(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $backup = app(ShopBackup::class)->export();
        $envelope = json_decode(base64_decode($backup), true, flags: JSON_THROW_ON_ERROR);
        $envelope['mac'] = str_repeat('0', strlen($envelope['mac']));
        $tampered = base64_encode(json_encode($envelope, JSON_THROW_ON_ERROR));
        $this->actingAs($owner)->post('/admin/manage/backups/review', [
            'backup' => UploadedFile::fake()->createWithContent('tampered.cmt', $tampered),
        ])->assertSessionHasErrors('backup')->assertSessionMissing('restore_preview');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseHas('users', ['id' => $owner->id, 'role' => 'super_admin']);
    }

    public function test_archived_account_is_rejected_before_a_sale_can_be_submitted(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'inactive', 'archived_at' => now()]);
        $product = Product::create(['name' => 'Archive probe', 'price' => 10, 'stock' => 2]);
        $this->actingAs($employee)->postJson('/sales/checkout', [
            'customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertUnauthorized();
        $this->assertGuest();
        $this->assertDatabaseCount('sales', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_legacy_image_path_traversal_is_rejected(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Traversal probe', 'price' => 10, 'image' => 'products/../../.env']);
        $this->get('/products/'.$product->id.'/image')->assertNotFound();
    }

    public function test_guests_cannot_fetch_private_catalog_reports_accounts_or_backup_pages(): void
    {
        foreach (['/products', '/reports', '/admin/accounts', '/admin/manage/backups', '/super-admin/settings/edit'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
        $this->post('/admin/manage/backups/download')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_account_management_rejects_weak_passwords_and_accepts_a_valid_replacement(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $originalHash = $admin->password;
        $this->actingAs($owner);
        foreach (['aaaaaaaa', 'lowercase123!', 'UPPERCASE!', 'Uppercase123'] as $weakPassword) {
            $this->put('/admin/accounts/'.$admin->id, [
                'first_name' => 'Target', 'last_name' => 'Admin', 'email' => $admin->email,
                'password' => $weakPassword, 'password_confirmation' => $weakPassword, 'current_password' => 'Owner123!',
            ])->assertSessionHasErrors('password');
            $this->assertSame($originalHash, $admin->fresh()->password);
        }
        $this->flushSession();
        $this->put('/admin/accounts/'.$admin->id, [
            'first_name' => 'Target', 'last_name' => 'Admin', 'email' => $admin->email,
            'password' => 'Replacement123!', 'password_confirmation' => 'Replacement123!', 'current_password' => 'Owner123!',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Replacement123!', $admin->fresh()->password));
        $this->assertFalse($admin->fresh()->must_change_password);
        $this->post('/logout');
        $this->post('/login/admin', ['email' => $admin->email, 'password' => 'Replacement123!'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public static function archiveScenarios(): array
    {
        return [
            'database/archive button' => ['database', false],
            'database/status form' => ['database', true],
            'file/archive button' => ['file', false],
            'file/status form' => ['file', true],
        ];
    }

    public static function ownerPasswordScenarios(): array
    {
        $cases = [];
        foreach (['/admin/manage/password', '/super-admin/settings'] as $path) {
            foreach (['lowercase' => 'aaaaaaaa', 'no uppercase' => 'lowercase123!',
                'no number' => 'Uppercase!', 'no symbol' => 'Uppercase123',
                'too short' => 'Aa1!', 'too long' => str_repeat('A', 254).'1!'] as $label => $password) {
                $cases[$path.' / '.$label] = [$path, $password];
            }
        }
        return $cases;
    }

    #[DataProvider('ownerPasswordScenarios')]
    public function test_owner_password_routes_enforce_the_shared_policy(string $path, string $weakPassword): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active', 'password' => 'Owner123!']);
        $hash = $owner->password;
        $this->actingAs($owner);
        if ($path === '/super-admin/settings') {
            $owner->forceFill(['settings_pin' => Hash::make('123456')])->save();
            $this->post('/super-admin/settings/unlock', ['pin' => '123456'])->assertSessionHasNoErrors();
        }
        $data = ['name' => $owner->name, 'email' => $owner->email, 'current_password' => 'Owner123!'];
        $this->put($path, $data + ['password' => $weakPassword, 'password_confirmation' => $weakPassword])
            ->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $this->assertSame($hash, $owner->fresh()->password);
        $this->assertDatabaseCount('admin_audit_logs', 0);
        $this->put($path, $data + ['password' => 'Replacement123!', 'password_confirmation' => 'Replacement123!'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('Replacement123!', $owner->fresh()->password));
    }

    #[DataProvider('archiveScenarios')]
    public function test_pre_archive_session_stays_revoked_after_account_reactivation(string $driver, bool $viaStatusForm): void
    {
        Storage::fake('session-probe');
        config(['session.driver' => $driver, 'session.encrypt' => false,
            'session.files' => Storage::disk('session-probe')->path('')]);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'Employee123!']);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active', 'password' => 'Admin123!']);
        $cookieName = config('session.cookie');
        $resetRequestState = function (): void {
            $this->app['auth']->forgetGuards();
            $this->app->forgetInstance('auth.driver');
            $this->app['session']->forgetDrivers();
            $this->app->forgetInstance('session.store');
        };
        $resetRequestState();
        $employeeLogin = $this->post('/login', ['email' => $employee->email, 'password' => 'Employee123!'])
            ->assertRedirect(route('employee.dashboard'));
        $employeeCookie = $employeeLogin->getCookie($cookieName)->getValue();
        $resetRequestState();
        $adminLogin = $this->post('/login/admin', ['email' => $admin->email, 'password' => 'Admin123!'])
            ->assertRedirect(route('admin.dashboard'));
        $adminCookie = $adminLogin->getCookie($cookieName)->getValue();
        $this->assertNotSame($employeeCookie, $adminCookie);

        $resetRequestState();
        $this->withCookie($cookieName, $adminCookie);
        if ($viaStatusForm) {
            $this->put('/admin/accounts/'.$employee->id, [
                'first_name' => 'Archived', 'last_name' => 'Employee', 'email' => $employee->email, 'status' => 'inactive',
            ])->assertRedirect()->assertSessionHasNoErrors();
        } else {
            $this->patch('/admin/accounts/'.$employee->id.'/archive')->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame('inactive', $employee->fresh()->status);
        $this->assertNotNull(LoginLog::where('user_id', $employee->id)->sole()->signed_out_at);
        if ($driver === 'database') $this->assertDatabaseMissing('sessions', ['id' => $employeeCookie]);
        // Leave the old employee cookie unused while the account is inactive.
        $resetRequestState();
        $this->withCookie($cookieName, $adminCookie)->patch('/admin/accounts/'.$employee->id.'/restore')
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('active', $employee->fresh()->status);

        $resetRequestState();
        $this->withCookie($cookieName, $employeeCookie)->get('/employee/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
        $resetRequestState();
        $this->withCookie($cookieName, $employeeCookie)->post('/login', ['email' => $employee->email, 'password' => 'Employee123!'])
            ->assertRedirect(route('employee.dashboard'))->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($employee);
        $freshCookie = session()->getId();
        $this->assertNotSame($employeeCookie, $freshCookie);
        $resetRequestState();
        $this->withCookie($cookieName, $freshCookie)->get('/employee/dashboard')->assertOk();
    }
}
