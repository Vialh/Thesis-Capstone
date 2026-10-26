<div class="material-stock-groups">
    @foreach(['in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'] as $status => $label)
        <details class="material-stock-group">
            <summary>{{ $label }} <span>{{ $materialStockCounts[$status] }}</span></summary>
            <ul>
                @forelse($materialStockGroups[$status] as $material)
                    <li>
                        <a href="{{ route('raw-materials.history', $material) }}">{{ $material->name }}</a>
                        <span>{{ (float) $material->quantity == 0 ? '0' : number_format((float) $material->quantity, 2) }} {{ $material->unit }}</span>
                    </li>
                @empty
                    <li class="muted">No materials in this group.</li>
                @endforelse
                @if($materialStockCounts[$status] > $materialStockGroups[$status]->count())
                    <li><a href="{{ route('raw-materials.index', ['status' => $status]) }}">View all {{ $materialStockCounts[$status] }} materials</a></li>
                @endif
            </ul>
        </details>
    @endforeach
</div>
