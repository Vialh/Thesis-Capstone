<div class="material-stock-groups">
    @foreach(['in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'] as $status => $label)
        <div class="material-stock-group">
            <button type="button" class="material-stock-open" data-material-group="{{ $status }}" data-material-label="{{ $label }}" aria-haspopup="dialog" aria-controls="materialStockDialog">
                <span class="material-stock-label"><span class="material-stock-marker" aria-hidden="true"></span>{{ $label }}</span><span>{{ $materialStockCounts[$status] }}</span>
            </button>
            <template data-material-list="{{ $status }}">
            <ul class="material-stock-modal-list">
                @forelse($materialStockGroups[$status] as $material)
                    <li>
                        <a href="{{ route('raw-materials.history', $material) }}">{{ $material->name }}</a>
                        <span>{{ \App\Services\MaterialQuantity::format($material->quantity) }} {{ $material->unit }}</span>
                    </li>
                @empty
                    <li class="muted">No materials in this group.</li>
                @endforelse
                @if($materialStockCounts[$status] > $materialStockGroups[$status]->count())
                    <li><a href="{{ route('raw-materials.index', ['status' => $status]) }}">View all {{ $materialStockCounts[$status] }} materials</a></li>
                @endif
            </ul>
            </template>
        </div>
    @endforeach
</div>
