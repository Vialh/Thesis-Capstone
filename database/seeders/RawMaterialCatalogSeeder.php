<?php

namespace Database\Seeders;

use App\Models\RawMaterial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RawMaterialCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'Banners & Flexible Signage' => [
                'unit' => 'meter',
                'names' => ['Panaflex', 'Blackout tarpaulin', '10 oz tarpaulin'],
            ],
            'Inks' => [
                'unit' => 'liter',
                'names' => ['Cyan Ink (C)', 'Magenta Ink (M)', 'Yellow Ink (Y)', 'Black Ink (K)', 'Konika ink', 'Solvent ink', 'Sublimation ink'],
                'description' => 'Stock and unit cost are recorded per liter. Deduct manually only when a bottle is empty.',
            ],
            'Paper' => [
                'unit' => 'sheet',
                'names' => ['Short Bond Paper', 'Long Bond Paper', 'A4 Bond Paper', 'Legal Bond Paper', 'Photo Paper (Glossy)', 'Photo Paper (Matte)'],
            ],
            'Self-Adhesive Films & Stickers' => [
                'unit' => 'meter',
                'names' => ['Vinyl sticker', 'Clear sticker', 'Backlit'],
            ],
            'Laminating Films' => [
                'unit' => 'sheet',
                'names' => ['Laminating Film (ID size)', 'Laminating Film (A4 size)'],
            ],
            'Sticker Sheets' => [
                'unit' => 'sheet',
                'names' => ['Printable Vinyl Sticker Sheet'],
            ],
            'Finishing Supplies' => [
                'unit' => 'piece',
                'names' => ['Tarpaulin Eyelet'],
            ],
            'Sublimation Supplies' => [
                'unit' => 'sheet',
                'names' => ['Sublimation Transfer Paper', 'Heat Transfer Paper'],
            ],
            'Printing Blanks' => [
                'unit' => 'piece',
                'names' => ['Blank Sublimation Mug', 'Blank T-shirt', 'Blank Acrylic Keychain'],
            ],
        ];

        DB::transaction(function () use ($groups) {
            foreach ($groups as $category => $group) {
                foreach ($group['names'] as $name) {
                    // Keep existing stock, costs, dimensions and archived records intact.
                    RawMaterial::firstOrCreate(['name' => $name], [
                        'category' => $category,
                        'unit' => $group['unit'],
                        'quantity' => 0,
                        'minimum_stock' => 0,
                        'unit_cost' => 0,
                        'description' => $group['description'] ?? null,
                    ]);
                }
            }
        });
    }
}
