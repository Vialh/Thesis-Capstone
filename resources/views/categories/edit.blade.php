@extends('layouts.app')
@section('title', 'Edit Category')
@section('heading', 'Edit Category')
@section('content')
<section class="panel auxiliary-panel">

    <form
        action="{{ route('categories.update', $category) }}"
        method="POST"
    >

        @csrf
        @method('PUT')

        <div>
            <label>Category Name:</label>

            <input
                type="text"
                name="name"
                value="{{ old('name', $category->name) }}"
                required
            >
        </div>

        <br>

        <div>
            <label>Description:</label>

            <textarea name="description">{{ old('description', $category->description) }}</textarea>
        </div>

        <br>

        <button type="submit">
            Update Category
        </button>

        <a href="{{ route('categories.index') }}">
            Cancel
        </a>

    </form>
</section>
@endsection
