<?php
/**
 * Subscription plans list template.
 *
 * Override by placing this file at: {theme}/memberhub/subscription-page.php
 *
 * @var int $columns Number of columns (from [memberhub_plans columns="3"]).
 */

defined( 'ABSPATH' ) || exit;

use Membership\Core\Models\Plans as PlansModel;
use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$columns = isset( $columns ) ? absint( $columns ) : 3;
$plans   = PlansModel::get_all_plans( -1, false );

if ( empty( $plans ) ) {
	return;
}
?>
<div class="mh-plans-list" style="--mh-columns: <?php echo esc_attr( $columns ); ?>">
	<?php foreach ( $plans as $plan ) :
		if ( empty( $plan['plan_name'] ) ) continue;

		$price    = ! empty( $plan['subscription_price'] ) ? $plan['subscription_price'] : ( ! empty( $plan['_subscription_price'] ) ? $plan['_subscription_price'] : '' );
		$period   = ! empty( $plan['period'] ) ? $plan['period'] : ( ! empty( $plan['_subscription_period'] ) ? $plan['_subscription_period'] : '' );
		$interval = ! empty( $plan['_subscription_period_interval'] ) && $plan['_subscription_period_interval'] > 1 ? $plan['_subscription_period_interval'] . ' ' : '';
		$desc     = ! empty( $plan['description'] ) ? $plan['description'] : '';
	?>
	<div class="mh-plan-card">
		<div class="mh-plan-card-header">
			<h3 class="mh-plan-card-name"><?php echo esc_html( $plan['plan_name'] ); ?></h3>
			<?php if ( $price ) : ?>
			<div class="mh-plan-card-price">
				<span class="mh-plan-card-amount"><?php echo esc_html( Helper::currency_symbol() . $price ); ?></span>
				<?php if ( $period ) : ?>
				<span class="mh-plan-card-period"><?php echo esc_html( '/ ' . $interval . $period ); ?></span>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php if ( $desc ) : ?>
		<div class="mh-plan-card-desc"><?php echo wp_kses_post( $desc ); ?></div>
		<?php endif; ?>
		<div class="mh-plan-card-footer">
			<?php echo do_shortcode( '[reg_form subscriptions="' . esc_attr( $plan['ID'] ) . '"]' ); ?>
		</div>
	</div>
	<?php endforeach; ?>
</div>
