<div class="material-stock-groups">
    @foreach(['in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'out_of_stock' => 'Out of Stock'] as $status => $label)
        <div class="material-stock-group" data-floating-description>
            <button type="button" class="material-stock-open description-trigger" aria-expanded="false" aria-controls="stock-description-{{ $status }}">
                <span class="material-stock-label"><span class="material-stock-marker" aria-hidden="true"></span>{{ $label }}</span><span>{{ $materialStockCounts[$status] }}</span>
            </button>
            <section id="stock-description-{{ $status }}" class="floating-description-panel" aria-label="{{ $label }} materials" tabindex="0" hidden>
            <div class="description-heading"><strong>{{ $label }}</strong><button type="button" class="description-close popup-close" aria-label="Close description">&times;</button></div>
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
            </section>
        </div>
    @endforeach
</div>
