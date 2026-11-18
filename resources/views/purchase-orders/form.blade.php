@extends('layouts.app')
@section('title', $order->exists ? 'Edit Purchase Order' : 'New Purchase Order')
@section('heading', $order->exists ? 'Edit '.$order->number : 'New Purchase Order')
@section('content')
<section class="panel purchase-orders">
    <form data-purchase-order-form method="POST" action="{{ $order->exists ? route('purchase-orders.update', $order) : route('purchase-orders.store') }}">
        @csrf
        @if($order->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-group">
                <label for="order_date">Purchase Order Date</label>
                <input id="order_date" name="order_date" type="date" required value="{{ old('order_date', $order->order_date?->format('Y-m-d') ?? now('Asia/Manila')->toDateString()) }}">
            </div>
            <div class="form-group">
                <label for="expected_delivery_date">Expected Delivery Date</label>
                <input id="expected_delivery_date" name="expected_delivery_date" type="date" required value="{{ old('expected_delivery_date', $order->expected_delivery_date?->format('Y-m-d')) }}">
            </div>
            <div class="form-group full">
                <label for="supplier">Supplier Name</label>
                <input id="supplier" name="supplier" required maxlength="255" value="{{ old('supplier', $order->supplier) }}">
            </div>
        </div>
        <div data-po-lines>
            @foreach(array_values((array) old('items', $formItems) ?: $formItems) as $index => $line)
                @include('purchase-orders.item-fields')
            @endforeach
        </div>
        <template data-po-template>
            @include('purchase-orders.item-fields', ['index' => '__INDEX__', 'line' => []])
        </template>
        <div class="purchase-order-actions">
            <button type="button" class="secondary" data-po-add hidden>+ Add Item</button>
            <strong>Total Cost <output id="po-total">@if($order->exists) @include('purchase-orders.money', ['amount' => $order->total_cost]) @else &ndash; @endif</output></strong>
        </div>
        <div class="purchase-order-actions">
            <a class="button secondary" href="{{ $order->exists ? route('purchase-orders.show', $order) : route('purchase-orders.index') }}">Cancel</a>
            <button type="submit">{{ $order->exists ? 'Save Changes' : 'Create Purchase Order' }}</button>
        </div>
    </form>
</section>
<script src="{{ asset('js/purchase-orders.js') }}?v={{ filemtime(public_path('js/purchase-orders.js')) }}" defer></script>
@endsection
