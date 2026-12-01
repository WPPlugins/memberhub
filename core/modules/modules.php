<?php

	defined( 'ABSPATH' ) || exit;

	use Membership\Utils\Helper;

	extract( Helper::get_modules() );

	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	$wp_feat_cards = array(
		array(
			'bg'     => '#f3f0ff',
			'stroke' => '#7c3aed',
			'accent' => '#7c3aed',
			'icon'   => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			'name'   => esc_html__( 'Restrict Content', 'memberhub' ),
			'desc'   => esc_html__( 'Lock pages and posts to members only with rule-based access control.', 'memberhub' ),
		),
		array(
			'bg'     => '#fff7ed',
			'stroke' => '#ea580c',
			'accent' => '#ea580c',
			'icon'   => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
			'name'   => esc_html__( 'Paid Membership', 'memberhub' ),
			'desc'   => esc_html__( 'Sell plans with one-time or recurring payments directly through WordPress.', 'memberhub' ),
		),
		array(
			'bg'     => '#f0fdf4',
			'stroke' => '#15803d',
			'accent' => '#15803d',
			'icon'   => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><polyline points="8 14 10 16 14 12"/>',
			'name'   => esc_html__( 'Drip Content', 'memberhub' ),
			'desc'   => esc_html__( 'Release content on a schedule — unlock lessons and resources over time.', 'memberhub' ),
		),
		array(
			'bg'     => '#fdf4ff',
			'stroke' => '#a21caf',
			'accent' => '#a21caf',
			'icon'   => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
			'name'   => esc_html__( 'Directories & Profiles', 'memberhub' ),
			'desc'   => esc_html__( 'Create searchable member directories and customizable public profiles.', 'memberhub' ),
		),
	);

	$woo_feat_cards = array(
		array(
			'bg'     => '#eff6ff',
			'stroke' => '#2563eb',
			'accent' => '#2563eb',
			'icon'   => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
			'name'   => esc_html__( 'WooCommerce Product Subscription', 'memberhub' ),
			'desc'   => esc_html__( 'Sell any WooCommerce product as a recurring subscription with auto-renewal.', 'memberhub' ),
		),
		array(
			'bg'     => '#f0fdf4',
			'stroke' => '#16a34a',
			'accent' => '#16a34a',
			'icon'   => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
			'name'   => esc_html__( 'Cart Discounts', 'memberhub' ),
			'desc'   => esc_html__( 'Auto-apply exclusive member discounts when items are added to the cart.', 'memberhub' ),
		),
		array(
			'bg'     => '#f0fdfa',
			'stroke' => '#0d9488',
			'accent' => '#0d9488',
			'icon'   => '<rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
			'name'   => esc_html__( 'Free Shipping', 'memberhub' ),
			'desc'   => esc_html__( 'Waive shipping costs for all active members — a powerful retention perk.', 'memberhub' ),
		),
		array(
			'bg'     => '#fffbeb',
			'stroke' => '#d97706',
			'accent' => '#d97706',
			'icon'   => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
			'name'   => esc_html__( 'Members-Only Pricing', 'memberhub' ),
			'desc'   => esc_html__( 'Show special prices to logged-in members; non-members see standard rates.', 'memberhub' ),
		),
	);

	$more_products = array(
		array(
			'icon'     => 'plugin-logo-menubook.svg',
			'title'    => esc_html__( 'MenuBook', 'memberhub' ),
			'desc'     => esc_html__( 'Restaurant reservations and set menu management for WordPress — take table bookings, build menus, and manage guests.', 'memberhub' ),
			'url_free' => '',
			'url_pro'  => 'https://wpbens.com/plugins/menubook/',
		),
		array(
			'icon'     => 'plugin-logo-discountify.png',
			'title'    => esc_html__( 'Discountify', 'memberhub' ),
			'desc'     => esc_html__( 'Dynamic pricing and discount rules for WooCommerce — percentage, fixed, BOGO, and conditional discounts.', 'memberhub' ),
			'url_free' => 'https://wordpress.org/plugins/discountify/',
			'url_pro'  => 'https://wpbens.com/plugins/discountify/',
		),
		array(
			'icon'     => 'plugin-logo-filter-plus.png',
			'title'    => esc_html__( 'Filter Plus', 'memberhub' ),
			'desc'     => esc_html__( 'Advanced product & content filtering for WooCommerce and WordPress — by price, rating, category, and more.', 'memberhub' ),
			'url_free' => 'https://wordpress.org/plugins/filter-plus/',
			'url_pro'  => 'https://wpbens.com/plugins/filter-plus/',
		),
		array(
			'icon'     => 'plugin-logo-quicker.png',
			'title'    => esc_html__( 'Quicker', 'memberhub' ),
			'desc'     => esc_html__( 'Speed up conversions and reduce cart abandonment with fast checkout, order bumps, and upsells.', 'memberhub' ),
			'url_free' => 'https://wordpress.org/plugins/quicker/',
			'url_pro'  => 'https://wpbens.com/plugins/quicker/',
		),
		array(
			'icon'     => 'plugin-logo-mailerhub.png',
			'title'    => esc_html__( 'MailerHub', 'memberhub' ),
			'desc'     => esc_html__( 'All-in-one Email Marketing & CRM — send campaigns, automate sequences, and grow your list.', 'memberhub' ),
			'url_free' => 'https://wordpress.org/plugins/bens-email-marketing-automation/',
			'url_pro'  => 'https://wpbens.com/plugins/mailerhub/',
		),
	);

	$wp_on  = ( $wp_modules  !== 'no' );
	$woo_on = ( $woo_modules !== 'no' );
