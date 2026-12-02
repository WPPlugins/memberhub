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
		$actions       = array();

		// View opens the plan's details page, served by
		// ShortCodes::maybe_render_plan_permalink(): /{slug}/ when the plan
		// has a slug, otherwise /?mh_plan={ID}.
		$plan_view_url = \Membership\Core\Models\Plans::permalink( $item['ID'], $item['plan_slug'] ?? '' );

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

	/**
	 * Category chosen in the filter ('' = all, '__none' = no category).
	 *
	 * @return string
	 */
	private function current_category() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only list filter.
		return isset( $_REQUEST['plan_cat'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['plan_cat'] ) ) : '';
	}

	public function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$categories = (array) get_option( 'mh_plan_categories', array() );
		$current    = $this->current_category();
		?>
			<div class="alignleft actions">
				<label for="mh-filter-plan-cat" class="screen-reader-text"><?php esc_html_e( 'Filter by category', 'memberhub' ); ?></label>
				<select name="plan_cat" id="mh-filter-plan-cat">
					<option value=""><?php esc_html_e( 'All categories', 'memberhub' ); ?></option>
					<?php
					foreach ( $categories as $cat ) {
						$cat_id   = is_array( $cat ) && isset( $cat['id'] ) ? (string) $cat['id'] : '';
						$cat_name = is_array( $cat ) && isset( $cat['name'] ) ? (string) $cat['name'] : $cat_id;
						if ( '' === $cat_id ) {
							continue;
						}
						?>
						<option value="<?php echo esc_attr( $cat_id ); ?>" <?php selected( $current, $cat_id ); ?>><?php echo esc_html( $cat_name ); ?></option>
						<?php
					}
					?>
					<option value="__none" <?php selected( $current, '__none' ); ?>><?php esc_html_e( 'Uncategorized', 'memberhub' ); ?></option>
				</select>
				<?php submit_button( esc_html__( 'Filter', 'memberhub' ), '', 'filter-by-category', false ); ?>
			</div>
		<?php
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
		$category = $this->current_category();
		if ( '__none' === $category ) {
			$meta_data = array(
				'relation' => 'OR',
				array( 'key' => 'plan_category', 'compare' => 'NOT EXISTS' ),
				array( 'key' => 'plan_category', 'value' => '', 'compare' => '=' ),
			);
		} elseif ( '' !== $category ) {
			$meta_data = array(
				array(
					'key'     => 'plan_category',
					'value'   => $category,
					'compare' => '=',
				),
			);
		}
		// The list form posts, so keep the filter in the pagination / sort links.
		if ( '' !== $category && isset( $_SERVER['REQUEST_URI'] ) ) {
			$_SERVER['REQUEST_URI'] = add_query_arg( 'plan_cat', rawurlencode( $category ), wp_unslash( $_SERVER['REQUEST_URI'] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		}

		$get_data = PlansModel::get_all_plans( $args['limit'], true, false, $meta_data );
		$this->set_pagination_args(
			array(
				'total_items' => count( (array) PlansModel::get_all_plans( -1, false, false, $meta_data ) ),
				'per_page'    => $per_page,
			)
		);

		$this->items = $get_data;
	}
}
