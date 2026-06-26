<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Core\Models\Plans;
use Membership\Utils\Helper;

if ( file_exists( Memberhub::base_dir() . 'input-fields.php' ) ) {
	include_once Memberhub::base_dir() . 'input-fields.php';
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
extract( Helper::instance()->get_settings() );
$plan_id = isset( $_GET['plan_id'] ) ? absint( wp_unslash( $_GET['plan_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$plan    = Plans::get_plan( $plan_id );
extract( $plan );

$is_new           = $plan_id === '';
$page_title       = $is_new
	? esc_html__( 'Add New Plan', 'memberhub' )
	: esc_html__( 'Edit Plan', 'memberhub' ) . ': ' . esc_html( $plan_name );
$breadcrumb_label = $is_new ? esc_html__( 'Add New', 'memberhub' ) : esc_html( $plan_name );
$hide_woo_modules = Helper::hide_block( 'woo_modules' );

$mh_categories = get_option( 'mh_plan_categories', array() );

$billing_periods = array(
	'day'   => esc_html__( 'Daily', 'memberhub' ),
	'month' => esc_html__( 'Monthly', 'memberhub' ),
	'year'  => esc_html__( 'Yearly', 'memberhub' ),
);
$duration_periods = array(
	'day'   => esc_html__( 'Day(s)', 'memberhub' ),
	'month' => esc_html__( 'Month(s)', 'memberhub' ),
	'year'  => esc_html__( 'Year(s)', 'memberhub' ),
);
$trial_periods = array(
	'days'   => esc_html__( 'Days', 'memberhub' ),
	'weeks'  => esc_html__( 'Weeks', 'memberhub' ),
	'months' => esc_html__( 'Months', 'memberhub' ),
);

$features_arr = array();
if ( ! empty( $plan_features ) ) {
	$decoded = json_decode( $plan_features, true );
	if ( is_array( $decoded ) ) {
		$features_arr = $decoded;
	}
}

$show_recurring = ( $billing_type === 'recurring' ) ? '' : 'd-none';
$show_onetime   = ( $billing_type !== 'recurring' ) ? '' : 'd-none';
$show_customize = ( $access_level === 'customize' ) ? '' : 'd-none';

$active_modules = Helper::membership_modules();
?>
<div class="mh-plan-page">

	<div class="mh-breadcrumb">
		<a href="<?php echo esc_url( admin_url() . 'admin.php?page=um-plans' ); ?>"><?php esc_html_e( 'Plans', 'memberhub' ); ?></a>
		<span class="mh-bc-sep">&rsaquo;</span>
		<span><?php echo esc_html( $breadcrumb_label ); ?></span>
	</div>

	<div class="mh-page-header">
		<div class="mh-page-header__info">
			<h1 class="mh-page-title"><?php echo esc_html( $page_title ); ?></h1>
			<?php if ( $is_new ) : ?>
			<p class="mh-page-desc"><?php esc_html_e( 'Create a new membership plan and configure access, pricing, and features.', 'memberhub' ); ?></p>
			<?php endif; ?>
		</div>
		<div class="mh-page-actions">
			<a href="https://wpbens.com/docs/memberhub/" target="_blank" class="button mh-help-btn">
				<span class="dashicons dashicons-editor-help"></span>
				<?php esc_html_e( 'Need help?', 'memberhub' ); ?>
			</a>
			<button type="submit" form="membership-settings" class="button button-primary plan-btn admin-button">
				<?php esc_html_e( 'Save Plan', 'memberhub' ); ?>
			</button>
		</div>
	</div>

	<form id="membership-settings" class="membership-plan new-plan">

		<input type="hidden" name="ID" id="ID" value="<?php echo esc_attr( $ID ); ?>">
		<input type="hidden" name="membership_plans" id="membership_plans" value="membership_plans">
		<input type="hidden" name="_subscription_period_interval" id="_subscription_period_interval"
			value="<?php echo esc_attr( $_subscription_period_interval ?: 1 ); ?>">

		<?php
		// Always set level_type hidden — prefer woo_modules if WooCommerce present, else first available
		$auto_level = isset( $active_modules['woo_modules'] ) ? 'woo_modules' : array_key_first( $active_modules );
		$level_type_val = ! empty( $level_type ) ? $level_type : $auto_level;
		?>
		<input type="hidden" name="level_type" id="level_type" value="<?php echo esc_attr( $level_type_val ); ?>">

		<div class="mh-plan-grid">

			<!-- LEFT COLUMN -->
			<div class="mh-plan-col">

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Plan Details', 'memberhub' ); ?></div>
					<div class="mh-card-body">

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="plan_name"><?php esc_html_e( 'Plan Name', 'memberhub' ); ?></label>
							<input type="text" id="plan_name" name="plan_name"
								value="<?php echo esc_attr( $plan_name ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. Pro Plan', 'memberhub' ); ?>"
								class="mh-input" required>
						</div>

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="plan_slug"><?php esc_html_e( 'Plan Slug', 'memberhub' ); ?></label>
							<input type="text" id="plan_slug" name="plan_slug"
								value="<?php echo esc_attr( $plan_slug ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. pro-plan', 'memberhub' ); ?>"
								class="mh-input"
								<?php echo ! $is_new ? 'readonly' : ''; ?>>
							<span class="mh-field-hint">
								<?php esc_html_e( 'URL-friendly version of the name.', 'memberhub' ); ?>
								<?php if ( ! $is_new ) : ?>
								<?php esc_html_e( 'This cannot be changed later.', 'memberhub' ); ?>
								<?php endif; ?>
							</span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="description"><?php esc_html_e( 'Description', 'memberhub' ); ?></label>
							<textarea id="description" name="description" rows="4"
								placeholder="<?php esc_attr_e( 'Describe the plan and its benefits...', 'memberhub' ); ?>"
								class="mh-textarea"><?php echo esc_textarea( $description ); ?></textarea>
							<span class="mh-field-hint"><?php esc_html_e( 'This description will be shown on the pricing page.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="plan_category"><?php esc_html_e( 'Plan Category', 'memberhub' ); ?></label>
							<select id="plan_category" name="plan_category" class="mh-select">
								<option value=""><?php esc_html_e( 'Select a category (optional)', 'memberhub' ); ?></option>
								<?php foreach ( $mh_categories as $cat ) :
									$cat_id   = is_array( $cat ) && isset( $cat['id'] ) ? $cat['id'] : '';
									$cat_name = is_array( $cat ) && isset( $cat['name'] ) ? $cat['name'] : ( is_string( $cat ) ? $cat : '' );
								?>
								<option value="<?php echo esc_attr( $cat_id ); ?>" <?php selected( $plan_category, $cat_id ); ?>><?php echo esc_html( $cat_name ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="mh-field-hint"><?php esc_html_e( 'Help organize your plans.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="plan_badge"><?php esc_html_e( 'Plan Badge', 'memberhub' ); ?></label>
							<input type="text" id="plan_badge" name="plan_badge"
								value="<?php echo esc_attr( $plan_badge ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. Most Popular', 'memberhub' ); ?>"
								class="mh-input">
							<span class="mh-field-hint"><?php esc_html_e( 'Optional label to highlight this plan.', 'memberhub' ); ?></span>
						</div>

					</div>
				</div><!-- Plan Details -->

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Plan Features', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<p class="mh-card-desc"><?php esc_html_e( 'Add features or benefits included in this plan.', 'memberhub' ); ?></p>
						<input type="hidden" id="plan_features" name="plan_features"
							value="<?php echo esc_attr( $plan_features ); ?>">
						<ul class="mh-features-list" id="mh-features-list">
							<?php foreach ( $features_arr as $feat ) : ?>
							<li class="mh-feature-item">
								<span class="dashicons dashicons-menu-alt2 mh-drag-handle"></span>
								<input type="text" class="mh-feature-input mh-input"
									value="<?php echo esc_attr( $feat ); ?>"
									placeholder="<?php esc_attr_e( 'Feature description...', 'memberhub' ); ?>">
								<button type="button" class="mh-feature-remove button-link">&times;</button>
							</li>
							<?php endforeach; ?>
						</ul>
						<button type="button" id="mh-add-feature" class="button">
							<span class="mh-add-icon">+</span>
							<?php esc_html_e( 'Add Feature', 'memberhub' ); ?>
						</button>
					</div>
				</div><!-- Plan Features -->

			</div><!-- left column -->

			<!-- RIGHT COLUMN -->
			<div class="mh-plan-col mh-plan-col--aside">

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Pricing', 'memberhub' ); ?></div>
					<div class="mh-card-body">

						<div class="mh-field-group">
							<label class="mh-label" for="billing_type"><?php esc_html_e( 'Billing Type', 'memberhub' ); ?></label>
							<select id="billing_type" name="billing_type" class="mh-select">
								<option value="recurring" <?php selected( $billing_type, 'recurring' ); ?>><?php esc_html_e( 'Recurring', 'memberhub' ); ?></option>
								<option value="one_time"  <?php selected( $billing_type, 'one_time' ); ?>><?php esc_html_e( 'One-time', 'memberhub' ); ?></option>
							</select>
						</div>

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="subscription_price"><?php esc_html_e( 'Price', 'memberhub' ); ?></label>
							<div class="mh-input-prefix-wrap">
								<span class="mh-input-prefix">$</span>
								<input type="number" id="subscription_price" name="subscription_price"
									value="<?php echo esc_attr( $subscription_price !== '' ? $subscription_price : '0.00' ); ?>"
									step="0.01" min="0" class="mh-input mh-input--has-prefix">
							</div>
						</div>

						<div class="mh-field-group mh-billing-period-wrap <?php echo esc_attr( $show_recurring ); ?>">
							<label class="mh-label" for="_subscription_period"><?php esc_html_e( 'Billing Period', 'memberhub' ); ?></label>
							<select id="_subscription_period" name="_subscription_period" class="mh-select">
								<?php foreach ( $billing_periods as $bk => $bl ) : ?>
								<option value="<?php echo esc_attr( $bk ); ?>" <?php selected( $_subscription_period, $bk ); ?>><?php echo esc_html( $bl ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="signup_fee"><?php esc_html_e( 'Signup Fee', 'memberhub' ); ?></label>
							<div class="mh-input-prefix-wrap">
								<span class="mh-input-prefix">$</span>
								<input type="number" id="signup_fee" name="signup_fee"
									value="<?php echo esc_attr( $signup_fee !== '' ? $signup_fee : '' ); ?>"
									step="0.01" min="0" class="mh-input mh-input--has-prefix" placeholder="0.00">
							</div>
							<span class="mh-field-hint"><?php esc_html_e( 'One-time fee charged at signup (optional).', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="free_trial_length"><?php esc_html_e( 'Free Trial', 'memberhub' ); ?></label>
							<div class="mh-trial-pair">
								<input type="number" id="free_trial_length" name="free_trial_length"
									value="<?php echo esc_attr( $free_trial_length !== '' ? $free_trial_length : '0' ); ?>"
									min="0" class="mh-input">
								<select id="free_trial_period" name="free_trial_period" class="mh-select">
									<?php foreach ( $trial_periods as $tk => $tl ) : ?>
									<option value="<?php echo esc_attr( $tk ); ?>" <?php selected( $free_trial_period, $tk ); ?>><?php echo esc_html( $tl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<span class="mh-field-hint"><?php esc_html_e( 'Offer a free trial for this plan (optional).', 'memberhub' ); ?></span>
						</div>

						<!-- Recurring billing details -->
						<div class="mh-recurring-detail <?php echo esc_attr( $show_recurring ); ?>">
							<div class="mh-field-group">
								<label class="mh-label" for="_subscription_price"><?php esc_html_e( 'Recurring Amount', 'memberhub' ); ?></label>
								<div class="mh-input-prefix-wrap">
									<span class="mh-input-prefix">$</span>
									<input type="number" id="_subscription_price" name="_subscription_price"
										value="<?php echo esc_attr( $_subscription_price ?: '' ); ?>"
										step="0.01" min="0" class="mh-input mh-input--has-prefix" placeholder="0.00">
								</div>
								<span class="mh-field-hint"><?php esc_html_e( 'Amount billed each period after the initial payment.', 'memberhub' ); ?></span>
							</div>
							<div class="mh-field-group">
								<label class="mh-label" for="_subscription_length"><?php esc_html_e( 'Stop Renewing After', 'memberhub' ); ?></label>
								<div class="mh-input-suffix-wrap">
									<input type="number" id="_subscription_length" name="_subscription_length"
										value="<?php echo esc_attr( $_subscription_length ?: '' ); ?>"
										min="0" class="mh-input mh-input--has-suffix" placeholder="0">
									<span class="mh-input-suffix"><?php esc_html_e( 'month(s)', 'memberhub' ); ?></span>
								</div>
								<span class="mh-field-hint"><?php esc_html_e( 'Leave blank for indefinite renewal.', 'memberhub' ); ?></span>
							</div>
						</div>

						<!-- One-time expiration settings -->
						<div class="mh-onetime-detail <?php echo esc_attr( $show_onetime ); ?>">
							<div class="mh-field-group">
								<label class="mh-label"><?php esc_html_e( 'Plan Duration', 'memberhub' ); ?></label>
								<div class="mh-trial-pair">
									<input type="number" id="duration" name="duration"
										value="<?php echo esc_attr( $duration ?: '' ); ?>"
										min="0" class="mh-input" placeholder="0">
									<select id="period" name="period" class="mh-select">
										<?php foreach ( $duration_periods as $dk => $dl ) : ?>
										<option value="<?php echo esc_attr( $dk ); ?>" <?php selected( $period, $dk ); ?>><?php echo esc_html( $dl ); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
								<span class="mh-field-hint"><?php esc_html_e( 'Leave blank for unlimited access.', 'memberhub' ); ?></span>
							</div>
							<div class="mh-field-group">
								<label class="mh-label" for="expire_date"><?php esc_html_e( 'Subscription Expiry Date', 'memberhub' ); ?></label>
								<div class="mh-input-icon-wrap">
									<span class="mh-input-icon dashicons dashicons-calendar-alt"></span>
									<input type="text" id="expire_date" name="expire_date"
										class="mh-input mh-input--has-icon mh-flatpickr-date"
										value="<?php echo esc_attr( $expire_date ); ?>"
										placeholder="<?php esc_attr_e( 'MM/DD/YYYY', 'memberhub' ); ?>">
								</div>
								<span class="mh-field-hint"><?php esc_html_e( 'Fixed date when all memberships on this plan expire. Overrides duration.', 'memberhub' ); ?></span>
							</div>
						</div>

						<!-- Kept hidden for JS backward compat — synced from billing_type -->
						<div style="display:none">
							<input type="checkbox" id="recurring_subscription" name="recurring_subscription"
								value="recurring_subscription"
								<?php checked( $recurring_subscription, 'yes' ); ?>>
						</div>

					</div>
				</div><!-- Pricing -->

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Access & Permissions', 'memberhub' ); ?></div>
					<div class="mh-card-body">

						<div class="mh-field-group">
							<label class="mh-label"><?php esc_html_e( 'Access Level', 'memberhub' ); ?></label>

							<label class="mh-radio-option <?php echo $access_level === 'full' ? 'mh-radio-option--active' : ''; ?>" for="access_level_full">
								<input type="radio" name="access_level" id="access_level_full" value="full"
									<?php checked( $access_level, 'full' ); ?>>
								<div class="mh-radio-content">
									<strong><?php esc_html_e( 'This plan has full access', 'memberhub' ); ?></strong>
									<span><?php esc_html_e( 'Members get access to all content allowed by their plan.', 'memberhub' ); ?></span>
								</div>
							</label>

							<label class="mh-radio-option <?php echo $access_level === 'customize' ? 'mh-radio-option--active' : ''; ?>" for="access_level_customize">
								<input type="radio" name="access_level" id="access_level_customize" value="customize"
									<?php checked( $access_level, 'customize' ); ?>>
								<div class="mh-radio-content">
									<strong><?php esc_html_e( 'Customize access', 'memberhub' ); ?></strong>
									<span><?php esc_html_e( 'Choose specific content, courses, or categories this plan can access.', 'memberhub' ); ?></span>
								</div>
							</label>
						</div>

						<div class="mh-customize-access <?php echo esc_attr( $show_customize ); ?>">

							<!-- Content Restriction toggle -->
							<div class="mh-restrict-toggle-row">
								<div class="mh-restrict-toggle-header">
									<label class="input-section custom-switcher">
										<input type="checkbox" id="content_restriction" name="content_restriction"
											value="content_restriction" class="switcher-ui-toggle mh-restrict-toggle"
											data-target="mh-content-panel"
											<?php checked( $content_restriction, 'content_restriction' ); ?>>
										<span class="slider round"></span>
									</label>
									<div class="mh-restrict-toggle-info">
										<strong><?php esc_html_e( 'Content Restriction', 'memberhub' ); ?></strong>
										<span class="mh-field-hint"><?php esc_html_e( 'Restrict posts, pages, and categories.', 'memberhub' ); ?></span>
									</div>
								</div>
								<div id="mh-content-panel" class="mh-restrict-panel <?php echo $content_restriction === 'content_restriction' ? '' : 'd-none'; ?>">
									<?php if ( file_exists( Memberhub::modules_dir() . 'plans/types/wp-modules.php' ) ) :
										include Memberhub::modules_dir() . 'plans/types/wp-modules.php';
									endif; ?>
								</div>
							</div>

							<?php if ( ! $hide_woo_modules ) : ?>
							<!-- WooCommerce Restriction toggle -->
							<div class="mh-restrict-toggle-row">
								<div class="mh-restrict-toggle-header">
									<label class="input-section custom-switcher">
										<input type="checkbox" id="woo_restriction" name="woo_restriction"
											value="woo_restriction" class="switcher-ui-toggle mh-restrict-toggle"
											data-target="mh-woo-panel"
											<?php checked( $woo_restriction, 'woo_restriction' ); ?>>
										<span class="slider round"></span>
									</label>
									<div class="mh-restrict-toggle-info">
										<strong><?php esc_html_e( 'WooCommerce Product Restriction', 'memberhub' ); ?></strong>
										<span class="mh-field-hint"><?php esc_html_e( 'Control product access and visibility for non-members.', 'memberhub' ); ?></span>
									</div>
								</div>
								<div id="mh-woo-panel" class="mh-restrict-panel <?php echo $woo_restriction === 'woo_restriction' ? '' : 'd-none'; ?>">
									<?php if ( file_exists( Memberhub::modules_dir() . 'plans/types/woo-modules.php' ) ) :
										include Memberhub::modules_dir() . 'plans/types/woo-modules.php';
									endif; ?>
								</div>
							</div>
							<?php endif; ?>

						</div>

					</div>
				</div><!-- Access & Permissions -->

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Status', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<div class="mh-status-row">
							<div class="mh-status-info">
								<strong><?php esc_html_e( 'Active', 'memberhub' ); ?></strong>
								<span class="mh-field-hint"><?php esc_html_e( 'Inactive plans are hidden from the pricing page.', 'memberhub' ); ?></span>
							</div>
							<label class="input-section custom-switcher">
								<input type="checkbox" id="status" name="status" value="status"
									class="switcher-ui-toggle"
									<?php checked( $status, 'yes' ); ?>>
								<span class="slider round"></span>
							</label>
						</div>
					</div>
				</div><!-- Status -->

			</div><!-- right column -->

		</div><!-- .mh-plan-grid -->

		<script>
		(function($){
			function syncBillingType(animate) {
				var bt = $('#billing_type').val();
				var isRecurring = (bt === 'recurring');
				$('#recurring_subscription').prop('checked', isRecurring);
				if (isRecurring) {
					if (animate) {
						$('.mh-recurring-detail').removeClass('d-none').hide().slideDown(200);
						$('.mh-onetime-detail').slideUp(200, function(){ $(this).addClass('d-none'); });
					} else {
						$('.mh-recurring-detail').removeClass('d-none');
						$('.mh-onetime-detail').addClass('d-none');
					}
					$('.mh-billing-period-wrap').removeClass('d-none');
				} else {
					if (animate) {
						$('.mh-onetime-detail').removeClass('d-none').hide().slideDown(200);
						$('.mh-recurring-detail').slideUp(200, function(){ $(this).addClass('d-none'); });
					} else {
						$('.mh-onetime-detail').removeClass('d-none');
						$('.mh-recurring-detail').addClass('d-none');
					}
					$('.mh-billing-period-wrap').addClass('d-none');
				}
			}
			$('#billing_type').on('change', function(){ syncBillingType(true); });
			syncBillingType(false);

			$('input[name="access_level"]').on('change', function(){
				if ($(this).val() === 'customize') {
					$('.mh-customize-access').removeClass('d-none').hide().slideDown(200);
				} else {
					$('.mh-customize-access').slideUp(200, function(){ $(this).addClass('d-none'); });
				}
				$('.mh-radio-option').removeClass('mh-radio-option--active');
				$(this).closest('.mh-radio-option').addClass('mh-radio-option--active');
			});

			// Restriction sub-panel toggles
			$(document).on('change', '.mh-restrict-toggle', function(){
				var target = '#' + $(this).data('target');
				if ($(this).is(':checked')) {
					$(target).removeClass('d-none').hide().slideDown(200);
				} else {
					$(target).slideUp(200, function(){ $(this).addClass('d-none'); });
				}
			});

			<?php if ( $is_new ) : ?>
			var slugManual = false;
			$('#plan_name').on('input', function(){
				if (!slugManual) {
					var slug = $(this).val()
						.toLowerCase()
						.replace(/[^a-z0-9\s-]/g, '')
						.trim()
						.replace(/\s+/g, '-')
						.replace(/-+/g, '-');
					$('#plan_slug').val(slug);
				}
			});
			$('#plan_slug').on('input', function(){ slugManual = true; });
			<?php endif; ?>

			function serializeFeatures() {
				var features = [];
				$('#mh-features-list .mh-feature-input').each(function(){
					var val = $.trim($(this).val());
					if (val) features.push(val);
				});
				$('#plan_features').val(JSON.stringify(features));
			}

			$(document).on('click', '#mh-add-feature', function(){
				var item = '<li class="mh-feature-item">'
					+ '<span class="dashicons dashicons-menu-alt2 mh-drag-handle"></span>'
					+ '<input type="text" class="mh-feature-input mh-input" placeholder="<?php echo esc_js( esc_html__( 'Feature description...', 'memberhub' ) ); ?>">'
					+ '<button type="button" class="mh-feature-remove button-link">&times;</button>'
					+ '</li>';
				$('#mh-features-list').append(item);
				$('#mh-features-list .mh-feature-input:last').focus();
			});

			$(document).on('click', '.mh-feature-remove', function(){
				$(this).closest('.mh-feature-item').remove();
				serializeFeatures();
			});

			$(document).on('input', '.mh-feature-input', serializeFeatures);

			$('#membership-settings').on('submit', function(){
				serializeFeatures();
			});
		}(jQuery));
		</script>

	</form>
</div>
