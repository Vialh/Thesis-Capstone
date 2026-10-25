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
        .logo { height: 95px; background: #10223c; display: flex; align-items: center; padding: 20px; font-size: 19px; font-weight: bold; line-height: 1.2; }
        .logo-icon { width: 38px; height: 38px; border: 3px solid white; border-radius: 8px; margin-right: 12px; display: flex; align-items: center; justify-content: center; font-size: 19px; }
        .nav { padding: 18px 10px; }
        .nav a { display: flex; align-items: center; gap: 14px; color: white; text-decoration: none; padding: 14px 16px; margin-bottom: 7px; border-radius: 7px; font-size: 15px; font-weight: bold; }
        .nav a:hover, .nav a.active { background: #2167ed; }
        .nav-icon { width: 24px; text-align: center; font-size: 20px; }
        .logout { margin-top: auto; padding: 15px 10px 25px; border-top: 1px solid rgba(255,255,255,.15); }
        .logout button { width: 100%; border: none; background: transparent; color: white; text-align: left; padding: 13px 16px; border-radius: 7px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .content { margin-left: 235px; min-height: 100vh; padding: 28px 32px; }
        .topbar { display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; }
        .page-title { font-size: 34px; font-weight: 700; margin: 0; }
        .admin { position: relative; display: flex; align-items: center; gap: 10px; font-size: 14px; cursor: pointer; }
        .admin-avatar { width: 34px; height: 34px; background: #e7ebf1; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #8792a3; font-size: 18px; }
        .admin-menu { display: none; position: absolute; top: calc(100% + 10px); right: 0; min-width: 140px; padding: 8px; background: white; border: 1px solid #e0e5ed; border-radius: 9px; box-shadow: 0 8px 20px rgba(23, 32, 51, 0.12); z-index: 110; }
        .admin.open .admin-menu { display: block; }
        .admin-menu button { display: block; width: 100%; padding: 10px 12px; border: 0; border-radius: 6px; background: transparent; color: #172033; font: inherit; text-align: left; cursor: pointer; }
        .admin-menu button:hover { background: #f1f4f9; }
        .admin-menu form { margin: 0; }
        .panel { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 24px; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 20px; }
        .search { display: flex; gap: 8px; flex: 1; max-width: 420px; }
        input, select { width: 100%; border: 1px solid #dce2ea; border-radius: 8px; padding: 11px 12px; font-size: 14px; background: white; }
        button, .button { border: 0; border-radius: 8px; padding: 11px 16px; background: #2167ed; color: white; font-size: 14px; font-weight: bold; cursor: pointer; text-decoration: none; display: inline-block; }
        .button.secondary { background: #eef3fb; color: #21457f; }
        .button.danger { background: #ef5350; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 15px 12px; border-bottom: 1px solid #edf0f4; font-size: 14px; }
        th { color: #5f6c80; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
        .stock-pill { display: inline-flex; padding: 6px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .in-stock { background: #dcfce7; color: #166534; }
        .low-stock { background: #fff7ed; color: #b45309; }
        .out-stock { background: #fee2e2; color: #991b1b; }
        .actions { display: flex; gap: 8px; align-items: center; }
        .muted { color: #6b7280; }
        .flash { margin-bottom: 20px; padding: 14px 16px; border-radius: 8px; border: 1px solid; font-size: 14px; }
        .flash.success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .flash.error { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        .flash ul { margin: 8px 0 0 18px; padding: 0; }
        .stat-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 18px; }
        .stat-label { color: #6b7280; font-size: 13px; }
        .stat-value { font-size: 26px; font-weight: 700; margin-top: 8px; }
        .chip-list { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 18px; }
        .chip { padding: 8px 12px; border: 0; border-radius: 999px; background: #eef3fb; color: #21457f; font-size: 12px; font-weight: bold; cursor: pointer; }
        .chip:hover, .chip.active { background: #2167ed; color: white; }
        .modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,0.45); display: none; align-items: center; justify-content: center; padding: 20px; z-index: 200; }
        .modal-backdrop.open { display: flex; }
        .modal { width: min(92vw, 620px); max-width: calc(100vw - 20px); max-height: calc(100vh - 20px); background: white; border-radius: 14px; border: 1px solid #e4e8ef; box-shadow: 0 20px 45px rgba(23,32,51,.18); overflow: auto; resize: both; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%); min-width: 320px; min-height: 220px; }
        .modal-header { display: flex; align-items: center; justify-content: space-between; padding: 20px 22px; border-bottom: 1px solid #edf0f4; cursor: move; user-select: none; }
        .modal.dragging .modal-header { cursor: grabbing; }
        .modal-header h2 { margin: 0; font-size: 24px; }
        .close-modal { background: transparent; color: #172033; font-size: 28px; line-height: 1; padding: 0 8px; }
        .modal-body { padding: 22px; }
        .product-image-preview { width: 72px; height: 72px; object-fit: cover; border-radius: 10px; border: 1px solid #dce2ea; background: #f3f6fb; }
        .image-upload-preview { width: 120px; height: 120px; border-radius: 12px; overflow: hidden; border: 1px solid #dce2ea; background: #f3f6fb; display: flex; align-items: center; justify-content: center; }
        .image-upload-preview img { width: 100%; height: 100%; object-fit: cover; display: none; }
        .image-upload-preview.has-image img { display: block; }
        .image-upload-preview .placeholder { color: #6b7280; font-size: 12px; text-align: center; padding: 10px; }
        .image-upload-preview.has-image .placeholder { display: none; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .form-group { margin-bottom: 18px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 7px; font-size: 14px; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; border: 1px solid #dce2ea; border-radius: 8px; padding: 11px 12px; font-size: 14px; background: white; }
        .form-group textarea { min-height: 100px; resize: vertical; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; }
        @media (max-width: 800px) { .sidebar { width: 70px; } .logo { padding: 15px; justify-content: center; } .logo span, .nav-text { display: none; } .nav a { justify-content: center; padding: 15px 5px; } .logout button { text-align: center; } .content { margin-left: 70px; padding: 20px; } .topbar, .toolbar { align-items: flex-start; flex-direction: column; } .search { max-width: none; width: 100%; } .panel { padding: 16px; overflow-x: auto; } table { min-width: 820px; } .stat-grid { grid-template-columns: 1fr 1fr; } .form-grid { grid-template-columns: 1fr; } }
    </style>
    @include('partials.navigation')
    @include('partials.theme')
</head>
<body class="workspace-page products-page">
    @include('partials.sidebar')
    @include('partials.dashboard-rail')

    <main class="content">
        <header class="topbar">
            <div><p class="eyebrow">PRINT SHOP / WORKSPACE</p><h1 class="page-title">Product Inventory</h1><p class="page-description">Manage your print products and prices.</p></div>
            <div class="admin">
                <div class="admin-avatar"><x-icon name="user" /></div>
                <span>{{ auth()->user()->name ?? 'Admin' }}</span>
                <span><x-icon name="chevron-down" /></span>
                <div class="admin-menu" id="adminMenu"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form></div>
            </div>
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

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Products</div>
        <div class="stat-value">{{ $products->count() }}</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Available Products</div>
        <div class="stat-value">{{ $products->filter(fn ($product) => $product->availableQuantity() > 0)->count() }}</div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Limited by Materials</div>
        <div class="stat-value">
            {{ $products->filter(fn ($product) => $product->availableQuantity() > 0 && $product->hasLowStock())->count() }}
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-label">Unavailable Products</div>
        <div class="stat-value">
            {{ $products->filter(fn ($product) => $product->availableQuantity() === 0)->count() }}
        </div>
    </div>
</div>

<div class="panel">
    <div class="toolbar">
        <form class="search search-control" id="productSearchForm" role="search">
            <input type="search"
                   id="productSearch"
                   placeholder="Search print products..."
                   aria-label="Search print item" value="{{ $searchTerm }}">
            <button type="submit">Search</button>
        </form>

        <a href="{{ route('products.archived') }}" class="button secondary">Archived Products</a>
        <button type="button" class="button" id="openAddItemModal" aria-haspopup="dialog" aria-controls="addItemModal" aria-expanded="false">
            + Add Item
        </button>
    </div>

    <div class="chip-list">
        <button type="button" class="chip active" data-category-filter="all" aria-pressed="true">All</button>
        @php
            $productCategoryFilters = [
                'Business Cards' => $categories->first(fn ($category) => in_array(strtolower(trim($category->name)), ['business card', 'business cards'], true)),
                'Flyers' => $categories->first(fn ($category) => strtolower(trim($category->name)) === 'flyers'),
                'Tarpaulin' => $categories->first(fn ($category) => in_array(strtolower(trim($category->name)), ['tarpaulin', 'tarpaulins'], true)),
                'Stickers' => $categories->first(fn ($category) => strtolower(trim($category->name)) === 'stickers'),
            ];
        @endphp
        @foreach ($productCategoryFilters as $label => $category)
            <button type="button" class="chip" data-category-filter="{{ $category?->id ?? '' }}" aria-pressed="false">
                {{ $label }}
            </button>
        @endforeach
    </div>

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
                                <div class="product-image-preview" style="display:flex;align-items:center;justify-content:center;color:#6b7280;font-size:11px;">No image</div>
                            @endif
                            <div>
                                <strong>{{ $product->name }}</strong><small style="display:block; color:#62665e; margin-top:5px">@foreach($product->rawMaterials as $material){{ $material->name }} ({{ (float) $material->pivot->quantity_per_unit }} {{ $material->unit }}/item){{ !$loop->last ? ', ' : '' }}@endforeach</small>

                                @if($product->description)
                                    <div class="muted">
                                        {{ $product->description }}
                                    </div>
                                @endif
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
                                        onclick="return confirm('Archive this product? It will no longer appear in Sales.')">
                                    Archive
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>

            @endforeach
            <tr id="emptyProductsRow" hidden>
                <td colspan="4" style="text-align:center; padding:30px;">
                    <div class="muted">No products found.</div>
                </td>
            </tr>
        </tbody>
    </table>
    <div class="pagination material-pagination">
        <span id="productPageSummary" aria-live="polite"></span>
        <nav id="productPageLinks" class="material-page-links" aria-label="Product pages"></nav>
    </div>
</div>


    </main>

    <div class="modal-backdrop" id="addItemModal" aria-hidden="true">
        <div class="modal" role="dialog" aria-modal="true" aria-labelledby="addItemModalTitle" tabindex="-1">
            <div class="modal-header">
                <h2 id="addItemModalTitle">Add Product</h2>
                <button type="button" class="button close-modal" id="closeAddItemModal" aria-label="Close">×</button>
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

                        <div class="form-group full">
                            <label for="modal_image">Product Image</label>
                            <input type="file" id="modal_image" name="image" accept="image/*">
                            @if(old('_product_form', 'create') === 'create') @error('image')<p class="field-error" id="modal_image_error" role="alert">{{ $message }}</p>@enderror @endif
                            <div class="image-upload-preview" id="addImagePreview" aria-live="polite">
                                <img id="addImagePreviewImg" alt="Selected product preview" />
                                <div class="placeholder">No image selected</div>
                            </div>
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
                <button type="button" class="button close-modal" id="closeEditItemModal" aria-label="Close">×</button>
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

                        <div class="form-group full">
                            <label for="edit_image">Product Image</label>
                            <input type="file" id="edit_image" name="image" accept="image/*">
                            @if(old('_product_form', 'create') === 'edit') @error('image')<p class="field-error" id="edit_image_error" role="alert">{{ $message }}</p>@enderror @endif
                            <div class="image-upload-preview" id="editImagePreview" aria-live="polite">
                                <img id="editImagePreviewImg" alt="Selected product preview" />
                                <div class="placeholder">No image selected</div>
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
        const adminMenuToggle = document.querySelector('.admin');
        const setAdminMenuState = (isOpen) => adminMenuToggle.classList.toggle('open', isOpen);
        adminMenuToggle.addEventListener('click', (event) => {
            if (!event.target.closest('button')) setAdminMenuState(!adminMenuToggle.classList.contains('open'));
        });
        document.addEventListener('click', (event) => {
            if (!adminMenuToggle.contains(event.target)) setAdminMenuState(false);
        });

        const categoryFilterButtons = document.querySelectorAll('[data-category-filter]');
        const productRows = document.querySelectorAll('tbody tr[data-category-id]');
        const productSearch = document.getElementById('productSearch');
        const emptyProductsRow = document.getElementById('emptyProductsRow');
        const productPageLinks = document.getElementById('productPageLinks');
        const productPageSummary = document.getElementById('productPageSummary');
        let productPage = 1;
        const productsPerPage = 15;

        const filterProducts = (resetPage = true) => {
            if (resetPage) productPage = 1;
            const activeCategory = document.querySelector('[data-category-filter].active')?.dataset.categoryFilter ?? 'all';
            const searchTerm = productSearch.value.trim().toLocaleLowerCase();
            const matchingRows = [...productRows].filter((row) => {
                const matchesCategory = activeCategory === 'all' || row.dataset.categoryId === activeCategory;
                const matchesSearch = row.querySelector('td:first-child').textContent.toLocaleLowerCase().includes(searchTerm);
                return matchesCategory && matchesSearch;
            });
            const pageCount = Math.max(1, Math.ceil(matchingRows.length / productsPerPage));
            productPage = Math.min(productPage, pageCount);
            const start = (productPage - 1) * productsPerPage;
            productRows.forEach((row) => { row.hidden = true; });
            matchingRows.slice(start, start + productsPerPage).forEach((row) => { row.hidden = false; });
            productPageSummary.textContent = matchingRows.length
                ? `Showing ${start + 1}–${Math.min(start + productsPerPage, matchingRows.length)} of ${matchingRows.length} products`
                : '0 matching products';
            productPageLinks.replaceChildren();
            const addPageLink = (label, page, current = false) => {
                const control = document.createElement(current ? 'span' : 'a');
                control.textContent = label;
                if (current) {
                    control.className = 'current-page';
                    control.setAttribute('aria-current', 'page');
                } else {
                    control.href = `#product-page-${page}`;
                    control.setAttribute('aria-label', `Go to product page ${page}`);
                    control.addEventListener('click', (event) => {
                        event.preventDefault();
                        productPage = page;
                        filterProducts(false);
                        productPageLinks.querySelector('[aria-current="page"]').focus();
                    });
                }
                if (current) control.tabIndex = -1;
                productPageLinks.append(control);
            };
            if (productPage > 1) addPageLink('Previous', productPage - 1);
            for (let page = 1; page <= pageCount; page++) addPageLink(String(page), page, page === productPage);
            if (productPage < pageCount) addPageLink('Next', productPage + 1);

            emptyProductsRow.hidden = matchingRows.length > 0;
            emptyProductsRow.querySelector('.muted').textContent = searchTerm
                ? 'No products match your search.'
                : 'No products found in this category.';
        };

        categoryFilterButtons.forEach((button) => {
            button.addEventListener('click', () => {
                categoryFilterButtons.forEach((filterButton) => {
                    const isActive = filterButton === button;
                    filterButton.classList.toggle('active', isActive);
                    filterButton.setAttribute('aria-pressed', String(isActive));
                });

                filterProducts();
            });
        });

        productSearch.addEventListener('input', filterProducts);
        document.getElementById('productSearchForm').addEventListener('submit', (event) => {
            event.preventDefault();
            filterProducts();
        });
        filterProducts();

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

        const updateImagePreview = (input, previewBox, previewImg, fallbackUrl = '') => {
            const selectedFile = input.files && input.files[0];

            if (selectedFile) {
                const reader = new FileReader();
                reader.onload = (event) => {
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
        editImageInput.addEventListener('change', () => updateImagePreview(editImageInput, editImagePreview, editImagePreviewImg));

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

        document.querySelectorAll('.open-edit-modal').forEach((button) => {
            button.addEventListener('click', () => {
                const productId = button.dataset.productId;
                const currentImage = button.dataset.image || '';
                document.getElementById('edit_name').value = button.dataset.name;
                document.getElementById('edit_category_id').value = button.dataset.categoryId || '';
                document.getElementById('edit_description').value = button.dataset.description || '';
                document.getElementById('edit_price').value = button.dataset.price;
                setProductMaterials('edit', JSON.parse(button.dataset.materials || '[]'));
                editImageInput.value = '';
                updateImagePreview(editImageInput, editImagePreview, editImagePreviewImg, currentImage);
                editProductForm.action = `/products/${productId}`;
                toggleEditItemModal(true);
            });
        });

        @if($errors->any() && old('_product_form') === 'edit')
        const failedEdit = @js(collect(old())->only(['name', 'category_id', 'description', 'price'])->all());
        editProductForm.action = @js(route('products.update', ['product' => old('_product_id', 0)]));
        Object.entries(failedEdit).forEach(([field, value]) => {
            const input = document.getElementById(`edit_${field}`);
            if (input) input.value = value ?? '';
        });
        toggleEditItemModal(true);
        @endif
        document.querySelectorAll('.field-error').forEach((message) => {
            const input = document.getElementById(message.id.replace(/_error$/, ''));
            if (input) { input.setAttribute('aria-invalid', 'true'); input.setAttribute('aria-describedby', message.id); }
        });
    </script>
</body>
</html>
