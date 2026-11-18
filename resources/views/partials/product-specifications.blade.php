@if(! empty($specifications))
    <dl class="product-specification-list" aria-label="Product specifications">
        @foreach($specifications as $specification)
            <div><dt>{{ $specification['label'] }}</dt><dd>{{ $specification['value'] }}</dd></div>
        @endforeach
    </dl>
@endif
