<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$pages_list = Helper::get_pages_for_select();
$is_pro     = Helper::is_pro_active();
?>
<div class="mh-set">

	<?php if ( ! isset( $tabs['payment'] ) ) : ?>
		<!-- Thank you page lives in the Payment tab; keep its value when that tab is not shown. -->
		<input type="hidden" name="thank_you_page" value="<?php echo esc_attr( $thank_you_page ); ?>">
	<?php endif; ?>

	<!-- Pages & links -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'Pages & links', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Where visitors find your plans and where non-members are sent to join.', 'memberhub' ); ?></p>
		</header>

		<div class="mh-set-card">
			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="membership_page"><?php esc_html_e( 'Subscription page', 'memberhub' ); ?></label>
					<p class="mh-set-help"><?php esc_html_e( 'Plans are shown automatically on this page.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<select name="membership_page" id="membership_page">
						<option value=""><?php esc_html_e( '— Select a page —', 'memberhub' ); ?></option>
						<?php foreach ( $pages_list as $page_id => $page_title ) : ?>
							<option value="<?php echo esc_attr( $page_id ); ?>" <?php selected( $membership_page, $page_id ); ?>><?php echo esc_html( $page_title ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="mh-set-hint">
						<?php
						/* translators: %s: shortcode */
						printf( esc_html__( 'To show plans elsewhere, add %s to any page.', 'memberhub' ), '<code>[memberhub_plans]</code>' );
						?>
					</p>
				</div>
			</div>

			<div class="mh-set-row">
				<div class="mh-set-info">
					<label class="mh-set-label" for="subscription_page">
						<?php esc_html_e( 'Join URL', 'memberhub' ); ?>
						<?php if ( ! $is_pro ) : ?>
							<a class="mh-set-pro" href="<?php echo esc_url( 'https://wpbens.com/plugin/memberhub' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Pro', 'memberhub' ); ?></a>
						<?php endif; ?>
					</label>
					<p class="mh-set-help"><?php esc_html_e( 'Link used by the "Join Now" button shown to non-members on restricted content.', 'memberhub' ); ?></p>
				</div>
				<div class="mh-set-control">
					<input
						type="url"
						name="subscription_page"
						id="subscription_page"
						value="<?php echo esc_attr( $subscription_page ); ?>"
						placeholder="<?php esc_attr_e( 'https://example.com/join', 'memberhub' ); ?>"
						<?php disabled( ! $is_pro ); ?>
					/>
					<p class="mh-set-hint">
						<?php
						/* translators: %s: template tag */
						printf( esc_html__( 'Replaces %s in the non-member message.', 'memberhub' ), '<code>{package_url}</code>' );
						?>
					</p>
				</div>
			</div>
		</div>
	</section>

	<!-- Subscription form shortcode -->
	<section class="mh-set-section">
		<header class="mh-set-section-head">
			<h2><?php esc_html_e( 'Subscription form', 'memberhub' ); ?></h2>
			<p><?php esc_html_e( 'Build a signup form shortcode, then paste it into any page or post.', 'memberhub' ); ?></p>
		</header>

		<?php
		if ( file_exists( \Memberhub::core_dir() . 'admin/settings/tab-content/short-codes.php' ) ) {
			include_once \Memberhub::core_dir() . 'admin/settings/tab-content/short-codes.php';
		}
		?>
	</section>

</div>
