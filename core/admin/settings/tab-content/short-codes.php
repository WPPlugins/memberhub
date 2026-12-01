<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Core\Models\Plans as PlansModel;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
// Every active plan — not only WooCommerce ones, so Stripe/PayPal sites list theirs too.
$shortcode_plans = PlansModel::get_all_packages();
?>
<div class="mh-set-card">
	<div class="mh-set-builder shortcode-block" data-name="reg_form">
		<div class="mh-set-builder-fields">
			<div class="mh-set-field shortcode_value">
				<label class="mh-set-label" for="template"><?php esc_html_e( 'Form style', 'memberhub' ); ?></label>
				<select name="template" id="template" data-option="template">
					<?php
					$template_kinds = array(
						1 => __( 'plan dropdown', 'memberhub' ),
						2 => __( 'plan radio buttons', 'memberhub' ),
						3 => __( 'plan select options', 'memberhub' ),
					);
					foreach ( $template_kinds as $template_no => $template_kind ) :
						?>
						<option value="<?php echo esc_attr( $template_no ); ?>">
							<?php
							/* translators: 1: template number, 2: how plans are picked */
							printf( esc_html__( 'Template %1$d — %2$s', 'memberhub' ), (int) $template_no, esc_html( $template_kind ) );
							?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="mh-set-field shortcode_value">
				<label class="mh-set-label" for="short_code_module"><?php esc_html_e( 'Plans to show', 'memberhub' ); ?></label>
				<select name="short_code_module" id="short_code_module" data-option="subscriptions" multiple>
					<?php foreach ( $shortcode_plans as $plan_id => $plan_name ) : ?>
						<option value="<?php echo esc_attr( $plan_id ); ?>"><?php echo esc_html( $plan_name ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="mh-set-hint"><?php esc_html_e( 'Leave empty to show all plans.', 'memberhub' ); ?></p>
			</div>
		</div>

		<div class="mh-set-field">
			<label class="mh-set-label" for="full_input"><?php esc_html_e( 'Your shortcode', 'memberhub' ); ?></label>
			<div class="mh-set-copy">
				<input type="text" id="full_input" class="full_input" value="<?php echo esc_attr( "[reg_form subscriptions='']" ); ?>" readonly />
				<button type="button" class="mh-set-copy-btn generate-block" id="reg-form" data-copied="<?php esc_attr_e( 'Copied!', 'memberhub' ); ?>">
					<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
					<span><?php esc_html_e( 'Copy', 'memberhub' ); ?></span>
				</button>
			</div>
		</div>
	</div>
</div>
