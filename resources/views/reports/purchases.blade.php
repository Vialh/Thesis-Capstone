<section class="panel report-section">
    <h2>Purchases &amp; Estimated Gross Profit</h2>
    <p class="report-note">Uses Date From and Date To (Philippine time), across all products and materials. Reseller discount filters sales and gross profit; restocking purchases use dates only. Inventory status and movement type do not filter these figures.</p>
    <div class="report-financial-grid">
        <div><span>Recorded restocking purchases</span><strong>₱ {{ number_format($financial['purchases'], 2) }}</strong></div>
        <div><span>Sales after discounts</span><strong>₱ {{ number_format($financial['sales'], 2) }}</strong></div>
        <div><span>Materials used in costed sales</span><strong>₱ {{ number_format($financial['material_cost'], 2) }}</strong></div>
        <div><span>Estimated gross {{ $financial['gross_profit'] < 0 ? 'loss' : 'profit' }} (costed sales)</span><strong>{{ $financial['costed_count'] ? '₱ '.number_format($financial['gross_profit'], 2) : '₱ 0.00' }}</strong></div>
    </div>
    <p class="report-note">Gross profit uses ₱ {{ number_format($financial['costed_sales'], 2) }} in sales with saved material costs. It excludes wages, electricity, rent, and other expenses, so it is not net profit. Purchased materials still in stock are not deducted as materials used.</p>
    @if($financial['uncosted_count'])<p class="report-cost-warning">{{ number_format($financial['uncosted_count']) }} sale line(s) have no saved material cost and are excluded from estimated gross profit. This includes older sales and products without linked raw materials.</p>@endif
</section>
