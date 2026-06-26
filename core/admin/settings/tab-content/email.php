<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Core\Models\Plans as PlansModel;
use Membership\Utils\Helper;

$all_members_message = Helper::default_email_template( 'all_members' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="mh-email-settings">

	<!-- Sender -->
	<div class="mh-email-section-label"><?php esc_html_e( 'Sender', 'memberhub' ); ?></div>
	<div class="single-block mh-email-sender-block">
		<div class="mh-setting-info">
			<div class="form-label"><?php esc_html_e( 'Email will send from', 'memberhub' ); ?></div>
			<div class="mh-setting-info-desc"><?php esc_html_e( 'Name and address shown in the From field of all membership emails.', 'memberhub' ); ?></div>
		</div>
		<div class="mh-email-sender-fields">
			<div class="mh-email-sender-field">
				<label class="mh-email-sender-label" for="from_name"><?php esc_html_e( 'From name', 'memberhub' ); ?></label>
				<input type="text" name="from_name" id="from_name" value="<?php echo esc_attr( $from_name ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" />
			</div>
			<div class="mh-email-sender-field">
				<label class="mh-email-sender-label" for="from_email"><?php esc_html_e( 'From email', 'memberhub' ); ?></label>
				<input type="email" name="from_email" id="from_email" value="<?php echo esc_attr( $from_email ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
			</div>
		</div>
	</div>

	<!-- Automated Email Templates — single editor -->
	<div class="mh-email-section-label"><?php esc_html_e( 'Automated Emails', 'memberhub' ); ?></div>

	<div class="mh-email-template-card">

		<!-- Email type tabs -->
		<div class="mh-email-type-tabs">
			<button type="button" class="mh-email-type-tab active" data-type="new_member">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.36 11a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.09 9.91a16 16 0 0 0 5.61 5.61l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 21 16.92"/></svg>
				<?php esc_html_e( 'Welcome', 'memberhub' ); ?>
			</button>
			<button type="button" class="mh-email-type-tab" data-type="expiry_reminder">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
				<?php esc_html_e( 'Expiry Reminder', 'memberhub' ); ?>
			</button>
			<button type="button" class="mh-email-type-tab" data-type="cancel_member">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
				<?php esc_html_e( 'Cancellation', 'memberhub' ); ?>
			</button>
		</div>

		<!-- Editor area -->
		<div class="mh-email-editor-area">

			<!-- Active type label -->
			<div class="mh-email-editor-toggle-row">
				<span class="mh-email-editor-type-label" id="mh-active-type-label"><?php esc_html_e( 'Welcome Email', 'memberhub' ); ?></span>
			</div>

			<!-- Subject + Title -->
			<div class="mh-email-meta-row" id="mh-meta-fields">
				<div class="mh-email-meta-field">
					<label for="mh_active_subject"><?php esc_html_e( 'Subject', 'memberhub' ); ?></label>
					<input type="text" id="mh_active_subject" placeholder="<?php esc_attr_e( 'Enter email subject', 'memberhub' ); ?>" />
				</div>
				<div class="mh-email-meta-field">
					<label for="mh_active_title"><?php esc_html_e( 'Title', 'memberhub' ); ?></label>
					<input type="text" id="mh_active_title" placeholder="<?php esc_attr_e( 'Enter email heading', 'memberhub' ); ?>" />
				</div>
			</div>

			<!-- Single block editor — message -->
			<div id="mh-editor-wrap">
				<div class="mh-template-editor active" data-type="new_member">
					<div id="mh-email-block-editor-new_member"
						class="mh-block-editor-container"
						data-initial="<?php echo esc_attr( wp_json_encode( html_entity_decode( $new_member_message ) ) ); ?>">
					</div>
				</div>
				<div class="mh-template-editor" data-type="expiry_reminder" style="display:none;">
					<div id="mh-email-block-editor-expiry_reminder"
						class="mh-block-editor-container"
						data-initial="<?php echo esc_attr( wp_json_encode( html_entity_decode( $expiry_reminder_message ) ) ); ?>">
					</div>
				</div>
				<div class="mh-template-editor" data-type="cancel_member" style="display:none;">
					<div id="mh-email-block-editor-cancel_member"
						class="mh-block-editor-container"
						data-initial="<?php echo esc_attr( wp_json_encode( html_entity_decode( $cancel_message ) ) ); ?>">
					</div>
				</div>
			</div>

			<div class="mh-email-template-tags">
				<span><?php esc_html_e( 'Tags:', 'memberhub' ); ?></span>
				<code>{plan_name}</code>
			</div>

			<!-- Hidden real fields submitted with the form -->
			<input type="hidden" name="new_member_subject"    id="store_new_member_subject"    value="<?php echo esc_attr( $new_member_subject ); ?>" />
			<input type="hidden" name="new_member_title"      id="store_new_member_title"      value="<?php echo esc_attr( $new_member_title ); ?>" />
			<textarea name="new_member_message"   id="store_new_member_message"   style="display:none"><?php echo esc_textarea( html_entity_decode( $new_member_message ) ); ?></textarea>
			<input type="hidden" name="expiry_reminder_subject" id="store_expiry_reminder_subject" value="<?php echo esc_attr( $expiry_reminder_subject ); ?>" />
			<input type="hidden" name="expiry_reminder_title" id="store_expiry_reminder_title" value="<?php echo esc_attr( $expiry_reminder_title ); ?>" />
			<textarea name="expiry_reminder_message" id="store_expiry_reminder_message" style="display:none"><?php echo esc_textarea( html_entity_decode( $expiry_reminder_message ) ); ?></textarea>
			<input type="hidden" name="cancel_subject"        id="store_cancel_subject"        value="<?php echo esc_attr( $cancel_subject ); ?>" />
			<input type="hidden" name="cancel_title"          id="store_cancel_title"          value="<?php echo esc_attr( $cancel_title ); ?>" />
			<textarea name="cancel_message"       id="store_cancel_message"       style="display:none"><?php echo esc_textarea( html_entity_decode( $cancel_message ) ); ?></textarea>

		</div>
	</div>

	<!-- Bulk Email to Members -->
	<div class="mh-email-section-label"><?php esc_html_e( 'Send to Members', 'memberhub' ); ?></div>

	<div class="mh-email-template-card">
		<div class="mh-email-type-tabs mh-email-type-tabs-single">
			<span class="mh-email-bulk-label">
				<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
				<?php esc_html_e( 'Email to All Members', 'memberhub' ); ?>
			</span>
		</div>
		<div class="mh-email-editor-area">
			<div class="mh-bulk-meta-row">
				<div class="mh-bulk-meta-field">
					<label class="form-label" for="message_plan"><?php esc_html_e( 'Select Plan', 'memberhub' ); ?></label>
					<select name="message_plan[]" id="message_plan" multiple>
						<?php foreach ( PlansModel::get_all_plans( -1, false, true ) as $id => $name ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
							<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="mh-bulk-meta-field">
					<label class="form-label" for="members_email_subject"><?php esc_html_e( 'Subject', 'memberhub' ); ?></label>
					<input type="text" name="members_email_subject" id="members_email_subject" placeholder="<?php esc_attr_e( 'Enter email subject', 'memberhub' ); ?>" />
				</div>
				<div class="mh-bulk-meta-field">
					<label class="form-label" for="members_email_title"><?php esc_html_e( 'Title', 'memberhub' ); ?></label>
					<input type="text" name="members_email_title" id="members_email_title" placeholder="<?php esc_attr_e( 'Enter email heading', 'memberhub' ); ?>" />
				</div>
			</div>
			<div class="mh-email-field-block mh-email-card-editor">
				<div class="form-label"><?php esc_html_e( 'Message', 'memberhub' ); ?></div>
				<div id="mh-bulk-block-editor" class="mh-block-editor-container" data-initial="<?php echo esc_attr( wp_json_encode( $all_members_message ) ); ?>"></div>
				<textarea id="mh_bulk_message" name="members_message" style="display:none;"><?php echo esc_textarea( $all_members_message ); ?></textarea>
			</div>
		</div>
	</div>

</div>
