<?php

	defined( 'ABSPATH' ) || die();

	use Membership\Core\Models\Plans as PlansModel;

	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

	if ( file_exists( \Memberhub::base_dir() . 'input-fields.php' ) ) {
		include_once \Memberhub::base_dir() . 'input-fields.php';
	}

	$settings = \Membership\Utils\Helper::get_settings();
	extract( $settings );

	$plans     = PlansModel::get_all_plans( -1, false );
	$plan_desc = '';
	if ( count( $plans ) == 0 ) {
		$plan_desc = esc_html__( 'Create New plan from ' , 'memberhub' ) .
		'<a href="' . esc_url( admin_url() . '?page=um-plans' ) . '"
			target="_blank" >' . esc_html__( 'Plans', 'memberhub' ) . '</a>';
	}

	$tabs = array(
		'settings' => esc_html__( 'General Settings', 'memberhub' ),
	);

	$_modules = \Membership\Utils\Helper::get_modules();
	if ( class_exists( 'MemberhubPro' ) && ( $_modules['wp_modules'] ?? 'yes' ) === 'yes' ) {
		$tabs['content'] = esc_html__( 'Content Settings', 'memberhub' );
	}
	if ( ( $_modules['woo_modules'] ?? 'yes' ) === 'yes' ) {
		$tabs['product-membership'] = esc_html__( 'WooCommerce Membership', 'memberhub' );
	}

	$tabs['email'] = esc_html__( 'Email', 'memberhub' );
	if ( class_exists( 'MemberhubPro' ) ) {
		$tabs['payment'] = esc_html__( 'Payment', 'memberhub' );
	}

	$tab_content = array_keys( $tabs );
	$tab_icons   = array(
		'settings'           => '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/></svg>',
		'content'            => '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
		'product-membership' => '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>',
		'email'              => '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 6-10 7L2 6"/></svg>',
		'payment'            => '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
	);
	?>
	<div class="settings_message d-none"></div>
	<form id="membership-settings" class="membership-settings-form">
		<div class="content-header title-wrap">
			<div class="title"><?php esc_html_e( 'Settings', 'memberhub' ); ?></div>
		</div>
		<div class="content-wrapper">
			<div class="settings_tab">
				<ul class="settings_tab_pan">
					<?php foreach ( $tabs as $key => $value ) { ?>
						<li data-item="<?php echo esc_attr( $key ); ?>">
							<?php echo $tab_icons[ $key ] ?? ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<span><?php echo esc_html( $value ); ?></span>
						</li>
					<?php } ?>
				</ul>
				<div class="tab-content">
					<?php
					foreach ( $tab_content as $key => $value ) {
						$active = $value == 'settings' ? 'active tab-wrapper' : 'tab-wrapper';
						?>
					<div id="<?php echo esc_attr( $value ); ?>" class="<?php echo esc_attr( $active ); ?>">
						<?php
						if ( file_exists( \Memberhub::core_dir() . 'admin/settings/tab-content/' . $value . '.php' ) ) {
							include_once \Memberhub::core_dir() . 'admin/settings/tab-content/' . $value . '.php';
						}
						?>
					</div>
					<?php } ?>
				</div>	
			</div>
			<input type="hidden" id="" name="membership_settings" value="membership_settings"/>
			<div class="mh-set-savebar">
				<span class="mh-set-savebar-hint"><?php esc_html_e( 'Changes apply to all settings tabs.', 'memberhub' ); ?></span>
				<button type="submit" class="button button-primary admin-button"><?php esc_html_e( 'Save Changes', 'memberhub' ); ?></button>
			</div>
		</div>
	</form>
