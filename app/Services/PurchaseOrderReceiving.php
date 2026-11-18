<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RawMaterial;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderReceiving
{
    public function receive(PurchaseOrder $purchaseOrder, string $amount, string $requestKey, User $user, ?int $itemId = null): void
    {
        $quantity = BigDecimal::of($amount);

        DB::transaction(function () use ($purchaseOrder, $quantity, $requestKey, $user, $itemId) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            $prior = $order->events()->where('request_key', $requestKey)->first();
            if ($prior) {
                if (! $quantity->isEqualTo($prior->quantity) || $prior->recorded_by_id !== $user->id || ($prior->changes['item_id'] ?? null) !== $itemId) {
                    throw ValidationException::withMessages(['quantity' => 'This receipt was already submitted with different details. Reload the order and try again.']);
                }

                return;
            }

            $line = $order->items->isEmpty() && $itemId === null ? $order : $order->items->find($itemId);
            if (! $line || ! $order->canReceive() || $quantity->isGreaterThan($this->remaining($line))) {
                throw ValidationException::withMessages(['quantity' => 'The order must be open for receiving and the delivery cannot exceed the outstanding quantity.']);
            }

            $this->recordReceipt($order, $line, $quantity, $user, $requestKey);
        }, 3);
    }

    public function complete(PurchaseOrder $purchaseOrder, User $user): bool
    {
        return DB::transaction(function () use ($purchaseOrder, $user) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'completed') {
                return false;
            }

            $lines = $order->items->isEmpty() ? collect([$order]) : $order->items;
            $outstanding = $lines->filter(fn ($line) => $this->remaining($line)->isPositive());
            if (! $order->canComplete() || $outstanding->isEmpty()) {
                throw ValidationException::withMessages(['quantity' => 'This order is no longer open for completion.']);
            }

            foreach ($outstanding as $line) {
                $this->recordReceipt($order, $line, $this->remaining($line), $user);
            }

            return true;
        }, 3);
    }

    private function remaining(PurchaseOrder|PurchaseOrderItem $line): BigDecimal
    {
        return BigDecimal::of($line->quantity_ordered)->minus($line->quantity_received);
    }

    private function recordReceipt(PurchaseOrder $order, PurchaseOrder|PurchaseOrderItem $line, BigDecimal $quantity, User $user, ?string $requestKey = null): void
    {
        MaterialQuantity::validate($line->unit, (string) $quantity);
        if ($line->raw_material_id) {
            $this->receiveMaterial($line, $order->number, $quantity, $user);
        } else {
            $this->receiveProduct($line, $order->number, $quantity);
        }

        $line->quantity_received = (string) BigDecimal::of($line->quantity_received)->plus($quantity);
        if ($line instanceof PurchaseOrderItem) {
            $line->save();
        }
        $complete = $order->items->isEmpty() ? $this->remaining($order)->isZero()
            : $order->items->every(fn ($item) => $this->remaining($item)->isZero());
        $order->update([
            'quantity_received' => $order->items->first()?->quantity_received ?? $order->quantity_received,
            'status' => $complete ? 'completed' : 'partially_received',
        ]);
        $order->events()->create([
            'action' => 'received', 'status' => $order->status, 'quantity' => (string) $quantity,
            'changes' => $line instanceof PurchaseOrderItem ? ['item_id' => $line->id, 'item_name' => $line->item_name, 'unit' => $line->unit] : null,
            'request_key' => $requestKey, 'recorded_by_id' => $user->id, 'recorded_by_name' => $user->name,
        ]);
    }

    private function receiveMaterial(PurchaseOrder|PurchaseOrderItem $line, string $number, BigDecimal $quantity, User $user): void
    {
        $material = RawMaterial::whereKey($line->raw_material_id)->lockForUpdate()->first();
        if (! $material || $material->archived_at || $material->unit !== $line->unit) {
            throw ValidationException::withMessages(['quantity' => 'The ordered material is unavailable or its stock unit has changed.']);
        }

        $before = BigDecimal::of($material->quantity);
        $after = $before->plus($quantity);
        if ($after->isGreaterThan('999999999.999')) {
            throw ValidationException::withMessages(['quantity' => 'This delivery exceeds the maximum material stock quantity.']);
        }
        $material->update([
            'quantity' => (string) $after,
            'unit_cost' => $this->averageCost($before, $material->unit_cost, $quantity, $line->unit_cost, $after),
        ]);
        $material->movements()->create([
            'type' => 'stock_in', 'quantity' => (string) $quantity, 'quantity_before' => (string) $before,
            'quantity_after' => (string) $after, 'unit_cost' => $line->unit_cost,
            'purchase_total' => (string) $quantity->multipliedBy($line->unit_cost)->toScale(2, RoundingMode::HalfUp),
            'material_name' => $material->name, 'stock_unit' => $line->unit,
            'notes' => 'Received against '.$number,
            'recorded_by_id' => $user->id, 'recorded_by_name' => $user->name,
        ]);
    }

    private function receiveProduct(PurchaseOrder|PurchaseOrderItem $line, string $number, BigDecimal $quantity): void
    {
        $product = $line->product_id ? Product::whereKey($line->product_id)->lockForUpdate()->first() : null;
        if (! $product || $product->archived_at || ! $product->usesDirectStock()) {
            throw ValidationException::withMessages(['quantity' => 'The ordered product is unavailable or now uses a raw-material recipe.']);
        }

        $before = BigDecimal::of($product->stock);
        $after = $before->plus($quantity);
        if ($after->isGreaterThan('2147483647')) {
            throw ValidationException::withMessages(['quantity' => 'This delivery exceeds the maximum product stock quantity.']);
        }
        $product->update([
            'stock' => $after->toInt(),
            'purchase_cost' => $product->purchase_cost !== null || $before->isZero()
                ? $this->averageCost($before, $product->purchase_cost ?? '0', $quantity, $line->unit_cost, $after)
                : null,
        ]);
        $product->stockMovements()->create([
            'type' => 'in', 'quantity' => $quantity->toInt(), 'remarks' => 'Received against '.$number,
        ]);
    }

    private function averageCost(BigDecimal $before, string $oldCost, BigDecimal $quantity, string $unitCost, BigDecimal $after): string
    {
        return (string) $before->multipliedBy($oldCost)->plus($quantity->multipliedBy($unitCost))
            ->dividedBy($after, 2, RoundingMode::HalfUp);
    }
}
