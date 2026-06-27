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
		</div>
		<p class="mh-page-desc"><?php esc_html_e( 'View and manage all your membership subscriptions.', 'memberhub' ); ?></p>
	</div>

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
			'actions'        => esc_html__( 'Actions', 'memberhub' ),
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
