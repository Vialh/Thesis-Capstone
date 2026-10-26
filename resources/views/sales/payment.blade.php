@extends('layouts.app')
@section('title', 'Cash Payment')
@section('heading', 'Cash Payment')
@section('content')
<div>
        <section class="panel">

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
                <div class="total"><span>Reseller discount ({{ $customerType === 'reseller' ? $discountPercent.'%' : '0%' }})</span><strong>− ₱ {{ number_format((float) $discount, 2) }}</strong></div>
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

                <div class="change" id="changePreview" aria-live="polite"></div>
                <div class="actions">
                    <a class="back" href="{{ route('sales.index') }}">Back to Sales</a>
                    <button type="submit">Record Payment</button>
                </div>
            </form>
        </section>
    </div>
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
@endsection
