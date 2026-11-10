<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    protected $fillable = ['name', 'category', 'unit', 'quantity', 'minimum_stock', 'unit_cost', 'description', 'archived_at', 'roll_width_ft'];

    protected $casts = ['roll_width_ft' => 'decimal:3', 'quantity' => 'decimal:3', 'minimum_stock' => 'decimal:3', 'unit_cost' => 'decimal:2', 'archived_at' => 'datetime'];

    public function products()
    {
        return $this->belongsToMany(Product::class)->withPivot('quantity_per_unit', 'print_width_ft', 'print_height_ft', 'allowance_cm')->withTimestamps();
    }

    public function movements()
    {
        return $this->hasMany(RawMaterialMovement::class);
    }

    public function hasStockOrMovements(): bool
    {
        return (float) $this->quantity !== 0.0 || $this->movements()->exists();
    }
}
