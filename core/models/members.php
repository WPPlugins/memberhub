<?php

namespace Membership\Core\Models;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;
use Membership\Core\Models\Plans as PlanModel;
use Membership\Core\Modules\Members\Emails\Send_Email;
use Membership\Utils\Helper;

class Members {

	use Singleton;

	public static function get_all_data( $limit, $action = 'table', $meta_data = null ) {
		$meta_query = array();
		$args       = array(
			'post_type'      => MH_MEMBERSHIP_MEMBER,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
		);

		if ( ! empty( $meta_data ) ) {
			foreach ( $meta_data as $key => $value ) {
				array_push( $meta_query, $value );
			}
			$args['meta_query'] = $meta_query; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}
		$all_data = get_posts( $args );

		return self::get_data( $all_data, $action );
	}

	/**
	 * Get rules data
	 *
	 * @param [type] $all_plans
	 * @return array
	 */
	public static function get_data( $all_data, $action ) {
		$results = array();
		$reports = array(
			'revenue'       => 0,
			'refund_amount' => 0,
			'orders_count'  => 0,
		);
		if ( ! empty( $all_data ) ) {
			foreach ( $all_data as $key => $value ) {
				$single_member = self::get_single_data( $value->ID );
				if ( $action == 'table' ) {
					if ( ! empty( $single_member['plan_details'] ) ) {
						$single_member['plan_name'] = $single_member['plan_details']['plan_name'];
					} else {
						$single_member['plan_name'] = '';
					}
					$single_member['new_mail_status'] = get_user_meta( $single_member['member_user'], MH_NEW_MEM_MAIL_SENT, true );
				} elseif ( $action == 'report' ) {
					$order_details             = $single_member['order_info']['orders_details'];
					$reports['orders_count']  += $order_details['orders_count'];
					$reports['revenue']       += $order_details['revenue'];
					$reports['refund_amount'] += $order_details['refund_amount'];
				}

				array_push( $results, $single_member );
			}
		}
		if ( $action == 'report' ) {
			return $reports;
		} else {
			return $results;
		}
	}

	/**
	 * Single membership details
	 */
	public static function get_single_data( $id ) {
		$arr = array(
			'ID'             => '',
			'status'         => 'yes',
			'notes'          => '',
			'member_user'    => '',
			'member_plan_id' => '',
			'user_name'      => '',
			'user_email'     => '',
			'start_date'     => '',
			'end_date'       => '',
			'expire_date'    => '',
		);

		if ( ! empty( $id ) ) {
			$arr['ID']             = $id;
			$arr['member_user']    = get_post_meta( $id, 'member_user', true );
			$arr['order_info']     = self::get_user_orders( $arr['member_user'] );
			$arr['member_plan_id'] = get_post_meta( $id, 'member_plan_id', true );
			$arr['expire_date']    = get_post_meta( $id, 'expire_date', true );
			if ( $arr['expire_date'] === '' && ! empty( $arr['member_plan_id'] ) ) {
				$arr['expire_date'] = get_post_meta( $arr['member_plan_id'], 'expire_date', true );
			}
			$arr['start_date']     = get_post_field( 'post_date', $id );
			$arr['notes']          = get_post_field( 'notes', $id );
			$arr['end_date']       = self::membership_end_date( $id, $arr['member_plan_id'] );
			$arr['status']         = self::membership_status( $id );
			$user_info             = get_user_by( 'id', $arr['member_user'] );
			$arr['user_name']      = ! empty( $user_info ) ? $user_info->display_name : '';
			$arr['user_email']     = ! empty( $user_info ) ? $user_info->user_email : '';
			$plan_details          = get_user_meta( $arr['member_user'], MH_MEM_PLAN_DETAILS, true );

			$arr['plan_details']   = PlanModel::instance()->plan_expire_status( $plan_details );
		}

		return $arr;
	}

	public static function get_user_orders( $user_id ) {
		$result = array(
			'orders_details' => array(
				'orders_count'  => 0,
				'revenue'       => 0,
				'refund_amount' => 0,
				'total_refund'  => 0,
			),
			'orders_count'   => 0,
			'revenue'        => 0,
			'total_refund'   => 0,
			'refund_amount'  => 0,
		);
		if ( ! class_exists( 'WooCommerce' ) ) {
			return $result;
		}
		$order_data              = Reports::get_orders_sum_amount_for( $user_id, '' );
		$result['orders_details'] = $order_data;
		$result['orders_count']  = $order_data['orders_count'];
		$result['revenue']       = function_exists( 'wc_price' ) ? \wc_price( $order_data['revenue'] ) : number_format_i18n( (float) $order_data['revenue'], 2 );
		$result['total_refund']  = $order_data['total_refund'];
		$result['refund_amount'] = function_exists( 'wc_price' ) ? \wc_price( $order_data['refund_amount'] ) : number_format_i18n( (float) $order_data['refund_amount'], 2 );

		return $result;
	}

