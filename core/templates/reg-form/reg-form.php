<?php

use Membership\Core\Models\Plans;
use Membership\Utils\Helper;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
if ( file_exists( \Memberhub::base_dir() . 'input-fields.php' ) ) {
	include_once \Memberhub::base_dir() . 'input-fields.php';
}

$plans      = Plans::get_all_packages( $subscriptions );
$ids        = array_keys( $plans );
$mh_sym     = Helper::currency_symbol();
$mh_palette = array( '#1a56db', '#7c3aed', '#059669', '#d97706', '#db2777', '#0891b2' );

// Stripe / PayPal: the button opens the payment modal instead of adding to the WooCommerce cart.
$mh_settings  = Helper::get_settings();
$mh_gateway   = $mh_settings['payment_gateway'] ?? 'woocommerce';
$mh_use_modal = in_array( $mh_gateway, array( 'stripe', 'paypal' ), true );

// Load each plan once; selector shows plain plan names.
$mh_pkg_suffix = array();
$mh_plan_data = array();
$mh_choice    = array();
foreach ( $ids as $id ) {
	$mh_plan_data[ $id ] = Plans::get_plan( $id );
	$mh_choice[ $id ]    = $mh_plan_data[ $id ]['plan_name'];
}

/**
 * Format an amount with the store currency.
 */
