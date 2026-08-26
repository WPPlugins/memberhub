<?php

namespace Membership\Core\Modules\Plans;

defined( 'ABSPATH' ) || exit;

use Membership\Core\Models\Plans as PlansModel;
use Membership\Utils\Helper;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}


class Table extends \WP_List_Table {

	public $singular_name;
	public $plural_name;
	public $id      = '';
	public $columns = array();

	/**
	 * Show list
	 */
	function __construct( $all_data_of_table ) {

		$this->singular_name = $all_data_of_table['singular_name'];
		$this->plural_name   = $all_data_of_table['plural_name'];
		$this->columns       = $all_data_of_table['columns'];

		parent::__construct(
			array(
				'singular' => $this->singular_name,
				'plural'   => $this->plural_name,
				'ajax'     => true,
			)
		);
	}

	protected function column_plan_name( $item ) {
		$_wpnonce      = esc_attr( wp_create_nonce( 'delete-plan-nonce' ) );
		$plans_page_id = Helper::get_settings()['membership_page'];
		$plans_page_url = $plans_page_id ? get_permalink( $plans_page_id ) : '';
		$actions       = array();

		$plan_anchor = ! empty( $item['plan_slug'] ) ? $item['plan_slug'] : $item['ID'];

		// A plan with a Subscription Slug gets its own clean permalink
		// (home_url/{slug}) served by ShortCodes::maybe_render_plan_permalink();
		// without a slug there's nothing to route on, so fall back to the
		// hash-anchor jump on the listing page.
		$plan_view_url = ! empty( $item['plan_slug'] )
			? home_url( '/' . $item['plan_slug'] . '/' )
			: ( ! empty( $plans_page_url ) ? trailingslashit( $plans_page_url ) . '#mhp-plan-' . $plan_anchor : '' );

		if ( ! empty( $plan_view_url ) ) {
			$actions['view_page'] = sprintf(
				'<a href="%s" target="_blank" aria-label="%s">%s</a>',
				esc_url( $plan_view_url ),
				__( 'View', 'memberhub' ),
				__( 'View', 'memberhub' )
			);
		}

		$actions += array(
			'delete' => sprintf(
				'<a href="?page=%s&action=%s&id=%s&_wpnonce=%s" aria-label="%s" role="button">%s</a>',
				'um-plans',
				'delete',
				$item['ID'],
				$_wpnonce,
				__( 'Delete', 'memberhub' ),
				__( 'Delete', 'memberhub' )
			),
			'edit'   => sprintf(
				'<a href="?page=%s&plan=%s&plan_id=%s" aria-label="%s" role="button">%s</a>',
				'um-plans',
				'update_plan',
				$item['ID'],
				__( 'Edit', 'memberhub' ),
				__( 'Edit', 'memberhub' )
			),
			'view'   => sprintf(
				'<a href="%s" aria-label="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=um-members&plan=' . absint( $item['ID'] ) ) ),
				__( 'View Members', 'memberhub' ),
				esc_html__( 'View Members', 'memberhub' )
			),
		);

		return $item['plan_name'] . $this->row_actions( $actions );
	}

	
	protected function column_durations( $item ) {
		if ( ! empty( $item['multilevel_enabled'] ) && $item['multilevel_enabled'] === 'yes' ) {
			$packages = ! empty( $item['plan_packages'] ) ? json_decode( $item['plan_packages'], true ) : array();
			$count    = is_array( $packages ) ? count( $packages ) : 0;
			return '<span style="color:#1d4ed8;font-weight:600;">Multi-level</span>'
				. ( $count ? ' &bull; ' . $count . ' package' . ( $count !== 1 ? 's' : '' ) : '' );
		}
		return ! empty( $item['durations'] ) ? esc_html( $item['durations'] ) : '&mdash;';
	}

	protected function column_price( $item ) {
		if ( ! empty( $item['multilevel_enabled'] ) && $item['multilevel_enabled'] === 'yes' ) {
			$packages = ! empty( $item['plan_packages'] ) ? json_decode( $item['plan_packages'], true ) : array();
			if ( ! empty( $packages ) && is_array( $packages ) ) {
				$lines = array();
				foreach ( $packages as $pkg ) {
					$name  = ! empty( $pkg['name'] ) ? esc_html( $pkg['name'] ) : '&mdash;';
					$price = isset( $pkg['price'] ) && $pkg['price'] !== '' ? esc_html( Helper::currency_symbol() . $pkg['price'] ) : '&mdash;';
					$lines[] = '<span>' . $name . ': <strong>' . $price . '</strong></span>';
				}
				return implode( '<br>', $lines );
			}
			return '&mdash;';
		}
		return Helper::level_price( $item );
	}

	protected function column_expire_date( $item ) {
		return ! empty( $item['expire_date'] ) ? esc_html( $item['expire_date'] ) : '&mdash;';
	}

	/**
	 * Get column header function
	 */
	public function get_columns() {
		return $this->columns;
	}

	/**
	 * Render the bulk edit checkbox
	 *
	 * @param array $item
	 *
	 * @return string
	 */
	function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="bulk-delete-plans[]" value="%1$s" />',
			$item['ID']
		);
	}

	public function extra_tablenav( $which ) {
		if ( ! Helper::is_pro_active() ) {
			return;
		}
		$modules = Helper::membership_modules();
		$submit  = array( 'id' => 'filter-by-modules' );

		?>
			<div class="alignleft actions bulkactions">
				<input type="hidden" name="modules_type" class="modules_type" value=""/>
				<select name="filter_modules_type" class="filter_modules_type">
					<?php
					if ( count( $modules ) > 0 ) {
						$modules_type = ! empty( $_POST['modules_type'] ) ? sanitize_text_field( wp_unslash( $_POST['modules_type'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
						?>
							<option value=""><?php esc_html_e( 'Select Modules Type', 'memberhub' ); ?></option>
						<?php
						foreach ( $modules as $key => $value ) {
							$selected = $modules_type == $key ? 'selected' : '';
							?>
								<option  <?php echo esc_attr( $selected ); ?> value="<?php echo esc_html( $key ); ?>"><?php echo esc_html( $value ); ?></option>
							<?php
						}
					} else {
						?>
							<option value=""><?php esc_html_e( 'No modules found', 'memberhub' ); ?></option>
							<?php
					}

					?>
				</select>
			</div>
		<?php
		submit_button( esc_html__( 'Filter By Modules', 'memberhub' ) . Helper::pro_text(), '', 'filter-by-modules', false);
		submit_button( esc_html__( 'Export CSV', 'memberhub' ) , '', 'export-plans', false, array( 'id' => 'export-plans' ) );
	}

	/**
	 * Delete data
	 */
	public function process_bulk_action() {
		$action = $this->current_action();

		if ( 'delete' === $action &&
		isset( $_GET['_wpnonce'] ) && ! empty( $_GET['_wpnonce'] ) ) {
			$nonce = filter_input( INPUT_GET, '_wpnonce', FILTER_SANITIZE_SPECIAL_CHARS );
			if ( ! wp_verify_nonce( $nonce, 'delete-plan-nonce' ) ) {
				wp_die(  esc_html__( 'Security check failed!', 'memberhub' ) );
			}
			$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_delete_post( $id, true );
		}

		if ( 'trash' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$delete_ids = isset( $_POST['bulk-delete-plans'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['bulk-delete-plans'] ) ) : array();
			foreach ( $delete_ids as $did ) {
				wp_delete_post( $did, true );
			}

			wp_safe_redirect( esc_url_raw( add_query_arg( array( 'delete' => 'plan-delete' ) ) ) );

			exit;
		}
	}

	/**
	 * Get Bulk options
	 */
	public function get_bulk_actions() {
		$actions          = array();
		$actions['trash'] = esc_html__( 'Move to Trash', 'memberhub' );

		return $actions;
	}

	/**
	 * Sortable column function
	 */
	public function get_sortable_columns() {
		unset( $this->columns['cb'] );

		return $this->columns;
	}

	/**
	 * Display all row function
	 */
	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case $column_name:
				return $item[ $column_name ];
			default:
				isset( $item[ $column_name ] ) ? $item[ $column_name ] : '';
				break;
		}
	}


	/**
	 * Main query and show function
	 */
	public function preparing_items() {
		$per_page              = 20;
		$column                = $this->get_columns();
		$hidden                = array();
		$meta_data             = array();
		$sortable              = $this->get_sortable_columns();
		$this->_column_headers = array( $column, $hidden, $sortable );
		$current_page          = $this->get_pagenum();
		$offset                = ( $current_page - 1 ) * $per_page;
		$this->process_bulk_action();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( isset( $_REQUEST['orderby'] ) && isset( $_REQUEST['order'] ) ) {
			$args['orderby'] = sanitize_key( $_REQUEST['orderby'] );
			$args['order']   = sanitize_key( $_REQUEST['order'] );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		$args['limit']  = $per_page;
		$args['offset'] = $offset;
		if ( ! empty( $_POST['modules_type'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$meta_data = array(
				array(
					'key'     => 'level_type',
					'value'   => sanitize_text_field( wp_unslash( $_POST['modules_type'] ) ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
					'compare' => '=',
				),
			);
		}

		$get_data = PlansModel::get_all_plans( $args['limit'], true, false, $meta_data );
		if ( ! empty( $_POST['export-plans'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$export = new \Membership\Core\Modules\Plans\Exporter();
			$export->export( $get_data, 'csv' );
		}
		$this->set_pagination_args(
			array(
				'total_items' => count( (array) PlansModel::get_all_plans( -1, false, false, $meta_data ) ),
				'per_page'    => $per_page,
			)
		);

		$this->items = $get_data;
	}
}
