@extends('layouts.app')
@section('title', 'Sales Discount')
@section('heading', 'Sales Discount')
@section('content')
<a class="button secondary" href="{{ route('admin.manage.index') }}">&larr; Manage Shop</a>
<section class="panel" style="margin-top:20px">
    <form method="POST" action="{{ route('admin.manage.settings.update') }}">@csrf @method('PUT')
        <h2>Reseller discount</h2><p>Set the discount used when recording a reseller sale. Discount changes are saved in Activity History.</p>
        <div class="form-grid">
            <div><label for="shop_discount">Reseller discount (%)</label><input id="shop_discount" name="reseller_discount" type="number" min="0" max="100" step="0.01" value="{{ old('reseller_discount', $settings['reseller_discount']) }}" required><p>Example: 15 means a 15% discount. Applies to new checkouts; orders already at payment keep their original discount.</p></div>
        </div>
        <div class="form-actions"><a class="button secondary" href="{{ route('admin.manage.index') }}">Cancel</a><button type="submit">Save discount</button></div>
    </form>
</section>
@endsection
