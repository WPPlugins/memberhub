<?php
/**
 * Subscription plans list template.
 * Override: {theme}/memberhub/subscription-page.php
 *
 * @var int $columns
 */
defined( 'ABSPATH' ) || exit;

use Membership\Core\Models\Plans as PlansModel;
use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$columns   = isset( $columns ) ? absint( $columns ) : 3;
$per_page  = 6;
$plan_slug = isset( $plan_slug ) ? sanitize_title( $plan_slug ) : '';
$plans     = PlansModel::get_all_plans( -1, false );

// Payment gateway detection.
$_mh_settings       = Helper::get_settings();
$_mh_gateway        = $_mh_settings['payment_gateway'] ?? 'woocommerce';
$_mh_use_modal      = in_array( $_mh_gateway, array( 'stripe', 'paypal' ), true );
$_mh_stripe_pub_key = '';
if ( $_mh_gateway === 'stripe' ) {
	$_mh_test_mode      = ( $_mh_settings['stripe_test_mode'] ?? 'no' ) === 'yes';
	$_mh_stripe_pub_key = $_mh_test_mode ? ( $_mh_settings['stripe_test_publishable_key'] ?? '' ) : ( $_mh_settings['stripe_publishable_key'] ?? '' );
}

if ( empty( $plans ) ) { echo '<p class="mh-no-plans">' . esc_html__( 'No subscriptions found.', 'memberhub' ) . '</p>'; return; }

// Single-plan permalink (e.g. /new-plan-2) — narrow the grid down to the one
// matching plan. The listing page ($_mh_settings['membership_page']) is the
// full grid; this same template renders just one card when a slug is passed in.
$mhp_listing_url = ! empty( $_mh_settings['membership_page'] ) ? get_permalink( $_mh_settings['membership_page'] ) : '';
if ( $plan_slug !== '' ) {
	$plans = array_values( array_filter( $plans, function( $p ) use ( $plan_slug ) {
		$slug = ! empty( $p['plan_slug'] ) ? $p['plan_slug'] : (string) $p['ID'];
		return $slug === $plan_slug;
	} ) );
	if ( empty( $plans ) ) { echo '<p class="mh-no-plans">' . esc_html__( 'No subscriptions found.', 'memberhub' ) . '</p>'; return; }
}

$all_cats = get_option( 'mh_plan_categories', array() );
$cat_map  = array();
foreach ( $all_cats as $c ) {
	if ( is_array( $c ) && ! empty( $c['id'] ) ) {
		$cat_map[ $c['id'] ] = $c['name'];
	}
}

$used_cats = array();
foreach ( $plans as $plan ) {
	$cid = ! empty( $plan['plan_category'] ) ? $plan['plan_category'] : '';
	if ( $cid && isset( $cat_map[ $cid ] ) && ! isset( $used_cats[ $cid ] ) ) {
		$used_cats[ $cid ] = $cat_map[ $cid ];
	}
}

$palette = array(
	'#6366f1','#1a56db','#16a34a','#ea580c','#d97706','#0891b2',
	'#7c3aed','#be185d','#0369a1','#15803d','#b45309','#0f766e',
);

