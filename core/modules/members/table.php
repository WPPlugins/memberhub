<?php

namespace Membership\Core\Modules\Members;

defined( 'ABSPATH' ) || exit;

use Membership\Core\Models\Members as MembersModel;
use Membership\Core\Models\Plans as PlansModel;
use Membership\Utils\Helper;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Table extends \WP_List_Table {

	public $singular_name;
	public $plural_name;
	public $id      = '';
	public $plan_id = '';
	public $columns = array();

	/**
	 * Show list
	 */
	function __construct( $all_data_of_table ) {

		$this->singular_name = $all_data_of_table['singular_name'];
		$this->plural_name   = $all_data_of_table['plural_name'];
		$this->columns       = $all_data_of_table['columns'];
		$this->plan_id       = $all_data_of_table['plan_id'];

		parent::__construct(
			array(
				'singular' => $this->singular_name,
				'plural'   => $this->plural_name,
				'ajax'     => true,
			)
		);
	}

	protected function column_user_name( $item ) {
		$user_name = ! empty( $item['user_name'] ) ? $item['user_name'] : '?';
		$words     = explode( ' ', trim( $user_name ) );
		$initials  = strtoupper( substr( $words[0], 0, 1 ) );
		if ( count( $words ) > 1 ) {
			$initials .= strtoupper( substr( end( $words ), 0, 1 ) );
		}
		$edit_url = admin_url( 'admin.php?page=um-members&member=update_member&id=' . $item['ID'] );

		$html  = '<div class="mh-member-row-user">';
		$html .= '<div class="mh-member-row-avatar">' . esc_html( $initials ) . '</div>';
		$html .= '<div class="mh-member-row-info">';
		$html .= '<a href="' . esc_url( $edit_url ) . '" class="mh-member-row-name">' . esc_html( $user_name ) . '</a>';
		if ( ! empty( $item['user_email'] ) ) {
			$html .= '<span class="mh-member-row-email">' . esc_html( $item['user_email'] ) . '</span>';
		}
		$html .= '</div></div>';

		$_wpnonce = esc_attr( wp_create_nonce( 'delete-member-nonce' ) );
		$actions  = array(
			'edit'      => sprintf(
				'<a href="?page=%s&member=%s&id=%s" aria-label="%s">%s</a>',
				'um-members',
				'update_member',
				$item['ID'],
				__( 'Edit Member', 'memberhub' ),
				__( 'Edit', 'memberhub' )
			),
			'edit_user' => sprintf(
				'<a href="user-edit.php?user_id=%s" target="_blank" aria-label="%s">%s</a>',
				$item['member_user'],
				__( 'Edit WP User', 'memberhub' ),
				__( 'WP User', 'memberhub' )
			),
			'delete'    => sprintf(
				'<a href="?page=%s&action=%s&id=%s&_wpnonce=%s" aria-label="%s" class="mh-row-delete">%s</a>',
				'um-members',
				'delete',
				$item['ID'],
				$_wpnonce,
				__( 'Delete', 'memberhub' ),
				__( 'Delete', 'memberhub' )
			),
		);

		return $html . $this->row_actions( $actions );
	}

	/**
	 * Row actions are rendered inside column_user_name() via row_actions(),
	 * which already outputs the mobile "toggle-row" button. Returning an
	 * empty string here stops WP core adding a second, duplicate toggle.
	 *
	 * @param array  $item        Row item.
	 * @param string $column_name Column name.
	 * @param string $primary     Primary column name.
	 * @return string
	 */
	protected function handle_row_actions( $item, $column_name, $primary ) {
		return '';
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
	public function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="bulk-delete-members[]" value="%1$s" />', intval( $item['ID'] ) );
	}

	/**
	 * Delete data
	 */
	public function process_bulk_action() {
		$action = $this->current_action();

		if ( 'delete' === $action &&
		isset( $_GET['_wpnonce'] ) && ! empty( $_GET['_wpnonce'] ) ) {
			$nonce = filter_input( INPUT_GET, '_wpnonce', FILTER_SANITIZE_SPECIAL_CHARS );
			if ( ! wp_verify_nonce( $nonce, 'delete-member-nonce' ) ) {
				wp_die( esc_html__( 'Security check failed!', 'memberhub' ) );
			}
			$id = isset( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotValidated
			wp_delete_post( $id, true );
		}

		if ( isset( $_POST['filter-by-plan'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$plan_id = isset( $_POST['member_plan_id'] ) ? absint( wp_unslash( $_POST['member_plan_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$redirect = admin_url( 'admin.php?page=um-members' );
			if ( $plan_id ) {
				$redirect = add_query_arg( 'plan', $plan_id, $redirect );
			}
			wp_safe_redirect( esc_url_raw( $redirect ) );
			exit;
		}
		if ( ! empty( $_POST['bulk-delete-members'] ) && 'trash' === $action ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$delete_ids = isset( $_POST['bulk-delete-members'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['bulk-delete-members'] ) ) : array();
			foreach ( $delete_ids as $did ) {
				$user_id = get_post_meta( $did, 'member_user', true );
				update_user_meta( $user_id, MH_MEM_PLAN_DETAILS, '' );
				update_user_meta( $user_id, MH_NEW_MEM_MAIL_SENT, '' );
				wp_delete_post( $did, true );
			}

			wp_safe_redirect( esc_url_raw( add_query_arg( array( 'delete' => 'member-delete' ) ) ) );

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
		unset( $this->columns['action'] );

		return $this->columns;
	}

	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'status':
				return $this->render_status_badge( $item['status'] );

			case 'plan_name':
				if ( empty( $item['plan_name'] ) ) {
					return '<span class="mh-no-plan">—</span>';
				}
				$plan_url = admin_url( 'admin.php?page=um-plans&plan=update_plan&plan_id=' . $item['member_plan_id'] );
				return '<a href="' . esc_url( $plan_url ) . '" class="mh-plan-pill">' . esc_html( $item['plan_name'] ) . '</a>';

			case 'new_mail_status':
				return MembersModel::status_col( $item, 'new_mail_status' );

			case 'start_date':
				return MembersModel::format_date_col( $item[ $column_name ] );

			case 'end_date':
				return MembersModel::membership_end_date_text( $item[ $column_name ] );

			default:
				return isset( $item[ $column_name ] ) ? esc_html( $item[ $column_name ] ) : '';
		}
	}

	private function render_status_badge( $status ) {
		$map = array(
			'yes'    => array( 'label' => __( 'Active', 'memberhub' ),    'class' => 'mh-member-badge--active' ),
			'expire' => array( 'label' => __( 'Expired', 'memberhub' ),   'class' => 'mh-member-badge--expired' ),
			'cancel' => array( 'label' => __( 'Cancelled', 'memberhub' ), 'class' => 'mh-member-badge--cancelled' ),
			'no'     => array( 'label' => __( 'Inactive', 'memberhub' ),  'class' => 'mh-member-badge--inactive' ),
			'pending' => array( 'label' => __( 'Pending', 'memberhub' ), 'class' => 'mh-member-badge--inactive' ),
		);
		$s = isset( $map[ $status ] ) ? $map[ $status ] : array( 'label' => ucfirst( $status ), 'class' => 'mh-member-badge--inactive' );
		return '<span class="mh-member-badge mh-member-badge--sm ' . esc_attr( $s['class'] ) . '">'
			. '<span class="mh-status-dot-sm"></span>'
			. esc_html( $s['label'] )
			. '</span>';
	}

	public function extra_tablenav( $which ) {
		if ( 'bottom' === $which ) {
			return;
		}
		$plans   = PlansModel::get_all_plans( -1, false, true );
		$plan_id = ! empty( $_GET['plan'] ) ? absint( wp_unslash( $_GET['plan'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		?>
		<div class="alignleft actions bulkactions mh-tablenav-actions">
			<input type="hidden" name="plan_id" class="plan_id" value=""/>
			<select name="member_plan_id" class="member_plan_id mh-plan-filter-select">
				<option value=""><?php esc_html_e( 'All Plans', 'memberhub' ); ?></option>
				<?php foreach ( $plans as $key => $value ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $plan_id, $key ); ?>><?php echo esc_html( $value ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( esc_html__( 'Filter', 'memberhub' ), 'secondary', 'filter-by-plan', false, array( 'id' => 'filter-by-plan' ) ); ?>
		</div>
		<div class="alignright">
			<?php submit_button( esc_html__( 'Export CSV', 'memberhub' ), 'secondary', 'export-members', false, array( 'id' => 'export-members' ) ); ?>
		</div>
		<?php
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

		if ( ! empty( $this->plan_id ) ) {
			$meta_data = array(
				array(
					'key'     => 'member_plan_id',
					'value'   => $this->plan_id,
					'compare' => '=',
				),
			);
		}

		$get_data = MembersModel::instance()->get_all_data( $args['limit'], 'table', $meta_data );
		if ( ! empty( $_POST['export-members'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$export = new \Membership\Core\Modules\Members\Exporter();
			$export->export( $get_data, 'csv' );
		}
		$this->set_pagination_args(
			array(
				'total_items' => count( (array) MembersModel::instance()->get_all_data( -1, false, $meta_data ) ),
				'per_page'    => $per_page,
			)
		);

		$this->items = $get_data;
	}
}

