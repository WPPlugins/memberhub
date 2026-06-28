<?php

namespace Membership\Core\Models;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;
use Membership\Core\Models\Plans as PlanModel;
use Membership\Core\Models\Members as MembersModel;

class Reports {

	use Singleton;

	private static function is_wc_active() {
		return function_exists( 'wc_price' );
	}

	private static function format_price( $amount ) {
		if ( self::is_wc_active() ) {
			return \wc_price( $amount );
		}
		return number_format( (float) $amount, 2 );
	}

	/**
	 * Membership Summary
	 */
	public static function membership_summary() {
		$active_plan      = PlanModel::get_plans_by_meta(
			MH_MEMBER_PLAN,
			array(
				'key'     => 'status',
				'value'   => 'yes',
				'compare' => '=',
			)
		);
		$inactive_plan    = PlanModel::get_plans_by_meta(
			MH_MEMBER_PLAN,
			array(
				'key'     => 'status',
				'value'   => 'yes',
				'compare' => '!=',
			)
		);
		$active_members   = PlanModel::get_plans_by_meta(
			MH_MEMBERSHIP_MEMBER,
			array(
				'key'     => 'status',
				'value'   => 'yes',
				'compare' => '=',
			)
		);
		$inactive_members = PlanModel::get_plans_by_meta(
			MH_MEMBERSHIP_MEMBER,
			array(
				'relation' => 'OR',
				array(
					'key'     => 'status',
					'value'   => 'null',
					'compare' => 'NOT EXISTS',
				),
				array(
					'key'     => 'status',
					'value'   => MH_MEMBER_CANCEL_STATUS,
					'compare' => '=',
				),
			)
		);

		$subscription_report = self::subscription_report();
		$course_report       = self::course_summary();

		// Load all members once — derive IDs and total count from a single query.
		$all_members = (array) MembersModel::instance()->get_all_data( -1, false );
		$total_members = count( $all_members );
		$member_ids    = array();
		foreach ( $all_members as $m ) {
			if ( ! empty( $m['member_user'] ) ) {
				$member_ids[] = intval( $m['member_user'] );
			}
		}
		unset( $all_members );

		$today_sales_report  = self::aggregate_orders_for_members( $member_ids, 'today' );
		$month_sales_report  = self::aggregate_orders_for_members( $member_ids, '1 month' );
		$year_sales_report   = self::aggregate_orders_for_members( $member_ids, '1 year' );
		$all_time_report     = self::aggregate_orders_for_members( $member_ids );

		$sales_report = array(
			array(
				'label'   => esc_html__( 'Today', 'memberhub' ),
				'sales'   => $today_sales_report['orders_count'],
				'revenue' => self::format_price( $today_sales_report['revenue'] ),
				'refund'  => self::format_price( $today_sales_report['refund_amount'] ),
			),
			array(
				'label'   => esc_html__( 'This Month', 'memberhub' ),
				'sales'   => $month_sales_report['orders_count'],
				'revenue' => self::format_price( $month_sales_report['revenue'] ),
				'refund'  => self::format_price( $month_sales_report['refund_amount'] ),
			),
			array(
				'label'   => esc_html__( 'This Year', 'memberhub' ),
				'sales'   => $year_sales_report['orders_count'],
				'revenue' => self::format_price( $year_sales_report['revenue'] ),
				'refund'  => self::format_price( $year_sales_report['refund_amount'] ),
			),
		);

		$members_per_level = array( 'level' => array(), 'active_members' => array() );
		$plans_by_month    = array( 'key' => 'status', 'value' => 'yes', 'compare' => '=' );
		foreach ( (array) PlanModel::get_all_plans( -1, false, false, $plans_by_month ) as $value ) {
			$members_per_level['level'][]          = $value['plan_name'] . '(' . $value['active_members'] . ')';
			$members_per_level['active_members'][] = $value['active_members'];
		}

		$summary = array(
			'total_plan'          => count( (array) PlanModel::get_all_plans( -1, false ) ),
			'total_members'       => $total_members,
			'orders_count'        => $all_time_report['orders_count'],
			'total_sales'         => self::format_price( $all_time_report['revenue'] ),
			'total_refunds'       => self::format_price( $all_time_report['refund_amount'] ),
			'active_plan'         => count( $active_plan ),
			'inactive_plan'       => count( $inactive_plan ),
			'active_members'      => count( $active_members ),
			'inactive_members'    => count( $inactive_members ),
			'course_report'       => $course_report,
			'subscription_report' => $subscription_report,
			'sales_report'        => $sales_report,
			'members_per_level'   => $members_per_level,
			'bar_lines'           => self::get_month_wise_revenue_refund( $member_ids ),
		);

		return $summary;
	}

