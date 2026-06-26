<?php if ( ! defined( 'ABSPATH' ) ) {
	exit;}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="mt-2 mb-2 content-header">
	<div class="title mr-1"><?php esc_html_e( 'Subscriptions', 'memberhub' ); ?></div>
	<div class="heading-col">
		<a href="<?php echo esc_url( admin_url() . 'admin.php?page=um-plans&plan=new-plan' ); ?>" target="_self">
			<button class="button button-primary add-new-plan"><?php esc_html_e( 'New Subscription', 'memberhub' ); ?></button>
		</a>
		<i><?php 
		echo '<a href='. esc_url( admin_url() . 'admin.php?page=um-settings#short-codes' ) .'>'
		.esc_html__('Go to Settings','memberhub').'</a>'.' '.
		esc_html__('to Show Subscription Form in Frontend','memberhub')?>
		</i>
	</div>
</div>
<div class="view-plans">
<?php

	/**
	 * Shows Rules
	 */
	$columns = array(
		'cb'             => '<input name="bulk-delete[]" type="checkbox" />',
		'plan_name'      => esc_html__( 'Name', 'memberhub' ),
		'active_members' => esc_html__( 'Active Members', 'memberhub' ),
		'durations'      => esc_html__( 'Durations', 'memberhub' ),
		'price'          => esc_html__( 'Price', 'memberhub' ),
		'status'         => esc_html__( 'Status', 'memberhub' ),
		'actions'        => esc_html__( 'Actions', 'memberhub' ),
	);

	$lists = array(
		'singular_name' => esc_html__( 'Subscriptions', 'memberhub' ),
		'plural_name'   => esc_html__( 'Subscriptions', 'memberhub' ),
		'columns'       => $columns,
	);

	?>
	<div class="report-list">
		<form method="POST">
			<?php
				$table = new \Membership\Core\Modules\Plans\Table( $lists );
				$table->preparing_items();
				$table->display();
			?>
		</form>
	</div>
</div>
