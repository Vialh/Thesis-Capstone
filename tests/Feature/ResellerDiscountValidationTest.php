<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\ShopSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResellerDiscountValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_invalid_discounts_do_not_change_settings_or_create_audit_entries(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $before = ShopSettings::get();
        foreach (['abc', '12abc', '1e2', '-2', '0', '0.99', '1', '1.00', '100.01', '2.001', ''] as $value) {
            $this->from('/admin/manage/settings')->put('/admin/manage/settings', ['reseller_discount' => $value])
                ->assertSessionHasErrors('reseller_discount');
            $this->assertSame($before, ShopSettings::get());
        }
        $this->assertSame(0, AdminAuditLog::where('action', 'settings_updated')->count());
    }

    public function test_valid_discount_boundaries_save_and_employee_access_stays_blocked(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        foreach (['1.01', '15', '99.99', '100'] as $value) {
            $this->put('/admin/manage/settings', ['reseller_discount' => $value])->assertSessionHasNoErrors();
            $this->assertEquals((float) $value, (float) ShopSettings::get()['reseller_discount']);
        }
        $this->assertSame(4, AdminAuditLog::where('action', 'settings_updated')->count());
        $this->get('/admin/manage/settings')->assertOk()
            ->assertDontSee('Set the discount used')->assertDontSee('Example: 15 means')
            ->assertSee('js/reseller-discount.js');
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']))
            ->put('/admin/manage/settings', ['reseller_discount' => '20'])->assertForbidden();
        $this->assertEquals(100, (float) ShopSettings::get()['reseller_discount']);
    }
}
