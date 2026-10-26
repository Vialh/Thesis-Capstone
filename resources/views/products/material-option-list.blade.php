@foreach($rawMaterials as $material)
    @php($selected = $selectedMaterials->get($material->id))
    @include('products.material-option')
@endforeach
