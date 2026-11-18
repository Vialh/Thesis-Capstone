<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f7f9fc;
            color: #172033;
        }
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
        .pos-layout { display: grid; grid-template-columns: 1.6fr 0.9fr; gap: 20px; }
        .panel { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 24px; }
        input, select { width: 100%; border: 1px solid #dce2ea; border-radius: 8px; padding: 11px 12px; font-size: 1rem; background: white; }
        .catalog { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .item { display: grid; grid-template-columns: minmax(0, 1fr) 80px; gap: 8px 14px; align-items: center; padding: 18px; border: 1px solid #e4e8ef; border-radius: 12px; background: #f9fbff; }
        .product-details { min-width: 0; }
        .product-image { display: block; width: 80px; height: 64px; border-radius: 4px; object-fit: cover; background: #dedede; }
        .product-image.placeholder { display: flex; align-items: center; justify-content: center; color: #172033; font-size: 0.9375rem; }
        .product-name { font-weight: bold; margin-bottom: 8px; }
        .price { color: #1248af; font-weight: bold; margin-bottom: 6px; }
        .stock { color: #5f6c80; font-size: 0.9375rem; }
        .item .add-to-cart { grid-column: 1 / -1; width: 100%; }
        .item .add-to-cart:disabled { background: #aab3c2; cursor: not-allowed; }
        .catalog .stock small { display: block; }
        .order-options-dialog { width: min(440px, calc(100% - 32px)); border: 1px solid #dce7f2; border-radius: 16px; padding: 22px; color: #172033; }
        .order-options-dialog::backdrop { background: #17203366; }
        .order-options-dialog h2 { margin: 0; }
        .order-options-dialog form { display: grid; gap: 12px; }
        .order-options-dialog label { display: grid; gap: 4px; }
        .order-option-availability { margin: 0; font-weight: 600; color: #166534; }
        .order-option-availability.is-unavailable { color: #b91c1c; }
        .order-options-dialog .actions { justify-content: flex-end; }
        .photocopy-settings { margin-top: 16px; padding-top: 12px; border-top: 1px solid #dce7f2; }
        .photocopy-settings summary { cursor: pointer; font-weight: 600; }
        .photocopy-settings .toolbar { display: grid; gap: 10px; margin: 10px 0 0; }
        .photocopy-settings button { justify-self: end; }
        .empty-catalog { grid-column: 1 / -1; padding: 24px; color: #6b7280; text-align: center; }
        .order-list { list-style: none; padding: 0; margin: 0; }
        .order-item { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid #edf0f4; }
        .qty-box { display: flex; align-items: center; gap: 8px; }
        .qty-box button { padding: 6px 10px; }
        .order-empty { padding: 12px 0; color: #6b7280; }
        .totals { margin-top: 18px; border-top: 1px solid #edf0f4; padding-top: 14px; }
        .line { display: flex; justify-content: space-between; padding: 8px 0; }
        .discount-select { width: 150px; padding: 6px 8px; border: 1px solid #dce2ea; border-radius: 6px; background: white; font: inherit; }
        .grand { font-size: 1.5rem; font-weight: 700; }
        .checkout { width: 100%; margin-top: 18px; padding: 14px; }
        .checkout:disabled { background: #aab3c2; cursor: not-allowed; }
        @media (max-width: 980px) { .pos-layout { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}?v={{ filemtime(public_path('css/sales.css')) }}">
    @include('partials.navigation')
    @include('partials.theme')
</head>
<body class="workspace-page sales-page">
    @include('partials.sidebar')

    <main class="content">
        <header class="topbar">
            <div><p class="eyebrow">PRINT SHOP / WORKSPACE</p><h1 class="page-title">Orders</h1></div>
            @include('partials.account-header')
        </header>

        @if (session('success') || session('error') || $errors->any())
            <div data-feedback="{{ session('success') ? 'auto' : 'persistent' }}" role="{{ session('success') ? 'status' : 'alert' }}" style="margin-bottom: 18px; padding: 14px; border-radius: 8px; background: #fff4e5; color: #7a3e00;">
                {{ session('success') ?? session('error') ?? $errors->first() }}
            </div>
        @endif

        <div class="pos-layout">
            <section class="panel">
                <form class="search-wrap search-control" id="salesSearchForm" role="search" method="GET" action="{{ route('sales.index') }}">
                    <input type="search" id="productSearch" name="search" value="{{ $searchTerm }}" placeholder="Search items..." aria-label="Search item">
                    <input type="hidden" name="product_type" value="{{ $productType }}">
                    @if($size !== '')<input type="hidden" name="size" value="{{ $size }}">@endif
                    <button type="submit" id="searchProducts">Search</button>
                </form>

                <form class="catalog-type-filters" id="catalogTypeFilters" method="GET" action="{{ route('sales.index') }}" aria-label="Filter catalog by item type">
                    <input type="hidden" name="search" value="{{ $searchTerm }}">
                    @if($size !== '')<input type="hidden" name="size" value="{{ $size }}">@endif
                    @foreach(['product' => 'Products', 'service' => 'Services'] as $type => $label)
                        <button type="submit" name="product_type" data-type="{{ $type }}" value="{{ $productType === $type ? '' : $type }}" aria-pressed="{{ $productType === $type ? 'true' : 'false' }}" aria-controls="salesCatalog" @class(['secondary' => $productType !== $type])>{{ $label }}</button>
                    @endforeach
                </form>
                <div id="salesCatalog" aria-live="polite">@include('sales.catalog')</div>
                <p id="catalogStatus" role="status"></p>
            </section>

            <aside class="panel current-order-panel">
                <div class="current-order-heading"><h3>Current Order</h3><button type="button" id="removeAllItems" class="button secondary" disabled>Remove All</button></div>
                <p id="draftStatus" class="draft-status" role="status" aria-live="polite"></p>
                <p id="orderAvailability" role="status" aria-live="polite" hidden></p>
                <button type="button" id="retryDraft" class="button secondary" hidden>Retry saved order</button>
                <ul class="order-list" id="orderList" aria-live="polite" aria-label="Current order items" tabindex="0">
                    <li class="order-empty" id="orderEmpty">No items added yet.</li>
                </ul>

                <div class="totals">
                    <div class="line"><span>Subtotal</span><strong id="subtotal">₱ 0.00</strong></div>
                    <div class="line">
                        <label for="customerType">Customer Type</label>
                        <select class="discount-select" id="customerType">
                            <option value="regular">Regular</option>
                            <option value="reseller">Reseller ({{ $resellerDiscount }}% off)</option>
                        </select>
                    </div>
                    <div class="line"><span id="discountLabel">Discount (0%)</span><strong id="discountAmount">₱ 0.00</strong></div>
                    <div class="line grand"><span>Total</span><span id="total">₱ 0.00</span></div>
                </div>

                <button type="button" class="checkout" id="checkoutButton" disabled>Review Sale</button>
            </aside>
        </div>

        <form method="POST" action="{{ route('sales.checkout') }}" id="checkoutForm" hidden>
            @csrf
            <input type="hidden" name="customer_type" id="checkoutCustomerType">
            <div id="checkoutItems"></div>
        </form>
    </main>
    <dialog id="orderOptionsDialog" class="order-options-dialog" aria-labelledby="orderOptionsTitle">
        <form id="orderOptionsForm">
            <h2 id="orderOptionsTitle"></h2>
            <label id="orderSizeField" hidden><span id="orderSizeLabel">Size</span>
                <select id="orderSize"></select>
            </label>
            <label id="orderPrintTypeField" hidden>Print Type
                <select id="orderPrintType"></select>
            </label>
            <p id="orderVariantDescription" hidden></p>
            <div aria-live="polite">
                <div id="orderVariantPrice" class="price"></div>
                <div id="orderVariantStock" class="stock"></div>
            </div>
            <label><span id="orderVariantQuantityLabel">Quantity</span>
                <input id="orderVariantQuantity" aria-describedby="orderOptionAvailability" type="number" min="1" step="1" required value="1">
            </label>
            <p id="orderOptionAvailability" class="order-option-availability" role="status" hidden></p>
            <div class="actions">
                <button id="cancelOrderOptions" type="button" class="button secondary">Cancel</button>
                <button id="confirmOrderOptions" type="submit">Add to Order</button>
            </div>
        </form>
        @if(auth()->user()->isAdmin())
            <details id="dialogPhotocopySettings" class="photocopy-settings" hidden @if($errors->hasAny(['paper_size', 'print_type', 'variant_price'])) open @endif>
                <summary>Configure Photocopy Prices</summary>
                <form class="toolbar" method="POST" action="{{ route('sales.photocopy-prices.update') }}">
                    @csrf
                    @method('PUT')
                    <label>Paper Size
                        <select name="paper_size" required>
                            @foreach(\App\Services\PhotocopyVariants::SIZES as $optionSize)
                                <option @selected(old('paper_size') === $optionSize)>{{ $optionSize }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Print Type
                        <select name="print_type" required>
                            @foreach(\App\Services\PhotocopyVariants::TYPES as $type => $label)
                                <option value="{{ $type }}" @selected(old('print_type') === $type)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Price per Copy (&#8369;)
                        <input name="variant_price" type="number" min="0" max="999999.99" step="0.01" required value="{{ old('variant_price') }}">
                    </label>
                    <button type="submit">Save Price</button>
                </form>
            </details>
            @if(isset($sizedGroups['tarpaulin']) || $tarpaulinRolls->isNotEmpty())
                <details id="dialogTarpaulinSettings" class="photocopy-settings" hidden @if($errors->hasAny(['tarpaulin_roll', 'starting_price'])) open @endif>
                    <summary>Configure Tarpaulin Sizes</summary>
                    @if($tarpaulinRolls->isEmpty())
                        <p>Enter the roll width in Raw Materials to enable the sizes that fit it.</p>
                    @else
                        <form class="toolbar" method="POST" action="{{ route('sales.tarpaulin-sizes.update') }}">
                            @csrf
                            @method('PUT')
                            <label>Tarpaulin Roll
                                <select name="tarpaulin_roll" required>
                                    @foreach($tarpaulinRolls as $roll)
                                        <option value="{{ $roll->id }}" @selected((string) old('tarpaulin_roll') === (string) $roll->id)>{{ $roll->name }} ({{ (float) $roll->roll_width_ft }} ft wide)</option>
                                    @endforeach
                                </select>
                            </label>
                            <label>Smallest Size Price (&#8369;)
                                <input name="starting_price" type="number" min="0" max="999999.99" step="0.01" required value="{{ old('starting_price', $tarpaulinStartingPrice) }}">
                            </label>
                            <button type="submit">Save Sizes and Prices</button>
                        </form>
                    @endif
                </details>
            @endif
        @endif
        @if(auth()->user()->isAdmin())
            <details id="dialogPhotoPrintingSettings" class="photocopy-settings" hidden @if($errors->has('photo_paper')) open @endif>
                <summary>Configure Photo Printing Sizes</summary>
                @if($photoPaper->isEmpty())
                    <p>Add photo paper in Raw Materials with sheets as the unit.</p>
                @else
                    <form class="toolbar" method="POST" action="{{ route('sales.photo-printing-sizes.update') }}">
                        @csrf
                        @method('PUT')
                        <label>Photo Paper
                            <select name="photo_paper" required>
                                @foreach($photoPaper as $paper)
                                    <option value="{{ $paper->id }}" @selected((string) old('photo_paper') === (string) $paper->id)>{{ $paper->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit">Save Sizes and Prices</button>
                    </form>
                @endif
            </details>
            <details id="dialogRushIdSettings" class="photocopy-settings" hidden @if($errors->has('rush_id_paper')) open @endif>
                <summary>Configure Rush ID Sets</summary>
                @if($photoPaper->isEmpty())
                    <p>Add photo paper in Raw Materials with sheets as the unit.</p>
                @else
                    <form class="toolbar" method="POST" action="{{ route('sales.rush-id-sets.update') }}">
                        @csrf
                        @method('PUT')
                        <label>Photo Paper
                            <select name="rush_id_paper" required>
                                @foreach($photoPaper as $paper)
                                    <option value="{{ $paper->id }}" @selected((string) old('rush_id_paper') === (string) $paper->id)>{{ $paper->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="submit">Save Sets and Prices</button>
                    </form>
                @endif
            </details>
        @endif
    </dialog>
    <script>
        const productSearch = document.getElementById('productSearch');
        const catalog = document.getElementById('salesCatalog');
        const catalogStatus = document.getElementById('catalogStatus');
        const typeFilters = document.getElementById('catalogTypeFilters');
        const typeButtons = typeFilters.querySelectorAll('button[data-type]');
        let productType = @js($productType);
        const setProductType = (type) => {
            productType = type;
            typeButtons.forEach(button => {
                const active = button.dataset.type === type;
                button.setAttribute('aria-pressed', String(active));
                button.classList.toggle('secondary', !active);
                button.value = active ? '' : button.dataset.type;
            });
        };
        let catalogController;
        let catalogVersion = 0;
        let searchTimer;
        const loadCatalog = async (url, updateHistory = true) => {
            ++catalogVersion;
            catalogController?.abort();
            const controller = catalogController = new AbortController();
            catalog.setAttribute('aria-busy', 'true');
            catalogStatus.textContent = 'Loading products…';
            try {
                const response = await window.RequestErrors.fetch(url, {signal: controller.signal, headers: {Accept: 'application/json'}});
                const result = await window.RequestErrors.json(response);
                if (catalogController !== controller) return;
                catalog.innerHTML = result.html;
                catalog.querySelectorAll('.item').forEach(item => updateProductButton(item.dataset.productId));
                setProductType(new URL(url).searchParams.get('product_type') || '');
                if (updateHistory) history.pushState({}, '', url);
                catalogStatus.textContent = '';
            } catch (error) {
                if (catalogController === controller && error.name !== 'AbortError') {
                    setProductType(new URLSearchParams(location.search).get('product_type') || '');
                    window.RequestErrors.show(catalogStatus, error, 'Could not load items. Please try again.');
                }
            } finally { if (catalogController === controller) catalog.removeAttribute('aria-busy'); }
        };
        const filterProducts = () => {
            clearTimeout(searchTimer);
            const url = new URL(@js(route('sales.index')));
            if (productSearch.value.trim()) url.searchParams.set('search', productSearch.value.trim());
            if (productType) url.searchParams.set('product_type', productType);
            const size = new URLSearchParams(location.search).get('size');
            if (size) url.searchParams.set('size', size);
            loadCatalog(url);
        };
        typeFilters.addEventListener('submit', event => {
            if (!event.submitter) return;
            event.preventDefault();
            setProductType(event.submitter.value);
            filterProducts();
        });
        productSearch.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(filterProducts, 300); });
        document.getElementById('salesSearchForm').addEventListener('submit', event => { event.preventDefault(); filterProducts(); });
        catalog.addEventListener('click', event => {
            const link = event.target.closest('.material-page-links a');
            if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault(); clearTimeout(searchTimer); loadCatalog(link.href);
        });
        window.addEventListener('popstate', () => {
            clearTimeout(searchTimer);
            const url = new URL(location.href);
            productSearch.value = url.searchParams.get('search') || '';
            setProductType(url.searchParams.get('product_type') || '');
            loadCatalog(url, false);
        });

        const orderList = document.getElementById('orderList');
        const removeAllItems = document.getElementById('removeAllItems');
        const orderEmpty = document.getElementById('orderEmpty');
        const customerType = document.getElementById('customerType');
        const checkoutButton = document.getElementById('checkoutButton');
        const checkoutForm = document.getElementById('checkoutForm');
        const cart = new Map();
        const draftKey = 'camayo.sales-draft.v1.' + @js((string) auth()->id());
        const draftStatus = document.getElementById('draftStatus');
        let storageAvailable = true;
        let restoringDraft = true;
        const saveDraft = () => {
            if (restoringDraft) return;
            try {
                localStorage.setItem(draftKey, JSON.stringify({
                    items: [...cart].map(([productId, entry]) => ({productId, quantity: entry.quantity, ...(entry.editablePrice ? {unitPrice: entry.priceInCents / 100} : {})})),
                    customerType: customerType.value,
                }));
            } catch { storageAvailable = false; }
            draftStatus.textContent = storageAvailable
                ? (cart.size ? 'Draft saved on this device.' : '')
                : 'This browser cannot save the draft. Keep this page open.';
        };
        if (@js((bool) session('sale_completed', false))) {
            try { localStorage.removeItem(draftKey); } catch { storageAvailable = false; }
        }
        const currency = new Intl.NumberFormat('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });

        const formatPrice = (amountInCents) => `₱ ${currency.format(amountInCents / 100)}`;

        const updateProductButton = (productId) => {
            const item = document.querySelector(`.item[data-product-id="${productId}"]`);
            if (!item) return;
            const button = item.querySelector('.add-to-cart');
            const cartEntry = cart.get(productId);
            const stock = Number(item.dataset.stock);
            const remainingStock = stock - (cartEntry?.quantity ?? 0);
            const belowMinimum = stock < Number(item.dataset.minimum);

            button.disabled = restoringDraft || belowMinimum || remainingStock <= 0;
            button.textContent = stock <= 0 ? 'Out of Stock' : belowMinimum ? 'Below Order Minimum' : remainingStock > 0 ? 'Add to Order' : 'Stock limit reached';
            item.querySelector('.stock').textContent = item.dataset.productType === 'service'
                ? (stock > 0 ? 'Service available' : 'Materials unavailable')
                : (stock > 0 ? `In stock: ${stock}` : 'Out of stock');
        };

        const optionsDialog = document.getElementById('orderOptionsDialog');
        const photocopySettings = document.getElementById('dialogPhotocopySettings');
        const tarpaulinSettings = document.getElementById('dialogTarpaulinSettings');
        const photoPrintingSettings = document.getElementById('dialogPhotoPrintingSettings');
        const rushIdSettings = document.getElementById('dialogRushIdSettings');
        const optionsForm = document.getElementById('orderOptionsForm');
        const orderSize = document.getElementById('orderSize');
        const orderPrintType = document.getElementById('orderPrintType');
        const orderQuantity = document.getElementById('orderVariantQuantity');
        const confirmOptions = document.getElementById('confirmOrderOptions');
        const paperSizes = @js(\App\Services\PhotocopyVariants::SIZES);
        const printTypes = @js(\App\Services\PhotocopyVariants::TYPES);
        const tarpaulinSizes = @js(array_column(\App\Services\TarpaulinPriceList::sizes(), 'label'));
        const photoPrintSizes = @js(\App\Services\PhotoPrintPriceList::SIZES);
        const rushIdSets = @js(\App\Services\RushIdPriceList::SETS);
        const invalidPhotocopySettings = @js($errors->hasAny(['paper_size', 'print_type', 'variant_price']));
        const invalidTarpaulinSettings = @js($errors->hasAny(['tarpaulin_roll', 'starting_price']));
        const invalidPhotoPrintingSettings = @js($errors->has('photo_paper'));
        const invalidRushIdSettings = @js($errors->has('rush_id_paper'));
        const reopenOptions = @js(session('reopen_order_options'));
        let photocopyOptions, sizeOptions, selectedVariant, productFamily, showOptionAvailability, isPhotoPrinting, isRushId;

        const orderOptionAvailability = document.getElementById('orderOptionAvailability');

        function optionCapacity(variant, reserved) {
            const existing = cart.get(variant.id);
            let remaining = Math.max(0, variant.stock - (existing?.quantity ?? 0));
            let limitingMaterial;
            for (const material of variant.materials) {
                const available = Math.max(0, material.stock - (reserved.get(material.id) ?? 0));
                const count = material.perUnit > 0 ? Math.floor(available / material.perUnit) : 0;
                if (count <= remaining) {
                    remaining = count;
                    limitingMaterial = material;
                }
            }
            return { remaining, limitingMaterial };
        }

        function optionStockLabel(variant, remaining) {
            if (!variant) return photocopyOptions ? 'Price not configured' : 'Not configured';
            if (!remaining) return 'Out of stock';
            if (remaining < variant.minimum - (cart.get(variant.id)?.quantity ?? 0)) return 'Below order minimum';
            if (variant.type === 'service' && variant.stock === @js(\App\Models\Product::UNLIMITED_SERVICE_QUANTITY)) return 'Available';
            const unit = photocopyOptions ? (remaining === 1 ? 'copy' : 'copies')
                : isRushId || (variant.copies ?? 1) > 1 ? (remaining === 1 ? 'set' : 'sets')
                : isPhotoPrinting ? (remaining === 1 ? 'print' : 'prints') : (remaining === 1 ? 'unit' : 'units');
            return `${remaining} ${unit} available`;
        }

        function updateAvailabilityLabel(option, name, variant, reserved) {
            const remaining = variant ? optionCapacity(variant, reserved).remaining : 0;
            const label = `${name} · ${optionStockLabel(variant, remaining)}`;
            if (option.textContent !== label) option.textContent = label;
            option.style.color = variant && remaining >= Math.max(1, variant.minimum - (cart.get(variant.id)?.quantity ?? 0))
                ? '#166534' : variant ? '#b91c1c' : '';
        }

        function refreshOptionAvailability() {
            const reserved = new Map();
            for (const entry of cart.values()) {
                if (entry.unavailable) continue;
                for (const material of entry.materials) {
                    reserved.set(material.id, (reserved.get(material.id) ?? 0) + material.perUnit * entry.quantity);
                }
            }
            for (const option of orderSize.options) {
                const variant = photocopyOptions
                    ? photocopyOptions[option.value]?.[orderPrintType.value]
                    : sizeOptions.find(variant => variant.id === option.value);
                updateAvailabilityLabel(option, option.dataset.label, variant, reserved);
            }
            if (photocopyOptions) {
                for (const option of orderPrintType.options) {
                    updateAvailabilityLabel(option, printTypes[option.value], photocopyOptions[orderSize.value]?.[option.value], reserved);
                }
            }

            const quantity = orderQuantity.valueAsNumber;
            const { remaining, limitingMaterial } = selectedVariant ? optionCapacity(selectedVariant, reserved) : { remaining: 0 };
            const minimum = Math.max(1, (selectedVariant?.minimum ?? 1) - (cart.get(selectedVariant?.id)?.quantity ?? 0));
            orderQuantity.min = String(minimum);
            orderQuantity.max = String(Math.max(minimum, remaining));
            orderQuantity.disabled = !selectedVariant || remaining < minimum;
            confirmOptions.disabled = orderQuantity.disabled || !Number.isInteger(quantity) || quantity < minimum || quantity > remaining;

            let message = optionStockLabel(selectedVariant, remaining);
            if (!selectedVariant) {
                message = photocopyOptions ? 'Ask an administrator to configure this size and print type.'
                    : isRushId ? 'Ask an administrator to configure this set.' : 'Ask an administrator to configure this size.';
            } else if (!remaining) {
                if (limitingMaterial?.stock === 0) message = `${limitingMaterial.name} is out of stock.`;
                else if (limitingMaterial) message = `Insufficient ${limitingMaterial.name} for the selected option.`;
                else message = 'No stock available to add.';
            } else if (remaining < minimum) {
                message = `Only ${remaining} available. Minimum additional quantity is ${minimum}.`;
            } else if (quantity > remaining) {
                message = `Only ${optionStockLabel(selectedVariant, remaining)} to add.`;
            } else if (!Number.isInteger(quantity) || quantity < minimum) {
                message = `Enter a whole quantity of at least ${minimum}.`;
            }
            if (orderOptionAvailability.textContent !== message) orderOptionAvailability.textContent = message;
            orderOptionAvailability.classList.toggle('is-unavailable', confirmOptions.disabled);
        }

        function refreshOptionPreview() {
            const stock = document.getElementById('orderVariantStock');
            stock.hidden = showOptionAvailability;
            orderOptionAvailability.hidden = !showOptionAvailability;
            const copies = isPhotoPrinting ? (selectedVariant?.copies ?? photoPrintSizes[orderSize.value.slice('unconfigured:'.length)]?.copies ?? 1) : 1;
            document.getElementById('orderVariantQuantityLabel').textContent = isRushId ? 'Number of sets' : copies > 1 ? `Sets of ${copies} prints` : 'Quantity';
            if (!selectedVariant) {
                const preset = isPhotoPrinting && photoPrintSizes[orderSize.value.slice('unconfigured:'.length)];
                const rushId = isRushId && rushIdSets[orderSize.value.slice('unconfigured:'.length)];
                document.getElementById('orderVariantPrice').textContent = rushId ? formatPrice(rushId.price * 100) + ' per set'
                    : preset ? formatPrice(preset.each * 100) + ' per print' : 'Price not configured';
                const description = document.getElementById('orderVariantDescription');
                description.textContent = rushId ? rushId.contents : '';
                description.hidden = !rushId;
                if (showOptionAvailability) {
                    refreshOptionAvailability();
                } else {
                    stock.textContent = 'Ask an administrator to configure this size.';
                    orderQuantity.disabled = confirmOptions.disabled = true;
                }
                return;
            }
            const existing = cart.get(selectedVariant.id);
            const priceInCents = existing?.priceInCents ?? Math.round(Number(selectedVariant.price) * 100);
            document.getElementById('orderVariantPrice').textContent = formatPrice(priceInCents) + (copies > 1
                ? ` per set · ${formatPrice(Math.round(priceInCents / copies))} per print` : photocopyOptions ? ' per copy' : isPhotoPrinting ? ' per print' : isRushId ? ' per set' : '');
            const description = document.getElementById('orderVariantDescription');
            description.textContent = selectedVariant.description ?? '';
            description.hidden = !selectedVariant.description;
            if (showOptionAvailability) {
                refreshOptionAvailability();
                return;
            }
            const remaining = Math.max(0, selectedVariant.stock - (existing?.quantity ?? 0));
            const minimum = Math.max(1, selectedVariant.minimum - (existing?.quantity ?? 0));
            const unlimited = selectedVariant.type === 'service' && selectedVariant.stock === @js(\App\Models\Product::UNLIMITED_SERVICE_QUANTITY);
            stock.textContent = (unlimited ? 'Service available' : remaining ? `${remaining} available to add` : 'No stock available to add')
                + (selectedVariant.minimum > 1 ? ` · Minimum order: ${selectedVariant.minimum}` : '');
            orderQuantity.min = String(minimum);
            orderQuantity.max = String(remaining);
            orderQuantity.disabled = confirmOptions.disabled = remaining < minimum;
            orderQuantity.value = String(Math.max(minimum, Math.min(remaining, Number(orderQuantity.value))));
        }

        function updateOrderSize() {
            if (photocopyOptions) {
                const variants = photocopyOptions[orderSize.value] ?? {};
                const prior = orderPrintType.value;
                orderPrintType.replaceChildren(...Object.entries(printTypes).map(([type, label]) => {
                    return new Option(label, type);
                }));
                orderPrintType.value = prior || Object.keys(printTypes).find(type => variants[type]) || 'bw';
                selectedVariant = variants[orderPrintType.value];
            } else {
                selectedVariant = sizeOptions.find(option => option.id === orderSize.value);
            }
            refreshOptionPreview();
        }

        orderQuantity.addEventListener('input', () => {
            if (showOptionAvailability) refreshOptionAvailability();
        });
        orderSize.addEventListener('change', updateOrderSize);
        orderPrintType.addEventListener('change', () => {
            selectedVariant = photocopyOptions[orderSize.value]?.[orderPrintType.value];
            refreshOptionPreview();
        });
        document.getElementById('cancelOrderOptions').addEventListener('click', () => optionsDialog.close());

        const renderOrder = () => {
            const previousScrollTop = orderList.scrollTop;
            orderList.replaceChildren();

            if (cart.size === 0) {
                orderList.append(orderEmpty);
                orderEmpty.hidden = false;
            } else {
                orderEmpty.hidden = true;

                cart.forEach((entry, productId) => {

                    const row = document.createElement('li');
                    row.className = 'order-item';
                    row.dataset.orderProductId = productId;

                    const details = document.createElement('div');
                    details.className = 'order-item-details';
                    const name = document.createElement('strong');
                    name.textContent = entry.name;
                    const price = document.createElement('small');
                    price.textContent = `${formatPrice(entry.priceInCents)} each`;
                    details.append(name, price);
                    if (entry.editablePrice) {
                        const label = document.createElement('label');
                        label.className = 'sale-price-label';
                        label.textContent = 'Unit price (this order only)';
                        const priceInput = document.createElement('input');
                        priceInput.type = 'number';
                        priceInput.className = 'sale-unit-price';
                        priceInput.min = '0';
                        priceInput.max = '999999.99';
                        priceInput.step = '0.01';
                        priceInput.required = true;
                        priceInput.value = (entry.priceInCents / 100).toFixed(2);
                        priceInput.setAttribute('aria-label', `Unit price for ${entry.name}, this order only`);
                        priceInput.addEventListener('input', () => {
                            entry.invalidPrice = !priceInput.checkValidity();
                            if (!entry.invalidPrice) entry.priceInCents = Math.round(Number(priceInput.value) * 100);
                            lineTotal.textContent = formatPrice(entry.priceInCents * entry.quantity);
                            lineTotal.setAttribute('aria-label', `Subtotal for ${entry.name}: ${lineTotal.textContent}`);
                            price.textContent = `${formatPrice(entry.priceInCents)} each`;
                            updateTotals();
                        });
                        label.append(priceInput);
                        details.append(label);
                    }

                    const quantityControls = document.createElement('div');
                    quantityControls.className = 'qty-box';

                    const decrease = document.createElement('button');
                    decrease.type = 'button';
                    decrease.textContent = '-';
                    decrease.setAttribute('aria-label', `Remove one ${entry.name}`);
                    decrease.addEventListener('click', () => {
                        if (entry.quantity === 1) {
                            cart.delete(productId);
                        } else if (entry.quantity > entry.minimum) {
                            entry.quantity--;
                        }
                        updateProductButton(productId);
                        renderOrder();
                    });

                    const quantity = document.createElement('input');
                    quantity.type = 'number';
                    quantity.min = String(entry.minimum);
                    quantity.max = String(entry.stock);
                    quantity.step = '1';
                    quantity.value = String(entry.quantity);
                    quantity.setAttribute('aria-label', `Quantity for ${entry.name}`);
                    quantity.addEventListener('change', () => {
                        const value = Number(quantity.value);
                        entry.quantity = Math.min(entry.stock, Math.max(entry.minimum, Number.isFinite(value) ? Math.floor(value) : entry.minimum));
                        updateProductButton(productId);
                        renderOrder();
                    });

                    const increase = document.createElement('button');
                    increase.type = 'button';
                    increase.textContent = '+';
                    increase.setAttribute('aria-label', `Add one ${entry.name}`);
                    increase.disabled = entry.quantity >= entry.stock;
                    increase.addEventListener('click', () => {
                        if (entry.quantity < entry.stock) {
                            entry.quantity++;
                            updateProductButton(productId);
                            renderOrder();
                        }
                    });

                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.className = 'remove-item';
                    remove.title = 'Remove item';
                    remove.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 6h18M9 6V3h6v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/></svg>';
                    remove.setAttribute('aria-label', `Remove ${entry.name} from order`);
                    remove.addEventListener('click', () => {
                        cart.delete(productId);
                        updateProductButton(productId);
                        renderOrder();
                    });
                    quantityControls.append(decrease, quantity, increase);
                    const lineTotal = document.createElement('strong');
                    lineTotal.className = 'order-item-total';
                    lineTotal.textContent = formatPrice(entry.priceInCents * entry.quantity);
                    lineTotal.setAttribute('aria-label', `Subtotal for ${entry.name}: ${lineTotal.textContent}`);
                    const controls = document.createElement('div');
                    controls.className = 'order-item-bottom';
                    controls.append(quantityControls, lineTotal);
                    row.append(details, remove, controls);
                    orderList.append(row);
                });
            }

            orderList.scrollTop = previousScrollTop;
            updateTotals();
        };

        const updateTotals = () => {
            const subtotalCents = [...cart.values()].reduce((sum, entry) => sum + entry.priceInCents * entry.quantity, 0);
            const isReseller = customerType.value === 'reseller';
            const discountCents = isReseller ? Math.round(subtotalCents * @js($resellerDiscount) / 100) : 0;

            document.getElementById('subtotal').textContent = formatPrice(subtotalCents);
            document.getElementById('discountLabel').textContent = `Discount (${isReseller ? @js($resellerDiscount) : 0}%)`;
            document.getElementById('discountAmount').textContent = formatPrice(discountCents);
            document.getElementById('total').textContent = formatPrice(subtotalCents - discountCents);
            checkoutButton.disabled = cart.size === 0;
            updateOrderAvailability();
            saveDraft();
        };

        const updateOrderAvailability = () => {
            const issues = [];
            cart.forEach(entry => {
                if (entry.invalidPrice) issues.push(`${entry.name}: enter a valid unit price with up to two decimal places.`);
                else if (entry.unavailable) issues.push(`${entry.name} is no longer available. Remove it from this order.`);
                else if (entry.priceChanged) issues.push(`${entry.name} has a new price. Remove and re-add it to accept the updated price.`);
                else if (entry.quantity > entry.stock) issues.push(`${entry.name}: only ${entry.stock} available. Reduce the quantity or remove it.`);
                else if (entry.quantity < entry.minimum) issues.push(`${entry.name}: minimum order is ${entry.minimum}.`);
            });
            const notice = document.getElementById('orderAvailability');
            notice.textContent = issues.join(' ');
            notice.hidden = issues.length === 0;
            checkoutButton.disabled = restoringDraft || cart.size === 0 || issues.length > 0;
            removeAllItems.disabled = restoringDraft || cart.size === 0;
        };

        removeAllItems.addEventListener('click', () => {
            if (restoringDraft || cart.size === 0) return;
            cart.clear();
            catalog.querySelectorAll('.item').forEach(item => updateProductButton(item.dataset.productId));
            renderOrder();
            orderList.focus();
        });

        window.addEventListener('load', () => window.WorkspaceRefresh.register(async signal => {
            if (restoringDraft || checkoutForm.dataset.submitting === 'true' || catalog.hasAttribute('aria-busy')) return;
            const version = catalogVersion;
            const url = location.href;
            const ids = [...new Set([...cart.keys(), ...[...catalog.querySelectorAll('[data-product-id]')].map(item => item.dataset.productId)])];
            const productUrls = [];
            for (let start = 0; start < ids.length; start += 100) {
                const productUrl = new URL(@js(route('sales.products')));
                ids.slice(start, start + 100).forEach(id => productUrl.searchParams.append('ids[]', id));
                productUrls.push(productUrl);
            }
            const responses = await Promise.all([
                fetch(url, {signal, cache:'no-store', headers:{Accept:'application/json'}}),
                ...productUrls.map(productUrl => fetch(productUrl, {signal, cache:'no-store', headers:{Accept:'application/json'}})),
            ]);
            if (responses.some(response => response && (!response.ok || response.redirected))) return;
            const [freshCatalog, ...productBatches] = await Promise.all(responses.map(response => response.json()));
            const freshProducts = {products: productBatches.flatMap(batch => batch.products)};
            if (signal.aborted || document.hidden || version !== catalogVersion || location.href !== url || catalog.hasAttribute('aria-busy') || checkoutForm.dataset.submitting === 'true') return;
            // Replace only catalog results; never rebuild or clear the current order.
            const template = document.createElement('template');
            template.innerHTML = freshCatalog.html;
            const freshPhotocopy = template.content.querySelector('[data-photocopy-options]');
            const freshSizedProduct = optionsDialog.open && showOptionAvailability && sizeOptions
                ? [...template.content.querySelectorAll('[data-sized-product-options]')].find(item => item.dataset.productFamily === productFamily)
                : null;
            if (!catalog.contains(document.activeElement) && !document.querySelector('.floating-description-panel:not([hidden])')) {
                catalog.replaceChildren(template.content);
            }
            const products = new Map(freshProducts.products.map(product => [String(product.id), product]));
            cart.forEach((entry, id) => {
                if (!ids.includes(id)) return;
                const product = products.get(id);
                entry.unavailable = !product;
                entry.stock = product ? Number(product.stock) : 0;
                entry.minimum = product?.minimum ?? entry.minimum;
                entry.materials = product?.materials ?? entry.materials;
                entry.priceChanged = !!product && Math.round(Number(product.price) * 100) !== entry.defaultPriceInCents;
                const row = [...orderList.children].find(row => row.dataset.orderProductId === id);
                const input = row?.querySelector('.qty-box input');
                if (input) {
                    input.max = String(entry.stock);
                    input.min = String(entry.minimum);
                }
                const increase = row?.querySelector('.qty-box button:last-child');
                if (increase) increase.disabled = entry.quantity >= entry.stock || entry.unavailable;
            });
            catalog.querySelectorAll('.item').forEach(item => updateProductButton(item.dataset.productId));
            updateOrderAvailability();
            if (optionsDialog.open && photocopyOptions && freshPhotocopy) {
                photocopyOptions = JSON.parse(freshPhotocopy.dataset.photocopyOptions);
                selectedVariant = photocopyOptions[orderSize.value]?.[orderPrintType.value];
                refreshOptionPreview();
            } else if (freshSizedProduct) {
                sizeOptions = JSON.parse(freshSizedProduct.dataset.sizedProductOptions);
                updateOrderSize();
            }
        }));

        const restoreDraft = async () => {
            restoringDraft = true;
            checkoutButton.disabled = true;
            removeAllItems.disabled = true;
            cart.clear();
            catalog.querySelectorAll('.item').forEach(item => updateProductButton(item.dataset.productId));
            let draft;
            try { draft = JSON.parse(localStorage.getItem(draftKey) || 'null'); } catch { storageAvailable = false; }
            try {
                if (draft && Array.isArray(draft.items)) {
                    draftStatus.textContent = 'Restoring saved order…';
                    const validItems = draft.items.filter(saved => /^\d+$/.test(String(saved?.productId)) && Number(saved?.quantity) >= 1);
                    const available = new Map();
                    for (let offset = 0; offset < validItems.length; offset += 100) {
                        const url = new URL(@js(route('sales.products')));
                        validItems.slice(offset, offset + 100).forEach(saved => url.searchParams.append('ids[]', saved.productId));
                        const response = await window.RequestErrors.fetch(url, {headers: {Accept: 'application/json'}});
                        const result = await window.RequestErrors.json(response);
                        result.products.forEach(product => available.set(String(product.id), product));
                    }
                    validItems.forEach(saved => {
                        const productId = String(saved.productId);
                        const product = available.get(productId);
                        const amount = Number(saved.quantity);
                        if (!product || !Number.isFinite(amount) || product.stock < 1) return;
                        cart.set(productId, {name: product.name, editablePrice: !!product.editable_price, defaultPriceInCents: Math.round(Number(product.price) * 100), priceInCents: product.editable_price && typeof saved.unitPrice === 'number' && Number.isFinite(saved.unitPrice) && saved.unitPrice >= 0 && saved.unitPrice <= 999999.99 ? Math.round(saved.unitPrice * 100) : Math.round(Number(product.price) * 100), quantity: Math.min(product.stock, Math.floor(amount)), stock: product.stock, minimum: product.minimum, materials: product.materials});
                    });
                    customerType.value = draft.customerType === 'reseller' ? 'reseller' : 'regular';
                }
                restoringDraft = false;
                document.getElementById('retryDraft').hidden = true;
                catalog.querySelectorAll('.item').forEach(item => updateProductButton(item.dataset.productId));
                renderOrder();
            } catch (error) {
                window.RequestErrors.show(draftStatus, error, 'Could not restore your saved order. Retry to continue; your draft is still saved.');
                document.getElementById('retryDraft').hidden = false;
            }
        };
        document.getElementById('retryDraft').addEventListener('click', restoreDraft);
        document.addEventListener('DOMContentLoaded', async () => {
            await restoreDraft();
            const product = reopenOptions?.product ?? (invalidPhotocopySettings ? 'photocopy' : invalidTarpaulinSettings ? 'tarpaulin' : invalidPhotoPrintingSettings ? 'photo-printing' : invalidRushIdSettings ? 'rush-id' : null);
            const selector = ({photocopy: '[data-photocopy-options]', tarpaulin: '[data-product-family="tarpaulin"]', 'photo-printing': '[data-product-family="photo-printing"]', 'rush-id': '[data-product-family="rush-id"]'})[product];
            const item = selector && catalog.querySelector(selector);
            if (item && !optionsDialog.open) openOrderOptions(item, reopenOptions);
        }, {once: true});
        window.addEventListener('pageshow', event => {
            if (event.persisted) { restoreDraft(); checkoutButton.textContent = 'Review Sale'; }
        });
        catalog.addEventListener('click', event => {
            const button = event.target.closest('.add-to-cart');
            if (!button || button.disabled || restoringDraft) return;
            openOrderOptions(button.closest('.item'));
        });

        function openOrderOptions(item, preferred = null) {
            const data = item.dataset;
            photocopyOptions = data.photocopyOptions ? JSON.parse(data.photocopyOptions) : null;
            sizeOptions = data.sizedProductOptions ? JSON.parse(data.sizedProductOptions) : null;
            productFamily = data.productFamily;
            const isTarpaulin = productFamily === 'tarpaulin';
            showOptionAvailability = !isTarpaulin && !!(photocopyOptions || sizeOptions);
            isPhotoPrinting = productFamily === 'photo-printing';
            isRushId = productFamily === 'rush-id';
            if (photocopySettings) photocopySettings.hidden = !photocopyOptions;
            if (tarpaulinSettings) tarpaulinSettings.hidden = !isTarpaulin;
            if (photoPrintingSettings) photoPrintingSettings.hidden = !isPhotoPrinting;
            if (rushIdSettings) rushIdSettings.hidden = !isRushId;
            document.getElementById('orderOptionsTitle').textContent = item.querySelector('.product-name').textContent.trim();
            document.getElementById('orderSizeField').hidden = !(photocopyOptions || sizeOptions);
            document.getElementById('orderSizeLabel').textContent = photocopyOptions ? 'Paper Size' : isRushId ? 'Rush ID Set' : 'Size';
            document.getElementById('orderPrintTypeField').hidden = !photocopyOptions;
            orderQuantity.value = '1';
            orderPrintType.replaceChildren();
            if (photocopyOptions || sizeOptions) {
                const choices = photocopyOptions
                    ? paperSizes.map(size => new Option(size, size))
                    : sizeOptions.map(option => new Option(
                        sizeOptions.some(other => other.id !== option.id && other.size === option.size)
                            ? `${option.size} · ${option.name}` : option.size, option.id
                    ));
                if (isTarpaulin || isPhotoPrinting || isRushId) {
                    const available = new Map(choices.map(option => [option.textContent, option]));
                    const sizes = isRushId ? Object.keys(rushIdSets) : isPhotoPrinting ? Object.keys(photoPrintSizes) : tarpaulinSizes;
                    const presets = sizes.map(label => {
                        const configured = available.get(label);
                        if (configured) {
                            available.delete(label);
                            if (isPhotoPrinting) {
                                const variant = sizeOptions.find(option => option.id === configured.value);
                                if (variant.copies > 1) configured.textContent += ` (${variant.copies}-print set)`;
                            }
                            return configured;
                        }
                        return new Option(isTarpaulin ? label + ' (not configured)' : label, 'unconfigured:' + label);
                    });
                    choices.splice(0, choices.length, ...presets, ...available.values());
                }
                if (showOptionAvailability) choices.forEach(option => { option.dataset.label = option.textContent; });
                orderSize.replaceChildren(...choices);
                if (photocopyOptions) orderSize.value = preferred?.size ?? paperSizes.find(size => photocopyOptions[size]) ?? paperSizes[0];
                else if (isTarpaulin || isPhotoPrinting || isRushId) {
                    const firstConfigured = choices.find(option => !option.value.startsWith('unconfigured:'));
                    if (firstConfigured) orderSize.value = firstConfigured.value;
                }
                updateOrderSize();
                if (photocopyOptions && preferred?.type && photocopyOptions[orderSize.value]?.[preferred.type]) {
                    orderPrintType.value = preferred.type;
                    orderPrintType.dispatchEvent(new Event('change'));
                }
            } else {
                selectedVariant = {id: data.productId, name: data.productName, type: data.productType, price: data.price, stock: Number(data.stock), editable: data.editablePrice === 'true', minimum: Number(data.minimum), materials: JSON.parse(data.materials)};
                refreshOptionPreview();
            }
            if (showOptionAvailability && sizeOptions && selectedVariant && !orderQuantity.disabled && orderQuantity.valueAsNumber < Number(orderQuantity.min)) {
                orderQuantity.value = orderQuantity.min;
                refreshOptionAvailability();
            }
            optionsDialog.showModal();
            if (photocopyOptions && photocopySettings && !invalidPhotocopySettings) {
                const form = photocopySettings.querySelector('form');
                form.elements.paper_size.value = orderSize.value;
                form.elements.print_type.value = orderPrintType.value;
                form.elements.variant_price.value = selectedVariant?.price ?? '';
            }
            (photocopyOptions || sizeOptions ? orderSize : orderQuantity).focus();
        }

        optionsForm.addEventListener('submit', event => {
            event.preventDefault();
            if (!optionsDialog.open || confirmOptions.disabled) return;
            const {id: productId, name, price, stock, editable, minimum, materials} = selectedVariant;
            const defaultPriceInCents = Math.round(Number(price) * 100);
            const entry = cart.get(productId) ?? {name, editablePrice: editable, defaultPriceInCents, priceInCents: defaultPriceInCents, quantity: 0, stock, minimum, materials};
            const quantity = Number(orderQuantity.value);
            if (!Number.isInteger(quantity) || quantity < 1 || entry.quantity + quantity < minimum || entry.quantity + quantity > stock) return;
            entry.materials = materials;
            entry.quantity += quantity;
            cart.set(productId, entry);
            optionsDialog.close();
            updateProductButton(productId);
            renderOrder();
        });

        customerType.addEventListener('change', renderOrder);
        checkoutButton.addEventListener('click', () => {
            if (restoringDraft || !cart.size || [...cart.values()].some(entry => entry.invalidPrice)) return;
            const checkoutItems = document.getElementById('checkoutItems');
            checkoutItems.replaceChildren();
            document.getElementById('checkoutCustomerType').value = customerType.value;

            let index = 0;
            cart.forEach((entry, productId) => {
                const productInput = document.createElement('input');
                productInput.type = 'hidden';
                productInput.name = `items[${index}][product_id]`;
                productInput.value = productId;

                const quantityInput = document.createElement('input');
                quantityInput.type = 'hidden';
                quantityInput.name = `items[${index}][quantity]`;
                quantityInput.value = entry.quantity;

                checkoutItems.append(productInput, quantityInput);
                if (entry.editablePrice) {
                    const priceInput = document.createElement('input');
                    priceInput.type = 'hidden';
                    priceInput.name = `items[${index}][unit_price]`;
                    priceInput.value = (entry.priceInCents / 100).toFixed(2);
                    checkoutItems.append(priceInput);
                }
                index++;
            });

            checkoutButton.disabled = true;
            checkoutButton.textContent = 'Preparing payment…';
            checkoutForm.requestSubmit();
        });

</script>
</body>
</html>
