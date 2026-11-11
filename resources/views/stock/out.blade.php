@extends('layouts.app')
@section('title', 'Stock Out')
@section('heading', 'Stock Out')
@section('content')
<div class="container">

    <a href="{{ url('/dashboard') }}" class="back">
        <x-icon name="arrow-left" /> Back to Dashboard
    </a>

    <form action="{{ route('stock.out.store') }}" method="POST">
        @csrf

        <label for="product_id">Product</label>

        <select name="product_id" id="product_id" required>
            <option value="">Select Product</option>

            @foreach($products as $product)
                <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>
                    {{ $product->name }} — Stock: {{ $product->stock }}
                </option>
            @endforeach
        </select>

        <label for="quantity">Quantity</label>

        <input
            type="number"
            name="quantity"
            id="quantity"
            min="1"
            required
            value="{{ old('quantity') }}"
        >

        <label for="remarks">Remarks</label>

        <textarea
            name="remarks"
            id="remarks"
            rows="4"
            placeholder="Optional remarks"
        >{{ old('remarks') }}</textarea>

        <button type="submit">
            Remove Stock
        </button>

    </form>

</div>
@endsection
