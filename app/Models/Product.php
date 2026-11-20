<?php

namespace App\Models;

use App\Services\PhotocopyVariants;
use App\Services\PhotoPrintPriceList;
use App\Services\RushIdPriceList;
use App\Services\SizedProductVariants;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const TYPES = ['product' => 'Product', 'service' => 'Service'];
    public const UNLIMITED_SERVICE_QUANTITY = 2147483647;

    public static function inferLegacyType(string $name): string
    {
        return preg_match('/^(?:photocopy\b|rush[ -]+id\b|photo[ -]+print|tarpaulin\b|lamination\b|mug printing\b|t[ -]?shirt printing\b|printing services?\b)/i', trim($name))
            ? 'service' : 'product';
    }

    public function isService(): bool
    {
        return $this->product_type === 'service';
    }

    public function scopePhysical($query)
    {
        return $query->where('products.product_type', 'product');
    }

    public function usesDirectStock(): bool
    {
        return ! $this->isService() && $this->rawMaterials->isEmpty();
    }

    public const MINIMUM_ORDER_SPECIFICATION = 'Minimum Order Quantity';

    public function minimumOrderQuantity(): int
    {
        foreach ($this->specifications ?? [] as $specification) {
            if (strcasecmp($specification['label'], self::MINIMUM_ORDER_SPECIFICATION) === 0) {
                return filter_var($specification['value'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]) ?: 1;
            }
        }

        return 1;
    }

    protected $fillable = [
        'name',
        'product_type',
        'description',
        'specifications',
        'price',
        'purchase_cost',
        'markup_percentage',
        'stock',
        'low_stock_threshold',
        'category_id',
        'image',
        'archived_at',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'specifications' => 'array',
        'purchase_cost' => 'decimal:2',
        'markup_percentage' => 'decimal:2',
        'stock' => 'integer',
        'low_stock_threshold' => 'integer',
        'archived_at' => 'datetime',
    ];

    public function hasEditableSalePrice(): bool
    {
        return str_starts_with(strtolower($this->name), 'photocopy');
    }

    public function orderSpecifications(): ?array
    {
        $rushIdSet = RushIdPriceList::identify($this->name);
        if ($rushIdSet !== null) {
            $extra = array_filter($this->specifications ?? [], fn ($row) => ! in_array(mb_strtolower($row['label']), ['set', 'set contents'], true));

            return [
                ['label' => 'Set', 'value' => $rushIdSet],
                ['label' => 'Set Contents', 'value' => RushIdPriceList::SETS[$rushIdSet]['contents']],
                ...array_values($extra),
            ];
        }
        $photoSize = PhotoPrintPriceList::identify($this->name);
        if ($photoSize !== null) {
            $extra = array_filter($this->specifications ?? [], fn ($row) => ! in_array(mb_strtolower($row['label']), ['size', 'paper size', 'copies per set'], true));

            return [
                ['label' => 'Size', 'value' => $photoSize],
                ['label' => 'Copies per Set', 'value' => (string) PhotoPrintPriceList::SIZES[$photoSize]['copies']],
                ...array_values($extra),
            ];
        }
        $variant = PhotocopyVariants::identify($this->name);
        if ($variant === null) {
            $size = SizedProductVariants::identify($this)['size'] ?? null;
            if ($size === null || collect($this->specifications ?? [])->contains(fn ($row) => in_array(mb_strtolower($row['label']), ['size', 'paper size'], true))) {
                return $this->specifications;
            }

            return [['label' => 'Size', 'value' => $size], ...($this->specifications ?? [])];
        }

        $extra = array_filter($this->specifications ?? [], fn ($row) => ! in_array(strtolower($row['label']), ['paper size', 'print type'], true));

        return [
            ['label' => 'Paper Size', 'value' => $variant['size']],
            ['label' => 'Print Type', 'value' => PhotocopyVariants::TYPES[$variant['type']]],
            ...array_values($extra),
        ];
    }

    public function rawMaterials()
    {
        return $this->belongsToMany(RawMaterial::class)->automaticConsumption()->withPivot('quantity_per_unit', 'print_width_ft', 'print_height_ft', 'allowance_cm')->withTimestamps();
    }

    public function orderMaterialRequirements(): array
    {
        return $this->rawMaterials->map(fn ($material) => [
            'id' => $material->id,
            'name' => $material->name,
            'stock' => $material->archived_at ? 0 : (int) round((float) $material->quantity * 1000),
            'perUnit' => (int) round((float) $material->pivot->quantity_per_unit * 1000),
        ])->all();
    }

    public function availableQuantity(): int
    {
        if ($this->rawMaterials->isEmpty()) {
            return $this->isService() ? self::UNLIMITED_SERVICE_QUANTITY : max(0, $this->stock);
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
            ? ! $this->isService() && $this->stock <= $this->low_stock_threshold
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
