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
	$rule_message     = sanitize_textarea_field( wp_unslash( $_POST['rule_message'] ?? '' ) );
	$redirect_type    = sanitize_text_field( wp_unslash( $_POST['rule_redirect_type'] ?? 'login' ) );
	// Only persist a redirect URL when "Custom URL" is actually selected — otherwise a
	// stale URL from a previous edit could linger and get used if the admin switches back.
	$redirect_url     = ( $redirect_type === 'custom' ) ? esc_url_raw( wp_unslash( $_POST['rule_redirect_url'] ?? '' ) ) : '';

	if ( $edit_id === '' && ! $is_pro && count( $rules ) >= \Membership\Utils\Helper::max_free_access_rules() ) {
		$notice      = esc_html__( 'Free plan is limited to 2 access rules. Upgrade to Pro for unlimited rules.', 'memberhub' );
		$notice_type = 'error';
	} elseif ( ! empty( $rule_name ) ) {
		$rule_data = array( 'name' => $rule_name, 'type' => $rule_type, 'action' => $rule_action, 'content_ids' => $content_ids, 'message' => $rule_message, 'redirect_type' => $redirect_type, 'redirect_url' => $redirect_url );
		if ( $edit_id !== '' ) {
			foreach ( $rules as $i => $r ) {
				if ( is_array( $r ) && isset( $r['id'] ) && $r['id'] === $edit_id ) {
					$rules[ $i ] = array_merge( array( 'id' => $edit_id ), $rule_data );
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

// Handle delete
if ( isset( $_GET['mh_delete'] ) && $rule_id !== '' &&
	isset( $_GET['_wpnonce'] ) &&
	wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mh_delete_rule_' . $rule_id )
) {
	$rules = get_option( 'mh_access_rules', array() );
	$rules = array_values( array_filter( $rules, function( $r ) use ( $rule_id ) {
		return ! ( is_array( $r ) && isset( $r['id'] ) && $r['id'] === $rule_id );
	} ) );
	update_option( 'mh_access_rules', $rules );
	$notice  = esc_html__( 'Access rule deleted.', 'memberhub' );
	$rule_id = '';
	$action  = '';
}

$rules = get_option( 'mh_access_rules', array() );

$editing   = false;
$edit_rule = array( 'id' => '', 'name' => '', 'type' => 'posts', 'action' => 'hide', 'content_ids' => array(), 'message' => '', 'redirect_type' => 'login', 'redirect_url' => '' );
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
$rule_actions = array(
	'hide'     => esc_html__( 'Hide content', 'memberhub' ),
	'redirect' => esc_html__( 'Redirect to URL', 'memberhub' ),
	'message'  => esc_html__( 'Show restricted message', 'memberhub' ),
);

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
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $edit_rule['type'] ?? 'posts', $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>

						<div class="mh-field-group" id="mh-rule-items-wrap" style="margin:14px 0;gap:10px;">
							<label class="mh-label"><?php esc_html_e( 'Specific Items', 'memberhub' ); ?></label>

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
									<?php foreach ( $item_products as $key => $label ) : ?>
									<option value="<?php echo esc_attr( $key ); ?>" <?php echo in_array( (string) $key, array_map( 'strval', $edit_content_ids ), true ) ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<?php endif; ?>

							<span class="mh-field-hint"><?php esc_html_e( 'Optional — leave empty to apply this rule to all items of the selected content type.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="rule_action"><?php esc_html_e( 'Restriction Action', 'memberhub' ); ?></label>
							<select id="rule_action" name="rule_action"
								class="mh-select<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								<?php echo esc_attr( $dis ); ?>>
								<?php foreach ( $rule_actions as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $edit_rule['action'] ?? 'hide', $key ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="mh-field-hint"><?php esc_html_e( 'What happens when a non-member accesses restricted content.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group" id="mh-rule-message-wrap">
							<label class="mh-label" for="rule_message"><?php esc_html_e( 'Restricted Message', 'memberhub' ); ?></label>
							<textarea id="rule_message" name="rule_message" rows="3"
								class="mh-textarea<?php echo $limit_reached ? ' mh-select--disabled' : ''; ?>"
								placeholder="<?php esc_attr_e( 'e.g. This content is available to members only. Please upgrade your plan to view it.', 'memberhub' ); ?>"
								<?php echo esc_attr( $dis ); ?>><?php echo esc_textarea( $edit_rule['message'] ?? '' ); ?></textarea>
							<span class="mh-field-hint"><?php esc_html_e( 'Shown to non-members instead of the restricted content.', 'memberhub' ); ?></span>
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
								<th><?php esc_html_e( 'Items', 'memberhub' ); ?></th>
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
							$action_label  = $rule_actions[ $rule['action'] ?? 'hide' ] ?? $rule['action'];
							$rule_items    = is_array( $rule['content_ids'] ?? null ) ? $rule['content_ids'] : array();
							$items_label   = empty( $rule_items )
								? esc_html__( 'All', 'memberhub' )
								/* translators: %d: number of specific items selected */
								: sprintf( esc_html__( '%d selected', 'memberhub' ), count( $rule_items ) );
						?>
						<tr>
							<td><strong><?php echo esc_html( $rule['name'] ); ?></strong></td>
							<td><?php echo esc_html( $type_label ); ?></td>
							<td><?php echo esc_html( $items_label ); ?></td>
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
</style>
<script>
(function($){
	function syncRuleItems() {
		var type = $('#rule_type').val();
		$('.mh-rule-items-option').each(function(){
			$(this).toggle( $(this).data('rule-type') === type );
		});
	}
	function syncActionOptions() {
		// For Pages, only "Redirect to URL" is offered — "Hide content" and
		// "Show restricted message" are hidden to keep Page restriction simple.
		var type = $('#rule_type').val();
		var $hideOpt = $('#rule_action option[value="hide"]');
		var $msgOpt  = $('#rule_action option[value="message"]');
		if ( type === 'pages' ) {
			if ( $('#rule_action').val() !== 'redirect' ) {
				$('#rule_action').val('redirect');
			}
			$hideOpt.hide().prop('disabled', true);
			$msgOpt.hide().prop('disabled', true);
		} else {
			$hideOpt.show().prop('disabled', false);
			$msgOpt.show().prop('disabled', false);
		}
	}
	function syncRuleMessage() {
		var action = $('#rule_action').val();
		var isRedirect = ( action === 'redirect' );
		$('#mh-rule-message-wrap').toggle( action === 'message' );
		$('#mh-rule-redirect-wrap').toggle( isRedirect );
		$('#mh-rule-redirect-url-wrap').toggle( isRedirect && $('#rule_redirect_type').val() === 'custom' );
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
