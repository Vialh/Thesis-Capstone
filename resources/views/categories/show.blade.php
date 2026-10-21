@extends('layouts.app')
@section('title', 'Category Details')
@section('heading', 'Category Details')
@section('content')
<section class="panel auxiliary-panel">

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
</section>
@endsection
