<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\RawMaterial;
use Carbon\Carbon;
use Database\Seeders\MonthlySalesDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MonthlySalesDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_previous_month_is_repeatable_and_preserves_inventory_and_existing_sales(): void
    {
        Carbon::setTestNow('2026-11-11 12:00:00');
        try {
            $this->seed(MonthlySalesDemoSeeder::class);
            $sales = DB::table('sales')->get();
            $this->assertGreaterThan(300, $sales->count());
            $this->assertCount(31, $sales->map(fn ($sale) => substr($sale->sold_at, 0, 10))->unique());
            $this->assertSame('2026-10-01', substr($sales->min('sold_at'), 0, 10));
            $this->assertSame('2026-10-31', substr($sales->max('sold_at'), 0, 10));
            foreach ($sales as $sale) {
                $price = Product::findOrFail($sale->product_id)->price;
                $this->assertEquals(round($price * $sale->quantity, 2), (float) $sale->total_price);
                $this->assertNotNull($sale->user_id);
            }
            $stock = Product::pluck('stock', 'id')->all();
            $materials = RawMaterial::pluck('quantity', 'id')->all();
            $id = $sales->first()->id;
            DB::table('sales')->where('id', $id)->update(['total_price' => '123.45']);
            $this->seed(MonthlySalesDemoSeeder::class);
            $this->assertSame($sales->count(), DB::table('sales')->count());
            $this->assertEquals(123.45, DB::table('sales')->where('id', $id)->value('total_price'));
            $this->assertSame($stock, Product::pluck('stock', 'id')->all());
            $this->assertSame($materials, RawMaterial::pluck('quantity', 'id')->all());
        } finally {
            Carbon::setTestNow();
        }
    }
}
