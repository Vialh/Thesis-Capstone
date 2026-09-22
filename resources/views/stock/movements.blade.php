<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Stock Movement History</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            padding: 30px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        h1 {
            margin-bottom: 20px;
        }

        .actions {
            margin-bottom: 20px;
        }

        .btn {
            display: inline-block;
            padding: 10px 16px;
            text-decoration: none;
            border-radius: 6px;
            color: white;
            background: #333;
            margin-right: 8px;
        }

        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #f1f1f1;
        }

        .stock-in {
            color: green;
            font-weight: bold;
        }

        .stock-out {
            color: red;
            font-weight: bold;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #777;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Stock Movement History</h1>

    <div class="actions">
        <a href="{{ route('stock.in') }}" class="btn">
            Stock In
        </a>

        <a href="{{ route('stock.out') }}" class="btn">
            Stock Out
        </a>
    </div>

    <div class="table-container">

        <table>

            <thead>
                <tr>
                    <th>Product</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Remarks</th>
                    <th>Date</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($movements as $movement)

                    <tr>

                        <td>
                            {{ $movement->product->name ?? 'Unknown Product' }}
                        </td>

                        <td>
                            @if ($movement->type === 'in')

                                <span class="stock-in">
                                    STOCK IN
                                </span>

                            @else

                                <span class="stock-out">
                                    STOCK OUT
                                </span>

                            @endif
                        </td>

                        <td>
                            {{ $movement->quantity }}
                        </td>

                        <td>
                            {{ $movement->remarks ?? '-' }}
                        </td>

                        <td>
                            {{ $movement->created_at->format('M d, Y h:i A') }}
                        </td>

                    </tr>

                @empty

                    <tr>
                        <td colspan="5" class="empty">
                            No stock movements found.
                        </td>
                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

</div>

</body>
</html>