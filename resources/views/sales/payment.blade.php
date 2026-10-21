<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cash Payment</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px; background: #f7f9fc; color: #172033; font-family: Arial, Helvetica, sans-serif; }
        main { max-width: 760px; margin: 0 auto; }
        .panel { padding: 28px; background: white; border: 1px solid #e4e8ef; border-radius: 12px; }
        h1 { margin: 0 0 8px; }
        .muted { color: #5f6c80; }
        .item, .total { display: flex; justify-content: space-between; gap: 16px; padding: 13px 0; border-bottom: 1px solid #edf0f4; }
        .totals { margin-top: 14px; }
        .grand { font-size: 22px; font-weight: bold; border-bottom: 0; }
        label { display: block; margin: 20px 0 8px; font-weight: bold; }
        input { width: 100%; padding: 12px; border: 1px solid #dce2ea; border-radius: 8px; font-size: 18px; }
        .change { margin-top: 10px; color: #5f6c80; }
        .error { margin-top: 16px; color: #b42318; }
        .actions { display: flex; justify-content: space-between; gap: 12px; margin-top: 24px; }
        button, .back { border: 0; border-radius: 8px; padding: 12px 18px; font-size: 15px; font-weight: bold; text-decoration: none; cursor: pointer; }
        button { background: #174fb5; color: white; }
        .back { background: #edf0f4; color: #172033; }
        @media (max-width: 520px) { body { padding: 16px; } .panel { padding: 20px; } }
    </style>
</head>
<body>
    <main>
        <section class="panel">
            <h1>Cash Payment</h1>
            <p class="muted">Review the order and enter the amount received from the customer.</p>

            <div>
                @foreach ($items as $item)
                    <div class="item">
                        <span>{{ $item['product']->name }} × {{ $item['quantity'] }}</span>
                        <strong>₱ {{ number_format((float) $item['line_total'], 2) }}</strong>
                    </div>
                @endforeach
            </div>

            <div class="totals">
                <div class="total"><span>Subtotal</span><strong>₱ {{ number_format((float) $subtotal, 2) }}</strong></div>
                <div class="total"><span>Reseller discount ({{ $customerType === 'reseller' ? '15%' : '0%' }})</span><strong>− ₱ {{ number_format((float) $discount, 2) }}</strong></div>
                <div class="total grand"><span>Total due</span><span>₱ {{ number_format((float) $total, 2) }}</span></div>
            </div>

            <form method="POST" action="{{ route('sales.complete') }}" id="paymentForm">
                @csrf
                <label for="amount_received">Cash received (₱)</label>
                <input
                    type="number"
                    name="amount_received"
                    id="amount_received"
                    min="{{ number_format((float) $total, 2, '.', '') }}"
                    step="0.01"
                    value="{{ old('amount_received', number_format((float) $total, 2, '.', '')) }}"
                    required
                >
                @if ($errors->any())
                    <div class="error" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="change" id="changePreview" aria-live="polite"></div>
                <div class="actions">
                    <a class="back" href="{{ route('sales.index') }}">Back to Sales</a>
                    <button type="submit">Record Payment</button>
                </div>
            </form>
        </section>
    </main>
    <script>
        const amountReceived = document.getElementById('amount_received');
        const changePreview = document.getElementById('changePreview');
        const totalDue = {{ json_encode((float) $total) }};
        const updateChange = () => {
            const received = Number(amountReceived.value);
            changePreview.textContent = Number.isFinite(received) && received >= totalDue
                ? `Change due: ₱ ${(received - totalDue).toFixed(2)}`
                : 'Cash received must cover the total due.';
        };

        amountReceived.addEventListener('input', updateChange);
        updateChange();
    </script>
</body>
</html>
