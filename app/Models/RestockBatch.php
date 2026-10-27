<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RestockBatch extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['total_cost' => 'decimal:2'];

    public function movements()
    {
        return $this->hasMany(RawMaterialMovement::class);
    }
}
