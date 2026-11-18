<dl class="purchase-order-details">
    <div><dt>P.O. Number</dt><dd>{{ $order->number }}</dd></div>
    <div><dt>Purchase Order Date</dt><dd>{{ $order->order_date->format('F j, Y') }}</dd></div>
    <div><dt>Supplier Name</dt><dd>{{ $order->supplier }}</dd></div>
    <div><dt>Expected Delivery Date</dt><dd>{{ $order->expected_delivery_date->format('F j, Y') }}</dd></div>
    <div><dt>Product / Material Name</dt><dd>{{ $order->item_name }}</dd></div>
    <div><dt>Order Status</dt><dd>@include('purchase-orders.status', ['status' => $order->status])</dd></div>
    <div><dt>Quantity Ordered</dt><dd>{{ \App\Services\MaterialQuantity::format($order->quantity_ordered) }} {{ $order->unit }}</dd></div>
    <div><dt>Quantity Received</dt><dd>{{ \App\Services\MaterialQuantity::format($order->quantity_received) }} {{ $order->unit }}</dd></div>
    <div><dt>Unit Cost</dt><dd>@include('purchase-orders.money', ['amount' => $order->unit_cost])</dd></div>
    <div><dt>Total Cost</dt><dd>@include('purchase-orders.money', ['amount' => $order->total_cost])</dd></div>
    @if($order->description !== null)
        <div class="purchase-order-description"><dt>Product Description</dt><dd>{{ $order->description }}</dd></div>
    @endif
    @if($order->product_specifications)
        <div>
            <dt>Product Specifications</dt>
            <dd>@include('partials.product-specifications', ['specifications' => $order->product_specifications])</dd>
        </div>
    @endif
</dl>
