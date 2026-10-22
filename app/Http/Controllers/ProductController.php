<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductActivity;
use Illuminate\Http\Request;
use App\Models\Category;

class ProductController extends Controller
{
    // Display all products
    public function index()
    {
        $searchTerm = request()->validate(['search' => 'nullable|string|max:255'])['search'] ?? '';
        $products = Product::whereNull('archived_at')->latest()->get();
        $categories = Category::orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'searchTerm'));
    }

    public function archived()
    {
        $products = Product::whereNotNull('archived_at')->latest('archived_at')->paginate(10);

        return view('products.archived', compact('products'));
    }

    // Keep every add-item entry point on Products with the floating form open.
    public function create()
    {
        return $this->index()->with('openAddItem', true);
    }

    public function store(Request $request)
    {
        $request->merge(['_product_form' => 'create']);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::create($validated);

        ProductActivity::recordForEmployee(
            'created',
            $product->name,
            'added item '.$product->name.' at price ₱'.number_format((float) $product->price, 2).' with stock '.$product->stock.'.',
            $product->id
        );

        return redirect()
            ->route('products.index')
            ->with('success', 'Product added successfully.');
    }

    // Show one product
    public function show(Product $product)
    {
        return view('products.show', compact('product'));
    }

    // Show the edit form
    public function edit(Product $product)
    {
        $categories = Category::orderBy('name')->get();

        return view('products.edit', compact('product', 'categories'));
    }

    // Update a product
    public function update(Request $request, Product $product)
    {
        $request->merge(['_product_form' => 'edit', '_product_id' => $product->id]);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
            'category_id' => 'nullable|exists:categories,id',
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $changes = [];
        $trackedFields = [
            'name' => 'name',
            'price' => 'price',
            'stock' => 'stock',
            'low_stock_threshold' => 'low stock threshold',
            'category_id' => 'category',
            'description' => 'description',
        ];

        foreach ($trackedFields as $field => $label) {
            if ((string) $product->getAttribute($field) !== (string) ($validated[$field] ?? null)) {
                $oldValue = $product->getAttribute($field);
                $newValue = $validated[$field] ?? null;

                if ($field === 'price') {
                    $oldValue = '₱'.number_format((float) $oldValue, 2);
                    $newValue = '₱'.number_format((float) $newValue, 2);
                }

                $changes[] = $label.' changed from '.($oldValue ?? 'empty').' to '.($newValue ?? 'empty');
            }
        }

        $product->update($validated);

        if ($changes) {
            ProductActivity::recordForEmployee(
                'updated',
                $product->name,
                'updated item '.$product->name.': '.implode('; ', $changes).'.',
                $product->id
            );
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function archive(Product $product)
    {
        $product->update(['archived_at' => now()]);

        return redirect()
            ->route('products.index')
            ->with('success', 'Product archived successfully.');
    }

    public function restore(Product $product)
    {
        $product->update(['archived_at' => null]);

        return redirect()
            ->route('products.archived')
            ->with('success', 'Product restored successfully.');
    }
}
