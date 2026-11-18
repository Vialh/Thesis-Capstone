<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderEvent extends Model
{
    protected $fillable = [
        'recorded_by_id', 'recorded_by_name', 'action', 'status', 'quantity', 'request_key', 'changes',
    ];

    protected $casts = ['quantity' => 'decimal:3', 'changes' => 'array'];
}