$mh_money = static function ( $amount ) use ( $mh_sym ) {
	$amount = (float) $amount;
	$dec    = ( floor( $amount ) == $amount ) ? 0 : 2; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
	return $mh_sym . number_format_i18n( $amount, $dec );
};
?>
<form method="post" class="reg-form form-block mh-rf<?php echo $mh_use_modal ? ' mhp-gw-form' : ''; ?>" action="<?php echo esc_url( get_permalink() ); ?>" data-gateway="<?php echo esc_attr( $mh_gateway ); ?>">
	<?php do_action( 'memberhub/subscription-reg-form/before' ); ?>

	<?php if ( empty( $ids ) ) : ?>
		<p class="mh-rf__empty"><?php esc_html_e( 'No subscriptions are available right now.', 'memberhub' ); ?></p>
	<?php else : ?>

	<div class="mh-rf__layout">

		<!-- Media column -->
		<div class="mh-rf__media">
			<?php
			foreach ( $ids as $idx => $id ) :
				$value     = $mh_plan_data[ $id ];
				$image_id  = absint( $value['plan_image'] );
				$image_url = $image_id ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
				$color     = $mh_palette[ $idx % count( $mh_palette ) ];
				?>
				<div class="mh-rf__image" data-plan="<?php echo absint( $id ); ?>"<?php echo 0 === $idx ? '' : ' hidden'; ?>>
					<?php if ( $image_url ) : ?>
						<?php
						echo wp_get_attachment_image(
							$image_id,
							'large',
							false,
							array(
								'class'   => 'mh-rf__img',
								'alt'     => esc_attr( $value['plan_name'] ),
								'loading' => 0 === $idx ? 'eager' : 'lazy',
							)
						);
						?>
					<?php else : ?>
						<div class="mh-rf__placeholder" style="--mh-rf-accent:<?php echo esc_attr( $color ); ?>">
							<span><?php echo esc_html( strtoupper( mb_substr( (string) $value['plan_name'], 0, 1 ) ) ); ?></span>
						</div>
					<?php endif; ?>
					<?php if ( ! empty( $value['plan_badge'] ) ) : ?>
						<span class="mh-rf__ribbon"><?php echo esc_html( $value['plan_badge'] ); ?></span>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<!-- Summary column -->
		<div class="mh-rf__summary">
			<?php
			foreach ( $ids as $idx => $id ) :
				$value    = $mh_plan_data[ $id ];
				$billing  = ! empty( $value['billing_type'] ) ? $value['billing_type'] : 'one_time';
				$price    = (float) $value['subscription_price'];
				$pkgs     = Plans::get_plan_packages( $id );
				$features = array();
				if ( ! empty( $value['plan_features'] ) ) {
					$dec = json_decode( $value['plan_features'], true );
					if ( is_array( $dec ) ) {
						$features = array_filter( array_map( 'trim', $dec ) );
					}
				}

				// Price line.
				$price_prefix = '';
				$price_amount = $price;
				$price_suffix = '';
				if ( ! empty( $pkgs ) ) {
					$price_amount = $pkgs[0]['price'];
					if ( 'recurring' === $billing ) {
						$interval     = max( 1, (int) $value['_subscription_period_interval'] );
						$period       = ! empty( $value['_subscription_period'] ) ? $value['_subscription_period'] : 'month';
						$price_suffix = '/ ' . ( $interval > 1 ? $interval . ' ' . $period . 's' : $period );
					}
				} elseif ( 'recurring' === $billing ) {
					// Price is the amount per billing period. Old plans may only have
					// the removed "Recurring Amount" field set, so fall back to it.
					$interval = max( 1, (int) $value['_subscription_period_interval'] );
					$period   = ! empty( $value['_subscription_period'] ) ? $value['_subscription_period'] : 'month';
					if ( (float) $price_amount <= 0 && (float) $value['_subscription_price'] > 0 ) {
						$price_amount = (float) $value['_subscription_price'];
					}
					$price_suffix = '/ ' . ( $interval > 1 ? $interval . ' ' . $period . 's' : $period );
				} elseif ( $price > 0 ) {
					$price_suffix = '/ ' . esc_html__( 'one-time', 'memberhub' );
				}

				$duration   = Plans::format_duration( $id );
				$signup_fee = (float) $value['signup_fee'];
				$trial_len  = (int) $value['free_trial_length'];
				// "days" → "day" for "7-day free trial".
				$mh_trial_unit = rtrim( strtolower( (string) ( $value['free_trial_period'] ?: 'days' ) ), 's' );
				$mh_pkg_suffix[ $id ] = ! empty( $pkgs ) ? $price_suffix : '';
				?>
				<div class="mh-rf__detail" data-plan="<?php echo absint( $id ); ?>"<?php echo 0 === $idx ? '' : ' hidden'; ?>>
					<?php if ( ! empty( $value['plan_badge'] ) ) : ?>
						<span class="mh-rf__badge"><?php echo esc_html( $value['plan_badge'] ); ?></span>
					<?php endif; ?>

					<h2 class="mh-rf__title"><?php echo esc_html( $value['plan_name'] ); ?></h2>

					<div class="mh-rf__price">
						<?php if ( $price_amount > 0 ) : ?>
							<span class="mh-rf__amount" data-base="<?php echo esc_attr( $price_amount ); ?>"><?php echo esc_html( $mh_money( $price_amount ) ); ?></span>
							<?php if ( $price_suffix ) : ?>
								<span class="mh-rf__period"><?php echo esc_html( $price_suffix ); ?></span>
							<?php endif; ?>
						<?php else : ?>
							<span class="mh-rf__amount"><?php esc_html_e( 'Free', 'memberhub' ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( $trial_len > 0 && $price_amount > 0 ) : ?>
						<p class="mh-rf__trial-note">
							<?php
							echo wp_kses(
								sprintf(
									/* translators: 1: trial length, 2: trial unit (day/days, ...), 3: price, 4: billing period, e.g. "/ month". */
									$signup_fee > 0
										/* translators: 1: trial length, 2: trial unit, 3: price, 4: billing period. */
										? __( 'Only the sign-up fee today. Free for %1$d %2$s, then %3$s %4$s.', 'memberhub' )
										: __( 'Pay nothing today. Free for %1$d %2$s, then %3$s %4$s.', 'memberhub' ),
									$trial_len,
									esc_html( 1 === $trial_len ? $mh_trial_unit : $mh_trial_unit . 's' ),
									'<span class="mh-rf__trial-amount">' . esc_html( $mh_money( $price_amount ) ) . '</span>',
									esc_html( $price_suffix )
								),
								array( 'span' => array( 'class' => true ) )
							);
							?>
						</p>
					<?php endif; ?>

					<?php if ( $signup_fee > 0 || $trial_len > 0 || ( 'recurring' !== $billing && $duration && empty( $pkgs ) ) ) : ?>
						<ul class="mh-rf__meta">
							<?php if ( $trial_len > 0 ) : ?>
								<li class="mh-rf__meta-item mh-rf__meta-item--trial">
									<svg viewBox="0 0 20 20" width="14" height="14" aria-hidden="true"><path fill="currentColor" d="M10 2a8 8 0 1 0 0 16 8 8 0 0 0 0-16zm.75 4v3.69l2.53 2.53-1.06 1.06-2.97-2.97V6h1.5z"/></svg>
									<?php
									/* translators: 1: trial length, 2: trial unit (day, week, month) */
									echo esc_html( sprintf( __( '%1$d-%2$s free trial', 'memberhub' ), $trial_len, $mh_trial_unit ) );
									?>
								</li>
							<?php endif; ?>
							<?php if ( $signup_fee > 0 ) : ?>
								<li class="mh-rf__meta-item mh-rf__meta-item--fee">
									<?php
									/* translators: %s: sign-up fee */
									echo esc_html( sprintf( __( '%s sign-up fee', 'memberhub' ), $mh_money( $signup_fee ) ) );
									?>
								</li>
							<?php endif; ?>
							<?php if ( 'recurring' !== $billing && $duration && empty( $pkgs ) ) : ?>
								<li class="mh-rf__meta-item">
									<?php
									/* translators: %s: access duration */
									echo esc_html( sprintf( __( 'Access: %s', 'memberhub' ), wp_strip_all_tags( $duration ) ) );
									?>
								</li>
							<?php endif; ?>
						</ul>
					<?php endif; ?>

					<?php if ( ! empty( $value['description'] ) ) : ?>
						<div class="mh-rf__desc"><?php echo wp_kses_post( wpautop( $value['description'] ) ); ?></div>
					<?php endif; ?>

					<?php if ( ! empty( $features ) ) : ?>
						<ul class="mh-rf__features">
							<?php foreach ( $features as $feature ) : ?>
								<li>
									<svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="M8.1 13.6 4.5 10l-1.4 1.4 5 5 9-9-1.4-1.4z"/></svg>
									<span><?php echo esc_html( $feature ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>

				<?php // Data hooks read by public.js. ?>
				<div class="id-<?php echo esc_attr( $value['ID'] ); ?>" data-id="<?php echo esc_attr( $value['ID'] ); ?>"></div>
				<div class="price-<?php echo esc_attr( $value['ID'] ); ?>" data-price="<?php echo esc_attr( $value['price'] ); ?>"></div>
				<div class="plan_name-<?php echo esc_attr( $value['ID'] ); ?>" data-plan_name="<?php echo esc_attr( $value['plan_name'] ); ?>"></div>
				<div class="plan-desc-<?php echo esc_attr( $value['ID'] ); ?>" data-desc=""></div>
			<?php endforeach; ?>

			<div class="mh-rf__buy">
				<?php if ( count( $plans ) > 1 ) : ?>
					<div class="mh-rf__choose">
						<?php
						if ( file_exists( \Memberhub::template_dir() . 'reg-form/templates/templates.php' ) ) {
							include \Memberhub::template_dir() . 'reg-form/templates/templates.php';
						}
						?>
					</div>
				<?php else : ?>
					<input type="hidden" class="package" value="<?php echo esc_attr( key( $plans ) ); ?>">
				<?php endif; ?>

				<?php
				foreach ( $ids as $id ) :
					$mh_pkgs = Plans::get_plan_packages( $id );
					if ( empty( $mh_pkgs ) ) {
						continue;
					}
					?>
					<div class="mh-reg-pkgs" data-plan="<?php echo absint( $id ); ?>" hidden>
						<div class="mh-reg-pkgs__label"><?php esc_html_e( 'Choose a package', 'memberhub' ); ?></div>
						<?php foreach ( $mh_pkgs as $pi => $pkg ) : ?>
							<label class="mh-reg-pkg<?php echo 0 === $pi ? ' is-selected' : ''; ?>">
								<input type="radio" class="mh-reg-pkg__radio" name="mh_reg_pkg_<?php echo absint( $id ); ?>"
									value="<?php echo esc_attr( $pkg['price'] ); ?>"
									data-name="<?php echo esc_attr( $pkg['name'] ); ?>"
									<?php checked( 0, $pi ); ?>>
								<span class="mh-reg-pkg__name">
									<?php echo esc_html( $pkg['name'] ); ?>
									<?php if ( $pkg['badge'] ) : ?>
										<span class="mh-reg-pkg__badge"><?php echo esc_html( $pkg['badge'] ); ?></span>
									<?php endif; ?>
								</span>
								<span class="mh-reg-pkg__price"><?php echo esc_html( $mh_money( $pkg['price'] ) ); ?><?php if ( ! empty( $mh_pkg_suffix[ $id ] ) ) : ?> <small class="mh-reg-pkg__period"><?php echo esc_html( $mh_pkg_suffix[ $id ] ); ?></small><?php endif; ?></span>
							</label>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>

				<input type="hidden" name="package_id" id="id" value=""/>
				<input type="hidden" name="quantity" id="quantity" value="1"/>
				<input type="hidden" name="package_price" id="price" value=""/>
				<input type="hidden" name="plan_name" id="plan_name" value=""/>

				<button type="submit" name="add-to-cart" value="" class="button button-primary mh-rf__cta" id="add-to-cart">
					<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M6 6h15l-1.5 9h-12zM6 6 5 3H2m5 18a1 1 0 1 0 0-2 1 1 0 0 0 0 2zm11 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg>
					<span><?php echo ! empty( $button_text ) ? esc_html( $button_text ) : ( $mh_use_modal ? esc_html__( 'Subscribe Now', 'memberhub' ) : esc_html__( 'Add to Cart', 'memberhub' ) ); ?></span>
				</button>

				<p class="mh-rf__secure">
					<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4"/></svg>
					<?php esc_html_e( 'Secure checkout. Access starts right after payment.', 'memberhub' ); ?>
				</p>
			</div>
		</div>
	</div>

	<?php endif; ?>

	<?php do_action( 'memberhub/subscription-reg-form/after' ); ?>
</form>
<?php
if ( $mh_use_modal && ! empty( $ids ) ) {
	Helper::get_template( 'gateway-modal.php' );
}