?>

<div class="mh-modules-wrap">

	<!-- WordPress Membership -->
		<div class="mh-pg-section">
			<div class="mh-pg-section-head">
				<h2><?php esc_html_e( 'WordPress Membership', 'memberhub' ); ?></h2>
				<div class="mh-ln"></div>
			</div>
			<div class="mh-feat-block<?php echo ! $wp_on ? ' off' : ''; ?>" id="mh-wp-block">
				<div class="mh-feat-head">
					<div class="mh-feat-head-info">
						<div class="mh-feat-label mh-feat-label--wp">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
							<?php esc_html_e( 'WordPress Module', 'memberhub' ); ?>
						</div>
						<div class="mh-feat-title"><?php esc_html_e( 'WordPress Membership Features', 'memberhub' ); ?></div>
						<div class="mh-feat-sub"><?php esc_html_e( 'Powerful content restriction and membership tools for any WordPress site — no WooCommerce required.', 'memberhub' ); ?></div>
					</div>
					<?php if ( class_exists( 'MemberhubPro' ) ) : ?>
					<div class="mh-mtog-wrap">
						<span class="mh-mtog-lbl<?php echo $wp_on ? ' on' : ''; ?>" id="mh-wp-lbl">
							<?php echo $wp_on ? esc_html__( 'Enabled', 'memberhub' ) : esc_html__( 'Disabled', 'memberhub' ); ?>
						</span>
						<div class="mh-mtog<?php echo $wp_on ? ' on' : ''; ?>" id="mh-wp-mtog" onclick="mhModuleToggle('wp')"></div>
						</div>
					<?php endif; ?>
				</div>
				<div class="mh-feat-divider"></div>
				<div class="mh-feat-body<?php echo ! $wp_on ? ' collapsed' : ''; ?>" id="mh-wp-body">
					<div class="mh-feat-grid">
						<?php foreach ( $wp_feat_cards as $i => $card ) : ?>
						<div class="mh-feat-card" style="--mh-accent:<?php echo esc_attr( $card['accent'] ); ?>;animation-delay:<?php echo esc_attr( $i * 0.04 + 0.04 ); ?>s">
							<div class="mh-feat-icon" style="background:<?php echo esc_attr( $card['bg'] ); ?>">
								<svg viewBox="0 0 24 24" fill="none" stroke="<?php echo esc_attr( $card['stroke'] ); ?>" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
									<?php echo $card['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</svg>
							</div>
							<div class="mh-feat-name"><?php echo esc_html( $card['name'] ); ?></div>
							<div class="mh-feat-desc"><?php echo esc_html( $card['desc'] ); ?></div>
						</div>
						<?php endforeach; ?>
					</div>
					<div class="mh-feat-divider"></div>
					<div class="mh-feat-grid mh-feat-grid--extra">
						<div class="mh-feat-card" style="--mh-accent:#0d9488">
							<div class="mh-feat-icon" style="background:#f0fdfa">
								<svg viewBox="0 0 24 24" fill="none" stroke="#0d9488" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Restrict Pages to Members', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Gate any page or post behind a membership plan.', 'memberhub' ); ?></div>
						</div>
					</div>
				</div>
			</div>
		</div>

		<!-- WooCommerce Membership -->
		<div class="mh-pg-section">
			<div class="mh-pg-section-head">
				<h2><?php esc_html_e( 'WooCommerce Membership', 'memberhub' ); ?></h2>
				<div class="mh-ln"></div>
			</div>
			<div class="mh-feat-block<?php echo ! $woo_on ? ' off' : ''; ?>" id="mh-woo-block">
				<div class="mh-feat-head">
					<div class="mh-feat-head-info">
						<div class="mh-feat-label mh-feat-label--wc">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
							<?php esc_html_e( 'WooCommerce Module', 'memberhub' ); ?>
						</div>
						<div class="mh-feat-title"><?php esc_html_e( 'WooCommerce Membership Features', 'memberhub' ); ?></div>
						<div class="mh-feat-sub"><?php esc_html_e( 'Supercharge your WooCommerce store with membership-aware pricing, shipping, and product access control.', 'memberhub' ); ?></div>
						<p class="mh-feat-note"><?php esc_html_e( 'Requires WooCommerce to be active.', 'memberhub' ); ?></p>
					</div>
					<?php if ( class_exists( 'MemberhubPro' ) ) : ?>
					<div class="mh-mtog-wrap">
						<span class="mh-mtog-lbl<?php echo $woo_on ? ' on' : ''; ?>" id="mh-woo-lbl">
							<?php echo $woo_on ? esc_html__( 'Enabled', 'memberhub' ) : esc_html__( 'Disabled', 'memberhub' ); ?>
						</span>
						<div class="mh-mtog<?php echo $woo_on ? ' on' : ''; ?>" id="mh-woo-mtog" onclick="mhModuleToggle('woo')"></div>
						</div>
					<?php endif; ?>
				</div>
				<div class="mh-feat-divider"></div>
				<div class="mh-feat-body<?php echo ! $woo_on ? ' collapsed' : ''; ?>" id="mh-woo-body">
					<div class="mh-feat-grid">
						<?php foreach ( $woo_feat_cards as $i => $card ) : ?>
						<div class="mh-feat-card" style="--mh-accent:<?php echo esc_attr( $card['accent'] ); ?>;animation-delay:<?php echo esc_attr( $i * 0.04 + 0.04 ); ?>s">
							<div class="mh-feat-icon" style="background:<?php echo esc_attr( $card['bg'] ); ?>">
								<svg viewBox="0 0 24 24" fill="none" stroke="<?php echo esc_attr( $card['stroke'] ); ?>" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
									<?php echo $card['icon']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
								</svg>
							</div>
							<div class="mh-feat-name"><?php echo esc_html( $card['name'] ); ?></div>
							<div class="mh-feat-desc"><?php echo esc_html( $card['desc'] ); ?></div>
						</div>
						<?php endforeach; ?>
					</div>
					<div class="mh-feat-divider"></div>
					<div class="mh-feat-grid mh-feat-grid--extra">
						<div class="mh-feat-card" style="--mh-accent:#d97706">
							<div class="mh-feat-icon" style="background:#fffbeb">
								<svg viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Restrict Products to Members', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Hide WooCommerce products from non-members.', 'memberhub' ); ?></div>
						</div>
						<div class="mh-feat-card" style="--mh-accent:#c026d3">
							<div class="mh-feat-icon" style="background:#fdf4ff">
								<svg viewBox="0 0 24 24" fill="none" stroke="#c026d3" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="23" y1="11" x2="17" y2="11"/><line x1="20" y1="8" x2="20" y2="14"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Offer Prices to Non-Members', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Special rates to encourage sign-ups.', 'memberhub' ); ?></div>
						</div>
					</div>
				</div>
			</div>
		</div>

	<!-- Shared Features -->
	<div class="mh-pg-section">
		<div class="mh-pg-section-head">
			<h2><?php esc_html_e( 'Shared Features', 'memberhub' ); ?></h2>
			<div class="mh-ln"></div>
		</div>
		<div class="mh-common-block">

			<!-- Membership Core -->
			<div class="mh-grp">
				<div class="mh-grp-head">
					<div class="mh-grp-left">
						<div class="mh-grp-icon" style="background:#f3f0ff">
							<svg viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
						</div>
						<div>
							<div class="mh-grp-title"><?php esc_html_e( 'Membership Core', 'memberhub' ); ?></div>
							<div class="mh-grp-sub"><?php esc_html_e( 'Available in both WP and WooCommerce modules', 'memberhub' ); ?></div>
						</div>
					</div>
					<div class="mh-grp-count">6</div>
				</div>
				<div class="mh-mod-grid">
					<div class="mh-mod-card">
						<div class="mh-mod-icon" style="background:#ecfeff"><svg viewBox="0 0 24 24" fill="none" stroke="#0891b2" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5-10-5z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg></div>
						<div><div class="mh-mod-name"><?php esc_html_e( 'Course Module', 'memberhub' ); ?></div><div class="mh-mod-desc"><?php esc_html_e( 'Courses, curriculum, lessons, quizzes, assignments, resources & certificates', 'memberhub' ); ?></div></div>
					</div>
					<div class="mh-mod-card">
						<div class="mh-mod-icon" style="background:#f3f0ff"><svg viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
						<div><div class="mh-mod-name"><?php esc_html_e( 'Membership Management', 'memberhub' ); ?></div><div class="mh-mod-desc"><?php esc_html_e( 'Rules, labels & member lifecycle control', 'memberhub' ); ?></div></div>
					</div>
					<div class="mh-mod-card">
						<div class="mh-mod-icon" style="background:#fff1f2"><svg viewBox="0 0 24 24" fill="none" stroke="#e11d48" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg></div>
						<div><div class="mh-mod-name"><?php esc_html_e( 'Cancel Memberships Anytime', 'memberhub' ); ?></div><div class="mh-mod-desc"><?php esc_html_e( 'Let members self-cancel with one click', 'memberhub' ); ?></div></div>
					</div>
					<div class="mh-mod-card">
						<div class="mh-mod-icon" style="background:#eef2ff"><svg viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg></div>
						<div><div class="mh-mod-name"><?php esc_html_e( 'Recurring Subscriptions', 'memberhub' ); ?></div><div class="mh-mod-desc"><?php esc_html_e( 'Auto-renew billing on a set schedule', 'memberhub' ); ?></div></div>
					</div>
					<div class="mh-mod-card">
						<div class="mh-mod-icon" style="background:#eff6ff"><svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg></div>
						<div><div class="mh-mod-name"><?php esc_html_e( 'Membership Reports', 'memberhub' ); ?></div><div class="mh-mod-desc"><?php esc_html_e( 'Analytics on growth, churn & revenue', 'memberhub' ); ?></div></div>
					</div>
					<div class="mh-mod-card">
						<div class="mh-mod-icon" style="background:#f3f0ff"><svg viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg></div>
						<div><div class="mh-mod-name"><?php esc_html_e( 'Custom Emails to All Members', 'memberhub' ); ?></div><div class="mh-mod-desc"><?php esc_html_e( 'Broadcast targeted emails to your members', 'memberhub' ); ?></div></div>
					</div>
				</div>
			</div>

		</div>
	</div>

	<!-- Courses -->
	<?php if ( class_exists( 'MemberhubPro' ) ) : ?>
	<?php $courses_on = ( $course_module ?? 'yes' ) !== 'no'; ?>
	<div class="mh-pg-section">
		<div class="mh-pg-section-head">
			<h2><?php esc_html_e( 'Courses', 'memberhub' ); ?></h2>
			<div class="mh-ln"></div>
		</div>
		<div class="mh-payment-modules-grid">
			<div class="mh-feat-block mh-payment-block<?php echo ! $courses_on ? ' off' : ''; ?>" id="mh-courses-block">
				<div class="mh-feat-head">
					<div class="mh-feat-head-info">
						<div class="mh-feat-label" style="background:#f5f3ff;color:#6d28d9;border-color:#ddd6fe">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
							<?php esc_html_e( 'Learning', 'memberhub' ); ?>
						</div>
						<div class="mh-feat-title"><?php esc_html_e( 'Courses', 'memberhub' ); ?></div>
						<div class="mh-feat-sub"><?php esc_html_e( 'Show members their courses on the account dashboard. Turn off to hide the Courses card and course list from members.', 'memberhub' ); ?></div>
					</div>
					<div class="mh-mtog-wrap">
						<span class="mh-mtog-lbl<?php echo $courses_on ? ' on' : ''; ?>" id="mh-courses-lbl">
							<?php echo $courses_on ? esc_html__( 'Enabled', 'memberhub' ) : esc_html__( 'Disabled', 'memberhub' ); ?>
						</span>
						<div class="mh-mtog<?php echo $courses_on ? ' on' : ''; ?>" id="mh-courses-mtog" onclick="mhModuleToggle('courses')" role="switch" aria-checked="<?php echo $courses_on ? 'true' : 'false'; ?>" aria-label="<?php esc_attr_e( 'Courses on member dashboard', 'memberhub' ); ?>"></div>
					</div>
				</div>
				<div class="mh-feat-body<?php echo ! $courses_on ? ' collapsed' : ''; ?>" id="mh-courses-body"></div>
			</div>
		</div>
	</div>
	<?php endif; ?>

	<!-- Payment Integration -->
	<?php
		$is_pro          = class_exists( 'MemberhubPro' );
		$stripe_on       = $is_pro && ( ( $stripe_module ?? 'no' ) !== 'no' );
		$paypal_on       = $is_pro && ( ( $paypal_module ?? 'no' ) !== 'no' );
		$pro_upgrade_url = 'https://wpbens.com/plugin/memberhub';
	?>
	<div class="mh-pg-section">
		<div class="mh-pg-section-head">
			<h2>
				<?php esc_html_e( 'Payment Integration', 'memberhub' ); ?>
				<?php if ( ! $is_pro ) : ?>
				<a class="mh-pro-badge" href="<?php echo esc_url( $pro_upgrade_url ); ?>" target="_blank"><?php esc_html_e( 'PRO', 'memberhub' ); ?></a>
				<?php endif; ?>
			</h2>
			<div class="mh-ln"></div>
		</div>
		<div class="mh-payment-modules-grid">

			<!-- Stripe -->
			<div class="mh-feat-block mh-payment-block<?php echo ! $stripe_on ? ' off' : ''; ?><?php echo ! $is_pro ? ' mh-pro-locked-block' : ''; ?>" id="mh-stripe-block">
				<div class="mh-feat-head">
					<div class="mh-feat-head-info">
						<div class="mh-feat-label" style="background:#f0fdf4;color:#15803d;border-color:#bbf7d0">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
							<?php esc_html_e( 'Payment Gateway', 'memberhub' ); ?>
						</div>
						<div class="mh-feat-title"><?php esc_html_e( 'Stripe', 'memberhub' ); ?></div>
						<div class="mh-feat-sub"><?php esc_html_e( 'Accept credit and debit card payments with Stripe. Supports one-time and recurring subscription billing.', 'memberhub' ); ?></div>
					</div>
					<?php if ( $is_pro ) : ?>
					<div class="mh-mtog-wrap">
						<span class="mh-mtog-lbl<?php echo $stripe_on ? ' on' : ''; ?>" id="mh-stripe-lbl">
							<?php echo $stripe_on ? esc_html__( 'Enabled', 'memberhub' ) : esc_html__( 'Disabled', 'memberhub' ); ?>
						</span>
						<div class="mh-mtog<?php echo $stripe_on ? ' on' : ''; ?>" id="mh-stripe-mtog" onclick="mhModuleToggle('stripe')"></div>
					</div>
					<?php else : ?>
					<div class="mh-mtog-wrap">
						<a class="mh-pro-badge" href="<?php echo esc_url( $pro_upgrade_url ); ?>" target="_blank"><?php esc_html_e( 'Upgrade to Pro', 'memberhub' ); ?></a>
					</div>
					<?php endif; ?>
				</div>
				<div class="mh-feat-divider"></div>
				<div class="mh-feat-body<?php echo ( ! $stripe_on && $is_pro ) ? ' collapsed' : ''; ?>" id="mh-stripe-body">
					<div class="mh-feat-grid">
						<div class="mh-feat-card" style="--mh-accent:#635bff">
							<div class="mh-feat-icon" style="background:#f0f0ff">
								<svg viewBox="0 0 24 24" fill="none" stroke="#635bff" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Card Payments', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Visa, Mastercard, Amex and more via Stripe Checkout.', 'memberhub' ); ?></div>
						</div>
						<div class="mh-feat-card" style="--mh-accent:#0ea5e9">
							<div class="mh-feat-icon" style="background:#f0f9ff">
								<svg viewBox="0 0 24 24" fill="none" stroke="#0ea5e9" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Recurring Billing', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Auto-charge members on a daily, monthly, or yearly schedule.', 'memberhub' ); ?></div>
						</div>
						<div class="mh-feat-card" style="--mh-accent:#10b981">
							<div class="mh-feat-icon" style="background:#f0fdf4">
								<svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Secure & PCI Compliant', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'All transactions handled by Stripe — no card data on your server.', 'memberhub' ); ?></div>
						</div>
						<div class="mh-feat-card" style="--mh-accent:#f59e0b">
							<div class="mh-feat-icon" style="background:#fffbeb">
								<svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Test Mode', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Use Stripe test keys to simulate payments before going live.', 'memberhub' ); ?></div>
						</div>
					</div>
					<?php if ( $is_pro ) : ?>
					<div class="mh-feat-divider"></div>
					<div class="mh-payment-block-footer">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-settings#payment' ) ); ?>" class="mh-btn-configure">
							<?php esc_html_e( 'Configure Stripe →', 'memberhub' ); ?>
						</a>
					</div>
					<?php endif; ?>
				</div>
			</div>

			<!-- PayPal -->
			<div class="mh-feat-block mh-payment-block<?php echo ! $paypal_on ? ' off' : ''; ?><?php echo ! $is_pro ? ' mh-pro-locked-block' : ''; ?>" id="mh-paypal-block">
				<div class="mh-feat-head">
					<div class="mh-feat-head-info">
						<div class="mh-feat-label" style="background:#eff6ff;color:#1d4ed8;border-color:#bfdbfe">
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
							<?php esc_html_e( 'Payment Gateway', 'memberhub' ); ?>
						</div>
						<div class="mh-feat-title"><?php esc_html_e( 'PayPal', 'memberhub' ); ?></div>
						<div class="mh-feat-sub"><?php esc_html_e( 'Accept PayPal payments and cards via PayPal Checkout. Trusted by millions worldwide.', 'memberhub' ); ?></div>
					</div>
					<?php if ( $is_pro ) : ?>
					<div class="mh-mtog-wrap">
						<span class="mh-mtog-lbl<?php echo $paypal_on ? ' on' : ''; ?>" id="mh-paypal-lbl">
							<?php echo $paypal_on ? esc_html__( 'Enabled', 'memberhub' ) : esc_html__( 'Disabled', 'memberhub' ); ?>
						</span>
						<div class="mh-mtog<?php echo $paypal_on ? ' on' : ''; ?>" id="mh-paypal-mtog" onclick="mhModuleToggle('paypal')"></div>
					</div>
					<?php else : ?>
					<div class="mh-mtog-wrap">
						<a class="mh-pro-badge" href="<?php echo esc_url( $pro_upgrade_url ); ?>" target="_blank"><?php esc_html_e( 'Upgrade to Pro', 'memberhub' ); ?></a>
					</div>
					<?php endif; ?>
				</div>
				<div class="mh-feat-divider"></div>
				<div class="mh-feat-body<?php echo ( ! $paypal_on && $is_pro ) ? ' collapsed' : ''; ?>" id="mh-paypal-body">
					<div class="mh-feat-grid">
						<div class="mh-feat-card" style="--mh-accent:#003087">
							<div class="mh-feat-icon" style="background:#eff6ff">
								<svg viewBox="0 0 24 24" fill="none" stroke="#003087" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'PayPal Checkout', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Let buyers pay with their PayPal balance or linked cards.', 'memberhub' ); ?></div>
						</div>
						<div class="mh-feat-card" style="--mh-accent:#009cde">
							<div class="mh-feat-icon" style="background:#f0f9ff">
								<svg viewBox="0 0 24 24" fill="none" stroke="#009cde" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Recurring Payments', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Automatic recurring billing via PayPal Subscriptions API.', 'memberhub' ); ?></div>
						</div>
						<div class="mh-feat-card" style="--mh-accent:#10b981">
							<div class="mh-feat-icon" style="background:#f0fdf4">
								<svg viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Buyer Protection', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'PayPal Buyer Protection builds trust and reduces chargebacks.', 'memberhub' ); ?></div>
						</div>
						<div class="mh-feat-card" style="--mh-accent:#f59e0b">
							<div class="mh-feat-icon" style="background:#fffbeb">
								<svg viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
							</div>
							<div class="mh-feat-name"><?php esc_html_e( 'Sandbox Mode', 'memberhub' ); ?></div>
							<div class="mh-feat-desc"><?php esc_html_e( 'Test payments with PayPal sandbox before going live.', 'memberhub' ); ?></div>
						</div>
					</div>
					<?php if ( $is_pro ) : ?>
					<div class="mh-feat-divider"></div>
					<div class="mh-payment-block-footer">
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-settings#payment' ) ); ?>" class="mh-btn-configure">
							<?php esc_html_e( 'Configure PayPal →', 'memberhub' ); ?>
						</a>
					</div>
					<?php endif; ?>
				</div>
			</div>

		</div>
	</div>

	<!-- More Plugins -->
	<div class="mh-pg-section">
		<div class="mh-pg-section-head">
			<h2><?php esc_html_e( 'More Plugins', 'memberhub' ); ?></h2>
			<div class="mh-ln"></div>
		</div>
		<div class="mh-more-block">
			<div class="mh-more-eyebrow"><?php esc_html_e( 'By the same team', 'memberhub' ); ?></div>
			<div class="mh-more-title"><?php esc_html_e( 'More Plugins to Grow Your Store', 'memberhub' ); ?></div>
			<div class="mh-more-sub"><?php esc_html_e( 'Powerful WooCommerce and WordPress solutions built by the same team.', 'memberhub' ); ?></div>
			<div class="mh-plugins-grid">
				<?php foreach ( $more_products as $plugin ) : ?>
				<div class="mh-plugin-card">
					<img class="mh-plugin-img" src="<?php echo esc_url( \Memberhub::assets_url() . 'images/' . $plugin['icon'] ); ?>" alt="<?php echo esc_attr( $plugin['title'] ); ?>">
					<div class="mh-plugin-name"><?php echo esc_html( $plugin['title'] ); ?></div>
					<div class="mh-plugin-desc"><?php echo esc_html( $plugin['desc'] ); ?></div>
					<div class="mh-plugin-btns">
						<?php if ( ! empty( $plugin['url_free'] ) ) : ?>
						<a class="mh-btn-free" href="<?php echo esc_url( $plugin['url_free'] ); ?>" target="_blank"><?php esc_html_e( 'Free', 'memberhub' ); ?></a>
						<?php endif; ?>
						<a class="mh-btn-premium" href="<?php echo esc_url( $plugin['url_pro'] ); ?>" target="_blank"><?php esc_html_e( 'Premium', 'memberhub' ); ?></a>
					</div>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

