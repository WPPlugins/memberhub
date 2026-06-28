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
	if ( class_exists( 'MemberhubPro' ) && ( $_modules['woo_modules'] ?? 'yes' ) === 'yes' ) {
		$tabs['product-membership'] = esc_html__( 'WooCommerce Membership', 'memberhub' );
	}
	if ( class_exists( 'MemberhubPro' ) && ( $_modules['wp_modules'] ?? 'yes' ) === 'yes' ) {
		$tabs['content'] = esc_html__( 'Content Settings', 'memberhub' );
	}
	
	$tabs['email'] = esc_html__( 'Email', 'memberhub' );
	if ( class_exists( 'MemberhubPro' ) ) {
		$tabs['payment'] = esc_html__( 'Payment', 'memberhub' );
	}

	$tab_content = array_keys( $tabs );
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
							<?php echo esc_html( $value ); ?></li>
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
			<button type="submit" class="button button-primary admin-button"><?php esc_html_e( 'Save Changes', 'memberhub' ); ?></button>
		</div>
	</form>