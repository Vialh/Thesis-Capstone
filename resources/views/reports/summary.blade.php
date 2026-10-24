<div class="report-summary">
    @foreach([
        ($filters['inventory'] === 'products' ? 'Total Products' : 'Total Raw Materials') => $summary['total'],
        ($filters['inventory'] === 'products' ? 'Available Products' : 'Units of Measure') => $summary['quantity'],
        ($filters['inventory'] === 'products' ? 'Materials Low' : 'Low-Stock Items') => $summary['low'],
        ($filters['inventory'] === 'products' ? 'Unavailable Products' : 'Out-of-Stock Items') => $summary['out'],
    ] as $label => $value)
        <div class="panel report-metric"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>
    @endforeach
</div>