	/**
	 * Get user list
	 *
	 * @return array
	 */
	public static function user_list() {
		$user_list = array();
		$args      = array( 'fields' => array( 'ID', 'display_name' ) );
		$users     = get_users( $args );

		foreach ( $users as $key => $user ) {
			$full_name              = get_user_meta( $user->ID, 'first_name', true ) . ' ' . get_user_meta( $user->ID, 'last_name', true );
			$user_list[ $user->ID ] = empty( $full_name ) || $full_name == ' ' ? $user->display_name : $full_name;
		}

		return $user_list;
	}

	public static function is_non_member() {
		$non_member = true;
		if ( ! is_user_logged_in() ) {
			return $non_member;
		} elseif ( ! empty( wp_get_current_user() ) ) {
				$user_id = wp_get_current_user()->ID;
				return get_user_meta( $user_id, MH_MEM_PLAN_DETAILS, true ) == '' ? true : false;
		} else {
			return $non_member;
		}
	}

	/**
	 * New member email body
	 *
	 * @param [type] $plan_id
	 * @param [type] $mail_body
	 */
	/**
	 * Where members see their membership: the WooCommerce My Account tab when
	 * WooCommerce is active, else the MemberHub subscription / plans page.
	 *
	 * @return string
	 */
	public static function membership_details_url() {
		if ( function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'myaccount' ) > 0 ) {
			return trailingslashit( get_permalink( wc_get_page_id( 'myaccount' ) ) ) . 'memberhub-pro/';
		}
		// No WooCommerce: the "Membership Account" page ([memberhub_account]).
		$account = \Membership\Core\Modules\Members\Account::account_page_url();
		if ( '' !== $account ) {
			return $account;
		}
		$settings = Helper::get_settings();
		foreach ( array( 'subscription_page', 'membership_page' ) as $key ) {
			if ( ! empty( $settings[ $key ] ) && get_permalink( $settings[ $key ] ) ) {
				return get_permalink( $settings[ $key ] );
			}
		}
		return home_url( '/' );
	}

	public static function new_member_mail_body( $plan_id, $mail_body = '' ) {
		// Membership plans store their display name in the `plan_name` meta, but
		// courses (and other WooCommerce products purchased via the gateway
		// checkout) don't have that meta — fall back to the post title so the
		// email doesn't render a blank name for course purchases.
		$plan_name = get_post_meta( $plan_id, 'plan_name', true );
		if ( '' === $plan_name ) {
			$plan_name = get_the_title( $plan_id );
		}
		$user_link = '<a href="' . esc_url( self::membership_details_url() ) . '" target="_blank">' . esc_html__( 'Membership Details', 'memberhub' ) . '</a>';

		$default_body = '<p class="email-p">
			' . esc_html__( 'Thank you for being our member! You will get offer details of your membership here.', 'memberhub' ) . '
			' . $user_link . '
		</p>';

		$message_body = $mail_body !== '' ? do_blocks( html_entity_decode( $mail_body ) ) : $default_body;
		$message_body = Helper::add_template_tags( $plan_name, $message_body );

		return $message_body;
	}

	/**
	 * Send Email
	 *
	 * @param [type] $plan_id
	 */
	public static function new_member_mail( $user_id, $plan_id ) {

		if ( empty( get_userdata( $user_id ) ) ) {
			return;
		}
		extract( Helper::get_settings() );

		$recipient = get_userdata( $user_id )->user_email;
		$args      = array(
			'data'      => array( 'mail_type' => 'new_member' ),
			'recipient' => $recipient,
			'subject'   => $new_member_subject,
			'title'     => $new_member_title,
			'message'   => self::new_member_mail_body( $plan_id, $new_member_message ),
		);

		$obj    = new Send_Email( $args );
		$result = $obj->send();
		update_user_meta( $user_id, MH_NEW_MEM_MAIL_SENT, $result );
		Helper::notify_admin_email( $args );

		return $result;
	}

	/**
	 * Status column
	 *
	 * @param [type] $value
	 */
	public static function status_col( $value, $col_name = 'status' ) {
		$col = '';
		if ( $col_name == 'new_mail_status' ) {
			$class      = ! empty( $value[ $col_name ] ) && $value[ $col_name ] == true ? 'success' : 'new-mem-resend';
			$text       = ! empty( $value[ $col_name ] ) && $value[ $col_name ] == true ? esc_html__( 'Sent', 'memberhub' ) : esc_html__( 'Re-Send', 'memberhub' );
			$data_value = ! empty( $value[ $col_name ] ) && $value[ $col_name ] == true ? '' : ' data-id="new-mem-resend" data-user_id="' . esc_attr( $value['member_user'] ) . '"
			 data-plan_id="' . esc_attr( $value['member_plan_id'] ) . '" ';
			$col        = '<span ' . $data_value . ' class="tag ' . esc_attr( $class ) . '">' . esc_html( $text ) . '</span>';
		}

		return $col;
	}

	/**
	 * People with at least one active membership, for the bulk "Send to members" email.
	 *
	 * @return array user_id => array( 'name', 'email', 'plans' => string[] ), sorted by name.
	 */
	public static function active_recipients() {
		$ids = get_posts(
			array(
				'post_type'      => MH_MEMBERSHIP_MEMBER,
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array( 'key' => 'status', 'value' => 'yes' ),
				),
			)
		);

		$people = array();
		foreach ( $ids as $member_id ) {
			// Recheck: a stored "yes" can be past its end date.
			if ( 'yes' !== self::membership_status( $member_id ) ) {
				continue;
			}
			$user_id = (int) get_post_meta( $member_id, 'member_user', true );
			$user    = $user_id ? get_userdata( $user_id ) : false;
			if ( ! $user || ! is_email( $user->user_email ) ) {
				continue;
			}
			if ( ! isset( $people[ $user_id ] ) ) {
				$people[ $user_id ] = array(
					'name'  => $user->display_name,
					'email' => $user->user_email,
					'plans'    => array(),
					'plan_ids' => array(),
				);
			}
			$plan_id   = (int) get_post_meta( $member_id, 'member_plan_id', true );
			if ( $plan_id && ! in_array( $plan_id, $people[ $user_id ]['plan_ids'], true ) ) {
				$people[ $user_id ]['plan_ids'][] = $plan_id;
			}
			$plan_name = Helper::decode_entities( (string) get_post_meta( $plan_id, 'plan_name', true ) );
			if ( '' !== $plan_name && ! in_array( $plan_name, $people[ $user_id ]['plans'], true ) ) {
				$people[ $user_id ]['plans'][] = $plan_name;
			}
		}

		uasort(
			$people,
			function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);

		return $people;
	}

	/** Post type that stores the history of emails sent from MemberHub → Member Emails. */
	const EMAIL_RECORD_TYPE = 'mh_member_email';

	/**
	 * Save a "Member Emails" record: a draft, or a finished send with its per-recipient log.
	 *
	 * @param array $data {
	 *     @type int    $id       Existing record to update (e.g. the draft being sent). 0 = new.
	 *     @type string $subject  Subject as typed (placeholders unreplaced).
	 *     @type string $title    Email heading.
	 *     @type string $message  Message (block markup).
	 *     @type array  $audience type (all|plans|specific), plans, include, exclude.
	 *     @type array  $log      One row per recipient: user_id, name, email, plans, sent. Omit for a draft.
	 *     @type bool   $draft    Save as a draft (nothing sent).
	 * }
	 * @return int Record post ID (0 on failure).
	 */
	public static function save_member_email_record( $data ) {
		$id    = absint( $data['id'] ?? 0 );
		$draft = ! empty( $data['draft'] );
		if ( $id && get_post_type( $id ) !== self::EMAIL_RECORD_TYPE ) {
			$id = 0;
		}
		$post = array(
			'post_type'    => self::EMAIL_RECORD_TYPE,
			'post_status'  => $draft ? 'draft' : 'publish',
			'post_title'   => (string) ( $data['subject'] ?? '' ),
			'post_content' => (string) ( $data['message'] ?? '' ),
			'post_author'  => get_current_user_id(),
		);
		if ( $id ) {
			$post['ID'] = $id;
			if ( ! $draft ) {
				// Sent now: the record's date is the send date, not when the draft was started.
				$post['post_date']     = current_time( 'mysql' );
				$post['post_date_gmt'] = current_time( 'mysql', true );
			}
			$id = wp_update_post( $post, true );
		} else {
			$id = wp_insert_post( $post, true, false );
		}
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_mh_email_title', (string) ( $data['title'] ?? '' ) );
		update_post_meta( $id, '_mh_audience', (array) ( $data['audience'] ?? array() ) );
		if ( $draft ) {
			update_post_meta( $id, '_mh_status', 'draft' );
			return (int) $id;
		}
		self::update_member_email_log( $id, (array) ( $data['log'] ?? array() ) );

		return (int) $id;
	}

	/**
	 * Store a record's per-recipient log and its counts / status (sent, partial, failed).
	 */
	public static function update_member_email_log( $id, $log ) {
		$log  = array_values( $log );
		$sent = count( array_filter( wp_list_pluck( $log, 'sent' ) ) );
		$fail = count( $log ) - $sent;
		update_post_meta( $id, '_mh_recipients', $log );
		update_post_meta( $id, '_mh_sent_count', $sent );
		update_post_meta( $id, '_mh_failed_count', $fail );
		update_post_meta( $id, '_mh_status', ! $fail ? 'sent' : ( $sent ? 'partial' : 'failed' ) );
	}

	/**
	 * Check Membership Status
	 *
	 * @param mixed $id
	 * @return string
	 */
	public static function membership_status( $id ) {
		$status     = 'yes';
		$start_date = get_the_date( 'Y-m-d', $id );
		$end_date   = get_post_meta( $id, 'end_date', true );
		$status     = get_post_meta( $id, 'status', true );
		// Cancelled, disabled by an admin ('no') or awaiting payment ('pending'): keep as stored, never auto-reactivate.
		if ( $status === 'cancel' || $status === 'no' || $status === 'pending' ) {
			return $status;
		}

		if ( $end_date == '' || $end_date == 'unlimited' ) {
			$status = 'yes';
		} elseif ( gmdate( 'Y-m-d', strtotime( $end_date ) ) < gmdate( 'Y-m-d' ) ) {
			$status = 'expire';
		}
		update_post_meta( $id, 'status', $status );

		return $status;
	}

	/**
	 * date column
	 *
	 * @param [type] $date
	 */
	public static function format_date_col( $date ) {
		if ( $date == '' ) {
			return '-';
		}
		$str_date = strtotime( $date );
		return date_i18n( get_option( 'date_format' ), $str_date );
	}

	/**
	 * expiration text column
	 *
	 * @param [type] $date
	 */
	public static function membership_end_date_text( $date ) {
		if ( $date == '' ) {
			return '-';
		} elseif ( $date == 'unlimited' ) {
			return esc_html__( 'Unlimited', 'memberhub' );
		} else {
			$str_date = strtotime( $date );
			return date_i18n( get_option( 'date_format' ), $str_date );
		}
	}


	/**
	 * Status column
	 *
	 * @param [type] $value
	 */
	public static function create_membership( $order, $user_id = null ) {
		if ( empty( $order ) ) {
			return;
		}
		$member_user = empty( $user_id ) ? $order->get_customer_id() : $user_id;
		$member_plan = self::member_plan_details( $member_user );

		if ( ! empty( $member_plan ) ) {
			return;
		}

		$filtered = array();
		foreach ( \Membership\Core\Package\Order_Membership::get_order_plan_ids( $order ) as $plan_id ) {
			$filtered[] = array( 'ID' => $plan_id );
		}

		self::save_frontend_member( $member_user, $filtered );
	}

	/**
	 * Save frontend member
	 *
	 * @param [type] $user_id
	 * @param [type] $filtered
	 * @return void
	 */
	private static function save_frontend_member( $user_id, $filtered ) {
		$result = false;
		if ( ! empty( $filtered ) ) {
			$plan                     = reset( $filtered );
			$params                   = array();
			$params['member_user']    = $user_id;
			$params['member_plan_id'] = $plan['ID'];
			$params['status']         = 'yes';
			$result                   = \Membership\Base\Actions::instance()->save_member( $params, false );
		}

		return $result;
	}

	/**
	 * Save plan details in member
	 *
	 * @param mixed $user_id
	 * @param mixed $plan_id
	 * @param mixed $member_id
	 * @return void
	 */
	public static function save_member_data( $user_id, $plan_id, $member_id ) {
		$member_plan = array(
			'plan_id'   => $plan_id,
			'member_id' => $member_id,
		);
		update_user_meta( $user_id, MH_MEM_PLAN_DETAILS, $member_plan );
	}

	public static function member_plan_details( $user_id ) {
		return get_user_meta( $user_id, MH_MEM_PLAN_DETAILS, true );
	}

	/**
	 * Membership end date
	 *
	 * @param mixed $member_id
	 * @param mixed $plan_id
	 * @return string
	 */
	public static function membership_end_date( $member_id, $plan_id ) {
		$end_date = '';
		if ( empty( $plan_id ) ) {
			return $end_date;
		}
		$duration = get_post_meta( $plan_id, 'duration', true );
		$period   = get_post_meta( $plan_id, 'period', true );

		// Recurring plans have no "duration"; access runs until the end of the current billing cycle
		// (Pro moves it forward on every paid renewal). Never treat them as unlimited.
		if ( $duration == '' && self::is_recurring_plan( $plan_id ) ) {
			$duration = max( 1, (int) get_post_meta( $plan_id, '_subscription_period_interval', true ) );
			$period   = get_post_meta( $plan_id, '_subscription_period', true );
			$period   = $period ? $period : 'month';
		}

		if ( $duration == '' ) {
			$end_date = 'unlimited';
		}

		// Member-level expire_date overrides; fall back to plan-level expire_date.
		$expire_date = get_post_meta( $member_id, 'expire_date', true );
		if ( $expire_date == '' ) {
			$expire_date = get_post_meta( $plan_id, 'expire_date', true );
		}

		if ( $expire_date == '' && $duration !== '' ) {
			$durations  = ' +' . $duration . ' ' . $period;
			$start_date = get_post_field( 'post_date', $member_id );
			$start_date = gmdate( 'Y-m-d', strtotime( $start_date ) );
			$end_date   = gmdate( 'Y-m-d', strtotime( $start_date . $durations ) );
		} elseif ( $expire_date !== '' ) {
			$end_date = $expire_date;
		}

		update_post_meta( $member_id, 'end_date', $end_date );

		return $end_date;
	}

	/**
	 * Whether a plan bills on a recurring schedule.
	 *
	 * @param int $plan_id
	 * @return bool
	 */
	public static function is_recurring_plan( $plan_id ) {
		$billing_type = get_post_meta( $plan_id, 'billing_type', true );
		if ( '' !== (string) $billing_type ) {
			return 'recurring' === $billing_type;
		}
		return 'yes' === get_post_meta( $plan_id, 'recurring_subscription', true );
	}

	/**
	 * Whether a plan renews on its own at the end of the trial / billing period.
	 * Only recurring plans renew; plans saved before the toggle existed default to on.
	 *
	 * @param int $plan_id
	 * @return bool
	 */
	public static function is_auto_renew_plan( $plan_id ) {
		return self::is_recurring_plan( $plan_id ) && 'no' !== get_post_meta( $plan_id, 'auto_renew', true );
	}

	public static function send_expiry_reminder_mail() {
		extract( Helper::get_settings() ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
		if ( empty( $email_expiry_reminder ) || $email_expiry_reminder !== 'yes' ) {
			return;
		}

		$today = gmdate( 'Y-m-d' );
		$soon  = gmdate( 'Y-m-d', strtotime( '+7 days' ) );

		$members = get_posts( array(
			'post_type'      => MH_MEMBERSHIP_MEMBER,
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => 'end_date',
					'value'   => array( $today, $soon ),
					'compare' => 'BETWEEN',
					'type'    => 'DATE',
				),
				array(
					'key'     => 'status',
					'value'   => 'cancel',
					'compare' => '!=',
				),
			),
		) );

		foreach ( $members as $member ) {
			$user_id = get_post_meta( $member->ID, 'member_user', true );
			$plan_id = get_post_meta( $member->ID, 'member_plan_id', true );
			$user    = get_userdata( $user_id );
			if ( ! $user ) {
				continue;
			}

			$plan_name = get_post_meta( $plan_id, 'plan_name', true );
			$message   = ! empty( $expiry_reminder_message )
				? do_blocks( html_entity_decode( $expiry_reminder_message ) )
				: '<p>' . esc_html__( 'Your membership is expiring soon.', 'memberhub' ) . '</p>';
			$message   = Helper::add_template_tags( $plan_name, $message );

			$args = array(
				'data'      => array( 'mail_type' => 'expiry_reminder' ),
				'recipient' => $user->user_email,
				'subject'   => ! empty( $expiry_reminder_subject ) ? $expiry_reminder_subject : esc_html__( 'Membership Expiry Reminder', 'memberhub' ),
				'title'     => ! empty( $expiry_reminder_title ) ? $expiry_reminder_title : '',
				'message'   => $message,
			);
			( new Send_Email( $args ) )->send();
			Helper::notify_admin_email( $args );
		}
	}
}
