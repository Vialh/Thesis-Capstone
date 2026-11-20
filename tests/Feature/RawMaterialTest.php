<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RawMaterialTest extends TestCase
{
    use RefreshDatabase;

    private function login(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
    }

    public function test_material_can_be_added_edited_and_filtered(): void
    {
        $this->login();
        $data = ['name' => 'Glossy Paper', 'category' => 'Paper', 'unit' => 'ream', 'quantity' => '2.500', 'minimum_stock' => '3.000', 'unit_cost' => '125.50', 'description' => 'A4 sheets'];
        $this->get('/raw-materials/create')->assertOk();
        $this->post('/raw-materials', $data)->assertRedirect(route('raw-materials.index'))->assertSessionHasNoErrors();
        $material = RawMaterial::firstOrFail();
        $this->assertSame('2.500', $material->quantity);
        $this->assertDatabaseHas('raw_material_movements', ['raw_material_id' => $material->id, 'type' => 'stock_in', 'quantity_after' => 2.5]);
        $this->get('/raw-materials?search=Glossy&category=Paper&status=low_stock')->assertOk()->assertSee('Glossy Paper')->assertDontSee('Archived Accounts');
        $this->get('/raw-materials?category=Ink')->assertOk()->assertDontSee('Glossy Paper');
        $this->get('/raw-materials?search=missing')->assertOk()->assertSee('No materials found.');
        $this->get(route('raw-materials.edit', $material))->assertOk();
        $this->put(route('raw-materials.update', $material), array_replace($data, ['name' => 'Premium Paper', 'quantity' => 999]))->assertSessionHasNoErrors();
        $this->assertSame('Premium Paper', $material->fresh()->name);
        $this->assertSame('2.500', $material->fresh()->quantity);
        $this->get('/reports?inventory=materials')->assertOk()->assertSee('Premium Paper')->assertDontSee('Inventory Alerts');
    }

    public function test_stock_filters_match_reports_and_keep_empty_materials_out_of_low_stock(): void
    {
        $this->login();
        $stockByStatus = ['out_of_stock' => 0, 'low_stock' => 5, 'in_stock' => 6];
        foreach ($stockByStatus as $status => $quantity) {
            RawMaterial::create(['name' => $status, 'unit' => 'ml', 'quantity' => $quantity, 'minimum_stock' => 5]);
        }

        $overview = app(\App\Services\MaterialStockOverview::class)->data();
        $this->assertSame(1, $overview['lowStockCount']);
        $this->assertSame(1, $overview['outOfStockCount']);
        RawMaterial::where('name', 'low_stock')->update(['quantity' => 0]);
        $this->assertSame(0, app(\App\Services\MaterialStockOverview::class)->data()['lowStockCount']);
        RawMaterial::where('name', 'low_stock')->update(['quantity' => 5]);

        foreach (array_keys($stockByStatus) as $status) {
            $this->get(route('raw-materials.index', ['status' => $status]))->assertOk()
                ->assertViewHas('materials', fn ($materials) => $materials->pluck('name')->all() === [$status]);
            $this->get(route('reports.index', ['inventory' => 'materials', 'status' => $status]))->assertOk()
                ->assertViewHas('rows', fn ($rows) => $rows->pluck('name')->all() === [$status]);
        }
    }

    public function test_material_thresholds_control_status_and_filters(): void
    {
        $this->login();
        $data = ['name' => 'Cardstock', 'unit' => 'sheet', 'quantity' => 10, 'minimum_stock' => 5,
            'restock_level' => 10, 'ceiling_stock' => 20, 'unit_cost' => 1];
        $this->post(route('raw-materials.store'), $data)->assertSessionHasNoErrors();
        $material = RawMaterial::firstOrFail();
        $this->assertSame('10.000', $material->restock_level);
        $this->assertSame('20.000', $material->ceiling_stock);

        foreach (['out_of_stock' => 0, 'low_stock' => 5, 'needs_restocking' => 10, 'in_stock' => 20, 'over_ceiling' => 21] as $status => $quantity) {
            $material->update(['quantity' => $quantity]);
            $this->get(route('raw-materials.index', ['status' => $status]))->assertOk()
                ->assertViewHas('materials', fn ($materials) => $materials->pluck('id')->all() === [$material->id])
                ->assertSee(RawMaterial::STOCK_STATUSES[$status].'</span>', false);
        }

        $this->put(route('raw-materials.update', $material), array_replace($data, ['restock_level' => 4]))
            ->assertSessionHasErrors('restock_level');
        $this->put(route('raw-materials.update', $material), array_replace($data, ['ceiling_stock' => 9]))
            ->assertSessionHasErrors('ceiling_stock');
    }

    public function test_material_units_can_only_change_before_stock_and_movements_exist(): void
    {
        $this->login();
        $data = ['name' => 'Solution', 'unit' => 'liter', 'minimum_stock' => 0, 'unit_cost' => 10];
        $stocked = RawMaterial::create($data + ['quantity' => 2]);
        $used = RawMaterial::create($data + ['quantity' => 0]);
        $used->movements()->create(['type' => 'adjustment_out', 'quantity' => 2, 'quantity_before' => 2, 'quantity_after' => 0]);
        $unused = RawMaterial::create($data + ['quantity' => 0]);
        $update = array_replace($data, ['unit' => 'ml']);

        foreach ([$stocked, $used] as $material) {
            $this->get(route('raw-materials.edit', $material))->assertOk()->assertViewHas('unitLocked', true);
            $this->put(route('raw-materials.update', $material), $update)->assertSessionHasErrors('unit');
            $this->assertSame('liter', $material->fresh()->unit);
        }
        $this->assertSame('2.000', $stocked->fresh()->quantity);
        $this->put(route('raw-materials.update', $unused), $update)->assertSessionHasNoErrors();
        $this->assertSame('ml', $unused->fresh()->unit);
    }

    public function test_stock_updates_dashboard_and_cannot_go_negative(): void
    {
        $this->login();
        $material = RawMaterial::create(['name' => 'Ink', 'unit' => 'liter', 'quantity' => 1.25, 'minimum_stock' => 2, 'unit_cost' => 100]);
        Product::create(['name' => 'Low Product', 'price' => 100, 'stock' => 0, 'low_stock_threshold' => 5]);
        RawMaterial::create(['name' => 'Archived', 'unit' => 'piece', 'quantity' => 0, 'minimum_stock' => 2, 'unit_cost' => 0, 'archived_at' => now()]);
        foreach (['/admin/dashboard', '/employee/dashboard'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('lowStockCount', 1)->assertSee('Low Stock Materials')->assertSee('Reports');
        }
        $this->post(route('raw-materials.stock', $material), ['type' => 'stock_in', 'quantity' => '1.125'])->assertSessionHasNoErrors();
        $this->assertSame('2.375', $material->fresh()->quantity);
        $this->get('/admin/dashboard')->assertViewHas('lowStockCount', 0);
        $this->post(route('raw-materials.stock', $material), ['type' => 'adjustment_out', 'quantity' => 3])->assertSessionHasErrors('quantity');
        $this->assertSame('2.375', $material->fresh()->quantity);
        $this->assertDatabaseCount('raw_material_movements', 1);
        $this->post(route('raw-materials.stock', $material), ['type' => 'adjustment_out', 'quantity' => '0.500'])->assertSessionHasNoErrors();
        $this->assertSame('1.875', $material->fresh()->quantity);
        $this->get('/admin/dashboard')->assertViewHas('lowStockCount', 1);
    }

    public function test_materials_require_authentication_and_valid_stock(): void
    {
        $this->get('/raw-materials')->assertRedirect('/login');
        $this->post('/raw-materials', [])->assertRedirect('/login');
        $this->login();
        $this->post('/raw-materials', ['name' => 'Invalid', 'unit' => 'roll', 'quantity' => -1, 'minimum_stock' => -1, 'unit_cost' => -1])->assertSessionHasErrors(['quantity', 'minimum_stock', 'unit_cost']);
        $this->assertDatabaseCount('raw_materials', 0);
    }

    public function test_jgjh_migration_archives_only_the_requested_product(): void
    {
        $target = Product::create(['name' => 'jgjh', 'price' => 1, 'stock' => 1, 'low_stock_threshold' => 0]);
        $other = Product::create(['name' => 'Other', 'price' => 1, 'stock' => 1, 'low_stock_threshold' => 0]);
        $migration = require database_path('migrations/2026_10_21_000002_remove_jgjh_from_active_products.php');
        $migration->up();
        $this->assertNotNull($target->fresh()->archived_at);
        $this->assertNull($other->fresh()->archived_at);
    }
}
