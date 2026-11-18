<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sale extends Model
{
    protected $fillable = [
        'product_id',
        'quantity',
        'total_price',
        'sold_at',
        'transaction_reference',
        'material_cost',
        'customer_type',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'total_price' => 'decimal:2',
        'material_cost' => 'decimal:2',
        'sold_at' => 'datetime',
        'product_specifications' => 'array',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function loginLog(): BelongsTo
    {
        return $this->belongsTo(LoginLog::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $sale) {
            // Cashier identity comes from authentication, never submitted form fields.
            if ($user = auth()->user()) {
                $sale->user_id = $user->id;
                $sale->cashier_name = $user->name;
                $sale->cashier_email = $user->email;
                $sale->cashier_role = $user->role;
                if (request()->hasSession() && $id = request()->session()->get('login_log_id')) {
                    $sale->login_log_id = LoginLog::whereKey($id)->where('user_id', $user->id)
                        ->whereNull('signed_out_at')->value('id');
                }
            }
            $sale->product_name = $sale->product?->name;
            $sale->product_type = $sale->product?->product_type ?? 'product';
            $sale->product_description = $sale->product?->description;
            $sale->product_specifications = $sale->product?->orderSpecifications();
            $sale->transaction_reference ??= (string) \Illuminate\Support\Str::uuid();
        });

        static::created(function (self $sale) {
            if ($sale->product?->usesDirectStock()) {
                $sale->product()->decrement('stock', $sale->quantity);
            }
        });
    }
}
