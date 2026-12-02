<?php

/**
 * Menu class
 */
namespace Membership\Core\Admin;

defined( 'ABSPATH' ) || die();

use Membership\Utils\Singleton;

/**
 * Class Menu
 */
class Menus {

	use Singleton;

	private $capability  = 'manage_options';
	private $parent_slug = 'ultimate-membership';
	/**
	 * Initialize
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'query_vars', array( $this, 'add_query_var' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_menu', array( $this, 'move_last_menu_items' ), 999 );
		add_action( 'init', array( $this, 'redirect_onboard' ) );
	}

	/**
	 * Redirect to onboard
	 *
	 * @return void
	 */
	public function redirect_onboard() {
		$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $current_page == 'um-onboard' ) {
			if ( file_exists( \Memberhub::libs_url() . 'onboard/views/onboard.php' ) ) {
				require_once \Memberhub::libs_url() . 'onboard/views/onboard.php';
			}
		}
	}	

	/**
	 * Add query param
	 *
	 * @param [type] $vars
	 * @return array
	 */
	public function add_query_var( $vars ) {
		$vars[] = 'page';
		$vars[] = 'plan';

		return $vars;
	}

	/**
	 * Register admin menu
	 *
	 * @return void
	 */
	public function register_admin_menu() {
		/**
		 * Capability needed to see the MemberHub admin screens. Defaults to
		 * administrators only, so members (subscriber/customer) never see them.
		 */
		$this->capability = (string) apply_filters( 'memberhub_admin_capability', 'manage_options' );
		$capability       = $this->capability;

		// Add main page
		if ( empty( $GLOBALS['admin_page_hooks'][ $this->parent_slug ] ) ) {
			$logo = file_get_contents(  \Memberhub::assets_url() . 'images/logo.svg' );

			add_menu_page(
				esc_html__( 'MemberHub', 'memberhub' ),
				esc_html__( 'MemberHub', 'memberhub' ),
				$capability,
				$this->parent_slug,
				array( $this, 'modules_pages' ),
				'data:image/svg+xml;base64,' . base64_encode($logo),
				10
			);
		}

		// Add submenu pages
		if ( count( $this->sub_menu_pages() ) > 0 ) {
			foreach ( $this->sub_menu_pages() as $key => $value ) {
				add_submenu_page(
					$value['parent_slug'],
					$value['page_title'],
					$value['menu_title'],
					$value['capability'],
					$value['menu_slug'],
					$value['cb_function'],
					$value['position']
				);
			}
		}

		if ( ! empty( $GLOBALS['admin_page_hooks'][ $this->parent_slug ] ) ) {
			unset( $GLOBALS['submenu']['ultimate-membership'][0] );
		}
	}

	/**
	 * Final MemberHub menu order: Drip / Content Release (Pro) after Subscriptions,
	 * and Modules + License (Pro) at the bottom, after anything added later (e.g. Courses).
	 *
	 * @return void
	 */
	public function move_last_menu_items() {
		global $submenu;
		if ( empty( $submenu[ $this->parent_slug ] ) ) {
			return;
		}
		$last_slugs = array( 'um-modules', 'um-license', 'https://wpbens.com/plugin/memberhub' );
		$keep       = array();
		$last       = array();
		foreach ( $submenu[ $this->parent_slug ] as $item ) {
			$pos = array_search( $item[2] ?? '', $last_slugs, true );
			if ( false === $pos ) {
				$keep[] = $item;
			} else {
				$last[ $pos ] = $item;
			}
		}
		ksort( $last );

		// Drip / Content Release (Pro) goes right after Subscriptions.
		$drip = null;
		foreach ( $keep as $i => $item ) {
			if ( 'um-drip-content' === ( $item[2] ?? '' ) ) {
				$drip = $item;
				unset( $keep[ $i ] );
				break;
			}
		}
		if ( $drip ) {
			$keep  = array_values( $keep );
			$after = array_search( 'um-plans', array_column( $keep, 2 ), true );
			array_splice( $keep, false === $after ? count( $keep ) : $after + 1, 0, array( $drip ) );
		}

		$submenu[ $this->parent_slug ] = array_merge( $keep, array_values( $last ) ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	/**
	 * Create menu page
	 *
	 * @param [type] $cb_function
	 */
	public function sub_menu_pages() {
		$sub_pages = array(
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Overview', 'memberhub' ),
				'menu_title'  => esc_html__( 'Overview', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-overview',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Settings', 'memberhub' ),
				'menu_title'  => esc_html__( 'Settings', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-settings',
				'cb_function' => array( $this, 'settings_view' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Categories', 'memberhub' ),
				'menu_title'  => esc_html__( 'Categories', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-plan-categories',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Access Rules', 'memberhub' ),
				'menu_title'  => esc_html__( 'Access Rules', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-access-rules',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Subscriptions', 'memberhub' ),
				'menu_title'  => esc_html__( 'Subscriptions', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-plans',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Members', 'memberhub' ),
				'menu_title'  => esc_html__( 'Members', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-members',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Member Emails', 'memberhub' ),
				'menu_title'  => esc_html__( 'Member Emails', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-member-emails',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Sales Report', 'memberhub' ),
				'menu_title'  => esc_html__( 'Sales Report', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-sales-report',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
			array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => esc_html__( 'Modules', 'memberhub' ),
				'menu_title'  => esc_html__( 'Modules', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'um-modules',
				'cb_function' => array( $this, 'modules_pages' ),
				'position'    => null, // Listed in order; WordPress appends each one.
			),
		);


		if ( ! class_exists( 'MemberhubPro' ) ) {
			$premium_link = array(
				'parent_slug' => $this->parent_slug,
				'page_title'  => '',
				'menu_title'  => esc_html__( 'Upgrade To Premium', 'memberhub' ),
				'capability'  => $this->capability,
				'menu_slug'   => 'https://wpbens.com/plugin/memberhub',
				'cb_function' => null,
				'position'    => null,
			);

			array_push( $sub_pages, $premium_link );
		}

		return $sub_pages;
	}

	/**
	 * Modules pages view
	 */
	public function modules_pages() {
		$url_part     = '';
		$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'um-settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$plan         = isset( $_GET['plan'] ) ? sanitize_text_field( wp_unslash( $_GET['plan'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( $current_page !== 'um-onboard' && 
		file_exists( \Memberhub::core_dir() . 'admin/header.php' ) ) {
			require_once \Memberhub::core_dir() . 'admin/header.php';
		}
		?>
		<div class="wrap">
			<?php
				if ( $current_page == 'um-onboard' && 
				file_exists( \Memberhub::libs_dir() . 'onboard/views/onboard.php' ) ) {
					include_once \Memberhub::libs_dir() . 'onboard/views/onboard.php';
				}
				else{
					switch ( $current_page ) {
						case 'ultimate-membership':
						case 'um-overview':
							$url_part = 'reports/reports.php';
							break;
						case 'um-member-emails':
							$url_part = 'members/views/member-emails.php';
							break;
						case 'um-sales-report':
							$url_part = 'reports/sales-report.php';
							break;
						case 'um-modules':
							$url_part = 'modules.php';
							break;
						case 'um-members':
							$member = isset( $_GET['member'] ) ? sanitize_text_field( wp_unslash( $_GET['member'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
							if ( $member == 'new-member' || $member == 'update_member' ) {
								$url_part = 'members/views/add-member.php';
							} else {
								$url_part = 'members/views/members.php';
							}
							break;
						case 'um-plans':
							$plan = isset( $_GET['plan'] ) ? sanitize_text_field( wp_unslash( $_GET['plan'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
							if ( $plan == 'new-plan' || $plan == 'update_plan' ) {
								$url_part = 'plans/add-plan.php';
							} else {
								$url_part = 'plans/plans.php';
							}
							break;
						case 'um-plan-categories':
							$url_part = 'plans/categories.php';
							break;
						case 'um-access-rules':
							$url_part = 'plans/access-rules.php';
							break;
						default:
							break;
					}
					if ( file_exists( \Memberhub::modules_dir() . $url_part ) ) {
						include_once \Memberhub::modules_dir() . $url_part;
					}
				}
			?>
		</div>
		<?php
	}

	/**
	 * Admin view
	 */
	public function settings_view() {
		if ( file_exists( \Memberhub::core_dir() . 'admin/header.php' ) ) {
			require_once \Memberhub::core_dir() . 'admin/header.php';
		}
		?>
		<div class="wrap">
			<?php
			if ( file_exists( \Memberhub::core_dir() . 'admin/settings.php' ) ) {
				include_once \Memberhub::core_dir() . 'admin/settings.php';
			}
			?>
		</div>
		<?php
	}

}

