<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Core\Models\Plans as PlansModel;
use Membership\Core\Models\Members as MembersModel;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$id      = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$members = MembersModel::get_single_data( $id );
extract( $members );

$is_edit    = ! empty( $id );
$page_title = $is_edit ? esc_html__( 'Edit Member', 'memberhub' ) : esc_html__( 'Add New Member', 'memberhub' );
$page_desc  = $is_edit
	? esc_html__( "Update this member's subscription and access.", 'memberhub' )
	: esc_html__( 'Manually assign a subscription to a WordPress user.', 'memberhub' );

// Avatar initials
$initials = '';
if ( ! empty( $user_name ) ) {
	$parts    = explode( ' ', trim( $user_name ) );
	$initials = strtoupper( substr( $parts[0], 0, 1 ) );
	if ( count( $parts ) > 1 ) {
		$initials .= strtoupper( substr( end( $parts ), 0, 1 ) );
	}
}

// Plan data
$plan_name_label   = '';
$plan_billing_type = 'one_time';
$plan_id_single    = is_array( $member_plan_id ) ? ( ! empty( $member_plan_id[0] ) ? $member_plan_id[0] : '' ) : $member_plan_id;
if ( ! empty( $plan_id_single ) ) {
	$plan_data         = PlansModel::get_plan( $plan_id_single );
	$plan_name_label   = ! empty( $plan_data['plan_name'] ) ? $plan_data['plan_name'] : '';
	$plan_billing_type = ! empty( $plan_data['billing_type'] ) ? $plan_data['billing_type'] : 'one_time';
}

$member_since    = ! empty( $start_date )  ? gmdate( 'M j, Y', strtotime( $start_date ) )  : '—';
$expire_date_fmt = ! empty( $expire_date ) ? gmdate( 'M j, Y', strtotime( $expire_date ) ) : '—';
$status_active   = ( $status === 'yes' || $status === 'active' );
$status_labels   = array(
	'yes'    => esc_html__( 'Active', 'memberhub' ),
	'expire' => esc_html__( 'Expired', 'memberhub' ),
	'cancel' => esc_html__( 'Cancelled', 'memberhub' ),
	'pending' => esc_html__( 'Pending payment', 'memberhub' ),
);
$status_label    = $status_active ? $status_labels['yes'] : ( $status_labels[ $status ] ?? esc_html__( 'Inactive', 'memberhub' ) );
// Toggle reflects the admin "enabled" flag; an expired member can still be enabled.
$status_enabled  = ! in_array( $status, array( 'no', 'cancel' ), true );

$last_login_ts = 0;
if ( ! empty( $member_user ) ) {
	$sessions = get_user_meta( $member_user, 'session_tokens', true );
	if ( is_array( $sessions ) ) {
		foreach ( $sessions as $s ) {
			if ( ! empty( $s['login'] ) && $s['login'] > $last_login_ts ) {
				$last_login_ts = $s['login'];
			}
		}
	}
}
$last_login_fmt = $last_login_ts ? gmdate( 'M j, Y', $last_login_ts ) : '—';

$back_url  = esc_url( admin_url( 'admin.php?page=um-members' ) );
$all_plans = PlansModel::get_all_plans( -1, false, true );
?>

