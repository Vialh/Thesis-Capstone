<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'name',
        'description',
        'price',
        'stock',
        'low_stock_threshold',
        'category_id',
        'image',
        'archived_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'low_stock_threshold' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function hasEditableSalePrice(): bool
    {
        return str_starts_with(strtolower($this->name), 'photocopy');
    }

    public function rawMaterials()
    {
        return $this->belongsToMany(RawMaterial::class)->automaticConsumption()->withPivot('quantity_per_unit', 'print_width_ft', 'print_height_ft', 'allowance_cm')->withTimestamps();
    }

    public function availableQuantity(): int
    {
        if ($this->rawMaterials->isEmpty()) {
            return max(0, $this->stock);
        }

        return (int) $this->rawMaterials->map(function ($material) {
            if ($material->archived_at) {
                return 0;
            }
            $needed = (int) round((float) $material->pivot->quantity_per_unit * 1000);

            return $needed > 0 ? intdiv((int) round((float) $material->quantity * 1000), $needed) : 0;
        })->min();
    }

    public function hasLowStock(): bool
    {
        return $this->rawMaterials->isEmpty()
            ? $this->stock <= $this->low_stock_threshold
            : $this->rawMaterials->contains(fn ($material) => $material->archived_at || $material->quantity <= $material->minimum_stock);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }
}
