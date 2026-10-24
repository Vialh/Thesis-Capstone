@extends('layouts.app')
@section('title', 'Material Stock History')
@section('heading', 'Material Stock History')
@section('content')
<div class="toolbar"><div><h2>{{ $material->name }}</h2><p>Current stock: {{ $material->quantity }} {{ $material->unit }}</p></div><a class="button secondary" href="{{ route('raw-materials.index') }}">Back to Materials</a></div>
<section class="panel">
    <table class="mobile-records centered-history-table"><thead><tr><th>Date</th><th>Movement</th><th>Quantity</th><th>Before</th><th>After</th><th>Notes</th></tr></thead><tbody>
    @forelse($movements as $movement)
        <tr><td>{{ $movement->created_at->format('M d, Y H:i') }}</td><td>{{ ucfirst(str_replace('_', ' ', $movement->type)) }}</td><td>{{ $movement->quantity }} {{ $material->unit }}</td><td>{{ $movement->quantity_before }}</td><td>{{ $movement->quantity_after }}</td><td>{{ $movement->notes ?: 'No notes' }}</td></tr>
    @empty
        <tr><td colspan="6" class="empty">No stock movements have been recorded.</td></tr>
    @endforelse
    </tbody></table>
    <div class="pagination"><span>{{ $movements->total() }} {{ $movements->total() === 1 ? 'movement' : 'movements' }}</span><div>@if($movements->previousPageUrl())<a href="{{ $movements->previousPageUrl() }}">Previous</a>@endif @if($movements->nextPageUrl())<a href="{{ $movements->nextPageUrl() }}">Next</a>@endif</div></div>
</section>
@endsection
