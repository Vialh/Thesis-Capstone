<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f6f8fb;
            color: #172033;
        }
        .sidebar {
            width: 235px; height: 100vh; background: linear-gradient(180deg, #123d8f, #174fb5);
            color: white; position: fixed; left: 0; top: 0; display: flex; flex-direction: column;
        }
        .logo { height: 95px; background: #10223c; display: flex; align-items: center; padding: 20px; font-size: 1.3125rem; font-weight: bold; line-height: 1.2; }
        .logo-icon { width: 38px; height: 38px; border: 3px solid white; border-radius: 8px; margin-right: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.3125rem; }
        .nav { padding: 18px 10px; }
        .nav a { display: flex; align-items: center; gap: 14px; color: white; text-decoration: none; padding: 14px 16px; margin-bottom: 7px; border-radius: 7px; font-size: 1.0625rem; font-weight: bold; }
        .nav a:hover, .nav a.active { background: #2167ed; }
        .nav-icon { width: 24px; text-align: center; font-size: 1.375rem; }
        .logout { margin-top: auto; padding: 15px 10px 25px; border-top: 1px solid rgba(255,255,255,.15); }
        .logout button { width: 100%; border: none; background: transparent; color: white; text-align: left; padding: 13px 16px; border-radius: 7px; font-size: 1.0625rem; font-weight: bold; cursor: pointer; }
        .content { margin-left: 235px; min-height: 100vh; padding: 28px 32px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; }
        .page-title { font-size: 2.25rem; font-weight: 700; margin: 0; }
        .admin { position: relative; display: flex; align-items: center; gap: 10px; font-size: 1rem; cursor: pointer; }
        .admin-avatar { width: 34px; height: 34px; background: #e7ebf1; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #8792a3; font-size: 1.25rem; }
        .admin-menu { display: none; position: absolute; top: calc(100% + 10px); right: 0; min-width: 140px; padding: 8px; background: white; border: 1px solid #e0e5ed; border-radius: 9px; box-shadow: 0 8px 20px rgba(23, 32, 51, 0.12); z-index: 110; }
        .admin.open .admin-menu { display: block; }
        .admin-menu button { display: block; width: 100%; padding: 10px 12px; border: 0; border-radius: 6px; background: transparent; color: #172033; font: inherit; text-align: left; cursor: pointer; }
        .admin-menu button:hover { background: #f1f4f9; }
        .admin-menu form { margin: 0; }
        .panel { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 24px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 20px; }
        .products-page .content .product-toolbar { flex-direction: row; align-items: center; }
        .products-page .content #productSearchForm { flex: 0 1 auto; width: min(100%, 525px); flex-wrap: wrap; align-items: center; }
        .product-toolbar-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
        #productSearchForm input[type="search"] { flex: 0 1 260px; width: 260px; }
        #productSearchForm select { width: 165px; }
        .search { display: flex; gap: 8px; flex: 1; max-width: 420px; }
        input, select { width: 100%; border: 1px solid #dce2ea; border-radius: 8px; padding: 11px 12px; font-size: 1rem; background: white; }
        button, .button { border: 0; border-radius: 8px; padding: 11px 16px; background: #2167ed; color: white; font-size: 1rem; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
        .button.secondary { background: #eef3fb; color: #21457f; }
        .button.danger { background: #ef5350; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 15px 12px; border-bottom: 1px solid #edf0f4; font-size: 1rem; }
        th { color: #5f6c80; font-size: 0.875rem; text-transform: uppercase; letter-spacing: .04em; }
        .stock-pill { display: inline-flex; padding: 6px 10px; border-radius: 999px; font-size: 0.875rem; font-weight: bold; }
        .in-stock { background: #dcfce7; color: #166534; }
        .low-stock { background: #fff7ed; color: #b45309; }
        .out-stock { background: #fee2e2; color: #991b1b; }
        .actions { display: flex; gap: 8px; align-items: center; }
        .muted { color: #6b7280; }
        .flash { margin-bottom: 20px; padding: 14px 16px; border-radius: 8px; border: 1px solid; font-size: 1rem; }
        .flash.success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .flash.error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .flash ul { margin: 8px 0 0 18px; padding: 0; }
        .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stock-filter { position: relative; display: block; color: inherit; text-decoration: none; }
        .products-page .stat-grid .stat-card.stock-filter:hover {
            background: #eaf6ff;
            border-color: #7cc5f4;
        }
        .stock-filter:focus-visible { outline: 2px solid #168ddc; outline-offset: 3px; }
        .stock-filter-alert { position: absolute; top: 14px; right: 14px; display: grid; place-items: center; width: 26px; height: 26px; border-radius: 50%; background: #ffe4e8; color: #a52535; }
        .stock-filter-alert svg { width: 15px; height: 15px; }
        .stock-filter:has(.stock-filter-alert) .stat-label { padding-right: 28px; }

        .stat-card { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 18px; }
        .stat-label { color: #6b7280; font-size: 0.9375rem; }
        .stat-value { font-size: 1.75rem; font-weight: 700; margin-top: 8px; }
        .chip-list { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
        .chip { padding: 8px 12px; border: 0; border-radius: 999px; background: #eef3fb; color: #21457f; font-size: 0.875rem; font-weight: bold; cursor: pointer; }
        .chip:hover, .chip.active { background: #2167ed; color: white; }
        .modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,0.45); display: none; align-items: center; justify-content: center; padding: 20px; z-index: 200; }
        .modal-backdrop.open { display: flex; }
        .modal { width: min(92vw, 620px); max-width: calc(100vw - 20px); max-height: calc(100vh - 20px); background: white; border-radius: 14px; border: 1px solid #e4e8ef; box-shadow: 0 20px 45px rgba(23,32,51,.18); overflow: auto; resize: both; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); min-width: 320px; min-height: 220px; }
        .modal-header { display: flex; align-items: center; justify-content: space-between; padding: 20px 22px; border-bottom: 1px solid #edf0f4; cursor: move; user-select: none; }
        .modal.dragging .modal-header { cursor: grabbing; }
        .modal-header h2 { margin: 0; font-size: 1.625rem; }
        .modal-body { padding: 22px; }
        .product-image-preview { width: 72px; height: 72px; object-fit: cover; border-radius: 10px; border: 1px solid #dce2ea; background: #f3f6fb; }
        .image-upload-preview { width: 120px; height: 120px; border-radius: 12px; overflow: hidden; border: 1px solid #dce2ea; background: #f3f6fb; display: flex; align-items: center; justify-content: center; }
        .image-upload-preview img { width: 100%; height: 100%; object-fit: cover; display: none; }
        .image-upload-preview.has-image img { display: block; }
        .image-upload-preview .placeholder { color: #6b7280; font-size: 0.875rem; text-align: center; padding: 10px; }
        .image-upload-preview.has-image .placeholder { display: none; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .form-group { margin-bottom: 18px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 7px; font-size: 1rem; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; border: 1px solid #dce2ea; border-radius: 8px; padding: 11px 12px; font-size: 1rem; background: white; }
        .form-group textarea { min-height: 100px; resize: vertical; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
        @media (max-width: 800px) { .sidebar { width: 70px; } .logo { padding: 15px; justify-content: center; } .logo span, .nav-text { display: none; } .nav a { justify-content: center; padding: 15px 5px; } .logout button { text-align: center; } .content { margin-left: 70px; padding: 20px; } .topbar, .toolbar { align-items: flex-start; flex-direction: column; } .search { max-width: none; width: 100%; } .panel { padding: 16px; overflow-x: auto; } table { min-width: 820px; } .stat-grid { grid-template-columns: 1fr 1fr; } .form-grid { grid-template-columns: 1fr; } }
    </style>
    @include('partials.navigation')
    @include('partials.theme')
<link rel="stylesheet" href="{{ asset('css/reports.css') }}?v={{ filemtime(public_path('css/reports.css')) }}">
</head>
<body class="workspace-page products-page">
    @include('partials.sidebar')

    <main class="content">
        <header class="topbar">
            <div><p class="eyebrow">PRINT SHOP / WORKSPACE</p><h1 class="page-title">Product Inventory</h1><p class="page-description">Manage your print products and prices.</p></div>
            @include('partials.account-header')
        </header>

        @if (session('success'))
            <div class="flash success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="flash error">
                <strong>Please correct the highlighted fields.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

<div class="stat-grid" data-live-region="product-counts">
    @foreach ([
        'all' => ['Products', 'total'],
        'available' => ['Available Products', 'available'],
        'low_stock' => ['Limited by Materials', 'limited'],
        'out_of_stock' => ['Unavailable Products', 'unavailable'],
    ] as $status => [$label, $count])
        <a class="stat-card stock-filter" href="{{ route('products.index', ['status' => $status, 'search' => $searchTerm, 'category' => $categoryFilter]) }}" @if($statusFilter === $status) aria-current="true" @endif>
            <div class="stat-label">{{ $label }}</div>
            <div class="stat-value">{{ $productStats[$count] }}</div>
            @if($status === 'out_of_stock' && $productStats[$count] > 0)
                <span class="stock-filter-alert" aria-hidden="true"><x-icon name="alert" /></span>
            @endif
        </a>
    @endforeach
</div>

<div class="panel">
    <div class="toolbar product-toolbar">
        <form class="search search-control" id="productSearchForm" role="search" method="GET" action="{{ route('products.index') }}">
            <input type="search"
                   id="productSearch" name="search"
                   placeholder="Search print products..."
                   aria-label="Search print item" value="{{ $searchTerm }}">
            @if($statusFilter !== 'all')<input type="hidden" name="status" value="{{ $statusFilter }}">@endif
            <select name="category" aria-label="Product category" onchange="this.form.requestSubmit()">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $categoryFilter === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button type="submit">Search</button>
        </form>

        <div class="product-toolbar-actions">
            <a href="{{ route('products.archived') }}" class="button secondary">Archived Products</a>
            <button type="button" class="button" id="openAddItemModal" aria-haspopup="dialog" aria-controls="addItemModal" aria-expanded="false">
                + Add Item
            </button>
        </div>
    </div>

    @if($statusFilter !== 'all')<p>Showing {{ match ($statusFilter) { 'available', 'in_stock' => 'available', 'low_stock' => 'limited stock', 'out_of_stock' => 'unavailable' } }} products. <a href="{{ route('products.index') }}">Show all products</a></p>@endif

    <div data-live-region="products">
    <table class="products-table centered-details-table">
        <thead>
            <tr>
                <th>Item</th>
                <th>Price</th>

                <th>Material Availability</th>
                <th>Actions</th>
            </tr>
        </thead>

        <tbody>
            @foreach($products as $product)
                <tr data-category-id="{{ $product->category_id ?? '' }}">
                    <td>
                        <div style="display:flex; align-items:center; gap:12px;">
                            @if($product->image)
                                <img loading="lazy" decoding="async" src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="product-image-preview">
                            @else
                                <div class="product-image-preview" style="display:flex;align-items:center;justify-content:center;color:#6b7280;font-size:0.8125rem;">No image</div>
                            @endif
                            <div>
                                <strong>{{ $product->name }}</strong>
                                @include('partials.floating-description', ['descriptionItem' => $product, 'recipeMaterials' => $product->rawMaterials, 'descriptionContext' => 'product'])
                            </div>
                        </div>
                    </td>

                    <td>
                        ₱ {{ number_format($product->price, 2) }}
                    </td>

                    <td>
                        @if($product->availableQuantity() <= 0)
                            <span class="stock-pill out-stock">
                                Materials Unavailable
                            </span>
                        @elseif($product->hasLowStock())
                            <span class="stock-pill low-stock">
                                Materials Low
                            </span>
                        @else
                            <span class="stock-pill in-stock">
                                Available
                            </span>
                        @endif
                    </td>

                    <td>
                        <div class="actions product-actions">
                            <button type="button" class="button secondary open-edit-modal"
                                    data-product-id="{{ $product->id }}"
                                    data-name="{{ e($product->name) }}"
                                    data-category-id="{{ $product->category_id ?? '' }}"
                                    data-description="{{ e($product->description ?? '') }}"
                                    data-price="{{ $product->price }}"
                                    data-materials="{{ $product->rawMaterials->map(fn ($material) => ['raw_material_id' => $material->id, 'quantity' => $material->pivot->quantity_per_unit, 'print_width_ft' => $material->pivot->print_width_ft, 'print_height_ft' => $material->pivot->print_height_ft, 'allowance_cm' => $material->pivot->allowance_cm])->toJson() }}"

                                    data-image="{{ $product->image ? asset('storage/' . $product->image) : '' }}">
                                Edit
                            </button>

                            <form action="{{ route('products.archive', $product) }}"
                                  method="POST"
                                  style="display:inline;">
                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                        class="button danger"
                                        data-confirm="Archive this product? It will no longer appear in Sales.">
                                    Archive
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

            @endforeach
            <tr id="emptyProductsRow" @if($products->isNotEmpty()) hidden @endif>
                <td colspan="4" style="text-align:center; padding:30px;">
                    <div class="muted">No products found.</div>
                </td>
            </tr>
        </tbody>
    </table>
    @include('partials.pagination', ['paginator' => $products, 'label' => 'Product pages'])
    </div>
</div>


    </main>

    <div class="modal-backdrop" id="addItemModal" aria-hidden="true">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="addItemModalTitle" tabindex="-1">
            <div class="modal-header">
                <h2 id="addItemModalTitle">Add Product</h2>
                <button type="button" class="popup-close" id="closeAddItemModal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="modal_name">Product Name</label>
                            <input type="text" id="modal_name" name="name" value="{{ old('name') }}" placeholder="Enter product name" required>
                            @if(old('_product_form', 'create') === 'create') @error('name')<p class="field-error" id="modal_name_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        <div class="form-group full">
                            <label for="modal_category_id">Category</label>
                            <select id="modal_category_id" name="category_id">
                                <option value="">Select Category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if(old('_product_form', 'create') === 'create') @error('category_id')<p class="field-error" id="modal_category_id_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        <div class="form-group full">
                            <label for="modal_description">Description</label>
                            <textarea id="modal_description" name="description" placeholder="Enter product description">{{ old('description') }}</textarea>
                            @if(old('_product_form', 'create') === 'create') @error('description')<p class="field-error" id="modal_description_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        <div class="form-group full product-image-field">
                            <label for="modal_image">Product Image</label>
                            <input type="file" id="modal_image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                            @if(old('_product_form', 'create') === 'create') @error('image')<p class="field-error" id="modal_image_error" role="alert">{{ $message }}</p>@enderror @endif
                            <small class="image-upload-help">JPG, PNG, GIF or WebP only. Maximum 2 MB.</small>
                            <div class="image-upload-preview" id="addImagePreview" aria-live="polite">
                                <img id="addImagePreviewImg" alt="Selected product preview" />
                                <div class="placeholder">No image selected</div>
                            </div>
                            <button type="button" class="button secondary" data-clear-product-image="modal_image" hidden>Remove selected photo</button>
                        </div>

                        <div class="form-group">
                            <label for="modal_price">Price</label>
                            <input type="number" id="modal_price" name="price" value="{{ old('price') }}" step="0.01" min="0" placeholder="0.00" required>
                            @if(old('_product_form', 'create') === 'create') @error('price')<p class="field-error" id="modal_price_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        @include('products.tarpaulin-preset', ['prefix' => 'modal'])
                        @include('products.material-fields', ['prefix' => 'modal', 'formContext' => 'create', 'selectedMaterials' => old('_product_form', 'create') === 'create' ? old('materials', []) : []])
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="button secondary" id="cancelAddItemModal">Cancel</button>
                        <button type="submit">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal-backdrop" id="editItemModal" aria-hidden="true">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="editItemModalTitle">
            <div class="modal-header">
                <h2 id="editItemModalTitle">Edit Product</h2>
                <button type="button" class="popup-close" id="closeEditItemModal" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body">
                <form id="editProductForm" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="edit_name">Product Name</label>
                            <input type="text" id="edit_name" name="name" required>
                            @if(old('_product_form', 'create') === 'edit') @error('name')<p class="field-error" id="edit_name_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        <div class="form-group full">
                            <label for="edit_category_id">Category</label>
                            <select id="edit_category_id" name="category_id">
                                <option value="">Select Category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @if(old('_product_form', 'create') === 'edit') @error('category_id')<p class="field-error" id="edit_category_id_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        <div class="form-group full">
                            <label for="edit_description">Description</label>
                            <textarea id="edit_description" name="description"></textarea>
                            @if(old('_product_form', 'create') === 'edit') @error('description')<p class="field-error" id="edit_description_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        <div class="form-group full product-image-field">
                            <label for="edit_image">Product Image</label>
                            <input type="file" id="edit_image" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                            @if(old('_product_form', 'create') === 'edit') @error('image')<p class="field-error" id="edit_image_error" role="alert">{{ $message }}</p>@enderror @endif
                            <small class="image-upload-help">JPG, PNG, GIF or WebP only. Maximum 2 MB.</small>
                            <div class="image-upload-preview" id="editImagePreview" aria-live="polite">
                                <img id="editImagePreviewImg" alt="Selected product preview" />
                                <div class="placeholder">No image selected</div>
                            </div>
                            <button type="button" class="button secondary" data-clear-product-image="edit_image" hidden>Remove selected photo</button>
                            <div id="removeSavedPhotoControl" hidden>
                                <input type="hidden" id="edit_remove_image" name="remove_image" value="0">
                                <button type="button" class="button secondary" id="toggleSavedPhoto">Remove saved photo</button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_price">Price</label>
                            <input type="number" id="edit_price" name="price" step="0.01" min="0" required>
                            @if(old('_product_form', 'create') === 'edit') @error('price')<p class="field-error" id="edit_price_error" role="alert">{{ $message }}</p>@enderror @endif
                        </div>

                        @include('products.material-fields', ['prefix' => 'edit', 'formContext' => 'edit', 'selectedMaterials' => old('_product_form', 'create') === 'edit' ? old('materials', []) : []])
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="button secondary" id="cancelEditItemModal">Cancel</button>
                        <button type="submit">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const addItemModal = document.getElementById('addItemModal');
        const editItemModal = document.getElementById('editItemModal');
        const openAddItemModal = document.getElementById('openAddItemModal');
        const closeAddItemModal = document.getElementById('closeAddItemModal');
        const cancelAddItemModal = document.getElementById('cancelAddItemModal');
        const closeEditItemModal = document.getElementById('closeEditItemModal');
        const cancelEditItemModal = document.getElementById('cancelEditItemModal');
        const editProductForm = document.getElementById('editProductForm');
        const addImageInput = document.getElementById('modal_image');
        const addImagePreview = document.getElementById('addImagePreview');
        const addImagePreviewImg = document.getElementById('addImagePreviewImg');
        const editImageInput = document.getElementById('edit_image');
        const editImagePreview = document.getElementById('editImagePreview');
        const editImagePreviewImg = document.getElementById('editImagePreviewImg');
        const removeSavedImage = document.getElementById('edit_remove_image');
        const toggleSavedPhoto = document.getElementById('toggleSavedPhoto');
        const setSavedPhotoRemoval = remove => {
            removeSavedImage.value = remove ? '1' : '0';
            toggleSavedPhoto.textContent = remove ? 'Undo photo removal' : 'Remove saved photo';
        };
        const savedImageFallback = () => removeSavedImage.value === '1' ? '' : (editImageInput.dataset.savedImage || '');

        const updateImagePreview = (input, previewBox, previewImg, fallbackUrl = '') => {
            const selectedFile = input.files && input.files[0];
            const version = Number(input.dataset.previewVersion || 0) + 1;
            input.dataset.previewVersion = String(version);
            document.querySelector(`[data-clear-product-image="${input.id}"]`).hidden = !selectedFile;

            input.setCustomValidity('');
            if (selectedFile && (!['image/jpeg', 'image/png', 'image/gif', 'image/webp'].includes(selectedFile.type) || selectedFile.size > 2 * 1024 * 1024)) {
                input.setCustomValidity(selectedFile.size > 2 * 1024 * 1024
                    ? 'Choose an image no larger than 2 MB.'
                    : 'Choose a JPG, PNG, GIF or WebP image.');
                previewImg.removeAttribute('src');
                previewBox.classList.remove('has-image');
                input.reportValidity();
                return;
            }
            if (selectedFile) {
                const reader = new FileReader();
                reader.onload = (event) => {
                    if (Number(input.dataset.previewVersion) !== version) return;
                    previewImg.src = event.target.result;
                    previewBox.classList.add('has-image');
                };
                reader.readAsDataURL(selectedFile);
                return;
            }

            if (fallbackUrl) {
                previewImg.src = fallbackUrl;
                previewBox.classList.add('has-image');
                return;
            }

            previewImg.removeAttribute('src');
            previewBox.classList.remove('has-image');
        };

        addImageInput.addEventListener('change', () => updateImagePreview(addImageInput, addImagePreview, addImagePreviewImg));
        editImageInput.addEventListener('change', () => {
            if (editImageInput.files?.length) setSavedPhotoRemoval(false);
            updateImagePreview(editImageInput, editImagePreview, editImagePreviewImg, savedImageFallback());
        });
        toggleSavedPhoto.addEventListener('click', () => {
            setSavedPhotoRemoval(removeSavedImage.value !== '1');
            if (removeSavedImage.value === '1') editImageInput.value = '';
            updateImagePreview(editImageInput, editImagePreview, editImagePreviewImg, savedImageFallback());
        });
        document.querySelectorAll('[data-clear-product-image]').forEach(button => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.clearProductImage);
                input.value = '';
                input.setCustomValidity('');
                if (input === addImageInput) updateImagePreview(input, addImagePreview, addImagePreviewImg);
                else updateImagePreview(input, editImagePreview, editImagePreviewImg, savedImageFallback());
                input.focus();
            });
        });

        const makeModalDraggable = (modal) => {
            const modalPanel = modal.querySelector('.modal');
            const modalHeader = modalPanel.querySelector('.modal-header');
            let dragState = null;

            const centerModal = () => {
                const left = Math.max(10, (window.innerWidth - modalPanel.offsetWidth) / 2);
                const top = Math.max(10, (window.innerHeight - modalPanel.offsetHeight) / 2);
                modalPanel.style.left = `${left}px`;
                modalPanel.style.top = `${top}px`;
                modalPanel.style.transform = 'none';
            };

            const toggleModal = (show) => {
                modal.classList.toggle('open', show);
                modal.setAttribute('aria-hidden', String(!show));
                const isAddModal = modal === addItemModal;
                if (isAddModal) openAddItemModal.setAttribute('aria-expanded', String(show));
                document.body.style.overflow = show ? 'hidden' : '';
                document.querySelector('.sidebar').inert = show;
                document.querySelector('main.content').inert = show;

                if (show) {
                    requestAnimationFrame(() => {
                        centerModal();
                        modalPanel.querySelector('input:not([type="hidden"]), select, textarea')?.focus();
                    });
                } else {
                    modalPanel.style.left = '';
                    modalPanel.style.top = '';
                    modalPanel.style.transform = 'translate(-50%, -50%)';
                    if (isAddModal) openAddItemModal.focus();
                }
            };

            modalHeader.addEventListener('pointerdown', (event) => {
                if (event.target.closest('button')) return;
                dragState = {
                    startX: event.clientX,
                    startY: event.clientY,
                    left: modalPanel.offsetLeft,
                    top: modalPanel.offsetTop,
                };
                modalPanel.classList.add('dragging');
                modalPanel.setPointerCapture?.(event.pointerId);
            });

            modalPanel.addEventListener('pointermove', (event) => {
                if (!dragState) return;
                const deltaX = event.clientX - dragState.startX;
                const deltaY = event.clientY - dragState.startY;
                const nextLeft = Math.min(Math.max(10, dragState.left + deltaX), window.innerWidth - modalPanel.offsetWidth - 10);
                const nextTop = Math.min(Math.max(10, dragState.top + deltaY), window.innerHeight - modalPanel.offsetHeight - 10);
                modalPanel.style.left = `${nextLeft}px`;
                modalPanel.style.top = `${nextTop}px`;
                modalPanel.style.transform = 'none';
            });

            const stopDragging = () => {
                dragState = null;
                modalPanel.classList.remove('dragging');
            };

            modalPanel.addEventListener('pointerup', stopDragging);
            modalPanel.addEventListener('pointerleave', stopDragging);
            modal.addEventListener('click', (event) => {
                if (event.target === modal) toggleModal(false);
            });
            window.addEventListener('resize', () => {
                if (modal.classList.contains('open')) {
                    centerModal();
                }
            });

            return toggleModal;
        };

        const toggleAddItemModal = makeModalDraggable(addItemModal);
        const toggleEditItemModal = makeModalDraggable(editItemModal);

        @if (($openAddItem ?? false) || ($errors->any() && old('_product_form', 'create') === 'create'))
            toggleAddItemModal(true);
        @endif

        openAddItemModal.addEventListener('click', () => toggleAddItemModal(true));
        closeAddItemModal.addEventListener('click', () => toggleAddItemModal(false));
        cancelAddItemModal.addEventListener('click', () => toggleAddItemModal(false));
        closeEditItemModal.addEventListener('click', () => toggleEditItemModal(false));
        cancelEditItemModal.addEventListener('click', () => toggleEditItemModal(false));

        document.addEventListener('keydown', (event) => {
            const activeModal = [addItemModal, editItemModal].find((modal) => modal.classList.contains('open'));
            if (activeModal && event.key === 'Tab') {
                const controls = [...activeModal.querySelectorAll('button, input:not([type="hidden"]), select, textarea, a[href]')].filter((control) => !control.disabled && control.getClientRects().length);
                const first = controls[0];
                const last = controls[controls.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault(); last?.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault(); first?.focus();
                }
            }
            if (event.key === 'Escape' && addItemModal.classList.contains('open')) {
                toggleAddItemModal(false);
            }
            if (event.key === 'Escape' && editItemModal.classList.contains('open')) {
                toggleEditItemModal(false);
            }
        });

        document.addEventListener('click', event => {
                const button = event.target.closest('.open-edit-modal');
                if (!button) return;
                const productId = button.dataset.productId;
                const currentImage = button.dataset.image || '';
                document.getElementById('edit_name').value = button.dataset.name;
                document.getElementById('edit_category_id').value = button.dataset.categoryId || '';
                document.getElementById('edit_description').value = button.dataset.description || '';
                document.getElementById('edit_price').value = button.dataset.price;
                setProductMaterials('edit', JSON.parse(button.dataset.materials || '[]'));
                editImageInput.value = '';
                editImageInput.dataset.savedImage = currentImage;
                setSavedPhotoRemoval(false);
                document.getElementById('removeSavedPhotoControl').hidden = !currentImage;
                updateImagePreview(editImageInput, editImagePreview, editImagePreviewImg, currentImage);
                editProductForm.action = `/products/${productId}`;
                toggleEditItemModal(true);
        });

        @if($errors->any() && old('_product_form') === 'edit')
        const failedEdit = @js(collect(old())->only(['name', 'category_id', 'description', 'price'])->all());
        editProductForm.action = @js(route('products.update', ['product' => old('_product_id', 0)]));
        Object.entries(failedEdit).forEach(([field, value]) => {
            const input = document.getElementById(`edit_${field}`);
            if (input) input.value = value ?? '';
        });
        const failedProductButton = [...document.querySelectorAll('.open-edit-modal')].find(button => button.dataset.productId === @js((string) old('_product_id', '')));
        editImageInput.dataset.savedImage = failedProductButton?.dataset.image || '';
        setSavedPhotoRemoval(@js((bool) old('remove_image', false)));
        document.getElementById('removeSavedPhotoControl').hidden = !editImageInput.dataset.savedImage;
        updateImagePreview(editImageInput, editImagePreview, editImagePreviewImg, savedImageFallback());
        toggleEditItemModal(true);
        @endif
        document.querySelectorAll('.field-error').forEach((message) => {
            const input = document.getElementById(message.id.replace(/_error$/, ''));
            if (input) { input.setAttribute('aria-invalid', 'true'); input.setAttribute('aria-describedby', message.id); }
        });
    </script>
</body>
</html>
