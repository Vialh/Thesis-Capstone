<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LoginLog extends Model
{
    protected $fillable = ['user_id', 'user_name', 'user_email', 'user_role', 'signed_in_at', 'signed_out_at'];
    protected $casts = ['signed_in_at' => 'datetime', 'signed_out_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public static function closeForRequest(Request $request): void
    {
        if ($request->user() && $id = $request->session()->get('login_log_id')) {
            static::whereKey($id)->where('user_id', $request->user()->id)->whereNull('signed_out_at')
                ->update(['signed_out_at' => now(), 'updated_at' => now()]);
        }
    }
}
