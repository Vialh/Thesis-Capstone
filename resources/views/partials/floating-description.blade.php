@if(filled($product->description) || $product->rawMaterials->isNotEmpty())
    @php($descriptionId = ($descriptionContext ?? 'product') . '-description-' . $product->id)
    <div class="floating-description" data-floating-description>
        <button type="button" class="description-trigger" aria-label="Show description for {{ $product->name }}" aria-expanded="false" aria-controls="{{ $descriptionId }}">Show description</button>
        <section id="{{ $descriptionId }}" class="floating-description-panel" aria-label="Description for {{ $product->name }}" tabindex="0" hidden>
            <div class="description-heading"><strong>{{ $product->name }}</strong><button type="button" class="description-close" aria-label="Close description">&times;</button></div>
            @if(filled($product->description))<p class="description-copy">{{ $product->description }}</p>@endif
            @if($product->rawMaterials->isNotEmpty())
                <div class="description-materials"><strong>Materials per item</strong><ul>@foreach($product->rawMaterials as $material)<li>{{ $material->name }} ({{ (float) $material->pivot->quantity_per_unit }} {{ $material->unit }}/item)</li>@endforeach</ul></div>
            @endif
        </section>
    </div>
@endif
