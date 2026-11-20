<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PurchaseOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'employee', 'status' => 'active']));
    }

    public function test_multiple_materials_can_be_received_separately_and_completed_once(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-18 03:15:00 UTC'));
        $creator = auth()->user()->name;
        $paper = RawMaterial::create(['name' => 'Order paper', 'unit' => 'sheet', 'quantity' => 2]);
        $roll = RawMaterial::create(['name' => 'Order roll', 'unit' => 'meter', 'quantity' => 1]);
        $this->post(route('purchase-orders.store'), [
            'order_date' => '2026-11-18', 'expected_delivery_date' => '2026-11-21', 'supplier' => 'Print Supply',
            'items' => [
                ['inventory_item' => 'material:'.$paper->id, 'quantity_ordered' => '5', 'unit_cost' => '3.00'],
                ['inventory_item' => 'material:'.$roll->id, 'quantity_ordered' => '2.125', 'unit_cost' => '4.00'],
            ],
        ])->assertSessionHasNoErrors();
        $order = PurchaseOrder::sole();
        $this->assertSame('23.50', $order->total_cost);
        $this->get(route('purchase-orders.edit', $order))->assertOk()->assertSee('items[1][quantity_ordered]');
        $this->get(route('purchase-orders.index', ['search' => 'Order roll']))->assertOk()->assertSee($order->number);
        $this->get(route('purchase-orders.print', $order))->assertOk()->assertSee('Order paper')->assertSee('Order roll')
            ->assertSee($creator)->assertSee('November 18, 2026, 11:15 AM PHT')->assertSee('Not completed');

        foreach (['approved', 'ordered'] as $status) {
            $this->patch(route('purchase-orders.status', $order), ['status' => $status])->assertSessionHasNoErrors();
        }
        $this->get(route('purchase-orders.show', $order))->assertOk()->assertSee('Quantity Received for Order roll');
        $receipt = ['item_id' => $order->items->first()->id, 'quantity' => '2', 'request_key' => (string) Str::uuid()];
        $this->post(route('purchase-orders.receive', $order), $receipt)->assertSessionHasNoErrors();
        $this->post(route('purchase-orders.receive', $order), $receipt)->assertSessionHasNoErrors();
        $this->assertSame('4.000', $paper->fresh()->quantity);
        $this->assertSame('1.000', $roll->fresh()->quantity);
        $this->assertSame('partially_received', $order->fresh()->status);

        $roll->update(['archived_at' => now()]);
        $this->post(route('purchase-orders.complete', $order))->assertSessionHasErrors('quantity');
        $this->assertSame('4.000', $paper->fresh()->quantity);
        $this->assertSame('partially_received', $order->fresh()->status);

        $roll->update(['archived_at' => null]);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-19 07:45:00 UTC'));
        $this->actingAs(User::factory()->create(['name' => 'Receiving Clerk', 'role' => 'employee', 'status' => 'active']));
        $this->withSession(['user_last_activity' => now()->timestamp]);
        $this->post(route('purchase-orders.complete', $order))->assertSessionHasNoErrors();
        $this->post(route('purchase-orders.complete', $order))->assertSessionHasNoErrors();
        $this->assertSame('7.000', $paper->fresh()->quantity);
        $this->assertSame('3.125', $roll->fresh()->quantity);
        $this->assertSame('completed', $order->fresh()->status);
        $this->get(route('purchase-orders.print', $order))->assertOk()
            ->assertSee($creator)->assertSee('Receiving Clerk')->assertSee('November 19, 2026, 3:45 PM PHT');
    }

    public function test_order_tracks_edits_and_partial_deliveries_without_increasing_stock_before_receipt(): void
    {
        $material = RawMaterial::create(['name' => 'Banner roll', 'unit' => 'meter', 'quantity' => '2.000', 'unit_cost' => '10.00']);
        $input = $this->input('material:'.$material->id, '5.125');
        $this->get(route('purchase-orders.create'))->assertOk()->assertSee('Banner roll');
        $this->post(route('purchase-orders.store'), $input)->assertSessionHasNoErrors();
        $order = PurchaseOrder::firstOrFail();
        $this->assertMatchesRegularExpression('/^PO-20261118-\d+$/', $order->number);
        $this->assertSame('102.50', $order->total_cost);
        $this->assertSame('2.000', $material->fresh()->quantity);

        $this->get(route('purchase-orders.edit', $order))->assertOk();
        $this->put(route('purchase-orders.update', $order), array_replace($input, ['description' => 'Heavy-duty banner']))
            ->assertSessionHasNoErrors();
        $this->get(route('purchase-orders.index', ['search' => 'Banner roll', 'status' => 'pending']))
            ->assertOk()->assertSee($order->number);
        $this->get(route('purchase-orders.print', $order))->assertOk()->assertSee('Heavy-duty banner');

        $status = route('purchase-orders.status', $order);
        $receive = route('purchase-orders.receive', $order);
        $receipt = ['request_key' => (string) Str::uuid(), 'quantity' => '2.000'];
        $this->post($receive, $receipt)->assertSessionHasErrors('quantity');
        $this->patch($status, ['status' => 'approved'])->assertSessionHasNoErrors();
        $this->patch($status, ['status' => 'ordered'])->assertSessionHasNoErrors();
        $this->patch($status, ['status' => 'completed'])->assertSessionHasErrors('status');
        $this->assertSame('2.000', $material->fresh()->quantity);
        $this->get(route('purchase-orders.show', $order))->assertOk()
            ->assertSee('Record Delivery')->assertSee('5.125 meter outstanding');

        $this->post($receive, $receipt)->assertSessionHasNoErrors();
        $this->post($receive, $receipt)->assertSessionHasNoErrors();
        $this->assertSame('4.000', $material->fresh()->quantity);
        $this->assertSame('15.00', $material->fresh()->unit_cost);
        $this->assertSame('partially_received', $order->fresh()->status);
        $this->post($receive, ['request_key' => (string) Str::uuid(), 'quantity' => '3.126'])->assertSessionHasErrors('quantity');
        $this->assertSame('4.000', $material->fresh()->quantity);
        $this->post(route('purchase-orders.complete', $order))->assertSessionHasNoErrors();
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('5.125', $order->fresh()->quantity_received);
        $this->assertSame('7.125', $material->fresh()->quantity);
        $this->assertSame(2, $material->movements()->where('notes', 'Received against '.$order->number)->count());
        $this->assertSame(6, $order->events()->count());
        $this->get(route('purchase-orders.show', $order))->assertOk()->assertSee('Order History')->assertSee('Completed');
    }

    public function test_list_can_complete_a_pending_order_and_stock_only_once(): void
    {
        $material = RawMaterial::create(['name' => 'Tarpaulin', 'unit' => 'meter', 'quantity' => '2.000']);
        $this->post(route('purchase-orders.store'), $this->input('material:'.$material->id, '5.125'))
            ->assertSessionHasNoErrors();
        $order = PurchaseOrder::firstOrFail();
        $index = route('purchase-orders.index');
        $complete = route('purchase-orders.complete', $order);
        $this->get($index)->assertOk()->assertSee($complete);
        $this->from($index)->post($complete)->assertRedirect($index)->assertSessionHasNoErrors();
        $this->from($index)->post($complete)->assertSessionHasNoErrors();
        $this->get($index)->assertOk()->assertSee('Completed')->assertDontSee($complete);

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame('5.125', $order->fresh()->quantity_received);
        $this->assertSame('7.125', $material->fresh()->quantity);
        $this->assertSame(1, $material->movements()->count());
        $this->assertSame(1, $order->events()->where('action', 'received')->count());
    }

    public function test_stocked_products_receive_whole_units_and_cancelled_orders_cannot_receive(): void
    {
        $product = Product::create(['name' => 'Ready-made frame', 'stock' => 2, 'price' => '99.00', 'purchase_cost' => '10.00']);
        $this->post(route('purchase-orders.store'), $this->input('product:'.$product->id, '2.500'))->assertSessionHasErrors('quantity_ordered');
        $input = $this->input('product:'.$product->id, '2');
        $this->post(route('purchase-orders.store'), $input)->assertSessionHasNoErrors();
        $this->post(route('purchase-orders.store'), $input)->assertSessionHasNoErrors();
        [$order, $cancelled] = PurchaseOrder::orderBy('id')->get();
        $this->assertNotSame($order->number, $cancelled->number);
        $this->patch(route('purchase-orders.status', $cancelled), ['status' => 'cancelled'])->assertSessionHasNoErrors();
        $this->post(route('purchase-orders.receive', $cancelled), ['request_key' => (string) Str::uuid(), 'quantity' => '2'])
            ->assertSessionHasErrors('quantity');
        $this->post(route('purchase-orders.complete', $cancelled))->assertSessionHasErrors('quantity');
        $this->assertSame(2, $product->fresh()->stock);

        foreach (['approved', 'ordered'] as $status) {
            $this->patch(route('purchase-orders.status', $order), ['status' => $status])->assertSessionHasNoErrors();
        }
        $this->post(route('purchase-orders.receive', $order), ['request_key' => (string) Str::uuid(), 'quantity' => '2'])
            ->assertSessionHasNoErrors();
        $product->refresh();
        $this->assertSame(4, $product->stock);
        $this->assertSame('15.00', $product->purchase_cost);
        $this->assertSame('99.00', $product->price);
        $this->assertDatabaseHas('stock_movements', ['product_id' => $product->id, 'type' => 'in', 'quantity' => 2]);
    }

    private function input(string $item, string $quantity): array
    {
        return [
            'order_date' => '2026-11-18', 'expected_delivery_date' => '2026-11-21', 'supplier' => 'Print Supply',
            'inventory_item' => $item, 'description' => 'Stock refill', 'quantity_ordered' => $quantity, 'unit_cost' => '20.00',
        ];
    }
}