<div class="mh-plan-page mh-member-page">

	<!-- Page Header -->
	<div class="mh-page-header">
		<div class="mh-page-header__info">
			<h1 class="mh-page-title"><?php echo esc_html( $page_title ); ?></h1>
			<p class="mh-page-desc"><?php echo esc_html( $page_desc ); ?></p>
		</div>
		<div class="mh-page-actions">
			<span class="mh-save-notice" id="mh-save-notice" role="status" aria-live="polite" hidden>
				<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
				<span class="mh-save-notice__text"><?php esc_html_e( 'Member Updated Successfully', 'memberhub' ); ?></span>
			</span>
			<a href="<?php echo $back_url; ?>" class="mh-help-btn mh-back-btn">
				<span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>
				<?php esc_html_e( 'Back', 'memberhub' ); ?>
			</a>
		</div>
	</div>

	<form id="membership-settings" class="add-member">
		<input type="hidden" name="ID" value="<?php echo esc_attr( $ID ); ?>">
		<input type="hidden" name="membership_members" value="membership_members">
		<?php if ( $is_edit ) : ?>
		<input type="hidden" name="member_user" value="<?php echo esc_attr( $member_user ); ?>">
		<?php endif; ?>

		<?php if ( $is_edit ) : ?>

		<!-- Member card: profile + tabs + content in one container -->
		<div class="mh-member-card">

			<!-- Profile section -->
			<div class="mh-member-profile">
				<div class="mh-member-avatar"><?php echo esc_html( $initials ?: '?' ); ?></div>
				<div class="mh-member-info">
					<h2 class="mh-member-name"><?php echo esc_html( $user_name ?: '—' ); ?></h2>
					<p class="mh-member-email"><?php echo esc_html( $user_email ?: '—' ); ?></p>
					<p class="mh-member-meta">
						<?php esc_html_e( 'User ID:', 'memberhub' ); ?> <strong><?php echo esc_html( $member_user ); ?></strong>
						&nbsp;&nbsp;|&nbsp;&nbsp;
						<?php esc_html_e( 'Member since:', 'memberhub' ); ?> <?php echo esc_html( $member_since ); ?>
					</p>
				</div>
				<div class="mh-member-status-block">
					<span class="mh-member-badge mh-member-badge--<?php echo $status_active ? 'active' : 'inactive'; ?>" data-mh-status-badge>
						<span class="mh-status-dot-sm"></span>
						<span data-mh-status-badge-text><?php echo $status_active ? esc_html__( 'Active Member', 'memberhub' ) : esc_html__( 'Inactive Member', 'memberhub' ); ?></span>
					</span>
					<p class="mh-member-meta-right">
						<span><?php esc_html_e( 'Last login:', 'memberhub' ); ?></span>
						<strong><?php echo esc_html( $last_login_fmt ); ?></strong>
					</p>
					<p class="mh-member-meta-right">
						<span><?php esc_html_e( 'Status:', 'memberhub' ); ?></span>
						<strong class="<?php echo $status_active ? 'mh-text-active' : 'mh-text-inactive'; ?>" data-mh-status-text><?php echo esc_html( $status_label ); ?></strong>
					</p>
				</div>
			</div>

			<!-- Tab navigation -->
			<div class="mh-tabs-nav-wrap">
				<ul class="mh-tabs-nav">
					<li class="mh-tab-item mh-tab-item--active" data-tab="plan-access"><?php esc_html_e( 'Plan & Access', 'memberhub' ); ?></li>
					<li class="mh-tab-item" data-tab="account"><?php esc_html_e( 'Account', 'memberhub' ); ?></li>
					<li class="mh-tab-item" data-tab="permissions"><?php esc_html_e( 'Permissions', 'memberhub' ); ?></li>
					<li class="mh-tab-item" data-tab="activity"><?php esc_html_e( 'Activity', 'memberhub' ); ?></li>
					<li class="mh-tab-item" data-tab="notes"><?php esc_html_e( 'Notes', 'memberhub' ); ?></li>
				</ul>
			</div>

			<!-- Tab panels -->
			<div class="mh-tabs-content">

				<!-- TAB: Plan & Access -->
				<div class="mh-tab-panel mh-tab-panel--active" id="mh-tab-plan-access">
					<div class="mh-member-tab-grid">

						<div class="mh-member-tab-main">
							<h3 class="mh-tab-section-title"><?php esc_html_e( 'Plan & Access', 'memberhub' ); ?></h3>

							<div class="mh-field-group">
								<label class="mh-label" for="member_plan_id"><?php esc_html_e( 'Select Plan', 'memberhub' ); ?></label>
								<select id="member_plan_id" name="member_plan_id" class="mh-select">
									<option value=""><?php esc_html_e( '— Select a plan —', 'memberhub' ); ?></option>
									<?php foreach ( $all_plans as $pid => $pname ) : ?>
									<option value="<?php echo esc_attr( $pid ); ?>" <?php selected( $plan_id_single, $pid ); ?>>
										<?php echo esc_html( $pname ); ?>
									</option>
									<?php endforeach; ?>
								</select>
								<span class="mh-field-hint"><?php esc_html_e( 'Choose the plan this member should have access to.', 'memberhub' ); ?></span>
							</div>

							<div class="mh-field-group">
								<label class="mh-label" for="expire_date"><?php esc_html_e( 'Expiry Date', 'memberhub' ); ?></label>
								<div class="mh-input-icon-wrap">
									<span class="mh-input-icon dashicons dashicons-calendar-alt"></span>
									<input type="text" id="expire_date" name="expire_date"
										class="mh-input mh-input--has-icon mh-flatpickr-date"
										value="<?php echo esc_attr( $expire_date ); ?>"
										placeholder="<?php esc_attr_e( 'MM/DD/YYYY', 'memberhub' ); ?>">
								</div>
								<span class="mh-field-hint"><?php esc_html_e( "Set when this member's access expires.", 'memberhub' ); ?></span>
							</div>

							<div class="mh-field-group">
								<label class="mh-label"><?php esc_html_e( 'Quick Actions', 'memberhub' ); ?></label>
								<p class="mh-field-hint"><?php esc_html_e( 'Perform common actions for this member\'s plan.', 'memberhub' ); ?></p>
								<div class="mh-quick-actions">
									<button type="button" class="mh-qa-btn mh-qa-btn--extend" id="mh-qa-extend">
										<span class="mh-qa-icon dashicons dashicons-calendar"></span>
										<div class="mh-qa-text">
											<span class="mh-qa-label"><?php esc_html_e( 'Extend', 'memberhub' ); ?></span>
											<span class="mh-qa-desc"><?php esc_html_e( 'Add more time', 'memberhub' ); ?></span>
										</div>
									</button>
									<button type="button" class="mh-qa-btn mh-qa-btn--pause" id="mh-qa-pause">
										<span class="mh-qa-icon dashicons dashicons-controls-pause"></span>
										<div class="mh-qa-text">
											<span class="mh-qa-label"><?php esc_html_e( 'Pause', 'memberhub' ); ?></span>
											<span class="mh-qa-desc"><?php esc_html_e( 'Temporarily pause access', 'memberhub' ); ?></span>
										</div>
									</button>
									<button type="button" class="mh-qa-btn mh-qa-btn--cancel" id="mh-qa-cancel">
										<span class="mh-qa-icon dashicons dashicons-dismiss"></span>
										<div class="mh-qa-text">
											<span class="mh-qa-label"><?php esc_html_e( 'Cancel', 'memberhub' ); ?></span>
											<span class="mh-qa-desc"><?php esc_html_e( 'Cancel membership', 'memberhub' ); ?></span>
										</div>
									</button>
								</div>
							</div>

							<div class="mh-tab-actions">
								<button type="submit" class="button button-primary mh-save-btn"><?php esc_html_e( 'Save Changes', 'memberhub' ); ?></button>
								<a href="<?php echo $back_url; ?>" class="button mh-cancel-btn"><?php esc_html_e( 'Cancel', 'memberhub' ); ?></a>
							</div>
						</div>

						<div class="mh-member-tab-aside">
							<h3 class="mh-tab-section-title"><?php esc_html_e( 'Current Plan Summary', 'memberhub' ); ?></h3>
							<div class="mh-plan-summary">
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Plan', 'memberhub' ); ?></span>
									<span class="mh-summary-value mh-summary-value--accent"><?php echo esc_html( $plan_name_label ?: '—' ); ?></span>
								</div>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Status', 'memberhub' ); ?></span>
									<span class="mh-summary-value <?php echo $status_active ? 'mh-summary-value--active' : 'mh-summary-value--inactive'; ?>" data-mh-status-summary><?php echo esc_html( $status_label ); ?></span>
								</div>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Start Date', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( $member_since ); ?></span>
								</div>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Expiry Date', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( $expire_date_fmt ); ?></span>
								</div>
								<?php
								// Gateway subscription (e.g. Stripe) for this plan: trial / billing state.
								$mh_um_sub   = ! empty( $member_user ) ? get_user_meta( $member_user, 'um_subscription', true ) : array();
								$mh_gw_sub   = ( is_array( $mh_um_sub ) && ! empty( $mh_um_sub['status'] ) && (int) ( $mh_um_sub['plan_id'] ?? 0 ) === (int) $plan_id_single ) ? $mh_um_sub : array();
								$mh_auto_on  = $plan_billing_type === 'recurring' && \Membership\Core\Models\Members::is_auto_renew_plan( $plan_id_single );
								if ( $mh_gw_sub ) :
									$mh_trial_ts = ! empty( $mh_gw_sub['trial_end'] ) ? strtotime( $mh_gw_sub['trial_end'] ) : 0;
									$mh_next_ts  = ! empty( $mh_gw_sub['next_payment_date'] ) ? strtotime( $mh_gw_sub['next_payment_date'] ) : 0;
									$mh_end_ts   = ! empty( $expire_date ) ? strtotime( $expire_date ) : 0;
									$mh_sub_map  = array(
										'trialing'           => array( __( 'Trial', 'memberhub' ), true ),
										'active'             => array( __( 'Active', 'memberhub' ), true ),
										'past_due'           => array( __( 'Past due', 'memberhub' ), false ),
										'unpaid'             => array( __( 'Unpaid', 'memberhub' ), false ),
										'canceled'           => array( __( 'Cancelled', 'memberhub' ), false ),
										'incomplete'         => array( __( 'Incomplete', 'memberhub' ), false ),
										'incomplete_expired' => array( __( 'Expired', 'memberhub' ), false ),
										'expired'            => array( __( 'Expired', 'memberhub' ), false ),
									);
									$mh_sub_state = $mh_sub_map[ $mh_gw_sub['status'] ] ?? array( ucfirst( $mh_gw_sub['status'] ), false );
									// Ended before the trial was ever paid for.
									if ( 'expired' === $mh_gw_sub['status'] && $mh_trial_ts && $mh_end_ts && $mh_end_ts <= $mh_trial_ts ) {
										$mh_sub_state = array( __( 'Trial ended – payment failed', 'memberhub' ), false );
									} elseif ( in_array( $mh_gw_sub['status'], array( 'trialing', 'active' ), true ) && ! $mh_next_ts ) {
										$mh_sub_state = array( __( 'Cancels at period end', 'memberhub' ), false );
									}
									$mh_auto_on = in_array( $mh_gw_sub['status'], array( 'trialing', 'active', 'past_due' ), true ) && $mh_next_ts;
								?>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Subscription', 'memberhub' ); ?></span>
									<span class="mh-summary-value <?php echo $mh_sub_state[1] ? 'mh-summary-value--active' : 'mh-summary-value--inactive'; ?>"><?php echo esc_html( $mh_sub_state[0] ); ?></span>
								</div>
								<?php if ( $mh_trial_ts ) : ?>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php echo $mh_trial_ts > time() ? esc_html__( 'Trial Ends', 'memberhub' ) : esc_html__( 'Trial Ended', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( gmdate( 'M j, Y', $mh_trial_ts ) ); ?></span>
								</div>
								<?php endif; ?>
								<?php if ( $mh_next_ts ) : ?>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Next Payment', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( gmdate( 'M j, Y', $mh_next_ts ) ); ?></span>
								</div>
								<?php endif; ?>
								<?php endif; ?>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Auto Renew', 'memberhub' ); ?></span>
									<span class="mh-summary-value">
										<?php echo $mh_auto_on ? esc_html__( 'On', 'memberhub' ) : esc_html__( 'Off', 'memberhub' ); ?>
									</span>
								</div>
							</div>

							<!-- Member Status toggle -->
							<div class="mh-member-status-toggle">
								<div class="mh-status-toggle-info">
									<strong><?php esc_html_e( 'Enable Member', 'memberhub' ); ?></strong>
									<span class="mh-field-hint"><?php esc_html_e( 'Toggle to enable or suspend access.', 'memberhub' ); ?></span>
								</div>
								<label class="input-section custom-switcher">
									<input type="checkbox" id="status" name="status" value="status"
										class="switcher-ui-toggle"
										<?php checked( $status_enabled ); ?>>
									<span class="slider round"></span>
								</label>
							</div>
						</div>

					</div>
				</div><!-- /plan-access -->

				<!-- TAB: Account -->
				<div class="mh-tab-panel" id="mh-tab-account">
					<div class="mh-member-tab-grid">
						<div class="mh-member-tab-main">
							<h3 class="mh-tab-section-title"><?php esc_html_e( 'Account Settings', 'memberhub' ); ?></h3>
							<div class="mh-plan-summary">
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Display Name', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( $user_name ?: '—' ); ?></span>
								</div>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Email', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( $user_email ?: '—' ); ?></span>
								</div>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Last Login', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( $last_login_fmt ); ?></span>
								</div>
								<div class="mh-summary-row">
									<span class="mh-summary-label"><?php esc_html_e( 'Member Since', 'memberhub' ); ?></span>
									<span class="mh-summary-value"><?php echo esc_html( $member_since ); ?></span>
								</div>
							</div>
							<div style="margin-top:16px">
								<a href="<?php echo esc_url( admin_url( 'user-edit.php?user_id=' . $member_user ) ); ?>" class="button" target="_blank">
									<?php esc_html_e( 'Edit WordPress User', 'memberhub' ); ?>
								</a>
							</div>
						</div>
					</div>
				</div><!-- /account -->

				<!-- TAB: Permissions -->
				<div class="mh-tab-panel" id="mh-tab-permissions">
					<div class="mh-member-tab-main">
						<h3 class="mh-tab-section-title"><?php esc_html_e( 'Permissions', 'memberhub' ); ?></h3>
						<p class="mh-card-desc"><?php esc_html_e( 'Permissions are managed through the assigned subscription plan.', 'memberhub' ); ?></p>
						<?php if ( ! empty( $plan_id_single ) ) : ?>
						<div style="margin-top:12px">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-plans&plan=update_plan&plan_id=' . $plan_id_single ) ); ?>" class="button">
								<?php esc_html_e( 'Edit Plan Permissions', 'memberhub' ); ?>
							</a>
						</div>
						<?php endif; ?>
					</div>
				</div><!-- /permissions -->

				<!-- TAB: Activity -->
				<div class="mh-tab-panel" id="mh-tab-activity">
					<div class="mh-member-tab-main">
						<h3 class="mh-tab-section-title"><?php esc_html_e( 'Activity', 'memberhub' ); ?></h3>
						<?php
						$um_subscriptions = get_user_meta( $member_user, 'um_subscription', true );
						if ( ! empty( $um_subscriptions ) && ! empty( $um_subscriptions['next_payment_date'] ) ) :
						?>
						<div class="mh-plan-summary" style="margin-bottom:16px">
							<div class="mh-summary-row">
								<span class="mh-summary-label"><?php esc_html_e( 'Next Payment Date', 'memberhub' ); ?></span>
								<span class="mh-summary-value"><?php echo esc_html( gmdate( 'M j, Y', strtotime( $um_subscriptions['next_payment_date'] ) ) ); ?></span>
							</div>
						</div>
						<?php endif; ?>
						<?php if ( class_exists( 'WooCommerce' ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-orders&s=' . urlencode( $user_email ) ) ); ?>" class="button" target="_blank">
							<?php esc_html_e( 'View Orders', 'memberhub' ); ?>
						</a>
						<?php else : ?>
						<p class="mh-card-desc"><?php esc_html_e( 'No activity data available.', 'memberhub' ); ?></p>
						<?php endif; ?>
					</div>
				</div><!-- /activity -->

				<!-- TAB: Notes -->
				<div class="mh-tab-panel" id="mh-tab-notes">
					<div class="mh-member-tab-main">
						<h3 class="mh-tab-section-title"><?php esc_html_e( 'Notes', 'memberhub' ); ?></h3>
						<div class="mh-field-group">
							<label class="mh-label" for="notes"><?php esc_html_e( 'Member Note', 'memberhub' ); ?></label>
							<textarea id="notes" name="notes" class="mh-input mh-textarea" rows="6"
								placeholder="<?php esc_attr_e( 'Add private notes about this member…', 'memberhub' ); ?>"><?php echo esc_textarea( $notes ); ?></textarea>
							<span class="mh-field-hint"><?php esc_html_e( 'Notes are private and only visible to administrators.', 'memberhub' ); ?></span>
						</div>
						<div class="mh-tab-actions">
							<button type="submit" class="button button-primary mh-save-btn"><?php esc_html_e( 'Save Changes', 'memberhub' ); ?></button>
							<a href="<?php echo $back_url; ?>" class="button mh-cancel-btn"><?php esc_html_e( 'Cancel', 'memberhub' ); ?></a>
						</div>
					</div>
				</div><!-- /notes -->

			</div><!-- /mh-tabs-content -->
		</div><!-- /mh-member-card -->

		<?php else : ?>

		<!-- ADD MODE: two-column -->
		<div class="mh-plan-grid">
			<div class="mh-plan-col">
				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Member Details', 'memberhub' ); ?></div>
					<div class="mh-card-body">

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="member_user"><?php esc_html_e( 'Select User', 'memberhub' ); ?></label>
							<select id="member_user" name="member_user" class="mh-select">
								<option value=""><?php esc_html_e( '— Search for a user —', 'memberhub' ); ?></option>
								<?php foreach ( MembersModel::user_list() as $uid => $uname ) : ?>
								<option value="<?php echo esc_attr( $uid ); ?>"><?php echo esc_html( $uname ); ?></option>
								<?php endforeach; ?>
							</select>
							<span class="mh-field-hint">
								<?php
								if ( empty( MembersModel::user_list() ) ) {
									echo wp_kses(
										esc_html__( 'No users found. ', 'memberhub' ) . '<a href="' . esc_url( admin_url( 'user-new.php' ) ) . '">' . esc_html__( 'Create a new user', 'memberhub' ) . '</a>',
										array( 'a' => array( 'href' => array() ) )
									);
								} else {
									esc_html_e( 'Select the WordPress user to assign a membership to.', 'memberhub' );
								}
								?>
							</span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="member_plan_id"><?php esc_html_e( 'Select Plan', 'memberhub' ); ?></label>
							<select id="member_plan_id" name="member_plan_id" class="mh-select">
								<option value=""><?php esc_html_e( '— Select a plan —', 'memberhub' ); ?></option>
								<?php foreach ( $all_plans as $pid => $pname ) : ?>
								<option value="<?php echo esc_attr( $pid ); ?>">
									<?php echo esc_html( $pname ); ?>
								</option>
								<?php endforeach; ?>
							</select>
							<span class="mh-field-hint"><?php echo wp_kses_post( PlansModel::is_plan_exist() ); ?></span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="expire_date"><?php esc_html_e( 'Expiry Date', 'memberhub' ); ?></label>
							<div class="mh-input-icon-wrap">
								<span class="mh-input-icon dashicons dashicons-calendar-alt"></span>
								<input type="text" id="expire_date" name="expire_date"
									class="mh-input mh-input--has-icon mh-flatpickr-date"
									value="" placeholder="<?php esc_attr_e( 'MM/DD/YYYY', 'memberhub' ); ?>">
							</div>
							<span class="mh-field-hint"><?php esc_html_e( "Leave blank to use the plan's default duration.", 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="notes"><?php esc_html_e( 'Member Note', 'memberhub' ); ?></label>
							<textarea id="notes" name="notes" class="mh-input mh-textarea" rows="3"
								placeholder="<?php esc_attr_e( 'Optional private note…', 'memberhub' ); ?>"></textarea>
						</div>

					</div>
				</div>
			</div>

			<div class="mh-plan-col mh-plan-col--aside">

				<div class="mh-card">
					<div class="mh-card-header"><?php esc_html_e( 'Status', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<div class="mh-status-row">
							<div class="mh-status-info">
								<strong><?php esc_html_e( 'Active Member', 'memberhub' ); ?></strong>
								<span class="mh-field-hint"><?php esc_html_e( 'Member will have immediate access.', 'memberhub' ); ?></span>
							</div>
							<label class="input-section custom-switcher">
								<input type="checkbox" id="status" name="status" value="status"
									class="switcher-ui-toggle" checked>
								<span class="slider round"></span>
							</label>
						</div>
					</div>
				</div>

				<div class="mh-card" id="mh-assignment-preview" style="display:none;">
					<div class="mh-card-header"><?php esc_html_e( 'Assignment Preview', 'memberhub' ); ?></div>
					<div class="mh-card-body">
						<div class="mh-plan-summary" id="mh-preview-rows"></div>
					</div>
				</div>

			</div>
		</div>

		<!-- Form Actions (add mode) -->
		<div class="mh-form-actions">
			<button type="submit" class="button button-primary mh-save-btn"><?php esc_html_e( 'Add Member', 'memberhub' ); ?></button>
			<a href="<?php echo $back_url; ?>" class="button mh-cancel-btn"><?php esc_html_e( 'Cancel', 'memberhub' ); ?></a>
		</div>

		<?php endif; ?>

	</form>
</div>

<script>
// "Saved" notice beside the Back button; fades after a few seconds.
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
(function($) {
	// Tab switching
	$(document).on('click', '.mh-tab-item', function() {
		var target = $(this).data('tab');
		$('.mh-tab-item').removeClass('mh-tab-item--active');
		$('.mh-tab-panel').removeClass('mh-tab-panel--active');
		$(this).addClass('mh-tab-item--active');
		$('#mh-tab-' + target).addClass('mh-tab-panel--active');
	});

	// After save-reload: restore the active tab and show the saved notice once.
	(function () {
		var url = new URL(window.location.href);
		var m   = url.hash.match(/^#tab=([\w-]+)$/);
		if (m) {
			$('.mh-tab-item[data-tab="' + m[1] + '"]').trigger('click');
		}
		if (url.searchParams.get('mh_saved') === '1') {
			window.mhShowSaveNotice();
			url.searchParams.delete('mh_saved');
			url.hash = '';
			window.history.replaceState(null, '', url.toString());
		}
	})();

	// Quick Actions
	$('#mh-qa-extend').on('click', function() {
		$('[data-tab="plan-access"]').click();
		setTimeout(function() { $('#expire_date').focus(); }, 50);
	});

	$('#mh-qa-pause').on('click', function() {
		$('#status').prop('checked', false);
		$('#membership-settings').submit();
	});

	$('#mh-qa-cancel').on('click', function() {
		if (!window.confirm('<?php echo esc_js( __( 'Cancel this membership? The member will be deactivated.', 'memberhub' ) ); ?>')) return;
		$('#status').prop('checked', false);
		var $flag = $('#mh_cancel_membership');
		if (!$flag.length) {
			$flag = $('<input type="hidden" id="mh_cancel_membership" name="mh_cancel_membership">').appendTo('#membership-settings');
		}
		$flag.val('yes');
		$('#membership-settings').submit();
		$flag.val(''); // One-shot: a later "Save Changes" must not cancel again.
	});

	// Assignment preview (add mode)
	var allPlans = <?php
		$plans_json = array();
		foreach ( $all_plans as $pid => $pname ) {
			$pd = PlansModel::get_plan( $pid );
			$plans_json[ $pid ] = array(
				'name'         => $pname,
				'billing_type' => ! empty( $pd['billing_type'] ) ? $pd['billing_type'] : 'one_time',
				'price'        => ! empty( $pd['subscription_price'] ) ? $pd['subscription_price'] : '',
			);
		}
		echo wp_json_encode( $plans_json );
	?>;

	$('#member_plan_id').on('change', function() {
		var pid = $(this).val();
		var preview = $('#mh-assignment-preview');
		var rows = $('#mh-preview-rows');
		if (!pid || !allPlans[pid]) { preview.hide(); return; }
		var p = allPlans[pid];
		var billing = p.billing_type === 'recurring' ? '<?php echo esc_js( __( 'Recurring', 'memberhub' ) ); ?>' : '<?php echo esc_js( __( 'One-time', 'memberhub' ) ); ?>';
		var price = p.price ? p.price : '—';
		rows.html(
			'<div class="mh-summary-row"><span class="mh-summary-label"><?php echo esc_js( __( 'Plan', 'memberhub' ) ); ?></span><span class="mh-summary-value mh-summary-value--accent">' + $('<span>').text(p.name).html() + '</span></div>' +
			'<div class="mh-summary-row"><span class="mh-summary-label"><?php echo esc_js( __( 'Billing', 'memberhub' ) ); ?></span><span class="mh-summary-value">' + billing + '</span></div>' +
			'<div class="mh-summary-row"><span class="mh-summary-label"><?php echo esc_js( __( 'Price', 'memberhub' ) ); ?></span><span class="mh-summary-value">' + price + '</span></div>'
		);
		preview.show();
	});

})(jQuery);
</script>
