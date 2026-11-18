@extends('layouts.app')
@section('title', 'Purchase Orders')
@section('heading', 'Purchase Orders')
@section('content')
<section class="panel purchase-orders">
    <form class="toolbar purchase-order-actions purchase-order-filters" action="{{ route('purchase-orders.index') }}" method="GET">
        <div class="po-search-field">
            <label for="po-search">Search purchase orders</label>
            <input id="po-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="P.O. no., supplier, or item">
        </div>
        <div>
            <label for="po-status-filter">Order status</label>
            <select id="po-status-filter" name="status">
                <option value="">All statuses</option>
                @foreach(\App\Models\PurchaseOrder::STATUSES as $status => $label)
                    <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit">Search</button>
        <a class="button secondary" href="{{ route('purchase-orders.index') }}">Clear</a>
        <a class="button po-create-link" href="{{ route('purchase-orders.create') }}">New Purchase Order</a>
    </form>
    <table class="purchase-order-list" aria-label="Purchase order history">
        <thead><tr><th>P.O. Number</th><th>Order Date</th><th>Supplier</th><th>Product / Material</th><th>Expected Delivery</th><th>Total Cost</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($orders as $order)
            <tr>
                <td><a href="{{ route('purchase-orders.show', $order) }}">{{ $order->number }}</a></td>
                <td>{{ $order->order_date->format('M j, Y') }}</td>
                <td>{{ $order->supplier }}</td>
                <td>{{ $order->item_name }}@if($order->items_count > 1) <small>+ {{ $order->items_count - 1 }} more</small>@endif</td>
                <td>{{ $order->expected_delivery_date->format('M j, Y') }}</td>
                <td>@include('purchase-orders.money', ['amount' => $order->total_cost])</td>
                <td>
                    @include('purchase-orders.status', ['status' => $order->status])
                    @if($order->canComplete())
                        <form class="po-complete-form" method="POST" action="{{ route('purchase-orders.complete', $order) }}">
                            @csrf
                            <button type="submit" aria-label="Completed — receive remaining stock for {{ $order->number }}">Completed</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td class="empty po-empty" colspan="7">No purchase orders found.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($orders->total())
        @include('partials.pagination', ['paginator' => $orders, 'label' => 'Purchase order pages'])
    @endif
</section>
@endsection
