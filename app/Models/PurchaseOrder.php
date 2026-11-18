<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'ordered' => 'Ordered',
        'partially_received' => 'Partially Received',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    protected $fillable = [
        'number', 'order_date', 'supplier', 'product_id', 'raw_material_id', 'item_name', 'description', 'unit',
        'quantity_ordered', 'quantity_received', 'unit_cost', 'total_cost', 'expected_delivery_date', 'status',
        'product_specifications',
    ];

    protected $casts = [
        'order_date' => 'date', 'expected_delivery_date' => 'date', 'quantity_ordered' => 'decimal:3',
        'quantity_received' => 'decimal:3', 'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2',
        'product_specifications' => 'array',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(PurchaseOrderEvent::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseOrderItem::class)->orderBy('id');
    }

    public function transitions(): array
    {
        return match ($this->status) {
            'pending' => ['approved', 'cancelled'],
            'approved' => ['ordered', 'cancelled'],
            'ordered', 'partially_received' => ['cancelled'],
            default => [],
        };
    }

    public function canReceive(): bool
    {
        return in_array($this->status, ['ordered', 'partially_received'], true);
    }

    public function canComplete(): bool
    {
        return in_array($this->status, ['pending', 'approved'], true) || $this->canReceive();
    }
}
