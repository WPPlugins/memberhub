<?php
/**
 * Stripe / PayPal payment modal, shared by the plans list and the single plan page.
 * Printed once per page, only when MemberHub is set to a Stripe or PayPal gateway.
 *
 * Opens for any `form.mhp-gw-form` (reads package_id, package_price, plan_name)
 * and any `.mhp-gw-link` button (data-plan-id, data-price, data-plan-name).
 *
 * Override: {theme}/memberhub/gateway-modal.php
 */

use Membership\Utils\Helper;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
if ( ! empty( $GLOBALS['mh_gateway_modal_printed'] ) ) {
	return;
}

$_mh_settings = Helper::get_settings();
$_mh_gateway  = $_mh_settings['payment_gateway'] ?? 'woocommerce';
if ( ! in_array( $_mh_gateway, array( 'stripe', 'paypal' ), true ) ) {
	return;
}
$GLOBALS['mh_gateway_modal_printed'] = true;

$_mh_stripe_pub_key = '';
if ( 'stripe' === $_mh_gateway ) {
	$_mh_test_mode      = ( $_mh_settings['stripe_test_mode'] ?? 'no' ) === 'yes';
	$_mh_stripe_pub_key = $_mh_test_mode ? ( $_mh_settings['stripe_test_publishable_key'] ?? '' ) : ( $_mh_settings['stripe_publishable_key'] ?? '' );
}
?>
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
.mh-gw-pay-btn--paypal{background:#ffc439;color:#111827}
.mh-gw-pay-btn--paypal:hover{background:#f2ba36}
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
	decimals:   <?php echo (int) ( method_exists( '\\Membership\\Utils\\Helper', 'uses_direct_gateway' ) && \Membership\Utils\Helper::uses_direct_gateway() ? \Membership\Utils\Helper::currency_decimals( \Membership\Utils\Helper::gateway_currency() ) : 2 ); ?>,
	logged_in:  <?php echo is_user_logged_in() ? 'true' : 'false'; ?>,
};
</script>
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
		subtitle.textContent = planName + ' — ' + cfg.currency + parseFloat(price).toFixed(cfg.decimals);
		errorDiv.textContent = '';
		spinnerEl.style.display = 'none';
		payBtn.disabled = false;
		stripeEl.innerHTML = '';
		ppEl.innerHTML = '';
		ppRendered = false;
		payBtn.style.display = 'none';
		payBtn.textContent = '<?php echo esc_js( __( 'Pay Now', 'memberhub' ) ); ?>';
		payBtn.classList.remove('mh-gw-pay-btn--paypal');
		payBtn.onclick = null;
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

	var MH_SERVER_ERROR = '<?php echo esc_js( __( 'The server returned an unexpected response. Please try again or contact the site owner.', 'memberhub' ) ); ?>';
	function postAjax(action, extra) {
		var params = Object.assign({ action: action, nonce: cfg.nonce }, extra);
		return fetch(cfg.ajax_url, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: new URLSearchParams(params)
		}).then(function(r) {
			return r.text().then(function(text) {
				try {
					return JSON.parse(text);
				} catch (e) {
					// Server sent HTML (PHP fatal, security plugin, maintenance page…).
					console.error('[MemberHub] ' + action + ' returned non-JSON (HTTP ' + r.status + '):', text);
					throw new Error(MH_SERVER_ERROR + ' (HTTP ' + r.status + ')');
				}
			});
		});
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
		// Recurring plans: a PayPal subscription approved on PayPal's site
		// (PayPal then bills every period). One-time plans: Smart Buttons below.
		postAjax('mh_paypal_plan_info', { plan_id: curPlanId, price: curPrice }).then(function(res) {
			if (res && res.success && res.data.subscription) {
				initPayPalSubscription(res.data.summary);
			} else {
				initPayPalButtons();
			}
		}).catch(function() { initPayPalButtons(); });
	}

	function initPayPalSubscription(summary) {
		if (summary) {
			subtitle.textContent = curPlanName + ' — ' + summary;
		}
		payBtn.textContent = '<?php echo esc_js( __( 'Continue to PayPal', 'memberhub' ) ); ?>';
		payBtn.classList.add('mh-gw-pay-btn--paypal');
		payBtn.style.display = '';
		payBtn.onclick = function() {
			var email = emailInput ? emailInput.value.trim() : '';
			if (emailInput && !email) {
				showError('<?php echo esc_js( __( 'Please enter your email.', 'memberhub' ) ); ?>');
				emailInput.focus();
				return;
			}
			errorDiv.textContent = '';
			setLoading(true);
			postAjax('mh_paypal_create_subscription', {
				plan_id: curPlanId,
				price:   curPrice,
				email:   email,
				back:    window.location.href
			}).then(function(res) {
				if (res && res.success && res.data.approve_url) {
					window.location.href = res.data.approve_url;
				} else {
					showError((res && res.data && res.data.message) || '<?php echo esc_js( __( 'PayPal error occurred.', 'memberhub' ) ); ?>');
				}
			}).catch(function() {
				showError('<?php echo esc_js( __( 'PayPal error occurred.', 'memberhub' ) ); ?>');
			});
		};
	}

	function initPayPalButtons() {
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
