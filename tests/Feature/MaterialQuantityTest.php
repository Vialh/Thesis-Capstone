<?php

namespace Tests\Feature;

use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MaterialQuantityTest extends TestCase
{
    use RefreshDatabase;

    public function test_counted_stock_entries_require_whole_numbers_but_measured_units_allow_decimals(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        foreach (['sheet', 'Sheets', 'pcs', 'piece', 'ml', 'liter', 'meter', 'gram'] as $unit) {
            $whole = \App\Services\MaterialQuantity::whole($unit);
            $payload = ['name' => 'Material '.$unit, 'unit' => $unit, 'quantity' => '1.5', 'minimum_stock' => 2, 'unit_cost' => 5];
            $response = $this->post(route('raw-materials.store'), $payload);
            if ($whole) $response->assertSessionHasErrors('quantity');
            else $response->assertSessionHasNoErrors();
            $m = RawMaterial::create(['name' => 'Stock '.$unit, 'unit' => $unit, 'quantity' => 10, 'minimum_stock' => 2, 'unit_cost' => 5]);
            foreach (['stock_in', 'adjustment_out'] as $type) {
                $response = $this->postJson(route('raw-materials.stock', $m), ['type' => $type, 'quantity' => '1.5']);
                if ($whole) $response->assertUnprocessable()->assertJsonValidationErrors('quantity');
                else $response->assertOk();
            }
            $bulk = ['request_key' => (string) Str::uuid(), 'supplier' => 'Test Supplier', 'items' => [
                ['material_id' => $m->id, 'quantity' => '2.5', 'unit_cost' => '5.25', 'unit' => $unit],
            ]];
            $response = $this->postJson(route('raw-materials.restock'), $bulk);
            if ($whole) {
                $response->assertUnprocessable();
                $this->assertSame('10.000', $m->fresh()->quantity);
                $bulk['items'][0]['quantity'] = '2.000';
                $this->postJson(route('raw-materials.restock'), $bulk)->assertOk();
                $this->assertSame('12.000', $m->fresh()->quantity);
            } else $response->assertOk();
        }
    }

    public function test_sheet_thresholds_and_unit_changes_cannot_introduce_fractional_counts(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $data = ['name' => 'Paper', 'unit' => 'sheet', 'quantity' => 10, 'minimum_stock' => '1.5', 'unit_cost' => '2.50'];
        $this->post(route('raw-materials.store'), $data)->assertSessionHasErrors('minimum_stock');
        $m = RawMaterial::create(['name' => 'Measured material', 'unit' => 'liter', 'quantity' => 1.5, 'minimum_stock' => 0, 'unit_cost' => 5]);
        $data['minimum_stock'] = 2;
        $this->put(route('raw-materials.update', $m), $data)->assertSessionHasErrors('unit');
        $this->assertSame('liter', $m->fresh()->unit);
        $this->assertSame('1.500', $m->fresh()->quantity);
    }
}