	public static function course_summary() {
		$course_post_types = apply_filters( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			'memberhub/reports/course_post_types',
			array( 'memberhub_course', 'course', 'courses', 'lp_course', 'tutor_course', 'sfwd-courses' )
		);

		$course_post_type = '';
		foreach ( (array) $course_post_types as $post_type ) {
			if ( post_type_exists( $post_type ) ) {
				$course_post_type = $post_type;
				break;
			}
		}

		if ( empty( $course_post_type ) ) {
			return array(
				'total'      => 0,
				'published'  => 0,
				'draft'      => 0,
				'post_type'  => '',
				'admin_link' => '',
			);
		}

		$counts = wp_count_posts( $course_post_type );
		$total  = 0;

		foreach ( (array) $counts as $status => $count ) {
			if ( in_array( $status, array( 'trash', 'auto-draft', 'inherit' ), true ) ) {
				continue;
			}

			$total += (int) $count;
		}

		return array(
			'total'      => $total,
			'published'  => isset( $counts->publish ) ? (int) $counts->publish : 0,
			'draft'      => isset( $counts->draft ) ? (int) $counts->draft : 0,
			'post_type'  => $course_post_type,
			'admin_link' => admin_url( 'edit.php?post_type=' . $course_post_type ),
		);
	}

	public static function get_format_member_ids() {
		$members = self::get_members_id();
		if ( ! empty( $members ) ) {
			$members = implode( "','", $members );
		} else {
			$members = '';
		}
		return $members;
	}

	public static function subscription_report() {
		return array(
			array(
				'label'  => esc_html__( 'Today', 'memberhub' ),
				'signup' => self::members_report_by_period( 'today' ),
				'cancel' => self::members_report_by_period(
					'today',
					array(
						array(
							'key'     => 'status',
							'value'   => MH_MEMBER_CANCEL_STATUS,
							'compare' => '=',
						),
					)
				),
				'expire' => self::members_report_by_period(
					'today',
					array(
						array(
							'key'     => 'status',
							'value'   => 'expire',
							'compare' => '=',
						),
					)
				),
			),
			array(
				'label'  => esc_html__( 'This Month', 'memberhub' ),
				'signup' => self::members_report_by_period( 'month' ),
				'cancel' => self::members_report_by_period(
					'month',
					array(
						array(
							'key'     => 'status',
							'value'   => MH_MEMBER_CANCEL_STATUS,
							'compare' => '=',
						),
					)
				),
				'expire' => self::members_report_by_period(
					'month',
					array(
						array(
							'key'     => 'status',
							'value'   => 'expire',
							'compare' => '=',
						),
					)
				),
			),
			array(
				'label'  => esc_html__( 'This Year', 'memberhub' ),
				'signup' => self::members_report_by_period( 'year' ),
				'cancel' => self::members_report_by_period(
					'year',
					array(
						array(
							'key'     => 'status',
							'value'   => MH_MEMBER_CANCEL_STATUS,
							'compare' => '=',
						),
					)
				),
				'expire' => self::members_report_by_period(
					'year',
					array(
						array(
							'key'     => 'status',
							'value'   => 'expire',
							'compare' => '=',
						),
					)
				),
			),
		);
	}

