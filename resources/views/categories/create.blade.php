<!DOCTYPE html>
<html>
<head>
    <title>Add Category - Inventory System</title>
</head>
<body>

    <h1>Add Category</h1>

    @if($errors->any())
        <div style="color: red;">
            <ul>
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('categories.store') }}" method="POST">

        @csrf

        <div>
            <label>Category Name:</label>
            <input
                type="text"
                name="name"
                value="{{ old('name') }}"
                required
            >
        </div>

        <br>

        <div>
            <label>Description:</label>
            <textarea name="description">{{ old('description') }}</textarea>
        </div>

        <br>

        <button type="submit">
            Save Category
        </button>

        <a href="{{ route('categories.index') }}">
            Cancel
        </a>

    </form>

</body>
</html>