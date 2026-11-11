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
        .search-wrap { display: flex; gap: 10px; margin-bottom: 18px; }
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
            <div><p class="eyebrow">PRINT SHOP / WORKSPACE</p><h1 class="page-title">Orders</h1><p class="page-description">Build an order and record a payment.</p></div>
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
                    <input type="search" id="productSearch" name="search" value="{{ $searchTerm }}" placeholder="Search products..." aria-label="Search item">
                    <button type="submit" id="searchProducts">Search</button>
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
    <script>
        const productSearch = document.getElementById('productSearch');
        const catalog = document.getElementById('salesCatalog');
        const catalogStatus = document.getElementById('catalogStatus');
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
                catalog.innerHTML = result.html;
                catalog.querySelectorAll('.item').forEach(item => updateProductButton(item.dataset.productId));
                if (updateHistory) history.pushState({}, '', url);
                catalogStatus.textContent = '';
            } catch (error) {
                if (error.name !== 'AbortError') window.RequestErrors.show(catalogStatus, error, 'Could not load products. Please search again or retry the page link.');
            } finally { if (catalogController === controller) catalog.removeAttribute('aria-busy'); }
        };
        const filterProducts = () => {
            clearTimeout(searchTimer);
            const url = new URL(@js(route('sales.index')));
            if (productSearch.value.trim()) url.searchParams.set('search', productSearch.value.trim());
            loadCatalog(url);
        };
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

            button.disabled = restoringDraft || remainingStock <= 0;
            button.textContent = stock <= 0 ? 'Out of Stock' : remainingStock > 0 ? 'Add to Order' : 'Stock limit reached';
            item.querySelector('.stock').textContent = stock > 0
                ? `In stock: ${stock}`
                : 'Out of stock';
        };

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
                        } else {
                            entry.quantity--;
                        }
                        updateProductButton(productId);
                        renderOrder();
                    });

                    const quantity = document.createElement('input');
                    quantity.type = 'number';
                    quantity.min = '1';
                    quantity.max = String(entry.stock);
                    quantity.step = '1';
                    quantity.value = String(entry.quantity);
                    quantity.setAttribute('aria-label', `Quantity for ${entry.name}`);
                    quantity.addEventListener('change', () => {
                        const value = Number(quantity.value);
                        entry.quantity = Number.isFinite(value) ? Math.max(1, Math.min(entry.stock, Math.floor(value))) : 1;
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
            if (!catalog.contains(document.activeElement) && !document.querySelector('.floating-description-panel:not([hidden])')) {
                const template = document.createElement('template');
                template.innerHTML = freshCatalog.html;
                catalog.replaceChildren(template.content);
            }
            const products = new Map(freshProducts.products.map(product => [String(product.id), product]));
            cart.forEach((entry, id) => {
                if (!ids.includes(id)) return;
                const product = products.get(id);
                entry.unavailable = !product;
                entry.stock = product ? Number(product.stock) : 0;
                entry.priceChanged = !!product && Math.round(Number(product.price) * 100) !== entry.defaultPriceInCents;
                const row = [...orderList.children].find(row => row.dataset.orderProductId === id);
                const input = row?.querySelector('.qty-box input');
                if (input) input.max = String(entry.stock);
                const increase = row?.querySelector('.qty-box button:last-child');
                if (increase) increase.disabled = entry.quantity >= entry.stock || entry.unavailable;
            });
            catalog.querySelectorAll('.item').forEach(item => updateProductButton(item.dataset.productId));
            updateOrderAvailability();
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
                        cart.set(productId, {name: product.name, editablePrice: !!product.editable_price, defaultPriceInCents: Math.round(Number(product.price) * 100), priceInCents: product.editable_price && typeof saved.unitPrice === 'number' && Number.isFinite(saved.unitPrice) && saved.unitPrice >= 0 && saved.unitPrice <= 999999.99 ? Math.round(saved.unitPrice * 100) : Math.round(Number(product.price) * 100), quantity: Math.min(product.stock, Math.floor(amount)), stock: product.stock});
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
        document.addEventListener('DOMContentLoaded', restoreDraft, {once: true});
        window.addEventListener('pageshow', event => {
            if (event.persisted) { restoreDraft(); checkoutButton.textContent = 'Review Sale'; }
        });
        catalog.addEventListener('click', event => {
            const button = event.target.closest('.add-to-cart');
            if (!button || button.disabled || restoringDraft) return;
            const item = button.closest('.item');
            const productId = item.dataset.productId;
            const stock = Number(item.dataset.stock);
            const entry = cart.get(productId) ?? {name: item.dataset.productName, editablePrice: item.dataset.editablePrice === 'true', defaultPriceInCents: Math.round(Number(item.dataset.price) * 100), priceInCents: Math.round(Number(item.dataset.price) * 100), quantity: 0, stock};
            if (entry.quantity >= stock) return;
            entry.quantity++;
            cart.set(productId, entry);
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
