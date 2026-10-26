<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;

class ShopSettings
{
    public static function get(): array
    {
        $stored = DB::table('shop_settings')->where('key', 'shop')->value('value');
        return array_replace(['name' => 'Camayo Magic Touch', 'address' => '', 'phone' => '', 'email' => '', 'reseller_discount' => 15], $stored ? json_decode($stored, true) : []);
    }
    public static function discount(): float
    {
        return (float) static::get()['reseller_discount'];
    }
    public static function save(array $values): void
    {
        DB::table('shop_settings')->updateOrInsert(['key' => 'shop'], ['value' => json_encode($values), 'updated_at' => now(), 'created_at' => now()]);
    }
}
