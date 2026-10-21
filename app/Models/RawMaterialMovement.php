<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawMaterialMovement extends Model
{
    protected $fillable = ['raw_material_id', 'type', 'quantity', 'quantity_before', 'quantity_after', 'unit_cost', 'notes'];

    protected $casts = ['quantity' => 'decimal:3', 'quantity_before' => 'decimal:3', 'quantity_after' => 'decimal:3'];
}
