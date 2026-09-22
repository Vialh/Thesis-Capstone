<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>
    <style>
        .topbar-actions {
    display: flex;
    align-items: center;
    gap: 15px;
}

.pdf-button {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 18px;
    background: #dc2626;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.pdf-button:hover {
    background: #b91c1c;
}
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
        .panel { background: white; border: 1px solid #e4e8ef; border-radius: 12px; padding: 24px; }
        .grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-bottom: 22px; }
        .stat-card { background: #ffffff; border: 1px solid #e4e8ef; border-radius: 12px; padding: 18px; }
        .stat-label { color: #6b7280; font-size: 13px; }
        .stat-value { font-size: 28px; font-weight: 700; margin-top: 8px; }
        .chart-box { height: 270px; background: linear-gradient(180deg, #f8fbff, #eef5ff); border: 1px solid #dfe7f7; border-radius: 16px; position: relative; overflow: hidden; }
        .bars { position: absolute; left: 24px; right: 24px; bottom: 20px; display: flex; align-items: end; justify-content: space-between; height: 180px; gap: 18px; }
        .bar { flex: 1; background: linear-gradient(180deg, #4f8df7, #1d4ed8); border-radius: 10px 10px 0 0; }
        .table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { padding: 14px 12px; border-bottom: 1px solid #edf0f4; text-align: left; font-size: 14px; }
        th { color: #5f6c80; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
        .tag { display: inline-block; background: #ecfdf5; color: #166534; border-radius: 999px; padding: 6px 10px; font-size: 12px; font-weight: bold; }
        @media (max-width: 800px) { .sidebar { width: 70px; } .logo { padding: 15px; justify-content: center; } .logo span, .nav-text { display: none; } .nav a { justify-content: center; padding: 15px 5px; } .logout button { text-align: center; } .content { margin-left: 70px; padding: 20px; } .topbar { align-items: flex-start; flex-direction: column; } .grid { grid-template-columns: 1fr; } .panel { padding: 16px; overflow-x: auto; } .table { min-width: 700px; } }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="logo"><div class="logo-icon">◇</div><span>Camayo Magic<br>Touch</span></div>
        <nav class="nav">
            <a href="{{ route('admin.dashboard') }}"><span class="nav-icon">⌂</span><span class="nav-text">Home</span></a>
            <a href="{{ route('products.index') }}"><span class="nav-icon">▤</span><span class="nav-text">Products</span></a>
            <a href="{{ route('reports.index') }}" class="active"><span class="nav-icon">▦</span><span class="nav-text">Reports</span></a>
            <a href="{{ route('sales.index') }}"><span class="nav-icon">₱</span><span class="nav-text">Sales</span></a>
            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.accounts.index') }}"><span class="nav-icon">♙</span><span class="nav-text">Accounts</span></a>
                <a href="{{ route('admin.accounts.archived') }}"><span class="nav-icon">▣</span><span class="nav-text">Archived Accounts</span></a>
            @endif
        </nav>
    </aside>

    <main class="content">
        <header class="topbar">
    <h1 class="page-title">Sales Report</h1>

    <div class="topbar-actions">

        <button type="button" class="pdf-button">
            📄 Generate PDF
        </button>

        <div class="admin">
            <div class="admin-avatar">♟</div>
            <span>{{ auth()->user()->name ?? 'Admin' }}</span>
            <span>⌄</span>

            <div class="admin-menu" id="adminMenu">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            </div>
        </div>

    </div>
</header>

        <div class="grid">
            <div class="stat-card">
                <div class="stat-label">Total Revenue</div>
                <div class="stat-value">₱ 48,240</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Orders</div>
                <div class="stat-value">342</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Avg. Order</div>
                <div class="stat-value">₱ 141</div>
            </div>
        </div>

        <div class="panel">
            <div class="chart-box">
                <div class="bars" aria-label="weekly print orders chart">
                    <div class="bar" style="height: 52%"></div>
                    <div class="bar" style="height: 68%"></div>
                    <div class="bar" style="height: 58%"></div>
                    <div class="bar" style="height: 80%"></div>
                    <div class="bar" style="height: 70%"></div>
                    <div class="bar" style="height: 92%"></div>
                    <div class="bar" style="height: 86%"></div>
                </div>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Service</th>
                        <th>Orders</th>
                        <th>Revenue</th>
                        <th>Trend</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>Business Cards</td>
                        <td>120</td>
                        <td>₱ 35,880</td>
                        <td><span class="tag">+18.2%</span></td>
                    </tr>
                    <tr>
                        <td>Tarpaulin</td>
                        <td>86</td>
                        <td>₱ 15,480</td>
                        <td><span class="tag">+9.4%</span></td>
                    </tr>
                    <tr>
                        <td>Flyers</td>
                        <td>62</td>
                        <td>₱ 14,260</td>
                        <td><span class="tag">+6.1%</span></td>
                    </tr>
                    <tr>
                        <td>Stickers</td>
                        <td>41</td>
                        <td>₱ 22,180</td>
                        <td><span class="tag">+12.8%</span></td>
                    </tr>
                </tbody>
            </table>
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
