<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PurchaseOrder;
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
        $orders = PurchaseOrder::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $pattern = '%'.$search.'%';
                $query->where('number', 'like', $pattern)->orWhere('supplier', 'like', $pattern)->orWhere('item_name', 'like', $pattern);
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
        $data = $this->orderData($request);
        $order = DB::transaction(function () use ($request, $data) {
            $order = PurchaseOrder::create($data + ['status' => 'pending']);
            $order->update(['number' => 'PO-'.$order->order_date->format('Ymd').'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT)]);
            $this->record($request, $order, 'created');

            return $order;
        }, 3);

        return redirect()->route('purchase-orders.show', $order)->with('success', 'Purchase order created.');
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $history = $purchaseOrder->events()->latest('id')->paginate(15);

        return view('purchase-orders.show', ['order' => $purchaseOrder, 'history' => $history]);
    }

    public function edit(PurchaseOrder $purchaseOrder)
    {
        abort_unless($purchaseOrder->status === 'pending', 409, 'Only pending purchase orders can be edited.');

        return $this->form($purchaseOrder);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        $data = $this->orderData($request);
        DB::transaction(function () use ($request, $purchaseOrder, $data) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'pending') {
                throw ValidationException::withMessages(['order' => 'Only pending purchase orders can be edited.']);
            }
            if ($order->product_id === $data['product_id'] && $order->raw_material_id === $data['raw_material_id']) {
                unset($data['product_specifications']);
            }
            $order->fill($data);
            $changes = [];
            foreach ($order->getDirty() as $field => $value) {
                $changes[$field] = ['from' => $order->getRawOriginal($field), 'to' => $value];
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
        ]);
        $receiving->receive($purchaseOrder, (string) $data['quantity'], $data['request_key'], $request->user());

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
        return view('purchase-orders.print', ['order' => $purchaseOrder]);
    }

    private function form(PurchaseOrder $order)
    {
        $products = Product::physical()->whereNull('archived_at')->whereDoesntHave('rawMaterials')->orderBy('name')->get(['id', 'name']);
        $materials = RawMaterial::whereNull('archived_at')->orderBy('name')->get(['id', 'name', 'unit']);

        return view('purchase-orders.form', compact('order', 'products', 'materials'));
    }

    private function orderData(Request $request): array
    {
        $data = $request->validate([
            'order_date' => 'required|date_format:Y-m-d',
            'expected_delivery_date' => 'required|date_format:Y-m-d|after_or_equal:order_date',
            'supplier' => 'required|string|max:255',
            'inventory_item' => ['required', 'string', 'regex:/^(product|material):[1-9][0-9]{0,17}$/'],
            'description' => 'nullable|string|max:5000',
            'quantity_ordered' => 'required|numeric|min:0.001|max:999999999.999|decimal:0,3',
            'unit_cost' => 'required|numeric|min:0|max:9999999999.99|decimal:0,2',
        ]);
        [$type, $id] = explode(':', $data['inventory_item']);
        $item = $type === 'product'
            ? Product::physical()->whereNull('archived_at')->whereDoesntHave('rawMaterials')->find($id)
            : RawMaterial::whereNull('archived_at')->find($id);
        if (! $item) {
            throw ValidationException::withMessages(['inventory_item' => 'Choose an active stocked product or raw material.']);
        }
        $unit = $type === 'product' ? 'pieces' : $item->unit;
        MaterialQuantity::validate($unit, $data['quantity_ordered'], 'quantity_ordered');
        $total = BigDecimal::of((string) $data['quantity_ordered'])->multipliedBy((string) $data['unit_cost'])
            ->toScale(2, RoundingMode::HalfUp);
        if ($total->isGreaterThan('9999999999999999.99')) {
            throw ValidationException::withMessages(['unit_cost' => 'The order total exceeds the supported amount.']);
        }

        unset($data['inventory_item']);

        return $data + [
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
