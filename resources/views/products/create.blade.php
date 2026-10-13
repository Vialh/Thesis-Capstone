<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f6f8fb;
            color: #172033;
        }

        .container {
            max-width: 700px;
            margin: 50px auto;
            padding: 30px;
            background: white;
            border: 1px solid #e4e8ef;
            border-radius: 12px;
        }

        h1 {
            margin-top: 0;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            font-size: 14px;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #dce2ea;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
            color: #172033;
            background: white;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .buttons {
            display: flex;
            gap: 10px;
            margin-top: 25px;
        }

        button,
        .button {
            border: 0;
            border-radius: 8px;
            padding: 11px 16px;
            background: #2167ed;
            color: white;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .button.secondary {
            background: #eef3fb;
            color: #21457f;
        }

        .errors {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .errors ul {
            margin: 0;
            padding-left: 20px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Add Product</h1>

    @if ($errors->any())
        <div class="errors">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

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

</body>
</html>
