<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private function seedReport(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $material = RawMaterial::create(['name' => 'Report Paper', 'unit' => 'sheet', 'quantity' => 10, 'minimum_stock' => 20]);
        $product = Product::create(['name' => 'Report Flyer', 'price' => 15, 'stock' => 0]);
        $product->rawMaterials()->attach($material, ['quantity_per_unit' => 2]);
        Product::create(['name' => 'Empty Product', 'price' => 5, 'stock' => 0]);
        Product::create(['name' => 'Archived Product', 'price' => 5, 'stock' => 100, 'archived_at' => now()]);
        StockMovement::create(['product_id' => $product->id, 'type' => 'in', 'quantity' => 2, 'remarks' => 'Legacy stock entry', 'created_at' => '2026-10-20 12:00:00']);
        $material->movements()->create(['type' => 'job_usage', 'quantity' => 1, 'quantity_before' => 11, 'quantity_after' => 10, 'notes' => 'Sale material usage'])->forceFill(['created_at' => '2026-10-21 23:59:59'])->save();
    }

    public function test_report_shows_live_inventory_and_movements_without_alerts(): void
    {
        $this->seedReport();
        $this->get('/reports')->assertOk()->assertSee('Current Inventory')->assertSee('Recent Stock Movements')
            ->assertSee('Report Flyer')->assertSee('Report Paper')->assertSee('Sale material usage')
            ->assertDontSee('Inventory Alerts')->assertDontSee('Archived Product')
            ->assertViewHas('summary', ['total' => 2, 'quantity' => 1, 'low' => 1, 'out' => 1]);
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']))->get('/reports')->assertOk();
    }

    public function test_filters_limit_inventory_status_and_movement_dates_and_direction(): void
    {
        $this->seedReport();
        $this->get('/reports?status=out_of_stock&movement=out&from=2026-10-21&to=2026-10-21')
            ->assertOk()->assertSee('Empty Product')->assertDontSee('Report Flyer')
            ->assertSee('Sale material usage')->assertDontSee('Legacy stock entry');
        $this->get('/reports?to=2026-10-20')->assertOk()->assertDontSee('Sale material usage');
        $this->get('/reports?from=2026-10-22&to=2026-10-20')->assertSessionHasErrors('to');
        $this->get('/reports?movement=invalid')->assertSessionHasErrors('movement');
    }

    public function test_material_report_uses_material_stock_and_units(): void
    {
        $this->seedReport();
        $this->get('/reports?inventory=materials')->assertOk()->assertSee('Report Paper')->assertSee('10.000 sheet')
            ->assertDontSee('Report Flyer')->assertDontSee('Legacy stock entry')
            ->assertViewHas('summary', ['total' => 1, 'quantity' => 1, 'low' => 1, 'out' => 0]);
    }

    public function test_print_report_includes_all_matching_movements_beyond_the_first_page(): void
    {
        $this->seedReport();
        $product = Product::firstOrFail();
        for ($index = 0; $index < 25; $index++) {
            StockMovement::create(['product_id' => $product->id, 'type' => 'in', 'quantity' => 1, 'remarks' => 'Report movement '.$index]);
        }
        $this->get('/reports')->assertViewHas('movements', fn ($movements) => $movements->count() === 20 && $movements->total() === 27);
        $this->get('/reports/print?movement=in')->assertOk()->assertSee('Report movement 0')->assertSee('Report movement 24')
            ->assertDontSee('Sale material usage')->assertDontSee('Inventory Alerts')
            ->assertViewHas('movements', fn ($movements) => $movements->count() === 26);
    }

    public function test_reports_require_login_and_handle_empty_inventory(): void
    {
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/reports/print')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))
            ->get('/reports')->assertOk()->assertSee('No inventory matches')->assertSee('No stock movements match');
    }
}
