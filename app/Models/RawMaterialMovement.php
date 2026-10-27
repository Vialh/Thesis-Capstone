<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawMaterialMovement extends Model
{
    protected $fillable = ['raw_material_id', 'type', 'quantity', 'quantity_before', 'quantity_after', 'unit_cost', 'notes', 'request_key', 'recorded_by_id', 'recorded_by_name', 'restock_batch_id', 'material_name', 'stock_unit', 'purchase_total'];

    protected static function booted(): void
    {
        static::created(function (self $movement) {
            if (! auth()->check() || $movement->type === 'job_usage') return;
            $name = RawMaterial::find($movement->raw_material_id)?->name ?? 'Raw material';
            AdminAuditLog::record('stock_changed', $name, 'Recorded '.$movement->type.' for '.$name.': '.$movement->quantity_before.' to '.$movement->quantity_after.'.');
        });
    }

    protected $casts = ['quantity' => 'decimal:3', 'quantity_before' => 'decimal:3', 'quantity_after' => 'decimal:3'];

    public function restockBatch()
    {
        return $this->belongsTo(RestockBatch::class);
    }
}
