<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    protected $fillable = ['name', 'category', 'unit', 'quantity', 'minimum_stock', 'unit_cost', 'description', 'archived_at'];

    protected $casts = ['quantity' => 'decimal:3', 'minimum_stock' => 'decimal:3', 'unit_cost' => 'decimal:2', 'archived_at' => 'datetime'];

    public function products()
    {
        return $this->belongsToMany(Product::class)->withPivot('quantity_per_unit')->withTimestamps();
    }

    public function movements()
    {
        return $this->hasMany(RawMaterialMovement::class);
    }
}
