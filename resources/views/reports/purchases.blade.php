<section class="panel report-section">
    <h2>Purchases &amp; Estimated Gross Profit</h2>

    <div class="report-financial-grid">
        <div><span>Recorded restocking purchases</span><strong>₱ {{ number_format($financial['purchases'], 2) }}</strong></div>
        <div><span>Sales after discounts</span><strong>₱ {{ number_format($financial['sales'], 2) }}</strong></div>
        <div><span>Materials used in costed sales</span><strong>₱ {{ number_format($financial['material_cost'], 2) }}</strong></div>
        <div><span>Estimated gross {{ $financial['gross_profit'] < 0 ? 'loss' : 'profit' }} (costed sales)</span><strong>{{ $financial['costed_count'] ? '₱ '.number_format($financial['gross_profit'], 2) : '₱ 0.00' }}</strong></div>
    </div>

    @if($financial['uncosted_count'])<p class="report-cost-warning">{{ number_format($financial['uncosted_count']) }} sale line(s) have no saved material cost and are excluded from estimated gross profit. This includes older sales and products without linked raw materials.</p>@endif
</section>
