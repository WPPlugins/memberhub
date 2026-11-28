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

$is_new           = 0 === $plan_id;
$page_title       = $is_new
	? esc_html__( 'Add New Subscription', 'memberhub' )
	: esc_html__( 'Edit Subscription', 'memberhub' ) . ': ' . esc_html( $plan_name );
$breadcrumb_label = $is_new ? esc_html__( 'Add New', 'memberhub' ) : esc_html( $plan_name );
$hide_woo_modules = Helper::hide_block( 'woo_modules' );

$mh_categories = get_option( 'mh_plan_categories', array() );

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

$is_pro_billing = class_exists( 'MemberHubPro' );
if ( ! $is_pro_billing && $billing_type === 'recurring' ) {
	$billing_type = 'one_time'; // force downgrade for free users
}
$show_recurring = ( $billing_type === 'recurring' ) ? '' : 'd-none';
$show_onetime   = ( $billing_type !== 'recurring' ) ? '' : 'd-none';

$active_modules = Helper::membership_modules();
?>
<div class="mh-plan-page">

	<div class="mh-breadcrumb">
		<a href="<?php echo esc_url( admin_url() . 'admin.php?page=um-plans' ); ?>"><?php esc_html_e( 'Subscriptions', 'memberhub' ); ?></a>
		<span class="mh-bc-sep">&rsaquo;</span>
		<span><?php echo esc_html( $breadcrumb_label ); ?></span>
	</div>

	<div class="mh-page-header">
		<div class="mh-page-header__info">
			<h1 class="mh-page-title"><?php echo esc_html( $page_title ); ?></h1>
			<?php if ( $is_new ) : ?>
			<p class="mh-page-desc"><?php esc_html_e( 'Create a new subscription and configure access, pricing, and features.', 'memberhub' ); ?></p>
			<?php endif; ?>
		</div>
		<div class="mh-page-actions">
			<span class="mh-save-notice" id="mh-save-notice" role="status" aria-live="polite" hidden>
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<span class="mh-save-notice__text"><?php esc_html_e( 'Subscription saved.', 'memberhub' ); ?></span>
			</span>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-plans' ) ); ?>" class="mh-help-btn mh-back-btn">
				<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'Back', 'memberhub' ); ?>
			</a>
			<a href="https://wpbens.com/docs/memberhub/subscription/level/" target="_blank" class="mh-help-btn" rel="noopener">
				<span class="dashicons dashicons-editor-help"></span>
				<?php esc_html_e( 'Need help?', 'memberhub' ); ?>
			</a>
			<button type="submit" form="membership-settings" class="button button-primary plan-btn admin-button">
				<?php esc_html_e( 'Save Subscription', 'memberhub' ); ?>
			</button>
		</div>
	</div>

	<form id="membership-settings" class="membership-plan new-plan" novalidate>

		<input type="hidden" name="ID" id="ID" value="<?php echo esc_attr( $ID ); ?>">
		<input type="hidden" name="membership_plans" id="membership_plans" value="membership_plans">

		<?php
		// Always set level_type hidden — prefer woo_modules if WooCommerce present, else first available
		$auto_level = isset( $active_modules['woo_modules'] ) ? 'woo_modules' : array_key_first( $active_modules );
		$level_type_val = ! empty( $level_type ) ? $level_type : $auto_level;
		?>
		<input type="hidden" name="level_type" id="level_type" value="<?php echo esc_attr( $level_type_val ); ?>">

		<!-- Tab Nav -->
		<div class="mh-plan-tabs-nav">
			<button type="button" class="mh-tab-btn mh-tab-btn--active" data-tab="mh-tab-details">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
				<?php esc_html_e( 'Details', 'memberhub' ); ?>
			</button>
			<button type="button" class="mh-tab-btn" data-tab="mh-tab-multilevel">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
				<?php esc_html_e( 'Multi-level', 'memberhub' ); ?>
				<?php if ( ! class_exists( 'MemberHubPro' ) ) : ?>
				<span class="mh-tab-pro-badge"><?php esc_html_e( 'PRO', 'memberhub' ); ?></span>
				<?php endif; ?>
			</button>
			<button type="button" class="mh-tab-btn" data-tab="mh-tab-pricing">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
				<?php esc_html_e( 'Price', 'memberhub' ); ?>
			</button>
		</div>

		<!-- Tab 1: Details -->
		<div id="mh-tab-details" class="mh-plan-tab-panel">
			<div class="mh-plan-tab-grid">

				<!-- Left -->
				<div class="mh-plan-col">
				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Subscription Details', 'memberhub' ); ?></div>
					<div class="mh-card-body">

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="plan_name"><?php esc_html_e( 'Subscription Name', 'memberhub' ); ?></label>
							<input type="text" id="plan_name" name="plan_name"
								value="<?php echo esc_attr( $plan_name ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. Pro Subscription', 'memberhub' ); ?>"
								class="mh-input" required>
						</div>

						<?php $slug_locked = ! $is_new && ! class_exists( 'MemberHubPro' ); ?>
						<div class="mh-field-group">
							<label class="mh-label" for="plan_slug">
								<?php esc_html_e( 'Subscription Slug', 'memberhub' ); ?>
								<?php if ( $slug_locked ) : ?>
								<a href="https://wpbens.com/plugin/memberhub" target="_blank" class="mh-pro-badge"><?php esc_html_e( 'PRO', 'memberhub' ); ?></a>
								<?php endif; ?>
							</label>
							<input type="text" id="plan_slug" name="plan_slug"
								value="<?php echo esc_attr( $plan_slug ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. pro-plan', 'memberhub' ); ?>"
								class="mh-input"
								<?php echo $slug_locked ? 'readonly title="' . esc_attr__( 'Upgrade to Pro to change slug', 'memberhub' ) . '"' : ''; ?>>
							<span class="mh-field-hint">
								<?php esc_html_e( 'URL-friendly version of the name. Leave blank to auto-generate; duplicates get -1, -2, -3.', 'memberhub' ); ?>
								<?php if ( $slug_locked ) : ?>
								<?php esc_html_e( 'Upgrade to Pro to change the slug after creation.', 'memberhub' ); ?>
								<?php elseif ( ! $is_new ) : ?>
								<?php esc_html_e( 'Editing slug on Pro. Changing it breaks existing links to this plan.', 'memberhub' ); ?>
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
							<label class="mh-label" for="plan_category"><?php esc_html_e( 'Subscription Category', 'memberhub' ); ?></label>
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

						<div class="mh-field-group" id="mh-badge-field">
							<label class="mh-label" for="plan_badge"><?php esc_html_e( 'Subscription Badge', 'memberhub' ); ?></label>
							<input type="text" id="plan_badge" name="plan_badge"
								value="<?php echo esc_attr( $plan_badge ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. Most Popular', 'memberhub' ); ?>"
								class="mh-input">
							<span class="mh-field-hint"><?php esc_html_e( 'Optional label to highlight this plan.', 'memberhub' ); ?></span>
						</div>

						<?php
						$plan_image_id  = absint( $plan_image );
						$plan_image_url = $plan_image_id ? wp_get_attachment_image_url( $plan_image_id, 'medium' ) : '';
						?>
						<div class="mh-field-group">
							<label class="mh-label"><?php esc_html_e( 'Feature Image', 'memberhub' ); ?></label>
							<div class="mh-image-field<?php echo $plan_image_url ? ' has-image' : ''; ?>" id="mh-plan-image-field">
								<input type="hidden" id="plan_image" name="plan_image" value="<?php echo esc_attr( $plan_image_url ? $plan_image_id : '' ); ?>">
								<div class="mh-image-field__preview" id="mh-plan-image-preview">
									<?php if ( $plan_image_url ) : ?>
									<img src="<?php echo esc_url( $plan_image_url ); ?>" alt="">
									<?php endif; ?>
								</div>
								<div class="mh-image-field__actions">
									<button type="button" class="mh-ghost-btn" id="mh-plan-image-select">
										<span class="dashicons dashicons-format-image"></span>
										<span class="mh-image-field__select-label"><?php echo $plan_image_url ? esc_html__( 'Change Image', 'memberhub' ) : esc_html__( 'Select Image', 'memberhub' ); ?></span>
									</button>
									<button type="button" class="mh-ghost-btn mh-image-field__remove" id="mh-plan-image-remove">
										<span class="dashicons dashicons-trash"></span><?php esc_html_e( 'Remove', 'memberhub' ); ?>
									</button>
								</div>
							</div>
							<span class="mh-field-hint"><?php esc_html_e( 'Optional image shown with this plan.', 'memberhub' ); ?></span>
						</div>

					</div>
				</div><!-- Plan Details -->
				</div><!-- Left col -->

				<!-- Right -->
				<div class="mh-plan-col">
				<div class="mh-card" id="mh-features-card">
					<div class="mh-card-header"><?php esc_html_e( 'Subscription Features', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<p class="mh-card-desc"><?php esc_html_e( 'Add features or benefits included in this subscription.', 'memberhub' ); ?></p>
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
				</div><!-- Subscription Features -->

				<div class="mh-card" id="mh-access-rules-card">
					<div class="mh-card-header"><?php esc_html_e( 'Access Rules', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<?php
						$mh_all_rules   = array_values( array_filter( (array) get_option( 'mh_access_rules', array() ), function( $r ) { return is_array( $r ) && ! empty( $r['id'] ); } ) );
						$selected_rules = is_array( $plan_access_rules ) ? $plan_access_rules : array();
						?>
						<div class="mh-field-group">
							<?php if ( ! empty( $mh_all_rules ) ) : ?>
							<select id="mh-plan-access-rules" name="plan_access_rules[]" class="mh-select" multiple>
								<?php foreach ( $mh_all_rules as $rule ) : ?>
								<option value="<?php echo esc_attr( $rule['id'] ); ?>"
									<?php echo in_array( $rule['id'], $selected_rules, true ) ? 'selected' : ''; ?>>
									<?php echo esc_html( $rule['name'] ?? $rule['id'] ); ?>
								</option>
								<?php endforeach; ?>
							</select>
							<span class="mh-field-hint"><?php esc_html_e( 'Select access rules that apply to this plan.', 'memberhub' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=um-access-rules' ) ); ?>" target="_blank"><?php esc_html_e( '+ Create new rule', 'memberhub' ); ?></a></span>
							<?php else : ?>
							<p class="mh-field-hint" style="margin:4px 0 0;">
								<?php esc_html_e( 'No access rules defined yet.', 'memberhub' ); ?>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-access-rules' ) ); ?>" target="_blank"><?php esc_html_e( '+ Create new rule', 'memberhub' ); ?></a>
							</p>
							<?php endif; ?>
						</div>
					</div>
				</div><!-- Access Rules -->

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Status', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<div class="mh-status-row">
							<div class="mh-status-info">
								<strong><?php esc_html_e( 'Active', 'memberhub' ); ?></strong>
								<span class="mh-field-hint"><?php esc_html_e( 'Inactive plans are hidden from the pricing page.', 'memberhub' ); ?></span>
							</div>
							<label class="input-section custom-switcher">
								<input type="checkbox" id="status" name="status" value="yes"
									class="switcher-ui-toggle"
									<?php checked( $status, 'yes' ); ?>>
								<span class="slider round"></span>
							</label>
						</div>
					</div>
				</div><!-- Status -->

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Duration', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<div class="mh-field-group">
							<label class="mh-label" for="expire_date"><?php esc_html_e( 'Expiry Date', 'memberhub' ); ?></label>
							<div class="mh-input-icon-wrap">
								<span class="mh-input-icon dashicons dashicons-calendar-alt"></span>
								<input type="text" id="expire_date" name="expire_date"
									class="mh-input mh-input--has-icon mh-flatpickr-date"
									value="<?php echo esc_attr( $expire_date ); ?>"
									placeholder="<?php esc_attr_e( 'MM/DD/YYYY', 'memberhub' ); ?>">
							</div>
							<span class="mh-field-hint"><?php esc_html_e( 'Fixed date when memberships expire. Overrides duration.', 'memberhub' ); ?></span>
						</div>
					</div>
				</div><!-- Duration -->

				</div><!-- Right col -->

			</div><!-- .mh-plan-tab-grid -->
		</div><!-- #mh-tab-details -->

		<!-- Tab 2: Multi-level Membership -->
		<div id="mh-tab-multilevel" class="mh-plan-tab-panel" style="display:none">
			<div class="mh-plan-tab-single">

				<!-- Multi-level Membership -->
				<?php
				$is_pro       = class_exists( 'MemberHubPro' );
				$access_rules = get_option( 'mh_access_rules', array() );
				?>
				<div class="mh-card mh-card--multilevel <?php echo ! $is_pro ? 'mh-card--locked' : ''; ?>">
					<div class="mh-card-header mh-card-header--flex">
						<span><?php esc_html_e( 'Multi-level Membership', 'memberhub' ); ?></span>
						<?php if ( ! $is_pro ) : ?>
						<a href="https://wpbens.com/plugin/memberhub" target="_blank" class="mh-pro-badge"><?php esc_html_e( 'PRO', 'memberhub' ); ?></a>
						<?php endif; ?>
					</div>
					<div class="mh-card-body">
						<div class="mh-multilevel-toggle-row">
							<div class="mh-multilevel-info">
								<p class="mh-field-hint" style="margin:0;">
									<?php if ( $is_pro ) : ?>
									<?php esc_html_e( 'Define pricing tiers under this subscription. Each package has its own price and features.', 'memberhub' ); ?>
									<?php else : ?>
									<?php esc_html_e( 'Create tiered packages (e.g. Basic, Standard, Premium) each with its own price and features. Upgrade to Pro to unlock.', 'memberhub' ); ?>
									<?php endif; ?>
								</p>
							</div>
							<label class="mh-pro-toggle <?php echo ! $is_pro ? 'mh-pro-toggle--locked' : ''; ?>"
								<?php if ( ! $is_pro ) : ?>title="<?php esc_attr_e( 'Upgrade to Pro to use this feature', 'memberhub' ); ?>"<?php endif; ?>>
								<input type="checkbox" name="multilevel_enabled" id="multilevel_enabled"
									value="yes"
									<?php echo ! $is_pro ? 'disabled' : ''; ?>
									<?php checked( ! empty( $multilevel_enabled ) && $multilevel_enabled === 'yes' ); ?>>
								<span class="mh-pro-toggle__track">
									<span class="mh-pro-toggle__thumb"></span>
								</span>
								<?php if ( ! $is_pro ) : ?>
								<svg class="mh-pro-lock" xmlns="http://www.w3.org/2000/svg" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
								<?php endif; ?>
							</label>
						</div>

						<?php if ( $is_pro ) : ?>
						<div id="mh-multilevel-packages" class="<?php echo ( empty( $multilevel_enabled ) || $multilevel_enabled !== 'yes' ) ? 'd-none' : ''; ?>">

							<div class="mh-packages-list" id="mh-packages-list">
								<?php
								$packages = ! empty( $plan_packages ) ? json_decode( $plan_packages, true ) : array();
								if ( is_array( $packages ) && ! empty( $packages ) ) :
									foreach ( $packages as $pkg_i => $pkg ) :
										$pkg_feats = ! empty( $pkg['features'] ) ? (array) $pkg['features'] : array();
								?>
								<div class="mh-pkg-card<?php echo $pkg_i > 0 ? ' mh-pkg-card--collapsed' : ''; ?>">
									<div class="mh-pkg-card__header" role="button" tabindex="0" aria-expanded="<?php echo $pkg_i > 0 ? 'false' : 'true'; ?>">
										<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mh-pkg-drag"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
										<span class="mh-pkg-card__label"><?php echo esc_html( ! empty( $pkg['name'] ) ? $pkg['name'] : esc_html__( 'Package', 'memberhub' ) ); ?></span>
										<span class="mh-pkg-card__meta"></span>
										<svg class="mh-pkg-chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
										<button type="button" class="mh-pkg-remove button-link" title="<?php esc_attr_e( 'Remove package', 'memberhub' ); ?>">&times;</button>
									</div>
									<div class="mh-pkg-card__body">
										<div class="mh-pkg-row">
											<div class="mh-field-group mh-pkg-field">
												<label class="mh-label"><?php esc_html_e( 'Package Name', 'memberhub' ); ?></label>
												<input type="text" class="mh-input mh-pkg-name"
													value="<?php echo esc_attr( $pkg['name'] ?? '' ); ?>"
													placeholder="<?php esc_attr_e( 'e.g. Basic', 'memberhub' ); ?>">
											</div>
											<div class="mh-field-group mh-pkg-field">
												<label class="mh-label"><?php esc_html_e( 'Price', 'memberhub' ); ?></label>
												<div class="mh-input-prefix-wrap">
													<span class="mh-input-prefix">$</span>
													<input type="number" class="mh-input mh-input--has-prefix mh-pkg-price"
														value="<?php echo esc_attr( $pkg['price'] ?? '' ); ?>"
														placeholder="0.00" step="0.01" min="0">
												</div>
											</div>
										</div>
										<div class="mh-pkg-row">
											<div class="mh-field-group">
												<label class="mh-label"><?php esc_html_e( 'Badge', 'memberhub' ); ?></label>
												<input type="text" class="mh-input mh-pkg-badge"
													value="<?php echo esc_attr( $pkg['badge'] ?? '' ); ?>"
													placeholder="<?php esc_attr_e( 'e.g. Most Popular', 'memberhub' ); ?>">
												<span class="mh-field-hint"><?php esc_html_e( 'Optional label shown on this package.', 'memberhub' ); ?></span>
											</div>
											<div class="mh-field-group">
												<label class="mh-label"><?php esc_html_e( 'Access Rules', 'memberhub' ); ?></label>
												<?php $pkg_rules = ! empty( $pkg['access_rules'] ) ? (array) $pkg['access_rules'] : array(); ?>
												<?php if ( ! empty( $access_rules ) ) : ?>
												<?php $valid_rules = array_filter( $access_rules, fn($r) => is_array($r) && !empty($r['id']) ); ?>
												<select class="mh-pkg-access-rules" multiple>
													<?php foreach ( $valid_rules as $rule ) : ?>
													<option value="<?php echo esc_attr( $rule['id'] ); ?>"
														<?php echo in_array( $rule['id'], $pkg_rules, true ) ? 'selected' : ''; ?>>
														<?php echo esc_html( $rule['name'] ?? $rule['id'] ); ?>
													</option>
													<?php endforeach; ?>
												</select>
												<span class="mh-field-hint"><?php esc_html_e( 'Select rules that apply to this package.', 'memberhub' ); ?> <a href="<?php echo esc_url( admin_url( 'admin.php?page=um-access-rules' ) ); ?>" target="_blank"><?php esc_html_e( '+ Create new rule', 'memberhub' ); ?></a></span>
												<?php else : ?>
												<p class="mh-field-hint" style="margin:4px 0 0;">
													<?php esc_html_e( 'No access rules defined yet.', 'memberhub' ); ?>
													<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-access-rules' ) ); ?>" target="_blank"><?php esc_html_e( '+ Create new rule', 'memberhub' ); ?></a>
												</p>
												<?php endif; ?>
											</div>
										</div>
										<div class="mh-field-group">
											<div class="mh-pkg-feat-head">
												<label class="mh-label"><?php esc_html_e( 'Features', 'memberhub' ); ?></label>
												<button type="button" class="mh-pkg-add-feat button-link">+ <?php esc_html_e( 'Add Feature', 'memberhub' ); ?></button>
											</div>
											<ul class="mh-pkg-features-list">
												<?php foreach ( $pkg_feats as $feat ) : ?>
												<li class="mh-pkg-feat-item">
													<span class="dashicons dashicons-menu-alt2 mh-drag-handle"></span>
													<input type="text" class="mh-input mh-pkg-feat-input"
														value="<?php echo esc_attr( $feat ); ?>"
														placeholder="<?php esc_attr_e( 'e.g. Full access to content', 'memberhub' ); ?>">
													<button type="button" class="mh-pkg-feat-remove button-link">&times;</button>
												</li>
												<?php endforeach; ?>
											</ul>
										</div>
									</div>
								</div>
								<?php endforeach;
								endif; ?>
							</div>

							<button type="button" id="mh-add-package" class="button mh-add-pkg-btn">
								+ <?php esc_html_e( 'Add Package', 'memberhub' ); ?>
							</button>
							<input type="hidden" name="plan_packages" id="plan_packages" value="<?php echo esc_attr( $plan_packages ?? '' ); ?>">

						</div><!-- #mh-multilevel-packages -->
						<?php endif; ?>

					</div>
				</div><!-- Multi-level Membership -->

			</div><!-- .mh-plan-tab-single -->
		</div><!-- #mh-tab-multilevel -->

		<!-- Tab 3: Pricing -->
		<div id="mh-tab-pricing" class="mh-plan-tab-panel" style="display:none">
			<div class="mh-plan-tab-grid">

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Price', 'memberhub' ); ?></div>
					<div class="mh-card-body">

						<div class="mh-field-group">
							<label class="mh-label" for="billing_type"><?php esc_html_e( 'Billing Type', 'memberhub' ); ?></label>
							<input type="hidden" id="billing_type_hidden" name="billing_type" value="<?php echo esc_attr( $billing_type ); ?>">
						<select id="billing_type" class="mh-select">
								<option value="recurring" <?php selected( $billing_type, 'recurring' ); ?> <?php disabled( ! $is_pro_billing, true ); ?>>
									<?php esc_html_e( 'Recurring', 'memberhub' ); ?><?php if ( ! $is_pro_billing ) : ?> (PRO)<?php endif; ?>
								</option>
								<option value="one_time" <?php selected( $billing_type, 'one_time' ); ?>><?php esc_html_e( 'One-time', 'memberhub' ); ?></option>
							</select>
						</div>

						<p class="mh-field-hint mh-multilevel-pricing-note" id="mh-multilevel-pricing-note" style="display:none;margin:0 0 16px;padding:10px 12px;background:#eff6ff;border-radius:8px;color:#1e40af;">
							<?php esc_html_e( 'Multi-level is on: each package has its own price. Billing type, billing cycle, signup fee, free trial and auto renew below apply to every package.', 'memberhub' ); ?>
						</p>

						<div class="mh-field-group" id="mh-plan-price-field">
							<label class="mh-label mh-required" for="subscription_price"><?php esc_html_e( 'Price', 'memberhub' ); ?></label>
							<div class="mh-input-prefix-wrap">
								<span class="mh-input-prefix">$</span>
								<input type="number" id="subscription_price" name="subscription_price"
									value="<?php echo esc_attr( $subscription_price !== '' ? $subscription_price : '0.00' ); ?>"
									step="0.01" min="0" class="mh-input mh-input--has-prefix">
							</div>
						</div>

						<div class="mh-field-group mh-billing-period-wrap <?php echo esc_attr( $show_recurring ); ?>">
							<label class="mh-label" for="_subscription_period_interval"><?php esc_html_e( 'Bill Every', 'memberhub' ); ?></label>
							<div class="mh-trial-pair">
								<input type="number" id="_subscription_period_interval" name="_subscription_period_interval"
									value="<?php echo esc_attr( max( 1, (int) $_subscription_period_interval ) ); ?>"
									min="1" step="1" class="mh-input" aria-label="<?php esc_attr_e( 'Billing interval', 'memberhub' ); ?>">
								<select id="_subscription_period" name="_subscription_period" class="mh-select" aria-label="<?php esc_attr_e( 'Billing period', 'memberhub' ); ?>">
									<?php foreach ( $duration_periods as $bk => $bl ) : ?>
									<option value="<?php echo esc_attr( $bk ); ?>" <?php selected( $_subscription_period, $bk ); ?>><?php echo esc_html( $bl ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<span class="mh-field-hint"><?php esc_html_e( 'e.g. 1 Month(s) bills monthly, 3 Month(s) bills every quarter.', 'memberhub' ); ?></span>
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

						<?php if ( $is_pro_billing ) : // Auto renew is a Pro feature (handled by MemberHub Pro). ?>
						<div class="mh-field-group mh-billing-period-wrap <?php echo esc_attr( $show_recurring ); ?>">
							<div class="mh-status-row">
								<div class="mh-status-info">
									<strong><?php esc_html_e( 'Auto Renew', 'memberhub' ); ?></strong>
									<span class="mh-field-hint"><?php esc_html_e( 'Charge the member automatically when the free trial ends and at the end of every billing period. Turn off to let the membership expire unless the member renews manually.', 'memberhub' ); ?></span>
								</div>
								<label class="input-section custom-switcher">
									<input type="checkbox" id="auto_renew" name="auto_renew" value="yes"
										class="switcher-ui-toggle"
										<?php checked( $auto_renew, 'yes' ); ?>>
									<span class="slider round"></span>
								</label>
							</div>
						</div>
						<?php endif; ?>

						<!-- Kept hidden for JS backward compat — synced from billing_type -->
						<div style="display:none">
							<input type="checkbox" id="recurring_subscription" name="recurring_subscription"
								value="recurring_subscription"
								<?php checked( $recurring_subscription, 'yes' ); ?>>
						</div>

					</div>
				</div><!-- Pricing -->


			</div><!-- .mh-plan-tab-grid -->
		</div><!-- #mh-tab-pricing -->

		<script>
		var mhAccessRules = <?php echo wp_json_encode( array_values( array_filter( (array) get_option( 'mh_access_rules', array() ), function( $r ) { return is_array( $r ) && ! empty( $r['id'] ); } ) ) ); ?>;
		</script>
		<script>
		// "Saved" notice beside the Save button; fades after a few seconds.
		window.mhShowSaveNotice = function (msg) {
			var el = document.getElementById('mh-save-notice');
			if (!el) return;
			if (msg) el.querySelector('.mh-save-notice__text').textContent = msg;
			el.hidden = false;
			el.classList.remove('is-hiding');
			clearTimeout(window.mhSaveNoticeTimer);
			window.mhSaveNoticeTimer = setTimeout(function () {
				el.classList.add('is-hiding');
				setTimeout(function () { el.hidden = true; }, 300);
			}, 3000);
		};
		(function () {
			var url = new URL(window.location.href);
			if (url.searchParams.get('mh_saved') === '1') {
				window.mhShowSaveNotice();
				url.searchParams.delete('mh_saved');
				window.history.replaceState(null, '', url.toString());
			}
		})();
		</script>
		<script>
		(function($){
			function syncBillingType(animate) {
				var bt = $('#billing_type').val();
				var isRecurring = (bt === 'recurring');
				$('#recurring_subscription').prop('checked', isRecurring);
				if (isRecurring) {
					if (animate) {
						$('.mh-onetime-detail').slideUp(200, function(){ $(this).addClass('d-none'); });
					} else {
						$('.mh-onetime-detail').addClass('d-none');
					}
					$('.mh-billing-period-wrap').removeClass('d-none');
				} else {
					if (animate) {
						$('.mh-onetime-detail').removeClass('d-none').hide().slideDown(200);
					} else {
						$('.mh-onetime-detail').removeClass('d-none');
					}
					$('.mh-billing-period-wrap').addClass('d-none');
				}
			}
			// Multi-level plans are priced by their packages, not the plan price field.
			function mhMultilevelOn() {
				return $('#multilevel_enabled').is(':checked');
			}
			function mhMaxPackagePrice() {
				var max = 0;
				$('#mh-packages-list .mh-pkg-price').each(function(){
					max = Math.max( max, parseFloat( $(this).val() ) || 0 );
				});
				return max;
			}
			window.mhSyncFreeplan = function(animate){ syncFreeplan(animate); };
			function syncFreeplan(animate) {
				var price = mhMultilevelOn() ? mhMaxPackagePrice() : ( parseFloat( $('#subscription_price').val() ) || 0 );
				var $bt   = $('#billing_type');
				if ( price <= 0 ) {
					$bt.val('one_time').prop('disabled', true);
					$('#billing_type_hidden').val('one_time');
					$('.mh-billing-period-wrap').addClass('d-none');
					$('#recurring_subscription').prop('checked', false);
					if ( animate ) {
						$('.mh-onetime-detail').removeClass('d-none').hide().slideDown(200);
					} else {
						$('.mh-onetime-detail').removeClass('d-none');
					}
				} else {
					$bt.prop('disabled', false);
					syncBillingType(animate);
				}
			}

			$('#billing_type').on('change', function(){
				<?php if ( ! $is_pro_billing ) : ?>
				if ( $(this).val() === 'recurring' ) {
					$(this).val('one_time');
					return;
				}
				<?php endif; ?>
				$('#billing_type_hidden').val($(this).val());
				syncBillingType(true);
			});
			$('#subscription_price').on('input change', function(){ syncFreeplan(true); });
			$(document).on('input change', '#mh-packages-list .mh-pkg-price', function(){ syncFreeplan(false); });
			$('#multilevel_enabled').on('change', function(){ syncFreeplan(false); });
			syncFreeplan(false);

			// Slug follows the name until the user types a custom one.
			// Locked (free, existing) slugs only auto-fill while still empty.
			var mhSlugify = function (str) {
				return String(str || '')
					.normalize('NFD').replace(/[\u0300-\u036f]/g, '')
					.toLowerCase()
					.replace(/[^a-z0-9\s-]/g, '')
					.trim()
					.replace(/\s+/g, '-')
					.replace(/-+/g, '-')
					.replace(/^-|-$/g, '');
			};
			var $mhName = $('#plan_name'), $mhSlug = $('#plan_slug');
			var mhSlugLocked = <?php echo ( $slug_locked && '' !== (string) $plan_slug ) ? 'true' : 'false'; ?>;
			var mhSlugManual = $.trim($mhSlug.val()) !== '' && $mhSlug.val() !== mhSlugify($mhName.val());
			if (!mhSlugLocked && $.trim($mhSlug.val()) === '') {
				$mhSlug.val(mhSlugify($mhName.val()));
			}
			$mhName.on('input', function () {
				if (!mhSlugLocked && !mhSlugManual) {
					$mhSlug.val(mhSlugify($(this).val()));
				}
			});
			$mhSlug.on('input', function () {
				mhSlugManual = $.trim($(this).val()) !== '';
			}).on('blur', function () {
				if ($.trim($(this).val()) === '') {
					mhSlugManual = false;
					$(this).val(mhSlugify($mhName.val()));
				} else {
					$(this).val(mhSlugify($(this).val()));
				}
			});

			// Feature image picker
			var mhImageFrame;
			$('#mh-plan-image-select').on('click', function(e){
				e.preventDefault();
				if (typeof wp === 'undefined' || !wp.media) { return; }
				if (!mhImageFrame) {
					mhImageFrame = wp.media({
						title: '<?php echo esc_js( __( 'Select Feature Image', 'memberhub' ) ); ?>',
						button: { text: '<?php echo esc_js( __( 'Use this image', 'memberhub' ) ); ?>' },
						library: { type: 'image' },
						multiple: false
					});
					mhImageFrame.on('select', function(){
						var att = mhImageFrame.state().get('selection').first().toJSON();
						var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
						$('#plan_image').val(att.id);
						$('#mh-plan-image-preview').html($('<img>', { src: url, alt: '' }));
						$('#mh-plan-image-field').addClass('has-image');
						$('.mh-image-field__select-label').text('<?php echo esc_js( __( 'Change Image', 'memberhub' ) ); ?>');
					});
				}
				mhImageFrame.open();
			});
			$('#mh-plan-image-remove').on('click', function(e){
				e.preventDefault();
				$('#plan_image').val('');
				$('#mh-plan-image-preview').empty();
				$('#mh-plan-image-field').removeClass('has-image');
				$('.mh-image-field__select-label').text('<?php echo esc_js( __( 'Select Image', 'memberhub' ) ); ?>');
			});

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

			$('#membership-settings').on('submit', function(e){
				serializeFeatures();
				serializePackages();

				// Validate required fields — switch to correct tab if hidden
				var valid = true;
				$(this).find('[required]').each(function(){
					if ( ! $.trim( $(this).val() ) ) {
						var $panel = $(this).closest('.mh-plan-tab-panel');
						if ( $panel.length && ! $panel.is(':visible') ) {
							var tabId = $panel.attr('id');
							$('.mh-tab-btn').removeClass('mh-tab-btn--active');
							$('[data-tab="' + tabId + '"]').addClass('mh-tab-btn--active');
							$('.mh-plan-tab-panel').hide();
							$panel.show();
						}
						$(this).focus();
						$(this).addClass('mh-input--error');
						valid = false;
						return false; // break
					} else {
						$(this).removeClass('mh-input--error');
					}
				});

				if ( ! valid ) {
					e.preventDefault();
				}
			});

			// Multi-level membership toggle — hide/show features card, badge field, and Pricing tab
			function syncMultilevel(animate) {
				var on = $('#multilevel_enabled').is(':checked');
				var $pricingBtn = $('[data-tab="mh-tab-pricing"]');
				if (on) {
					if (animate) {
						$('#mh-features-card, #mh-access-rules-card').slideUp(200);
						$('#mh-badge-field').slideUp(200);
						$('#mh-multilevel-packages').removeClass('d-none').hide().slideDown(200);
					} else {
						$('#mh-features-card, #mh-access-rules-card').hide();
						$('#mh-badge-field').hide();
						$('#mh-multilevel-packages').removeClass('d-none');
					}
					// Pricing tab stays (billing cycle, trial, auto renew); packages carry the price.
					$('#mh-plan-price-field').hide();
					$('#subscription_price').prop('required', false);
					$('#mh-multilevel-pricing-note').show();
				} else {
					if (animate) {
						$('#mh-features-card, #mh-access-rules-card').slideDown(200);
						$('#mh-badge-field').slideDown(200);
						$('#mh-multilevel-packages').slideUp(200, function(){ $(this).addClass('d-none'); });
					} else {
						$('#mh-features-card, #mh-access-rules-card').show();
						$('#mh-badge-field').show();
						if ($('#multilevel_enabled').length) {
							$('#mh-multilevel-packages').addClass('d-none');
						}
					}
					$('#mh-plan-price-field').show();
					$('#mh-multilevel-pricing-note').hide();
				}
				if (typeof window.mhSyncFreeplan === 'function') {
					window.mhSyncFreeplan(false);
				}
			}
			$('#multilevel_enabled').on('change', function(){ syncMultilevel(true); });
			syncMultilevel(false);

			function buildPkgCard(name, price, badge, features, selectedRules) {
				name          = name          || '';
				price         = price         || '';
				badge         = badge         || '';
				features      = features      || [];
				selectedRules = selectedRules || [];
				var rulesBody = '';
				if (mhAccessRules && mhAccessRules.length) {
					var opts = '';
					mhAccessRules.forEach(function(r){
						var sel = selectedRules.indexOf(r.id) !== -1 ? ' selected' : '';
						opts += '<option value="' + $('<div>').text(r.id).html() + '"' + sel + '>' + $('<div>').text(r.name || r.id).html() + '</option>';
					});
					rulesBody = '<select class="mh-pkg-access-rules" multiple>' + opts + '</select>'
						+ '<span class="mh-field-hint"><?php echo esc_js( esc_html__( 'Select rules that apply to this package.', 'memberhub' ) ); ?> <a href="<?php echo esc_js( esc_url( admin_url( 'admin.php?page=um-access-rules' ) ) ); ?>" target="_blank"><?php echo esc_js( esc_html__( '+ Create new rule', 'memberhub' ) ); ?></a></span>';
				} else {
					rulesBody = '<p class="mh-field-hint" style="margin:4px 0 0;"><?php echo esc_js( esc_html__( 'No access rules defined yet.', 'memberhub' ) ); ?> <a href="<?php echo esc_js( esc_url( admin_url( 'admin.php?page=um-access-rules' ) ) ); ?>" target="_blank"><?php echo esc_js( esc_html__( '+ Create new rule', 'memberhub' ) ); ?></a></p>';
				}
				var rulesHtml = '<div class="mh-field-group">'
					+ '<label class="mh-label"><?php echo esc_js( esc_html__( 'Access Rules', 'memberhub' ) ); ?></label>'
					+ rulesBody
					+ '</div>';
				var featItems = '';
				features.forEach(function(f){
					featItems += buildFeatItem(f);
				});
				return '<div class="mh-pkg-card">'
					+ '<div class="mh-pkg-card__header" role="button" tabindex="0" aria-expanded="true">'
					+   '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mh-pkg-drag"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>'
					+   '<span class="mh-pkg-card__label"><?php echo esc_js( esc_html__( 'Package', 'memberhub' ) ); ?></span>'
					+   '<span class="mh-pkg-card__meta"></span>'
					+   '<svg class="mh-pkg-chevron" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>'
					+   '<button type="button" class="mh-pkg-remove button-link" title="<?php echo esc_js( esc_html__( 'Remove package', 'memberhub' ) ); ?>">&times;</button>'
					+ '</div>'
					+ '<div class="mh-pkg-card__body">'
					+   '<div class="mh-pkg-row">'
					+     '<div class="mh-field-group mh-pkg-field">'
					+       '<label class="mh-label"><?php echo esc_js( esc_html__( 'Package Name', 'memberhub' ) ); ?></label>'
					+       '<input type="text" class="mh-input mh-pkg-name" value="' + $('<div>').text(name).html() + '" placeholder="<?php echo esc_js( esc_html__( 'e.g. Basic', 'memberhub' ) ); ?>">'
					+     '</div>'
					+     '<div class="mh-field-group mh-pkg-field">'
					+       '<label class="mh-label"><?php echo esc_js( esc_html__( 'Price', 'memberhub' ) ); ?></label>'
					+       '<div class="mh-input-prefix-wrap"><span class="mh-input-prefix">$</span>'
					+         '<input type="number" class="mh-input mh-input--has-prefix mh-pkg-price" value="' + $('<div>').text(price).html() + '" placeholder="0.00" step="0.01" min="0">'
					+       '</div>'
					+     '</div>'
					+   '</div>'
					+   '<div class="mh-pkg-row">'
					+   '<div class="mh-field-group">'
					+     '<label class="mh-label"><?php echo esc_js( esc_html__( 'Badge', 'memberhub' ) ); ?></label>'
					+     '<input type="text" class="mh-input mh-pkg-badge" value="' + $('<div>').text(badge).html() + '" placeholder="<?php echo esc_js( esc_html__( 'e.g. Most Popular', 'memberhub' ) ); ?>">'
					+     '<span class="mh-field-hint"><?php echo esc_js( esc_html__( 'Optional label shown on this package.', 'memberhub' ) ); ?></span>'
					+   '</div>'
					+   rulesHtml
					+   '</div>'
					+   '<div class="mh-field-group">'
					+     '<div class="mh-pkg-feat-head">'
					+       '<label class="mh-label"><?php echo esc_js( esc_html__( 'Features', 'memberhub' ) ); ?></label>'
					+       '<button type="button" class="mh-pkg-add-feat button-link">+ <?php echo esc_js( esc_html__( 'Add Feature', 'memberhub' ) ); ?></button>'
					+     '</div>'
					+     '<ul class="mh-pkg-features-list">' + featItems + '</ul>'
					+   '</div>'
					+ '</div>'
					+ '</div>';
			}

			function buildFeatItem(val) {
				val = val || '';
				return '<li class="mh-pkg-feat-item">'
					+ '<span class="dashicons dashicons-menu-alt2 mh-drag-handle"></span>'
					+ '<input type="text" class="mh-input mh-pkg-feat-input" value="' + $('<div>').text(val).html() + '" placeholder="<?php echo esc_js( esc_html__( 'e.g. Full access to content', 'memberhub' ) ); ?>">'
					+ '<button type="button" class="mh-pkg-feat-remove button-link">&times;</button>'
					+ '</li>';
			}

			function serializePackages() {
				var packages = [];
				$('#mh-packages-list .mh-pkg-card').each(function(){
					var name  = $.trim($(this).find('.mh-pkg-name').val());
					var price = $.trim($(this).find('.mh-pkg-price').val());
					var badge = $.trim($(this).find('.mh-pkg-badge').val());
					var feats = [];
					$(this).find('.mh-pkg-feat-input').each(function(){
						var v = $.trim($(this).val());
						if (v) feats.push(v);
					});
					var rules = [];
					$(this).find('.mh-pkg-access-rules option:selected').each(function(){
						rules.push($(this).val());
					});
					packages.push({ name: name, price: price, badge: badge, features: feats, access_rules: rules });
					// update card label
					$(this).find('.mh-pkg-card__label').text(name || '<?php echo esc_js( esc_html__( 'Package', 'memberhub' ) ); ?>');
					// header summary: "$29.00 · 3 features"
					var meta = [];
					if (price !== '' && !isNaN(parseFloat(price))) meta.push('$' + parseFloat(price).toFixed(2));
					if (feats.length) meta.push(feats.length + ' ' + (feats.length === 1 ? '<?php echo esc_js( __( 'feature', 'memberhub' ) ); ?>' : '<?php echo esc_js( __( 'features', 'memberhub' ) ); ?>'));
					$(this).find('.mh-pkg-card__meta').text(meta.join(' \u00b7 '));
				});
				$('#plan_packages').val(JSON.stringify(packages));
			}

			function initPkgSelect2() {
				$('.mh-pkg-access-rules').each(function(){
					if ( ! $(this).hasClass('select2-hidden-accessible') ) {
						$(this).select2({
							placeholder: '<?php echo esc_js( esc_html__( 'Select access rules...', 'memberhub' ) ); ?>',
							allowClear: true,
							width: '100%'
						});
					}
				});
			}

			function initPlanAccessRulesSelect2() {
				var $sel = $('#mh-plan-access-rules');
				if ( $sel.length && ! $sel.hasClass('select2-hidden-accessible') ) {
					$sel.select2({
						placeholder: '<?php echo esc_js( esc_html__( 'Select access rules...', 'memberhub' ) ); ?>',
						allowClear: true,
						width: '100%'
					});
				}
			}

			// Init on page load — deferred so footer scripts (Select2) are loaded first
			$(document).ready(function(){ initPkgSelect2(); initPlanAccessRulesSelect2(); if ($('#mh-packages-list').length) { serializePackages(); } });

			// Re-init after new package added
			$(document).on('click', '#mh-add-package', function(){
				var $card = $(buildPkgCard('', '', '', [], []));
				$('#mh-packages-list').append($card);
				$card.find('.mh-pkg-access-rules').select2({
					placeholder: '<?php echo esc_js( esc_html__( 'Select access rules...', 'memberhub' ) ); ?>',
					allowClear: true,
					width: '100%'
				});
			});

			// Package accordion: click/Enter/Space on header toggles the card body.
			// Clicks on remove/drag controls inside the header are ignored.
			function togglePkgCard($header) {
				var $card = $header.closest('.mh-pkg-card').toggleClass('mh-pkg-card--collapsed');
				$header.attr('aria-expanded', $card.hasClass('mh-pkg-card--collapsed') ? 'false' : 'true');
			}
			$(document).on('click', '.mh-pkg-card__header', function(e){
				if ($(e.target).closest('.mh-pkg-remove, .mh-pkg-drag').length) return;
				togglePkgCard($(this));
			});
			$(document).on('keydown', '.mh-pkg-card__header', function(e){
				if (e.target !== this || (e.key !== 'Enter' && e.key !== ' ')) return;
				e.preventDefault();
				togglePkgCard($(this));
			});

			$(document).on('click', '.mh-pkg-remove', function(e){
				e.stopPropagation();
				var $card = $(this).closest('.mh-pkg-card');
				$card.find('.mh-pkg-access-rules').select2('destroy');
				$card.remove();
				serializePackages();
			});

			$(document).on('click', '.mh-pkg-add-feat', function(){
				var $list = $(this).closest('.mh-field-group').find('.mh-pkg-features-list');
				$list.append(buildFeatItem());
				$list.find('.mh-pkg-feat-input:last').trigger('focus');
			});

			$(document).on('click', '.mh-pkg-feat-remove', function(){
				$(this).closest('.mh-pkg-feat-item').remove();
				serializePackages();
			});

			$(document).on('input', '.mh-pkg-name, .mh-pkg-price, .mh-pkg-badge, .mh-pkg-feat-input', serializePackages);
			$(document).on('change', '.mh-pkg-access-rules', serializePackages);
			$(document).on('select2:select select2:unselect', '.mh-pkg-access-rules', serializePackages);

			// Tab switching
			$(document).on('click', '.mh-tab-btn', function(){
				var target = $(this).data('tab');
				$('.mh-tab-btn').removeClass('mh-tab-btn--active');
				$(this).addClass('mh-tab-btn--active');
				$('.mh-plan-tab-panel').hide();
				$('#' + target).show();
			});
		}(jQuery));
		</script>

	</form>
</div>
