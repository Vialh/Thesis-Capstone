@extends('layouts.app')
@section('title', $order->number)
@section('heading', $order->number)
@section('content')
<section class="panel purchase-orders" aria-label="Purchase order details">
    <div class="purchase-order-actions">
        <a class="button secondary" href="{{ route('purchase-orders.index') }}">Back to Purchase Orders</a>
        @if($order->status === 'pending')
            <a class="button secondary" href="{{ route('purchase-orders.edit', $order) }}">Edit Order</a>
        @endif
        <a class="button secondary" href="{{ route('purchase-orders.print', $order) }}">Print Order</a>
    </div>
    @include('purchase-orders.details')
    @if($order->transitions())
        <form class="purchase-order-actions" method="POST" action="{{ route('purchase-orders.status', $order) }}">
            @csrf
            @method('PATCH')
            <div>
                <label for="new-po-status">Change Order Status</label>
                <select id="new-po-status" name="status" required>
                    <option value="">Choose status</option>
                    @foreach($order->transitions() as $status)
                        <option value="{{ $status }}">{{ \App\Models\PurchaseOrder::STATUSES[$status] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit">Update Status</button>
        </form>
    @endif
    @if($order->canReceive())
        @php($remaining = \Brick\Math\BigDecimal::of($order->quantity_ordered)->minus($order->quantity_received))
        @php($step = \App\Services\MaterialQuantity::whole($order->unit) ? '1' : '0.001')
        <form class="purchase-order-actions purchase-order-receiving" method="POST" action="{{ route('purchase-orders.receive', $order) }}">
            @csrf
            <input type="hidden" name="request_key" value="{{ Str::uuid() }}">
            <div>
                <label for="received-quantity">Quantity Received ({{ $order->unit }})</label>
                <input id="received-quantity" name="quantity" type="number" min="{{ $step }}" max="{{ $remaining }}" step="{{ $step }}" required value="{{ old('quantity') }}" aria-describedby="po-remaining">
                <small id="po-remaining">{{ \App\Services\MaterialQuantity::format((string) $remaining) }} {{ $order->unit }} outstanding</small>
            </div>
            <button type="submit">Record Delivery</button>
        </form>
    @endif
</section>
<section class="panel purchase-orders" aria-labelledby="po-history">
    <h2 id="po-history">Order History</h2>
    <table aria-labelledby="po-history">
        <thead><tr><th>Date and Time (PHT)</th><th>Activity</th><th>Status</th><th>Recorded By</th></tr></thead>
        <tbody>
        @foreach($history as $event)
            <tr>
                <td>{{ $event->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</td>
                <td>
                    {{ ucfirst($event->action) }}
                    @if($event->quantity !== null)
                        {{ \App\Services\MaterialQuantity::format($event->quantity) }} {{ $order->unit }}
                    @endif
                    @if($event->action === 'edited' && $event->changes)
                        <details>
                            <summary>View changes</summary>
                            <ul>
                                @foreach($event->changes as $field => $change)
                                    @continue(in_array($field, ['product_id', 'raw_material_id', 'product_specifications'], true))
                                    <li>{{ Str::headline($field) }} {{ $change['from'] ?? '—' }} &rarr; {{ $change['to'] ?? '—' }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </td>
                <td>@include('purchase-orders.status', ['status' => $event->status])</td>
                <td>{{ $event->recorded_by_name }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @include('partials.pagination', ['paginator' => $history, 'label' => 'Order history pages'])
</section>
@endsection