	public static function members_report_by_period( $period, $meta = null ) {
		$args = array(
			'column'    => 'post_date',
			'inclusive' => true,
		);
		if ( $period == 'today' ) {
			$args['after'] = $period;
		} elseif ( $period == 'month' ) {
			$args['date_query'] = array(
				array(
					'month' => gmdate( 'm' ),
				),
			);
		} elseif ( $period == 'year' ) {
			$args['date_query'] = array(
				array( 'year' => gmdate( 'Y' ) ),
			);
		}

		return count(
			PlanModel::get_plans_by_meta( MH_MEMBERSHIP_MEMBER, $meta, - 1, $args )
		);
	}

	public static function get_orders_sum_amount_for( $user_id, $period = '', $status = array( 'wc-completed', 'wc-processing' ) ) {
		if ( ! self::is_wc_active() ) {
			return array(
				'total_refund'  => 0,
				'refund_amount' => 0,
				'revenue'       => 0,
				'orders_count'  => 0,
			);
		}

		global $wpdb;

		// Ensure user_id is valid
		$user_id = intval( $user_id );

		// Determine date filter
		$date = '';
		if ( $period !== '' ) {
			$date = $period === 'today' ? gmdate( 'Y-m-d 00:00:00' ) : gmdate( 'Y-m-d H:i:s', strtotime( '-' . $period ) );
		}

		// Prepare status placeholders
		$status_placeholders = implode( "','", array_map( 'esc_sql', $status ) );

		// Query orders
		$orders_sql = "SELECT 
							SUM(total_amount) AS revenue,
							COUNT(total_amount) AS orders_count
					FROM {$wpdb->prefix}wc_orders
					WHERE status IN ('{$status_placeholders}')
						AND customer_id = %d";
		
		// Add date filter if set
		if ( $date ) {
			$orders_sql .= $wpdb->prepare( " AND date_created_gmt >= %s", $date );
		}

		$orders = $wpdb->get_row( $wpdb->prepare( $orders_sql, $user_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Query refunds
		$refund_sql = "SELECT 
						SUM(r.total_amount) AS refund_amount,
						COUNT(r.total_amount) AS total_refund
					FROM {$wpdb->prefix}wc_orders r
					LEFT JOIN {$wpdb->prefix}wc_orders o ON r.parent_order_id = o.id
					WHERE r.type = 'shop_order_refund'
						AND r.status IN ('{$status_placeholders}')
						AND o.customer_id = %d";

		// Add date filter if set
		if ( $date ) {
			$refund_sql .= $wpdb->prepare( " AND o.date_created_gmt >= %s", $date );
		}

		$refund = $wpdb->get_row( $wpdb->prepare( $refund_sql, $user_id ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Return results safely
		return array(
			'total_refund'  => ! empty( $refund['total_refund'] ) ? abs( $refund['total_refund'] ) : 0,
			'refund_amount' => ! empty( $refund['refund_amount'] ) ? abs( $refund['refund_amount'] ) : 0,
			'revenue'       => ! empty( $orders['revenue'] ) ? $orders['revenue'] : 0,
			'orders_count'  => ! empty( $orders['orders_count'] ) ? $orders['orders_count'] : 0,
		);
	}

	/**
	 * Get all members id's
	 *
	 * @return array
	 */
	public static function get_members_id() {
		$ids     = array();
		$members = MembersModel::instance()->get_all_data( -1, false );
		if ( ! empty( $members ) ) {
			foreach ( $members as $value ) {
				$ids[] = intval( $value['member_user'] );
			}
		}
		return $ids;
	}

	/**
	 * Aggregate orders for a set of member user IDs in a single SQL query.
	 *
	 * @param array  $user_ids
	 * @param string $period  '' | 'today' | '1 month' | '1 year'
	 * @param array  $status
	 * @return array
	 */
	public static function aggregate_orders_for_members( $user_ids = array(), $period = '', $status = array( 'wc-completed', 'wc-processing' ) ) {
		$empty = array( 'total_refund' => 0, 'refund_amount' => 0, 'revenue' => 0, 'orders_count' => 0 );

		if ( ! self::is_wc_active() ) {
			return $empty;
		}

		$user_ids = array_filter( array_map( 'intval', (array) $user_ids ) );
		if ( empty( $user_ids ) ) {
			return $empty;
		}

		global $wpdb;

		$id_placeholders     = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );
		$status_placeholders = implode( "','", array_map( 'esc_sql', $status ) );

		$date = '';
		if ( $period !== '' ) {
			$date = $period === 'today'
				? gmdate( 'Y-m-d 00:00:00' )
				: gmdate( 'Y-m-d H:i:s', strtotime( '-' . $period ) );
		}

		$date_clause        = $date ? $wpdb->prepare( " AND o.date_created_gmt >= %s", $date ) : '';
		$date_clause_simple = $date ? $wpdb->prepare( " AND date_created_gmt >= %s", $date ) : '';

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$orders_sql = $wpdb->prepare(
			"SELECT SUM(total_amount) AS revenue, COUNT(total_amount) AS orders_count
			 FROM {$wpdb->prefix}wc_orders
			 WHERE status IN ('{$status_placeholders}')
			   AND customer_id IN ($id_placeholders)" . $date_clause_simple,
			$user_ids
		);

		$refund_sql = $wpdb->prepare(
			"SELECT SUM(r.total_amount) AS refund_amount, COUNT(r.total_amount) AS total_refund
			 FROM {$wpdb->prefix}wc_orders r
			 LEFT JOIN {$wpdb->prefix}wc_orders o ON r.parent_order_id = o.id
			 WHERE r.type = 'shop_order_refund'
			   AND r.status IN ('{$status_placeholders}')
			   AND o.customer_id IN ($id_placeholders)" . $date_clause,
			$user_ids
		);
		$orders = $wpdb->get_row( $orders_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$refund = $wpdb->get_row( $refund_sql, ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		// phpcs:enable

		return array(
			'total_refund'  => ! empty( $refund['total_refund'] )   ? abs( $refund['total_refund'] )   : 0,
			'refund_amount' => ! empty( $refund['refund_amount'] )  ? abs( $refund['refund_amount'] )  : 0,
			'revenue'       => ! empty( $orders['revenue'] )        ? $orders['revenue']               : 0,
			'orders_count'  => ! empty( $orders['orders_count'] )   ? $orders['orders_count']          : 0,
		);
	}

	public static function get_month_wise_revenue_refund( $user_ids = array() ) {
		$month_keys = array( 'January','February','March','April','May','June','July','August','September','October','November','December' );

		if ( ! self::is_wc_active() ) {
			return array( 'month' => $month_keys, 'revenue' => array_fill( 0, 12, 0 ), 'refund' => array_fill( 0, 12, 0 ) );
		}

		$user_ids = array_filter( array_map( 'intval', (array) $user_ids ) );
		if ( empty( $user_ids ) ) {
			return array( 'month' => $month_keys, 'revenue' => array_fill( 0, 12, 0 ), 'refund' => array_fill( 0, 12, 0 ) );
		}

		$months       = array(
			'January'   => esc_html__( 'January', 'memberhub' ),
			'February'  => esc_html__( 'February', 'memberhub' ),
			'March'     => esc_html__( 'March', 'memberhub' ),
			'April'     => esc_html__( 'April', 'memberhub' ),
			'May'       => esc_html__( 'May', 'memberhub' ),
			'June'      => esc_html__( 'June', 'memberhub' ),
			'July'      => esc_html__( 'July', 'memberhub' ),
			'August'    => esc_html__( 'August', 'memberhub' ),
			'September' => esc_html__( 'September', 'memberhub' ),
			'October'   => esc_html__( 'October', 'memberhub' ),
			'November'  => esc_html__( 'November', 'memberhub' ),
			'December'  => esc_html__( 'December', 'memberhub' ),
		);
		$results      = array( 'month' => array_keys( $months ), 'revenue' => array(), 'refund' => array() );
		$order_month  = array();
		$refund_month = array();

		global $wpdb;

		$id_placeholders = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$orders = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT MONTHNAME(date_created_gmt) AS month, SUM(total_amount) AS revenue
				 FROM {$wpdb->prefix}wc_orders
				 WHERE status IN ('wc-completed','wc-processing')
				   AND customer_id IN ($id_placeholders)
				 GROUP BY month",
				$user_ids
			),
			ARRAY_A
		);

		$refunds = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT MONTHNAME(r.date_created_gmt) AS month, SUM(r.total_amount) AS refund_amount
				 FROM {$wpdb->prefix}wc_orders r
				 LEFT JOIN {$wpdb->prefix}wc_orders o ON r.parent_order_id = o.id
				 WHERE r.type = 'shop_order_refund'
				   AND r.status IN ('wc-completed','wc-processing')
				   AND o.customer_id IN ($id_placeholders)
				 GROUP BY month",
				$user_ids
			),
			ARRAY_A
		);
		// phpcs:enable

		foreach ( $orders as $value ) {
			$order_month[ $value['month'] ] = $value['revenue'];
		}
		foreach ( $refunds as $value ) {
			$refund_month[ $value['month'] ] = $value['refund_amount'];
		}

		foreach ( $months as $month ) {
			if ( ! empty( $order_month[ $month ] ) ) {
				array_push( $results['revenue'], abs( $order_month[ $month ] ) );
			} else {
				array_push( $results['revenue'], 0 );
			}

			if ( ! empty( $refund_month[ $month ] ) ) {
				array_push( $results['refund'], abs( $refund_month[ $month ] ) );
			} else {
				array_push( $results['refund'], 0 );
			}
		}

		return $results;
	}

	/**
	 * All checkout orders across all members, newest first.
	 * Queries wc_orders (HPOS) directly for all member user IDs.
	 */
	public static function get_all_checkout_orders( $per_page = 50, $paged = 1 ) {
		if ( ! self::is_wc_active() ) {
			return array( 'orders' => array(), 'total' => 0 );
		}

		// Build user_id → plan_name map from member posts.
		$member_posts = get_posts( array(
			'post_type'      => MH_MEMBERSHIP_MEMBER,
			'posts_per_page' => -1,
			'post_status'    => 'publish',
			'fields'         => 'ids',
		) );

		$user_plan_map = array(); // user_id → first plan_name
		$user_ids      = array();
		foreach ( $member_posts as $post_id ) {
			$uid = (int) get_post_meta( $post_id, 'member_user', true );
			if ( ! $uid ) {
				continue;
			}
			$user_ids[] = $uid;
			if ( ! isset( $user_plan_map[ $uid ] ) ) {
				$plan_id = (int) get_post_meta( $post_id, 'member_plan_id', true );
				$user_plan_map[ $uid ] = $plan_id ? (string) get_post_meta( $plan_id, 'plan_name', true ) : '';
			}
		}

		$user_ids = array_values( array_unique( array_filter( $user_ids ) ) );
		if ( empty( $user_ids ) ) {
			return array( 'orders' => array(), 'total' => 0 );
		}

		global $wpdb;

		$id_placeholders = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$wpdb->prefix}wc_orders
				 WHERE type = 'shop_order'
				   AND customer_id IN ($id_placeholders)",
				$user_ids
			)
		);

		if ( $total === 0 ) {
			return array( 'orders' => array(), 'total' => 0 );
		}

		$offset = ( $paged - 1 ) * $per_page;
		$rows   = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, customer_id FROM {$wpdb->prefix}wc_orders
				 WHERE type = 'shop_order'
				   AND customer_id IN ($id_placeholders)
				 ORDER BY date_created_gmt DESC
				 LIMIT %d OFFSET %d",
				array_merge( $user_ids, array( $per_page, $offset ) )
			),
			ARRAY_A
		);
		// phpcs:enable

		$orders = array();
		foreach ( (array) $rows as $row ) {
			$order = wc_get_order( (int) $row['id'] );
			if ( ! $order ) {
				continue;
			}
			$uid  = (int) $row['customer_id'];
			$user = get_userdata( $uid );

			$plan_name  = '—';
			$package_id = '';
			foreach ( $order->get_items() as $item ) {
				$pkg = $item->get_meta( '_package_id', true );
				if ( ! is_null( $pkg ) && $pkg !== '' ) {
					$package_id = $pkg;
					break;
				}
			}
			if ( $package_id ) {
				$name = (string) get_post_meta( (int) $package_id, 'plan_name', true );
				$plan_name = $name !== '' ? $name : '—';
			} elseif ( ! empty( $user_plan_map[ $uid ] ) ) {
				$plan_name = $user_plan_map[ $uid ];
			}

			$orders[] = array(
				'order'        => $order,
				'user_id'      => $uid,
				'user_name'    => $user ? $user->display_name : '—',
				'user_email'   => $user ? $user->user_email   : '—',
				'plan_name'    => $plan_name,
				'relationship' => 'parent_order',
			);
		}

		return array( 'orders' => $orders, 'total' => $total );
	}

	/**
	 * Revenue and order count grouped by WooCommerce payment_method for members.
	 */
	public static function get_gateway_breakdown( $user_ids = array() ) {
		if ( ! self::is_wc_active() ) {
			return array();
		}

		$user_ids = array_filter( array_map( 'intval', (array) $user_ids ) );
		if ( empty( $user_ids ) ) {
			return array();
		}

		global $wpdb;

		$id_placeholders = implode( ',', array_fill( 0, count( $user_ids ), '%d' ) );
		$status_list     = "'wc-completed','wc-processing'";

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT payment_method, payment_method_title,
				        SUM(total_amount) AS revenue,
				        COUNT(*) AS orders_count
				 FROM {$wpdb->prefix}wc_orders
				 WHERE type = 'shop_order'
				   AND status IN ($status_list)
				   AND customer_id IN ($id_placeholders)
				 GROUP BY payment_method, payment_method_title
				 ORDER BY revenue DESC",
				$user_ids
			),
			ARRAY_A
		);
		// phpcs:enable

		$result = array();
		foreach ( (array) $rows as $row ) {
			$result[] = array(
				'method'       => sanitize_text_field( $row['payment_method'] ),
				'label'        => ! empty( $row['payment_method_title'] ) ? sanitize_text_field( $row['payment_method_title'] ) : ucfirst( sanitize_text_field( $row['payment_method'] ) ),
				'revenue'      => (float) $row['revenue'],
				'orders_count' => (int) $row['orders_count'],
			);
		}

		return $result;
	}

	/**
	 * Configured payment_gateway setting mapped to a display label.
	 */
	public static function get_configured_gateway_label() {
		$settings = \Membership\Utils\Helper::get_settings();
		$gateway  = $settings['payment_gateway'] ?? 'woocommerce';

		$labels = array(
			'woocommerce' => esc_html__( 'WooCommerce Payment Gateway', 'memberhub' ),
			'stripe'      => esc_html__( 'Stripe', 'memberhub' ),
			'paypal'      => esc_html__( 'PayPal', 'memberhub' ),
		);

		return array(
			'key'   => $gateway,
			'label' => $labels[ $gateway ] ?? esc_html__( 'WooCommerce Payment Gateway', 'memberhub' ),
		);
	}
}
