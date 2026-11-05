<?php

namespace Membership\Core\Frontend;

defined( 'ABSPATH' ) || die();

use Membership\Core\Models\Members as MemberModel;
use Membership\Core\Models\Plans as PlanModel;
use Membership\Utils\Helper;
use Membership\Utils\Singleton;
use WP_User;

/**
 * Base Class
 *
 * @since 1.0.0
 */
class Frontend {

	use Singleton;

	/**
	 * Initialize all modules.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function init() {
		if ( ! class_exists( 'WooCommerce' ) || ! Helper::is_module_enabled( 'woo_modules' ) ) {
			return;
		}
		
		extract( Helper::instance()->get_settings() );

		add_filter( 'woocommerce_get_price_html', array( $this, 'non_member_offer' ), 20, 2 );
		add_filter( 'woocommerce_product_is_visible', array( $this, 'product_visible_by_membership' ), 10, 2 );
		add_filter( 'woocommerce_package_rates', array( $this, 'free_shipping_for_member' ), 100 );
		add_action( 'template_redirect', array( $this, 'hide_page_for_members' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'members_cart_discount' ), 20, 1 );
		add_action( 'woocommerce_email_before_order_table', array( $this, 'send_email_customer' ), 20, 4 );
		add_action( 'woocommerce_order_status_changed', array( $this, 'update_member_status_update' ), 10, 3 );

		// Product/Category-level membership restrictions.
		add_filter( 'woocommerce_product_is_visible', array( $this, 'restrict_product_by_plan_assignment' ), 20, 2 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'restrict_purchasable_by_plan_assignment' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'redirect_restricted_product' ) );
		add_action( 'woocommerce_product_query', array( $this, 'exclude_restricted_products_from_query' ) );
		add_action( 'template_redirect', array( $this, 'redirect_restricted_category' ) );
		add_filter( 'get_terms', array( $this, 'hide_restricted_categories' ), 10, 4 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'redirect_add_to_cart_link' ), 10, 2 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'redirect_single_product_button' ), 25 );

		// Alternate content restriction hooks.
		add_action( 'wp', array( $this, 'alternate_content_single_product' ) );
		add_filter( 'woocommerce_short_description', array( $this, 'alternate_content_filter_short_description' ), 10 );
		add_filter( 'the_content', array( $this, 'alternate_content_filter_description' ), 10 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'alternate_content_filter_price' ), 10, 2 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'alternate_content_not_purchasable' ), 10, 2 );
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'alternate_content_hide_loop_add_to_cart' ), 11, 2 );
		add_filter( 'woocommerce_product_tabs', array( $this, 'alternate_content_filter_product_tabs' ), 98 );

		// Access Rule (WooCommerce Products content type) actions — free tier.
		add_filter( 'woocommerce_product_is_visible', array( $this, 'access_rule_product_visible' ), 30, 2 );
		add_filter( 'woocommerce_is_purchasable', array( $this, 'access_rule_purchasable' ), 20, 2 );
		add_filter( 'woocommerce_get_price_html', array( $this, 'access_rule_hide_prices' ), 30, 2 );
		add_action( 'woocommerce_product_query', array( $this, 'access_rule_exclude_products_query' ), 20 );
		add_action( 'template_redirect', array( $this, 'access_rule_redirect_hidden_product' ) );
	}

	/**
	 * Create user
	 */
	private function create_user( $order_id, $package_id = null ) {

		$order        = wc_get_order( $order_id );
		$order_email  = $order->get_billing_email();
		$email_exists = email_exists( $order_email );
		$user_exists  = username_exists( $order_email );
		$user_id      = null;

		if ( $user_exists == false && $email_exists == false ) {
			$random_password = wp_generate_password();
			$first_name      = $order->get_billing_first_name();
			$last_name       = $order->get_billing_last_name();
			$role            = 'customer';

			$user_id = wp_insert_user(
				array(
					'user_email' => $order_email,
					'user_login' => $order_email,
					'user_pass'  => $random_password,
					'first_name' => $first_name,
					'last_name'  => $last_name,
					'role'       => $role,
				)
			);

			update_user_meta( $user_id, 'guest', 'yes' );
			update_user_meta( $user_id, 'wp_capabilities', array( 'customer' => true ) );
			wc_update_new_customer_past_orders( $user_id );

			// Get WP_User
			$user      = new WP_User( intval( $user_id ) );
			$reset_key = get_password_reset_key( $user );

			// Send the WC_email Customer Reset Password
			$wc_emails = WC()->mailer()->get_emails();
			$wc_emails['WC_Email_Customer_Reset_Password']->trigger( $user->user_login, $reset_key );

		} else {
			$user_id = get_current_user_id();
		}

		if ( ! empty( $user_id ) ) {
			$is_user_exist = get_posts(
				array(
					'post_type'      => MH_MEMBERSHIP_MEMBER,
					'posts_per_page' => -1,
					'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'     => 'member_user',
							'value'   => $user_id,
							'compare' => '=',
						),
					),
				)
			);

