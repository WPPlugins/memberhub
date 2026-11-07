<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$is_pro = class_exists( 'MemberhubPro' );

$action  = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$rule_id = isset( $_GET['rule_id'] ) ? sanitize_text_field( wp_unslash( $_GET['rule_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$notice  = '';
$notice_type = 'success';

// Handle save
if ( isset( $_POST['mh_save_rule'] ) && check_admin_referer( 'mh_rule_action' ) ) {
	$rules       = get_option( 'mh_access_rules', array() );
	$rule_name   = sanitize_text_field( wp_unslash( $_POST['rule_name'] ?? '' ) );
	$rule_type   = sanitize_text_field( wp_unslash( $_POST['rule_type'] ?? 'posts' ) );
	$rule_action = sanitize_text_field( wp_unslash( $_POST['rule_action'] ?? 'hide' ) );
	$edit_id     = sanitize_text_field( wp_unslash( $_POST['edit_id'] ?? '' ) );

	$content_ids_raw = isset( $_POST[ 'rule_items_' . $rule_type ] ) ? (array) wp_unslash( $_POST[ 'rule_items_' . $rule_type ] ) : array();
	$content_ids      = array_map( 'sanitize_text_field', $content_ids_raw );
	// "All Products" is exclusive with specific items — normalize to the
	// same empty-array "applies to all" state every other content type uses.
	if ( $rule_type === 'products' && in_array( 'all', $content_ids, true ) ) {
		$content_ids = array();
	}
	$rule_value       = isset( $_POST['rule_value'] ) ? floatval( wp_unslash( $_POST['rule_value'] ) ) : 0;
	$rule_message     = sanitize_textarea_field( wp_unslash( $_POST['rule_message'] ?? '' ) );
	// Purchase/subscription page linked from the restricted message ("Become a Member" button).
	// Also used by Entire Site rules: where logged-in non-members are sent to buy a plan.
	$subscription_url = ( $rule_action === 'message' || $rule_type === 'site' ) ? esc_url_raw( wp_unslash( $_POST['rule_subscription_url'] ?? '' ) ) : '';
	$redirect_type    = sanitize_text_field( wp_unslash( $_POST['rule_redirect_type'] ?? 'login' ) );
	// Only persist a redirect URL when "Custom URL" is actually selected — otherwise a
	// stale URL from a previous edit could linger and get used if the admin switches back.
	$redirect_url     = ( $redirect_type === 'custom' ) ? esc_url_raw( wp_unslash( $_POST['rule_redirect_url'] ?? '' ) ) : '';

	$pro_only_actions = array( 'change_price', 'percent_discount', 'fixed_discount', 'cart_discount', 'free_shipping' );
	// Site-wide content types — enforced by MemberHub Pro (Site Lock / Media Protection).
	$pro_only_types   = array( 'site', 'media' );
	// Entire Site always redirects; Media Files allows hide (403) or redirect.
	if ( $rule_type === 'site' || ( $rule_type === 'media' && ! in_array( $rule_action, array( 'hide', 'redirect' ), true ) ) ) {
		$rule_action = 'redirect';
	}
	// Entire Site picks its own target (first public page, else login), so no redirect settings.
	if ( $rule_type === 'site' ) {
		$redirect_type = 'login';
		$redirect_url  = '';
	}
	// Entire Site: page members land on after logging in (0 = the page they tried to open).
	$after_login_page = ( $rule_type === 'site' ) ? absint( wp_unslash( $_POST['rule_after_login_page'] ?? 0 ) ) : 0;

	if ( $edit_id === '' && ! $is_pro && count( $rules ) >= \Membership\Utils\Helper::max_free_access_rules() ) {
		$notice      = esc_html__( 'Free plan is limited to 2 access rules. Upgrade to Pro for unlimited rules.', 'memberhub' );
		$notice_type = 'error';
	} elseif ( ! $is_pro && in_array( $rule_action, $pro_only_actions, true ) ) {
		$notice      = esc_html__( 'This restriction action requires MemberHub Pro.', 'memberhub' );
		$notice_type = 'error';
	} elseif ( ! $is_pro && in_array( $rule_type, $pro_only_types, true ) ) {
		$notice      = esc_html__( 'This content type requires MemberHub Pro.', 'memberhub' );
		$notice_type = 'error';
	} elseif ( ! empty( $rule_name ) ) {
		$rule_data = array( 'name' => $rule_name, 'type' => $rule_type, 'action' => $rule_action, 'content_ids' => $content_ids, 'value' => $rule_value, 'message' => $rule_message, 'subscription_url' => $subscription_url, 'redirect_type' => $redirect_type, 'redirect_url' => $redirect_url, 'after_login_page' => $after_login_page );
		if ( $edit_id !== '' ) {
			foreach ( $rules as $i => $r ) {
				if ( is_array( $r ) && isset( $r['id'] ) && $r['id'] === $edit_id ) {
					$rules[ $i ] = array_merge( array( 'id' => $edit_id, 'disabled' => ! empty( $r['disabled'] ) ), $rule_data );
				}
			}
			$notice = esc_html__( 'Access rule updated.', 'memberhub' );
		} else {
			$rules[] = array_merge( array( 'id' => uniqid( 'mhrule_' ) ), $rule_data );
			$notice  = esc_html__( 'Access rule added.', 'memberhub' );
		}
		update_option( 'mh_access_rules', $rules );
		$action  = '';
		$rule_id = '';
	} else {
		$notice      = esc_html__( 'Rule name is required.', 'memberhub' );
		$notice_type = 'error';
	}
}

// Handle enable / disable toggle
if ( isset( $_GET['mh_toggle'] ) && $rule_id !== '' &&
	isset( $_GET['_wpnonce'] ) &&
	wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mh_toggle_rule_' . $rule_id )
) {
	$rules = get_option( 'mh_access_rules', array() );
	foreach ( $rules as $i => $r ) {
		if ( is_array( $r ) && isset( $r['id'] ) && $r['id'] === $rule_id ) {
			$rules[ $i ]['disabled'] = empty( $r['disabled'] );
			$notice = $rules[ $i ]['disabled']
				? esc_html__( 'Access rule disabled.', 'memberhub' )
				: esc_html__( 'Access rule enabled.', 'memberhub' );
			break;
		}
	}
	update_option( 'mh_access_rules', $rules );
	$rule_id = '';
	$action  = '';
}

// Handle delete
if ( isset( $_GET['mh_delete'] ) && $rule_id !== '' &&
	isset( $_GET['_wpnonce'] ) &&
	wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mh_delete_rule_' . $rule_id )
) {
	// Find plans (Subscriptions) this rule is assigned to via `plan_access_rules` —
	// deleting it out from under an assigned plan would silently break that plan's
	// restriction, so block the delete and name the plans instead.
	$assigning_plans = array();
	foreach ( \Membership\Core\Models\Plans::get_all_plans( -1, false, false ) as $plan ) {
		$plan_rules = isset( $plan['plan_access_rules'] ) && is_array( $plan['plan_access_rules'] ) ? $plan['plan_access_rules'] : array();
		if ( in_array( $rule_id, $plan_rules, true ) ) {
			$assigning_plans[] = $plan['plan_name'];
		}
	}

	/**
	 * Other things a rule is assigned to (e.g. MemberHub Pro subscription products).
	 */
	$assigning_plans = (array) apply_filters( 'memberhub/access_rules/assigned_to', $assigning_plans, $rule_id );

	if ( ! empty( $assigning_plans ) ) {
		$notice      = sprintf(
			/* translators: %s: comma-separated list of subscription/plan names */
			esc_html__( 'This access rule can\'t be deleted — it\'s assigned to: %s. Remove it from those first.', 'memberhub' ),
			esc_html( implode( ', ', $assigning_plans ) )
		);
		$notice_type = 'error';
	} else {
		$rules = get_option( 'mh_access_rules', array() );
		$rules = array_values( array_filter( $rules, function( $r ) use ( $rule_id ) {
			return ! ( is_array( $r ) && isset( $r['id'] ) && $r['id'] === $rule_id );
		} ) );
		update_option( 'mh_access_rules', $rules );
		$notice = esc_html__( 'Access rule deleted.', 'memberhub' );
	}
	$rule_id = '';
	$action  = '';
}

$rules = get_option( 'mh_access_rules', array() );

$editing   = false;
$edit_rule = array( 'id' => '', 'name' => '', 'type' => 'posts', 'action' => 'hide', 'content_ids' => array(), 'value' => '', 'message' => '', 'subscription_url' => '', 'redirect_type' => 'login', 'redirect_url' => '', 'after_login_page' => 0 );
if ( $action === 'edit' && $rule_id !== '' ) {
	foreach ( $rules as $r ) {
		if ( is_array( $r ) && isset( $r['id'] ) && $r['id'] === $rule_id ) {
			$editing   = true;
			$edit_rule = array_merge( $edit_rule, $r );
			break;
		}
	}
}
$edit_content_ids = is_array( $edit_rule['content_ids'] ?? array() ) ? $edit_rule['content_ids'] : array();

if ( empty( $notice ) && isset( $_GET['mh_saved'] ) ) {
	$notice = esc_html__( 'Changes saved.', 'memberhub' );
}

$content_types = array();
if ( \Membership\Utils\Helper::is_module_enabled( 'wp_modules' ) ) {
	$content_types['posts']      = esc_html__( 'Posts', 'memberhub' );
	$content_types['pages']      = esc_html__( 'Pages', 'memberhub' );
	$content_types['categories'] = esc_html__( 'Post Categories', 'memberhub' );
}
if ( \Membership\Utils\Helper::is_module_enabled( 'woo_modules' ) ) {
	$content_types['products'] = esc_html__( 'WooCommerce Products', 'memberhub' );
}
// Site-wide content types (enforced by MemberHub Pro).
$pro_content_types        = array( 'site', 'media' );
$content_types['site']  = esc_html__( 'Entire Site — Members-Only Website', 'memberhub' );
$content_types['media'] = esc_html__( 'Media Files — Protect Uploads (Videos, PDFs…)', 'memberhub' );

$item_site = array( 'front' => esc_html__( 'Homepage (front page)', 'memberhub' ) ) + \Membership\Utils\Helper::get_pages_for_select();
$item_media = array(
	'image'    => esc_html__( 'Images', 'memberhub' ),
	'video'    => esc_html__( 'Videos', 'memberhub' ),
	'audio'    => esc_html__( 'Audio', 'memberhub' ),
	'document' => esc_html__( 'Documents (PDF, Office, text)', 'memberhub' ),
	'archive'  => esc_html__( 'Archives (ZIP, RAR, 7z)', 'memberhub' ),
);

$rule_actions = array(
	'hide'     => esc_html__( 'Hide content', 'memberhub' ),
	'redirect' => esc_html__( 'Redirect to URL', 'memberhub' ),
	'message'  => esc_html__( 'Show restricted message', 'memberhub' ),
);

// WooCommerce Products-only actions. "Hide" actions restrict non-members of the
// assigned plans; price/discount/shipping actions are benefits applied to members
// of the assigned plans (enforced by the Pro plugin).
$woo_rule_actions = array(
	'hide_prices'      => array( 'label' => esc_html__( 'Hide Prices', 'memberhub' ), 'pro' => false ),
	'hide_product'     => array( 'label' => esc_html__( 'Hide Product', 'memberhub' ), 'pro' => false ),
	'change_price'     => array( 'label' => esc_html__( 'Change Price', 'memberhub' ), 'pro' => true ),
	'percent_discount' => array( 'label' => esc_html__( 'Percentage Discount', 'memberhub' ), 'pro' => true ),
	'fixed_discount'   => array( 'label' => esc_html__( 'Fixed Discount', 'memberhub' ), 'pro' => true ),
	'cart_discount'    => array( 'label' => esc_html__( 'Cart Discount', 'memberhub' ), 'pro' => true ),
	'free_shipping'    => array( 'label' => esc_html__( 'Free Shipping', 'memberhub' ), 'pro' => true ),
);
if ( ! \Membership\Utils\Helper::is_module_enabled( 'woo_modules' ) ) {
	$woo_rule_actions = array();
}
$woo_action_labels = wp_list_pluck( $woo_rule_actions, 'label' );
$woo_pro_actions   = array_keys( array_filter( $woo_rule_actions, function( $a ) { return ! empty( $a['pro'] ); } ) );
$woo_value_actions = array( 'change_price', 'percent_discount', 'fixed_discount', 'cart_discount' );

$item_posts      = \Membership\Utils\Helper::get_all_post( 'post' );
$item_pages      = \Membership\Utils\Helper::get_pages_for_select();
$item_categories = \Membership\Utils\Helper::get_categories( 'category' );
$item_products   = \Membership\Utils\Helper::is_module_enabled( 'woo_modules' ) ? \Membership\Utils\Helper::get_products() : array();

$rule_count    = count( $rules );
$max_free      = \Membership\Utils\Helper::max_free_access_rules();
$limit_reached = ! $is_pro && ! $editing && $rule_count >= $max_free;
?>
<div class="mh-plan-page">

	<div class="mh-breadcrumb">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-plans' ) ); ?>"><?php esc_html_e( 'Plans', 'memberhub' ); ?></a>
		<span class="mh-bc-sep">&rsaquo;</span>
		<span><?php esc_html_e( 'Access Rules', 'memberhub' ); ?></span>
	</div>

	<div class="mh-page-header">
		<div class="mh-page-header__info">
			<h1 class="mh-page-title">
				<?php esc_html_e( 'Access Rules', 'memberhub' ); ?>
				<?php if ( ! $is_pro ) : ?>
				<span class="mh-pro-badge" style="font-size:11px;vertical-align:middle">
					<?php echo esc_html( sprintf( /* translators: 1: rules used, 2: free rule limit */ __( '%1$d / %2$d Free', 'memberhub' ), $rule_count, $max_free ) ); ?>
				</span>
				<?php endif; ?>
			</h1>
			<p class="mh-page-desc"><?php esc_html_e( 'Define reusable content access rules that can be assigned to membership plans.', 'memberhub' ); ?></p>
		</div>
		<?php if ( ! $is_pro ) : ?>
		<div class="mh-page-actions">
			<a href="https://wpbens.com/plugin/memberhub" target="_blank" class="button button-primary">
				<?php esc_html_e( 'Upgrade to Pro', 'memberhub' ); ?>
			</a>
		</div>
		<?php endif; ?>
	</div>

	<?php if ( $limit_reached ) : ?>
	<div class="notice notice-warning" style="margin:0 0 16px">
		<p><?php echo esc_html( sprintf( /* translators: %d: free rule limit */ __( "You've reached the free plan limit of %d access rules. Upgrade to Pro for unlimited rules.", 'memberhub' ), $max_free ) ); ?></p>
	</div>
	<?php endif; ?>

	<?php if ( ! empty( $notice ) ) : ?>
	<div class="notice notice-<?php echo esc_attr( $notice_type ); ?> is-dismissible" style="margin:0 0 16px">
		<p><?php echo esc_html( $notice ); ?></p>
	</div>
	<?php endif; ?>

	<div class="mh-plan-grid mh-plan-grid--categories">

		<!-- Add / Edit Form -->
		<div class="mh-plan-col">
			<div class="mh-card">
				<div class="mh-card-header">
					<?php echo $editing ? esc_html__( 'Edit Rule', 'memberhub' ) : esc_html__( 'Add New Rule', 'memberhub' ); ?>
				</div>
				<div class="mh-card-body">
					<form method="post" class="mh-rule-form"
						action="<?php echo esc_url( admin_url( 'admin.php?page=um-access-rules' . ( $editing ? '&action=edit&rule_id=' . esc_attr( $rule_id ) : '' ) ) ); ?>">
						<?php wp_nonce_field( 'mh_rule_action' ); ?>
						<input type="hidden" name="edit_id" value="<?php echo esc_attr( $edit_rule['id'] ); ?>">
						<?php $dis = $limit_reached ? 'disabled' : ''; ?>

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="rule_name"><?php esc_html_e( 'Rule Name', 'memberhub' ); ?></label>
							<input type="text" id="rule_name" name="rule_name"
								value="<?php echo esc_attr( $edit_rule['name'] ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. Members-only posts', 'memberhub' ); ?>"
								class="mh-input<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								<?php echo esc_attr( $dis ); ?>>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="rule_type"><?php esc_html_e( 'Content Type', 'memberhub' ); ?></label>
							<select id="rule_type" name="rule_type"
								class="mh-select<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								<?php echo esc_attr( $dis ); ?>>
								<?php foreach ( $content_types as $key => $label ) : ?>
								<?php $type_locked = ! $is_pro && in_array( $key, $pro_content_types, true ); ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php disabled( $type_locked ); ?> <?php selected( $edit_rule['type'] ?? 'posts', $key ); ?>><?php echo esc_html( $label . ( $type_locked ? ' (' . __( 'Pro', 'memberhub' ) . ')' : '' ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="mh-field-group" id="mh-rule-items-wrap" style="margin:14px 0;gap:10px;">
							<label class="mh-label" id="mh-rule-items-label"><?php esc_html_e( 'Specific Items', 'memberhub' ); ?></label>

							<div class="mh-rule-items-option" data-rule-type="posts" style="margin-bottom:8px;">
								<select id="rule_items_posts" name="rule_items_posts[]" multiple
									class="mh-select mh-rule-items<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
									<?php echo esc_attr( $dis ); ?>>
									<?php foreach ( $item_posts as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php echo in_array( (string) $key, array_map( 'strval', $edit_content_ids ), true ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mh-rule-items-option" data-rule-type="pages" style="margin-bottom:8px;">
								<select id="rule_items_pages" name="rule_items_pages[]" multiple
									class="mh-select mh-rule-items<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
									<?php echo esc_attr( $dis ); ?>>
									<?php foreach ( $item_pages as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php echo in_array( (string) $key, array_map( 'strval', $edit_content_ids ), true ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mh-rule-items-option" data-rule-type="categories" style="margin-bottom:8px;">
								<select id="rule_items_categories" name="rule_items_categories[]" multiple
									class="mh-select mh-rule-items<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
									<?php echo esc_attr( $dis ); ?>>
									<?php foreach ( $item_categories as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php echo in_array( (string) $key, array_map( 'strval', $edit_content_ids ), true ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<?php if ( \Membership\Utils\Helper::is_module_enabled( 'woo_modules' ) ) : ?>
							<div class="mh-rule-items-option" data-rule-type="products" style="margin-bottom:8px;">
								<select id="rule_items_products" name="rule_items_products[]" multiple
									class="mh-select mh-rule-items<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
									<?php echo esc_attr( $dis ); ?>>
									<?php
									// "All" is exclusive with specific items — selected by default for a new
									// rule, and whenever content_ids is empty (the "applies to all" state).
									$products_all_selected = empty( $edit_content_ids ) || in_array( 'all', $edit_content_ids, true );
									?>
									<option value="all" <?php echo $products_all_selected ? 'selected' : ''; ?>><?php esc_html_e( 'All Products', 'memberhub' ); ?></option>
									<?php foreach ( $item_products as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php echo in_array( (string) $key, array_map( 'strval', $edit_content_ids ), true ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<?php endif; ?>

							<div class="mh-rule-items-option" data-rule-type="site" style="margin-bottom:8px;">
								<select id="rule_items_site" name="rule_items_site[]" multiple
									class="mh-select mh-rule-items<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
									<?php echo esc_attr( $dis ); ?>>
									<?php foreach ( $item_site as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php echo ( ( $edit_rule['type'] ?? '' ) === 'site' && in_array( (string) $key, array_map( 'strval', $edit_content_ids ), true ) ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mh-rule-items-option" data-rule-type="media" style="margin-bottom:8px;">
								<select id="rule_items_media" name="rule_items_media[]" multiple
									class="mh-select mh-rule-items<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
									<?php echo esc_attr( $dis ); ?>>
									<?php foreach ( $item_media as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php echo ( ( $edit_rule['type'] ?? '' ) === 'media' && in_array( (string) $key, $edit_content_ids, true ) ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>

							<div class="mh-rule-type-info" data-rule-type="site" style="display:none">
								<strong><?php esc_html_e( 'How Entire Site works', 'memberhub' ); ?></strong>
								<ul>
									<li><?php esc_html_e( 'Locks all pages, posts, feeds and the REST API.', 'memberhub' ); ?></li>
									<li><?php esc_html_e( 'Visitors are sent to your public homepage (or the first public page) to log in; with no public page, to the WordPress login.', 'memberhub' ); ?></li>
									<li><?php esc_html_e( 'Admins and wp-admin are never locked.', 'memberhub' ); ?></li>
									<li><?php esc_html_e( 'Subscription, checkout and account pages stay open so visitors can join.', 'memberhub' ); ?></li>
									<li><?php echo wp_kses( __( 'Add a login form with <code>[memberhub_login_form]</code>.', 'memberhub' ), array( 'code' => array() ) ); ?></li>
								</ul>
							</div>
							<div class="mh-rule-type-info" data-rule-type="media" style="display:none">
								<strong><?php esc_html_e( 'How Media Files works', 'memberhub' ); ?></strong>
								<ul>
									<li><?php esc_html_e( 'Protects files in wp-content/uploads (e.g. videos, PDFs).', 'memberhub' ); ?></li>
									<li><?php esc_html_e( 'Theme CSS, JS and fonts are never blocked.', 'memberhub' ); ?></li>
									<li><?php esc_html_e( 'Hide content shows an error; Redirect sends visitors to login.', 'memberhub' ); ?></li>
								</ul>
							</div>

							<span class="mh-field-hint" id="mh-rule-items-hint"><?php esc_html_e( 'Optional — leave empty to apply this rule to all items of the selected content type.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group" id="mh-rule-after-login-wrap">
							<label class="mh-label" for="rule_after_login_page"><?php esc_html_e( 'After Login, Go To', 'memberhub' ); ?></label>
							<select id="rule_after_login_page" name="rule_after_login_page"
								class="mh-select<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								<?php echo esc_attr( $dis ); ?>>
								<option value="0"><?php esc_html_e( 'The page they tried to open', 'memberhub' ); ?></option>
								<?php foreach ( $item_pages as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( (int) ( $edit_rule['after_login_page'] ?? 0 ), (int) $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="mh-field-hint"><?php esc_html_e( 'Where members land after they log in.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group" id="mh-rule-action-wrap">
							<label class="mh-label" for="rule_action"><?php esc_html_e( 'Restriction Action', 'memberhub' ); ?></label>
							<select id="rule_action" name="rule_action"
								class="mh-select<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								<?php echo esc_attr( $dis ); ?>>
								<?php foreach ( $rule_actions as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $edit_rule['action'] ?? 'hide', $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
								<?php foreach ( $woo_rule_actions as $key => $w_action ) :
									$is_pro_action = ! empty( $w_action['pro'] );
									$locked        = $is_pro_action && ! $is_pro;
								?>
								<option value="<?php echo esc_attr( $key ); ?>"
									class="mh-woo-action"
									<?php disabled( $locked ); ?>
									<?php selected( $edit_rule['action'] ?? 'hide', $key ); ?>>
									<?php echo esc_html( $w_action['label'] . ( $locked ? ' (' . __( 'Pro', 'memberhub' ) . ')' : '' ) ); ?>
								</option>
								<?php endforeach; ?>
							</select>
							<span class="mh-field-hint"><?php esc_html_e( 'What happens when a non-member accesses restricted content.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group" id="mh-rule-value-wrap">
							<label class="mh-label" for="rule_value"><?php esc_html_e( 'Value', 'memberhub' ); ?></label>
							<input type="number" id="rule_value" name="rule_value" step="0.01" min="0"
								class="mh-input<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								value="<?php echo esc_attr( $edit_rule['value'] ?? '' ); ?>"
								<?php echo esc_attr( $dis ); ?>>
							<span class="mh-field-hint" id="mh-rule-value-hint"></span>
						</div>

						<div class="mh-field-group" id="mh-rule-message-wrap">
							<label class="mh-label" for="rule_message"><?php esc_html_e( 'Restricted Message', 'memberhub' ); ?></label>
							<textarea id="rule_message" name="rule_message" rows="3"
								class="mh-textarea<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								placeholder="<?php esc_attr_e( 'e.g. This content is available to members only. Please upgrade your plan to view it.', 'memberhub' ); ?>"
								<?php echo esc_attr( $dis ); ?>><?php echo esc_textarea( $edit_rule['message'] ?? '' ); ?></textarea>
							<span class="mh-field-hint"><?php esc_html_e( 'Shown to non-members instead of the restricted content.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group" id="mh-rule-subscription-url-wrap">
							<label class="mh-label" for="rule_subscription_url"><?php esc_html_e( 'Subscription URL', 'memberhub' ); ?></label>
							<input type="url" id="rule_subscription_url" name="rule_subscription_url"
								class="mh-input<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								value="<?php echo esc_attr( $edit_rule['subscription_url'] ?? '' ); ?>"
								placeholder="<?php esc_attr_e( 'https://example.com/pricing', 'memberhub' ); ?>"
								<?php echo esc_attr( $dis ); ?>>
							<span class="mh-field-hint" id="mh-rule-subscription-url-hint"
								data-hint-site="<?php esc_attr_e( 'Where non-members go to purchase a plan — used by the "Become a member" link on the login form. Blocked visitors are always sent to your Public Pages first. This page always stays unlocked.', 'memberhub' ); ?>"><?php esc_html_e( 'Where non-members go to purchase a subscription. Adds a "Become a Member" button to the message. Leave empty to use the default subscription page.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group" id="mh-rule-redirect-wrap">
							<label class="mh-label"><?php esc_html_e( 'Redirect To', 'memberhub' ); ?></label>
							<select id="rule_redirect_type" name="rule_redirect_type"
								class="mh-select<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								<?php echo esc_attr( $dis ); ?>>
								<option value="login" <?php selected( $edit_rule['redirect_type'] ?? 'login', 'login' ); ?>><?php esc_html_e( 'Login page', 'memberhub' ); ?></option>
								<option value="custom" <?php selected( $edit_rule['redirect_type'] ?? 'login', 'custom' ); ?>><?php esc_html_e( 'Custom URL', 'memberhub' ); ?></option>
							</select>
						</div>

						<div class="mh-field-group" id="mh-rule-redirect-url-wrap">
							<label class="mh-label" for="rule_redirect_url"><?php esc_html_e( 'Redirect URL', 'memberhub' ); ?></label>
							<input type="url" id="rule_redirect_url" name="rule_redirect_url"
								class="mh-input<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								value="<?php echo esc_attr( $edit_rule['redirect_url'] ?? '' ); ?>"
								placeholder="<?php esc_attr_e( 'https://example.com/upgrade', 'memberhub' ); ?>"
								<?php echo esc_attr( $dis ); ?>>
							<span class="mh-field-hint"><?php esc_html_e( 'Where non-members are sent instead of the restricted content.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-cat-actions">
							<?php if ( ! $limit_reached ) : ?>
							<button type="submit" name="mh_save_rule" value="1" class="button button-primary">
								<?php echo $editing ? esc_html__( 'Update Rule', 'memberhub' ) : esc_html__( 'Add Rule', 'memberhub' ); ?>
							</button>
							<?php else : ?>
							<a href="https://wpbens.com/plugin/memberhub" target="_blank" class="button button-primary">
								<?php esc_html_e( 'Upgrade to Pro to Add More', 'memberhub' ); ?>
							</a>
							<?php endif; ?>
							<?php if ( $editing ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-access-rules' ) ); ?>" class="button">
								<?php esc_html_e( 'Cancel', 'memberhub' ); ?>
							</a>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</div>
		</div>

		<!-- Rules Table -->
		<div class="mh-plan-col mh-plan-col--aside">
			<div class="mh-card">
				<div class="mh-card-header"><?php esc_html_e( 'All Access Rules', 'memberhub' ); ?></div>
				<div class="mh-card-body mh-card-body--flush">
					<?php if ( empty( $rules ) ) : ?>
					<p class="mh-empty-msg"><?php esc_html_e( 'No access rules yet. Add one to get started.', 'memberhub' ); ?></p>
					<?php else : ?>
					<table class="wp-list-table widefat fixed striped mh-cat-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Rule Name', 'memberhub' ); ?></th>
								<th><?php esc_html_e( 'Type', 'memberhub' ); ?></th>
								<th><?php esc_html_e( 'Status', 'memberhub' ); ?></th>
								<th><?php esc_html_e( 'Action', 'memberhub' ); ?></th>
								<th class="mh-col-actions"><?php esc_html_e( 'Actions', 'memberhub' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $rules as $rule ) :
							if ( ! is_array( $rule ) || empty( $rule['id'] ) ) continue;
							$r_edit_url   = admin_url( 'admin.php?page=um-access-rules&action=edit&rule_id=' . rawurlencode( $rule['id'] ) );
							$r_delete_url = wp_nonce_url(
								admin_url( 'admin.php?page=um-access-rules&mh_delete=1&rule_id=' . rawurlencode( $rule['id'] ) ),
								'mh_delete_rule_' . $rule['id']
							);
							$type_label    = $content_types[ $rule['type'] ?? 'posts' ] ?? $rule['type'];
							$action_label  = $rule_actions[ $rule['action'] ?? 'hide' ] ?? $woo_action_labels[ $rule['action'] ?? '' ] ?? $rule['action'];
							$r_disabled   = ! empty( $rule['disabled'] );
							$r_toggle_url = wp_nonce_url(
								admin_url( 'admin.php?page=um-access-rules&mh_toggle=1&rule_id=' . rawurlencode( $rule['id'] ) ),
								'mh_toggle_rule_' . $rule['id']
							);
						?>
						<tr>
							<td><strong><?php echo esc_html( $rule['name'] ); ?></strong></td>
							<td><?php echo esc_html( $type_label ); ?></td>
							<td>
								<label class="input-section custom-switcher mh-rule-toggle"
									title="<?php echo $r_disabled ? esc_attr__( 'Disabled — click to enable', 'memberhub' ) : esc_attr__( 'Enabled — click to disable', 'memberhub' ); ?>">
									<input type="checkbox" class="switcher-ui-toggle mh-rule-toggle-input"
										data-toggle-url="<?php echo esc_url( $r_toggle_url ); ?>"
										aria-label="<?php echo esc_attr( sprintf( /* translators: %s: rule name */ __( 'Enable rule %s', 'memberhub' ), $rule['name'] ) ); ?>"
										<?php checked( ! $r_disabled ); ?>>
									<span class="slider round"></span>
								</label>
							</td>
							<td><?php echo esc_html( $action_label ); ?></td>
							<td>
								<a href="<?php echo esc_url( $r_edit_url ); ?>"><?php esc_html_e( 'Edit', 'memberhub' ); ?></a>
								<span class="mh-sep">|</span>
								<a href="<?php echo esc_url( $r_delete_url ); ?>"
									class="mh-link-danger"
									onclick="return confirm('<?php esc_attr_e( 'Delete this rule?', 'memberhub' ); ?>')">
									<?php esc_html_e( 'Delete', 'memberhub' ); ?>
								</a>
							</td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php endif; ?>
				</div>
			</div>
		</div>

	</div>
</div>
<style>
.mh-rule-form .mh-field-group{margin-bottom:18px}
.mh-rule-form .mh-field-group:last-of-type{margin-bottom:0}
.mh-rule-form .mh-field-hint{display:block;margin-top:6px;font-size:13px;line-height:1.5;color:#4b5563}
.mh-rule-type-info{margin:4px 0 8px;padding:12px 14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:6px;font-size:13px;line-height:1.55;color:#1f2937}
.mh-rule-type-info strong{display:block;margin-bottom:4px;font-size:13px}
.mh-rule-type-info ul{margin:0;padding-left:18px;list-style:disc}
.mh-rule-type-info li{margin:2px 0}
.mh-rule-type-info code{font-size:12px;padding:1px 4px}
.mh-rule-toggle.custom-switcher{margin:0}
</style>
<script>
(function($){
	// Drop the one-shot toggle params so a page refresh doesn't flip the rule again.
	if ( window.history && window.history.replaceState && /[?&]mh_toggle=/.test( window.location.search ) ) {
		window.history.replaceState( null, '', <?php echo wp_json_encode( admin_url( 'admin.php?page=um-access-rules' ) ); ?> );
	}
	$(document).on('change', '.mh-rule-toggle-input', function(){
		var url = $(this).data('toggle-url');
		if ( url ) {
			$('.mh-rule-toggle-input').prop('disabled', true);
			window.location.href = url;
		}
	});
	var itemsHints = {
		site:  '<?php echo esc_js( __( 'Select pages that stay public, e.g. your login homepage.', 'memberhub' ) ); ?>',
		media: '<?php echo esc_js( __( 'Select file types to protect. Leave empty to protect all files.', 'memberhub' ) ); ?>'
	};
	var defaultItemsHint = $('#mh-rule-items-hint').text();
	var itemsLabels = {
		site:  '<?php echo esc_js( __( 'Public Pages (open to everyone)', 'memberhub' ) ); ?>',
		media: '<?php echo esc_js( __( 'File Types to Protect', 'memberhub' ) ); ?>'
	};
	var defaultItemsLabel = $('#mh-rule-items-label').text();
	function syncRuleItems() {
		var type = $('#rule_type').val();
		$('.mh-rule-items-option').each(function(){
			$(this).toggle( $(this).data('rule-type') === type );
		});
		$('#mh-rule-items-hint').text( itemsHints[ type ] || defaultItemsHint );
		$('#mh-rule-items-label').text( itemsLabels[ type ] || defaultItemsLabel );
		$('.mh-rule-type-info').each(function(){
			$(this).toggle( $(this).data('rule-type') === type );
		});
	}
	var wooProLocked = <?php echo $is_pro ? 'false' : 'true'; ?>;
	var wooProActions = <?php echo wp_json_encode( $woo_pro_actions ); ?>;
	function syncActionOptions() {
		// For Pages, only "Redirect to URL" is offered — "Hide content" and
		// "Show restricted message" are hidden to keep Page restriction simple.
		// For Products, only the WooCommerce actions are offered — the generic
		// "Hide content" / "Redirect to URL" / "Show restricted message" are hidden.
		var type = $('#rule_type').val();
		var $hideOpt     = $('#rule_action option[value="hide"]');
		var $redirectOpt = $('#rule_action option[value="redirect"]');
		var $msgOpt      = $('#rule_action option[value="message"]');
		var $wooOpts     = $('#rule_action option.mh-woo-action');
		// Entire Site always redirects, so the action picker is hidden.
		$('#mh-rule-action-wrap').toggle( type !== 'site' );
		$('#mh-rule-after-login-wrap').toggle( type === 'site' );
		if ( type === 'site' ) {
			$('#rule_action').val('redirect');
		}
		if ( type === 'site' || type === 'media' ) {
			if ( [ 'hide', 'redirect' ].indexOf( $('#rule_action').val() ) === -1 ) {
				$('#rule_action').val('redirect');
			}
			$msgOpt.hide().prop('disabled', true);
			$hideOpt.show().prop('disabled', false);
			$redirectOpt.show().prop('disabled', false);
		} else if ( type === 'pages' ) {
			if ( $('#rule_action').val() !== 'redirect' ) {
				$('#rule_action').val('redirect');
			}
			$hideOpt.hide().prop('disabled', true);
			$msgOpt.hide().prop('disabled', true);
			$redirectOpt.show().prop('disabled', false);
		} else if ( type === 'products' ) {
			$hideOpt.hide().prop('disabled', true);
			$msgOpt.hide().prop('disabled', true);
			$redirectOpt.hide().prop('disabled', true);
		} else {
			$hideOpt.show().prop('disabled', false);
			$msgOpt.show().prop('disabled', false);
			$redirectOpt.show().prop('disabled', false);
		}
		if ( type === 'products' ) {
			$wooOpts.show().each(function(){
				var locked = wooProLocked && wooProActions.indexOf( $(this).val() ) !== -1;
				$(this).prop('disabled', locked);
			});
			if ( ! $wooOpts.filter(':selected').length || $('#rule_action option:selected').prop('disabled') ) {
				$('#rule_action').val('hide_prices');
			}
		} else {
			if ( $wooOpts.filter(':selected').length ) {
				$('#rule_action').val( ( type === 'pages' || type === 'site' || type === 'media' ) ? 'redirect' : 'hide' );
			}
			$wooOpts.hide().prop('disabled', true);
		}
	}
	var valueActions = <?php echo wp_json_encode( $woo_value_actions ); ?>;
	var valueHints = {
		change_price:     '<?php echo esc_js( __( 'New product price shown to members of the assigned plans.', 'memberhub' ) ); ?>',
		percent_discount: '<?php echo esc_js( __( 'Discount percentage applied to product price for members of the assigned plans.', 'memberhub' ) ); ?>',
		fixed_discount:   '<?php echo esc_js( __( 'Fixed amount deducted from product price for members of the assigned plans.', 'memberhub' ) ); ?>',
		cart_discount:    '<?php echo esc_js( __( 'Amount deducted from the cart total for members of the assigned plans.', 'memberhub' ) ); ?>'
	};
	function syncRuleMessage() {
		var action = $('#rule_action').val();
		var isRedirect = ( action === 'redirect' ) && $('#rule_type').val() !== 'site';
		$('#mh-rule-message-wrap').toggle( action === 'message' );
		var isSite = $('#rule_type').val() === 'site';
		$('#mh-rule-subscription-url-wrap').toggle( action === 'message' || isSite );
		var $subHint = $('#mh-rule-subscription-url-hint');
		if ( ! $subHint.data('hint-default') ) {
			$subHint.data('hint-default', $subHint.text());
		}
		$subHint.text( isSite ? $subHint.data('hint-site') : $subHint.data('hint-default') );
		$('#mh-rule-redirect-wrap').toggle( isRedirect );
		$('#mh-rule-redirect-url-wrap').toggle( isRedirect && $('#rule_redirect_type').val() === 'custom' );
		var needsValue = valueActions.indexOf( action ) !== -1;
		$('#mh-rule-value-wrap').toggle( needsValue );
		if ( needsValue ) {
			$('#mh-rule-value-hint').text( valueHints[ action ] || '' );
		}
	}
	function initRuleItemsSelect2() {
		$('.mh-rule-items').each(function(){
			if ( ! $(this).hasClass('select2-hidden-accessible') ) {
				$(this).select2({
					placeholder: '<?php echo esc_js( esc_html__( 'Select items...', 'memberhub' ) ); ?>',
					allowClear: true,
					width: '100%'
				});
			}
		});
	}
	// "All Products" is exclusive with picking specific products.
	$('#rule_items_products').on('select2:select', function( e ){
		var $opts = $(this).find('option');
		if ( e.params.data.id === 'all' ) {
			$opts.not('[value="all"]').prop('selected', false);
		} else {
			$opts.filter('[value="all"]').prop('selected', false);
		}
		$(this).trigger('change');
	});
	$('#rule_items_products').on('select2:unselect', function( e ){
		if ( ! $(this).val() || ! $(this).val().length ) {
			$(this).find('option[value="all"]').prop('selected', true).trigger('change');
		}
	});
	$('#rule_type').on('change', function(){
		syncRuleItems();
		syncActionOptions();
		syncRuleMessage();
	});
	$('#rule_action').on('change', syncRuleMessage);
	$('#rule_redirect_type').on('change', syncRuleMessage);
	$(document).ready(function(){
		initRuleItemsSelect2();
		syncRuleItems();
		syncActionOptions();
		syncRuleMessage();
	});
}(jQuery));
</script>
