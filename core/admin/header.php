<?php
	defined( 'ABSPATH' ) || die();
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
<header class="menu">
	<a href="<?php echo esc_url( 'https://wpbens.com/plugin/memberhub' ); ?>" target="_blank">
		<div class="logo">
			<img src = "<?php echo esc_url( Memberhub::assets_url() . 'images/membership-icon.svg' ); ?>"
				alt="membership" 
				width="45px"
			/>
			<span class='version'><?php echo esc_html( 'v ' . Memberhub::get_version() ); ?></span>
		</div>
	</a>
	<?php
		$menus = array(
			array(
				'name'   => esc_html__( 'Settings', 'memberhub' ),
				'url'    => admin_url() . 'admin.php?page=um-settings',
				'slug'   => 'um-settings',
				'target' => '_self',
			),
			array(
				'name'    => esc_html__( 'Subscriptions', 'memberhub' ),
				'url'     => admin_url() . 'admin.php?page=um-plans',
				'slug'    => 'um-plans',
				'target'  => '_self',
				'related' => array( 'um-plan-categories', 'um-access-rules' ),
			),
			array(
				'name'   => esc_html__( 'Members', 'memberhub' ),
				'url'    => admin_url() . 'admin.php?page=um-members',
				'slug'   => 'um-members',
				'target' => '_blank',
			),
			array(
				'name'   => esc_html__( 'Reports', 'memberhub' ),
				'url'    => admin_url() . 'admin.php?page=um-overview',
				'slug'   => 'um-overview',
				'target' => '_blank',
			),
			array(
				'name'   => esc_html__( 'Support', 'memberhub' ),
				'url'    => 'https://wpbens.com/support/',
				'target' => '_blank',
			),
			array(
				'name'   => esc_html__( 'Feature Request', 'memberhub' ),
				'url'    => 'https://app.loopedin.io/ultimate-membership#/roadmap',
				'target' => '_blank',
			),

		);

		if ( ! class_exists( 'MemberhubPro' ) ) {
			$menus[] = array(
				'name'   => esc_html__( 'Upgrade to Pro', 'memberhub' ),
				'url'    => 'https://wpbens.com/plugin/memberhub/',
				'target' => '_blank',
			);
		}
		?>
	<div class="navigation">
		<?php
			$current_page = ! empty( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		foreach ( $menus as $key => $value ) {
			$related = $value['related'] ?? array();
			$active  = ( ! empty( $value['slug'] ) && ( $value['slug'] == $current_page || in_array( $current_page, $related, true ) ) ) ? 'active' : '';
			$class  = $value === end( $menus ) ? 'upgrade_pro' : '';
			?>
				<li>
					<a class="<?php echo esc_attr( $class ) . ' ' . esc_attr( $active ); ?>" href="<?php echo esc_url( $value['url'] ); ?>"
						target="<?php echo esc_attr( $value['target'] ); ?>">
					<?php echo esc_html( $value['name'] ); ?>
					</a>
				</li>
				<?php
		}
		?>
	</div>
</header>