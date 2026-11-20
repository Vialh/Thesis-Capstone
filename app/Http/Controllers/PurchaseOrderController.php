<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RawMaterial;
use App\Services\MaterialQuantity;
use App\Services\PurchaseOrderReceiving;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PurchaseOrderController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => ['nullable', Rule::in(array_keys(PurchaseOrder::STATUSES))],
        ]);
        $search = trim($filters['search'] ?? '');
        $orders = PurchaseOrder::withCount('items')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $pattern = '%'.$search.'%';
                $query->where('number', 'like', $pattern)->orWhere('supplier', 'like', $pattern)->orWhere('item_name', 'like', $pattern)
                    ->orWhereHas('items', fn ($items) => $items->where('item_name', 'like', $pattern));
            }))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('order_date')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('purchase-orders.index', compact('orders', 'filters'));
    }

    public function create()
    {
        return $this->form(new PurchaseOrder);
    }

    public function store(Request $request)
    {
        [$data, $items] = $this->orderData($request);
        $order = DB::transaction(function () use ($request, $data, $items) {
            $order = PurchaseOrder::create($data + ['status' => 'pending']);
            if (count($items) > 1) {
                $order->items()->createMany($items);
            }
            $order->update(['number' => 'PO-'.$order->order_date->format('Ymd').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)]);
            $this->record($request, $order, 'created');

            return $order;
        }, 3);

        return redirect()->route('purchase-orders.show', $order)->with('success', 'Purchase order created.');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $history = $purchaseOrder->events()->latest('id')->paginate(15);

        return view('purchase-orders.show', ['order' => $purchaseOrder->load('items'), 'history' => $history]);
    }

    public function edit(PurchaseOrder $purchaseOrder)
    {
        abort_unless($purchaseOrder->status === 'pending', 409, 'Only pending purchase orders can be edited.');

        return $this->form($purchaseOrder);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        [$data, $items] = $this->orderData($request);
        DB::transaction(function () use ($request, $purchaseOrder, $data, $items) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'pending') {
                throw ValidationException::withMessages(['order' => 'Only pending purchase orders can be edited.']);
            }
            $previousItems = $order->items;
            $originalLines = $previousItems->isEmpty() ? collect([$order]) : $previousItems;
            foreach ($items as &$item) {
                $original = $originalLines->first(fn ($line) => $line->product_id === $item['product_id'] && $line->raw_material_id === $item['raw_material_id']);
                if ($original) {
                    $item['product_specifications'] = $original->product_specifications;
                }
            }
            unset($item);
            $data['product_specifications'] = $items[0]['product_specifications'];
            $order->fill($data);
            $changes = [];
            foreach ($order->getDirty() as $field => $value) {
                $changes[$field] = ['from' => $order->getRawOriginal($field), 'to' => $value];
            }
            $updatedItems = count($items) > 1 ? $items : [];
            $fields = array_keys($items[0]);
            $previousData = $previousItems->map(fn ($line) => $line->only($fields))->all();
            $updatedLines = collect($updatedItems)->map(fn ($item) => new PurchaseOrderItem($item));
            if ($previousData !== $updatedLines->map(fn ($line) => $line->only($fields))->all()) {
                $describe = fn ($line) => "{$line->item_name} ({$line->quantity_ordered} {$line->unit} @ {$line->unit_cost})";
                $order->items()->delete();
                $order->items()->createMany($updatedItems);
                $changes['order_items'] = [
                    'from' => $originalLines->map($describe)->implode(', '),
                    'to' => collect($items)->map(fn ($item) => $describe(new PurchaseOrderItem($item)))->implode(', '),
                ];
            }
            if ($changes) {
                $order->save();
                $this->record($request, $order, 'edited', $changes);
            }
        }, 3);

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', 'Purchase order updated.');
    }

    public function status(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'ordered', 'cancelled'])]]);
        DB::transaction(function () use ($request, $purchaseOrder, $data) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if (! in_array($data['status'], $order->transitions(), true)) {
                throw ValidationException::withMessages(['status' => 'This status change is no longer available for the order.']);
            }
            $previous = $order->status;
            $order->update($data);
            $this->record($request, $order, 'status changed', ['status' => ['from' => $previous, 'to' => $order->status]]);
        }, 3);

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', 'Order status updated.');
    }

    public function receive(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderReceiving $receiving)
    {
        $data = $request->validate([
            'quantity' => 'required|numeric|min:0.001|max:999999999.999|decimal:0,3',
            'request_key' => 'required|uuid',
            'item_id' => 'nullable|integer|min:1',
        ]);
        $receiving->receive($purchaseOrder, (string) $data['quantity'], $data['request_key'], $request->user(), isset($data['item_id']) ? (int) $data['item_id'] : null);

        return redirect()->route('purchase-orders.show', $purchaseOrder)->with('success', 'Delivery recorded and stock updated.');
    }

    public function complete(Request $request, PurchaseOrder $purchaseOrder, PurchaseOrderReceiving $receiving)
    {
        $completed = $receiving->complete($purchaseOrder, $request->user());

        return back()->with('success', $completed
            ? 'Purchase order completed and stock updated.'
            : 'This purchase order is already completed.');
    }

    public function print(PurchaseOrder $purchaseOrder)
    {
        $creation = $purchaseOrder->events()->where('action', 'created')->oldest('id')->first();
        $completion = $purchaseOrder->status === 'completed'
            ? $purchaseOrder->events()->where('status', 'completed')->oldest('id')->first()
            : null;

        return view('purchase-orders.print', [
            'order' => $purchaseOrder->load('items'),
            'creation' => $creation,
            'completion' => $completion,
        ]);
    }

    private function form(PurchaseOrder $order)
    {
        $products = Product::physical()->whereNull('archived_at')->whereDoesntHave('rawMaterials')->orderBy('name')->get(['id', 'name']);
        $materials = RawMaterial::whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'unit']);

        $lines = $order->exists && $order->items->isNotEmpty() ? $order->items : collect([$order]);
        $formItems = $lines->map(fn ($line) => [
            'inventory_item' => $line->product_id ? 'product:'.$line->product_id : ($line->raw_material_id ? 'material:'.$line->raw_material_id : ''),
            'description' => $line->description, 'quantity_ordered' => $line->quantity_ordered, 'unit_cost' => $line->unit_cost,
        ])->all();

        return view('purchase-orders.form', compact('order', 'products', 'materials', 'formItems'));
    }

    private function orderData(Request $request): array
    {
        $data = $request->validate([
            'order_date' => 'required|date_format:Y-m-d',
            'expected_delivery_date' => 'required|date_format:Y-m-d|after_or_equal:order_date',
            'supplier' => 'required|string|max:255',
        ]);
        $rules = [
            'inventory_item' => ['required', 'string', 'regex:/^(product|material):[1-9][0-9]{0,17}$/'],
            'description' => 'nullable|string|max:5000',
            'quantity_ordered' => 'required|numeric|min:0.001|max:999999999.999|decimal:0,3',
            'unit_cost' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
        ];
        $items = [];
        if ($request->has('items')) {
            $validation = ['items' => 'required|array|min:1|max:50', 'items.*' => 'required|array:inventory_item,description,quantity_ordered,unit_cost'];
            foreach ($rules as $field => $rule) {
                $validation['items.*.'.$field] = $rule;
            }
            $validation['items.*.inventory_item'][] = 'distinct:strict';
            foreach ($request->validate($validation)['items'] as $index => $item) {
                $items[] = $this->itemData($item, "items.{$index}.");
            }
        } else {
            $items[] = $this->itemData($request->validate($rules));
        }

        $total = BigDecimal::zero();
        foreach ($items as $item) {
            $total = $total->plus($item['total_cost']);
        }
        if ($total->isGreaterThan('9999999999999999.99')) {
            throw ValidationException::withMessages(['items' => 'The order total exceeds the supported amount.']);
        }

        return [array_replace($data + $items[0], ['total_cost' => (string) $total]), $items];
    }

    private function itemData(array $data, string $prefix = ''): array
    {
        [$type, $id] = explode(':', $data['inventory_item']);
        $item = $type === 'product'
            ? Product::physical()->whereNull('archived_at')->whereDoesntHave('rawMaterials')->find($id)
            : RawMaterial::whereNull('archived_at')->find($id);
        if (! $item) {
            throw ValidationException::withMessages([$prefix.'inventory_item' => 'Choose an active stocked product or raw material.']);
        }
        $unit = $type === 'product' ? 'pieces' : $item->unit;
        MaterialQuantity::validate($unit, $data['quantity_ordered'], $prefix.'quantity_ordered');
        $total = BigDecimal::of((string) $data['quantity_ordered'])->multipliedBy((string) $data['unit_cost'])
            ->toScale(2, RoundingMode::HalfUp);
        if ($total->isGreaterThan('9999999999999999.99')) {
            throw ValidationException::withMessages([$prefix.'unit_cost' => 'The line total exceeds the supported amount.']);
        }

        unset($data['inventory_item']);

        return $data + ['description' => null,
            'product_id' => $type === 'product' ? $item->id : null,
            'raw_material_id' => $type === 'material' ? $item->id : null,
            'item_name' => $item->name, 'unit' => $unit, 'total_cost' => (string) $total,
            'product_specifications' => $type === 'product' ? $item->specifications : null,
        ];
    }

    private function record(Request $request, PurchaseOrder $order, string $action, ?array $changes = null): void
    {
        $order->events()->create([
            'action' => $action, 'status' => $order->status, 'changes' => $changes,
            'recorded_by_id' => $request->user()->id, 'recorded_by_name' => $request->user()->name,
        ]);
    }
}
