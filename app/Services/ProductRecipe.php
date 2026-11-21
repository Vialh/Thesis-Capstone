<?php

namespace App\Services;

use App\Models\RawMaterial;
use Illuminate\Validation\ValidationException;

class ProductRecipe
{
    public function make(array $rows): array
    {
        $materials = RawMaterial::whereIn('id', array_column($rows, 'raw_material_id'))->get()->keyBy('id');
        $recipe = [];
        foreach ($rows as $index => $row) {
            $material = $materials->get($row['raw_material_id']);
            if ($material?->isInk()) {
                throw ValidationException::withMessages(["materials.$index.raw_material_id" => 'Ink is tracked manually in liters. Record empty bottles in Raw Materials instead of adding ink per print.']);
            }
            $pivot = ['quantity_per_unit' => $row['quantity'] ?? null, 'print_width_ft' => null, 'print_height_ft' => null, 'allowance_cm' => 0];
            if (($row['mode'] ?? 'fixed') === 'size') {
                if (! $material?->roll_width_ft || strtolower(trim($material->unit)) !== 'meter') {
                    throw ValidationException::withMessages(["materials.$index.raw_material_id" => 'Size calculation requires a roll material measured in meters.']);
                }
                $width = (float) ($row['print_width_ft'] ?? 0);
                $height = (float) ($row['print_height_ft'] ?? 0);
                if ($width <= 0 || $height <= 0) {
                    throw ValidationException::withMessages(["materials.$index.print_width_ft" => 'Enter both print width and height in feet.']);
                }
                $lengths = [];
                if ($width <= (float) $material->roll_width_ft) {
                    $lengths[] = $height;
                }
                if ($height <= (float) $material->roll_width_ft) {
                    $lengths[] = $width;
                }
                if (! $lengths) {
                    throw ValidationException::withMessages(["materials.$index.print_width_ft" => 'This print does not fit the selected roll width, even when rotated. Choose a wider roll.']);
                }
                $allowance = (float) ($row['allowance_cm'] ?? 0);
                $meters = ceil((min($lengths) * 0.3048 + $allowance / 100) * 1000 - 0.0000001) / 1000;
                $pivot = ['quantity_per_unit' => number_format($meters, 3, '.', ''), 'print_width_ft' => $width, 'print_height_ft' => $height, 'allowance_cm' => $allowance];
            } elseif (! $pivot['quantity_per_unit']) {
                throw ValidationException::withMessages(["materials.$index.quantity" => 'Enter the quantity used for one product.']);
            }
            $recipe[$row['raw_material_id']] = $pivot;
        }

        return $recipe;
    }
}