$check_svg = '<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none"><path d="M20 6L9 17l-5-5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
?>
<style>
.mhp-wrap { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #111827; padding-top: 32px; }
.mhp-wrap *, .mhp-wrap *::before, .mhp-wrap *::after { box-sizing: border-box; }
.entry-title, .page-title, h1.page-header { display: none !important; }

.mhp-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 20px; }
.mhp-head--single { max-width: 460px; }
.mhp-head__title { font-size: 24px; font-weight: 700; color: #111827; margin: 0 0 4px; }
.mhp-head__sub { font-size: 14px; color: #6b7280; margin: 0; }

.mhp-toolbar {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 12px;
	margin-bottom: 20px;
	flex-wrap: wrap;
}
.mhp-tabs { display: flex; gap: 6px; flex-wrap: wrap; }
.mhp-tab {
	padding: 7px 16px;
	border-radius: 8px;
	border: 1px solid #e5e7eb;
	background: #fff;
	color: #6b7280;
	font-size: 13px;
	font-weight: 500;
	cursor: pointer;
	transition: all .14s;
	line-height: 1;
}
.mhp-tab:hover { border-color: #1a56db !important; color: #1a56db !important; background: #eff6ff !important; }
.mhp-tab--active { background: #1a56db !important; border-color: #1a56db !important; color: #fff !important; }

.mhp-toolbar-right { display: flex; align-items: center; gap: 12px; }
.mhp-count { font-size: 12.5px; color: #9ca3af; white-space: nowrap; }
.mhp-search-wrap {
	display: flex;
	align-items: center;
	gap: 6px;
	border: 1px solid #e5e7eb;
	border-radius: 8px;
	background: #fff;
	padding: 0 10px;
	height: 34px;
	transition: border-color .15s;
}
.mhp-search-wrap:focus-within { border-color: #1a56db; }
.mhp-search-icon { flex-shrink: 0; color: #9ca3af; line-height: 0; display: flex; }
.mhp-search {
	border: none !important; outline: none !important; box-shadow: none !important;
	background: transparent !important; padding: 0 !important; margin: 0 !important;
	height: 100%; font-size: 13px; color: #374151; width: 170px; min-width: 0;
}

/* Grid */
.mhp-grid {
	display: grid;
	grid-template-columns: repeat(var(--mhp-cols, 3), 1fr);
	gap: 18px;
	align-items: stretch;
}
@media (max-width: 900px) { .mhp-grid { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 560px) { .mhp-grid { grid-template-columns: 1fr; } }

/* Single-plan detail page (/{slug}) — one prominent card instead of a grid cell */
.mhp-grid--single { grid-template-columns: minmax(0, 460px); justify-content: start; }

/* Card */
.mhp-card {
	background: #fff;
	border: 1.5px solid #e5e7eb;
	border-radius: 14px;
	padding: 22px 22px 18px;
	display: flex;
	flex-direction: column;
	position: relative;
	transition: box-shadow .18s, transform .18s;
}
.mhp-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,.06); transform: translateY(-1px); }
.mhp-card--highlight { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.25); }
.mhp-card--single { padding: 36px 36px 30px; box-shadow: 0 8px 24px rgba(17,24,39,.06); }
.mhp-card--single:hover { transform: none; }
.mhp-card--single .mhp-card__name { font-size: 24px; }
.mhp-card--single .mhp-amount { font-size: 38px; }
.mhp-card--single .mhp-desc { font-size: 14px; }
.mhp-back { flex-shrink: 0; display: inline-flex; align-items: center; padding: 8px 14px; border: 1px solid #e5e7eb; border-radius: 8px; background: #fff; font-size: 13px; font-weight: 500; color: #1a56db; text-decoration: none; white-space: nowrap; transition: background .12s, border-color .12s; }
.mhp-back:hover { background: #f8faff; border-color: #c7d7fe; text-decoration: none; }
/* Badge */
.mhp-badge {
	position: absolute;
	top: -1px;
	right: 20px;
	font-size: 10px;
	font-weight: 700;
	padding: 3px 10px;
	border-radius: 0 0 8px 8px;
	letter-spacing: .4px;
	text-transform: uppercase;
	background: #1a56db;
	color: #fff;
}

/* Card top */
.mhp-card__top { display: flex; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
.mhp-card__info { flex: 1; min-width: 0; }
.mhp-card__name { font-size: 16px; font-weight: 700; color: #111827; margin: 0 0 4px; line-height: 1.2; }
.mhp-card__cat { font-size: 11px; color: #9ca3af; font-weight: 500; }

/* Price */
.mhp-price-row { display: flex; align-items: baseline; gap: 4px; margin-bottom: 10px; }
.mhp-amount { font-size: 28px; font-weight: 800; color: #111827; line-height: 1; }
.mhp-period { font-size: 12px; color: #9ca3af; }
.mhp-free { font-size: 22px; font-weight: 800; color: #16a34a; }

/* Description */
.mhp-desc { font-size: 12.5px; color: #6b7280; line-height: 1.55; margin: 0 0 14px; }

/* Features */
.mhp-features { list-style: none; margin: 0 0 18px; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.mhp-feature { display: flex; align-items: flex-start; gap: 7px; font-size: 12.5px; color: #374151; line-height: 1.35; }
.mhp-fcheck { flex-shrink: 0; margin-top: 1px; line-height: 0; }

/* Divider */
.mhp-divider { border: none; border-top: 1px solid #f3f4f6; margin: 0 0 16px; }

/* Package selector */
.mhp-pkg-selector { display: flex; flex-direction: column; gap: 7px; margin: 0 0 14px; }
.mhp-pkg-option {
	display: flex; align-items: center; justify-content: space-between; gap: 8px;
	padding: 9px 12px; border: 1.5px solid #e5e7eb; border-radius: 9px;
	cursor: pointer; transition: border-color .13s, background .13s;
	font-size: 13px; color: #374151;
}
.mhp-pkg-option:hover { border-color: #1a56db; background: #eff6ff; }
.mhp-pkg-option--selected { border-color: #1a56db; background: #eff6ff; color: #1a56db; }
.mhp-pkg-option__name { display: flex; align-items: center; gap: 6px; font-weight: 600; }
.mhp-pkg-option__badge {
	font-size: 10px; font-weight: 700; padding: 1px 7px;
	border-radius: 999px; background: #fef9c3; color: #854d0e;
}
.mhp-pkg-option--selected .mhp-pkg-option__badge { background: #dbeafe; color: #1d4ed8; }
.mhp-pkg-option__price { font-weight: 700; white-space: nowrap; }
.mhp-inline-form { margin: 0; padding: 0; }

/* Footer */
.mhp-card__footer { margin-top: auto; display: flex; flex-direction: column; gap: 8px; }
.mhp-btn {
	display: block; width: 100%; text-align: center;
	padding: 9px 16px; border-radius: 9px;
	font-size: 13px; font-weight: 600; cursor: pointer;
	text-decoration: none !important;
	transition: all .14s;
	border: 1.5px solid #e5e7eb;
	background: #fff; color: #374151;
}
.mhp-btn:hover { border-color: #9ca3af; color: #111827; }
.mhp-btn--primary { background: #1a56db; border-color: #1a56db; color: #fff !important; }
.mhp-btn--primary:hover { background: #1648c7; border-color: #1648c7; }

/* Reg form — hide everything except submit button */
.mhp-reg-wrap { position: relative; }
.mhp-reg-wrap form > *:not([type="submit"]):not(button):not(input[type="submit"]) { display: none !important; }
.mhp-reg-wrap h3, .mhp-reg-wrap h4, .mhp-reg-wrap label,
.mhp-reg-wrap select, .mhp-reg-wrap .mh-field-group,
.mhp-reg-wrap .mh-select-wrap, .mhp-reg-wrap p { display: none !important; }
.mhp-reg-wrap .mh-reg-submit,
.mhp-reg-wrap input[type="submit"],
.mhp-reg-wrap button[type="submit"] {
	display: block !important; width: 100% !important;
	padding: 9px 16px !important; border-radius: 9px !important;
	font-size: 13px !important; font-weight: 600 !important;
	cursor: pointer !important; box-sizing: border-box !important;
	border: 1.5px solid #e5e7eb !important;
	background: #fff !important; color: #374151 !important;
	text-align: center !important; transition: all .14s !important;
	white-space: nowrap !important; line-height: 1.4 !important;
}
.mhp-reg-wrap .mh-reg-submit:hover,
.mhp-reg-wrap input[type="submit"]:hover,
.mhp-reg-wrap button[type="submit"]:hover { border-color: #9ca3af !important; color: #111827 !important; }
.mhp-reg-wrap--featured .mh-reg-submit,
.mhp-reg-wrap--featured input[type="submit"],
.mhp-reg-wrap--featured button[type="submit"],
.mhp-reg-wrap--primary .mh-reg-submit,
.mhp-reg-wrap--primary input[type="submit"],
.mhp-reg-wrap--primary button[type="submit"] {
	background: #1a56db !important; border-color: #1a56db !important; color: #fff !important;
}
.mhp-reg-wrap--featured .mh-reg-submit:hover,
.mhp-reg-wrap--featured input[type="submit"]:hover,
.mhp-reg-wrap--featured button[type="submit"]:hover,
.mhp-reg-wrap--primary .mh-reg-submit:hover,
.mhp-reg-wrap--primary input[type="submit"]:hover,
.mhp-reg-wrap--primary button[type="submit"]:hover {
	background: #1648c7 !important; border-color: #1648c7 !important; color: #fff !important;
}

/* Inline add-to-cart form */
.mhp-inline-form { margin: 0; padding: 0; }
.mhp-inline-form .mhp-btn { width: 100%; }

/* Empty */
.mhp-empty { text-align: center; padding: 60px 20px; color: #9ca3af; font-size: 14px; }

/* Pagination */
.mhp-pagination {
	display: flex; gap: 4px; justify-content: center;
	align-items: center; padding-top: 28px; flex-wrap: wrap;
}
.mhp-pgbtn {
	min-width: 34px; height: 34px; padding: 0 8px;
	border: 1px solid #e5e7eb; border-radius: 8px;
	background: #fff; color: #374151 !important; font-size: 13px;
	font-weight: 500; cursor: pointer; transition: all .12s;
	display: inline-flex; align-items: center; justify-content: center;
}
.mhp-pgbtn:hover { border-color: #9ca3af; background: #f9fafb; color: #111827 !important; }
.mhp-pgbtn--active { background: #1a56db !important; color: #fff !important; border-color: #1a56db !important; font-weight: 600; }
.mhp-pgbtn--prev,.mhp-pgbtn--next { color: #6b7280; }
</style>

<div class="mhp-wrap">

	<div class="mhp-head<?php echo $plan_slug !== '' ? ' mhp-head--single' : ''; ?>">
		<div class="mhp-head__text">
			<h2 class="mhp-head__title"><?php esc_html_e( 'Membership Plans', 'memberhub' ); ?></h2>
			<p class="mhp-head__sub"><?php esc_html_e( 'Choose the perfect plan that fits your needs and unlock premium benefits.', 'memberhub' ); ?></p>
		</div>
		<?php if ( $plan_slug !== '' ) : ?>
		<a href="<?php echo esc_url( $mhp_listing_url ? $mhp_listing_url : '#' ); ?>" id="mhp-back" class="mhp-back"><?php esc_html_e( '← Back to all plans', 'memberhub' ); ?></a>
		<?php else : ?>
		<a href="#" id="mhp-back" class="mhp-back" style="display:none"><?php esc_html_e( '← Back to all plans', 'memberhub' ); ?></a>
		<?php endif; ?>
	</div>

	<?php if ( function_exists( 'wc_print_notices' ) ) wc_print_notices(); ?>

	<?php if ( $plan_slug === '' ) : ?>
	<div class="mhp-toolbar" id="mhp-toolbar">
		<div class="mhp-tabs" id="mhp-tabs">
			<button class="mhp-tab mhp-tab--active" data-cat=""><?php esc_html_e( 'All Plans', 'memberhub' ); ?></button>
			<?php foreach ( $used_cats as $cid => $cname ) : ?>
			<button class="mhp-tab" data-cat="<?php echo esc_attr( $cid ); ?>"><?php echo esc_html( $cname ); ?></button>
			<?php endforeach; ?>
		</div>
		<div class="mhp-toolbar-right">
			<div class="mhp-search-wrap">
				<span class="mhp-search-icon">
					<svg xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
				</span>
				<input type="text" id="mhp-search" class="mhp-search" placeholder="<?php esc_attr_e( 'Search plans…', 'memberhub' ); ?>">
			</div>
			<span class="mhp-count" id="mhp-count"></span>
		</div>
	</div>
	<?php endif; ?>

	<div class="mhp-grid<?php echo $plan_slug !== '' ? ' mhp-grid--single' : ''; ?>" id="mhp-grid" style="--mhp-cols:<?php echo esc_attr( $columns ); ?>">
	<?php foreach ( $plans as $idx => $plan ) :
		if ( empty( $plan['plan_name'] ) ) continue;

		$pid      = ! empty( $plan['ID'] ) ? (int) $plan['ID'] : 0;
		$panchor  = ! empty( $plan['plan_slug'] ) ? $plan['plan_slug'] : $pid;
		$price    = '';
		if ( isset( $plan['subscription_price'] ) && $plan['subscription_price'] !== '' ) {
			$price = $plan['subscription_price'];
		} elseif ( ! empty( $plan['_subscription_price'] ) ) {
			$price = $plan['_subscription_price'];
		}
		$period   = ! empty( $plan['period'] ) ? $plan['period'] : ( ! empty( $plan['_subscription_period'] ) ? $plan['_subscription_period'] : '' );
		$interval = ! empty( $plan['_subscription_period_interval'] ) && (int) $plan['_subscription_period_interval'] > 1 ? (int) $plan['_subscription_period_interval'] . ' ' : '';
		$billing  = ! empty( $plan['billing_type'] ) ? $plan['billing_type'] : 'one_time';
		$desc     = ! empty( $plan['description'] ) ? $plan['description'] : '';
		$badge    = ! empty( $plan['plan_badge'] ) ? $plan['plan_badge'] : '';
		$cat_id   = ! empty( $plan['plan_category'] ) ? $plan['plan_category'] : '';
		$cat_name = ( $cat_id && isset( $cat_map[ $cat_id ] ) ) ? $cat_map[ $cat_id ] : '';
		$woo_pid  = ! empty( $plan['plan_product'] ) ? (int) $plan['plan_product'] : 0;
		$featured = ! empty( $badge );
		$color    = $palette[ $idx % count( $palette ) ];
		$initial  = strtoupper( mb_substr( $plan['plan_name'], 0, 1 ) );

		$features = array();
		if ( ! empty( $plan['plan_features'] ) ) {
			$dec = json_decode( $plan['plan_features'], true );
			if ( is_array( $dec ) ) $features = $dec;
		}

		$cart_url = '';
		if ( (float) $price > 0 && $woo_pid && function_exists( 'wc_get_cart_url' ) ) {
			$cart_url = esc_url( add_query_arg( 'add-to-cart', $woo_pid, wc_get_cart_url() ) );
		}

		$period_label = '';
		if ( $billing === 'recurring' && $period ) {
			$period_label = '/ ' . $interval . $period;
		} elseif ( $billing === 'one_time' && (float) $price > 0 ) {
			$period_label = esc_html__( 'one-time', 'memberhub' );
		}

		// Multi-level packages
		$multilevel  = ! empty( $plan['multilevel_enabled'] ) && $plan['multilevel_enabled'] === 'yes';
		$pkgs        = array();
		$pkg_min     = null;
		if ( $multilevel && ! empty( $plan['plan_packages'] ) ) {
			$decoded = json_decode( $plan['plan_packages'], true );
			if ( is_array( $decoded ) ) {
				foreach ( $decoded as $pkg ) {
					$pkg_price = isset( $pkg['price'] ) ? (float) $pkg['price'] : 0;
					if ( $pkg_price <= 0 ) continue;
					$pkgs[] = $pkg;
					if ( is_null( $pkg_min ) ) $pkg_min = $pkg_price;
				}
			}
		}
	?>
	<div class="mhp-card<?php echo $featured ? ' mhp-card--featured' : ''; ?><?php echo $plan_slug !== '' ? ' mhp-card--single' : ''; ?>"
		 id="mhp-plan-<?php echo esc_attr( $panchor ); ?>"
		 data-name="<?php echo esc_attr( strtolower( $plan['plan_name'] ) ); ?>"
		 data-cat="<?php echo esc_attr( $cat_id ); ?>">

		<?php if ( $badge ) : ?>
		<div class="mhp-badge"><?php echo esc_html( $badge ); ?></div>
		<?php endif; ?>

		<div class="mhp-card__top">
			<div class="mhp-card__info">
				<div class="mhp-card__name"><?php echo esc_html( $plan['plan_name'] ); ?></div>
				<?php if ( $cat_name ) : ?>
				<div class="mhp-card__cat"><?php echo esc_html( $cat_name ); ?></div>
				<?php endif; ?>
			</div>
		</div>

		<?php if ( $multilevel && ! empty( $pkgs ) ) : ?>
		<div class="mhp-pkg-selector" data-plan="<?php echo absint( $pid ); ?>">
			<?php $sym = Helper::currency_symbol(); ?>
			<?php foreach ( $pkgs as $pi => $pkg ) :
				$p_price = (float) $pkg['price'];
				$p_name  = ! empty( $pkg['name'] )  ? $pkg['name']  : esc_html__( 'Package', 'memberhub' );
				$p_badge = ! empty( $pkg['badge'] ) ? $pkg['badge'] : '';
			?>
			<label class="mhp-pkg-option<?php echo $pi === 0 ? ' mhp-pkg-option--selected' : ''; ?>">
				<input type="radio" name="mhp_pkg_<?php echo absint( $pid ); ?>" value="<?php echo esc_attr( $p_price ); ?>"<?php echo $pi === 0 ? ' checked' : ''; ?> class="mhp-pkg-radio" hidden>
				<span class="mhp-pkg-option__name">
					<?php echo esc_html( $p_name ); ?>
					<?php if ( $p_badge ) : ?>
					<span class="mhp-pkg-option__badge"><?php echo esc_html( $p_badge ); ?></span>
					<?php endif; ?>
				</span>
				<span class="mhp-pkg-option__price"><?php echo esc_html( $sym . number_format( $p_price, 2 ) ); ?></span>
			</label>
			<?php endforeach; ?>
		</div>
		<?php else : ?>
		<div class="mhp-price-row">
			<?php if ( $price !== '' && (float) $price > 0 ) : ?>
			<span class="mhp-amount"><?php echo esc_html( Helper::currency_symbol() . number_format( (float) $price, 2 ) ); ?></span>
			<?php if ( $period_label ) : ?>
			<span class="mhp-period"><?php echo esc_html( $period_label ); ?></span>
			<?php endif; ?>
			<?php else : ?>
			<span class="mhp-free"><?php esc_html_e( 'Free', 'memberhub' ); ?></span>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<?php if ( $desc ) : ?>
		<p class="mhp-desc"><?php echo wp_kses_post( $desc ); ?></p>
		<?php endif; ?>

		<?php if ( $plan_slug !== '' && ! empty( $features ) ) : ?>
		<ul class="mhp-features">
			<?php foreach ( $features as $feature ) :
				if ( ! is_string( $feature ) || $feature === '' ) continue;
			?>
			<li class="mhp-feature">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;margin-top:2px;"><polyline points="20 6 9 17 4 12"/></svg>
				<span><?php echo esc_html( $feature ); ?></span>
			</li>
			<?php endforeach; ?>
		</ul>
		<?php endif; ?>

		<hr class="mhp-divider">

		<div class="mhp-card__footer">
			<?php if ( $multilevel && ! empty( $pkgs ) ) :
				$first_pkg_price = (float) $pkgs[0]['price'];
				$form_action     = ( ! $_mh_use_modal && function_exists( 'wc_get_cart_url' ) ) ? wc_get_cart_url() : esc_url( get_permalink() );
			?>
			<form method="post" action="<?php echo esc_url( $form_action ); ?>" class="mhp-inline-form mhp-pkg-form<?php echo $_mh_use_modal ? ' mhp-gw-form' : ''; ?>" data-plan="<?php echo absint( $pid ); ?>" data-gateway="<?php echo esc_attr( $_mh_gateway ); ?>">
				<input type="hidden" name="package_id" value="<?php echo absint( $pid ); ?>">
				<input type="hidden" name="quantity" value="1">
				<input type="hidden" name="package_price" class="mhp-pkg-price-input" value="<?php echo esc_attr( $first_pkg_price ); ?>">
				<input type="hidden" name="plan_name" value="<?php echo esc_attr( $plan['plan_name'] ); ?>">
				<button type="submit" name="add-to-cart" value="<?php echo absint( $pid ); ?>" class="mhp-btn mhp-btn--primary">
					<?php echo $_mh_use_modal ? esc_html__( 'Subscribe Now', 'memberhub' ) : esc_html__( 'Add to Cart', 'memberhub' ); ?>
				</button>
			</form>
			<?php elseif ( $cart_url ) : ?>
			<?php if ( $_mh_use_modal ) : ?>
			<button type="button"
				class="mhp-btn mhp-btn--primary mhp-gw-link"
				data-plan-id="<?php echo absint( $pid ); ?>"
				data-price="<?php echo esc_attr( $price ); ?>"
				data-plan-name="<?php echo esc_attr( $plan['plan_name'] ); ?>"
				data-gateway="<?php echo esc_attr( $_mh_gateway ); ?>">
				<?php esc_html_e( 'Subscribe Now', 'memberhub' ); ?>
			</button>
			<?php else : ?>
			<a href="<?php echo $cart_url; ?>" class="mhp-btn mhp-btn--primary"><?php esc_html_e( 'Add to Cart', 'memberhub' ); ?></a>
			<?php endif; ?>
			<?php elseif ( $price !== '' && (float) $price > 0 ) : ?>
			<form method="post" action="<?php echo esc_url( get_permalink() ); ?>" class="mhp-inline-form<?php echo $_mh_use_modal ? ' mhp-gw-form' : ''; ?>" data-gateway="<?php echo esc_attr( $_mh_gateway ); ?>">
				<input type="hidden" name="package_id" value="<?php echo absint( $pid ); ?>">
				<input type="hidden" name="quantity" value="1">
				<input type="hidden" name="package_price" value="<?php echo esc_attr( $price ); ?>">
				<input type="hidden" name="plan_name" value="<?php echo esc_attr( $plan['plan_name'] ); ?>">
				<button type="submit" name="add-to-cart" value="<?php echo absint( $pid ); ?>" class="mhp-btn mhp-btn--primary">
					<?php echo $_mh_use_modal ? esc_html__( 'Subscribe Now', 'memberhub' ) : esc_html__( 'Add to Cart', 'memberhub' ); ?>
				</button>
			</form>
			<?php else : ?>
			<div class="mhp-reg-wrap<?php echo $featured ? ' mhp-reg-wrap--featured' : ''; ?>">
				<?php echo do_shortcode( '[reg_form subscriptions="' . absint( $pid ) . '"]' ); ?>
			</div>
			<?php endif; ?>
		</div>

	</div>
	<?php endforeach; ?>
	</div>

	<div class="mhp-empty" id="mhp-empty" style="display:none"><?php esc_html_e( 'No plans match your search.', 'memberhub' ); ?></div>
	<div class="mhp-pagination" id="mhp-pagination"></div>

</div>

<?php if ( $_mh_use_modal ) : ?>
<style>
#mh-gw-modal{display:none;position:fixed;inset:0;z-index:999999;align-items:center;justify-content:center;padding:16px}
.mh-gw-overlay{position:absolute;inset:0;background:rgba(0,0,0,.55)}
.mh-gw-box{position:relative;background:#fff;border-radius:16px;padding:32px 28px 24px;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;z-index:1;box-shadow:0 24px 64px rgba(0,0,0,.22)}
.mh-gw-close{position:absolute;top:14px;right:16px;background:none;border:none;font-size:24px;line-height:1;cursor:pointer;color:#9ca3af;padding:0}
.mh-gw-close:hover{color:#374151}
.mh-gw-title{margin:0 0 4px;font-size:18px;font-weight:700;color:#111827}
.mh-gw-subtitle{font-size:13px;color:#6b7280;margin:0 0 20px}
.mh-gw-email-wrap{margin-bottom:16px}
.mh-gw-email-wrap label{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:5px}
.mh-gw-email-wrap input{width:100%;border:1.5px solid #e5e7eb;border-radius:8px;padding:9px 12px;font-size:14px;color:#111827;outline:none;box-sizing:border-box}
.mh-gw-email-wrap input:focus{border-color:#1a56db}
#mh-stripe-payment-element{margin-bottom:16px;min-height:40px}
#mh-paypal-button-container{margin-bottom:4px}
.mh-gw-pay-btn{width:100%;padding:11px 16px;background:#1a56db;color:#fff;border:none;border-radius:9px;font-size:14px;font-weight:600;cursor:pointer;transition:background .14s;margin-top:4px}
.mh-gw-pay-btn:hover{background:#1648c7}
.mh-gw-pay-btn:disabled{background:#93c5fd;cursor:not-allowed}
.mh-gw-error{color:#dc2626;font-size:12.5px;margin-top:10px;min-height:18px}
.mh-gw-spinner{display:none;text-align:center;padding:6px 0;font-size:12.5px;color:#6b7280}
.mh-gw-spinner::after{content:'Processing…'}
</style>

<div id="mh-gw-modal">
	<div class="mh-gw-overlay" id="mh-gw-overlay"></div>
	<div class="mh-gw-box">
		<button class="mh-gw-close" id="mh-gw-close" aria-label="<?php esc_attr_e( 'Close', 'memberhub' ); ?>">&times;</button>
		<h3 class="mh-gw-title"><?php esc_html_e( 'Complete Payment', 'memberhub' ); ?></h3>
		<p class="mh-gw-subtitle" id="mh-gw-subtitle"></p>
		<?php if ( ! is_user_logged_in() ) : ?>
		<div class="mh-gw-email-wrap" id="mh-gw-email-wrap">
			<label for="mh-gw-email"><?php esc_html_e( 'Email', 'memberhub' ); ?></label>
			<input type="email" id="mh-gw-email" placeholder="<?php esc_attr_e( 'your@email.com', 'memberhub' ); ?>" required>
		</div>
		<?php endif; ?>
		<div id="mh-stripe-payment-element"></div>
		<div id="mh-paypal-button-container"></div>
		<button class="mh-gw-pay-btn" id="mh-gw-pay-btn" style="display:none"><?php esc_html_e( 'Pay Now', 'memberhub' ); ?></button>
		<div class="mh-gw-error" id="mh-gw-error"></div>
		<div class="mh-gw-spinner" id="mh-gw-spinner"></div>
	</div>
</div>

<script>
window.mh_gateway_config = {
	gateway:    '<?php echo esc_js( $_mh_gateway ); ?>',
	ajax_url:   '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
	nonce:      '<?php echo esc_js( wp_create_nonce( 'mh_gateway_nonce' ) ); ?>',
	stripe_key: '<?php echo esc_js( $_mh_stripe_pub_key ); ?>',
	currency:   '<?php echo esc_js( html_entity_decode( Helper::currency_symbol(), ENT_HTML5, 'UTF-8' ) ); ?>',
	logged_in:  <?php echo is_user_logged_in() ? 'true' : 'false'; ?>,
};
</script>
<?php endif; ?>

<script>
(function(){
	var PER    = <?php echo absint( $per_page ); ?>;
	var grid   = document.getElementById('mhp-grid');
	var pag    = document.getElementById('mhp-pagination');
	var empty  = document.getElementById('mhp-empty');
	var countEl= document.getElementById('mhp-count');
	var search = document.getElementById('mhp-search');
	var tabs   = document.querySelectorAll('#mhp-tabs .mhp-tab');
	if (!grid) return;

	var activeCat = '', curPage = 1;

	function cards(){ return Array.from(grid.querySelectorAll('.mhp-card')); }

	function applyFilter(){
		var q = search ? search.value.toLowerCase().trim() : '';
		cards().forEach(function(c){
			var nm = (c.dataset.name||'').toLowerCase();
			c.dataset.hidden = ((!q || nm.indexOf(q)!==-1) && (!activeCat || c.dataset.cat===activeCat)) ? '' : '1';
		});
		paginate(1);
	}

	function paginate(page){
		var visible = cards().filter(function(c){ return !c.dataset.hidden; });
		var total   = Math.ceil(visible.length / PER) || 1;
		curPage     = Math.max(1, Math.min(page, total));
		var from    = (curPage-1)*PER, to = curPage*PER;

		cards().forEach(function(c){ c.style.display='none'; });
		visible.forEach(function(c,i){ c.style.display=(i>=from&&i<to)?'':'none'; });

		if (countEl) {
			var f=visible.length?(from+1):0, t=Math.min(to,visible.length);
			countEl.textContent = visible.length
				? 'Showing '+f+'–'+t+' of '+visible.length+' plan'+(visible.length!==1?'s':'')
				: '';
		}
		if (empty) empty.style.display = visible.length?'none':'';
		buildPagination(total);
	}

	function buildPagination(total){
		if (!pag) return;
		if (total<=1){ pag.innerHTML=''; return; }
		var h='';
		h += '<button class="mhp-pgbtn mhp-pgbtn--prev" data-p="'+(curPage-1)+'" '+(curPage===1?'disabled':'')+'>&#8592;</button>';
		for(var i=1;i<=total;i++){
			h += '<button class="mhp-pgbtn'+(i===curPage?' mhp-pgbtn--active':'')+'" data-p="'+i+'">'+i+'</button>';
		}
		h += '<button class="mhp-pgbtn mhp-pgbtn--next" data-p="'+(curPage+1)+'" '+(curPage===total?'disabled':'')+'>&#8594;</button>';
		pag.innerHTML=h;
		pag.querySelectorAll('.mhp-pgbtn:not([disabled])').forEach(function(b){
			b.addEventListener('click',function(){ paginate(+this.dataset.p); });
		});
	}

	tabs.forEach(function(t){
		t.addEventListener('click',function(){
			tabs.forEach(function(x){ x.classList.remove('mhp-tab--active'); });
			t.classList.add('mhp-tab--active');
			activeCat=t.dataset.cat;
			applyFilter();
		});
	});

	if(search) search.addEventListener('input', applyFilter);
	applyFilter();

	// Single-plan view via #mhp-plan-{slug} — hide every other plan and the
	// browse UI (tabs/search/pagination), show a link back to the full list.
	var toolbar = document.getElementById('mhp-toolbar');
	var backLnk = document.getElementById('mhp-back');
	// PHP already rendered a single-plan permalink (/{slug}) — no toolbar means
	// there's nothing to filter down to, so don't let hash logic touch the UI.
	var serverSingleMode = !toolbar;

	function showSinglePlan( target ){
		cards().forEach(function(c){ c.style.display = (c === target) ? '' : 'none'; });
		if (toolbar) toolbar.style.display = 'none';
		if (pag) pag.style.display = 'none';
		if (countEl) countEl.textContent = '';
		if (empty) empty.style.display = 'none';
		if (backLnk) backLnk.style.display = '';
		target.classList.add('mhp-card--highlight');
		target.scrollIntoView({ behavior: 'smooth', block: 'center' });
	}

	function exitSinglePlan(){
		if (toolbar) toolbar.style.display = '';
		if (pag) pag.style.display = '';
		if (backLnk) backLnk.style.display = 'none';
		cards().forEach(function(c){ c.classList.remove('mhp-card--highlight'); });
		applyFilter();
	}

	function jumpToHash(){
		if (serverSingleMode) return;
		var hash = window.location.hash;
		if (!hash || hash.indexOf('#mhp-plan-') !== 0) { exitSinglePlan(); return; }
		var target = document.getElementById(hash.slice(1));
		if (!target) { exitSinglePlan(); return; }
		showSinglePlan(target);
	}
	jumpToHash();
	window.addEventListener('hashchange', jumpToHash);

	// In permalink mode the back link's href is a real URL to the listing page —
	// let the browser navigate normally instead of intercepting the click.
	if (backLnk && !serverSingleMode) {
		backLnk.addEventListener('click', function(e){
			e.preventDefault();
			history.pushState('', document.title, window.location.pathname + window.location.search);
			exitSinglePlan();
		});
	}

	// Package selector — update form price on click
	document.querySelectorAll('.mhp-pkg-selector').forEach(function(sel){
		var planId = sel.dataset.plan;
		var form   = document.querySelector('.mhp-pkg-form[data-plan="' + planId + '"]');
		var priceInput = form ? form.querySelector('.mhp-pkg-price-input') : null;

		sel.querySelectorAll('.mhp-pkg-option').forEach(function(opt){
			opt.addEventListener('click', function(){
				sel.querySelectorAll('.mhp-pkg-option').forEach(function(o){ o.classList.remove('mhp-pkg-option--selected'); });
				opt.classList.add('mhp-pkg-option--selected');
				var radio = opt.querySelector('.mhp-pkg-radio');
				if(radio){ radio.checked = true; }
				if(priceInput){ priceInput.value = radio ? radio.value : ''; }
			});
		});
	});
})();
</script>

<?php if ( $_mh_use_modal ) : ?>
<script>
(function() {
	var cfg = window.mh_gateway_config;
	if (!cfg) return;

	var modal     = document.getElementById('mh-gw-modal');
	var overlay   = document.getElementById('mh-gw-overlay');
	var closeBtn  = document.getElementById('mh-gw-close');
	var subtitle  = document.getElementById('mh-gw-subtitle');
	var emailInput= document.getElementById('mh-gw-email');
	var stripeEl  = document.getElementById('mh-stripe-payment-element');
	var ppEl      = document.getElementById('mh-paypal-button-container');
	var payBtn    = document.getElementById('mh-gw-pay-btn');
	var errorDiv  = document.getElementById('mh-gw-error');
	var spinnerEl = document.getElementById('mh-gw-spinner');

	var curPlanId, curPrice, curPlanName;
	var stripeObj = null, stripeEls = null;
	var ppRendered = false;

	function openModal(planId, price, planName) {
		curPlanId   = planId;
		curPrice    = price;
		curPlanName = planName;
		// Move to body at open time so position:fixed is always viewport-relative.
		if (modal.parentNode !== document.body) {
			document.body.appendChild(modal);
		}
		subtitle.textContent = planName + ' — ' + cfg.currency + parseFloat(price).toFixed(2);
		errorDiv.textContent = '';
		spinnerEl.style.display = 'none';
		payBtn.disabled = false;
		stripeEl.innerHTML = '';
		ppEl.innerHTML = '';
		ppRendered = false;
		payBtn.style.display = 'none';
		modal.style.display = 'flex';

		if (cfg.gateway === 'stripe') {
			initStripe();
		} else if (cfg.gateway === 'paypal') {
			initPayPal();
		}
	}

	function closeModal() {
		modal.style.display = 'none';
		stripeEls = null;
	}

	function showError(msg) {
		errorDiv.textContent = msg;
		spinnerEl.style.display = 'none';
		payBtn.disabled = false;
	}

	function setLoading(on) {
		spinnerEl.style.display = on ? '' : 'none';
		payBtn.disabled = on;
	}

	function postAjax(action, extra) {
		var params = Object.assign({ action: action, nonce: cfg.nonce }, extra);
		return fetch(cfg.ajax_url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams(params)
		}).then(function(r) { return r.json(); });
	}

	// ── STRIPE ──────────────────────────────────────────────────────────
	function initStripe() {
		payBtn.style.display = '';
		payBtn.disabled = true;

		postAjax('mh_stripe_create_intent', { plan_id: curPlanId, price: curPrice })
		.then(function(res) {
			if (!res || !res.success) { showError(res && res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Payment error. Please try again.', 'memberhub' ) ); ?>'); return; }

			// Recurring plans: show trial / billing terms instead of a bare price.
			if (res.data.summary) { subtitle.textContent = curPlanName + ' — ' + res.data.summary; }

			stripeObj = Stripe(cfg.stripe_key);
			stripeEls = stripeObj.elements({ clientSecret: res.data.client_secret });
			var pe    = stripeEls.create('payment');
			pe.mount('#mh-stripe-payment-element');
			payBtn.disabled = false;
			payBtn.dataset.intentId = res.data.intent_id;

			payBtn.onclick = function() {
				setLoading(true);
				var email = emailInput ? emailInput.value : '';

				// Recurring plans with a free trial return a SetupIntent (nothing to charge today).
				var isSetup = res.data.intent_type === 'setup';
				var confirm = isSetup ? stripeObj.confirmSetup.bind(stripeObj) : stripeObj.confirmPayment.bind(stripeObj);

				confirm({
					elements: stripeEls,
					confirmParams: {
						return_url: window.location.href,
						payment_method_data: { billing_details: { email: email } }
					},
					redirect: 'if_required'
				}).then(function(result) {
					if (result.error) { showError(result.error.message); return; }
					var intent = isSetup ? result.setupIntent : result.paymentIntent;
					if (intent && intent.status === 'succeeded') {
						postAjax('mh_stripe_complete_payment', {
							intent_id:       intent.id,
							subscription_id: res.data.subscription_id || '',
							plan_id:         curPlanId,
							email:           email
						}).then(function(cr) {
							if (cr.success) {
								window.location.href = cr.data.redirect;
							} else {
								showError(cr.data.message);
							}
						});
					} else {
						showError('<?php echo esc_js( __( 'Payment could not be confirmed.', 'memberhub' ) ); ?>');
						setLoading(false);
					}
				});
			};
		}).catch(function(err) {
			console.error('[MemberHub] Stripe init error:', err);
			showError('<?php echo esc_js( __( 'Error initialising payment. Please try again.', 'memberhub' ) ); ?>');
		});
	}

	// ── PAYPAL ──────────────────────────────────────────────────────────
	function initPayPal() {
		if (typeof paypal === 'undefined') {
			showError('<?php echo esc_js( __( 'PayPal SDK not loaded.', 'memberhub' ) ); ?>');
			return;
		}

		paypal.Buttons({
			createOrder: function() {
				return postAjax('mh_paypal_create_order', {
					plan_id: curPlanId,
					price:   curPrice
				}).then(function(res) {
					if (!res.success) throw new Error(res.data.message);
					return res.data.order_id;
				});
			},
			onApprove: function(data) {
				setLoading(true);
				var email = emailInput ? emailInput.value : '';
				return postAjax('mh_paypal_capture_order', {
					order_id: data.orderID,
					plan_id:  curPlanId,
					email:    email
				}).then(function(res) {
					if (res.success) {
						window.location.href = res.data.redirect;
					} else {
						showError(res.data.message);
						setLoading(false);
					}
				});
			},
			onError: function(err) {
				showError(err.message || '<?php echo esc_js( __( 'PayPal error occurred.', 'memberhub' ) ); ?>');
			}
		}).render('#mh-paypal-button-container');
	}

	// ── INTERCEPT ───────────────────────────────────────────────────────
	overlay.addEventListener('click', closeModal);
	closeBtn.addEventListener('click', closeModal);
	document.addEventListener('keydown', function(e) {
		if (e.key === 'Escape') closeModal();
	});

	// Forms (.mhp-gw-form)
	document.querySelectorAll('.mhp-gw-form').forEach(function(form) {
		form.addEventListener('submit', function(e) {
			var priceInput  = form.querySelector('.mhp-pkg-price-input') || form.querySelector('[name="package_price"]');
			var planIdInput = form.querySelector('[name="package_id"]');
			var nameInput   = form.querySelector('[name="plan_name"]');
			var price = priceInput ? parseFloat(priceInput.value) : 0;
			if (price <= 0) return; // free — let WP/WC handle
			e.preventDefault();
			openModal(
				planIdInput ? planIdInput.value : '',
				price,
				nameInput ? nameInput.value : ''
			);
		});
	});

	// Direct buttons (.mhp-gw-link)
	document.querySelectorAll('.mhp-gw-link').forEach(function(btn) {
		btn.addEventListener('click', function() {
			openModal(btn.dataset.planId, btn.dataset.price, btn.dataset.planName);
		});
	});
})();
</script>
<?php endif; ?>
