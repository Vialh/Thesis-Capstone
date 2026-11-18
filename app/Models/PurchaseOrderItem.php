<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'product_id', 'raw_material_id', 'item_name', 'description', 'unit',
        'quantity_ordered', 'quantity_received', 'unit_cost', 'total_cost', 'product_specifications',
    ];

    protected $casts = [
        'quantity_ordered' => 'decimal:3', 'quantity_received' => 'decimal:3',
        'unit_cost' => 'decimal:2', 'total_cost' => 'decimal:2', 'product_specifications' => 'array',
    ];
}
