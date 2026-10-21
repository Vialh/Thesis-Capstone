@extends('layouts.app')
@section('title', 'Categories')
@section('heading', 'Categories')
@section('content')
<section class="panel auxiliary-panel">

    <a href="{{ route('categories.create') }}">
        Add Category
    </a>

    <br><br>

    @if($categories->count())
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                @foreach($categories as $category)
                    <tr>
                        <td>{{ $category->id }}</td>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->description }}</td>

                        <td>
                            <a href="{{ route('categories.show', $category) }}">
                                View
                            </a>

                            <a href="{{ route('categories.edit', $category) }}">
                                Edit
                            </a>

                            <form
                                action="{{ route('categories.destroy', $category) }}"
                                method="POST"
                                style="display:inline;"
                            >
                                @csrf
                                @method('DELETE')

                                <button type="submit"
                                    onclick="return confirm('Delete this category?')">
                                    Delete
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>No categories found.</p>
    @endif
</section>
@endsection
