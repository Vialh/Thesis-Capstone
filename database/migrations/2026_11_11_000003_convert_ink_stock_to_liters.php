<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $inks = DB::table('raw_materials')->where(function ($q) {
                $q->whereRaw("LOWER(TRIM(COALESCE(category, ''))) IN ('ink', 'inks')")
                    ->orWhereRaw("LOWER(TRIM(name)) LIKE 'ink%'")->orWhereRaw("LOWER(name) LIKE '% ink%'");
            })->get();
            foreach ($inks as $ink) {
                $unit = strtolower(trim($ink->unit));
                if (in_array($unit, ['ml', 'milliliter', 'milliliters', 'millilitre', 'millilitres'], true)) {
                    DB::table('raw_materials')->where('id', $ink->id)->update([
                        'quantity' => round($ink->quantity / 1000, 3),
                        'minimum_stock' => round($ink->minimum_stock / 1000, 3),
                        'unit_cost' => round($ink->unit_cost * 1000, 2),
                        'unit' => 'liter',
                    ]);
                    // History uses the material's stock unit, including purchase snapshots.
                    foreach (DB::table('raw_material_movements')->where('raw_material_id', $ink->id)->get() as $movement) {
                        DB::table('raw_material_movements')->where('id', $movement->id)->update([
                            'quantity' => round($movement->quantity / 1000, 3),
                            'quantity_before' => round($movement->quantity_before / 1000, 3),
                            'quantity_after' => round($movement->quantity_after / 1000, 3),
                            'unit_cost' => $movement->unit_cost === null ? null : round($movement->unit_cost * 1000, 2),
                            'stock_unit' => 'liter',
                        ]);
                    }
                } elseif (in_array($unit, ['l', 'liter', 'liters', 'litre', 'litres'], true)) {
                    DB::table('raw_materials')->where('id', $ink->id)->update(['unit' => 'liter']);
                }
            }
        });
    }

    public function down(): void
    {
        // Units cannot be safely reversed after new stock movements are recorded.
        throw new RuntimeException('Restore a database backup to reverse ink unit conversion.');
    }
};
