<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockMovementController extends Controller
{
    // =========================
    // STOCK IN
    // =========================

    public function createIn()
    {
        $products = Product::physical()->whereNull('archived_at')->whereDoesntHave('rawMaterials')->orderBy('name')->get();

        return view('stock.in', compact('products'));
    }

    public function storeIn(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->whereNull('archived_at')],
            'quantity' => 'required|integer|min:1|max:2147483647',
            'remarks' => 'nullable|string|max:500',
        ]);

        $this->adjust($validated, 'in');

        return redirect()
            ->route('stock.in')
            ->with('success', 'Stock added successfully.');
    }

    // =========================
    // STOCK OUT
    // =========================

    public function createOut()
    {
        $products = Product::physical()->whereNull('archived_at')->whereDoesntHave('rawMaterials')->orderBy('name')->get();

        return view('stock.out', compact('products'));
    }

    public function storeOut(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->whereNull('archived_at')],
            'quantity' => 'required|integer|min:1|max:2147483647',
            'remarks' => 'nullable|string|max:500',
        ]);

        $this->adjust($validated, 'out');

        return redirect()
            ->route('stock.out')
            ->with('success', 'Stock removed successfully.');
    }

    // =========================
    // STOCK MOVEMENT HISTORY
    // =========================

    private function adjust(array $data, string $type): void
    {
        DB::transaction(function () use ($data, $type) {
            $product = Product::whereKey($data['product_id'])->whereNull('archived_at')->lockForUpdate()->firstOrFail();
            if ($product->isService()) {
                throw ValidationException::withMessages(['product_id' => 'Services do not have physical stock.']);
            }
            if ($product->rawMaterials()->exists()) {
                throw ValidationException::withMessages(['product_id' => 'This product uses raw materials. Adjust its materials in Raw Materials instead.']);
            }
            $before = $product->stock;
            $after = $before + ($type === 'in' ? $data['quantity'] : -$data['quantity']);
            if ($after < 0 || $after > 2147483647) {
                throw ValidationException::withMessages(['quantity' => 'This adjustment exceeds available stock or the stock limit.']);
            }
            $product->update(['stock' => $after]);
            StockMovement::create(['product_id' => $product->id, 'type' => $type, 'quantity' => $data['quantity'], 'remarks' => $data['remarks'] ?? null]);
            ProductActivity::recordForEmployee('stock_'.$type, $product->name, 'updated '.$product->name.' stock from '.$before.' to '.$after.'.', $product->id);
        });
    }

    public function index()
    {
        $movements = StockMovement::with('product')
            ->latest()
            ->get();

        return view('stock.movements', compact('movements'));
    }
}
