<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$woo_enabled    = Helper::is_module_enabled( 'woo_modules' );
$stripe_enabled = Helper::is_module_enabled( 'stripe_module' );
$paypal_enabled = Helper::is_module_enabled( 'paypal_module' );
$modules_url    = admin_url( 'admin.php?page=um-modules' );
$gateways       = array(
	'woocommerce' => array(
		'enabled' => $woo_enabled,
		'title'   => __( 'WooCommerce', 'memberhub' ),
		'desc'    => __( 'Use the gateways configured in WooCommerce.', 'memberhub' ),
		'icon'    => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
	),
	'stripe'      => array(
		'enabled' => $stripe_enabled,
		'title'   => __( 'Stripe', 'memberhub' ),
		'desc'    => __( 'Cards, Apple Pay and Google Pay.', 'memberhub' ),
		'icon'    => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
	),
	'paypal'      => array(
		'enabled' => $paypal_enabled,
		'title'   => __( 'PayPal', 'memberhub' ),
		'desc'    => __( 'PayPal balance and cards via PayPal.', 'memberhub' ),
		'icon'    => '<path d="M7 21h4l1-6h3a5 5 0 0 0 0-10H8z"/><path d="M5 17h2"/>',
	),
);

/**
 * Render one key/credential row.
 */
