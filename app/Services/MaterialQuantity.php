<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class MaterialQuantity
{
    public const WHOLE_UNITS = ['sheet', 'sheets', 'piece', 'pieces', 'pc', 'pcs', 'item', 'items', 'unit', 'units', 'bottle', 'bottles', 'cartridge', 'cartridges', 'set', 'sets'];

    public static function whole(string $unit): bool
    {
        return in_array(strtolower(trim($unit)), self::WHOLE_UNITS, true);
    }

    public static function validate(string $unit, mixed $quantity, string $field = 'quantity'): void
    {
        if (self::whole($unit) && (int) round((float) $quantity * 1000) % 1000 !== 0) {
            throw ValidationException::withMessages([$field => 'Enter a whole number for '.$unit.'. Decimals are only allowed for measured materials.']);
        }
    }

    public static function format(mixed $quantity): string
    {
        return rtrim(rtrim(number_format((float) $quantity, 3), '0'), '.');
    }
}
