<!DOCTYPE html>
<html>
<head>
    <title>View Category - Inventory System</title>
</head>
<body>

    <h1>Category Details</h1>

    <p>
        <strong>ID:</strong>
        {{ $category->id }}
    </p>

    <p>
        <strong>Name:</strong>
        {{ $category->name }}
    </p>

    <p>
        <strong>Description:</strong>
        {{ $category->description ?? 'No description' }}
    </p>

    <br>

    <a href="{{ route('categories.edit', $category) }}">
        Edit
    </a>

    <a href="{{ route('categories.index') }}">
        Back to Categories
    </a>

</body>
</html>