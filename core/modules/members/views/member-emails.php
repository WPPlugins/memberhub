<?php
/**
 * MemberHub → Member Emails: one-off emails to members, drafts, and a record of every send.
 *
 * Views:
 * - list (default): stats, search, status / date filters, table of emails.
 * - compose (action=new): new email; &draft=ID edits a draft, &from=ID duplicates a sent email, &idea=KEY starts from an idea.
 * - record (action=view&id=ID): who received a sent email.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Core\Models\Members as MemberModel;
use Membership\Core\Models\Plans as PlansModel;
use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.Security.NonceVerification.Recommended
$mh_base_url = admin_url( 'admin.php?page=um-member-emails' );
$mh_action   = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
$mh_id       = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$mh_notice   = '';
$mh_type     = MemberModel::EMAIL_RECORD_TYPE;

// Delete a record or draft (history only; a sent email has already gone out).
if ( 'delete' === $mh_action && $mh_id && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_GET['_wpnonce'] ) ), 'mh_delete_member_email_' . $mh_id ) ) {
	if ( get_post_type( $mh_id ) === $mh_type ) {
		wp_delete_post( $mh_id, true );
		$mh_notice = __( 'Deleted.', 'memberhub' );
	}
	$mh_action = '';
}

$mh_record = ( 'view' === $mh_action && $mh_id && get_post_type( $mh_id ) === $mh_type && 'publish' === get_post_status( $mh_id ) ) ? get_post( $mh_id ) : null;
if ( 'view' === $mh_action && ! $mh_record ) {
	$mh_action = '';
}

/** Subject with {placeholders} shown as tags. */
$mh_subject_html = function ( $subject ) {
	return preg_replace( '/\{(user_name|plan_name|site_name)\}/', '<span class="mh-me-tag">{$1}</span>', esc_html( $subject ) );
};

/** "Today, 4:29 am" / "Yesterday, …" / "Nov 18" + second line. */
$mh_when = function ( $gmt ) {
	$ts    = strtotime( $gmt . ' UTC' );
	$day   = wp_date( 'Y-m-d', $ts );
	$time  = wp_date( get_option( 'time_format' ), $ts );
	$today = wp_date( 'Y-m-d' );
	if ( $day === $today ) {
		/* translators: %s: time. */
		return array( sprintf( __( 'Today, %s', 'memberhub' ), $time ), wp_date( get_option( 'date_format' ), $ts ) );
	}
	if ( wp_date( 'Y-m-d', time() - DAY_IN_SECONDS ) === $day ) {
		/* translators: %s: time. */
		return array( sprintf( __( 'Yesterday, %s', 'memberhub' ), $time ), wp_date( get_option( 'date_format' ), $ts ) );
	}
	$fmt = wp_date( 'Y', $ts ) === wp_date( 'Y' ) ? 'M j' : 'M j, Y';
	return array( wp_date( $fmt, $ts ), $time );
};

/** Who an email went to, as chips. */
$mh_audience_html = function ( $audience, $plan_names ) {
	if ( empty( $audience['type'] ) ) {
		return '<span class="mh-me-muted">—</span>';
	}
	$out = '';
	if ( 'plans' === $audience['type'] ) {
		foreach ( (array) $audience['plans'] as $pid ) {
			$out .= '<span class="mh-me-chip">' . esc_html( $plan_names[ $pid ] ?? __( 'Deleted plan', 'memberhub' ) ) . '</span>';
		}
	} elseif ( 'specific' === $audience['type'] ) {
		$n    = count( (array) $audience['include'] );
		/* translators: %d: number of members. */
		$out .= '<span class="mh-me-chip">' . esc_html( sprintf( _n( '%d member', '%d members', $n, 'memberhub' ), $n ) ) . '</span>';
	} else {
		$out .= '<span class="mh-me-chip">' . esc_html__( 'All members', 'memberhub' ) . '</span>';
	}
	$ex = count( (array) ( $audience['exclude'] ?? array() ) );
	if ( $ex ) {
		/* translators: %d: number of excluded members. */
		$out .= '<span class="mh-me-chip mh-me-chip--ex">' . esc_html( sprintf( __( '− %d excluded', 'memberhub' ), $ex ) ) . '</span>';
	}
	return $out;
};

$mh_status_pill = function ( $status ) {
	$map = array(
		'sent'    => array( 'ok', __( 'Sent', 'memberhub' ) ),
		'partial' => array( 'warn', __( 'Partly sent', 'memberhub' ) ),
		'failed'  => array( 'bad', __( 'Failed', 'memberhub' ) ),
		'draft'   => array( 'draft', __( 'Draft', 'memberhub' ) ),
	);
	$s   = $map[ $status ] ?? $map['sent'];
	return '<span class="mh-me-pill mh-me-pill--' . esc_attr( $s[0] ) . '"><i></i>' . esc_html( $s[1] ) . '</span>';
};

$mh_plan_names = PlansModel::get_all_plans( -1, false, true );
$mh_plan_names = is_array( $mh_plan_names ) ? array_map( array( Helper::class, 'decode_entities' ), $mh_plan_names ) : array();

$mh_new_icon = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>';
?>
<div class="mh-admin-page mh-member-emails">

