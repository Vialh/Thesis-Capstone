@extends('layouts.app')
@section('title', 'Stock In')
@section('heading', 'Stock In')
@section('content')
<section class="panel auxiliary-panel">
    @include('products.partials.active-catalog-link')

    <form action="{{ route('stock.in.store') }}" method="POST">
        @csrf

        <label for="product_id">Product</label>

        <select name="product_id" id="product_id" required>
            <option value="">Select Product</option>

            @foreach($products as $product)
                <option value="{{ $product->id }}" @selected((string) old('product_id') === (string) $product->id)>
                    {{ $product->name }} — Current Stock: {{ $product->stock }}
                </option>
            @endforeach
        </select>

        <br><br>

        <label for="quantity">Quantity</label>
        <input type="number" name="quantity" id="quantity" min="1" required value="{{ old('quantity') }}">

        <br><br>

        <label for="remarks">Remarks</label>
        <textarea name="remarks" id="remarks">{{ old('remarks') }}</textarea>

        <br><br>

        <button type="submit">Add Stock</button>
    </form>
</section>
@endsection
