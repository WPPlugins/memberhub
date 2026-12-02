<?php if ( ! defined( 'ABSPATH' ) ) {
	exit;}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="mh-admin-page">

	<div class="mh-admin-header">
		<div class="mh-admin-header__title-row">
			<h1 class="mh-page-title"><?php esc_html_e( 'Subscriptions', 'memberhub' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-plans&plan=new-plan' ) ); ?>" class="button button-primary admin-button mh-admin-action-btn">
				<?php esc_html_e( '+ New Subscription', 'memberhub' ); ?>
			</a>
			<div class="mh-header-actions">
				<?php
				$mh_is_pro      = \Membership\Utils\Helper::is_pro_active();
				$mh_pro_badge   = $mh_is_pro ? '' : '<span class="mh-pro-tag">' . esc_html__( 'Pro', 'memberhub' ) . '</span>';
				$mh_upgrade_url = 'https://wpbens.com/plugin/memberhub';
				$mh_export_url  = wp_nonce_url(
					admin_url( 'admin-post.php?action=' . \Membership\Core\Modules\Plans\Import_Export::EXPORT_ACTION ),
					\Membership\Core\Modules\Plans\Import_Export::EXPORT_ACTION
				);
				?>
				<?php if ( $mh_is_pro ) : ?>
					<button type="button" class="mh-ghost-btn" id="mh-import-toggle" aria-expanded="false" aria-controls="mh-import-panel">
						<span class="dashicons dashicons-upload"></span><?php esc_html_e( 'Import', 'memberhub' ); ?>
					</button>
					<a href="<?php echo esc_url( $mh_export_url ); ?>" class="mh-ghost-btn">
						<span class="dashicons dashicons-download"></span><?php esc_html_e( 'Export', 'memberhub' ); ?>
					</a>
				<?php else : ?>
					<a href="<?php echo esc_url( $mh_upgrade_url ); ?>" target="_blank" rel="noopener" class="mh-ghost-btn is-locked" title="<?php esc_attr_e( 'Upgrade to Pro to import subscriptions', 'memberhub' ); ?>">
						<span class="dashicons dashicons-upload"></span><?php esc_html_e( 'Import', 'memberhub' ); ?><?php echo wp_kses_post( $mh_pro_badge ); ?>
					</a>
					<a href="<?php echo esc_url( $mh_upgrade_url ); ?>" target="_blank" rel="noopener" class="mh-ghost-btn is-locked" title="<?php esc_attr_e( 'Upgrade to Pro to export subscriptions', 'memberhub' ); ?>">
						<span class="dashicons dashicons-download"></span><?php esc_html_e( 'Export', 'memberhub' ); ?><?php echo wp_kses_post( $mh_pro_badge ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<p class="mh-page-desc"><?php esc_html_e( 'View and manage all your membership subscriptions.', 'memberhub' ); ?></p>
		<p class="mh-page-desc">
			<?php
			printf(
				/* translators: %s: link to General Settings page */
				esc_html__( 'To display the Subscription Form on your site, go to %s, generate the shortcode and place it on any page.', 'memberhub' ),
				'<a href="' . esc_url( admin_url( 'admin.php?page=um-settings#settings' ) ) . '">' . esc_html__( 'Settings → General Settings', 'memberhub' ) . '</a>'
			);
			?>
		</p>
	</div>

	<?php \Membership\Core\Modules\Plans\Import_Export::notice(); ?>

	<?php if ( $mh_is_pro ) : ?>
		<form id="mh-import-panel" class="mh-import-panel" method="post" enctype="multipart/form-data"
			action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
			<input type="hidden" name="action" value="<?php echo esc_attr( \Membership\Core\Modules\Plans\Import_Export::IMPORT_ACTION ); ?>">
			<?php wp_nonce_field( \Membership\Core\Modules\Plans\Import_Export::IMPORT_ACTION ); ?>
			<label class="mh-dropzone" for="mh-plans-file">
				<span class="dashicons dashicons-media-code"></span>
				<span class="mh-dropzone__text">
					<strong id="mh-plans-file-name"><?php esc_html_e( 'Choose a JSON file', 'memberhub' ); ?></strong>
					<small><?php esc_html_e( 'Exported from MemberHub. Imported subscriptions are added as new ones.', 'memberhub' ); ?></small>
				</span>
				<input type="file" id="mh-plans-file" name="mh_plans_file" accept=".json,application/json" required>
			</label>
			<button type="submit" class="mh-admin-action-btn"><?php esc_html_e( 'Import', 'memberhub' ); ?></button>
		</form>
		<script>
		( function () {
			var t = document.getElementById( 'mh-import-toggle' ), p = document.getElementById( 'mh-import-panel' ),
				f = document.getElementById( 'mh-plans-file' ), n = document.getElementById( 'mh-plans-file-name' );
			if ( ! t || ! p ) { return; }
			t.addEventListener( 'click', function () {
				p.hidden = ! p.hidden;
				t.setAttribute( 'aria-expanded', String( ! p.hidden ) );
			} );
			f.addEventListener( 'change', function () {
				if ( f.files.length ) { n.textContent = f.files[0].name; p.classList.add( 'has-file' ); }
			} );
		} )();
		</script>
	<?php endif; ?>

	<div class="mh-list-wrap">
		<?php
		$columns = array(
			'cb'             => '<input name="bulk-delete[]" type="checkbox" />',
			'plan_name'      => esc_html__( 'Name', 'memberhub' ),
			'active_members' => esc_html__( 'Active Members', 'memberhub' ),
			'durations'      => esc_html__( 'Duration', 'memberhub' ),
			'price'          => esc_html__( 'Price', 'memberhub' ),
			'expire_date'    => esc_html__( 'Expiry Date', 'memberhub' ),
			'status'         => esc_html__( 'Status', 'memberhub' ),
		);

		$lists = array(
			'singular_name' => esc_html__( 'Plan', 'memberhub' ),
			'plural_name'   => esc_html__( 'Plans', 'memberhub' ),
			'columns'       => $columns,
		);
		?>
		<form method="POST">
			<?php
			$table = new \Membership\Core\Modules\Plans\Table( $lists );
			$table->preparing_items();
			$table->display();
			?>
		</form>
	</div>

</div>
