<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductActivity;
use App\Models\StockMovement;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockMovementController extends Controller
{
    // =========================
    // STOCK IN
    // =========================

    public function createIn()
    {
        $products = Product::whereNull('archived_at')->orderBy('name')->get();

        return view('stock.in', compact('products'));
    }

    public function storeIn(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->whereNull('archived_at')],
            'quantity' => 'required|integer|min:1',
            'remarks' => 'nullable|string|max:500',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Add stock
        $previousStock = $product->stock;
        $product->increment('stock', $validated['quantity']);

        // Record stock movement
        StockMovement::create([
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => $validated['quantity'],
            'remarks' => $validated['remarks'] ?? null,
        ]);

        ProductActivity::recordForEmployee(
            'stock_in',
            $product->name,
            'added '.$validated['quantity'].' units to '.$product->name.'; stock changed from '.$previousStock.' to '.($previousStock + $validated['quantity']).'.'
        );

        return redirect()
            ->route('stock.in')
            ->with('success', 'Stock added successfully.');
    }


    // =========================
    // STOCK OUT
    // =========================

    public function createOut()
    {
        $products = Product::whereNull('archived_at')->orderBy('name')->get();

        return view('stock.out', compact('products'));
    }

    public function storeOut(Request $request)
    {
        $validated = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')->whereNull('archived_at')],
            'quantity' => 'required|integer|min:1',
            'remarks' => 'nullable|string|max:500',
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Check available stock
        if ($validated['quantity'] > $product->stock) {
            return back()
                ->withInput()
                ->withErrors([
                    'quantity' => 'Not enough stock available. Current stock: ' . $product->stock,
                ]);
        }

        // Remove stock
        $previousStock = $product->stock;
        $product->decrement('stock', $validated['quantity']);

        // Record stock movement
        StockMovement::create([
            'product_id' => $product->id,
            'type' => 'out',
            'quantity' => $validated['quantity'],
            'remarks' => $validated['remarks'] ?? null,
        ]);

        ProductActivity::recordForEmployee(
            'stock_out',
            $product->name,
            'removed '.$validated['quantity'].' units from '.$product->name.'; stock changed from '.$previousStock.' to '.($previousStock - $validated['quantity']).'.'
        );

        return redirect()
            ->route('stock.out')
            ->with('success', 'Stock removed successfully.');
    }


    // =========================
    // STOCK MOVEMENT HISTORY
    // =========================

    public function index()
    {
        $movements = StockMovement::with('product')
            ->latest()
            ->get();

        return view('stock.movements', compact('movements'));
    }
}