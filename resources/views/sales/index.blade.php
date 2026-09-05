<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales POS</title>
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
        .item { padding: 14px; border: 1px solid #e4e8ef; border-radius: 10px; background: #f9fbff; }
        .product-name { font-weight: bold; margin-bottom: 8px; }
        .price { color: #1248af; font-weight: bold; margin-bottom: 10px; }
        .item button { width: 100%; }
        .order-list { list-style: none; padding: 0; margin: 0; }
        .order-item { display: flex; justify-content: space-between; gap: 12px; padding: 12px 0; border-bottom: 1px solid #edf0f4; }
        .qty-box { display: flex; align-items: center; gap: 8px; }
        .qty-box button { padding: 6px 10px; }
        .totals { margin-top: 18px; border-top: 1px solid #edf0f4; padding-top: 14px; }
        .line { display: flex; justify-content: space-between; padding: 8px 0; }
        .grand { font-size: 22px; font-weight: 700; }
        .checkout { width: 100%; margin-top: 18px; padding: 14px; }
        @media (max-width: 980px) { .sidebar { width: 70px; } .logo { padding: 15px; justify-content: center; } .logo span, .nav-text { display: none; } .nav a { justify-content: center; padding: 15px 5px; } .logout button { text-align: center; } .content { margin-left: 70px; padding: 20px; } .topbar { align-items: flex-start; flex-direction: column; } .pos-layout { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo"><div class="logo-icon">◇</div><span>Camayo Magic<br>Touch</span></div>
        <nav class="nav">
            <a href="{{ route('admin.dashboard') }}"><span class="nav-icon">⌂</span><span class="nav-text">Dashboard</span></a>
            <a href="{{ route('products.index') }}"><span class="nav-icon">▣</span><span class="nav-text">Product</span></a>
            <a href="{{ route('reports.index') }}"><span class="nav-icon">▤</span><span class="nav-text">Report</span></a>
            <a href="{{ route('sales.index') }}" class="active"><span class="nav-icon">▥</span><span class="nav-text">Sale</span></a>
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.accounts.index') }}"><span class="nav-icon">♙</span><span class="nav-text">Accounts</span></a>
                <a href="{{ route('admin.accounts.archived') }}"><span class="nav-icon">▣</span><span class="nav-text">Archived Accounts</span></a>
            @endif
        </nav>
    </aside>

    <main class="content">
        <header class="topbar">
            <h1 class="page-title">Sale POS</h1>
            <div class="admin">
                <div class="admin-avatar">♟</div>
                <span>{{ auth()->user()->name ?? 'Cashier' }}</span>
                <span>⌄</span>
                <div class="admin-menu" id="adminMenu"><form method="POST" action="{{ route('logout') }}">@csrf<button type="submit">Logout</button></form></div>
            </div>
        </header>

        <div class="pos-layout">
            <section class="panel">
                <div class="search-wrap">
                    <input type="search" placeholder="Search item or SKU..." aria-label="Search item">
                    <button type="button">Search</button>
                </div>

                <div class="catalog">
                    <div class="item">
                        <div class="product-name">Premium Business Card</div>
                        <div class="price">₱ 299.00</div>
                        <button type="button">Add to Cart</button>
                    </div>
                    <div class="item">
                        <div class="product-name">5x7 Flyer Pack</div>
                        <div class="price">₱ 180.00</div>
                        <button type="button">Add to Cart</button>
                    </div>
                    <div class="item">
                        <div class="product-name">Tarpaulin 8x12</div>
                        <div class="price">₱ 540.00</div>
                        <button type="button">Add to Cart</button>
                    </div>
                    <div class="item">
                        <div class="product-name">Die Cut Sticker</div>
                        <div class="price">₱ 230.00</div>
                        <button type="button">Add to Cart</button>
                    </div>
                    <div class="item">
                        <div class="product-name">Poster Printing</div>
                        <div class="price">₱ 420.00</div>
                        <button type="button">Add to Cart</button>
                    </div>
                    <div class="item">
                        <div class="product-name">A3 Photo Print</div>
                        <div class="price">₱ 650.00</div>
                        <button type="button">Add to Cart</button>
                    </div>
                </div>
            </section>

            <aside class="panel">
                <h3>Current Order</h3>
                <ul class="order-list">
                    <li class="order-item">
                        <div>
                            <strong>Business Card</strong><br>
                            <small>₱ 299.00 each</small>
                        </div>
                        <div class="qty-box">
                            <button type="button">-</button>
                            <span>1</span>
                            <button type="button">+</button>
                        </div>
                    </li>
                    <li class="order-item">
                        <div>
                            <strong>Flyer Pack</strong><br>
                            <small>₱ 180.00 each</small>
                        </div>
                        <div class="qty-box">
                            <button type="button">-</button>
                            <span>2</span>
                            <button type="button">+</button>
                        </div>
                    </li>
                </ul>

                <div class="totals">
                    <div class="line"><span>Subtotal</span><strong>₱ 659.00</strong></div>
                    <div class="line"><span>Print Fee</span><strong>₱ 79.08</strong></div>
                    <div class="line"><span>Discount</span><strong>₱ 0.00</strong></div>
                    <div class="line grand"><span>Total</span><span>₱ 738.08</span></div>
                </div>

                <button type="button" class="checkout">Proceed to Payment</button>
            </aside>
        </div>
    </main>
    <script>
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