<?php
// ───────────────────────────── COMPOSE ─────────────────────────────
if ( 'new' === $mh_action ) :
	$mh_people   = MemberModel::active_recipients();
	$mh_settings = Helper::get_settings();
	$mh_prefill  = array(
		'record_id' => 0,
		'subject'   => '',
		'title'     => '',
		'message'   => Helper::default_email_template( 'all_members' ),
		'audience'  => array( 'type' => 'all', 'plans' => array(), 'include' => array(), 'exclude' => array() ),
	);
	$mh_draft    = isset( $_GET['draft'] ) ? absint( $_GET['draft'] ) : 0;
	$mh_from     = isset( $_GET['from'] ) ? absint( $_GET['from'] ) : 0;
	$mh_src      = $mh_draft ? $mh_draft : $mh_from;
	if ( $mh_src && get_post_type( $mh_src ) === $mh_type ) {
		$mh_prefill['subject']  = (string) get_post_field( 'post_title', $mh_src, 'raw' );
		$mh_prefill['title']    = (string) get_post_meta( $mh_src, '_mh_email_title', true );
		$mh_prefill['message']  = (string) get_post_field( 'post_content', $mh_src, 'raw' );
		$mh_prefill['audience'] = wp_parse_args( (array) get_post_meta( $mh_src, '_mh_audience', true ), $mh_prefill['audience'] );
		if ( $mh_draft && 'draft' === get_post_status( $mh_src ) ) {
			$mh_prefill['record_id'] = $mh_src;
		}
	}
	$mh_ideas = array(
		'welcome' => array( __( 'Something new for {plan_name} members', 'memberhub' ), __( 'Hi {user_name}, we have just added something new to your membership. Here is what it is and how to use it.', 'memberhub' ) ),
		'renewal' => array( __( 'A renewal offer for you, {user_name}', 'memberhub' ), __( 'Hi {user_name}, thank you for being a {plan_name} member. Renew this week and get a special price.', 'memberhub' ) ),
		'event'   => array( __( 'You are invited: members-only event', 'memberhub' ), __( 'Hi {user_name}, join us for a live session for {plan_name} members. Here are the date, time and how to join.', 'memberhub' ) ),
	);
	$mh_idea  = isset( $_GET['idea'] ) ? sanitize_key( wp_unslash( $_GET['idea'] ) ) : '';
	if ( ! $mh_src && isset( $mh_ideas[ $mh_idea ] ) ) {
		$mh_prefill['subject'] = $mh_ideas[ $mh_idea ][0];
		$mh_prefill['message'] = '<!-- wp:paragraph --><p>' . esc_html( $mh_ideas[ $mh_idea ][1] ) . '</p><!-- /wp:paragraph -->';
	}
	$mh_aud = $mh_prefill['audience'];

	$mh_plan_counts = array();
	foreach ( $mh_people as $mh_p ) {
		foreach ( $mh_p['plan_ids'] as $mh_pid ) {
			$mh_plan_counts[ $mh_pid ] = ( $mh_plan_counts[ $mh_pid ] ?? 0 ) + 1;
		}
	}
	$mh_people_js = array();
	foreach ( $mh_people as $mh_uid => $mh_p ) {
		$mh_people_js[] = array(
			'id'    => (string) $mh_uid,
			'name'  => $mh_p['name'],
			'email' => $mh_p['email'],
			'plans' => array_map( 'strval', $mh_p['plan_ids'] ),
		);
	}
	$mh_member_label = function ( $p ) {
		return $p['name'] . ( $p['name'] !== $p['email'] ? ' (' . $p['email'] . ')' : '' ) . ( $p['plans'] ? ' — ' . implode( ', ', $p['plans'] ) : '' );
	};
	?>
	<div class="mh-breadcrumb">
		<a href="<?php echo esc_url( $mh_base_url ); ?>"><?php esc_html_e( 'Member Emails', 'memberhub' ); ?></a>
		<span class="mh-bc-sep">&rsaquo;</span>
		<span><?php echo $mh_prefill['record_id'] ? esc_html__( 'Edit draft', 'memberhub' ) : esc_html__( 'New email', 'memberhub' ); ?></span>
	</div>
	<div class="mh-me-head">
		<div>
			<h1 class="mh-page-title"><?php echo $mh_prefill['record_id'] ? esc_html__( 'Edit draft', 'memberhub' ) : esc_html__( 'New email to members', 'memberhub' ); ?></h1>
			<p class="mh-page-desc"><?php esc_html_e( 'Only active members receive it. Every send is saved in Member Emails.', 'memberhub' ); ?></p>
		</div>
	</div>

	<div class="mh-me-compose" id="mh-me-compose"
		data-record="<?php echo absint( $mh_prefill['record_id'] ); ?>"
		data-people="<?php echo esc_attr( wp_json_encode( $mh_people_js ) ); ?>">
		<div class="mh-me-compose__main">

			<!-- Who gets it -->
			<section class="mh-me-sec">
				<header class="mh-me-sec__h">
					<h2><?php esc_html_e( 'Who gets it', 'memberhub' ); ?></h2>
					<span class="mh-me-sec__r" id="mh-me-count-short"></span>
				</header>
				<div class="mh-me-sec__b">
					<?php if ( empty( $mh_people ) ) : ?>
						<div class="notice notice-warning inline"><p><?php esc_html_e( 'There are no active members to email yet.', 'memberhub' ); ?></p></div>
					<?php endif; ?>
					<div class="mh-me-radios" role="radiogroup" aria-label="<?php esc_attr_e( 'Who gets it', 'memberhub' ); ?>">
						<label class="mh-me-radio">
							<input type="radio" name="mh_audience" value="all" <?php checked( $mh_aud['type'], 'all' ); ?>>
							<span class="mh-me-radio__dot" aria-hidden="true"></span>
							<span><b><?php esc_html_e( 'All active members', 'memberhub' ); ?></b>
							<?php /* translators: %d: number of members. */ ?>
							<small><?php echo esc_html( sprintf( _n( '%d member', '%d members', count( $mh_people ), 'memberhub' ), count( $mh_people ) ) ); ?></small></span>
						</label>
						<label class="mh-me-radio">
							<input type="radio" name="mh_audience" value="plans" <?php checked( $mh_aud['type'], 'plans' ); ?>>
							<span class="mh-me-radio__dot" aria-hidden="true"></span>
							<span><b><?php esc_html_e( 'Members of plans', 'memberhub' ); ?></b>
							<small><?php echo esc_html( $mh_plan_names ? wp_trim_words( implode( ', ', $mh_plan_names ), 4, '…' ) : __( 'No plans yet', 'memberhub' ) ); ?></small></span>
						</label>
						<label class="mh-me-radio">
							<input type="radio" name="mh_audience" value="specific" <?php checked( $mh_aud['type'], 'specific' ); ?>>
							<span class="mh-me-radio__dot" aria-hidden="true"></span>
							<span><b><?php esc_html_e( 'Specific members', 'memberhub' ); ?></b>
							<small><?php esc_html_e( 'Pick by name or email', 'memberhub' ); ?></small></span>
						</label>
					</div>

					<div class="mh-me-field" data-audience="plans">
						<label class="mh-me-label" for="mh_bulk_plans"><?php esc_html_e( 'Plans', 'memberhub' ); ?></label>
						<select id="mh_bulk_plans" class="mh-me-select" multiple data-placeholder="<?php esc_attr_e( 'Choose one or more plans', 'memberhub' ); ?>">
							<?php foreach ( $mh_plan_names as $mh_pid => $mh_pname ) : ?>
								<?php /* translators: 1: plan name, 2: number of active members. */ ?>
								<option value="<?php echo absint( $mh_pid ); ?>" <?php selected( in_array( (int) $mh_pid, array_map( 'intval', (array) $mh_aud['plans'] ), true ) ); ?>><?php echo esc_html( sprintf( __( '%1$s (%2$d active)', 'memberhub' ), $mh_pname, $mh_plan_counts[ $mh_pid ] ?? 0 ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="mh-me-field" data-audience="specific">
						<label class="mh-me-label" for="mh_bulk_include"><?php esc_html_e( 'Members', 'memberhub' ); ?></label>
						<select id="mh_bulk_include" class="mh-me-select" multiple data-placeholder="<?php esc_attr_e( 'Search members…', 'memberhub' ); ?>">
							<?php foreach ( $mh_people as $mh_uid => $mh_p ) : ?>
								<option value="<?php echo absint( $mh_uid ); ?>" <?php selected( in_array( (int) $mh_uid, array_map( 'intval', (array) $mh_aud['include'] ), true ) ); ?>><?php echo esc_html( $mh_member_label( $mh_p ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="mh-me-field" data-audience="all plans">
						<label class="mh-me-label" for="mh_bulk_exclude"><?php esc_html_e( 'Exclude members', 'memberhub' ); ?> <span class="mh-me-opt"><?php esc_html_e( '(optional)', 'memberhub' ); ?></span></label>
						<select id="mh_bulk_exclude" class="mh-me-select" multiple data-placeholder="<?php esc_attr_e( 'Search members…', 'memberhub' ); ?>">
							<?php foreach ( $mh_people as $mh_uid => $mh_p ) : ?>
								<option value="<?php echo absint( $mh_uid ); ?>" <?php selected( in_array( (int) $mh_uid, array_map( 'intval', (array) $mh_aud['exclude'] ), true ) ); ?>><?php echo esc_html( $mh_member_label( $mh_p ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="mh-me-count" id="mh-me-count">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/></svg>
						<span id="mh-bulk-count"></span>
						<button type="button" class="mh-me-link" id="mh-me-see-list" aria-expanded="false" aria-controls="mh-me-list"><?php esc_html_e( 'See list', 'memberhub' ); ?></button>
					</div>
					<ul class="mh-me-list" id="mh-me-list" hidden></ul>
				</div>
			</section>

			<!-- What it says -->
			<section class="mh-me-sec">
				<header class="mh-me-sec__h"><h2><?php esc_html_e( 'What it says', 'memberhub' ); ?></h2></header>
				<div class="mh-me-sec__b">
					<div class="mh-me-row2">
						<div>
							<label class="mh-me-label" for="members_email_subject"><?php esc_html_e( 'Subject', 'memberhub' ); ?></label>
							<div class="mh-me-inp">
								<input type="text" id="members_email_subject" class="mh-me-ph-target" maxlength="200" value="<?php echo esc_attr( $mh_prefill['subject'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. News for {plan_name} members', 'memberhub' ); ?>" />
								<em id="mh-me-subject-count" aria-live="polite"></em>
							</div>
							<p class="mh-me-hint"><?php esc_html_e( 'Shown in the inbox. Keep it under ~60 characters.', 'memberhub' ); ?></p>
						</div>
						<div>
							<label class="mh-me-label" for="members_email_title"><?php esc_html_e( 'Heading', 'memberhub' ); ?> <span class="mh-me-opt"><?php esc_html_e( '(optional)', 'memberhub' ); ?></span></label>
							<div class="mh-me-inp">
								<input type="text" id="members_email_title" class="mh-me-ph-target" value="<?php echo esc_attr( $mh_prefill['title'] ); ?>" placeholder="<?php esc_attr_e( 'Big title at the top of the email', 'memberhub' ); ?>" />
							</div>
							<p class="mh-me-hint"><?php esc_html_e( 'Leave empty to start with your message.', 'memberhub' ); ?></p>
						</div>
					</div>

					<div class="mh-me-label"><?php esc_html_e( 'Message', 'memberhub' ); ?></div>
					<div id="mh-bulk-block-editor" class="mh-block-editor-container" data-initial="<?php echo esc_attr( wp_json_encode( $mh_prefill['message'] ) ); ?>"></div>
					<textarea id="mh_bulk_message" style="display:none;"><?php echo esc_textarea( $mh_prefill['message'] ); ?></textarea>

					<div class="mh-me-tags">
						<span><?php esc_html_e( 'Click to insert:', 'memberhub' ); ?></span>
						<button type="button" class="mh-me-tagbtn" data-ph="{user_name}"><span class="mh-me-tag">{user_name}</span><?php esc_html_e( 'Member’s name', 'memberhub' ); ?></button>
						<button type="button" class="mh-me-tagbtn" data-ph="{plan_name}"><span class="mh-me-tag">{plan_name}</span><?php esc_html_e( 'Plan name', 'memberhub' ); ?></button>
						<button type="button" class="mh-me-tagbtn" data-ph="{site_name}"><span class="mh-me-tag">{site_name}</span><?php esc_html_e( 'Your site', 'memberhub' ); ?></button>
						<span class="mh-me-tags__note" id="mh-me-ph-note" aria-live="polite"></span>
					</div>
				</div>
			</section>
		</div>

		<!-- Live preview -->
		<aside class="mh-me-pv" aria-label="<?php esc_attr_e( 'Preview', 'memberhub' ); ?>">
			<div class="mh-me-pv__h">
				<span class="mh-me-pv__t"><?php esc_html_e( 'Preview', 'memberhub' ); ?></span>
				<span class="mh-me-devs" role="group" aria-label="<?php esc_attr_e( 'Preview size', 'memberhub' ); ?>">
					<button type="button" class="is-on" data-dev="desktop" aria-pressed="true" title="<?php esc_attr_e( 'Desktop', 'memberhub' ); ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg></button>
					<button type="button" data-dev="mobile" aria-pressed="false" title="<?php esc_attr_e( 'Mobile', 'memberhub' ); ?>"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="7" y="2" width="10" height="20" rx="2"/><path d="M11 18h2"/></svg></button>
				</span>
			</div>
			<div class="mh-me-pv__as">
				<label for="mh-me-preview-as"><?php esc_html_e( 'Preview as', 'memberhub' ); ?></label>
				<select id="mh-me-preview-as">
					<?php foreach ( $mh_people as $mh_uid => $mh_p ) : ?>
						<option value="<?php echo absint( $mh_uid ); ?>"><?php echo esc_html( $mh_p['name'] . ( $mh_p['plans'] ? ' · ' . implode( ', ', $mh_p['plans'] ) : '' ) ); ?></option>
					<?php endforeach; ?>
					<?php if ( empty( $mh_people ) ) : ?>
						<option value="0"><?php esc_html_e( 'You', 'memberhub' ); ?></option>
					<?php endif; ?>
				</select>
			</div>
			<div class="mh-me-pv__inbox">
				<span class="mh-me-av" aria-hidden="true"><?php echo esc_html( strtoupper( mb_substr( (string) ( $mh_settings['from_name'] ?: get_bloginfo( 'name' ) ), 0, 1 ) ) ); ?></span>
				<div>
					<div class="mh-me-pv__from"><b><?php echo esc_html( $mh_settings['from_name'] ?: get_bloginfo( 'name' ) ); ?></b> &lt;<?php echo esc_html( $mh_settings['from_email'] ?: get_option( 'admin_email' ) ); ?>&gt;</div>
					<div class="mh-me-pv__sub" id="mh-me-pv-subject"><?php esc_html_e( '(no subject)', 'memberhub' ); ?></div>
				</div>
			</div>
			<div class="mh-me-pv__mail" id="mh-me-pv-mail">
				<iframe id="mh-me-pv-frame" title="<?php esc_attr_e( 'Email preview', 'memberhub' ); ?>" sandbox="allow-same-origin"></iframe>
			</div>
			<div class="mh-me-pv__f"><?php esc_html_e( 'Placeholders are filled in for the member you preview as.', 'memberhub' ); ?></div>
		</aside>

		<!-- Send bar -->
		<div class="mh-me-sendbar">
			<div class="mh-me-sendbar__s">
				<span id="mh-me-sendbar-summary"></span>
				<span class="mh-bulk-status" id="mh-bulk-status" role="status" aria-live="polite"></span>
			</div>
			<div class="mh-me-sendbar__a">
				<button type="button" class="mh-me-btn" id="mh-bulk-draft"><?php esc_html_e( 'Save draft', 'memberhub' ); ?></button>
				<button type="button" class="mh-me-btn" id="mh-bulk-test"><?php esc_html_e( 'Send test to me', 'memberhub' ); ?></button>
				<button type="button" class="mh-me-btn mh-me-btn--primary" id="mh-bulk-send"><?php esc_html_e( 'Send', 'memberhub' ); ?></button>
			</div>
		</div>
	</div>

<?php
// ───────────────────────────── RECORD ─────────────────────────────
elseif ( $mh_record ) :
	$mh_rows   = (array) get_post_meta( $mh_record->ID, '_mh_recipients', true );
	$mh_sent   = (int) get_post_meta( $mh_record->ID, '_mh_sent_count', true );
	$mh_failed = (int) get_post_meta( $mh_record->ID, '_mh_failed_count', true );
	$mh_title  = (string) get_post_meta( $mh_record->ID, '_mh_email_title', true );
	$mh_aud    = (array) get_post_meta( $mh_record->ID, '_mh_audience', true );
	$mh_author = get_userdata( (int) $mh_record->post_author );
	$mh_body   = \Membership\Core\Modules\Members\Emails\Send_Email::inline_preset_styles( has_blocks( $mh_record->post_content ) ? do_blocks( $mh_record->post_content ) : wpautop( $mh_record->post_content ) );
	$mh_status = $mh_failed ? ( $mh_sent ? 'partial' : 'failed' ) : 'sent';
	?>
	<div class="mh-breadcrumb">
		<a href="<?php echo esc_url( $mh_base_url ); ?>"><?php esc_html_e( 'Member Emails', 'memberhub' ); ?></a>
		<span class="mh-bc-sep">&rsaquo;</span>
		<span><?php echo esc_html( $mh_record->post_title ); ?></span>
	</div>
	<div class="mh-me-head">
		<div>
			<h1 class="mh-page-title"><?php echo $mh_subject_html( get_post_field( 'post_title', $mh_record->ID, 'raw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?> <?php echo $mh_status_pill( $mh_status ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></h1>
			<p class="mh-page-desc">
				<?php
				printf(
					/* translators: 1: date and time, 2: user name. */
					esc_html__( 'Sent %1$s by %2$s', 'memberhub' ),
					esc_html( get_date_from_gmt( $mh_record->post_date_gmt, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ),
					esc_html( $mh_author ? $mh_author->display_name : __( 'unknown', 'memberhub' ) )
				);
				?>
			</p>
		</div>
		<div class="mh-me-head__a">
			<?php if ( $mh_failed ) : ?>
				<?php /* translators: %d: number of failed emails. */ ?>
				<button type="button" class="mh-me-btn mh-me-retry" data-id="<?php echo absint( $mh_record->ID ); ?>"><?php echo esc_html( sprintf( __( 'Retry %d failed', 'memberhub' ), $mh_failed ) ); ?></button>
			<?php endif; ?>
			<a class="mh-me-btn" href="<?php echo esc_url( add_query_arg( array( 'action' => 'new', 'from' => $mh_record->ID ), $mh_base_url ) ); ?>"><?php esc_html_e( 'Duplicate', 'memberhub' ); ?></a>
		</div>
	</div>

	<div class="mh-me-stats mh-me-stats--3">
		<div class="mh-me-stat"><b><?php echo absint( count( $mh_rows ) ); ?></b><span><?php esc_html_e( 'Recipients', 'memberhub' ); ?></span></div>
		<div class="mh-me-stat mh-me-stat--ok"><b><?php echo absint( $mh_sent ); ?></b><span><?php esc_html_e( 'Sent', 'memberhub' ); ?></span></div>
		<div class="mh-me-stat<?php echo $mh_failed ? ' mh-me-stat--bad' : ''; ?>"><b><?php echo absint( $mh_failed ); ?></b><span><?php esc_html_e( 'Failed', 'memberhub' ); ?></span></div>
	</div>
	<p class="mh-me-status-line mh-bulk-status" role="status" aria-live="polite"></p>
	<?php if ( $mh_failed ) : ?>
		<div class="notice notice-warning inline"><p><?php esc_html_e( 'Some emails could not be handed to your mail server. Check your site\'s mail settings (e.g. an SMTP plugin), then click Retry. "Sent" means the email left your site; it does not confirm it reached the inbox.', 'memberhub' ); ?></p></div>
	<?php endif; ?>

	<div class="mh-me-grid">
		<div class="mh-me-card">
			<div class="mh-me-card__h"><h3><?php esc_html_e( 'Message', 'memberhub' ); ?></h3><span class="mh-me-card__r"><?php echo wp_kses_post( $mh_audience_html( $mh_aud, $mh_plan_names ) ); ?></span></div>
			<div class="mh-me-card__b mh-me-preview">
				<?php if ( '' !== $mh_title ) : ?>
					<h2 class="mh-me-preview__title"><?php echo esc_html( $mh_title ); ?></h2>
				<?php endif; ?>
				<?php echo wp_kses_post( $mh_body ); ?>
				<p class="mh-me-note"><?php esc_html_e( 'Placeholders such as {user_name} were filled in for each recipient.', 'memberhub' ); ?></p>
			</div>
		</div>
		<div class="mh-me-card">
			<div class="mh-me-card__h"><h3><?php esc_html_e( 'Recipients', 'memberhub' ); ?></h3></div>
			<table class="mh-me-table">
				<thead><tr>
					<th><?php esc_html_e( 'Member', 'memberhub' ); ?></th>
					<th><?php esc_html_e( 'Plan', 'memberhub' ); ?></th>
					<th class="mh-me-col-status"><?php esc_html_e( 'Status', 'memberhub' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( $mh_rows as $mh_row ) : ?>
					<tr>
						<td>
							<div class="mh-me-who"><span class="mh-me-av" aria-hidden="true"><?php echo esc_html( strtoupper( mb_substr( (string) ( $mh_row['name'] ?? '?' ), 0, 1 ) ) ); ?></span>
							<span><strong><?php echo esc_html( $mh_row['name'] ?? '' ); ?></strong><?php if ( ( $mh_row['name'] ?? '' ) !== ( $mh_row['email'] ?? '' ) ) : ?><br><span class="mh-me-muted"><?php echo esc_html( $mh_row['email'] ?? '' ); ?></span><?php endif; ?></span></div>
						</td>
						<td><?php echo esc_html( $mh_row['plans'] ?? '' ); ?></td>
						<td class="mh-me-col-status"><?php echo $mh_status_pill( ! empty( $mh_row['sent'] ) ? 'sent' : 'failed' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>

<?php
// ───────────────────────────── LIST ─────────────────────────────
else :
	// Older records (before status was stored): fill in their status once.
	$mh_missing = get_posts(
		array(
			'post_type'      => $mh_type,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( array( 'key' => '_mh_status', 'compare' => 'NOT EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		)
	);
	foreach ( $mh_missing as $mh_mid ) {
		MemberModel::update_member_email_log( $mh_mid, (array) get_post_meta( $mh_mid, '_mh_recipients', true ) );
	}

	$mh_all_ids  = get_posts(
		array(
			'post_type'      => $mh_type,
			'post_status'    => array( 'publish', 'draft' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	$mh_counts   = array( 'all' => count( $mh_all_ids ), 'sent' => 0, 'partial' => 0, 'failed' => 0, 'draft' => 0 );
	$mh_reached  = 0;
	$mh_total    = 0;
	$mh_last     = '';
	foreach ( $mh_all_ids as $mh_rid ) {
		$mh_st = (string) get_post_meta( $mh_rid, '_mh_status', true );
		if ( isset( $mh_counts[ $mh_st ] ) ) {
			++$mh_counts[ $mh_st ];
		}
		if ( 'draft' !== $mh_st ) {
			$mh_reached += (int) get_post_meta( $mh_rid, '_mh_sent_count', true );
			$mh_total   += (int) get_post_meta( $mh_rid, '_mh_sent_count', true ) + (int) get_post_meta( $mh_rid, '_mh_failed_count', true );
			$mh_gmt      = get_post_field( 'post_date_gmt', $mh_rid );
			$mh_last     = $mh_gmt > $mh_last ? $mh_gmt : $mh_last;
		}
	}
	$mh_sent_emails = $mh_counts['sent'] + $mh_counts['partial'] + $mh_counts['failed'];

	$mh_search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
	$mh_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'all';
	$mh_filter = isset( $mh_counts[ $mh_filter ] ) ? $mh_filter : 'all';
	$mh_range  = isset( $_GET['range'] ) ? absint( $_GET['range'] ) : 0;
	$mh_range  = in_array( $mh_range, array( 7, 30, 90 ), true ) ? $mh_range : 0;
	$mh_paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$mh_args   = array(
		'post_type'      => $mh_type,
		'post_status'    => array( 'publish', 'draft' ),
		'posts_per_page' => 20,
		'paged'          => $mh_paged,
		'orderby'        => 'date',
		'order'          => 'DESC',
		's'              => $mh_search,
	);
	if ( 'all' !== $mh_filter ) {
		$mh_args['meta_query'] = array( array( 'key' => '_mh_status', 'value' => $mh_filter ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
	}
	if ( $mh_range ) {
		$mh_args['date_query'] = array( array( 'after' => $mh_range . ' days ago', 'inclusive' => true ) );
	}
	$mh_query  = new WP_Query( $mh_args );
	$mh_link   = function ( $args ) use ( $mh_base_url, $mh_search, $mh_filter, $mh_range ) {
		return add_query_arg(
			array_filter(
				array_merge(
					array( 's' => $mh_search, 'status' => 'all' === $mh_filter ? '' : $mh_filter, 'range' => $mh_range ? $mh_range : '' ),
					$args
				)
			),
			$mh_base_url
		);
	};
	$mh_new_url = add_query_arg( 'action', 'new', $mh_base_url );
	?>
	<div class="mh-me-head">
		<div>
			<div class="mh-me-titlerow">
				<h1 class="mh-page-title"><?php esc_html_e( 'Member Emails', 'memberhub' ); ?></h1>
				<?php if ( $mh_counts['all'] ) : ?>
					<a href="<?php echo esc_url( $mh_new_url ); ?>" class="mh-me-btn mh-me-btn--primary"><?php echo $mh_new_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'New email', 'memberhub' ); ?></a>
				<?php endif; ?>
			</div>
			<p class="mh-page-desc">
				<?php esc_html_e( 'One-off emails to your members.', 'memberhub' ); ?>
				<?php
				printf(
					/* translators: %s: link to Settings → Emails. */
					esc_html__( 'Automated emails live in %s.', 'memberhub' ),
					'<a href="' . esc_url( admin_url( 'admin.php?page=um-settings#email' ) ) . '">' . esc_html__( 'Settings → Emails', 'memberhub' ) . '</a>'
				);
				?>
			</p>
		</div>
	</div>

	<?php if ( $mh_notice ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $mh_notice ); ?></p></div>
	<?php endif; ?>
	<p class="mh-me-status-line mh-bulk-status" role="status" aria-live="polite"></p>

	<?php if ( ! $mh_counts['all'] ) : ?>
		<?php
		$mh_people  = MemberModel::active_recipients();
		$mh_plans_n = array();
		foreach ( $mh_people as $mh_p ) {
			$mh_plans_n = array_merge( $mh_plans_n, $mh_p['plan_ids'] );
		}
		$mh_plans_n = count( array_unique( $mh_plans_n ) );
		?>
		<div class="mh-me-card mh-me-empty">
			<div class="mh-me-empty__art" aria-hidden="true">
				<div class="mh-me-empty__env"><svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></svg></div>
				<span class="mh-me-av mh-me-av--1">J</span><span class="mh-me-av mh-me-av--2">M</span><span class="mh-me-av mh-me-av--3">S</span>
			</div>
			<h2><?php esc_html_e( 'Send your first email to members', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Announce news, offers or changes to everyone on a plan, or to the members you pick. Every email you send shows up here with who received it.', 'memberhub' ); ?></p>
			<div class="mh-me-empty__actions">
				<a href="<?php echo esc_url( $mh_new_url ); ?>" class="mh-me-btn mh-me-btn--primary"><?php echo $mh_new_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php esc_html_e( 'Write an email', 'memberhub' ); ?></a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-settings#email' ) ); ?>" class="mh-me-btn"><?php esc_html_e( 'Edit automated emails', 'memberhub' ); ?></a>
			</div>
			<div class="mh-me-ideas">
				<span class="mh-me-ideas__h"><?php esc_html_e( 'Start from an idea', 'memberhub' ); ?></span>
				<a class="mh-me-idea" href="<?php echo esc_url( add_query_arg( 'idea', 'welcome', $mh_new_url ) ); ?>"><b><?php esc_html_e( 'Welcome announcement', 'memberhub' ); ?></b><span><?php esc_html_e( 'Introduce a new perk or feature to all active members.', 'memberhub' ); ?></span></a>
				<a class="mh-me-idea" href="<?php echo esc_url( add_query_arg( 'idea', 'renewal', $mh_new_url ) ); ?>"><b><?php esc_html_e( 'Renewal offer', 'memberhub' ); ?></b><span><?php esc_html_e( 'Give one plan a discount before their memberships expire.', 'memberhub' ); ?></span></a>
				<a class="mh-me-idea" href="<?php echo esc_url( add_query_arg( 'idea', 'event', $mh_new_url ) ); ?>"><b><?php esc_html_e( 'Event invite', 'memberhub' ); ?></b><span><?php esc_html_e( 'Invite members to a live session, meetup or webinar.', 'memberhub' ); ?></span></a>
			</div>
		</div>
		<p class="mh-me-empty__foot">
			<?php
			printf(
				/* translators: 1: number of members, 2: number of plans. */
				wp_kses_post( __( 'You have <b>%1$s</b> on <b>%2$s</b>. Members who cancelled or expired don’t receive these emails.', 'memberhub' ) ),
				/* translators: %d: number of members. */
				esc_html( sprintf( _n( '%d active member', '%d active members', count( $mh_people ), 'memberhub' ), count( $mh_people ) ) ),
				/* translators: %d: number of plans. */
				esc_html( sprintf( _n( '%d plan', '%d plans', $mh_plans_n, 'memberhub' ), $mh_plans_n ) )
			);
			?>
		</p>
	<?php else : ?>
		<div class="mh-me-stats">
			<div class="mh-me-stat"><b><?php echo absint( $mh_sent_emails ); ?></b><span><?php esc_html_e( 'Emails sent', 'memberhub' ); ?></span></div>
			<div class="mh-me-stat"><b><?php echo absint( $mh_reached ); ?></b><span><?php esc_html_e( 'Members reached', 'memberhub' ); ?></span></div>
			<div class="mh-me-stat<?php echo $mh_total && $mh_reached < $mh_total ? ' mh-me-stat--warn' : ''; ?>"><b><?php echo $mh_total ? esc_html( floor( $mh_reached / $mh_total * 100 ) . '%' ) : '—'; ?></b><span><?php esc_html_e( 'Delivered', 'memberhub' ); ?></span></div>
			<div class="mh-me-stat">
				<?php if ( $mh_last ) : ?>
					<?php $mh_lw = $mh_when( $mh_last ); ?>
					<b><?php echo esc_html( preg_replace( '/,.*$/', '', $mh_lw[0] ) ); ?></b>
					<?php /* translators: %s: date / time. */ ?>
					<span><?php echo esc_html( sprintf( __( 'Last sent %s', 'memberhub' ), wp_date( get_option( 'time_format' ), strtotime( $mh_last . ' UTC' ) ) ) ); ?></span>
				<?php else : ?>
					<b>—</b><span><?php esc_html_e( 'Nothing sent yet', 'memberhub' ); ?></span>
				<?php endif; ?>
			</div>
		</div>

		<div class="mh-me-card">
			<form class="mh-me-toolbar" method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" role="search">
				<input type="hidden" name="page" value="um-member-emails">
				<?php if ( 'all' !== $mh_filter ) : ?><input type="hidden" name="status" value="<?php echo esc_attr( $mh_filter ); ?>"><?php endif; ?>
				<label class="mh-me-search">
					<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.6" y2="16.6"/></svg>
					<span class="screen-reader-text"><?php esc_html_e( 'Search subjects', 'memberhub' ); ?></span>
					<input type="search" name="s" value="<?php echo esc_attr( $mh_search ); ?>" placeholder="<?php esc_attr_e( 'Search subjects…', 'memberhub' ); ?>">
				</label>
				<nav class="mh-me-seg" aria-label="<?php esc_attr_e( 'Filter by status', 'memberhub' ); ?>">
					<?php
					$mh_seg = array(
						'all'     => __( 'All', 'memberhub' ),
						'sent'    => __( 'Sent', 'memberhub' ),
						'partial' => __( 'Partly sent', 'memberhub' ),
						'failed'  => __( 'Failed', 'memberhub' ),
						'draft'   => __( 'Drafts', 'memberhub' ),
					);
					foreach ( $mh_seg as $mh_key => $mh_label ) :
						?>
						<a href="<?php echo esc_url( $mh_link( array( 'status' => 'all' === $mh_key ? '' : $mh_key, 'paged' => '' ) ) ); ?>" class="<?php echo $mh_filter === $mh_key ? 'is-on' : ''; ?>" <?php echo $mh_filter === $mh_key ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $mh_label ); ?> <span><?php echo absint( $mh_counts[ $mh_key ] ); ?></span></a>
					<?php endforeach; ?>
				</nav>
				<span class="mh-me-spacer"></span>
				<label class="screen-reader-text" for="mh-me-range"><?php esc_html_e( 'Date range', 'memberhub' ); ?></label>
				<select id="mh-me-range" name="range" class="mh-me-range" onchange="this.form.submit()">
					<option value="0" <?php selected( $mh_range, 0 ); ?>><?php esc_html_e( 'All time', 'memberhub' ); ?></option>
					<option value="7" <?php selected( $mh_range, 7 ); ?>><?php esc_html_e( 'Last 7 days', 'memberhub' ); ?></option>
					<option value="30" <?php selected( $mh_range, 30 ); ?>><?php esc_html_e( 'Last 30 days', 'memberhub' ); ?></option>
					<option value="90" <?php selected( $mh_range, 90 ); ?>><?php esc_html_e( 'Last 90 days', 'memberhub' ); ?></option>
				</select>
			</form>

			<?php if ( ! $mh_query->have_posts() ) : ?>
				<div class="mh-me-noresults">
					<p><?php esc_html_e( 'No emails match these filters.', 'memberhub' ); ?></p>
					<a class="mh-me-btn" href="<?php echo esc_url( $mh_base_url ); ?>"><?php esc_html_e( 'Clear filters', 'memberhub' ); ?></a>
				</div>
			<?php else : ?>
				<table class="mh-me-table">
					<thead><tr>
						<th class="mh-me-col-email"><?php esc_html_e( 'Email', 'memberhub' ); ?></th>
						<th><?php esc_html_e( 'Audience', 'memberhub' ); ?></th>
						<th class="mh-me-num"><?php esc_html_e( 'Recipients', 'memberhub' ); ?></th>
						<th><?php esc_html_e( 'Status', 'memberhub' ); ?></th>
						<th><?php esc_html_e( 'Sent by', 'memberhub' ); ?></th>
						<th><?php esc_html_e( 'Sent', 'memberhub' ); ?></th>
					</tr></thead>
					<tbody>
					<?php
					while ( $mh_query->have_posts() ) :
						$mh_query->the_post();
						$mh_pid    = get_the_ID();
						$mh_st     = (string) get_post_meta( $mh_pid, '_mh_status', true );
						$mh_st     = $mh_st ? $mh_st : ( 'draft' === get_post_status() ? 'draft' : 'sent' );
						$mh_is_d   = 'draft' === $mh_st;
						$mh_sent   = (int) get_post_meta( $mh_pid, '_mh_sent_count', true );
						$mh_failed = (int) get_post_meta( $mh_pid, '_mh_failed_count', true );
						$mh_tot    = $mh_sent + $mh_failed;
						$mh_author = get_userdata( (int) get_post_field( 'post_author', $mh_pid ) );
						$mh_view   = $mh_is_d ? add_query_arg( array( 'action' => 'new', 'draft' => $mh_pid ), $mh_base_url ) : add_query_arg( array( 'action' => 'view', 'id' => $mh_pid ), $mh_base_url );
						$mh_del    = wp_nonce_url( add_query_arg( array( 'action' => 'delete', 'id' => $mh_pid ), $mh_base_url ), 'mh_delete_member_email_' . $mh_pid );
						$mh_snip   = wp_trim_words( wp_strip_all_tags( get_post_field( 'post_content', $mh_pid, 'raw' ) ), 14, '…' );
						$mh_w      = $mh_when( $mh_is_d ? get_gmt_from_date( get_post_field( 'post_modified', $mh_pid ) ) : get_post_field( 'post_date_gmt', $mh_pid ) ); // Drafts keep a zero GMT date.
						$mh_subj   = (string) get_post_field( 'post_title', $mh_pid, 'raw' );
						$mh_subj   = '' !== $mh_subj ? $mh_subj : __( '(no subject)', 'memberhub' );
						?>
						<tr>
							<td class="mh-me-col-email">
								<a class="mh-me-subj" href="<?php echo esc_url( $mh_view ); ?>"><?php echo $mh_subject_html( $mh_subj ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in the helper. ?></a>
								<?php if ( $mh_snip ) : ?>
									<div class="mh-me-snip"><?php echo $mh_subject_html( $mh_snip ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
								<?php endif; ?>
								<div class="mh-me-rowlinks">
									<?php if ( $mh_is_d ) : ?>
										<a href="<?php echo esc_url( $mh_view ); ?>"><?php esc_html_e( 'Edit', 'memberhub' ); ?></a>
									<?php else : ?>
										<a href="<?php echo esc_url( $mh_view ); ?>"><?php esc_html_e( 'View', 'memberhub' ); ?></a>
										<a href="<?php echo esc_url( add_query_arg( array( 'action' => 'new', 'from' => $mh_pid ), $mh_base_url ) ); ?>"><?php esc_html_e( 'Duplicate', 'memberhub' ); ?></a>
										<?php if ( $mh_failed ) : ?>
											<?php /* translators: %d: number of failed emails. */ ?>
											<button type="button" class="mh-me-link mh-me-retry" data-id="<?php echo absint( $mh_pid ); ?>"><?php echo esc_html( sprintf( __( 'Retry %d failed', 'memberhub' ), $mh_failed ) ); ?></button>
										<?php endif; ?>
									<?php endif; ?>
									<a class="mh-me-rowlinks__del" href="<?php echo esc_url( $mh_del ); ?>" onclick="return confirm('<?php echo esc_js( $mh_is_d ? __( 'Delete this draft?', 'memberhub' ) : __( 'Delete this record? The email has already been sent; this only removes it from the history.', 'memberhub' ) ); ?>');"><?php esc_html_e( 'Delete', 'memberhub' ); ?></a>
								</div>
							</td>
							<td><?php echo wp_kses_post( $mh_audience_html( (array) get_post_meta( $mh_pid, '_mh_audience', true ), $mh_plan_names ) ); ?></td>
							<td class="mh-me-num">
								<?php if ( $mh_is_d ) : ?>
									<span class="mh-me-muted">—</span>
								<?php else : ?>
									<b><?php echo absint( $mh_sent ); ?></b> / <?php echo absint( $mh_tot ); ?>
									<div class="mh-me-bar mh-me-bar--<?php echo esc_attr( $mh_st ); ?>"><i style="width:<?php echo esc_attr( $mh_tot ? round( $mh_sent / $mh_tot * 100 ) : 0 ); ?>%"></i></div>
								<?php endif; ?>
							</td>
							<td><?php echo $mh_status_pill( $mh_st ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td><div class="mh-me-who"><span class="mh-me-av" aria-hidden="true"><?php echo esc_html( strtoupper( mb_substr( $mh_author ? $mh_author->display_name : '?', 0, 1 ) ) ); ?></span><?php echo esc_html( $mh_author ? $mh_author->display_name : '—' ); ?></div></td>
							<td class="mh-me-when">
								<?php if ( $mh_is_d ) : ?><span class="mh-me-muted"><?php esc_html_e( 'Edited', 'memberhub' ); ?></span><?php endif; ?>
								<b><?php echo esc_html( $mh_w[0] ); ?></b><span><?php echo esc_html( $mh_w[1] ); ?></span>
							</td>
						</tr>
					<?php endwhile; ?>
					</tbody>
				</table>
				<?php wp_reset_postdata(); ?>
				<div class="mh-me-foot">
					<?php /* translators: %d: number of emails. */ ?>
					<span><?php echo esc_html( sprintf( _n( 'Showing %d email', 'Showing %d emails', (int) $mh_query->found_posts, 'memberhub' ), (int) $mh_query->found_posts ) ); ?></span>
					<?php
					$mh_pages = paginate_links(
						array(
							'base'    => $mh_link( array( 'paged' => '%#%' ) ),
							'format'  => '',
							'current' => $mh_paged,
							'total'   => (int) $mh_query->max_num_pages,
						)
					);
					if ( $mh_pages ) {
						echo '<span class="mh-me-pages">' . wp_kses_post( $mh_pages ) . '</span>';
					}
					?>
				</div>
			<?php endif; ?>
		</div>
	<?php endif; ?>
<?php endif; ?>

</div>
