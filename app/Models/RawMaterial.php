<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RawMaterial extends Model
{
    public const STOCK_STATUSES = [
        'in_stock' => 'In Stock',
        'needs_restocking' => 'Needs Restocking',
        'low_stock' => 'Low Stock',
        'out_of_stock' => 'Out of Stock',
        'over_ceiling' => 'Above Ceiling',
    ];

    protected $fillable = ['name', 'category', 'unit', 'quantity', 'minimum_stock', 'restock_level', 'ceiling_stock', 'unit_cost', 'description', 'archived_at', 'roll_width_ft'];

    protected $casts = ['roll_width_ft' => 'decimal:3', 'quantity' => 'decimal:3', 'minimum_stock' => 'decimal:3', 'restock_level' => 'decimal:3', 'ceiling_stock' => 'decimal:3', 'unit_cost' => 'decimal:2', 'archived_at' => 'datetime'];

    public function stockStatus(): string
    {
        return match (true) {
            $this->quantity <= 0 => 'out_of_stock',
            $this->quantity <= $this->minimum_stock => 'low_stock',
            $this->restock_level !== null && $this->quantity <= $this->restock_level => 'needs_restocking',
            $this->ceiling_stock !== null && $this->quantity > $this->ceiling_stock => 'over_ceiling',
            default => 'in_stock',
        };
    }

    public function scopeWithStockStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'out_of_stock' => $query->where('quantity', '<=', 0),
            'low_stock' => $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'minimum_stock'),
            'needs_restocking' => $query->where('quantity', '>', 0)->whereColumn('quantity', '>', 'minimum_stock')->whereColumn('quantity', '<=', 'restock_level'),
            'over_ceiling' => $query->whereColumn('quantity', '>', 'ceiling_stock'),
            'in_stock' => $query->where('quantity', '>', 0)
                ->whereRaw('quantity > COALESCE(restock_level, minimum_stock)')
                ->where(fn (Builder $query) => $query->whereNull('ceiling_stock')->orWhereColumn('quantity', '<=', 'ceiling_stock')),
            default => $query,
        };
    }

    public function isInk(): bool
    {
        return in_array(strtolower(trim($this->category ?? '')), ['ink', 'inks'], true)
            || str_starts_with(strtolower(trim($this->name ?? '')), 'ink')
            || str_contains(strtolower($this->name ?? ''), ' ink');
    }

    public function scopeAutomaticConsumption($query)
    {
        return $query->whereRaw("LOWER(TRIM(COALESCE(raw_materials.category, ''))) NOT IN ('ink', 'inks')")
            ->whereRaw("LOWER(TRIM(raw_materials.name)) NOT LIKE 'ink%'")
            ->whereRaw("LOWER(raw_materials.name) NOT LIKE '% ink%'");
    }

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
