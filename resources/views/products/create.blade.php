@extends('layouts.app')
@section('title', 'Add Product')
@section('heading', 'Add Product')
@section('content')
<div class="container">

    <form action="{{ route('products.store') }}" method="POST">

        @csrf

        <div class="form-group">
            <label for="name">Product Name</label>

            <input
                type="text"
                id="name"
                name="name"
                value="{{ old('name') }}"
                placeholder="Enter product name"
                required
            >
        </div>
        <div class="form-group">
    <label for="category_id">Category</label>

    <select id="category_id" name="category_id">
        <option value="">Select Category</option>

        @foreach ($categories as $category)
            <option value="{{ $category->id }}"
                {{ old('category_id') == $category->id ? 'selected' : '' }}>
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
                placeholder="Enter product description"
            >{{ old('description') }}</textarea>
        </div>

        <div class="form-group">
            <label for="price">Price</label>

            <input
                type="number"
                id="price"
                name="price"
                value="{{ old('price') }}"
                step="0.01"
                min="0"
                placeholder="0.00"
                required
            >
        </div>

        <div class="form-group">
            <label for="stock">Stock</label>

            <input
                type="number"
                id="stock"
                name="stock"
                value="{{ old('stock', 0) }}"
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
                value="{{ old('low_stock_threshold', 5) }}"
                min="0"
                required
            >
        </div>

        <div class="buttons">
            <button type="submit">
                Add Product
            </button>

            <a href="{{ route('products.index') }}"
               class="button secondary">
                Cancel
            </a>
        </div>

    </form>

</div>
@endsection
