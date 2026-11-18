<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\RawMaterial;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseOrderReceiving
{
    public function receive(PurchaseOrder $purchaseOrder, string $amount, string $requestKey, User $user): void
    {
        $quantity = BigDecimal::of($amount);

        DB::transaction(function () use ($purchaseOrder, $quantity, $requestKey, $user) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            $prior = $order->events()->where('request_key', $requestKey)->first();
            if ($prior) {
                if (! $quantity->isEqualTo($prior->quantity) || $prior->recorded_by_id !== $user->id) {
                    throw ValidationException::withMessages(['quantity' => 'This receipt was already submitted with different details. Reload the order and try again.']);
                }

                return;
            }

            $received = BigDecimal::of($order->quantity_received)->plus($quantity);
            if (! $order->canReceive() || $received->isGreaterThan($order->quantity_ordered)) {
                throw ValidationException::withMessages(['quantity' => 'The order must be open for receiving and the delivery cannot exceed the outstanding quantity.']);
            }

            $this->recordReceipt($order, $quantity, $received, $user, $requestKey);
        }, 3);
    }

    public function complete(PurchaseOrder $purchaseOrder, User $user): bool
    {
        return DB::transaction(function () use ($purchaseOrder, $user) {
            $order = PurchaseOrder::whereKey($purchaseOrder->id)->lockForUpdate()->firstOrFail();
            if ($order->status === 'completed') {
                return false;
            }

            $ordered = BigDecimal::of($order->quantity_ordered);
            $remaining = $ordered->minus($order->quantity_received);
            if (! $order->canComplete() || ! $remaining->isPositive()) {
                throw ValidationException::withMessages(['quantity' => 'This order is no longer open for completion.']);
            }

            $this->recordReceipt($order, $remaining, $ordered, $user);

            return true;
        }, 3);
    }

    private function recordReceipt(PurchaseOrder $order, BigDecimal $quantity, BigDecimal $received, User $user, ?string $requestKey = null): void
    {
        MaterialQuantity::validate($order->unit, (string) $quantity);
        if ($order->raw_material_id) {
            $this->receiveMaterial($order, $quantity, $user);
        } else {
            $this->receiveProduct($order, $quantity);
        }

        $order->update([
            'quantity_received' => (string) $received,
            'status' => $received->isEqualTo($order->quantity_ordered) ? 'completed' : 'partially_received',
        ]);
        $order->events()->create([
            'action' => 'received', 'status' => $order->status, 'quantity' => (string) $quantity,
            'request_key' => $requestKey, 'recorded_by_id' => $user->id, 'recorded_by_name' => $user->name,
        ]);
    }

    private function receiveMaterial(PurchaseOrder $order, BigDecimal $quantity, User $user): void
    {
        $material = RawMaterial::whereKey($order->raw_material_id)->lockForUpdate()->first();
        if (! $material || $material->archived_at || $material->unit !== $order->unit) {
            throw ValidationException::withMessages(['quantity' => 'The ordered material is unavailable or its stock unit has changed.']);
        }

        $before = BigDecimal::of($material->quantity);
        $after = $before->plus($quantity);
        if ($after->isGreaterThan('999999999.999')) {
            throw ValidationException::withMessages(['quantity' => 'This delivery exceeds the maximum material stock quantity.']);
        }
        $material->update([
            'quantity' => (string) $after,
            'unit_cost' => $this->averageCost($before, $material->unit_cost, $quantity, $order->unit_cost, $after),
        ]);
        $material->movements()->create([
            'type' => 'stock_in', 'quantity' => (string) $quantity, 'quantity_before' => (string) $before,
            'quantity_after' => (string) $after, 'unit_cost' => $order->unit_cost,
            'purchase_total' => (string) $quantity->multipliedBy($order->unit_cost)->toScale(2, RoundingMode::HalfUp),
            'material_name' => $material->name, 'stock_unit' => $order->unit,
            'notes' => 'Received against '.$order->number,
            'recorded_by_id' => $user->id, 'recorded_by_name' => $user->name,
        ]);
    }

    private function receiveProduct(PurchaseOrder $order, BigDecimal $quantity): void
    {
        $product = $order->product_id ? Product::whereKey($order->product_id)->lockForUpdate()->first() : null;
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
                ? $this->averageCost($before, $product->purchase_cost ?? '0', $quantity, $order->unit_cost, $after)
                : null,
        ]);
        $product->stockMovements()->create([
            'type' => 'in', 'quantity' => $quantity->toInt(), 'remarks' => 'Received against '.$order->number,
        ]);
    }

    private function averageCost(BigDecimal $before, string $oldCost, BigDecimal $quantity, string $unitCost, BigDecimal $after): string
    {
        return (string) $before->multipliedBy($oldCost)->plus($quantity->multipliedBy($unitCost))
            ->dividedBy($after, 2, RoundingMode::HalfUp);
    }
}