			if ( ! empty( $package_id ) ) {
				$params['member_user']    = $order->get_customer_id();
				$params['member_plan_id'] = $package_id;
				$params['status']         = 'yes';
				if ( ! empty( $is_user_exist ) ) {
					$params['ID'] = $is_user_exist[0]->ID;
				}
				\Membership\Base\Actions::instance()->save_member( $params, true );
			} else {
				// create member
				MemberModel::create_membership( $order, $user_id );
			}
		}
	}


	/**
	 * Send Email to customer — no-op, welcome email is sent from save_member() after member is created
	 */
	public function send_email_customer( $order, $sent_to_admin, $plain_text, $email ) {
	}

	/**
	 * Assign / Update Membership Plan
	 *
	 * @param mixed $order_id
	 * @param mixed $old_order_status
	 * @param mixed $new_order_status
	 * @return void
	 */
	public function update_member_status_update( $order_id, $old_order_status, $new_order_status ) {
		$accepted_status = array( 'processing', 'completed', 'pending' );
		$order           = wc_get_order( $order_id );
		$package_id      = '';
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! is_null( $item->get_meta( '_package_id', true ) ) ) {
				$package_id = $item->get_meta( '_package_id', true );
				break;
			}
		}

		if ( ! empty( $package_id ) && in_array( $new_order_status, $accepted_status ) ) {
			$this->create_user( $order_id, $package_id );
		}
	}

	/**
	 * add COD charge
	 *
	 * @return void
	 */
	public function members_cart_discount( $cart ) {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
			return;
		}

		$discount = PlanModel::conditional_product( get_current_user_id(), 'cart_discount' );

		if ( empty( $cart ) || empty( $discount['cart_discount'] )
		|| empty( $discount['cart_amount'] ) ) {
			return;
		}

		$dis_amount = '';
		if ( $discount['cart_discount_type'] == 'percentage' ) {
			$dis_amount = ( (float) $discount['cart_discount'] * $cart->get_subtotal() ) / 100;
		} elseif ( $discount['cart_discount_type'] == 'fix' ) {
			$dis_amount = (float) $discount['cart_discount'];
		}

		if ( ! empty( $dis_amount ) && $cart->get_subtotal() >= (float) $discount['cart_amount'] ) {
			$label = esc_html__( 'Membership Discount', 'memberhub' );
			$cart->add_fee( $label, -$dis_amount );
		}
	}

	/**
	 * Hide pages for non members
	 *
	 * @param [type] $query
	 */
	public function hide_page_for_members() {
		$content_to_hide = $this->hide_product_content( 'restrict_contents' );
		if ( empty( $content_to_hide ) || empty( $content_to_hide['hide_prod_ids'] ) ) {
			return;
		}
		if ( is_page( $content_to_hide['hide_prod_ids'] ) ) {
			extract( Helper::instance()->get_settings() );
			$redirect = $redirect_content == '' ? home_url() : get_permalink( $redirect_content );
			wp_safe_redirect( $redirect );
			exit;
		}
	}

	/**
	 * Free shipping for member
	 *
	 * @param [type] $rates
	 */
	public function free_shipping_for_member( $rates ) {
		$free_shipping = PlanModel::conditional_product( get_current_user_id(), 'free_shipping' );
		$is_free_ship  = ! empty( $free_shipping['free_shipping'] ) && $free_shipping['free_shipping'] == 'yes' ? true : false;
		if ( ! $is_free_ship ) {
			return $rates;
		}

		foreach ( $rates as $rate_key => $rate ) {
			if ( 'free_shipping' !== $rate->method_id ) {
				$rates[ $rate_key ]->cost = 0;
				break;
			}
		}

		return $rates;
	}

	public function hide_product_content( $col ) {
		$to_hide = array();
		if ( is_user_logged_in() ) {
			$to_hide = PlanModel::conditional_product( get_current_user_id(), $col );
		} else {
			$to_hide = PlanModel::conditional_product( null, $col );
		}

		return $to_hide;
	}

	/**
	 * Hide product by membership
	 *
	 * @param [type] $visible
	 * @param [type] $product_id
	 */
	public function product_visible_by_membership( $visible, $product_id ) {
		$products_to_hide = array();
		if ( is_user_logged_in() ) {
			$products_to_hide = PlanModel::conditional_product( get_current_user_id(), 'restrict_products' );
		} else {
			$products_to_hide = PlanModel::conditional_product( null, 'restrict_products' );
		}
		if ( is_array( $products_to_hide ) &&
		! empty( $products_to_hide['hide_prod_ids'] ) &&
		in_array( $product_id, $products_to_hide['hide_prod_ids'], true ) ) {
			$visible = false;
		}

		return $visible;
	}

	/**
	 * Non member offer - appended inline next to the price so it renders on the same line.
	 */
	public function non_member_offer( $price, $product ) {
		extract( Helper::instance()->get_settings() );
		$is_non_mem = MemberModel::is_non_member();
		if ( $non_member_offer == 'yes' && $is_non_mem ) {
			$product_id = $product->get_id();

			// Skip non-member message for products using alternate content restriction.
			if ( ! empty( $product_id ) ) {
				if ( ! $this->user_has_plan_access( $product_id ) && $this->should_use_alternate_content_for_product( $product_id ) ) {
					return $price;
				}
				if ( $this->is_product_alternate_content_restricted( $product_id ) ) {
					return $price;
				}
			}

			$price_to_hide = $this->hide_product_content( 'restrict_prices' );
			if ( empty( $price_to_hide['hide_prod_ids'] ) ||
			in_array( $product_id, $price_to_hide['hide_prod_ids'], true ) == false ) {
				$msg     = '<span class="non_member_msg">' . $non_member_msg . '</span>';
				$spacer  = empty( $price ) ? '' : ' ';
				$price  .= $spacer . Helper::kses( $msg );
			}
		}

		return $price;
	}

	public function get_customer_user_id( $order ) {
		global $post;

		if ( ! is_a( $order, 'WC_Order' ) ) {
			$order_id = $post->ID;
			$order    = wc_get_order( $order_id );
		} else {
			$order_id = $order->get_id();
		}

		$user_id = $order->get_user_id();

		return $user_id;
	}

	/**
	 * Normalize a meta value to an array of integers.
	 * Handles string, array, or empty values.
	 */
	private function normalize_meta_to_array( $value ) {
		if ( empty( $value ) ) {
			return array();
		}
		if ( is_string( $value ) ) {
			return array( intval( $value ) );
		}
		if ( is_array( $value ) ) {
			return array_map( 'intval', $value );
		}
		return array();
	}

	/**
	 * Check if the current user has access to a product based on _memberhub_plans.
	 * Checks both product-level and category-level plan assignments.
	 *
	 * @param int $product_id
	 * @return bool True if user has access or no restriction is set.
	 */
	private function user_has_plan_access( $product_id ) {
		$allowed_plans = array();

		// Product-level plans.
		$product_plans = get_post_meta( $product_id, '_memberhub_plans', true );
		if ( is_array( $product_plans ) && ! empty( $product_plans ) ) {
			$allowed_plans = array_map( 'intval', $product_plans );
		}

		// Category-level plans.
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_plans = get_term_meta( $term->term_id, '_memberhub_plans', true );
				if ( is_array( $cat_plans ) && ! empty( $cat_plans ) ) {
					$allowed_plans = array_merge( $allowed_plans, array_map( 'intval', $cat_plans ) );
				}
			}
		}

		// No restriction set — everyone can access.
		if ( empty( $allowed_plans ) ) {
			return true;
		}

		$allowed_plans = array_unique( $allowed_plans );

		// Not logged in — no access.
		if ( ! is_user_logged_in() ) {
			return false;
		}

		$plan_details = MemberModel::member_plan_details( get_current_user_id() );
		if ( empty( $plan_details ) || empty( $plan_details['plan_id'] ) ) {
			return false;
		}

		return in_array( (int) $plan_details['plan_id'], $allowed_plans, true );
	}

	/**
	 * Check if a product that the user can't access (via _memberhub_plans) should use alternate content.
	 * Returns true if any of the product's allowed plans has restriction_type = alternate_content.
	 */
	private function should_use_alternate_content_for_product( $product_id ) {
		$allowed_plans = array();

		// Product-level plans.
		$product_plans = get_post_meta( $product_id, '_memberhub_plans', true );
		if ( is_array( $product_plans ) && ! empty( $product_plans ) ) {
			$allowed_plans = array_map( 'intval', $product_plans );
		}

		// Category-level plans.
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$cat_plans = get_term_meta( $term->term_id, '_memberhub_plans', true );
				if ( is_array( $cat_plans ) && ! empty( $cat_plans ) ) {
					$allowed_plans = array_merge( $allowed_plans, array_map( 'intval', $cat_plans ) );
				}
			}
		}

		if ( empty( $allowed_plans ) ) {
			return false;
		}

		$allowed_plans = array_unique( $allowed_plans );

		foreach ( $allowed_plans as $plan_id ) {
			$plan = PlanModel::get_plan( $plan_id );
			if ( ! empty( $plan ) && $plan['restriction_type'] === 'alternate_content' ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if a product is restricted by plan-level restriction_products.
	 */
	private function is_product_plan_restricted( $product_id ) {
		$plan_restrictions = $this->get_plan_level_restrictions();

		// Check product ID in plan-level restricted products.
		if ( in_array( (int) $product_id, $plan_restrictions['products'], true ) ) {
			return true;
		}

		// Check product's categories in plan-level restricted categories.
		if ( ! empty( $plan_restrictions['categories'] ) ) {
			$terms = get_the_terms( $product_id, 'product_cat' );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( in_array( $term->term_id, $plan_restrictions['categories'], true ) ) {
						return true;
					}
				}
			}
		}

		return false;
	}

	/**
	 * Hide products from shop/category if user doesn't have the assigned plan.
	 */
	public function restrict_product_by_plan_assignment( $visible, $product_id ) {
		if ( ! $visible ) {
			return $visible;
		}

		// Check _memberhub_plans on product/category.
		if ( ! $this->user_has_plan_access( $product_id ) ) {
			// If this product's plan uses alternate content, keep it visible.
			if ( $this->should_use_alternate_content_for_product( $product_id ) ) {
				return $visible;
			}
			return false;
		}

		// Check plan-level restriction_products / restriction_categories.
		if ( $this->is_product_plan_restricted( $product_id ) ) {
			return false;
		}

		return $visible;
	}

	/**
	 * Make product not purchasable if user doesn't have the assigned plan.
	 */
	public function restrict_purchasable_by_plan_assignment( $purchasable, $product ) {
		if ( ! $purchasable ) {
			return $purchasable;
		}

		if ( ! $this->user_has_plan_access( $product->get_id() ) ) {
			// If alternate content, still not purchasable but don't hide product.
			return false;
		}

		if ( $this->is_product_plan_restricted( $product->get_id() ) ) {
			return false;
		}

		return $purchasable;
	}

	/**
	 * Redirect non-members away from restricted single product pages.
	 */
	public function redirect_restricted_product() {
		if ( ! function_exists( 'is_product' ) || ! \is_product() ) {
			return;
		}

		$product_id        = get_the_ID();
		$plan_restrictions = $this->get_plan_level_restrictions();

		// Redirection-type and alternate-content-type products stay visible — no page redirect.
		if ( in_array( (int) $product_id, $plan_restrictions['redirect_products'], true ) ) {
			return;
		}
		if ( $this->is_product_alternate_content_restricted( $product_id ) ) {
			return;
		}

		// Check product/category-level _memberhub_plans restriction.
		if ( ! $this->user_has_plan_access( $product_id ) ) {
			// If this product's plan uses alternate content, don't redirect.
			if ( $this->should_use_alternate_content_for_product( $product_id ) ) {
				return;
			}
		}

		if ( $this->user_has_plan_access( $product_id ) && ! $this->is_product_plan_restricted( $product_id ) ) {
			return;
		}

		$redirect_url = ! empty( $plan_restrictions['redirect_url'] ) ? $plan_restrictions['redirect_url'] : wc_get_page_permalink( 'shop' );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Replace Add to Cart button URL with redirect URL for redirection-type restricted products.
	 */
	public function redirect_add_to_cart_link( $link, $product ) {
		$plan_restrictions = $this->get_plan_level_restrictions();

		if ( empty( $plan_restrictions['redirect_products'] ) || empty( $plan_restrictions['redirect_url'] ) ) {
			return $link;
		}

		if ( in_array( (int) $product->get_id(), $plan_restrictions['redirect_products'], true ) ) {
			$redirect_url  = esc_url( $plan_restrictions['redirect_url'] );
			$button_label  = ! empty( $plan_restrictions['redirect_button_text'] ) ? $plan_restrictions['redirect_button_text'] : __( 'View Product', 'memberhub' );
			return '<a href="' . $redirect_url . '" class="button">' . esc_html( $button_label ) . '</a>';
		}

		return $link;
	}

	/**
	 * On single product page, hide Add to Cart and show redirect button for redirection-type products.
	 */
	public function redirect_single_product_button() {
		if ( ! function_exists( 'is_product' ) || ! \is_product() ) {
			return;
		}

		$plan_restrictions = $this->get_plan_level_restrictions();

		if ( empty( $plan_restrictions['redirect_products'] ) || empty( $plan_restrictions['redirect_url'] ) ) {
			return;
		}

		$product_id = get_the_ID();

		if ( ! in_array( (int) $product_id, $plan_restrictions['redirect_products'], true ) ) {
			return;
		}

		// Remove the default Add to Cart button and replace with redirect link.
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );

		$redirect_url = esc_url( $plan_restrictions['redirect_url'] );
		$button_label = ! empty( $plan_restrictions['redirect_button_text'] ) ? $plan_restrictions['redirect_button_text'] : __( 'View Product', 'memberhub' );
		echo '<a href="' . $redirect_url . '" class="button alt wp-element-button">' . esc_html( $button_label ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * On single product page, hide Add to Cart and show alternate content for alternate-content-type products.
	 */
	public function alternate_content_single_product() {
		if ( ! function_exists( 'is_product' ) || ! \is_product() ) {
			return;
		}

		$product_id = get_the_ID();

		if ( ! $this->is_product_alternate_content_restricted( $product_id ) ) {
			return;
		}

		// Remove the default Add to Cart button.
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );

		// Also remove type-specific add to cart hooks.
		$product = wc_get_product( $product_id );
		if ( $product ) {
			$product_type = $product->get_type();
			remove_action( 'woocommerce_' . $product_type . '_add_to_cart', 'woocommerce_' . $product_type . '_add_to_cart', 30 );
		}
	}

	/**
	 * Make alternate-content restricted products not purchasable.
	 */
	public function alternate_content_not_purchasable( $purchasable, $product ) {
		if ( ! $purchasable ) {
			return $purchasable;
		}

		if ( $this->is_product_alternate_content_restricted( $product->get_id() ) ) {
			return false;
		}

		return $purchasable;
	}

	/**
	 * Hide Add to Cart link on shop/loop pages for alternate-content restricted products.
	 */
	public function alternate_content_hide_loop_add_to_cart( $link, $product ) {
		if ( $this->is_product_alternate_content_restricted( $product->get_id() ) ) {
			return '';
		}

		return $link;
	}

	/**
	 * Hide product description for restricted products.
	 */
	public function alternate_content_filter_description( $content ) {
		if ( ! function_exists( 'is_product' ) || ! \is_product() ) {
			return $content;
		}

		if ( ! $this->is_product_alternate_content_restricted( get_the_ID() ) ) {
			return $content;
		}

		return '';
	}

	/**
	 * Hide short description for alternate-content restricted products.
	 */
	public function alternate_content_filter_short_description( $description ) {
		if ( ! function_exists( 'is_product' ) || ! \is_product() ) {
			return $description;
		}

		if ( ! $this->is_product_alternate_content_restricted( get_the_ID() ) ) {
			return $description;
		}

		return '';
	}

	/**
	 * Modify product tabs for alternate-content restricted products.
	 */
	public function alternate_content_filter_product_tabs( $tabs ) {
		if ( ! \is_product() ) {
			return $tabs;
		}

		$product_id = get_the_ID();

		if ( ! $this->is_product_alternate_content_restricted( $product_id ) ) {
			return $tabs;
		}

		unset( $tabs['description'] );

		return $tabs;
	}

	/**
	 * Hide price for alternate-content restricted products.
	 */
	public function alternate_content_filter_price( $price, $product ) {
		$plan_restrictions = $this->get_plan_level_restrictions();
		if ( in_array( (int) $product->get_id(), $plan_restrictions['alternate_content_hide_price_products'], true ) ) {
			return '';
		}

		return $price;
	}

	/**
	 * Resolve Access Rules of the "WooCommerce Products" content type for the
	 * current user. A rule is active only when assigned to at least one plan
	 * (`plan_access_rules`). Hide actions apply to users who are NOT members of
	 * an assigned plan; the remaining (Pro) actions are member benefits and are
	 * collected in `member_rules` for the Pro plugin to enforce.
	 *
	 * @return array {
	 *     @type bool  $hide_all       A hide rule with no specific items applies.
	 *     @type array $hide_ids       Product IDs hidden from the current user.
	 *     @type bool  $hide_price_all A hide-prices rule with no specific items applies.
	 *     @type array $hide_price_ids Product IDs whose price is hidden.
	 *     @type array $member_rules   Benefit rules for the current member: {action, value, ids, all}.
	 * }
	 */
	private $product_rule_cache = null;

	public function get_product_access_rules() {
		if ( $this->product_rule_cache !== null ) {
			return $this->product_rule_cache;
		}

		$data = array(
			'hide_all'       => false,
			'hide_ids'       => array(),
			'hide_price_all' => false,
			'hide_price_ids' => array(),
			'member_rules'   => array(),
		);

		$rules = get_option( 'mh_access_rules', array() );
		if ( empty( $rules ) ) {
			$this->product_rule_cache = $data;
			return $data;
		}

		$plans = PlanModel::get_all_plans( -1, false, false );
		$rule_plans = array();
		if ( ! empty( $plans ) ) {
			foreach ( $plans as $plan ) {
				$plan_rules = isset( $plan['plan_access_rules'] ) && is_array( $plan['plan_access_rules'] ) ? $plan['plan_access_rules'] : array();
				foreach ( $plan_rules as $rule_id ) {
					$rule_plans[ $rule_id ][] = (int) $plan['ID'];
				}
			}
		}

		// Membership is checked per-plan against actual Member records (not a single
		// cached "latest plan" value) — a user can hold an active membership in a plan
		// that isn't their most-recently-saved one, e.g. after signing up for a second
		// plan later. Matches the check `get_plan_level_restrictions()` already uses.
		$user_id = is_user_logged_in() ? get_current_user_id() : 0;
		$member_plan_ids = array();
		if ( ! empty( $user_id ) ) {
			foreach ( array_unique( array_merge( ...array_values( $rule_plans ?: array( array() ) ) ) ) as $plan_id ) {
				$meta_data = array(
					array(
						'key'     => 'member_user',
						'value'   => $user_id,
						'compare' => '=',
					),
					array(
						'key'     => 'member_plan_id',
						'value'   => $plan_id,
						'compare' => '=',
					),
				);
				if ( ! empty( MemberModel::get_all_data( -1, false, $meta_data ) ) ) {
					$member_plan_ids[] = $plan_id;
				}
			}
		}

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) || empty( $rule['id'] ) || ! empty( $rule['disabled'] ) || ( $rule['type'] ?? '' ) !== 'products' ) {
				continue;
			}
			$plan_ids = $rule_plans[ $rule['id'] ] ?? array();
			if ( empty( $plan_ids ) ) {
				continue;
			}

			$is_member = (bool) array_intersect( $plan_ids, $member_plan_ids );
			$action    = ! empty( $rule['action'] ) ? $rule['action'] : 'hide';
			$ids       = isset( $rule['content_ids'] ) && is_array( $rule['content_ids'] ) ? array_filter( array_map( 'absint', $rule['content_ids'] ) ) : array();

			// 'hide' kept for rules saved before the dedicated 'hide_product' action existed.
			if ( $action === 'hide' || $action === 'hide_product' || $action === 'hide_prices' ) {
				if ( $is_member ) {
					continue;
				}
				$all_key = $action === 'hide_prices' ? 'hide_price_all' : 'hide_all';
				$ids_key = $action === 'hide_prices' ? 'hide_price_ids' : 'hide_ids';
				if ( empty( $ids ) ) {
					$data[ $all_key ] = true;
				} else {
					$data[ $ids_key ] = array_unique( array_merge( $data[ $ids_key ], $ids ) );
				}
			} elseif ( $is_member ) {
				$data['member_rules'][] = array(
					'action' => $action,
					'value'  => isset( $rule['value'] ) ? (float) $rule['value'] : 0,
					'ids'    => $ids,
					'all'    => empty( $ids ),
				);
			}
		}

		$this->product_rule_cache = $data;
		return $data;
	}

	/**
	 * Whether a product is hidden from the current user by an Access Rule.
	 */
	private function is_access_rule_hidden_product( $product_id ) {
		$data = $this->get_product_access_rules();
		return $data['hide_all'] || in_array( (int) $product_id, $data['hide_ids'], true );
	}

	/**
	 * Hide rule-restricted products from shop/category listings.
	 */
	public function access_rule_product_visible( $visible, $product_id ) {
		if ( ! $visible ) {
			return $visible;
		}
		return $this->is_access_rule_hidden_product( $product_id ) ? false : $visible;
	}

	/**
	 * Make rule-hidden products not purchasable.
	 */
	public function access_rule_purchasable( $purchasable, $product ) {
		if ( ! $purchasable ) {
			return $purchasable;
		}
		return $this->is_access_rule_hidden_product( $product->get_id() ) ? false : $purchasable;
	}

	/**
	 * Hide price HTML for products under a "Hide Prices" Access Rule.
	 */
	public function access_rule_hide_prices( $price, $product ) {
		$data = $this->get_product_access_rules();
		if ( $data['hide_price_all'] || in_array( (int) $product->get_id(), $data['hide_price_ids'], true ) ) {
			return '';
		}
		return $price;
	}

	/**
	 * Exclude rule-hidden products from the main shop query.
	 */
	public function access_rule_exclude_products_query( $query ) {
		$data = $this->get_product_access_rules();
		if ( $data['hide_all'] ) {
			$query->set( 'post__in', array( 0 ) );
			return;
		}
		if ( ! empty( $data['hide_ids'] ) ) {
			$existing = $query->get( 'post__not_in' );
			if ( ! is_array( $existing ) ) {
				$existing = array();
			}
			$query->set( 'post__not_in', array_unique( array_merge( $existing, $data['hide_ids'] ) ) );
		}
	}

	/**
	 * Redirect away from single product pages hidden by an Access Rule.
	 */
	public function access_rule_redirect_hidden_product() {
		if ( ! function_exists( 'is_product' ) || ! \is_product() ) {
			return;
		}
		if ( ! $this->is_access_rule_hidden_product( get_the_ID() ) ) {
			return;
		}
		$shop_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
		wp_safe_redirect( $shop_url ? $shop_url : home_url() );
		exit;
	}

	/**
	 * Get category IDs the current user cannot access.
	 *
	 * @return array
	 */
	private function get_restricted_category_ids() {
		$restricted = array();

		// Bypass the hide_restricted_categories filter to get all categories.
		$this->filtering_terms = true;
		$terms = get_terms( array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		) );
		$this->filtering_terms = false;

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			return $restricted;
		}

		$user_plan_id = 0;
		if ( is_user_logged_in() ) {
			$plan_details = MemberModel::member_plan_details( get_current_user_id() );
			if ( ! empty( $plan_details ) && ! empty( $plan_details['plan_id'] ) ) {
				$user_plan_id = (int) $plan_details['plan_id'];
			}
		}

		foreach ( $terms as $term ) {
			$cat_plans = get_term_meta( $term->term_id, '_memberhub_plans', true );
			if ( ! is_array( $cat_plans ) || empty( $cat_plans ) ) {
				continue;
			}
			$cat_plans = array_map( 'intval', $cat_plans );
			if ( ! in_array( $user_plan_id, $cat_plans, true ) ) {
				// Don't restrict category if any of its plans use alternate content.
				$has_alternate = false;
				foreach ( $cat_plans as $plan_id ) {
					$plan = PlanModel::get_plan( $plan_id );
					if ( ! empty( $plan ) && $plan['restriction_type'] === 'alternate_content' ) {
						$has_alternate = true;
						break;
					}
				}
				if ( ! $has_alternate ) {
					$restricted[] = $term->term_id;
				}
			}
		}

		return $restricted;
	}

	/**
	 * Exclude restricted products from the main shop/category query.
	 * Handles both product/category-level _memberhub_plans and plan-level restrictions.
	 */
	public function exclude_restricted_products_from_query( $query ) {
		$tax_query = $query->get( 'tax_query' );
		if ( ! is_array( $tax_query ) ) {
			$tax_query = array();
		}

		$exclude_ids = array();

		// 1. Category-level _memberhub_plans restrictions.
		$restricted_cats = $this->get_restricted_category_ids();
		if ( ! empty( $restricted_cats ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $restricted_cats,
				'operator' => 'NOT IN',
			);
		}

		// 2. Plan-level restrictions (respects restriction_product_type).
		$plan_restrictions = $this->get_plan_level_restrictions();
		if ( ! empty( $plan_restrictions['categories'] ) ) {
			$tax_query[] = array(
				'taxonomy' => 'product_cat',
				'field'    => 'term_id',
				'terms'    => $plan_restrictions['categories'],
				'operator' => 'NOT IN',
			);
		}
		if ( ! empty( $plan_restrictions['products'] ) ) {
			$exclude_ids = array_merge( $exclude_ids, $plan_restrictions['products'] );
		}

		// 3. Product-level _memberhub_plans.
		$product_restricted = $this->get_product_level_restricted_ids();
		if ( ! empty( $product_restricted ) ) {
			$exclude_ids = array_merge( $exclude_ids, $product_restricted );
		}

		if ( ! empty( $tax_query ) ) {
			$query->set( 'tax_query', $tax_query );
		}

		if ( ! empty( $exclude_ids ) ) {
			$existing = $query->get( 'post__not_in' );
			if ( ! is_array( $existing ) ) {
				$existing = array();
			}
			$query->set( 'post__not_in', array_unique( array_merge( $existing, $exclude_ids ) ) );
		}
	}

	/**
	 * Get plan-level restricted category IDs and product IDs for the current user.
	 * Respects each plan's restriction_product_type setting.
	 */
	private $plan_restrictions_cache = null;

	private function get_plan_level_restrictions() {
		if ( $this->plan_restrictions_cache !== null ) {
			return $this->plan_restrictions_cache;
		}

		$restricted_cats     = array();
		$restricted_products = array();
		$redirect_products   = array();
		$redirect_url        = '';
		$redirect_button_text = '';
		$alternate_content_products    = array();
		$alternate_content_categories = array();
		$alternate_content_hide_price_products = array();
		$alternate_content_hide_description_products = array();
		$alternate_content_hide_short_description_products = array();
		$member_plan_products = array();

		$user_id = is_user_logged_in() ? get_current_user_id() : null;
		$plans   = PlanModel::get_all_plans( -1, false, false );

		if ( ! empty( $plans ) ) {
			foreach ( $plans as $plan ) {
				$plan_id = $plan['ID'];

				// Use plan data already fetched by get_plan().
				if ( $plan['level_type'] !== 'woo_modules' || $plan['status'] !== 'yes' ) {
					continue;
				}

				// Check if user is a member of this plan.
				$is_member = false;
				if ( ! empty( $user_id ) ) {
					$meta_data = array(
						array(
							'key'     => 'member_user',
							'value'   => $user_id,
							'compare' => '=',
						),
						array(
							'key'     => 'member_plan_id',
							'value'   => $plan_id,
							'compare' => '=',
						),
					);
					$is_exist  = MemberModel::get_all_data( -1, false, $meta_data );
					$is_member = ! empty( $is_exist );
				}

				if ( $is_member ) {
					// Track products this user has membership access to, so we never hide their price.
					$member_type = $plan['restriction_product_type'];
					if ( $member_type === 'categories' ) {
						$member_cats = $this->normalize_meta_to_array( $plan['restriction_categories'] );
						if ( ! empty( $member_cats ) ) {
							$member_plan_products = array_merge( $member_plan_products, $this->get_product_ids_from_categories( $member_cats ) );
						}
					} else {
						$member_prods = $this->normalize_meta_to_array( $plan['restriction_products'] );
						if ( ! empty( $member_prods ) ) {
							$member_plan_products = array_merge( $member_plan_products, $member_prods );
						}
					}
					continue;
				}

				// Restriction section — respect restriction_product_type.
				$product_type = $plan['restriction_product_type'];

				$is_redirection      = $plan['restriction_type'] === 'redirection';
				$is_alternate_content = $plan['restriction_type'] === 'alternate_content';

				$plan_alternate_product_ids = array();

				if ( $product_type === 'categories' ) {
					$cats = $this->normalize_meta_to_array( $plan['restriction_categories'] );
					if ( ! empty( $cats ) ) {
						if ( $is_alternate_content ) {
							$alternate_content_categories = array_merge( $alternate_content_categories, $cats );
							$plan_alternate_product_ids   = $this->get_product_ids_from_categories( $cats );
							$alternate_content_products   = array_merge( $alternate_content_products, $plan_alternate_product_ids );
						} else {
							$restricted_cats = array_merge( $restricted_cats, $cats );
						}
					}
				} else {
					$prods = $this->normalize_meta_to_array( $plan['restriction_products'] );
					if ( ! empty( $prods ) ) {
						if ( $is_redirection ) {
							$redirect_products = array_merge( $redirect_products, $prods );
						} elseif ( $is_alternate_content ) {
							$alternate_content_products = array_merge( $alternate_content_products, $prods );
							$plan_alternate_product_ids = $prods;
						} else {
							$restricted_products = array_merge( $restricted_products, $prods );
						}
					}
				}

				// Capture redirect URL and button text if restriction type is redirection.
				if ( $is_redirection && ! empty( $plan['restriction_redirect_url'] ) ) {
					$redirect_url         = $plan['restriction_redirect_url'];
					$redirect_button_text = ! empty( $plan['restriction_redirect_button_text'] ) ? $plan['restriction_redirect_button_text'] : '';
				}

				// Capture hide settings per-product for alternate content type.
				if ( $is_alternate_content && ! empty( $plan_alternate_product_ids ) ) {
					if ( ! empty( $plan['restriction_hide_price'] ) && $plan['restriction_hide_price'] === 'yes' ) {
						$alternate_content_hide_price_products = array_merge( $alternate_content_hide_price_products, $plan_alternate_product_ids );
					}
					if ( ! empty( $plan['restriction_hide_description'] ) && $plan['restriction_hide_description'] === 'yes' ) {
						$alternate_content_hide_description_products = array_merge( $alternate_content_hide_description_products, $plan_alternate_product_ids );
					}
					if ( ! empty( $plan['restriction_hide_short_description'] ) && $plan['restriction_hide_short_description'] === 'yes' ) {
						$alternate_content_hide_short_description_products = array_merge( $alternate_content_hide_short_description_products, $plan_alternate_product_ids );
					}
				}
			}
		}

		$member_plan_products = array_unique( $member_plan_products );

		$this->plan_restrictions_cache = array(
			'categories'                                       => array_unique( $restricted_cats ),
			'products'                                         => array_unique( $restricted_products ),
			'redirect_products'                                => array_unique( $redirect_products ),
			'redirect_url'                                     => $redirect_url,
			'redirect_button_text'                             => $redirect_button_text,
			'alternate_content_products'                       => array_unique( $alternate_content_products ),
			'alternate_content_categories'                     => array_unique( $alternate_content_categories ),
			'alternate_content_hide_price_products'            => array_values( array_diff( array_unique( $alternate_content_hide_price_products ), $member_plan_products ) ),
			'alternate_content_hide_description_products'      => array_values( array_diff( array_unique( $alternate_content_hide_description_products ), $member_plan_products ) ),
			'alternate_content_hide_short_description_products' => array_values( array_diff( array_unique( $alternate_content_hide_short_description_products ), $member_plan_products ) ),
		);

		return $this->plan_restrictions_cache;
	}

	/**
	 * Get product IDs belonging to given category IDs.
	 */
	private function get_product_ids_from_categories( $category_ids ) {
		if ( empty( $category_ids ) ) {
			return array();
		}

		$product_ids = get_posts( array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $category_ids,
				),
			),
		) );

		return ! empty( $product_ids ) ? $product_ids : array();
	}

	/**
	 * Check if a product is restricted with alternate content type.
	 */
	private function is_product_alternate_content_restricted( $product_id ) {
		// 1. Check plan-level restrictions (configured on plan settings page).
		$plan_restrictions = $this->get_plan_level_restrictions();

		if ( in_array( (int) $product_id, $plan_restrictions['alternate_content_products'], true ) ) {
			return true;
		}

		if ( ! empty( $plan_restrictions['alternate_content_categories'] ) ) {
			$terms = get_the_terms( $product_id, 'product_cat' );
			if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					if ( in_array( $term->term_id, $plan_restrictions['alternate_content_categories'], true ) ) {
						return true;
					}
				}
			}
		}

		// 2. Check product/category-level _memberhub_plans (configured on product/category edit page).
		if ( ! $this->user_has_plan_access( $product_id ) ) {
			if ( $this->should_use_alternate_content_for_product( $product_id ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get product IDs restricted via product-level _memberhub_plans for non-members.
	 */
	private function get_product_level_restricted_ids() {
		$exclude_ids  = array();
		$user_plan_id = 0;

		if ( is_user_logged_in() ) {
			$plan_details = MemberModel::member_plan_details( get_current_user_id() );
			if ( ! empty( $plan_details ) && ! empty( $plan_details['plan_id'] ) ) {
				$user_plan_id = (int) $plan_details['plan_id'];
			}
		}

		$products_with_plans = get_posts( array(
			'post_type'      => 'product',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_memberhub_plans',
					'compare' => 'EXISTS',
				),
			),
		) );

		foreach ( $products_with_plans as $pid ) {
			$product_plans = get_post_meta( $pid, '_memberhub_plans', true );
			if ( is_array( $product_plans ) && ! empty( $product_plans ) ) {
				$product_plans = array_map( 'intval', $product_plans );
				if ( ! in_array( $user_plan_id, $product_plans, true ) ) {
					// Don't exclude if the product's plan uses alternate content.
					if ( $this->should_use_alternate_content_for_product( $pid ) ) {
						continue;
					}
					$exclude_ids[] = $pid;
				}
			}
		}

		return $exclude_ids;
	}

	/**
	 * Redirect from a restricted product category archive page.
	 */
	public function redirect_restricted_category() {
		if ( ! \is_product_category() ) {
			return;
		}

		$term = get_queried_object();
		if ( empty( $term ) || empty( $term->term_id ) ) {
			return;
		}

		$user_plan_id = 0;
		if ( is_user_logged_in() ) {
			$plan_details = MemberModel::member_plan_details( get_current_user_id() );
			if ( ! empty( $plan_details ) && ! empty( $plan_details['plan_id'] ) ) {
				$user_plan_id = (int) $plan_details['plan_id'];
			}
		}

		// Check _memberhub_plans set directly on the category term.
		$cat_plans = get_term_meta( $term->term_id, '_memberhub_plans', true );
		if ( is_array( $cat_plans ) && ! empty( $cat_plans ) ) {
			$cat_plans = array_map( 'intval', $cat_plans );
			if ( ! in_array( $user_plan_id, $cat_plans, true ) ) {
				wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
				exit;
			}
		}

		// Check plan-level restriction_categories (set via "Select Categories" on the plan).
		$plan_restrictions = $this->get_plan_level_restrictions();
		if ( ! empty( $plan_restrictions['categories'] ) && in_array( $term->term_id, $plan_restrictions['categories'], true ) ) {
			wp_safe_redirect( wc_get_page_permalink( 'shop' ) );
			exit;
		}
	}

	/**
	 * Hide restricted categories from category widgets, menus, and listings.
	 */
	private $filtering_terms = false;

	public function hide_restricted_categories( $terms, $taxonomies, $args, $term_query ) {
		if ( is_admin() || $this->filtering_terms ) {
			return $terms;
		}

		if ( ! is_array( $taxonomies ) || ! in_array( 'product_cat', $taxonomies ) ) {
			return $terms;
		}

		$this->filtering_terms = true;
		$restricted_cats       = $this->get_restricted_category_ids();
		$this->filtering_terms = false;

		if ( empty( $restricted_cats ) ) {
			return $terms;
		}

		return array_filter( $terms, function ( $term ) use ( $restricted_cats ) {
			if ( is_object( $term ) && isset( $term->term_id ) ) {
				return ! in_array( $term->term_id, $restricted_cats, true );
			}
			return true;
		} );
	}
}
