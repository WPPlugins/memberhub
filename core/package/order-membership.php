<?php

namespace Membership\Core\Package;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;
use WP_User;

/**
 * Creates and updates membership records from WooCommerce orders.
 *
 * - Unpaid order (pending / on-hold)        → member record with status "pending" (no access).
 * - Paid order (processing / completed)     → member record status "yes" (active).
 * - Cancelled / failed / refunded order     → a still-pending member record is set to "cancel".
 *
 * Registered on every request (admin, frontend, REST, cron, gateway webhooks) so that
 * an admin marking an order as completed, or an asynchronous payment webhook (e.g. Mollie),
 * activates the membership.
 */
class Order_Membership {

	use Singleton;

	const PAID_STATUSES   = array( 'processing', 'completed' );
	const UNPAID_STATUSES = array( 'pending', 'on-hold' );
	const VOID_STATUSES   = array( 'cancelled', 'failed', 'refunded' );

	/** Order meta: array( plan_id => member_id ) of member records linked to the order. */
	const ORDER_MEMBERS_META = '_mh_member_ids';

	/** Order item meta holding the purchased plan ID (independent of the item's product_id). */
	const ITEM_PLAN_META = '_mh_plan_id';

	public function init() {
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'add_plan_item_meta' ), 10, 3 );

		// Order placed (classic + block checkout): create pending member.
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'on_order_processed' ), 50, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'on_order_processed' ), 50, 1 );

		// Any later status change (admin, gateway webhook, cron).
		add_action( 'woocommerce_order_status_changed', array( $this, 'on_status_changed' ), 10, 3 );
	}

	/**
	 * Store the plan ID on the order line item so the plan can always be identified.
	 */
	public function add_plan_item_meta( $item, $cart_item_key, $values ) {
		$product_id = ! empty( $values['product_id'] ) ? absint( $values['product_id'] ) : 0;
		if ( $product_id && MH_MEMBER_PLAN === get_post_type( $product_id ) ) {
			$item->update_meta_data( self::ITEM_PLAN_META, $product_id );
		}
	}

	/**
	 * @param int|\WC_Order $order Order ID (classic checkout) or order object (Store API).
	 */
	public function on_order_processed( $order ) {
		$order = is_object( $order ) ? $order : wc_get_order( $order );
		if ( $order ) {
			$this->sync( $order, $order->get_status() );
		}
	}

	public function on_status_changed( $order_id, $old_status, $new_status ) {
		$order = wc_get_order( $order_id );
		if ( $order ) {
			$this->sync( $order, $new_status );
		}
	}

	/**
	 * Plan IDs (and other membership package IDs, e.g. courses) bought in an order.
	 *
	 * @param \WC_Order $order
	 * @return int[]
	 */
	public static function get_order_plan_ids( $order ) {
		$ids = array();
		foreach ( $order->get_items() as $item ) {
			$package_id = absint( $item->get_meta( '_package_id', true ) );
			$plan_id    = absint( $item->get_meta( self::ITEM_PLAN_META, true ) );
			$product_id = method_exists( $item, 'get_product_id' ) ? absint( $item->get_product_id() ) : 0;

			if ( $package_id ) {
				$ids[] = $package_id;
			} elseif ( $plan_id ) {
				$ids[] = $plan_id;
			} elseif ( $product_id && MH_MEMBER_PLAN === get_post_type( $product_id ) ) {
				$ids[] = $product_id;
			}
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}

	/**
	 * Find the most recent member record for a user + plan.
	 */
	public static function find_member( $user_id, $plan_id ) {
		$posts = get_posts(
			array(
				'post_type'      => MH_MEMBERSHIP_MEMBER,
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array( 'key' => 'member_user', 'value' => $user_id, 'compare' => '=' ),
					array( 'key' => 'member_plan_id', 'value' => $plan_id, 'compare' => '=' ),
				),
			)
		);

		return ! empty( $posts ) ? (int) $posts[0] : 0;
	}

	/**
	 * Bring the order's member records in line with the order status.
	 *
	 * @param \WC_Order $order
	 * @param string    $status Order status without "wc-" prefix.
	 */
	public function sync( $order, $status ) {
		$status   = str_replace( 'wc-', '', (string) $status );
		$plan_ids = self::get_order_plan_ids( $order );
		if ( empty( $plan_ids ) ) {
			return;
		}

		$links = $order->get_meta( self::ORDER_MEMBERS_META, true );
		$links = is_array( $links ) ? $links : array();

		if ( in_array( $status, self::VOID_STATUSES, true ) ) {
			foreach ( $links as $member_id ) {
				if ( 'pending' === get_post_meta( $member_id, 'status', true ) ) {
					update_post_meta( $member_id, 'status', MH_MEMBER_CANCEL_STATUS );
				}
			}
			return;
		}

		$is_paid   = in_array( $status, self::PAID_STATUSES, true );
		$is_unpaid = in_array( $status, self::UNPAID_STATUSES, true );
		if ( ! $is_paid && ! $is_unpaid ) {
			return;
		}

		$user_id = $this->resolve_user( $order );
		if ( ! $user_id ) {
			return;
		}

		$actions = \Membership\Base\Actions::instance();
		$changed = false;

		foreach ( $plan_ids as $plan_id ) {
			$member_id = ! empty( $links[ $plan_id ] ) && get_post( $links[ $plan_id ] ) ? (int) $links[ $plan_id ] : self::find_member( $user_id, $plan_id );
			$current   = $member_id ? get_post_meta( $member_id, 'status', true ) : '';

			$params = array(
				'member_user'    => $user_id,
				'member_plan_id' => $plan_id,
				'order_id'       => $order->get_id(),
			);
			if ( $member_id ) {
				$params['ID'] = $member_id;
			}

			if ( $is_paid ) {
				if ( 'yes' === $current && isset( $links[ $plan_id ] ) ) {
					continue; // Already activated by this order.
				}
				$params['status'] = 'yes';
				// Welcome mail only for a brand-new or newly activated (pending) membership.
				$send_mail = ! $member_id || 'pending' === $current;
				$member_id = $actions->save_member( $params, $send_mail );

				if ( $member_id ) {
					/**
					 * Fires after a paid WooCommerce order activated a membership.
					 *
					 * @param int       $member_id Member record ID.
					 * @param int       $plan_id   Plan ID.
					 * @param int       $user_id   User ID.
					 * @param \WC_Order $order     Order.
					 */
					do_action( 'memberhub_order_membership_activated', $member_id, $plan_id, $user_id, $order );
				}
			} else {
				if ( $member_id ) {
					// Never downgrade an existing membership because a new order is unpaid.
					$links[ $plan_id ] = $member_id;
					$changed           = true;
					continue;
				}
				$params['status'] = 'pending';
				$member_id        = $actions->save_member( $params, false );

				if ( $member_id ) {
					do_action( 'memberhub_order_membership_pending', $member_id, $plan_id, $user_id, $order );
				}
			}

			if ( $member_id ) {
				$links[ $plan_id ] = (int) $member_id;
				$changed           = true;
			}
		}

		if ( $changed ) {
			$order->update_meta_data( self::ORDER_MEMBERS_META, $links );
			$order->save_meta_data();
		}
	}

	/**
	 * Order customer, or an existing/new account for the billing email (guest checkout).
	 * Never relies on the current user: status changes often run in a gateway webhook or admin request.
	 */
	private function resolve_user( $order ) {
		$user_id = (int) $order->get_customer_id();
		if ( $user_id ) {
			return $user_id;
		}

		$email = $order->get_billing_email();
		if ( empty( $email ) || ! is_email( $email ) ) {
			return 0;
		}

		$existing = get_user_by( 'email', $email );
		if ( $existing ) {
			$user_id = (int) $existing->ID;
		} else {
			$login = username_exists( $email ) ? $email . '_' . wp_generate_password( 4, false ) : $email;

			$user_id = wp_insert_user(
				array(
					'user_email' => $email,
					'user_login' => $login,
					'user_pass'  => wp_generate_password(),
					'first_name' => $order->get_billing_first_name(),
					'last_name'  => $order->get_billing_last_name(),
					'role'       => 'customer',
				)
			);
			if ( is_wp_error( $user_id ) ) {
				return 0;
			}

			update_user_meta( $user_id, 'guest', 'yes' );

			$user      = new WP_User( (int) $user_id );
			$reset_key = get_password_reset_key( $user );
			$emails    = WC()->mailer()->get_emails();
			if ( ! is_wp_error( $reset_key ) && isset( $emails['WC_Email_Customer_Reset_Password'] ) ) {
				$emails['WC_Email_Customer_Reset_Password']->trigger( $user->user_login, $reset_key );
			}
		}

		$order->set_customer_id( $user_id );
		$order->save();
		if ( function_exists( 'wc_update_new_customer_past_orders' ) ) {
			wc_update_new_customer_past_orders( $user_id );
		}

		return (int) $user_id;
	}
}
