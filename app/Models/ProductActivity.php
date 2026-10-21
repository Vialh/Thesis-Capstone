<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductActivity extends Model
{
    protected $fillable = [
        'actor_id',
        'actor_name',
        'action',
        'product_name',
        'message',
        'product_id',
        'raw_material_id',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function rawMaterial()
    {
        return $this->belongsTo(RawMaterial::class);
    }

    public static function recordForEmployee(string $action, string $productName, string $message, ?int $productId = null, ?int $rawMaterialId = null): void
    {
        $actor = auth()->user();

        if (!$actor || $actor->role !== 'employee') {
            return;
        }

        self::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'action' => $action,
            'product_name' => $productName,
            'message' => $message,
            'product_id' => $productId,
            'raw_material_id' => $rawMaterialId,
        ]);
    }
}
