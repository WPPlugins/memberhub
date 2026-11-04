<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$woo_enabled    = Helper::is_module_enabled( 'woo_modules' );
$stripe_enabled = Helper::is_module_enabled( 'stripe_module' );
$paypal_enabled = Helper::is_module_enabled( 'paypal_module' );
?>
<style>
.mh-toggle {
	position: relative;
	display: inline-block;
	width: 44px;
	height: 24px;
	flex-shrink: 0;
}
.mh-toggle input {
	opacity: 0;
	width: 0;
	height: 0;
	position: absolute;
}
.mh-toggle-slider {
	position: absolute;
	inset: 0;
	background: #d1d5db;
	border-radius: 999px;
	cursor: pointer;
	transition: background .2s ease;
}
.mh-toggle-slider::before {
	content: '';
	position: absolute;
	left: 3px;
	top: 3px;
	width: 18px;
	height: 18px;
	border-radius: 50%;
	background: #fff;
	box-shadow: 0 1px 3px rgba(0,0,0,.2);
	transition: transform .2s ease;
}
.mh-toggle input:checked + .mh-toggle-slider {
	background: #2563eb;
}
.mh-toggle input:checked + .mh-toggle-slider::before {
	transform: translateX(20px);
}
.mh-toggle input:focus-visible + .mh-toggle-slider {
	outline: 2px solid #2563eb;
	outline-offset: 2px;
}
</style>

<div class="mh-section-header mb-2">
	<h1 class="font_bold"><?php esc_html_e( 'Payment Settings', 'memberhub' ); ?></h1>
	<p class="block-desc"><?php esc_html_e( 'Configure payment gateways for membership subscriptions.', 'memberhub' ); ?></p>
</div>

