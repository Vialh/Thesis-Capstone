@extends('admin.accounts.layout')

@section('title', $typeFilter === 'service' ? 'Archived Services' : 'Archived Products')
@section('heading', $typeFilter === 'service' ? 'Archived Services' : 'Archived Products')

@section('content')
<div class="panel">
    <div class="toolbar">
        <a class="button secondary" href="{{ route('products.index', $typeFilter === 'service' ? ['type' => 'service'] : []) }}">View Active Catalog</a>
    </div>
    <table class="archived-products-table centered-details-table">
        <thead>
            <tr><th>Product</th><th>Price</th><th>Archived Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td><strong>{{ $product->name }}</strong></td>
                <td>₱ {{ number_format((float) $product->price, 2) }}</td>
                <td>{{ $product->archived_at->timezone('Asia/Manila')->format('M d, Y') }}</td>
                <td>
                    <form method="POST" action="{{ route('products.restore', $product) }}" data-confirm="Restore this product to active inventory and Sales?">
                        @csrf
                        @method('PATCH')
                        <button class="button restore" type="submit">Restore</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td class="empty" colspan="4">No archived products found.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div class="pagination">
        <span>Showing {{ $products->firstItem() ?? 0 }} to {{ $products->lastItem() ?? 0 }} of {{ $products->total() }}</span>
        <span>
            @if ($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">Previous</a>@endif
            @if ($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">Next</a>@endif
        </span>
    </div>
</div>
@endsection
