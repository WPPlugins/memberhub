<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( file_exists( Memberhub::base_dir() . 'input-fields.php' ) ) {
	include_once Memberhub::base_dir() . 'input-fields.php';
}
?>
<div class="mt-2 mb-2 content-header">
	<div class="title mr-1"><?php esc_html_e( 'Members', 'memberhub' ); ?></div>
	<a href="<?php echo esc_url( admin_url() . 'admin.php?page=um-members&member=new-member' ); ?>" target="_self">
		<button class="button button-primary add-new-member"><?php esc_html_e( 'New Member', 'memberhub' ); ?></button>
	</a>
</div>
<div class="view-plans">
<?php

	/**
	 * Shows Rules
	 */
	$columns = array(
		'cb'              => '<input name="bulk-delete[]" type="checkbox" />',
		'user_name'       => esc_html__( 'User', 'memberhub' ),
		'status'          => esc_html__( 'Membership Status', 'memberhub' ),
		'plan_name'       => esc_html__( 'Subscription', 'memberhub' ),
		'next_payment'    => esc_html__( 'Next Payment Date', 'memberhub' ),
		'order_info'      => esc_html__( 'Order Information', 'memberhub' ),
		'start_date'      => esc_html__( 'Start Date', 'memberhub' ),
		'end_date'        => esc_html__( 'End Date', 'memberhub' ),
		'new_mail_status' => esc_html__( 'New Member Mail', 'memberhub' ),
	);

	$lists = array(
		'singular_name' => esc_html__( 'All Member', 'memberhub' ),
		'plural_name'   => esc_html__( 'All Members', 'memberhub' ),
		'columns'       => $columns,
		'plan_id'       => ! empty( $_GET['plan'] ) ? $_GET['plan'] : '',
	);

	?>
	<div class="report-list">
		<form method="POST">
			<?php
				$table = new \Membership\Core\Modules\Members\Table( $lists );
				$table->preparing_items();
				$table->display();
			?>
		</form>
	</div>
</div>
