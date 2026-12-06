<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<section class="zaxms-usage" data-zaxms-usage data-scope="<?php echo $admin ? 'admin' : 'user'; ?>" aria-label="Session time analytics">
	<header class="zaxms-usage-header">
		<div><p class="zaxms-usage-eyebrow">TIME, WELL SPENT</p><h2>Usage analytics</h2><p><?php echo $admin ? 'Browser and Android session time across your members.' : 'Your browser and Android session time, in one place.'; ?></p></div>
		<div class="zaxms-usage-tools"><div class="zaxms-usage-period" role="group" aria-label="Usage period"><button type="button" data-usage-days="7" aria-pressed="true">7 days</button><button type="button" data-usage-days="30" aria-pressed="false">30 days</button></div><button class="zaxms-usage-refresh" type="button" data-usage-refresh aria-label="Refresh usage"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 7v5h-5M4 17v-5h5"/><path d="M6 7a7 7 0 0 1 12-1l2 6M18 17a7 7 0 0 1-12 1l-2-6"/></svg></button></div>
	</header>
	<p class="zaxms-usage-status" data-usage-status role="status" aria-live="polite">Loading session time…</p>
	<div data-usage-content hidden>
		<div class="zaxms-usage-metrics"><article><span>Total session time</span><strong data-usage-total>—</strong><small data-usage-count>—</small></article><article><span><i class="is-browser"></i> Browsers</span><strong data-usage-browser>—</strong><small>Desktop, mobile & tablet browsers</small></article><article><span><i class="is-phone"></i> Android phones</span><strong data-usage-phone>—</strong><small>Cloud-phone sessions</small></article></div>
		<div class="zaxms-usage-chart-heading"><h3>Daily activity</h3><span data-usage-range></span></div>
		<div class="zaxms-usage-chart-scroll"><div class="zaxms-usage-chart"><div class="zaxms-usage-axis" data-usage-axis aria-hidden="true"></div><div class="zaxms-usage-bars" data-usage-bars aria-label="Daily browser and Android time"></div></div></div>
		<p class="zaxms-usage-selection" data-usage-selection>Select a day to see its breakdown.</p>
		<p class="zaxms-usage-quality" data-usage-quality></p>
		<div class="zaxms-usage-chart-heading"><h3>Time by device</h3><span data-usage-device-count></span></div>
		<div class="zaxms-usage-devices" data-usage-devices></div>
		<details class="zaxms-usage-data"><summary>View daily time table</summary><div><table><caption class="zaxms-usage-sr">Daily session time in UTC</caption><thead><tr><th scope="col">Day (UTC)</th><th scope="col">Browsers</th><th scope="col">Android</th><th scope="col">Total</th></tr></thead><tbody data-usage-table></tbody></table></div></details>
		<footer class="zaxms-usage-footer">Session time is not a billing invoice or a measure of active screen attention. Parallel devices add to the total. <span data-usage-updated></span></footer>
	</div>
</section>