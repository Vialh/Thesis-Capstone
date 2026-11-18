<section class="panel inventory-valuation" aria-labelledby="inventory-valuation-heading">
    <h2 id="inventory-valuation-heading">Inventory Value Summary</h2>
    <p>All active inventory is valued at purchase cost. Recipe-based products use the value of their raw materials.</p>
    <div data-live-region="inventory-valuation">
        @php
            $money = fn ($value) => $value === null ? 'Not set' : '₱ '.preg_replace('/\B(?=(\d{3})+\.)/', ',', (string) $value);
            $difference = $inventoryValues['difference'];
            $status = $inventoryValues['status'];
            $productsMissingCost = $inventoryValues['productsMissingCost'];
            $missingCostCount = $productsMissingCost->count();
        @endphp
        <dl class="inventory-valuation-grid">
            <div><dt>Planning Value</dt><dd>{{ $money($inventoryValues['planning']) }}</dd></div>
            <div><dt>{{ $missingCostCount ? 'Known Stock Value' : 'Stock Value' }}</dt><dd>{{ $money($inventoryValues['stock']) }}</dd></div>
            <div><dt>Ceiling Value</dt><dd>{{ $money($inventoryValues['ceiling']) }}</dd></div>
            <div>
                <dt>{{ $difference?->isNegative() ? 'Amount Over Ceiling' : 'Room Below Ceiling' }}</dt>
                <dd>{{ $difference === null ? '—' : $money($difference->abs()) }}</dd>
            </div>
        </dl>
        @if($status === 'approaching')
            <p class="valuation-warning">Approaching ceiling. Recorded stock value is at least 90% of the ceiling.</p>
        @elseif($status === 'reached' || $status === 'exceeded')
            <p class="valuation-warning valuation-danger">{{ $status === 'reached' ? 'Stock value has reached the ceiling.' : 'Stock value exceeds the ceiling.' }}</p>
        @endif
        @if($missingCostCount)
            <div class="valuation-warning">
                {{ $missingCostCount }} stocked {{ Str::plural('product', $missingCostCount) }} {{ $missingCostCount === 1 ? 'is' : 'are' }} missing a purchase cost. The stock value and ceiling comparison are partial.
                <ul>
                    @foreach($productsMissingCost as $product)
                        <li><a href="{{ route('products.edit', $product) }}#purchase_cost">Edit {{ $product->name }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    @if(auth()->user()->isAdmin())
        <details @if($errors->hasAny(['planning_value', 'ceiling_value'])) open @endif>
            <summary>Edit planning and ceiling values</summary>
            <form class="toolbar inventory-valuation-form" method="POST" action="{{ route('raw-materials.valuation.update') }}">
                @csrf
                @method('PUT')
                <div>
                    <label for="planning_value">Planning Value (&#8369;)</label>
                    <input id="planning_value" name="planning_value" type="number" min="0" max="999999999999.99" step="0.01" value="{{ old('planning_value', $inventoryValues['planning']) }}" @error('planning_value') aria-invalid="true" aria-describedby="planning_value_error" @enderror>
                    @error('planning_value')<p class="field-error" id="planning_value_error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="ceiling_value">Ceiling Value (&#8369;)</label>
                    <input id="ceiling_value" name="ceiling_value" type="number" min="0" max="999999999999.99" step="0.01" required value="{{ old('ceiling_value', $inventoryValues['ceiling']) }}" @error('ceiling_value') aria-invalid="true" aria-describedby="ceiling_value_error" @enderror>
                    @error('ceiling_value')<p class="field-error" id="ceiling_value_error" role="alert">{{ $message }}</p>@enderror
                </div>
                <button type="submit">Save Values</button>
            </form>
        </details>
    @endif
</section>
