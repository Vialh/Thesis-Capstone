@extends('layouts.app')
@section('title', 'Material Stock History')
@section('heading', 'Material Stock History')
@section('content')
@include('partials.stock-feedback')
<div class="toolbar"><div><h2>{{ $material->name }}</h2><p>Current stock: <span data-history-stock data-live-region="history-stock">{{ \App\Services\MaterialQuantity::format($material->quantity) }}</span> {{ $material->unit }}</p></div><div class="actions">@if(!$material->archived_at)<button type="button" class="button" data-stock-material="{{ json_encode($material->only(['id', 'name', 'quantity', 'unit', 'minimum_stock'])) }}" data-stock-url="{{ route('raw-materials.stock', $material) }}" data-stock-history="{{ route('raw-materials.history', $material) }}" aria-haspopup="dialog" aria-controls="stockAdjustDialog">Adjust Stock</button>@endif<a class="button secondary" href="{{ route('raw-materials.index') }}">Back to Materials</a></div></div>
<section class="panel" data-stock-history-results data-live-region="material-history">
    <table class="mobile-records centered-history-table"><thead><tr><th>Date</th><th>Movement</th><th>Quantity</th><th>Before</th><th>After</th><th>Notes</th><th>Recorded By</th></tr></thead><tbody>
    @forelse($movements as $movement)
        <tr><td>{{ $movement->created_at->format('M d, Y H:i') }}</td><td>{{ ucfirst(str_replace('_', ' ', $movement->type)) }}</td><td>{{ \App\Services\MaterialQuantity::format($movement->quantity) }} {{ $movement->stock_unit ?? $material->unit }}</td><td>{{ \App\Services\MaterialQuantity::format($movement->quantity_before) }}</td><td>{{ \App\Services\MaterialQuantity::format($movement->quantity_after) }}</td><td>{{ $movement->notes ?: 'No notes' }}@if($movement->restockBatch)<div>Restock #{{ $movement->restock_batch_id }} · {{ $movement->restockBatch->supplier }}</div><div>₱ {{ number_format($movement->unit_cost, 2) }} / {{ $movement->stock_unit }} · Total ₱ {{ number_format($movement->purchase_total, 2) }}</div>@endif</td><td>{{ $movement->recorded_by_name ?? 'Not recorded' }}</td></tr>
    @empty
        <tr><td colspan="7" class="empty">No stock movements have been recorded.</td></tr>
    @endforelse
    </tbody></table>
    <div class="pagination"><span>{{ $movements->total() }} {{ $movements->total() === 1 ? 'movement' : 'movements' }}</span><div>@if($movements->previousPageUrl())<a href="{{ $movements->previousPageUrl() }}">Previous</a>@endif @if($movements->nextPageUrl())<a href="{{ $movements->nextPageUrl() }}">Next</a>@endif</div></div>
</section>
@include('partials.stock-adjustment')
@endsection
