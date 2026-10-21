@extends('layouts.app')
@section('title', 'Add Category')
@section('heading', 'Add Category')
@section('content')
<section class="panel auxiliary-panel">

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
</section>
@endsection
