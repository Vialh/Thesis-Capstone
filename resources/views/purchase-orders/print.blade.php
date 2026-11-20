<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Purchase Order {{ $order->number }}</title>
    <style>
        body { margin: 32px auto; padding: 0 20px; max-width: 760px; font: 1rem/1.5 Arial, sans-serif; color: #172033; }
        h1 { margin-bottom: 0; }
        p { margin-top: 0; }
        .purchase-order-details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 26px; }
        .purchase-order-details > div { border-top: 1px solid #a9b7c8; padding-top: 8px; break-inside: avoid; }
        .purchase-order-details dt { font-weight: 700; }
        .purchase-order-details dd { margin: 4px 0 0; overflow-wrap: anywhere; }
        .purchase-order-description { grid-column: 1 / -1; white-space: pre-wrap; }
        .product-specification-list { margin: 0; }
        .product-specification-list dt, .product-specification-list dd { display: inline; margin: 0; }
        .product-specification-list dt::after { content: ": "; }
        @media print { .print-actions { display: none; } body { margin: 0; padding: 0; max-width: none; } }
    </style>
    <script src="{{ asset('js/purchase-orders.js') }}?v={{ filemtime(public_path('js/purchase-orders.js')) }}" defer></script>
</head>
<body>
    <div class="print-actions">
        <a href="{{ route('purchase-orders.show', $order) }}">Back to order</a>
        <button type="button" data-print-purchase-order>Print</button>
    </div>
    <main>
        <h1>Purchase Order</h1>
        <p>{{ \App\Services\ShopSettings::get()['name'] }}</p>
        @include('purchase-orders.details')
        <dl class="purchase-order-details">
            <div><dt>Created By</dt><dd>{{ $creation?->recorded_by_name ?? 'Not recorded' }}</dd></div>
            <div><dt>Created At</dt><dd>{{ ($creation?->created_at ?? $order->created_at)?->timezone('Asia/Manila')->format('F j, Y, g:i A \P\H\T') ?? 'Not recorded' }}</dd></div>
            <div><dt>Completed By</dt><dd>{{ $completion?->recorded_by_name ?? ($order->status === 'completed' ? 'Not recorded' : '—') }}</dd></div>
            <div><dt>Completed At</dt><dd>{{ $completion?->created_at ? $completion->created_at->timezone('Asia/Manila')->format('F j, Y, g:i A').' PHT' : ($order->status === 'completed' ? 'Not recorded' : 'Not completed') }}</dd></div>
        </dl>
    </main>
</body>
</html>
