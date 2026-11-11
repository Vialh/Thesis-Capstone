@foreach($rawMaterials->reject(fn ($material) => $material->isInk()) as $material)
    @php($selected = $selectedMaterials->get($material->id))
    @include('products.material-option')
@endforeach
