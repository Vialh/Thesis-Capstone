<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Historical reporting samples; opening inventory remains unchanged. */
class MonthlySalesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo data is restricted to local and testing environments.');
        }

        $month = CarbonImmutable::now()->startOfMonth()->subMonth();
        DB::transaction(function () use ($month) {
            $this->call(SmallDemoDataSeeder::class);
            $products = Product::with('rawMaterials')->where('name', 'like', '[DEMO-PR-%')
                ->whereNull('archived_at')->orderBy('id')->limit(30)->get();
            $cashiers = User::where('username', 'like', 'demo_user_%')
                ->where('email', 'like', '%@example.test')->where('status', 'active')
                ->whereNull('archived_at')->orderBy('id')->limit(10)->get();
            if ($products->isEmpty() || $cashiers->isEmpty()) {
                throw new \RuntimeException('Active demo products and cashiers are required.');
            }

            for ($day = 1; $day <= $month->daysInMonth; $day++) {
                $date = $month->addDays($day - 1);
                $orders = $date->isWeekend() ? 6 + $day % 4 : 12 + $day % 7;
                for ($order = 1; $order <= $orders; $order++) {
                    // Stable UUID-shaped identifiers make sequential reruns repeatable.
                    $hash = md5('capstone-demo-sales-'.$date->toDateString().'-'.$order);
                    $reference = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-4'.substr($hash, 13, 3)
                        .'-a'.substr($hash, 17, 3).'-'.substr($hash, 20, 12);
                    if (DB::table('sales')->where('transaction_reference', $reference)->exists()) {
                        continue;
                    }
                    $cashier = $cashiers[($day + $order) % $cashiers->count()];
                    $soldAt = $date->setTime(8 + intdiv($order - 1, 2), ($order * 13 + $day) % 60);
                    for ($line = 0; $line < 1 + $order % 3; $line++) {
                        $product = $products[($day * 3 + $order + $line * 7) % $products->count()];
                        $quantity = 1 + ($day + $order * 3 + $line) % 15;
                        $costCents = 0;
                        foreach ($product->rawMaterials as $material) {
                            $costCents += (int) round((float) $material->pivot->quantity_per_unit
                                * $quantity * (int) round((float) $material->unit_cost * 100));
                        }
                        // Direct inserts intentionally bypass live checkout stock deductions.
                        DB::table('sales')->insert([
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'quantity' => $quantity,
                            'total_price' => number_format((int) round((float) $product->price * 100) * $quantity / 100, 2, '.', ''),
                            'material_cost' => $product->rawMaterials->isEmpty() ? null : number_format($costCents / 100, 2, '.', ''),
                            'customer_type' => 'regular',
                            'transaction_reference' => $reference,
                            'user_id' => $cashier->id,
                            'cashier_name' => $cashier->name,
                            'cashier_email' => $cashier->email,
                            'cashier_role' => $cashier->role,
                            'sold_at' => $soldAt,
                            'created_at' => $soldAt,
                            'updated_at' => $soldAt,
                        ]);
                    }
                }
            }
        });
        $this->command?->info('Demo sales ready for '.$month->format('F Y').'. Current stock and existing sales are preserved.');
    }
}
