<div class="report-summary">
    @foreach([
        ($filters['inventory'] === 'products' ? 'Total Products' : 'Total Raw Materials') => $summary['total'],
        ($filters['inventory'] === 'products' ? 'Available Print Units' : 'Units of Measure') => $summary['quantity'],
        'Low-Stock Items' => $summary['low'],
        'Out-of-Stock Items' => $summary['out'],
    ] as $label => $value)
        <div class="panel report-metric"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>
    @endforeach
</div>
