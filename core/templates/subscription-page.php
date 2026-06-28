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
$columns  = isset( $columns ) ? absint( $columns ) : 3;
$per_page = 6;
$plans    = PlansModel::get_all_plans( -1, false );

if ( empty( $plans ) ) { return; }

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
.mhp-wrap { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; color: #111827; }
.mhp-wrap *, .mhp-wrap *::before, .mhp-wrap *::after { box-sizing: border-box; }
.entry-title, .page-title, h1.page-header { display: none !important; }

.mhp-head { margin-bottom: 20px; }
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
	align-items: start;
}
@media (max-width: 900px) { .mhp-grid { grid-template-columns: repeat(2,1fr); } }
@media (max-width: 560px) { .mhp-grid { grid-template-columns: 1fr; } }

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
.mhp-card__icon {
	width: 42px; height: 42px; border-radius: 11px;
	display: flex; align-items: center; justify-content: center;
	font-size: 18px; font-weight: 800; color: #fff; flex-shrink: 0;
	letter-spacing: -.5px;
}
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

	<div class="mhp-head">
		<h2 class="mhp-head__title"><?php esc_html_e( 'Membership Plans', 'memberhub' ); ?></h2>
		<p class="mhp-head__sub"><?php esc_html_e( 'Choose the perfect plan that fits your needs and unlock premium benefits.', 'memberhub' ); ?></p>
	</div>

	<?php if ( function_exists( 'wc_print_notices' ) ) wc_print_notices(); ?>

	<div class="mhp-toolbar">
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

	<div class="mhp-grid" id="mhp-grid" style="--mhp-cols:<?php echo esc_attr( $columns ); ?>">
	<?php foreach ( $plans as $idx => $plan ) :
		if ( empty( $plan['plan_name'] ) ) continue;

		$pid      = ! empty( $plan['ID'] ) ? (int) $plan['ID'] : 0;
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
	<div class="mhp-card<?php echo $featured ? ' mhp-card--featured' : ''; ?>"
		 data-name="<?php echo esc_attr( strtolower( $plan['plan_name'] ) ); ?>"
		 data-cat="<?php echo esc_attr( $cat_id ); ?>">

		<?php if ( $badge ) : ?>
		<div class="mhp-badge"><?php echo esc_html( $badge ); ?></div>
		<?php endif; ?>

		<div class="mhp-card__top">
			<div class="mhp-card__icon" style="background:<?php echo esc_attr( $color ); ?>"><?php echo esc_html( $initial ); ?></div>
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

		<hr class="mhp-divider">

		<div class="mhp-card__footer">
			<?php if ( $multilevel && ! empty( $pkgs ) ) :
				$first_pkg_price = (float) $pkgs[0]['price'];
				$form_action     = function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : esc_url( get_permalink() );
			?>
			<form method="post" action="<?php echo esc_url( $form_action ); ?>" class="mhp-inline-form mhp-pkg-form" data-plan="<?php echo absint( $pid ); ?>">
				<input type="hidden" name="package_id" value="<?php echo absint( $pid ); ?>">
				<input type="hidden" name="quantity" value="1">
				<input type="hidden" name="package_price" class="mhp-pkg-price-input" value="<?php echo esc_attr( $first_pkg_price ); ?>">
				<input type="hidden" name="plan_name" value="<?php echo esc_attr( $plan['plan_name'] ); ?>">
				<button type="submit" name="add-to-cart" value="<?php echo absint( $pid ); ?>" class="mhp-btn mhp-btn--primary"><?php esc_html_e( 'Add to Cart', 'memberhub' ); ?></button>
			</form>
			<?php elseif ( $cart_url ) : ?>
			<a href="<?php echo $cart_url; ?>" class="mhp-btn mhp-btn--primary"><?php esc_html_e( 'Add to Cart', 'memberhub' ); ?></a>
			<?php elseif ( $price !== '' && (float) $price > 0 ) : ?>
			<form method="post" action="<?php echo esc_url( get_permalink() ); ?>" class="mhp-inline-form">
				<input type="hidden" name="package_id" value="<?php echo absint( $pid ); ?>">
				<input type="hidden" name="quantity" value="1">
				<input type="hidden" name="package_price" value="<?php echo esc_attr( $price ); ?>">
				<input type="hidden" name="plan_name" value="<?php echo esc_attr( $plan['plan_name'] ); ?>">
				<button type="submit" name="add-to-cart" value="<?php echo absint( $pid ); ?>" class="mhp-btn mhp-btn--primary"><?php esc_html_e( 'Add to Cart', 'memberhub' ); ?></button>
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
