<?php if ( ! defined( 'ABSPATH' ) ) {
	exit; } ?>

<div class="mh-section-header mb-2">
	<h1 class="font_bold"><?php echo esc_html__( 'WordPress Membership Settings', 'memberhub' ); ?></h1>
	<p class="block-desc"><?php echo esc_html__( 'Set WordPress Membership settings to restrict contents.', 'memberhub' ); ?></p>
</div>

<?php
if ( file_exists( Memberhub::core_dir() . 'admin/settings/tab-content/parts/contents/settings.php' ) ) {
	include_once Memberhub::core_dir() . 'admin/settings/tab-content/parts/contents/settings.php';
}
