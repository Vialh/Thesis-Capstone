            @forelse($materialStockGroups['out_of_stock']->concat($materialStockGroups['low_stock'])->take(3) as $material)
                <button type="button" class="dashboard-list-item stock-alert-trigger" data-stock-material="{{ json_encode($material->only(['id', 'name', 'quantity', 'unit', 'minimum_stock'])) }}" data-stock-url="{{ route('raw-materials.stock', $material) }}" data-stock-history="{{ route('raw-materials.history', $material) }}" aria-haspopup="dialog" aria-controls="stockAdjustDialog">
                    <span class="list-symbol {{ $material->quantity <= 0 ? 'list-symbol-danger' : 'list-symbol-warning' }}"><x-icon name="layers" /></span>
                    <div class="list-copy"><strong>{{ $material->name }}</strong><small>{{ (float) $material->quantity == 0 ? '0' : number_format((float) $material->quantity, 2) }} {{ $material->unit }} remaining</small></div>
                    <span class="material-alert-badge {{ $material->quantity <= 0 ? 'alert-out' : 'alert-low' }}">{{ $material->quantity <= 0 ? 'Out of Stock' : 'Low Stock' }}</span>
                </button>
            @empty
                <p class="dashboard-list-empty">No materials need attention.</p>
            @endforelse
