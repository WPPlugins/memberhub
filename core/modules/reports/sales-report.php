<?php

defined( 'ABSPATH' ) || exit;

use Membership\Core\Models\Reports;
use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$summary    = Reports::membership_summary();
extract( $summary );

$paged      = isset( $_GET['sr_page'] ) ? max( 1, (int) $_GET['sr_page'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$per_page   = 20;
$result     = Reports::get_all_checkout_orders( $per_page, $paged );
$orders     = $result['orders'];
$total      = $result['total'];
$total_pages = $total > 0 ? (int) ceil( $total / $per_page ) : 1;

$wc_active = class_exists( 'WooCommerce' );

$status_classes = array(
	'completed'  => 'sr-status--green',
	'processing' => 'sr-status--green',
	'pending'    => 'sr-status--yellow',
	'on-hold'    => 'sr-status--yellow',
	'cancelled'  => 'sr-status--red',
	'failed'     => 'sr-status--red',
	'refunded'   => 'sr-status--grey',
);
?>

<!-- KPI summary cards -->
<div class="sr-kpi-grid">
	<div class="sr-kpi-card sr-kpi--blue">
		<div class="sr-kpi-body">
			<p class="sr-kpi-label"><?php esc_html_e( 'All-Time Revenue', 'memberhub' ); ?></p>
			<div class="sr-kpi-value"><?php echo Helper::kses( $total_sales ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</div>
		<div class="sr-kpi-icon">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
		</div>
	</div>
	<div class="sr-kpi-card sr-kpi--purple">
		<div class="sr-kpi-body">
			<p class="sr-kpi-label"><?php esc_html_e( 'Total Orders', 'memberhub' ); ?></p>
			<div class="sr-kpi-value"><?php echo esc_html( $orders_count ); ?></div>
		</div>
		<div class="sr-kpi-icon">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
		</div>
	</div>
	<div class="sr-kpi-card sr-kpi--red">
		<div class="sr-kpi-body">
			<p class="sr-kpi-label"><?php esc_html_e( 'Total Refunds', 'memberhub' ); ?></p>
			<div class="sr-kpi-value sr-kpi-value--red"><?php echo Helper::kses( $total_refunds ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</div>
		<div class="sr-kpi-icon">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/></svg>
		</div>
	</div>
	<div class="sr-kpi-card sr-kpi--green">
		<div class="sr-kpi-body">
			<p class="sr-kpi-label"><?php esc_html_e( 'Today\'s Orders', 'memberhub' ); ?></p>
			<div class="sr-kpi-value"><?php echo esc_html( $sales_report[0]['sales'] ?? 0 ); ?></div>
		</div>
		<div class="sr-kpi-icon">
			<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
		</div>
	</div>
</div>

<!-- Revenue summary -->
<h3 class="rp-section-label"><?php esc_html_e( 'Revenue Summary', 'memberhub' ); ?></h3>

<div class="sr-summary-grid">
	<div class="rp-table-card">
		<div class="rp-table-header">
			<div class="rp-table-header-icon">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
			</div>
			<span class="rp-table-header-title"><?php esc_html_e( 'Sales by Period', 'memberhub' ); ?></span>
		</div>
		<table class="rp-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Period', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Orders', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Revenue', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Refunds', 'memberhub' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				$period_badges = array(
					esc_html__( 'Today', 'memberhub' )      => 'rp-badge-today',
					esc_html__( 'This Month', 'memberhub' ) => 'rp-badge-month',
					esc_html__( 'This Year', 'memberhub' )  => 'rp-badge-year',
				);
				foreach ( $sales_report as $row ) :
					$badge = $period_badges[ $row['label'] ] ?? 'rp-badge-today';
				?>
				<tr>
					<td><span class="rp-badge <?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $row['label'] ); ?></span></td>
					<td><strong><?php echo esc_html( $row['sales'] ); ?></strong></td>
					<td><strong class="rp-money"><?php echo Helper::kses( $row['revenue'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong></td>
					<td><strong class="rp-money rp-money--refund"><?php echo Helper::kses( $row['refund'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong></td>
				</tr>
				<?php endforeach; ?>
				<tr class="sr-total-row">
					<td><strong><?php esc_html_e( 'All Time', 'memberhub' ); ?></strong></td>
					<td><strong><?php echo esc_html( $orders_count ); ?></strong></td>
					<td><strong class="rp-money"><?php echo Helper::kses( $total_sales ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong></td>
					<td><strong class="rp-money rp-money--refund"><?php echo Helper::kses( $total_refunds ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></strong></td>
				</tr>
			</tbody>
		</table>
	</div>
</div>

<!-- All checkout orders -->
<h3 class="rp-section-label">
	<?php esc_html_e( 'All Membership Checkouts', 'memberhub' ); ?>
	<?php if ( $total > 0 ) : ?>
	<span class="sr-count-badge"><?php echo esc_html( $total ); ?></span>
	<?php endif; ?>
</h3>

<?php if ( ! $wc_active ) : ?>
<div class="sr-notice">
	<?php esc_html_e( 'WooCommerce is required to display checkout orders.', 'memberhub' ); ?>
</div>
<?php elseif ( empty( $orders ) ) : ?>
<div class="sr-empty">
	<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
	<p><?php esc_html_e( 'No checkout orders found.', 'memberhub' ); ?></p>
</div>
<?php else : ?>

<div class="rp-table-card" style="overflow:visible">
	<table class="rp-table sr-checkout-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Order', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Member', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Plan', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Type', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Gateway', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Total', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Status', 'memberhub' ); ?></th>
				<th><?php esc_html_e( 'Date', 'memberhub' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $orders as $row ) :
				$order        = $row['order'];
				$status       = $order->get_status();
				$status_label = wc_get_order_status_name( $status );
				$status_class = $status_classes[ $status ] ?? 'sr-status--grey';
				$is_parent    = ( $row['relationship'] === 'parent_order' );
				$date_created = $order->get_date_created();
			?>
			<tr>
				<td>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders&action=edit&id=' . $order->get_id() ) ); ?>" class="sr-order-link">
						#<?php echo esc_html( $order->get_id() ); ?>
					</a>
				</td>
				<td>
					<div class="sr-member-cell">
						<span class="sr-member-name"><?php echo esc_html( $row['user_name'] ); ?></span>
						<span class="sr-member-email"><?php echo esc_html( $row['user_email'] ); ?></span>
					</div>
				</td>
				<td><?php echo esc_html( $row['plan_name'] ); ?></td>
				<td>
					<span class="sr-type-badge sr-type-badge--<?php echo $is_parent ? 'initial' : 'renewal'; ?>">
						<?php echo $is_parent ? esc_html__( 'Initial', 'memberhub' ) : esc_html__( 'Renewal', 'memberhub' ); ?>
					</span>
				</td>
				<td class="sr-gateway-col"><?php echo esc_html( $order->get_payment_method_title() ); ?></td>
				<td><strong class="rp-money"><?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></strong></td>
				<td><span class="sr-status <?php echo esc_attr( $status_class ); ?>"><?php echo esc_html( $status_label ); ?></span></td>
				<td class="sr-date">
					<?php echo $date_created ? esc_html( $date_created->date_i18n( get_option( 'date_format' ) ) ) : '—'; ?>
				</td>
			</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>

<?php if ( $total_pages > 1 ) : ?>
<div class="sr-pagination">
	<?php
	$base_url = remove_query_arg( 'sr_page' );
	for ( $i = 1; $i <= $total_pages; $i++ ) :
		$url     = add_query_arg( 'sr_page', $i, $base_url );
		$current = ( $i === $paged ) ? ' sr-page--current' : '';
	?>
	<a href="<?php echo esc_url( $url ); ?>" class="sr-page-btn<?php echo esc_attr( $current ); ?>"><?php echo esc_html( $i ); ?></a>
	<?php endfor; ?>
	<span class="sr-page-info">
		<?php
		$start = ( ( $paged - 1 ) * $per_page ) + 1;
		$end   = min( $paged * $per_page, $total );
		/* translators: 1: start, 2: end, 3: total */
		printf( esc_html__( '%1$s–%2$s of %3$s', 'memberhub' ), $start, $end, $total );
		?>
	</span>
</div>
<?php endif; ?>

<?php endif; ?>

<style>
/* ─── KPI Grid ─────────────────────────────────────────────────────── */
.sr-kpi-grid {
	display: grid;
	grid-template-columns: repeat(4, 1fr);
	gap: 12px;
	margin-bottom: 20px;
}
@media (max-width: 900px) { .sr-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 520px)  { .sr-kpi-grid { grid-template-columns: 1fr; } }

.sr-kpi-card {
	background: #fff;
	border: 1px solid #e8edf5;
	border-radius: 12px;
	padding: 14px 16px;
	display: flex;
	flex-direction: row;
	align-items: flex-start;
	justify-content: space-between;
	gap: 10px;
	position: relative;
	overflow: hidden;
	box-shadow: 0 1px 3px rgba(0,0,0,0.05);
	transition: box-shadow 0.18s ease, transform 0.14s ease;
}
.sr-kpi-card:hover {
	box-shadow: 0 6px 20px rgba(0,0,0,0.09);
	transform: translateY(-2px);
}


/* Label + value stack */
.sr-kpi-body {
	display: flex;
	flex-direction: column;
	gap: 4px;
	flex: 1;
	min-width: 0;
}

/* Icon box */
.sr-kpi-icon {
	width: 34px;
	height: 34px;
	border-radius: 8px;
	display: flex;
	align-items: center;
	justify-content: center;
	line-height: 0;
	flex-shrink: 0;
}
.sr-kpi--blue   .sr-kpi-icon { background: #eff6ff; color: #1a56db; }
.sr-kpi--purple .sr-kpi-icon { background: #f5f3ff; color: #7c3aed; }
.sr-kpi--red    .sr-kpi-icon { background: #fff1f2; color: #e11d48; }
.sr-kpi--green  .sr-kpi-icon { background: #f0fdf4; color: #16a34a; }

.sr-kpi-label {
	font-size: 11px;
	color: #6b7280;
	margin: 0;
	font-weight: 500;
	letter-spacing: 0.01em;
}
.sr-kpi-value {
	font-size: 22px;
	font-weight: 800;
	color: #0f172a;
	line-height: 1.15;
}
.sr-kpi-value--red { color: #e11d48; }

/* ─── Section label ────────────────────────────────────────────────── */
.rp-section-label {
	font-size: 10px;
	font-weight: 700;
	letter-spacing: 0.09em;
	text-transform: uppercase;
	color: #94a3b8;
	margin: 0 0 10px;
	display: flex;
	align-items: center;
	gap: 0;
}

/* ─── Summary grid: gateway + period side by side ──────────────────── */
.sr-summary-grid {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 12px;
	margin-bottom: 20px;
}
.sr-summary-grid > .rp-table-card:only-child {
	grid-column: 1 / -1;
}
@media (max-width: 768px) { .sr-summary-grid { grid-template-columns: 1fr; } }

/* ─── Table cards ──────────────────────────────────────────────────── */
.rp-table-card {
	background: #fff;
	border: 1px solid #e8edf5;
	border-radius: 12px;
	overflow: hidden;
	box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.rp-table-header {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 14px;
	border-bottom: 1px solid #f1f5f9;
	background: #fafbfd;
}
.rp-table-header-icon {
	width: 26px;
	height: 26px;
	border-radius: 6px;
	background: #eff6ff;
	color: #1a56db;
	display: flex;
	align-items: center;
	justify-content: center;
	flex-shrink: 0;
	line-height: 0;
}
.rp-table-header-title {
	font-size: 12px;
	font-weight: 700;
	color: #1e293b;
	flex: 1;
}

.rp-table {
	width: 100%;
	border-collapse: collapse;
}
.rp-table thead th {
	font-size: 10px;
	font-weight: 700;
	letter-spacing: 0.07em;
	text-transform: uppercase;
	color: #94a3b8;
	background: #f8fafc;
	padding: 8px 14px;
	text-align: left;
	border-bottom: 1px solid #f1f5f9;
	white-space: nowrap;
}
.rp-table tbody tr { transition: background 0.1s; }
.rp-table tbody tr:hover { background: #f8fafc; }
.rp-table tbody td {
	padding: 9px 14px;
	font-size: 13px;
	color: #374151;
	border-bottom: 1px solid #f1f5f9;
	vertical-align: middle;
}
.rp-table tbody tr:last-child td { border-bottom: none; }

.rp-money { color: #16a34a; font-weight: 700; }
.rp-money--refund { color: #e11d48 !important; }

/* Period badges */
.rp-badge {
	display: inline-block;
	font-size: 11px;
	font-weight: 600;
	padding: 2px 8px;
	border-radius: 999px;
}
.rp-badge-today { background: #eff6ff; color: #1d4ed8; }
.rp-badge-month { background: #f5f3ff; color: #6d28d9; }
.rp-badge-year  { background: #f0fdf4; color: #15803d; }

/* All-time total row */
.sr-total-row td {
	background: #f8fafc;
	font-weight: 600;
	border-top: 2px solid #e2e8f0 !important;
}

/* ─── Checkout orders ──────────────────────────────────────────────── */
.sr-checkout-table th,
.sr-checkout-table td { white-space: nowrap; }
.sr-checkout-table td:nth-child(2) { white-space: normal; }

.sr-order-link {
	color: #2563eb;
	font-weight: 700;
	text-decoration: none;
	font-size: 13px;
}
.sr-order-link:hover { text-decoration: underline; }

.sr-member-cell { display: flex; flex-direction: column; gap: 1px; }
.sr-member-name { font-size: 12px; font-weight: 600; color: #111827; }
.sr-member-email { font-size: 11px; color: #9ca3af; }

.sr-type-badge {
	display: inline-block;
	font-size: 11px;
	font-weight: 600;
	padding: 2px 8px;
	border-radius: 999px;
}
.sr-type-badge--initial { background: #eff6ff; color: #1d4ed8; }
.sr-type-badge--renewal { background: #f0fdf4; color: #15803d; }

.sr-status {
	display: inline-block;
	font-size: 11px;
	font-weight: 600;
	padding: 2px 8px;
	border-radius: 999px;
}
.sr-status--green  { background: #dcfce7; color: #15803d; }
.sr-status--yellow { background: #fef9c3; color: #854d0e; }
.sr-status--red    { background: #fee2e2; color: #dc2626; }
.sr-status--grey   { background: #f3f4f6; color: #6b7280; }

.sr-date, .sr-gateway-col { color: #9ca3af; font-size: 12px; }

/* ─── Gateway badge ────────────────────────────────────────────────── */
.sr-gateway-active {
	display: inline-block;
	font-size: 10px;
	font-weight: 600;
	background: #eff6ff;
	color: #1d4ed8;
	border-radius: 999px;
	padding: 2px 8px;
}
.sr-gw-name {
	display: inline-flex;
	align-items: center;
	gap: 6px;
	font-weight: 600;
	color: #374151;
}

/* ─── Misc ─────────────────────────────────────────────────────────── */
.sr-count-badge {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	background: #e0e7ff;
	color: #3730a3;
	font-size: 10px;
	font-weight: 700;
	border-radius: 999px;
	padding: 1px 8px;
	margin-left: 6px;
	vertical-align: middle;
}
.sr-empty, .sr-notice {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 8px;
	padding: 36px 24px;
	background: #fff;
	border: 1px solid #e8edf5;
	border-radius: 12px;
	color: #94a3b8;
	font-size: 13px;
	text-align: center;
}

/* ─── Pagination ───────────────────────────────────────────────────── */
.sr-pagination {
	display: flex;
	align-items: center;
	gap: 5px;
	margin-top: 12px;
	flex-wrap: wrap;
}
.sr-page-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	width: 30px;
	height: 30px;
	border-radius: 7px;
	border: 1px solid #e2e8f0;
	background: #fff;
	font-size: 12px;
	color: #374151;
	text-decoration: none;
	font-weight: 500;
	transition: background 0.1s, border-color 0.1s;
}
.sr-page-btn:hover { background: #f3f4f6; border-color: #cbd5e1; }
.sr-page-btn.sr-page--current { background: #1d4ed8; color: #fff; border-color: #1d4ed8; }
.sr-page-info { font-size: 11px; color: #94a3b8; margin-left: 4px; }
</style>
