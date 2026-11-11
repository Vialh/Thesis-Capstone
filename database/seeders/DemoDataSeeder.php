<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Explicit, repeatable demo dataset. Never included in the default seeder. */
class DemoDataSeeder extends Seeder
{
    protected int $accountCount = 100;
    protected int $adminCount = 10;
    protected int $materialCount = 2450;
    protected int $productCount = 2450;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo data is restricted to local and testing environments.');
        }

        DB::transaction(function () {
            $password = Hash::make('DemoPrint2026!');
            $firstNames = ['Maria', 'Juan', 'Angela', 'Miguel', 'Sofia', 'Gabriel', 'Isabella', 'Rafael', 'Camille', 'Paolo'];
            $lastNames = ['Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Ramos', 'Flores', 'Aquino', 'Castillo', 'Torres'];
            for ($i = 1; $i <= $this->accountCount; $i++) {
                $code = sprintf('%03d', $i);
                User::firstOrCreate(['username' => 'demo_user_'.$code], [
                    'name' => $firstNames[($i - 1) % 10].' '.$lastNames[intdiv($i - 1, 10)],
                    'email' => 'demo_user_'.$code.'@example.test',
                    'password' => $password,
                    'role' => $i <= $this->adminCount ? 'admin' : 'employee',
                    'status' => 'active',
                    'must_change_password' => true,
                ]);
            }

            // The first five material families match the five product categories below.
            $families = [
                ['Paper', 'sheet', ['Ivory Cardstock 250gsm', 'Matte Cardstock 300gsm', 'Glossy Cardstock 350gsm'], 3.50],
                ['Paper', 'sheet', ['A4 Coated Paper 120gsm', 'A5 Glossy Paper 150gsm', 'Letter Matte Paper 100gsm'], 1.50],
                ['Banners & Flexible Signage', 'meter', ['10 oz Tarpaulin', 'Blackout Tarpaulin', 'Panaflex Banner Media'], 65.00],
                ['Self-Adhesive Films & Stickers', 'meter', ['White Vinyl Sticker', 'Clear Vinyl Sticker', 'Glossy Adhesive Film'], 85.00],
                ['Paper', 'sheet', ['A4 Glossy Photo Paper', 'A4 Matte Photo Paper', 'Premium Satin Photo Paper'], 8.00],
                ['Inks', 'liter', ['Cyan Solvent Ink', 'Magenta Solvent Ink', 'Yellow Solvent Ink', 'Black Solvent Ink'], 750],
                ['Laminating Films', 'sheet', ['A4 Laminating Pouch', 'ID Laminating Pouch', 'A3 Laminating Film'], 5.00],
            ];
            $materials = array_fill(0, count($families), []);
            for ($i = 1; $i <= $this->materialCount; $i++) {
                $kind = ($i - 1) % count($families);
                $variant = intdiv($i - 1, count($families));
                [$category, $unit, $names, $cost] = $families[$kind];
                $minimum = $unit === 'liter' ? 0.5 : ($unit === 'meter' ? 10 : 100);
                $quantity = $variant % 20 === 0 ? 0 : ($variant % 10 === 0 ? $minimum / 2 : $minimum * (3 + $variant % 8));
                $material = RawMaterial::firstOrCreate(['name' => sprintf('[DEMO-RM-%04d] %s - Supply %03d', $i, $names[$variant % count($names)], $variant + 1)], [
                    'category' => $category, 'unit' => $unit, 'quantity' => $quantity,
                    'minimum_stock' => $minimum, 'unit_cost' => $cost + ($variant % 5) * 0.25,
                    'description' => 'Synthetic print-shop inventory for demonstration and load testing.',
                    'roll_width_ft' => $unit === 'meter' ? [3, 4, 5, 6][$variant % 4] : null,
                ]);
                if ($material->wasRecentlyCreated && $quantity > 0) {
                    $material->movements()->create([
                        'type' => 'stock_in', 'quantity' => $quantity, 'quantity_before' => 0,
                        'quantity_after' => $quantity, 'unit_cost' => $material->unit_cost,
                        'reference' => sprintf('DEMO-OPENING-%04d', $i), 'notes' => 'Demo opening stock',
                    ]);
                }
                $materials[$kind][] = $material;
            }

            $catalog = [
                ['Business Card', ['Standard Business Card', 'Premium Business Card', 'Double-sided Business Card'], 8.00],
                ['Flyers', ['Promotional Flyer', 'Event Flyer', 'Menu Leaflet'], 5.00],
                ['Tarpaulins', ['Birthday Tarpaulin', 'Business Banner', 'Event Tarpaulin'], 180.00],
                ['Stickers', ['Product Label Sticker', 'Custom Vinyl Decal', 'Packaging Sticker'], 40.00],
                ['Other Printing Products', ['Photo Print', 'Certificate Print', 'Art Print'], 35.00],
            ];
            $categories = [];
            foreach ($catalog as [$category]) {
                $categories[] = Category::firstOrCreate(['name' => $category], ['description' => 'Print-shop products.']);
            }
            for ($i = 1; $i <= $this->productCount; $i++) {
                $kind = ($i - 1) % count($catalog);
                $variant = intdiv($i - 1, count($catalog));
                [, $names, $price] = $catalog[$kind];
                $product = Product::firstOrCreate(['name' => sprintf('[DEMO-PR-%04d] %s - Design %03d', $i, $names[$variant % count($names)], $variant + 1)], [
                    'description' => 'Synthetic made-to-order printing product. Materials determine available stock.',
                    'category_id' => $categories[$kind]->id, 'price' => $price + ($variant % 15) * 2,
                    'stock' => 0, 'low_stock_threshold' => 5,
                ]);
                // Preserve any subsequent edits when this seeder is run again.
                if ($product->wasRecentlyCreated) {
                    $material = $materials[$kind][$variant % count($materials[$kind])];
                    $product->rawMaterials()->attach($material->id, [
                        'quantity_per_unit' => $material->unit === 'meter' ? 0.650 : 1,
                        'print_width_ft' => $material->unit === 'meter' ? 2 : null,
                        'print_height_ft' => $material->unit === 'meter' ? 2 : null,
                        'allowance_cm' => $material->unit === 'meter' ? 4.04 : 0,
                    ]);
                }
            }
        });

        $this->command?->info("Demo dataset ready: {$this->accountCount} users, {$this->productCount} products, {$this->materialCount} raw materials, plus material links and opening stock history. Existing records are preserved.");
    }
}
