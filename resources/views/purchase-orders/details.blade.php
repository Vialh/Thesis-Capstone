<dl class="purchase-order-details">
    <div><dt>P.O. Number</dt><dd>{{ $order->number }}</dd></div>
    <div><dt>Purchase Order Date</dt><dd>{{ $order->order_date->format('F j, Y') }}</dd></div>
    <div><dt>Supplier Name</dt><dd>{{ $order->supplier }}</dd></div>
    <div><dt>Expected Delivery Date</dt><dd>{{ $order->expected_delivery_date->format('F j, Y') }}</dd></div>
    <div><dt>Order Status</dt><dd>@include('purchase-orders.status', ['status' => $order->status])</dd></div>
    <div><dt>Total Cost</dt><dd>@include('purchase-orders.money', ['amount' => $order->total_cost])</dd></div>
    @if($order->items->isEmpty())
    <div><dt>Product / Material Name</dt><dd>{{ $order->item_name }}</dd></div>
    <div><dt>Quantity Ordered</dt><dd>{{ \App\Services\MaterialQuantity::format($order->quantity_ordered) }} {{ $order->unit }}</dd></div>
    <div><dt>Quantity Received</dt><dd>{{ \App\Services\MaterialQuantity::format($order->quantity_received) }} {{ $order->unit }}</dd></div>
    <div><dt>Unit Cost</dt><dd>@include('purchase-orders.money', ['amount' => $order->unit_cost])</dd></div>
    @if($order->description !== null)
        <div class="purchase-order-description"><dt>Product Description</dt><dd>{{ $order->description }}</dd></div>
    @endif
    @if($order->product_specifications)
        <div>
            <dt>Product Specifications</dt>
            <dd>@include('partials.product-specifications', ['specifications' => $order->product_specifications])</dd>
        </div>
    @endif
    @endif
</dl>
@if($order->items->isNotEmpty())
    <h2>Order Items</h2>
    <div class="po-items-table">
        <table aria-label="Order items">
            <thead><tr><th>Product / Material</th><th>Ordered</th><th>Received</th><th>Unit Cost</th><th>Line Total</th></tr></thead>
            <tbody>
                @foreach($order->items as $item)
                    <tr>
                        <td><strong>{{ $item->item_name }}</strong>
                            @if($item->description)<div>{{ $item->description }}</div>@endif
                            @if($item->product_specifications)
                                @include('partials.product-specifications', ['specifications' => $item->product_specifications])
                            @endif
                        </td>
                        <td>{{ \App\Services\MaterialQuantity::format($item->quantity_ordered) }} {{ $item->unit }}</td>
                        <td>{{ \App\Services\MaterialQuantity::format($item->quantity_received) }} {{ $item->unit }}</td>
                        <td>@include('purchase-orders.money', ['amount' => $item->unit_cost])</td>
                        <td>@include('purchase-orders.money', ['amount' => $item->total_cost])</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
