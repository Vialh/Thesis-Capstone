<!DOCTYPE html>
<html>
<head>
    <title>Stock In</title>
</head>
<body>

    <h1>Stock In</h1>

    @if(session('success'))
        <p>{{ session('success') }}</p>
    @endif

    @if($errors->any())
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <form action="{{ route('stock.in.store') }}" method="POST">
        @csrf

        <label for="product_id">Product</label>

        <select name="product_id" id="product_id" required>
            <option value="">Select Product</option>

            @foreach($products as $product)
                <option value="{{ $product->id }}">
                    {{ $product->name }} — Current Stock: {{ $product->stock }}
                </option>
            @endforeach
        </select>

        <br><br>

        <label for="quantity">Quantity</label>
        <input type="number" name="quantity" id="quantity" min="1" required>

        <br><br>

        <label for="remarks">Remarks</label>
        <textarea name="remarks" id="remarks"></textarea>

        <br><br>

        <button type="submit">Add Stock</button>
    </form>

</body>
</html>

