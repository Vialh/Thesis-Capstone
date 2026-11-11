<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Stock Movement &amp; Sales Report — Camayo Magic Touch</title><link rel="stylesheet" href="{{ asset('css/reports.css') }}"></head>
<body class="report-print">
    <div class="print-actions"><button type="button" onclick="window.print()">Print / Save PDF</button><p>Choose “Save as PDF” in the print window. All matching movements are included.</p></div>
    <header><h1>Camayo Magic Touch</h1><h2>Stock Movement &amp; Sales Report · {{ $filters['inventory'] === 'products' ? 'Products' : 'Raw Materials' }}</h2><p>Generated {{ now()->format('M d, Y h:i A') }}</p><p>Movements: {{ $filters['movement'] === 'all' ? 'All' : 'Stock '.$filters['movement'] }} · From: {{ $filters['from'] ?: 'Any date' }} · To: {{ $filters['to'] ?: 'Any date' }}</p><p>Reseller discount: {{ ['all' => 'All Sales', 'regular' => 'Without Reseller Discount', 'reseller' => 'With Reseller Discount'][$filters['customer_type']] }}</p></header>
    @include('reports.tables')
    @include('reports.sales')
    @include('reports.purchases')
    @include('reports.restocking')
</body></html>
