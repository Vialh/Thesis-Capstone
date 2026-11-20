@extends('layouts.app')
@section('title', 'Stock Movement History')
@section('heading', 'Stock Movement History')
@section('content')
<div class="container">
    @include('products.partials.active-catalog-link')

    <div class="actions">
        <a href="{{ route('stock.in') }}" class="btn">
            Stock In
        </a>

        <a href="{{ route('stock.out') }}" class="btn">
            Stock Out
        </a>
    </div>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Remarks</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($movements as $movement)

                    <tr>

                        <td>
                            {{ $movement->product->name ?? 'Unknown Product' }}
                        </td>

                        <td>
                            @if ($movement->type === 'in')

                                <span class="stock-in">
                                    STOCK IN
                                </span>

                            @else

                                <span class="stock-out">
                                    STOCK OUT
                                </span>

                            @endif
                        </td>

                        <td>
                            {{ $movement->quantity }}
                        </td>

                        <td>
                            {{ $movement->remarks ?? '-' }}
                        </td>

                        <td>
                            {{ $movement->created_at->format('M d, Y h:i A') }}
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="empty">
                            No stock movements found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>
@endsection
