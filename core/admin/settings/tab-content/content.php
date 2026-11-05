<?php if ( ! defined( 'ABSPATH' ) ) {
	exit; }

if ( file_exists( Memberhub::core_dir() . 'admin/settings/tab-content/parts/contents/settings.php' ) ) {
	include_once Memberhub::core_dir() . 'admin/settings/tab-content/parts/contents/settings.php';
}
