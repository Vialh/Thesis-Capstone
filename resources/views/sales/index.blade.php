<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f7f9fc;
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
        .pos-layout { display: grid; grid-template-columns: 1.6fr 0.9fr; gap: 20px; }
        .panel { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 24px; }
        .search-wrap { display: flex; gap: 10px; margin-bottom: 18px; }
        input, select { width: 100%; border: 1px solid #dce2ea; border-radius: 8px; padding: 11px 12px; font-size: 14px; background: white; }
        .catalog { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .item { display: grid; grid-template-columns: minmax(0, 1fr) 80px; gap: 8px 14px; align-items: center; padding: 18px; border: 1px solid #e4e8ef; border-radius: 12px; background: #f9fbff; }
        .product-details { min-width: 0; }
        .product-image { display: block; width: 80px; height: 64px; border-radius: 4px; object-fit: cover; background: #dedede; }
        .product-image.placeholder { display: flex; align-items: center; justify-content: center; color: #172033; font-size: 13px; }
        .product-name { font-weight: bold; margin-bottom: 8px; }
        .price { color: #1248af; font-weight: bold; margin-bottom: 6px; }
        .stock { color: #5f6c80; font-size: 13px; }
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
        .grand { font-size: 22px; font-weight: 700; }
        .checkout { width: 100%; margin-top: 18px; padding: 14px; }
        .checkout:disabled { background: #aab3c2; cursor: not-allowed; }
        @media (max-width: 980px) { .sidebar { width: 70px; } .logo { padding: 15px; justify-content: center; } .logo span, .nav-text { display: none; } .nav a { justify-content: center; padding: 15px 5px; } .logout button { text-align: center; } .content { margin-left: 70px; padding: 20px; } .topbar { align-items: flex-start; flex-direction: column; } .pos-layout { grid-template-columns: 1fr; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/sales.css') }}?v={{ filemtime(public_path('css/sales.css')) }}">
    @include('partials.navigation')
    @include('partials.theme')
</head>
<body class="workspace-page sales-page">
    @include('partials.sidebar')
    @include('partials.dashboard-rail')

    <main class="content">
        <header class="topbar">
            <div><p class="eyebrow">PRINT SHOP / WORKSPACE</p><h1 class="page-title">Sales</h1><p class="page-description">Build an order and record a payment.</p></div>
            <div class="admin">
                <div class="admin-avatar"><x-icon name="user" /></div>
                <span>{{ auth()->user()->name ?? 'Cashier' }}</span>
                <span><x-icon name="chevron-down" /></span>
                <div class="admin-menu" id="adminMenu"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form></div>
            </div>
        </header>

        @if (session('success') || session('error') || $errors->any())
            <div role="alert" style="margin-bottom: 18px; padding: 14px; border-radius: 8px; background: #fff4e5; color: #7a3e00;">
                {{ session('success') ?? session('error') ?? $errors->first() }}
            </div>
        @endif

        <div class="pos-layout">
            <section class="panel">
                <form class="search-wrap search-control" id="salesSearchForm" role="search">
                    <input type="search" id="productSearch" placeholder="Search products..." aria-label="Search item">
                    <button type="submit" id="searchProducts">Search</button>
                </form>

                <div style="margin-bottom: 18px;">
                    <label for="photocopySize">Photocopy size</label>
                    <select id="photocopySize"><option value="">All sizes</option><option>Short</option><option>Long</option><option>A4</option><option>Legal</option></select>
                </div>
                <div class="catalog">
                    @forelse ($products as $product)
                        <article class="item" data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}" data-price="{{ $product->price }}" data-stock="{{ $product->availableQuantity() }}">
                            <div class="product-details">
                                <div class="product-name">{{ $product->name }}</div>
                                @if(str_starts_with($product->name, 'Rush ID - ') || str_starts_with($product->name, 'Photo Print - '))
                                    @if(filled($product->description))
                                        <details class="sales-description">
                                            <summary><span class="description-show">Show description</span><span class="description-hide">Hide description</span></summary>
                                            <p class="muted">{{ \Illuminate\Support\Str::before($product->description, ' Uses ') }}</p>
                                        </details>
                                    @endif
                                @endif
                                <div class="price">₱ {{ number_format((float) $product->price, 2) }}</div>
                                <div class="stock">{{ $product->availableQuantity() > 0 ? 'In stock: ' . $product->availableQuantity() : 'Out of stock' }}</div>
                            </div>
                            @if ($product->image)
                                <img loading="lazy" decoding="async" class="product-image" src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}">
                            @else
                                <div class="product-image placeholder" role="img" aria-label="No image for {{ $product->name }}">Image</div>
                            @endif
                            <button type="button" class="add-to-cart" @disabled($product->availableQuantity() <= 0)>
                                {{ $product->availableQuantity() > 0 ? 'Add to Cart' : 'Out of Stock' }}
                            </button>
                        </article>
                    @empty
                        <div class="empty-catalog">No products have been added yet.</div>
                    @endforelse
                </div>
            </section>

            <aside class="panel">
                <h3>Current Order</h3><p id="draftStatus" class="draft-status" role="status" aria-live="polite"></p>
                <ul class="order-list" id="orderList" aria-live="polite">
                    <li class="order-empty" id="orderEmpty">No items added yet.</li>
                </ul>

                <div class="totals">
                    <div class="line"><span>Subtotal</span><strong id="subtotal">₱ 0.00</strong></div>
                    <div class="line">
                        <label for="customerType">Customer Type</label>
                        <select class="discount-select" id="customerType">
                            <option value="regular">Regular</option>
                            <option value="reseller">Reseller (15% off)</option>
                        </select>
                    </div>
                    <div class="line"><span id="discountLabel">Discount (0%)</span><strong id="discountAmount">₱ 0.00</strong></div>
                    <div class="line grand"><span>Total</span><span id="total">₱ 0.00</span></div>
                </div>

                <button type="button" class="checkout" id="checkoutButton" disabled>Proceed to Payment</button>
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
        const photocopySize = document.getElementById('photocopySize');
        const filterProducts = () => {
            const searchTerm = productSearch.value.trim().toLocaleLowerCase();

            document.querySelectorAll('.catalog .item').forEach((item) => {
                const name = item.dataset.productName;
                const matchesSize = !photocopySize.value || !name.startsWith('Photocopy - ') || name.endsWith(` - ${photocopySize.value}`);
                item.hidden = !name.toLocaleLowerCase().includes(searchTerm) || !matchesSize;
            });
        };

        productSearch.addEventListener('input', filterProducts);
        photocopySize.addEventListener('change', filterProducts);
        document.getElementById('salesSearchForm').addEventListener('submit', (event) => {
            event.preventDefault();
            filterProducts();
        });

        const orderList = document.getElementById('orderList');
        const orderEmpty = document.getElementById('orderEmpty');
        const customerType = document.getElementById('customerType');
        const checkoutButton = document.getElementById('checkoutButton');
        const checkoutForm = document.getElementById('checkoutForm');
        const cart = new Map();
        const draftKey = 'camayo.sales-draft.v1.' + @js((string) auth()->id());
        const draftStatus = document.getElementById('draftStatus');
        let storageAvailable = true;
        const saveDraft = () => {
            try {
                localStorage.setItem(draftKey, JSON.stringify({
                    items: [...cart].map(([productId, entry]) => ({productId, quantity: entry.quantity})),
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
            const button = item.querySelector('.add-to-cart');
            const cartEntry = cart.get(productId);
            const stock = Number(item.dataset.stock);
            const remainingStock = stock - (cartEntry?.quantity ?? 0);

            button.disabled = remainingStock <= 0;
            button.textContent = remainingStock > 0 ? 'Add to Cart' : 'Out of Stock';
            item.querySelector('.stock').textContent = remainingStock > 0
                ? `In stock: ${remainingStock}`
                : 'Out of stock';
        };

        const renderOrder = () => {
            orderList.replaceChildren();
            let subtotalCents = 0;

            if (cart.size === 0) {
                orderList.append(orderEmpty);
                orderEmpty.hidden = false;
            } else {
                orderEmpty.hidden = true;

                cart.forEach((entry, productId) => {
                    subtotalCents += entry.priceInCents * entry.quantity;

                    const row = document.createElement('li');
                    row.className = 'order-item';

                    const details = document.createElement('div');
                    const name = document.createElement('strong');
                    name.textContent = entry.name;
                    const price = document.createElement('small');
                    price.textContent = `${formatPrice(entry.priceInCents)} each`;
                    details.append(name, document.createElement('br'), price);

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
                        entry.quantity = Number.isFinite(value) ? Math.min(entry.stock, Math.max(1, Math.floor(value))) : 1;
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
                    remove.textContent = 'Remove';
                    remove.setAttribute('aria-label', `Remove ${entry.name} from order`);
                    remove.addEventListener('click', () => {
                        cart.delete(productId);
                        updateProductButton(productId);
                        renderOrder();
                    });
                    quantityControls.append(decrease, quantity, increase, remove);
                    row.append(details, quantityControls);
                    orderList.append(row);
                });
            }

            const isReseller = customerType.value === 'reseller';
            const discountCents = isReseller ? Math.round(subtotalCents * 0.15) : 0;

            document.getElementById('subtotal').textContent = formatPrice(subtotalCents);
            document.getElementById('discountLabel').textContent = `Discount (${isReseller ? 15 : 0}%)`;
            document.getElementById('discountAmount').textContent = formatPrice(discountCents);
            document.getElementById('total').textContent = formatPrice(subtotalCents - discountCents);
            checkoutButton.disabled = cart.size === 0;
            saveDraft();
        };

        const restoreDraft = () => {
            cart.clear();
            let draft;
            try { draft = JSON.parse(localStorage.getItem(draftKey) || 'null'); } catch { storageAvailable = false; }
            if (draft && Array.isArray(draft.items)) {
                draft.items.forEach((saved) => {
                    const productId = String(saved?.productId);
                    // Use the current catalog for names, prices, and stock; never trust saved prices.
                    const item = [...document.querySelectorAll('.item[data-product-id]')].find(el => el.dataset.productId === productId);
                    const amount = Number(saved?.quantity);
                    const stock = Number(item?.dataset.stock ?? 0);
                    if (!item || !Number.isFinite(amount) || amount < 1 || stock < 1) return;
                    cart.set(productId, {name: item.dataset.productName, priceInCents: Math.round(Number(item.dataset.price) * 100), quantity: Math.min(stock, Math.floor(amount)), stock});
                });
                customerType.value = draft.customerType === 'reseller' ? 'reseller' : 'regular';
            }
            document.querySelectorAll('.item[data-product-id]').forEach(item => updateProductButton(item.dataset.productId));
            renderOrder();
        };
        restoreDraft();
        window.addEventListener('pageshow', (event) => {
            if (event.persisted) { restoreDraft(); checkoutButton.textContent = 'Proceed to Payment'; }
        });

        document.querySelectorAll('.add-to-cart').forEach((button) => {
            button.addEventListener('click', () => {
                const item = button.closest('.item');
                const productId = item.dataset.productId;
                const stock = Number(item.dataset.stock);
                const entry = cart.get(productId) ?? {
                    name: item.dataset.productName,
                    priceInCents: Math.round(Number(item.dataset.price) * 100),
                    quantity: 0,
                    stock,
                };

                if (entry.quantity >= stock) return;
                entry.quantity++;
                cart.set(productId, entry);
                updateProductButton(productId);
                renderOrder();
            });
        });

        customerType.addEventListener('change', renderOrder);
        checkoutButton.addEventListener('click', () => {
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
                index++;
            });

            checkoutButton.disabled = true;
            checkoutButton.textContent = 'Preparing payment…';
            checkoutForm.requestSubmit();
        });

        const adminMenuToggle = document.querySelector('.admin');
        const setAdminMenuState = (isOpen) => adminMenuToggle.classList.toggle('open', isOpen);
        adminMenuToggle.addEventListener('click', (event) => {
            if (!event.target.closest('button')) setAdminMenuState(!adminMenuToggle.classList.contains('open'));
        });
        document.addEventListener('click', (event) => {
            if (!adminMenuToggle.contains(event.target)) setAdminMenuState(false);
        });
    </script>
</body>
</html>
