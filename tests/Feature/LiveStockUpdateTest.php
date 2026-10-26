<?php
namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LiveStockUpdateTest extends TestCase
{
    use RefreshDatabase;
    private function material(float $quantity = 0): RawMaterial
    {
        return RawMaterial::create(['name' => 'Alert cardstock', 'unit' => 'sheet', 'quantity' => $quantity, 'minimum_stock' => 100, 'unit_cost' => 3]);
    }
    public function test_alerts_open_the_shared_stock_popup_and_history_has_a_shortcut(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $material = $this->material();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('data-stock-material=', false)->assertSee('id="stockAdjustDialog"', false)->assertSee('data-stock-feedback', false);
        $this->get('/raw-materials')->assertOk()->assertSee('id="stockAdjustDialog"', false)->assertSee('data-material-results', false);
        $this->get(route('raw-materials.history', $material))->assertOk()->assertSee('Adjust Stock')->assertSee('Recorded By');
        $this->getJson(route('raw-materials.stock.details', $material))->assertOk()->assertJsonPath('material.quantity', '0.000');
    }
    public function test_stock_update_returns_live_totals_resolves_alert_and_records_actor(): void
    {
        $user = User::factory()->create(['name' => 'Stock Admin', 'role' => 'admin', 'status' => 'active']);
        $material = $this->material();
        RawMaterial::create(['name' => 'Still low', 'unit' => 'sheet', 'quantity' => 1, 'minimum_stock' => 10]);
        $response = $this->actingAs($user)->postJson(route('raw-materials.stock', $material), ['type' => 'stock_in', 'quantity' => 150, 'notes' => 'Supplier delivery', 'request_key' => (string) Str::uuid()]);
        $response->assertOk()->assertJsonPath('material.quantity', '150.000')->assertJsonPath('material.status', 'In Stock')->assertJsonPath('movement.before', '0.000')->assertJsonPath('movement.after', '150.000')->assertJsonPath('counts.low', 1)->assertJsonPath('counts.chart', [1, 1, 0]);
        $this->assertStringNotContainsString('Alert cardstock', $response->json('alerts_html'));
        $this->assertStringContainsString('Still low', $response->json('alerts_html'));
        $this->assertDatabaseHas('raw_material_movements', ['raw_material_id' => $material->id, 'recorded_by_id' => $user->id, 'recorded_by_name' => 'Stock Admin', 'quantity_after' => 150]);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'stock_changed', 'actor_name' => 'Stock Admin']);
    }
    public function test_low_alert_stays_until_sufficiently_stocked_and_retries_are_not_applied_twice(): void
    {
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $material = $this->material();
        $data = ['type' => 'stock_in', 'quantity' => 25, 'notes' => 'Small delivery', 'request_key' => (string) Str::uuid()];
        $this->actingAs($user)->postJson(route('raw-materials.stock', $material), $data)->assertOk()->assertJsonPath('material.status', 'Low Stock')->assertJsonPath('counts.low', 1);
        $retry = $this->postJson(route('raw-materials.stock', $material), $data)->assertOk();
        $this->assertStringContainsString('Alert cardstock', $retry->json('alerts_html'));
        $this->assertSame('25.000', $material->fresh()->quantity);
        $this->assertSame(1, $material->movements()->count());
        $this->assertSame(1, AdminAuditLog::where('action', 'stock_changed')->count());
        $this->postJson(route('raw-materials.stock', $material), array_replace($data, ['quantity' => 30]))->assertUnprocessable();
        $this->postJson(route('raw-materials.stock', $material), ['type' => 'adjustment_out', 'quantity' => 26])->assertUnprocessable();
        $this->assertSame('25.000', $material->fresh()->quantity);
    }
    public function test_archived_materials_and_unauthenticated_requests_are_rejected(): void
    {
        $material = $this->material();
        $this->getJson(route('raw-materials.stock.details', $material))->assertUnauthorized();
        $user = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $material->update(['archived_at' => now()]);
        $this->actingAs($user)->getJson(route('raw-materials.stock.details', $material))->assertNotFound();
        $this->postJson(route('raw-materials.stock', $material), ['type' => 'stock_in', 'quantity' => 10])->assertNotFound();
    }
}
