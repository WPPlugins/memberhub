<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; }

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$is_pro      = Helper::is_pro_active();
$locked_card = $is_pro ? '' : 'mh-set-card--locked';
$pro_url     = 'https://wpbens.com/plugin/memberhub';
?>
<div class="mh-set">

	<!-- Restricted content -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2>
				<?php esc_html_e( 'Restricted content', 'memberhub' ); ?>
				<?php if ( ! $is_pro ) : ?>
					<a class="mh-set-pro" href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Pro', 'memberhub' ); ?></a>
				<?php endif; ?>
			</h2>
			<p><?php esc_html_e( 'What non-members and logged-out visitors see when they open members-only content.', 'memberhub' ); ?></p>
		</header>

		<div class="mh-set-card <?php echo esc_attr( $locked_card ); ?>">
			<?php if ( ! $is_pro ) : ?>
				<div class="mh-set-locked-note">
					<span><?php esc_html_e( 'Content restriction messages are available in MemberHub Pro.', 'memberhub' ); ?></span>
					<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Upgrade to Pro', 'memberhub' ); ?> &rarr;</a>
				</div>
			<?php endif; ?>

			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="non_member_text"><?php esc_html_e( 'Message for non-members', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Shown in place of the restricted content. HTML links are allowed.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<textarea name="non_member_text" id="non_member_text" rows="4" placeholder="<?php esc_attr_e( 'This content is for members only.', 'memberhub' ); ?>" <?php echo $is_pro ? '' : 'readonly tabindex="-1"'; ?>><?php echo esc_textarea( html_entity_decode( (string) $non_member_text ) ); ?></textarea>
					<p class="mh-set-hint">
						<?php esc_html_e( 'Available tags:', 'memberhub' ); ?>
						<code>{package}</code> <?php esc_html_e( 'plan name,', 'memberhub' ); ?>
						<code>{package_url}</code> <?php esc_html_e( 'join URL', 'memberhub' ); ?>
					</p>
				</div>
			</div>

			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="redirect_content"><?php esc_html_e( 'Redirect page', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Where visitors are sent when a restriction rule is set to redirect.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<select name="redirect_content" id="redirect_content" <?php echo $is_pro ? '' : 'tabindex="-1"'; ?>>
						<option value=""><?php esc_html_e( 'Home page', 'memberhub' ); ?></option>
						<?php foreach ( Helper::get_pages_for_select() as $page_id => $page_title ) : ?>
							<option value="<?php echo esc_attr( $page_id ); ?>" <?php selected( $redirect_content, $page_id ); ?>><?php echo esc_html( $page_title ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</div>
	</section>

	<!-- Search & archives -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'Search & archives', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Control whether restricted posts and pages appear in site listings.', 'memberhub' ); ?></p>
		</header>

		<div class="mh-set-card <?php echo esc_attr( $locked_card ); ?>">
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="filter_queries"><?php esc_html_e( 'Hide restricted content from non-members', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Choose whether restricted posts and pages show up in searches and archives for non-members.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<select name="filter_queries" id="filter_queries" <?php echo $is_pro ? '' : 'tabindex="-1"'; ?>>
						<option value="yes" <?php selected( $filter_queries, 'yes' ); ?>><?php esc_html_e( 'Yes - Only members see restricted posts/pages in searches and archives', 'memberhub' ); ?></option>
						<option value="no" <?php selected( $filter_queries, 'no' ); ?>><?php esc_html_e( 'No - Non-members also see restricted posts/pages in searches and archives', 'memberhub' ); ?></option>
					</select>
				</div>
			</div>
		</div>
	</section>

</div>
