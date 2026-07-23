<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$pages_list = Helper::get_pages_for_select();
?>

<?php
if ( file_exists( \Memberhub::core_dir() . 'admin/settings/tab-content/short-codes.php' ) ) {
	include_once \Memberhub::core_dir() . 'admin/settings/tab-content/short-codes.php';
}
?>

<div class="mh-general-settings">

	<!-- Subscription page -->
	<div class="single-block">
		<div class="mh-setting-info">
			<div class="form-label"><?php esc_html_e( 'Subscription page', 'memberhub' ); ?></div>
			<div class="mh-setting-info-desc"><?php esc_html_e( 'The page where visitors browse and join your subscription plans.', 'memberhub' ); ?></div>
		</div>
		<div class="input-wrap">
			<select name="membership_page" id="membership_page">
				<option value=""><?php esc_html_e( '— Select a page —', 'memberhub' ); ?></option>
				<?php foreach ( $pages_list as $page_id => $page_title ) : ?>
					<option value="<?php echo esc_attr( $page_id ); ?>" <?php selected( $membership_page, $page_id ); ?>>
						<?php echo esc_html( $page_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<div class="docs"><?php esc_html_e( 'Place the [memberhub_plans] shortcode in any page to show the subscription form.', 'memberhub' ); ?></div>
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
				<?php foreach ( $pages_list as $page_id => $page_title ) : ?>
					<option value="<?php echo esc_attr( $page_id ); ?>" <?php selected( $thank_you_page, $page_id ); ?>>
						<?php echo esc_html( $page_title ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<div class="docs"><?php esc_html_e( 'Place the [memberhub_thank_you] shortcode in any page to show the order summary.', 'memberhub' ); ?></div>
		</div>
	</div>

	<!-- Subscription join URL -->
	<div class="single-block">
		<div class="mh-setting-info">
			<div class="form-label"><?php esc_html_e( 'Subscription join URL', 'memberhub' ); ?></div>
			<div class="mh-setting-info-desc"><?php esc_html_e( 'URL used in the "Join Now" link shown to non-members on restricted content.', 'memberhub' ); ?></div>
		</div>
		<div class="input-wrap">
			<input
				type="text"
				name="subscription_page"
				id="subscription_page"
				value="<?php echo esc_attr( $subscription_page ); ?>"
				placeholder="<?php esc_attr_e( 'https://', 'memberhub' ); ?>"
				<?php echo Helper::is_pro_active() ? '' : 'disabled'; ?>
			/>
			<?php if ( ! Helper::is_pro_active() ) : ?>
			<?php echo mh_pro_tag_markup( 'disable' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php endif; ?>
			<div class="docs"><?php esc_html_e( 'Replaces {package_url} in the non-member message.', 'memberhub' ); ?></div>
		</div>
	</div>

	<!-- Notify admin -->
	<div class="single-block mh-notifications-block">
		<div class="mh-setting-info">
			<div class="form-label"><?php esc_html_e( 'Notify admin', 'memberhub' ); ?></div>
			<div class="mh-setting-info-desc"><?php esc_html_e( 'Send a copy of member emails (welcome, expiry reminder, cancellation) to the admin.', 'memberhub' ); ?></div>
		</div>
		<div class="mh-notify-admin-fields">
			<div class="mh-email-notifications">
				<label class="mh-notification-item">
					<input type="checkbox" name="notify_admin" id="notify_admin" value="yes" <?php checked( $notify_admin, 'yes' ); ?> />
					<span class="mh-notification-content">
						<strong><?php esc_html_e( 'Send to admin', 'memberhub' ); ?></strong>
						<span class="mh-notification-desc"><?php esc_html_e( 'CC the admin on member notification emails', 'memberhub' ); ?></span>
					</span>
				</label>
			</div>
			<div class="input-wrap">
				<input type="email" name="admin_notify_email" id="admin_notify_email" value="<?php echo esc_attr( $admin_notify_email ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
			</div>
		</div>
	</div>

	<!-- Email notifications -->
	<div class="single-block mh-notifications-block">
		<div class="mh-setting-info">
			<div class="form-label"><?php esc_html_e( 'Email notifications', 'memberhub' ); ?></div>
			<div class="mh-setting-info-desc"><?php esc_html_e( 'Automated emails sent to members.', 'memberhub' ); ?></div>
		</div>
		<div class="mh-email-notifications">
			<label class="mh-notification-item">
				<input type="checkbox" name="email_welcome" id="email_welcome" value="yes" <?php checked( $email_welcome, 'yes' ); ?> />
				<span class="mh-notification-content">
					<strong><?php esc_html_e( 'Welcome', 'memberhub' ); ?></strong>
					<span class="mh-notification-desc"><?php esc_html_e( 'Sent on signup', 'memberhub' ); ?></span>
				</span>
			</label>
			<label class="mh-notification-item">
				<input type="checkbox" name="email_expiry_reminder" id="email_expiry_reminder" value="yes" <?php checked( $email_expiry_reminder, 'yes' ); ?> />
				<span class="mh-notification-content">
					<strong><?php esc_html_e( 'Expiry reminder', 'memberhub' ); ?></strong>
					<span class="mh-notification-desc"><?php esc_html_e( 'Sent before expiry', 'memberhub' ); ?></span>
				</span>
			</label>
			<label class="mh-notification-item">
				<input type="checkbox" name="email_cancellation" id="email_cancellation" value="yes" <?php checked( $email_cancellation, 'yes' ); ?> />
				<span class="mh-notification-content">
					<strong><?php esc_html_e( 'Cancellation', 'memberhub' ); ?></strong>
					<span class="mh-notification-desc"><?php esc_html_e( 'Sent on cancel', 'memberhub' ); ?></span>
				</span>
			</label>
		</div>
	</div>

</div>
