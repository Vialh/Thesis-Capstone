<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Stock Out</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f6fa;
        }

        .container {
            width: 500px;
            max-width: 90%;
            margin: 60px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }

        h2 {
            margin-top: 0;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 7px;
            font-weight: bold;
        }

        select,
        input,
        textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
        }

        textarea {
            resize: vertical;
        }

        button {
            width: 100%;
            margin-top: 20px;
            padding: 12px;
            border: none;
            border-radius: 6px;
            background: #333;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            opacity: 0.9;
        }

        .success {
            background: #d4edda;
            color: #155724;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 10px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .error ul {
            margin: 5px 0 0 20px;
        }

        .back {
            display: inline-block;
            margin-bottom: 20px;
            text-decoration: none;
            color: #333;
        }
    </style>
</head>

<body>

<div class="container">

    <a href="{{ url('/dashboard') }}" class="back">
        <x-icon name="arrow-left" /> Back to Dashboard
    </a>

    <h2>Stock Out</h2>

    @if(session('success'))
        <div class="success">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="error">
            <strong>Please fix the following:</strong>
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('stock.out.store') }}" method="POST">
        @csrf

        <label for="product_id">Product</label>

        <select name="product_id" id="product_id" required>
            <option value="">Select Product</option>

            @foreach($products as $product)
                <option value="{{ $product->id }}">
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

</body>
</html>