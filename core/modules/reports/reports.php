<?php

	defined( 'ABSPATH' ) || exit;

	use Membership\Core\Models\Reports;

	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	$summary = Reports::membership_summary();
	extract( $summary );

if ( file_exists( Memberhub::modules_dir() . 'reports/parts/summary.php' ) ) {
	include_once Memberhub::modules_dir() . 'reports/parts/summary.php';
}

if ( file_exists( Memberhub::modules_dir() . 'reports/parts/tables.php' ) ) {
	include_once Memberhub::modules_dir() . 'reports/parts/tables.php';
}

if ( file_exists( Memberhub::modules_dir() . 'reports/parts/visual-report.php' ) ) {
	include_once Memberhub::modules_dir() . 'reports/parts/visual-report.php';
}
