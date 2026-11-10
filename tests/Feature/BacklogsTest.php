<?php

namespace Tests\Feature;

use App\Models\LoginLog;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BacklogsTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_login_and_logout_are_recorded_without_passwords(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active', 'password' => 'TestPassword123!']);
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertDatabaseCount('login_logs', 0);
        $this->post('/login', ['email' => $user->email, 'password' => 'TestPassword123!'])->assertSessionHasNoErrors();
        $log = LoginLog::sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($user->email, $log->user_email);
        $this->assertNull($log->signed_out_at);
        $this->assertArrayNotHasKey('password', $log->getAttributes());
        $this->post('/logout')->assertRedirect('/login');
        $this->assertNotNull($log->fresh()->signed_out_at);
        $this->assertGuest();
    }

    public function test_inactive_and_archived_accounts_do_not_create_login_history(): void
    {
        foreach ([['status' => 'inactive'], ['status' => 'active', 'archived_at' => now()]] as $attributes) {
            $user = User::factory()->create(array_merge(['role' => 'employee', 'password' => 'TestPassword123!'], $attributes));
            $this->post('/login', ['email' => $user->email, 'password' => 'TestPassword123!'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->assertDatabaseCount('login_logs', 0);
    }

    public function test_sale_lines_capture_the_actual_cashier_login_and_shared_reference(): void
    {
        $cashier = User::factory()->create(['name' => 'Original Cashier', 'role' => 'employee', 'status' => 'active', 'password' => 'TestPassword123!']);
        $other = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->post('/login', ['email' => $cashier->email, 'password' => 'TestPassword123!']);
        $login = LoginLog::sole();
        $first = Product::create(['name' => 'Flyer', 'price' => 10, 'stock' => 5]);
        $second = Product::create(['name' => 'Card', 'price' => 20, 'stock' => 5]);
        $this->post(route('sales.checkout'), ['customer_type' => 'regular', 'user_id' => $other->id, 'items' => [
            ['product_id' => $first->id, 'quantity' => 1], ['product_id' => $second->id, 'quantity' => 1],
        ]])->assertSessionHasNoErrors();
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 1])->assertSessionHasErrors('amount_received');
        $this->assertDatabaseCount('sales', 0);
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 30, 'user_id' => $other->id, 'cashier_name' => 'Forged cashier'])->assertSessionHasNoErrors();
        $sales = Sale::orderBy('id')->get();
        $this->assertCount(2, $sales);
        foreach ($sales as $sale) {
            $this->assertSame($cashier->id, $sale->user_id);
            $this->assertSame($login->id, $sale->login_log_id);
            $this->assertSame('Original Cashier', $sale->cashier_name);
            $this->assertSame($cashier->email, $sale->cashier_email);
        }
        $this->assertNotEmpty($sales[0]->transaction_reference);
        $this->assertSame($sales[0]->transaction_reference, $sales[1]->transaction_reference);
        $cashier->update(['name' => 'Renamed Cashier', 'status' => 'inactive', 'archived_at' => now()]);
        $first->update(['name' => 'Renamed Flyer']);
        $this->assertSame('Original Cashier', $sales[0]->fresh()->cashier_name);
        $this->assertSame('Flyer', $sales[0]->fresh()->product_name);
    }

    public function test_backlogs_are_admin_only_paginated_and_searchable_with_manila_dates(): void
    {
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $this->actingAs($employee)->get('/admin/backlogs')->assertForbidden();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin);
        for ($i = 1; $i <= 25; $i++) {
            LoginLog::create(['user_id' => $employee->id, 'user_name' => 'Cashier '.$i, 'user_email' => $employee->email,
                'user_role' => 'employee', 'signed_in_at' => '2026-10-25 17:00:00']);
        }
        $this->get('/admin/backlogs?tab=logins&from=2026-10-26&to=2026-10-26')->assertOk()
            ->assertViewHas('entries', fn ($p) => $p->total() === 25 && $p->count() === 5)->assertSee('Login History');
        $this->get('/admin/backlogs?tab=logins&to=2026-10-25')->assertOk()->assertViewHas('entries', fn ($p) => $p->total() === 0);
        $this->get('/admin/backlogs?tab=logins&search=Cashier%2025')->assertOk()->assertViewHas('entries', fn ($p) => $p->total() === 1);
        $this->get('/admin/backlogs?from=2026-10-26&to=2026-10-25')->assertSessionHasErrors('to');
        $this->get('/admin/accounts/create')->assertOk()->assertDontSee('id="status"', false);
    }

    public function test_legacy_sales_remain_unattributed_and_sales_history_can_filter_by_login(): void
    {
        $product = Product::create(['name' => 'Legacy print', 'price' => 10, 'stock' => 5]);
        $legacy = Sale::create(['product_id' => $product->id, 'quantity' => 1, 'total_price' => 10, 'sold_at' => now()]);
        $this->assertNull($legacy->user_id);
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)->get('/admin/backlogs')->assertOk()->assertSee('Not recorded')->assertSee('Legacy print');
        $login = LoginLog::create(['user_id' => $admin->id, 'user_name' => $admin->name, 'user_email' => $admin->email, 'user_role' => 'admin', 'signed_in_at' => now()]);
        $this->withSession(['login_log_id' => $login->id]);
        $sale = Sale::create(['product_id' => $product->id, 'quantity' => 1, 'total_price' => 10, 'sold_at' => now()]);
        $this->assertSame($login->id, $sale->login_log_id);
        $this->get('/admin/backlogs?login='.$login->id)->assertOk()->assertViewHas('entries', fn ($p) => $p->total() === 1);
        $this->get('/admin/backlogs?search='.$sale->transaction_reference)->assertOk()->assertViewHas('entries', fn ($p) => $p->total() === 1);
    }
}
