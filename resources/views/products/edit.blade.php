@extends('layouts.app')
@section('title', 'Edit Product')
@section('heading', 'Edit Product')
@section('content')
<div class="container">

    <form action="{{ route('products.update', $product) }}" method="POST">

        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="name">Product Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name', $product->name) }}"
                required
            >
        </div>
        <div class="form-group">
            <label for="category_id">Category</label>

            <select id="category_id" name="category_id">
            <option value="">Select Category</option>

            @foreach ($categories as $category)
            <option value="{{ $category->id }}"
                {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                {{ $category->name }}
            </option>
        @endforeach
    </select>
</div>

        <div class="form-group">
            <label for="description">Description</label>

            <textarea
                id="description"
                name="description"
            >{{ old('description', $product->description) }}</textarea>
        </div>

        <div class="form-group">
            <label for="price">Price</label>

            <input
                type="number"
                id="price"
                name="price"
                value="{{ old('price', $product->price) }}"
                step="0.01"
                min="0"
                required
            >
        </div>

        <div class="form-group">
            <label for="stock">Stock</label>

            <input
                type="number"
                id="stock"
                name="stock"
                value="{{ old('stock', $product->stock) }}"
                min="0"
                required
            >
        </div>

        <div class="form-group">
            <label for="low_stock_threshold">
                Low Stock Threshold
            </label>

            <input
                type="number"
                id="low_stock_threshold"
                name="low_stock_threshold"
                value="{{ old('low_stock_threshold', $product->low_stock_threshold) }}"
                min="0"
                required
            >
        </div>

        <div class="buttons">
            <button type="submit">
                Update Product
            </button>

            <a href="{{ route('products.index') }}"
               class="button secondary">
                Cancel
            </a>
        </div>

    </form>

</div>
@endsection
