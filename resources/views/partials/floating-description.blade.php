@php($descriptionText = filled($descriptionItem->description) ? $descriptionItem->description : ($descriptionFallback ?? null))
@if(filled($descriptionText) || ! empty($descriptionItem->specifications) || ($recipeMaterials?->isNotEmpty() ?? false))
    @php($descriptionId = ($descriptionContext ?? 'product') . '-description-' . $descriptionItem->id)
    <div class="floating-description" data-floating-description @if($descriptionContext === 'raw-material') data-description-click-only @endif>
        <button type="button" class="description-trigger" aria-label="Show description for {{ $descriptionItem->name }}" aria-expanded="false" aria-controls="{{ $descriptionId }}">Show description</button>
        <section id="{{ $descriptionId }}" class="floating-description-panel" aria-label="Description for {{ $descriptionItem->name }}" tabindex="0" hidden>
            <div class="description-heading"><strong>{{ $descriptionItem->name }}</strong><button type="button" class="description-close popup-close" aria-label="Close description">&times;</button></div>
            @if(filled($descriptionText))<p class="description-copy">{{ $descriptionText }}</p>@endif
            @include('partials.product-specifications', ['specifications' => $descriptionItem->specifications ?? null])
            @if(($recipeMaterials?->isNotEmpty() ?? false))
                <div class="description-materials"><strong>Materials per item</strong><ul>@foreach($recipeMaterials as $material)<li>{{ $material->name }} ({{ (float) $material->pivot->quantity_per_unit }} {{ $material->unit }}/item)</li>@endforeach</ul></div>
            @endif
        </section>
    </div>
@endif
