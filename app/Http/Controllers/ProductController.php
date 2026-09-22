<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;
use App\Models\Category;

class ProductController extends Controller
{
    // Display all products
    public function index()
    {
        $products = Product::latest()->get();

        return view('products.index', compact('products'));
    }

    // Show the add product form
    
public function create()
{
    $categories = Category::orderBy('name')->get();

    return view('products.create', compact('categories'));
}

public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'price' => 'required|numeric|min:0',
        'stock' => 'required|integer|min:0',
        'low_stock_threshold' => 'required|integer|min:0',
        'category_id' => 'nullable|exists:categories,id',
    ]);

    Product::create($validated);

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
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'description' => 'nullable|string',
        'price' => 'required|numeric|min:0',
        'stock' => 'required|integer|min:0',
        'low_stock_threshold' => 'required|integer|min:0',
        'category_id' => 'nullable|exists:categories,id',
    ]);

    $product->update($validated);

    return redirect()
        ->route('products.index')
        ->with('success', 'Product updated successfully.');
}



    // Delete a product
    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }
}