<div class="mh-payment-settings">

	<!-- Gateway selector -->
	<div class="single-block">
		<div class="mh-setting-info">
			<div class="form-label"><?php esc_html_e( 'Payment Gateway', 'memberhub' ); ?></div>
			<div class="mh-setting-info-desc"><?php esc_html_e( 'Select active payment gateway for collecting membership fees.', 'memberhub' ); ?></div>
		</div>
		<div class="input-wrap">
			<select name="payment_gateway" id="mh_payment_gateway">
				<?php if ( $woo_enabled ) : ?>
				<option value="woocommerce" <?php selected( $payment_gateway, 'woocommerce' ); ?>><?php esc_html_e( 'WooCommerce Payment Gateway (Default)', 'memberhub' ); ?></option>
				<?php endif; ?>
				<?php if ( $stripe_enabled ) : ?>
				<option value="stripe" <?php selected( $payment_gateway, 'stripe' ); ?>><?php esc_html_e( 'Stripe', 'memberhub' ); ?></option>
				<?php endif; ?>
				<?php if ( $paypal_enabled ) : ?>
				<option value="paypal" <?php selected( $payment_gateway, 'paypal' ); ?>><?php esc_html_e( 'PayPal', 'memberhub' ); ?></option>
				<?php endif; ?>
			</select>
			<?php if ( ! $woo_enabled || ! $stripe_enabled || ! $paypal_enabled ) : ?>
			<div class="docs">
				<?php esc_html_e( 'Enable WooCommerce, Stripe or PayPal under ', 'memberhub' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-modules' ) ); ?>"><?php esc_html_e( 'Modules → Payment Integration', 'memberhub' ); ?></a>
				<?php esc_html_e( ' to unlock those gateways.', 'memberhub' ); ?>
			</div>
			<?php endif; ?>
		</div>
	</div>

	<!-- Thank you page -->
	<div class="single-block">
		<div class="mh-setting-info">
			<div class="form-label"><?php esc_html_e( 'Thank you page', 'memberhub' ); ?></div>
			<div class="mh-setting-info-desc"><?php esc_html_e( 'The page customers are redirected to after a successful purchase (Stripe/PayPal). Shows order details and, for courses, course info.', 'memberhub' ); ?></div>
		</div>
		<div class="input-wrap">
			<select name="thank_you_page" id="thank_you_page">
				<option value=""><?php esc_html_e( '— Select a page —', 'memberhub' ); ?></option>
				<?php foreach ( Helper::get_pages_for_select() as $page_id => $page_title ) : ?>
					<option value="<?php echo esc_attr( $page_id ); ?>" <?php selected( $thank_you_page, $page_id ); ?>>
						<?php echo esc_html( $page_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<div class="docs"><?php esc_html_e( 'Place the [memberhub_thank_you] shortcode in any page to show the order summary.', 'memberhub' ); ?></div>
		</div>
	</div>

	<!-- ===================== WOOCOMMERCE ===================== -->
	<?php if ( $woo_enabled ) : ?>
	<div class="mh-payment-section mh-woocommerce-section" id="mh-woocommerce-section" <?php echo $payment_gateway !== 'woocommerce' ? 'style="display:none;"' : ''; ?>>

		<div class="mh-section-sub-header">
			<h2><?php esc_html_e( 'WooCommerce Payment Gateway', 'memberhub' ); ?></h2>
		</div>

		<div class="single-block">
			<div class="mh-setting-info">
				<div class="form-label"><?php esc_html_e( 'How it works', 'memberhub' ); ?></div>
				<div class="mh-setting-info-desc"></div>
			</div>
			<div class="input-wrap">
				<div class="mh-info-box">
					<svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
					<p>
						<?php esc_html_e( 'MemberHub will use WooCommerce\'s configured payment gateways (e.g. WooCommerce Payments, Stripe for WooCommerce, PayPal Standard) to process membership payments. No additional API keys required here — configure gateways under ', 'memberhub' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=checkout' ) ); ?>" target="_blank"><?php esc_html_e( 'WooCommerce → Settings → Payments', 'memberhub' ); ?></a>.
					</p>
				</div>
			</div>
		</div>

		<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
		<div class="single-block">
			<div class="mh-setting-info"></div>
			<div class="input-wrap">
				<div class="mh-warning-box">
					<svg viewBox="0 0 24 24" fill="none" stroke="#b45309" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="18" height="18"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
					<p><?php esc_html_e( 'WooCommerce is not active. Install and activate WooCommerce to use this gateway.', 'memberhub' ); ?></p>
				</div>
			</div>
		</div>
		<?php endif; ?>

	</div>
	<?php endif; ?>
	<!-- /WOOCOMMERCE -->

	<!-- ===================== STRIPE ===================== -->
	<?php if ( $stripe_enabled ) : ?>
	<div class="mh-payment-section mh-stripe-section" id="mh-stripe-section" <?php echo $payment_gateway !== 'stripe' ? 'style="display:none;"' : ''; ?>>

		<div class="mh-section-sub-header">
			<h2><?php esc_html_e( 'Stripe Settings', 'memberhub' ); ?></h2>
		</div>

		<!-- Test mode toggle -->
		<div class="single-block">
			<div class="mh-setting-info">
				<div class="form-label"><?php esc_html_e( 'Test Mode', 'memberhub' ); ?></div>
				<div class="mh-setting-info-desc"><?php esc_html_e( 'Enable to use Stripe test keys.', 'memberhub' ); ?></div>
			</div>
			<div class="input-wrap">
				<label class="mh-toggle">
					<input type="checkbox" name="stripe_test_mode" id="stripe_test_mode" value="yes" <?php checked( $stripe_test_mode, 'yes' ); ?> />
					<span class="mh-toggle-slider"></span>
				</label>
			</div>
		</div>

		<!-- Live keys -->
		<div class="mh-stripe-live-keys" id="mh-stripe-live-keys" <?php echo $stripe_test_mode === 'yes' ? 'style="display:none;"' : ''; ?>>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Publishable Key', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your Stripe live publishable key (pk_live_...).', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="text" name="stripe_publishable_key" id="stripe_publishable_key"
						value="<?php echo esc_attr( $stripe_publishable_key ); ?>"
						placeholder="pk_live_..." />
				</div>
			</div>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Secret Key', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your Stripe live secret key (sk_live_...). Never share this.', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="password" name="stripe_secret_key" id="stripe_secret_key"
						value="<?php echo esc_attr( $stripe_secret_key ); ?>"
						placeholder="sk_live_..." autocomplete="new-password" />
				</div>
			</div>

		</div>

		<!-- Test keys -->
		<div class="mh-stripe-test-keys" id="mh-stripe-test-keys" <?php echo $stripe_test_mode !== 'yes' ? 'style="display:none;"' : ''; ?>>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Test Publishable Key', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your Stripe test publishable key (pk_test_...).', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="text" name="stripe_test_publishable_key" id="stripe_test_publishable_key"
						value="<?php echo esc_attr( $stripe_test_publishable_key ); ?>"
						placeholder="pk_test_..." />
				</div>
			</div>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Test Secret Key', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your Stripe test secret key (sk_test_...).', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="password" name="stripe_test_secret_key" id="stripe_test_secret_key"
						value="<?php echo esc_attr( $stripe_test_secret_key ); ?>"
						placeholder="sk_test_..." autocomplete="new-password" />
				</div>
			</div>

		</div>

	</div>
	<?php endif; ?>
	<!-- /STRIPE -->

	<!-- ===================== PAYPAL ===================== -->
	<?php if ( $paypal_enabled ) : ?>
	<div class="mh-payment-section mh-paypal-section" id="mh-paypal-section" <?php echo $payment_gateway !== 'paypal' ? 'style="display:none;"' : ''; ?>>

		<div class="mh-section-sub-header">
			<h2><?php esc_html_e( 'PayPal Settings', 'memberhub' ); ?></h2>
		</div>

		<!-- Sandbox toggle -->
		<div class="single-block">
			<div class="mh-setting-info">
				<div class="form-label"><?php esc_html_e( 'Sandbox Mode', 'memberhub' ); ?></div>
				<div class="mh-setting-info-desc"><?php esc_html_e( 'Enable to use PayPal sandbox credentials for testing.', 'memberhub' ); ?></div>
			</div>
			<div class="input-wrap">
				<label class="mh-toggle">
					<input type="checkbox" name="paypal_sandbox_mode" id="paypal_sandbox_mode" value="yes" <?php checked( $paypal_sandbox_mode, 'yes' ); ?> />
					<span class="mh-toggle-slider"></span>
				</label>
			</div>
		</div>

		<!-- Live credentials -->
		<div class="mh-paypal-live-keys" id="mh-paypal-live-keys" <?php echo $paypal_sandbox_mode === 'yes' ? 'style="display:none;"' : ''; ?>>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Client ID', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your PayPal live Client ID from the developer dashboard.', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="text" name="paypal_client_id" id="paypal_client_id"
						value="<?php echo esc_attr( $paypal_client_id ); ?>"
						placeholder="<?php esc_attr_e( 'Live Client ID', 'memberhub' ); ?>" />
				</div>
			</div>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Secret', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your PayPal live Secret. Never share this.', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="password" name="paypal_secret" id="paypal_secret"
						value="<?php echo esc_attr( $paypal_secret ); ?>"
						placeholder="<?php esc_attr_e( 'Live Secret', 'memberhub' ); ?>" autocomplete="new-password" />
				</div>
			</div>

		</div>

		<!-- Sandbox credentials -->
		<div class="mh-paypal-sandbox-keys" id="mh-paypal-sandbox-keys" <?php echo $paypal_sandbox_mode !== 'yes' ? 'style="display:none;"' : ''; ?>>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Sandbox Client ID', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your PayPal sandbox Client ID.', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="text" name="paypal_sandbox_client_id" id="paypal_sandbox_client_id"
						value="<?php echo esc_attr( $paypal_sandbox_client_id ); ?>"
						placeholder="<?php esc_attr_e( 'Sandbox Client ID', 'memberhub' ); ?>" />
				</div>
			</div>

			<div class="single-block">
				<div class="mh-setting-info">
					<div class="form-label"><?php esc_html_e( 'Sandbox Secret', 'memberhub' ); ?></div>
					<div class="mh-setting-info-desc"><?php esc_html_e( 'Your PayPal sandbox Secret.', 'memberhub' ); ?></div>
				</div>
				<div class="input-wrap">
					<input type="password" name="paypal_sandbox_secret" id="paypal_sandbox_secret"
						value="<?php echo esc_attr( $paypal_sandbox_secret ); ?>"
						placeholder="<?php esc_attr_e( 'Sandbox Secret', 'memberhub' ); ?>" autocomplete="new-password" />
				</div>
			</div>

		</div>

	</div>
	<?php endif; ?>
	<!-- /PAYPAL -->

</div>

<script>
( function() {
	var gateway    = document.getElementById( 'mh_payment_gateway' );
	var stripeMode = document.getElementById( 'stripe_test_mode' );
	var ppMode     = document.getElementById( 'paypal_sandbox_mode' );
	if ( ! gateway ) { return; }

	function toggle( id, show ) {
		var el = document.getElementById( id );
		if ( el ) { el.style.display = show ? '' : 'none'; }
	}

	function onGatewayChange() {
		var val = gateway.value;
		toggle( 'mh-woocommerce-section', val === 'woocommerce' );
		if ( document.getElementById( 'mh-stripe-section' ) ) {
			toggle( 'mh-stripe-section', val === 'stripe' );
		}
		if ( document.getElementById( 'mh-paypal-section' ) ) {
			toggle( 'mh-paypal-section', val === 'paypal' );
		}
	}

	function onStripeModeChange() {
		var test = stripeMode.checked;
		toggle( 'mh-stripe-live-keys', ! test );
		toggle( 'mh-stripe-test-keys', test );
	}

	function onPaypalModeChange() {
		var sandbox = ppMode.checked;
		toggle( 'mh-paypal-live-keys', ! sandbox );
		toggle( 'mh-paypal-sandbox-keys', sandbox );
	}

	gateway.addEventListener( 'change', onGatewayChange );
	if ( stripeMode ) { stripeMode.addEventListener( 'change', onStripeModeChange ); }
	if ( ppMode )     { ppMode.addEventListener( 'change', onPaypalModeChange ); }
} )();
</script>
