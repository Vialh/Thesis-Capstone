@extends('layouts.app')
@section('title', $order->exists ? 'Edit Purchase Order' : 'New Purchase Order')
@section('heading', $order->exists ? 'Edit '.$order->number : 'New Purchase Order')
@section('content')
<section class="panel purchase-orders">
    <form data-purchase-order-form method="POST" action="{{ $order->exists ? route('purchase-orders.update', $order) : route('purchase-orders.store') }}">
        @csrf
        @if($order->exists) @method('PUT') @endif
        @php
            $itemKey = $order->product_id ? 'product:'.$order->product_id : ($order->raw_material_id ? 'material:'.$order->raw_material_id : '');
            $selectedItem = old('inventory_item', $itemKey);
        @endphp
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
            <div class="form-group full">
                <label for="inventory_item">Product or Raw Material</label>
                <select id="inventory_item" name="inventory_item" required>
                    <option value="">Select an inventory item</option>
                    <optgroup label="Stocked products">
                        @foreach($products as $product)
                            <option value="product:{{ $product->id }}" data-unit="pieces" data-whole="1" @selected($selectedItem === 'product:'.$product->id)>{{ $product->name }}</option>
                        @endforeach
                    </optgroup>
                    <optgroup label="Raw materials">
                        @foreach($materials as $material)
                            <option value="material:{{ $material->id }}" data-unit="{{ $material->unit }}" data-whole="{{ (int) \App\Services\MaterialQuantity::whole($material->unit) }}" @selected($selectedItem === 'material:'.$material->id)>{{ $material->name }} ({{ $material->unit }})</option>
                        @endforeach
                    </optgroup>
                </select>
            </div>
            <div class="form-group full">
                <label for="description">Product Description</label>
                <textarea id="description" name="description" maxlength="5000" rows="3">{{ old('description', $order->description) }}</textarea>
            </div>
            <div class="form-group">
                <label for="quantity_ordered">Quantity Ordered <span data-po-unit></span></label>
                <input id="quantity_ordered" name="quantity_ordered" type="number" min="0.001" max="999999999.999" step="0.001" required value="{{ old('quantity_ordered', $order->quantity_ordered) }}">
            </div>
            <div class="form-group">
                <label for="unit_cost">Unit Cost (&#8369;)</label>
                <input id="unit_cost" name="unit_cost" type="number" min="0" max="9999999999.99" step="0.01" required value="{{ old('unit_cost', $order->unit_cost) }}">
            </div>
            <div class="form-group full">
                <label for="po-total">Total Cost</label>
                <output id="po-total" for="quantity_ordered unit_cost">{{ $order->exists ? '₱ '.$order->total_cost : '—' }}</output>
            </div>
        </div>
        <div class="purchase-order-actions">
            <a class="button secondary" href="{{ $order->exists ? route('purchase-orders.show', $order) : route('purchase-orders.index') }}">Cancel</a>
            <button type="submit">{{ $order->exists ? 'Save Changes' : 'Create Purchase Order' }}</button>
        </div>
    </form>
</section>
<script src="{{ asset('js/purchase-orders.js') }}?v={{ filemtime(public_path('js/purchase-orders.js')) }}" defer></script>
@endsection
