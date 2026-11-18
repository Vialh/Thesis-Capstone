@extends('layouts.app')
@section('title', 'Sale Summary')
@section('heading', 'Sale Summary')
@section('content')
<div>
        <section class="panel">



            <div>
                @foreach ($items as $item)
                    <div class="item">
                        <div>{{ $item['product']->name }} × {{ $item['quantity'] }}
                            <small style="display:block">&#8369; {{ number_format((float) $item['unit_price'], 2) }} each</small>
                            <small>{{ \App\Models\Product::TYPES[$item['product']->product_type ?? 'product'] }}</small>
                            @include('partials.product-specifications', ['specifications' => $item['product']->orderSpecifications()])
                        </div>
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
                <input type="hidden" name="order_id" value="{{ $orderId }}">
                <div class="sale-summary-actions">
                    <a class="back" href="{{ route('sales.index') }}">Back to Sales</a>
                    <button type="submit">Record Sale</button>
                </div>
            </form>
        </section>
    </div>
@endsection