$mh_key_row = function ( $name, $label, $help, $value, $placeholder, $secret = false ) {
	?>
	<div class="mh-set-row">
		<div class="mh-set-info">
			<label class="mh-set-label" for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
			<p class="mh-set-help"><?php echo esc_html( $help ); ?></p>
		</div>
		<div class="mh-set-control">
			<input
				type="<?php echo $secret ? 'password' : 'text'; ?>"
				class="mh-set-mono"
				name="<?php echo esc_attr( $name ); ?>"
				id="<?php echo esc_attr( $name ); ?>"
				value="<?php echo esc_attr( $value ); ?>"
				placeholder="<?php echo esc_attr( $placeholder ); ?>"
				autocomplete="<?php echo $secret ? 'new-password' : 'off'; ?>"
				spellcheck="false"
			/>
		</div>
	</div>
	<?php
};
$mh_hidden = function ( $hide ) {
	echo $hide ? 'style="display:none;"' : '';
};
?>
<div class="mh-set mh-payment-settings">

	<!-- Gateway -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'Payment gateway', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Choose how members pay for their subscriptions.', 'memberhub' ); ?></p>
		</header>

		<div class="mh-set-gateways" role="radiogroup" aria-label="<?php esc_attr_e( 'Payment gateway', 'memberhub' ); ?>">
			<?php foreach ( $gateways as $gateway_key => $gateway ) : ?>
				<label class="mh-set-gateway <?php echo $gateway['enabled'] ? '' : 'is-disabled'; ?>">
					<input type="radio" name="payment_gateway" value="<?php echo esc_attr( $gateway_key ); ?>" <?php checked( $payment_gateway, $gateway_key ); ?> <?php disabled( ! $gateway['enabled'] ); ?> />
					<span class="mh-set-gateway-icon">
						<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $gateway['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup. ?></svg>
					</span>
					<span class="mh-set-gateway-text">
						<strong><?php echo esc_html( $gateway['title'] ); ?></strong>
						<span><?php echo esc_html( $gateway['desc'] ); ?></span>
						<?php if ( ! $gateway['enabled'] ) : ?>
							<a href="<?php echo esc_url( $modules_url ); ?>"><?php esc_html_e( 'Enable in Modules', 'memberhub' ); ?> &rarr;</a>
						<?php endif; ?>
					</span>
					<span class="mh-set-gateway-check" aria-hidden="true"></span>
				</label>
			<?php endforeach; ?>
		</div>
	</section>

	<!-- WooCommerce -->
	<?php if ( $woo_enabled ) : ?>
	<section class="mh-set-section mh-payment-section" id="mh-woocommerce-section" <?php $mh_hidden( 'woocommerce' !== $payment_gateway ); ?>>
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'WooCommerce', 'memberhub' ); ?></h2>
		</header>
		<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
			<div class="mh-warning-box">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
				<p><?php esc_html_e( 'WooCommerce is not active. Install and activate WooCommerce to use this gateway.', 'memberhub' ); ?></p>
			</div>
		<?php endif; ?>
		<div class="mh-info-box">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
			<p>
				<?php esc_html_e( 'Payments run through the gateways you have set up in WooCommerce (WooCommerce Payments, Stripe for WooCommerce, PayPal and others). No API keys are needed here.', 'memberhub' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ); ?>" target="_blank"><?php esc_html_e( 'Manage WooCommerce payments', 'memberhub' ); ?> &rarr;</a>
			</p>
		</div>
	</section>
	<?php endif; ?>

	<!-- Stripe -->
	<?php if ( $stripe_enabled ) : ?>
	<section class="mh-set-section mh-payment-section" id="mh-stripe-section" <?php $mh_hidden( 'stripe' !== $payment_gateway ); ?>>
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'Stripe', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Find your keys in the Stripe dashboard under Developers → API keys.', 'memberhub' ); ?></p>
		</header>
		<div class="mh-set-card">
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="stripe_test_mode">
						<?php esc_html_e( 'Test mode', 'memberhub' ); ?>
						<span class="mh-set-badge mh-set-badge--test" id="mh-stripe-mode-badge" <?php echo 'yes' === $stripe_test_mode ? '' : 'hidden'; ?>><?php esc_html_e( 'Test', 'memberhub' ); ?></span>
					</label>
					<p class="mh-set-help"><?php esc_html_e( 'Use test keys so no real charges are made.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control mh-set-control--end">
					<label class="mh-set-switch">
						<input type="checkbox" name="stripe_test_mode" id="stripe_test_mode" value="yes" <?php checked( $stripe_test_mode, 'yes' ); ?> />
						<span class="mh-set-switch-track" aria-hidden="true"></span>
					</label>
				</div>
			</div>
			<div id="mh-stripe-live-keys" <?php $mh_hidden( 'yes' === $stripe_test_mode ); ?>>
				<?php
				$mh_key_row( 'stripe_publishable_key', __( 'Publishable key', 'memberhub' ), __( 'Starts with pk_live_', 'memberhub' ), $stripe_publishable_key, 'pk_live_...' );
				$mh_key_row( 'stripe_secret_key', __( 'Secret key', 'memberhub' ), __( 'Starts with sk_live_. Keep this private.', 'memberhub' ), $stripe_secret_key, 'sk_live_...', true );
				?>
			</div>
			<div id="mh-stripe-test-keys" <?php $mh_hidden( 'yes' !== $stripe_test_mode ); ?>>
				<?php
				$mh_key_row( 'stripe_test_publishable_key', __( 'Test publishable key', 'memberhub' ), __( 'Starts with pk_test_', 'memberhub' ), $stripe_test_publishable_key, 'pk_test_...' );
				$mh_key_row( 'stripe_test_secret_key', __( 'Test secret key', 'memberhub' ), __( 'Starts with sk_test_', 'memberhub' ), $stripe_test_secret_key, 'sk_test_...', true );
				?>
			</div>
			<?php do_action( 'memberhub_stripe_settings_after_keys' ); ?>
		</div>
	</section>
	<?php endif; ?>

	<!-- PayPal -->
	<?php if ( $paypal_enabled ) : ?>
	<section class="mh-set-section mh-payment-section" id="mh-paypal-section" <?php $mh_hidden( 'paypal' !== $payment_gateway ); ?>>
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'PayPal', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Find your credentials in the PayPal developer dashboard under Apps & Credentials.', 'memberhub' ); ?></p>
		</header>
		<div class="mh-set-card">
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="paypal_sandbox_mode">
						<?php esc_html_e( 'Sandbox mode', 'memberhub' ); ?>
						<span class="mh-set-badge mh-set-badge--test" id="mh-paypal-mode-badge" <?php echo 'yes' === $paypal_sandbox_mode ? '' : 'hidden'; ?>><?php esc_html_e( 'Sandbox', 'memberhub' ); ?></span>
					</label>
					<p class="mh-set-help"><?php esc_html_e( 'Use sandbox credentials so no real payments are made.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control mh-set-control--end">
					<label class="mh-set-switch">
						<input type="checkbox" name="paypal_sandbox_mode" id="paypal_sandbox_mode" value="yes" <?php checked( $paypal_sandbox_mode, 'yes' ); ?> />
						<span class="mh-set-switch-track" aria-hidden="true"></span>
					</label>
				</div>
			</div>
			<div id="mh-paypal-live-keys" <?php $mh_hidden( 'yes' === $paypal_sandbox_mode ); ?>>
				<?php
				$mh_key_row( 'paypal_client_id', __( 'Client ID', 'memberhub' ), __( 'Your live Client ID.', 'memberhub' ), $paypal_client_id, __( 'Live Client ID', 'memberhub' ) );
				$mh_key_row( 'paypal_secret', __( 'Secret', 'memberhub' ), __( 'Your live Secret. Keep this private.', 'memberhub' ), $paypal_secret, __( 'Live Secret', 'memberhub' ), true );
				?>
			</div>
			<div id="mh-paypal-sandbox-keys" <?php $mh_hidden( 'yes' !== $paypal_sandbox_mode ); ?>>
				<?php
				$mh_key_row( 'paypal_sandbox_client_id', __( 'Sandbox Client ID', 'memberhub' ), __( 'Your sandbox Client ID.', 'memberhub' ), $paypal_sandbox_client_id, __( 'Sandbox Client ID', 'memberhub' ) );
				$mh_key_row( 'paypal_sandbox_secret', __( 'Sandbox Secret', 'memberhub' ), __( 'Your sandbox Secret.', 'memberhub' ), $paypal_sandbox_secret, __( 'Sandbox Secret', 'memberhub' ), true );
				?>
			</div>
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="paypal_brand_name"><?php esc_html_e( 'Brand name', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Business name shown to buyers on the PayPal checkout page. Defaults to your site title.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<input type="text" name="paypal_brand_name" id="paypal_brand_name" maxlength="127" value="<?php echo esc_attr( Helper::decode_entities( isset( $paypal_brand_name ) ? $paypal_brand_name : '' ) ); ?>" placeholder="<?php echo esc_attr( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?>" />
				</div>
			</div>
			<?php do_action( 'memberhub_paypal_settings_after_keys' ); ?>
		</div>
	</section>
	<?php endif; ?>

	<!-- Currency (Stripe / PayPal) -->
	<?php if ( $stripe_enabled || $paypal_enabled ) : ?>
	<?php
	$mh_cur_list    = Helper::currencies();
	$mh_cur_paypal  = Helper::paypal_currencies();
	$mh_cur_current = isset( $currency ) ? strtoupper( (string) $currency ) : '';
	$mh_cur_woo     = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD';
	?>
	<section class="mh-set-section mh-payment-section" id="mh-currency-section" <?php $mh_hidden( ! in_array( $payment_gateway, array( 'stripe', 'paypal' ), true ) ); ?>>
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'Currency', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'The currency Stripe and PayPal charge in. Plan prices are shown with this currency.', 'memberhub' ); ?></p>
		</header>
		<div class="mh-set-card">
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="currency"><?php esc_html_e( 'Payment currency', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Plan prices are charged as entered, in this currency. PayPal does not support currencies marked "Stripe only".', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<select name="currency" id="currency">
						<option value="">
							<?php
							/* translators: %s: currency code, e.g. USD */
							printf( esc_html__( 'Default (%s)', 'memberhub' ), esc_html( $mh_cur_woo ) );
							?>
						</option>
						<?php foreach ( $mh_cur_list as $mh_code => $mh_cur ) : ?>
							<option value="<?php echo esc_attr( $mh_code ); ?>" data-paypal="<?php echo in_array( $mh_code, $mh_cur_paypal, true ) ? '1' : '0'; ?>" <?php selected( $mh_cur_current, $mh_code ); ?>>
								<?php
								echo esc_html( $mh_code . ' — ' . $mh_cur[0] . ' (' . trim( $mh_cur[1] ) . ')' );
								if ( ! in_array( $mh_code, $mh_cur_paypal, true ) ) {
									echo ' — ' . esc_html__( 'Stripe only', 'memberhub' );
								}
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="mh-set-hint mh-set-hint--warn" id="mh-currency-paypal-warn" hidden><?php esc_html_e( 'PayPal does not accept this currency. Choose another one, or payments will fail.', 'memberhub' ); ?></p>
				</div>
			</div>
		</div>
	</section>
	<?php endif; ?>

	<!-- After checkout -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'After checkout', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Where customers land after a successful Stripe or PayPal payment.', 'memberhub' ); ?></p>
		</header>
		<div class="mh-set-card">
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="thank_you_page"><?php esc_html_e( 'Thank you page', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Shows the order details and, for courses, course info.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<select name="thank_you_page" id="thank_you_page">
						<option value=""><?php esc_html_e( '— Select a page —', 'memberhub' ); ?></option>
						<?php foreach ( Helper::get_pages_for_select() as $page_id => $page_title ) : ?>
							<option value="<?php echo esc_attr( $page_id ); ?>" <?php selected( $thank_you_page, $page_id ); ?>><?php echo esc_html( $page_title ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="mh-set-hint">
						<?php
						/* translators: %s: shortcode */
						printf( esc_html__( 'Or add %s to any page to show the order summary.', 'memberhub' ), '<code>[memberhub_thank_you]</code>' );
						?>
					</p>
				</div>
			</div>
		</div>
	</section>

</div>

<script>
( function() {
	function toggle( id, show ) {
		var el = document.getElementById( id );
		if ( el ) { el.style.display = show ? '' : 'none'; }
	}

	document.querySelectorAll( 'input[name="payment_gateway"]' ).forEach( function( radio ) {
		radio.addEventListener( 'change', function() {
			toggle( 'mh-woocommerce-section', this.value === 'woocommerce' );
			toggle( 'mh-stripe-section', this.value === 'stripe' );
			toggle( 'mh-paypal-section', this.value === 'paypal' );
			toggle( 'mh-currency-section', this.value === 'stripe' || this.value === 'paypal' );
			paypalCurrencyWarn();
		} );
	} );

	// Warn when PayPal is chosen with a currency PayPal does not support.
	function paypalCurrencyWarn() {
		var sel  = document.getElementById( 'currency' );
		var warn = document.getElementById( 'mh-currency-paypal-warn' );
		var gw   = document.querySelector( 'input[name="payment_gateway"]:checked' );
		if ( ! sel || ! warn ) { return; }
		var opt = sel.options[ sel.selectedIndex ];
		warn.hidden = ! ( gw && gw.value === 'paypal' && opt && opt.getAttribute( 'data-paypal' ) === '0' );
	}
	var curSel = document.getElementById( 'currency' );
	if ( curSel ) {
		curSel.addEventListener( 'change', paypalCurrencyWarn );
		paypalCurrencyWarn();
	}

	function bindMode( checkboxId, onId, offId, badgeId ) {
		var cb = document.getElementById( checkboxId );
		if ( ! cb ) { return; }
		cb.addEventListener( 'change', function() {
			toggle( onId, cb.checked );
			toggle( offId, ! cb.checked );
			var badge = document.getElementById( badgeId );
			if ( badge ) { badge.hidden = ! cb.checked; }
		} );
	}
	bindMode( 'stripe_test_mode', 'mh-stripe-test-keys', 'mh-stripe-live-keys', 'mh-stripe-mode-badge' );
	bindMode( 'paypal_sandbox_mode', 'mh-paypal-sandbox-keys', 'mh-paypal-live-keys', 'mh-paypal-mode-badge' );
} )();
</script>
