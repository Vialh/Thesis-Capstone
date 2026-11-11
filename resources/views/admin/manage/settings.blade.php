@extends('layouts.app')
@section('title', 'Sales Discount')
@section('heading', 'Sales Discount')
@section('content')
<a class="button secondary" href="{{ route('admin.manage.index') }}">&larr; Manage Shop</a>
<section class="panel" style="margin-top:20px">
    <form method="POST" action="{{ route('admin.manage.settings.update') }}">@csrf @method('PUT')
        <h2>Reseller discount</h2>
        <div class="form-grid">
            <div>
                <label for="shop_discount">Reseller discount (%)</label>
                <input id="shop_discount" name="reseller_discount" type="text" inputmode="decimal" pattern="[0-9]+(\.[0-9]{1,2})?" value="{{ old('reseller_discount', $settings['reseller_discount']) }}" required @error('reseller_discount') aria-invalid="true" aria-describedby="shop_discount_error" @enderror>
                @error('reseller_discount')<p class="field-error" id="shop_discount_error" role="alert">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="form-actions"><a class="button secondary" href="{{ route('admin.manage.index') }}">Cancel</a><button type="submit">Save discount</button></div>
    </form>
</section>
<script src="{{ asset('js/reseller-discount.js') }}?v={{ filemtime(public_path('js/reseller-discount.js')) }}" defer></script>
@endsection
