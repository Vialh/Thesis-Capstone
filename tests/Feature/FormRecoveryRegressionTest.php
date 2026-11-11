<?php

namespace Tests\Feature;

use App\Models\PasswordRecoveryRequest;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormRecoveryRegressionTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejected_stock_adjustments_preserve_safe_fields_without_changing_stock(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $product = Product::create(['name' => 'Limited Stock', 'price' => 20, 'stock' => 10]);
        foreach (['out' => 11, 'in' => 2147483647] as $direction => $quantity) {
            $this->from('/stock/'.$direction)->post('/stock/'.$direction, [
                'product_id' => $product->id, 'quantity' => $quantity, 'remarks' => 'Keep this delivery note',
            ])->assertRedirect('/stock/'.$direction)->assertSessionHasErrors('quantity');
            $page = $this->get('/stock/'.$direction)->assertOk()->assertSee('Keep this delivery note')
                ->assertSee('value="'.$quantity.'"', false);
            $this->assertMatchesRegularExpression('/<option value="'.$product->id.'"\s+selected/', $page->getContent());
            $this->assertSame(10, (int) $product->fresh()->stock);
            $this->assertDatabaseCount('stock_movements', 0);
        }
    }

    public function test_rejected_report_dates_are_displayed_but_not_used_for_the_report(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $this->from('/reports')->get('/reports?tab=sales&inventory=materials&from=2026-11-11&to=2026-11-01')
            ->assertRedirect('/reports')->assertSessionHasErrors(['to' => 'Date To must be on or after Date From.']);
        $this->get('/reports')->assertOk()
            ->assertSee('value="2026-11-11"', false)->assertSee('value="2026-11-01"', false)
            ->assertSee('value="materials" selected', false)
            ->assertViewHas('filters', fn ($filters) => $filters['from'] === null && $filters['to'] === null);
    }

    public function test_ink_unit_validation_remains_enforced_without_explanatory_text(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $this->get('/raw-materials')->assertOk()->assertSee('e.g. sheet, meter, liter')
            ->assertDontSee('For ink, use liter. Enter ink quantities and prices per liter.')
            ->assertDontSee('e.g. sheet, meter, ml');
        $data = ['name' => 'Ink for validation', 'category' => 'Inks', 'unit' => 'ml', 'quantity' => 0, 'minimum_stock' => 0, 'unit_cost' => 1];
        $this->postJson('/raw-materials', $data)->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->assertDatabaseCount('raw_materials', 0);
        $this->postJson('/raw-materials', array_replace($data, ['unit' => 'liter']))->assertCreated();
    }

    public function test_recovery_time_uses_philippine_date_and_keeps_admin_access_protection(): void
    {
        $owner = User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $employee = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        PasswordRecoveryRequest::create(['user_id' => $employee->id, 'created_at' => '2026-11-11 18:06:00']);
        $this->actingAs($owner)->get('/admin/password-recovery')->assertOk()->assertSee('Nov 12, 2026 2:06 AM PHT');
        $this->actingAs($employee)->get('/admin/password-recovery')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))
            ->get('/admin/password-recovery')->assertOk();
    }
}