</div>

<script>
var mhModulesNonce = '<?php echo esc_js( wp_create_nonce( 'mh_modules_nonce' ) ); ?>';
var mhKeyMap = { wp: 'wp_modules', woo: 'woo_modules', stripe: 'stripe_module', paypal: 'paypal_module', courses: 'course_module' };

function mhModuleToggle(id) {
	var block = document.getElementById('mh-' + id + '-block');
	var body  = document.getElementById('mh-' + id + '-body');
	var mtog  = document.getElementById('mh-' + id + '-mtog');
	var lbl   = document.getElementById('mh-' + id + '-lbl');
	if (mtog.classList.contains('saving')) return;

	var isOn     = mtog.classList.contains('on');
	var newValue = isOn ? 'no' : 'yes';

	mtog.classList.toggle('on', !isOn);
	lbl.classList.toggle('on', !isOn);
	lbl.textContent = isOn ? '<?php echo esc_js( __( 'Disabled', 'memberhub' ) ); ?>' : '<?php echo esc_js( __( 'Enabled', 'memberhub' ) ); ?>';
	body.classList.toggle('collapsed', isOn);
	block.classList.toggle('off', isOn);

	mtog.classList.add('saving');

	var fd = new FormData();
	fd.append('action',     'mh_save_module');
	fd.append('nonce',      mhModulesNonce);
	fd.append('module_key', mhKeyMap[id]);
	fd.append('value',      newValue);

	fetch(ajaxurl, { method: 'POST', body: fd })
		.then(function(r){ return r.json(); })
		.then(function(r){
			mtog.classList.remove('saving');
			if (!r.success) {
				mtog.classList.toggle('on', isOn);
				lbl.classList.toggle('on', isOn);
				lbl.textContent = isOn ? '<?php echo esc_js( __( 'Enabled', 'memberhub' ) ); ?>' : '<?php echo esc_js( __( 'Disabled', 'memberhub' ) ); ?>';
				body.classList.toggle('collapsed', !isOn);
				block.classList.toggle('off', !isOn);
			}
		})
		.catch(function(){ mtog.classList.remove('saving'); });
}
</script>
