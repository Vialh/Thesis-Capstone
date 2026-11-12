<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\RestockBatch;
use App\Models\Sale;
use App\Models\User;
use App\Services\ShopBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BulkRestockTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_material_can_be_created_without_stock_then_included_in_a_bulk_delivery(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $response = $this->postJson(route('raw-materials.store'), [
            'name' => 'New delivery paper', 'category' => 'Paper', 'unit' => 'sheet',
            'quantity' => 0, 'minimum_stock' => 5, 'unit_cost' => 4,
        ])->assertCreated()->assertJsonPath('material.name', 'New delivery paper');
        $material = RawMaterial::findOrFail($response->json('material.id'));
        $this->assertSame('0.000', $material->quantity);
        $this->assertDatabaseCount('raw_material_movements', 0);

        $existing = $this->material('Existing paper');
        $this->postJson(route('raw-materials.restock'), $this->payload([$existing, $material]))
            ->assertOk()->assertJsonCount(2, 'changes');
        $this->assertSame('10.000', $material->fresh()->quantity);
        $this->assertSame('20.000', $existing->fresh()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 2);
    }

    private function material(string $name, float $quantity = 10, float $cost = 2): RawMaterial
    {
        return RawMaterial::create(['name' => $name, 'unit' => 'sheet', 'quantity' => $quantity, 'minimum_stock' => 20, 'unit_cost' => $cost]);
    }

    private function payload(array $materials): array
    {
        return ['request_key' => (string) Str::uuid(), 'supplier' => 'Paper Supplier', 'reference' => 'DEL-001', 'notes' => 'Delivery received',
            'items' => array_map(fn ($m) => ['material_id' => $m->id, 'quantity' => '10.000', 'unit_cost' => '4.00', 'unit' => $m->unit], $materials)];
    }

    public function test_delivery_is_atomic_costed_audited_and_safe_to_retry(): void
    {
        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $a = $this->material('Cardstock'); $b = $this->material('Coated Paper', 0);
        $payload = $this->payload([$a, $b]);
        $this->actingAs($user)->get('/raw-materials')->assertOk()->assertSee('Bulk Restock')->assertSee('Supplier');
        $this->postJson(route('raw-materials.restock'), $payload)->assertOk()->assertJsonPath('batch.total_cost', '80.00')->assertJsonCount(2, 'changes');
        $this->assertSame('20.000', $a->fresh()->quantity);
        $this->assertSame('3.00', $a->fresh()->unit_cost);
        $this->assertSame('4.00', $b->fresh()->unit_cost);
        $this->assertDatabaseHas('raw_material_movements', ['material_name' => 'Cardstock', 'purchase_total' => 40, 'recorded_by_id' => $user->id]);
        $this->postJson(route('raw-materials.restock'), $payload)->assertOk();
        $this->assertDatabaseCount('restock_batches', 1);
        $this->assertDatabaseCount('raw_material_movements', 2);
        $payload['items'][0]['quantity'] = 11;
        $this->postJson(route('raw-materials.restock'), $payload)->assertUnprocessable();
        $this->assertSame('20.000', $a->fresh()->quantity);
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'stock_changed']);
    }

    public function test_any_unavailable_material_rolls_back_the_entire_delivery(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $a = $this->material('A'); $b = $this->material('B');
        $payload = $this->payload([$a, $b]); $b->update(['archived_at' => now()]);
        $this->postJson(route('raw-materials.restock'), $payload)->assertUnprocessable();
        $this->assertSame('10.000', $a->fresh()->quantity);
        $this->assertDatabaseCount('restock_batches', 0);
        $this->assertDatabaseCount('raw_material_movements', 0);
        $b->update(['archived_at' => null, 'unit' => 'ream']);
        $this->postJson(route('raw-materials.restock'), $payload)->assertUnprocessable();
        $this->assertDatabaseCount('restock_batches', 0);
    }

    public function test_delivery_references_are_generated_on_save_unique_and_stable_on_retry(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $this->travelTo(\Carbon\Carbon::parse('2026-10-26 17:00:00', 'UTC'));
        $material = $this->material('Reference paper');
        $payload = $this->payload([$material]);
        unset($payload['reference']);
        $first = $this->postJson(route('raw-materials.restock'), $payload)->assertOk();
        $reference = $first->json('batch.reference');
        $this->assertSame('DEL-20261027-000001', $reference);
        $this->postJson(route('raw-materials.restock'), $payload)->assertOk()->assertJsonPath('batch.reference', $reference);
        $second = $this->payload([$material]);
        $second['reference'] = $reference; // Submitted values cannot replace the generated reference.
        $this->postJson(route('raw-materials.restock'), $second)->assertOk()->assertJsonPath('batch.reference', 'DEL-20261027-000002');
        $this->assertDatabaseCount('restock_batches', 2);
        $this->get('/reports')->assertOk()->assertSee($reference)->assertSee('DEL-20261027-000002');
        $this->travelBack();
    }

    public function test_invalid_prices_duplicate_materials_and_overflow_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $a = $this->material('A');
        $payload = $this->payload([$a, $a]);
        $this->postJson(route('raw-materials.restock'), $payload)->assertUnprocessable();
        $payload = $this->payload([$a]); $payload['items'][0]['unit_cost'] = -1;
        $this->postJson(route('raw-materials.restock'), $payload)->assertUnprocessable();
        $payload = $this->payload([$a]); $payload['items'][0]['quantity'] = '0.0001';
        $this->postJson(route('raw-materials.restock'), $payload)->assertUnprocessable();
        $payload = $this->payload([$a]); $payload['supplier'] = ' ';
        $this->postJson(route('raw-materials.restock'), $payload)->assertUnprocessable();
        $a->update(['quantity' => '999999999.999']);
        $this->postJson(route('raw-materials.restock'), $this->payload([$a]))->assertUnprocessable();
        $this->assertDatabaseCount('restock_batches', 0);
    }

    public function test_options_are_paginated_and_searchable_and_require_authentication(): void
    {
        $this->postJson(route('raw-materials.restock'), [])->assertUnauthorized();
        $this->getJson(route('raw-materials.restock.options'))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        for ($i=0; $i<25; $i++) $this->material('Paper '.$i);
        $this->getJson(route('raw-materials.restock.options'))->assertOk()->assertJsonCount(5, 'materials')->assertJsonPath('next', fn ($next) => str_contains($next, 'page=2'));
        $this->getJson(route('raw-materials.restock.options', ['search' => 'Paper 24']))->assertOk()->assertJsonCount(1, 'materials');
    }

    public function test_sales_snapshot_material_cost_and_report_does_not_recalculate_old_sales(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $m = $this->material('Paper', 100, 2);
        $p = Product::create(['name' => 'Flyer', 'price' => 10, 'stock' => 0]);
        $p->rawMaterials()->attach($m, ['quantity_per_unit' => 1.5]);
        $this->post(route('sales.checkout'), ['customer_type' => 'reseller', 'items' => [['product_id' => $p->id, 'quantity' => 2]]])->assertRedirect(route('sales.payment'));
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id'), 'amount_received' => 20])->assertRedirect(route('sales.index'));
        $sale = Sale::first();
        $this->assertSame('6.00', $sale->material_cost);
        $this->assertSame('17.00', $sale->total_price);
        $this->postJson(route('raw-materials.restock'), $this->payload([$m]))->assertOk();
        $this->get('/reports')->assertOk()->assertViewHas('financial', fn ($f) => $f['gross_profit'] === 11.0 && (float) $f['purchases'] === 40.0);
        $this->assertSame('6.00', $sale->fresh()->material_cost);
        $legacy = Product::create(['name' => 'Uncosted', 'price' => 5, 'stock' => 10]);
        Sale::create(['product_id' => $legacy->id, 'quantity' => 1, 'total_price' => 5, 'sold_at' => now()]);
        $this->get('/reports')->assertOk()->assertSee('excluded from estimated gross profit')->assertViewHas('financial', fn ($f) => $f['uncosted_count'] === 1 && $f['gross_profit'] === 11.0);
    }

    public function test_report_purchase_pagination_print_dates_and_backups_include_deliveries(): void
    {
        User::factory()->create(['role' => 'super_admin', 'status' => 'active']);
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $m = $this->material('Paper');
        for ($i=0; $i<11; $i++) $this->postJson(route('raw-materials.restock'), $this->payload([$m]))->assertOk();
        $this->get('/reports?restock_page=3&inventory=materials')->assertOk()->assertViewHas('restocks', fn ($r) => $r->count() === 1 && $r->total() === 11);
        $this->get('/reports/print')->assertOk()->assertViewHas('restocks', fn ($r) => $r->count() === 11);
        RestockBatch::query()->update(['created_at' => '2026-10-26 16:00:00']);
        $this->get('/reports?from=2026-10-27&to=2026-10-27')->assertOk()->assertViewHas('financial', fn ($f) => (float) $f['purchases'] === 440.0);
        $this->get('/reports?to=2026-10-26')->assertOk()->assertViewHas('financial', fn ($f) => (float) $f['purchases'] === 0.0);
        $backup = app(ShopBackup::class);
        $data = $backup->inspect($backup->export());
        $this->assertCount(11, $data['tables']['restock_batches']);
        $this->assertCount(11, $data['tables']['raw_material_movements']);
        $backup->restore($data);
        $this->assertDatabaseCount('restock_batches', 11);
    }
}
