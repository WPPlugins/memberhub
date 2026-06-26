<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( file_exists( Memberhub::base_dir() . 'input-fields.php' ) ) {
	include_once Memberhub::base_dir() . 'input-fields.php';
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$columns = array(
	'cb'              => '<input name="bulk-delete[]" type="checkbox" />',
	'user_name'       => esc_html__( 'Member', 'memberhub' ),
	'status'          => esc_html__( 'Status', 'memberhub' ),
	'plan_name'       => esc_html__( 'Plan', 'memberhub' ),
	'start_date'      => esc_html__( 'Member Since', 'memberhub' ),
	'end_date'        => esc_html__( 'Expires', 'memberhub' ),
	'new_mail_status' => esc_html__( 'Welcome Email', 'memberhub' ),
);

$lists = array(
	'singular_name' => esc_html__( 'Member', 'memberhub' ),
	'plural_name'   => esc_html__( 'Members', 'memberhub' ),
	'columns'       => $columns,
	'plan_id'       => ! empty( $_GET['plan'] ) ? sanitize_text_field( wp_unslash( $_GET['plan'] ) ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
);
?>
<div class="mh-members-page">

	<div class="mh-members-header">
		<div class="mh-members-header__title-row">
			<h1 class="mh-page-title"><?php esc_html_e( 'Members', 'memberhub' ); ?></h1>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-members&member=new-member' ) ); ?>" class="button button-primary admin-button mh-new-member-btn">
				<?php esc_html_e( '+ New Member', 'memberhub' ); ?>
			</a>
		</div>
		<p class="mh-page-desc"><?php esc_html_e( 'View and manage all your active and inactive members.', 'memberhub' ); ?></p>
	</div>

	<div class="mh-list-wrap">
		<form method="POST">
			<?php
			$table = new \Membership\Core\Modules\Members\Table( $lists );
			$table->preparing_items();
			$table->display();
			?>
		</form>
	</div>

</div>
<script>
jQuery(function($){
	var base = '<?php echo esc_url( admin_url( 'admin.php?page=um-members' ) ); ?>';
	$(document).on('click', '#filter-by-plan', function(e){
		e.preventDefault();
		var plan_id = $('select[name="member_plan_id"]').val();
		window.location.href = plan_id ? base + '&plan=' + encodeURIComponent(plan_id) : base;
	});
});
</script>
