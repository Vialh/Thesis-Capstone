<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseller_discount_filter_tracks_paid_sales_and_filters_totals_and_print(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $product = Product::create(['name' => 'Discount report product', 'price' => 100, 'stock' => 30]);
        foreach (['regular', 'reseller'] as $type) {
            $this->post(route('sales.checkout'), ['customer_type' => $type, 'items' => [['product_id' => $product->id, 'quantity' => 1]]])
                ->assertRedirect(route('sales.payment'));
            $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('sales', ['customer_type' => $type]);
        }
        Sale::create(['product_id' => $product->id, 'quantity' => 1, 'total_price' => 50, 'sold_at' => now()]);
        foreach (['/reports', '/reports/print'] as $path) {
            foreach (['reseller', 'regular'] as $type) {
                $expected = (float) Sale::where('customer_type', $type)->sum('total_price');
                $this->get($path.'?customer_type='.$type)->assertOk()
                    ->assertViewHas('salesHistory', fn ($sales) => $sales->count() === 1 && $sales->first()->customer_type === $type)
                    ->assertViewHas('financial', fn ($financial) => (float) $financial['sales'] === $expected);
            }
            $this->get($path)->assertOk()->assertViewHas('salesHistory', fn ($sales) => $sales->count() === 3);
        }
        $this->get('/reports?customer_type=invalid')->assertSessionHasErrors('customer_type');
    }

    private function seedReport(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']));
        $material = RawMaterial::create(['name' => 'Report Paper', 'unit' => 'sheet', 'quantity' => 10, 'minimum_stock' => 20]);
        $product = Product::create(['name' => 'Report Flyer', 'price' => 15, 'stock' => 0]);
        $product->rawMaterials()->attach($material, ['quantity_per_unit' => 2]);
        Product::create(['name' => 'Empty Product', 'price' => 5, 'stock' => 0]);
        Product::create(['name' => 'Archived Product', 'price' => 5, 'stock' => 100, 'archived_at' => now()]);
        StockMovement::create(['product_id' => $product->id, 'type' => 'in', 'quantity' => 2, 'remarks' => 'Legacy stock entry', 'created_at' => '2026-10-20 12:00:00']);
        $material->movements()->create(['type' => 'job_usage', 'quantity' => 1, 'quantity_before' => 11, 'quantity_after' => 10, 'notes' => 'Sale material usage'])->forceFill(['created_at' => '2026-10-21 15:59:59'])->save();
    }

    public function test_report_shows_live_inventory_movements_and_stock_warnings(): void
    {
        $this->seedReport();
        $this->get('/reports')->assertOk()->assertDontSee('Current Inventory')->assertDontSee('report-inventory-table', false)->assertDontSee('Report inventory pages')->assertSee('Recent Stock Movements')
            ->assertSee('Report Flyer')->assertSee('Report Paper')->assertSee('Sale material usage')
            ->assertDontSee('Stock needs attention')->assertDontSee('Archived Product')
            ->assertViewHas('summary', ['total' => 2, 'quantity' => 1, 'low' => 1, 'out' => 1]);
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']))->get('/reports')->assertOk();
    }

    public function test_stock_warnings_live_on_products_and_filter_affected_items(): void
    {
        $this->seedReport();
        $this->get('/products')->assertOk()
            ->assertSee('class="stat-card stock-filter"', false)
            ->assertSee('Limited by Materials')->assertSee('Unavailable Products')
            ->assertSee('class="stock-filter-alert"', false)
            ->assertSee(route('products.index', ['status' => 'out_of_stock']), false)
            ->assertSee(route('products.index', ['status' => 'low_stock']), false);
        $this->get('/products?status=out_of_stock')->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('name')->all() === ['Empty Product']);
        $this->get('/products?status=low_stock')->assertOk()
            ->assertViewHas('products', fn ($products) => $products->pluck('name')->all() === ['Report Flyer']);
        foreach (['/reports', '/reports/print'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Stock needs attention')
                ->assertDontSee('Total Products')->assertDontSee('Current Inventory');
        }
    }

    public function test_filters_limit_inventory_status_and_movement_dates_and_direction(): void
    {
        $this->seedReport();
        $this->get('/reports?status=out_of_stock&movement=out&from=2026-10-21&to=2026-10-21')
            ->assertOk()->assertDontSee('Empty Product')->assertDontSee('Report Flyer')
            ->assertSee('Sale material usage')->assertDontSee('Legacy stock entry');
        $this->get('/reports?to=2026-10-20')->assertOk()->assertDontSee('Sale material usage');
        $this->get('/reports?from=2026-10-22&to=2026-10-20')->assertSessionHasErrors('to');
        $this->get('/reports?movement=invalid')->assertSessionHasErrors('movement');
    }

    public function test_sales_and_stock_movements_use_the_same_philippine_report_date(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-21 16:30:00', 'UTC'));
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
        $product = Product::create(['name' => 'Late order', 'price' => 10, 'stock' => 5]);
        $this->post(route('sales.checkout'), [
            'customer_type' => 'regular', 'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect(route('sales.payment'));
        $this->post(route('sales.complete'), ['order_id' => session('sales_order.order_id')])->assertSessionHasNoErrors();

        $this->get('/reports?from=2026-10-22&to=2026-10-22')->assertOk()
            ->assertViewHas('salesHistory', fn ($sales) => $sales->total() === 1)
            ->assertViewHas('movements', fn ($movements) => $movements->total() === 1)
            ->assertSee('Oct 22, 2026 12:30 AM');
        $this->get('/reports/print?from=2026-10-21&to=2026-10-21')->assertOk()
            ->assertViewHas('salesHistory', fn ($sales) => $sales->isEmpty())
            ->assertViewHas('movements', fn ($movements) => $movements->isEmpty());
    }

    public function test_material_report_uses_material_stock_and_units(): void
    {
        $this->seedReport();
        $this->get('/reports?inventory=materials')->assertOk()->assertSee('Report Paper')->assertDontSee('report-inventory-table', false)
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
        $this->get('/reports')->assertViewHas('movements', fn ($movements) => $movements->count() === 5 && $movements->total() === 27);
        $this->get('/reports/print?movement=in')->assertOk()->assertDontSee('Current Inventory')->assertDontSee('report-inventory-table', false)->assertSee('Report movement 0')->assertSee('Report movement 24')
            ->assertDontSee('Sale material usage')->assertDontSee('Inventory Alerts')
            ->assertViewHas('movements', fn ($movements) => $movements->count() === 26);
    }

    public function test_inventory_and_movement_tables_use_independent_five_row_pages(): void
    {
        $this->seedReport();
        $product = Product::firstOrFail();
        for ($i = 1; $i <= 23; $i++) {
            Product::create(['name' => sprintf('Page Product %02d', $i), 'price' => 10, 'stock' => 100]);
            StockMovement::create(['product_id' => $product->id, 'type' => 'in', 'quantity' => 1, 'remarks' => 'Extra movement '.$i]);
        }
        $this->get('/reports')->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->count() === 5 && $rows->total() === 25)
            ->assertViewHas('movements', fn ($rows) => $rows->count() === 5 && $rows->total() === 25)
            ->assertViewHas('summary', fn ($summary) => $summary['total'] === 25 && $summary['out'] === 1 && $summary['low'] === 1);
        $response = $this->get('/reports?inventory=products&inventory_page=3&movement_page=2&movement=in');
        $response->assertOk()->assertViewHas('rows', fn ($rows) => $rows->currentPage() === 3 && $rows->count() === 5)
            ->assertViewHas('movements', fn ($rows) => $rows->currentPage() === 2 && $rows->count() === 5);
        $this->assertStringContainsString('movement_page=2', $response->viewData('rows')->previousPageUrl());
        $this->assertStringContainsString('movement=in', $response->viewData('rows')->previousPageUrl());
        $this->assertStringContainsString('inventory_page=3', $response->viewData('movements')->previousPageUrl());
        $this->get('/reports/print')->assertOk()->assertViewHas('rows', fn ($rows) => $rows->count() === 25)
            ->assertDontSee('Page Product 01')->assertDontSee('Page Product 23')->assertDontSee('Report inventory pages');
    }

    public function test_warning_links_and_status_filters_cover_the_full_inventory(): void
    {
        $this->seedReport();
        for ($i = 1; $i <= 12; $i++) {
            $material = RawMaterial::create(['name' => sprintf('Unavailable Material %02d', $i), 'unit' => 'sheet', 'quantity' => 0, 'minimum_stock' => 5]);
            $product = Product::create(['name' => sprintf('Unavailable Print %02d', $i), 'price' => 10, 'stock' => 999]);
            $product->rawMaterials()->attach($material, ['quantity_per_unit' => 1]);
        }
        $this->get('/reports?status=out_of_stock&from=2026-10-20&movement=out')->assertOk()
            ->assertDontSee('Stock needs attention')
            ->assertDontSee('report-stock-out_of_stock', false)
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 13 && $rows->count() === 5 && collect($rows->items())->every(fn ($row) => $row['status'] === 'out_of_stock'));
        $this->get('/reports?status=out_of_stock&inventory_page=3')->assertOk()->assertViewHas('rows', fn ($rows) => $rows->count() === 3);
        $this->get('/reports?status=low_stock')->assertOk()->assertDontSee('report-stock-low_stock', false)
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
        $this->get('/reports?inventory=materials&status=out_of_stock')->assertOk()
            ->assertDontSee('Stock needs attention')->assertViewHas('rows', fn ($rows) => $rows->total() === 12 && $rows->count() === 5);
        $this->get('/reports?inventory=materials&status=low_stock')->assertOk()->assertSee('Report Paper')
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1);
    }

    public function test_reports_require_login_and_handle_empty_inventory(): void
    {
        $this->get('/reports')->assertRedirect('/login');
        $this->get('/reports/print')->assertRedirect('/login');
        $this->actingAs(User::factory()->create(['role' => 'admin', 'status' => 'active']))
            ->get('/reports')->assertOk()->assertDontSee('No inventory matches')->assertSee('No stock movements match');
    }

    public function test_sales_history_filters_philippine_dates_and_prints_all_pages(): void
    {
        $this->seedReport();
        $product = Product::where('name', 'Report Flyer')->firstOrFail();
        foreach (['2026-10-20 15:59:59', '2026-10-20 16:00:00', '2026-10-21 15:59:59', '2026-10-21 16:00:00'] as $index => $date) {
            Sale::create(['product_id' => $product->id, 'quantity' => 1, 'total_price' => 15,
                'sold_at' => $date, 'transaction_reference' => 'Boundary sale '.$index]);
        }
        $this->get('/reports?inventory=materials&movement=in&from=2026-10-21&to=2026-10-21')
            ->assertOk()->assertSee('Sales History')
            ->assertViewHas('salesHistory', fn ($sales) => $sales->pluck('transaction_reference')->sort()->values()->all() === ['Boundary sale 1', 'Boundary sale 2'])
            ->assertViewHas('salesHistory', fn ($sales) => $sales->total() === 2);
        for ($i = 0; $i < 11; $i++) {
            Sale::create(['product_id' => $product->id, 'quantity' => 1, 'total_price' => 15,
                'sold_at' => '2026-10-21 12:00:00', 'transaction_reference' => 'Paged sale '.$i]);
        }
        $this->get('/reports?sales_page=2&movement=out')->assertOk()
            ->assertViewHas('salesHistory', fn ($sales) => $sales->currentPage() === 2 && $sales->count() === 5 && $sales->total() === 15);
        $this->get('/reports/print')->assertOk()
            ->assertViewHas('salesHistory', fn ($sales) => $sales->contains('transaction_reference', 'Paged sale 0') && $sales->contains('transaction_reference', 'Paged sale 10'))
            ->assertViewHas('salesHistory', fn ($sales) => $sales->count() === 15);
    }
}
