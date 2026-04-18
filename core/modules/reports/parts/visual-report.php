<?php defined( 'ABSPATH' ) || exit; ?>

<h3 class="rp-section-label"><?php esc_html_e( 'Visual Report', 'memberhub' ); ?></h3>

<div class="rp-charts-grid">

	<div class="rp-chart-card">
		<div class="rp-table-header">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="9" stroke="#3263f8" stroke-width="1.8"/><path d="M12 3a9 9 0 0 1 9 9H12V3z" fill="#3263f8" opacity=".2"/></svg>
			<span><?php esc_html_e( 'Active Membership Per Level', 'memberhub' ); ?></span>
		</div>
		<div class="rp-chart-body rp-chart-doughnut">
			<canvas id="doughnut_chart"></canvas>
		</div>
		<div id="doughnut_legend" class="rp-legend"></div>
	</div>

	<div class="rp-chart-card">
		<div class="rp-table-header">
			<svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M3 17l4-6 4 3 4-7 4 5" stroke="#3263f8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="M3 21h18" stroke="#3263f8" stroke-width="1.8" stroke-linecap="round"/></svg>
			<span><?php esc_html_e( 'Revenues and Refunds', 'memberhub' ); ?></span>
		</div>
		<div class="rp-chart-body">
			<canvas id="line_chart"></canvas>
		</div>
		<div id="line_legend" class="rp-legend"></div>
	</div>

</div>

<script>
(function ($) {
	$(document).ready(function () {

		const font = { family: '-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif', size: 11 };

		const tooltip = {
			backgroundColor: '#1e293b',
			titleColor: '#f8fafc',
			bodyColor: '#cbd5e1',
			cornerRadius: 8,
			padding: 10,
			displayColors: true,
			boxWidth: 10,
			boxHeight: 10,
		};

		/* ---- Bar + Line ---- */
		new Chart($('#line_chart'), {
			data: {
				labels: <?php echo wp_json_encode( $bar_lines['month'] ); ?>,
				datasets: [
					{
						type: 'bar',
						label: '<?php esc_html_e( 'Revenue', 'memberhub' ); ?>',
						data: <?php echo wp_json_encode( $bar_lines['revenue'] ); ?>,
						backgroundColor: 'rgba(37,99,235,0.15)',
						borderColor: '#2563eb',
						borderWidth: 2,
						borderRadius: 5,
						borderSkipped: false,
					},
					{
						type: 'line',
						label: '<?php esc_html_e( 'Refund', 'memberhub' ); ?>',
						data: <?php echo wp_json_encode( $bar_lines['refund'] ); ?>,
						borderColor: '#e11d48',
						backgroundColor: 'rgba(225,29,72,0.07)',
						borderWidth: 2,
						pointBackgroundColor: '#e11d48',
						pointBorderColor: '#fff',
						pointBorderWidth: 2,
						pointRadius: 4,
						tension: 0.4,
						fill: true,
					}
				]
			},
			options: {
				responsive: true,
				maintainAspectRatio: true,
				aspectRatio: 2.6,
				plugins: {
					legend: { display: false },
					tooltip,
				},
				scales: {
					x: {
						grid: { color: '#f1f5f9', drawBorder: false },
						ticks: { font, color: '#94a3b8' }
					},
					y: {
						grid: { color: '#f1f5f9', drawBorder: false },
						ticks: { font, color: '#94a3b8' },
						beginAtZero: true
					}
				}
			}
		});

		/* Custom HTML legend — bar/line */
		(function() {
			const items = [
				{ label: '<?php esc_html_e( 'Revenue', 'memberhub' ); ?>', color: '#2563eb' },
				{ label: '<?php esc_html_e( 'Refund', 'memberhub' ); ?>',  color: '#e11d48' },
			];
			const html = items.map(function(item) {
				return '<span class="rp-legend-chip"><span class="rp-legend-dot" style="background:' + item.color + '"></span>' + item.label + '</span>';
			}).join('');
			document.getElementById('line_legend').innerHTML = html;
		})();

		/* ---- Doughnut ---- */
		const doughnutLabels = <?php echo wp_json_encode( $members_per_level['level'] ); ?>;
		const doughnutData   = <?php echo wp_json_encode( $members_per_level['active_members'] ); ?>;

		const bgColors = ['#2563eb','#059669','#7c3aed','#f59e0b','#e11d48','#0ea5e9','#10b981','#f97316'];

		new Chart(document.getElementById('doughnut_chart'), {
			type: 'doughnut',
			data: {
				labels: doughnutLabels,
				datasets: [{
					data: doughnutData,
					backgroundColor: bgColors,
					borderWidth: 3,
					borderColor: '#fff',
					hoverOffset: 8,
				}]
			},
			options: {
				responsive: true,
				maintainAspectRatio: true,
				aspectRatio: 1.5,
				cutout: '65%',
				plugins: {
					legend: { display: false },
					tooltip: {
						...tooltip,
						callbacks: {
							label: function(ctx) {
								return '  ' + ctx.label + ': ' + ctx.parsed;
							}
						}
					}
				}
			}
		});

		/* Custom HTML legend — doughnut */
		(function() {
			const html = doughnutLabels.map(function(label, i) {
				const color = bgColors[i] || '#ccc';
				const short = label.length > 22 ? label.substring(0, 20) + '…' : label;
				return '<span class="rp-legend-chip"><span class="rp-legend-dot" style="background:' + color + '"></span>' + short + '</span>';
			}).join('');
			document.getElementById('doughnut_legend').innerHTML = html;
		})();

	});
})(jQuery);
</script>
