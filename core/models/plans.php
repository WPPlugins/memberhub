<?php

namespace Membership\Core\Models;

defined( 'ABSPATH' ) || exit;

use Membership\Utils\Singleton;
use Membership\Core\Models\Members as MembersModel;
use Membership\Utils\Helper;

class Plans {

	use Singleton;

	public static function get_all_plans( $limit, $action = true, $select2 = false, $meta_data = array() , $post_ids = array() ) {
		$args = array(
			'post_type'      => MH_MEMBER_PLAN,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
		);

		if ( ! empty( $post_ids ) ) {
			$args['post__in'] = $post_ids;
		}

		if ( ! empty( $meta_data ) ) {
			$args['meta_query'] = $meta_data; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		$all_plans = get_posts( $args );

		if ( $select2 ) {
			$select_arr = array();
			$data       = self::get_data( $all_plans, $action );
			foreach ( $data as $key => $value ) {
				if ( $value['status'] == 'yes' ) {
					$select_arr[ $value['ID'] ] = $value['plan_name'];
				}
			}
			return $select_arr;
		}
		return self::get_data( $all_plans, $action );
	}

	/**
	 * Get rules data
	 *
	 * @param [type] $all_plans
	 * @return array
	 */
	public static function get_data( $all_plans, $action ) {
		$results = array();
		if ( ! empty( $all_plans ) ) {
			foreach ( $all_plans as $key => $value ) {
				$single_plan = self::get_plan( $value->ID );
				if ( $action ) {
					$single_plan['status']      = self::status_col( $single_plan );
					$single_plan['access_type'] = self::plan_access_col( $single_plan );
				}

				array_push( $results, $single_plan );
			}
		}

		return $results;
	}

	public static function plan_markup_data( $single_plan ) {
		$html = '';
		foreach ( $single_plan as $key => $value ) {
			$check_value = $value == '' ? '""' : $value;
			$plan_value  = is_array( $check_value ) ? implode( ',', $check_value ) : $check_value;
			$html       .= 'data-' . $key . '=' . $plan_value . ' ';
		}

		return $html;
	}

	/**
	 * Public details page of a plan, served by ShortCodes::maybe_render_plan_permalink():
	 * /{slug}/ when the plan has a slug, otherwise /?mh_plan={ID}.
	 *
	 * @param int    $plan_id Plan post ID.
	 * @param string $slug    Plan slug, when already known.
	 * @return string
	 */
	public static function permalink( $plan_id, $slug = null ) {
		$slug = null === $slug ? (string) get_post_meta( $plan_id, 'plan_slug', true ) : (string) $slug;
		return '' !== $slug
			? home_url( '/' . $slug . '/' )
			: add_query_arg( 'mh_plan', absint( $plan_id ), home_url( '/' ) );
	}

	/**
	 * Build a unique plan slug from a name or slug.
	 * Duplicates get a numeric suffix: name, name-1, name-2 ...
	 *
	 * @param string $source  Plan name or requested slug.
	 * @param int    $plan_id Plan being saved (excluded from the duplicate check).
	 * @return string
	 */
	public static function unique_slug( $source, $plan_id = 0 ) {
		$base = sanitize_title( wp_specialchars_decode( (string) $source, ENT_QUOTES ) );
		if ( '' === $base ) {
			$base = 'plan';
		}

		$slug   = $base;
		$suffix = 1;
		while ( self::slug_exists( $slug, $plan_id ) ) {
			$slug = $base . '-' . $suffix;
			++$suffix;
		}

		return $slug;
	}

	/**
	 * Whether another plan already uses this slug.
	 *
	 * @param string $slug    Slug to check.
	 * @param int    $plan_id Plan to exclude.
	 * @return bool
	 */
	private static function slug_exists( $slug, $plan_id = 0 ) {
		$found = get_posts(
			array(
				'post_type'      => MH_MEMBER_PLAN,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'post__not_in'   => $plan_id ? array( absint( $plan_id ) ) : array(), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
				'meta_key'       => 'plan_slug', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $slug, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'no_found_rows'  => true,
			)
		);

		return ! empty( $found );
	}

	public static function get_plan( $id ) {
		$rule_arr = array(
			'ID'                            => '',
			'plan_name'                     => '',
			'status'                        => 'yes',
			'enable_hide_price'             => '',
			'cart_discount'                 => '',
			'level_type'                    => 'woo_modules',
			'plan_product'                  => '',
			'access_type'                   => '',
			'expire_date'                   => '',
			'restrict_products'             => array(),
			'description'                   => '',
			'restrict_prices'               => array(),
			'restrict_contents'             => array(),
			'cart_amount'                   => '',
			'hide_price_txt'                => '',
			'cart_discount_type'            => 'fix',
			'product_discount'              => 'yes',
			'discount_label'                => array(),
			'discount_in'                   => 'product',
			'filter_by_products'            => '',
			'filter_by_category'            => array(),
			'discount_type'                 => 'fixed_product',
			'discount_number'               => '',
			'free_shipping'                 => '',
			'duration'                      => '',
			'period'                        => '',
			'subscription_price'            => '',
			'hide_price_button_label'       => esc_html__( 'Contact Us', 'memberhub' ),
			'hide_price_button_url'         => '#',
			'wp_hide_pages'                 => array(),
			'post_categories'               => array(),
			'single_post'                   => array(),
			'_subscription_length'          => 0,
			'_subscription_price'           => 0,
			'_subscription_period_interval' => 1,
			'_subscription_period'          => 'month',
			'recurring_subscription'              => 'no',
			'restriction_product_type'            => 'products',
			'restriction_products'                => array(),
			'restriction_categories'              => array(),
			'restriction_type'                    => 'not_purchasable',
			'restriction_redirect_url'            => '',
			'restriction_redirect_button_text'    => '',
			'restriction_hide_price'              => '',
			'restriction_hide_description'        => '',
			'restriction_hide_short_description'  => '',
			'plan_slug'                           => '',
			'plan_badge'                          => '',
			'plan_image'                          => '',
			'plan_category'                       => '',
			'plan_features'                       => '',
			'billing_type'                        => 'recurring',
			'signup_fee'                          => '',
			'free_trial_length'                   => '0',
			'free_trial_period'                   => 'days',
			'auto_renew'                          => 'yes',
			'access_level'                        => 'full',
			'content_restriction'                 => '',
			'woo_restriction'                     => '',
			'plan_access_rules'                   => array(),
		);

		if ( ! empty( $id ) ) {
			$rule_arr['ID']                            = $id;
			$rule_arr['active_members']                = self::active_member_per_level( $id );
			$rule_arr['level_type']                    = get_post_meta( $id, 'level_type', true );
			$rule_arr['enable_hide_price']             = get_post_meta( $id, 'enable_hide_price', true );
			$rule_arr['wp_hide_pages']                 = get_post_meta( $id, 'wp_hide_pages', true );
			$rule_arr['post_categories']               = get_post_meta( $id, 'post_categories', true );
			$meta_plan_name                            = get_post_meta( $id, 'plan_name', true );
			$rule_arr['plan_name']                     = ! empty( $meta_plan_name ) ? $meta_plan_name : get_the_title( $id );
			$rule_arr['recurring_level_txt']           = self::recurring_level_txt( $id );
			$rule_arr['description']                   = \Membership\Utils\Helper::decode_entities( get_post_meta( $id, 'description', true ) );
			$rule_arr['status']                        = get_post_meta( $id, 'status', true );
			$rule_arr['price']                         = self::get_plan_price( $id );
			$rule_arr['subscription_price']            = get_post_meta( $id, 'subscription_price', true );
			$rule_arr['plan_product']                  = get_post_meta( $id, 'plan_product', true );
			$rule_arr['access_type']                   = get_post_meta( $id, 'access_type', true );
			$rule_arr['expire_date']                   = get_post_meta( $id, 'expire_date', true );
			$rule_arr['durations']                     = self::format_duration( $id );
			$rule_arr['duration']                      = get_post_meta( $id, 'duration', true );
			$rule_arr['period']                        = get_post_meta( $id, 'period', true );
			$rule_arr['restrict_products']             = get_post_meta( $id, 'restrict_products', true );
			$rule_arr['hide_price_txt']                = get_post_meta( $id, 'hide_price_txt', true );
			$rule_arr['hide_price_button_label']       = get_post_meta( $id, 'hide_price_button_label', true );
			$rule_arr['hide_price_button_url']         = get_post_meta( $id, 'hide_price_button_url', true );
			$rule_arr['restrict_prices']               = get_post_meta( $id, 'restrict_prices', true );
			$rule_arr['restrict_contents']             = get_post_meta( $id, 'restrict_contents', true );
			$rule_arr['free_shipping']                 = get_post_meta( $id, 'free_shipping', true );
			$rule_arr['cart_amount']                   = get_post_meta( $id, 'cart_amount', true );
			$rule_arr['cart_discount']                 = get_post_meta( $id, 'cart_discount', true );
			$rule_arr['cart_discount_type']            = get_post_meta( $id, 'cart_discount_type', true );
			$rule_arr['product_discount']              = get_post_meta( $id, 'product_discount', true );
			$rule_arr['discount_label']                = get_post_meta( $id, 'discount_label', true );
			$rule_arr['discount_in']                   = get_post_meta( $id, 'discount_in', true );
			$rule_arr['filter_by_products']            = get_post_meta( $id, 'filter_by_products', true );
			$rule_arr['filter_by_category']            = get_post_meta( $id, 'filter_by_category', true );
			$rule_arr['discount_type']                 = get_post_meta( $id, 'discount_type', true );
			$rule_arr['discount_number']               = get_post_meta( $id, 'discount_number', true );
			$rule_arr['single_post']                   = get_post_meta( $id, 'single_post', true );
			$rule_arr['_subscription_length']          = get_post_meta( $id, '_subscription_length', true );
			$rule_arr['_subscription_price']           = get_post_meta( $id, '_subscription_price', true );
			$rule_arr['_subscription_period_interval'] = get_post_meta( $id, '_subscription_period_interval', true );
			$rule_arr['_subscription_period']          = get_post_meta( $id, '_subscription_period', true );
			$rule_arr['recurring_subscription']             = get_post_meta( $id, 'recurring_subscription', true );
			$restriction_product_type = get_post_meta( $id, 'restriction_product_type', true );
			$rule_arr['restriction_product_type']           = ! empty( $restriction_product_type ) ? $restriction_product_type : 'products';
			$rule_arr['restriction_products']               = get_post_meta( $id, 'restriction_products', true );
			$rule_arr['restriction_categories']             = get_post_meta( $id, 'restriction_categories', true );
			$restriction_type = get_post_meta( $id, 'restriction_type', true );
			$rule_arr['restriction_type']                   = ! empty( $restriction_type ) ? $restriction_type : 'not_purchasable';
			$rule_arr['restriction_redirect_url']           = get_post_meta( $id, 'restriction_redirect_url', true );
			$rule_arr['restriction_redirect_button_text']   = get_post_meta( $id, 'restriction_redirect_button_text', true );
			$rule_arr['restriction_hide_price']             = get_post_meta( $id, 'restriction_hide_price', true );
			$rule_arr['restriction_hide_description']       = get_post_meta( $id, 'restriction_hide_description', true );
			$rule_arr['restriction_hide_short_description'] = get_post_meta( $id, 'restriction_hide_short_description', true );
			$rule_arr['plan_slug']                          = get_post_meta( $id, 'plan_slug', true );
			$rule_arr['plan_badge']                         = get_post_meta( $id, 'plan_badge', true );
			$rule_arr['plan_image']                         = get_post_meta( $id, 'plan_image', true );
			$rule_arr['plan_category']                      = get_post_meta( $id, 'plan_category', true );
			$raw_features                                   = get_post_meta( $id, 'plan_features', true );
			$rule_arr['plan_features']                      = ! empty( $raw_features ) ? wp_specialchars_decode( (string) $raw_features, ENT_QUOTES ) : '';
			$rule_arr['signup_fee']                         = get_post_meta( $id, 'signup_fee', true );
			$rule_arr['free_trial_length']                  = get_post_meta( $id, 'free_trial_length', true );
			$saved_trial_period                             = get_post_meta( $id, 'free_trial_period', true );
			$rule_arr['free_trial_period']                  = ! empty( $saved_trial_period ) ? $saved_trial_period : 'days';
			// Plans saved before the toggle existed keep renewing.
			$rule_arr['auto_renew']                         = 'no' === get_post_meta( $id, 'auto_renew', true ) ? 'no' : 'yes';
			$rule_arr['access_level']                       = get_post_meta( $id, 'access_level', true ) ?: 'full';
			$rule_arr['content_restriction']                = get_post_meta( $id, 'content_restriction', true );
			$rule_arr['woo_restriction']                    = get_post_meta( $id, 'woo_restriction', true );
			$rule_arr['plan_access_rules']                  = get_post_meta( $id, 'plan_access_rules', true );
			$saved_billing_type                             = get_post_meta( $id, 'billing_type', true );
			if ( empty( $saved_billing_type ) ) {
				$recurring                  = get_post_meta( $id, 'recurring_subscription', true );
				$rule_arr['billing_type']   = ( $recurring === 'yes' ) ? 'recurring' : 'one_time';
			} else {
				$rule_arr['billing_type']   = $saved_billing_type;
			}
			$rule_arr['expire_date']        = get_post_meta( $id, 'expire_date', true );
			$rule_arr['multilevel_enabled'] = get_post_meta( $id, 'multilevel_enabled', true );
			$raw_packages                   = get_post_meta( $id, 'plan_packages', true );
			$rule_arr['plan_packages']      = ! empty( $raw_packages ) ? wp_specialchars_decode( (string) $raw_packages, ENT_QUOTES ) : '';
		}

		return $rule_arr;
	}

	public static function recurring_level_txt( $id ) {
		$html      = '';
		$recurring = get_post_meta( $id, 'recurring_subscription', true );
		if ( $recurring == 'yes' ) {
			$html .= ' ' . esc_html__( 'then', 'memberhub' );
			$per_period = get_post_meta( $id, 'subscription_price', true );
			if ( '' === (string) $per_period || (float) $per_period <= 0 ) {
				$per_period = get_post_meta( $id, '_subscription_price', true ); // Legacy "Recurring Amount".
			}
			$html .= ' ' . Helper::currency_symbol() . $per_period;
			$html .= ' ' . esc_html__( 'per', 'memberhub' );
			$html .= ' ' . get_post_meta( $id, '_subscription_period_interval', true );
			$html .= ' ' . get_post_meta( $id, '_subscription_period', true );
		}

		return $html;
	}

	public static function get_plan_price( $id ) {
		$price = get_post_meta( $id, 'subscription_price', true );
		return $price;
	}

	public static function is_plan_exist() {
		$plan_desc = '';
		$plans     = self::get_all_plans( -1, false );

		if ( count( $plans ) == 0 ) {
			$plan_desc = esc_html__( 'Create New plan from ', 'memberhub' ) .
			'<a href="' . esc_url( admin_url() . '?page=um-plans' ) . '"
			target="_blank" >' . esc_html__( 'Plans', 'memberhub' ) . '</a>';
		} else {
			$plan_desc = esc_html__( 'Assign Member to Active Subscription', 'memberhub' );
		}

		return $plan_desc;
	}

	/**
	 * Status column
	 *
	 * @param [type] $value
	 */
	public static function status_col( $value, $col_name = 'status' ) {
		$col = '';
		if ( empty( $value[ $col_name ] ) ) {
			return $col;
		}

		if ( $col_name == 'new_mail_status' ) {
			$class = $value[ $col_name ] == true ? 'success' : 'error';
			$text  = $value[ $col_name ] == true ? esc_html__( 'Active', 'memberhub' ) : esc_html__( 'Active', 'memberhub' );
			$col   = '<span class="tag "' . esc_attr( $class ) . '"">' . esc_html( $text ) . '</span>';
		} elseif ( $value[ $col_name ] == 'yes' ) {
				$col = '<span class="tag success">' . esc_html__( 'Active', 'memberhub' ) . '</span>';
		} elseif ( $value[ $col_name ] == 'cancel' ) {
			$col = '<span class="tag error">' . esc_html__( 'Cancel', 'memberhub' ) . '</span>';
		} elseif ( $value[ $col_name ] == 'expire' ) {
			$col = '<span class="tag error">' . esc_html__( 'Expired', 'memberhub' ) . '</span>';
		} else {
			$col = '<span class="tag error">' . esc_html__( 'InActive', 'memberhub' ) . '</span>';
		}

		return $col;
	}

	/**
	 * Status column
	 *
	 * @param [type] $value
	 */
	public static function plan_status_col( $value ) {
		$cls = ! empty( $value['plan_status'] ) && $value['plan_status'] == 'expired' ? 'error' : 'success';
		$col = '<div class="tag ' . $cls . '">' . $value['plan_status_text'] . '</div>';

		return $col;
	}

	/**
	 * Access Type column
	 *
	 * @param [type] $value
	 */
	public static function plan_access_col( $value ) {
		$col = '';

		if ( $value['access_type'] == 'limited' ) {
			$col = esc_html__( 'Limited:', 'memberhub' )
			. '<span class="ml-1 plan_expire_date">' . $value['expire_date'] . '</span>';
		} else {
			$col = esc_html__( 'Lifetime', 'memberhub' );
		}

		return $col;
	}

	public static function plan_expire_status( $plan_details ) {
		$member_plan = array();

		if ( ! empty( $plan_details ) ) {
			$member_plan = self::get_plan( $plan_details['plan_id'] );
			if ( ! empty( $member_plan ) && $member_plan['access_type'] == 'limited' ) {
				$today       = gmdate( 'Y-m-d', strtotime( gmdate( 'Y-m-d' ) ) );
				$expire_date = gmdate( 'Y-m-d', strtotime( $member_plan['expire_date'] ) );
				if ( $expire_date < $today ) {
					$member_plan['plan_status']      = 'expired';
					$member_plan['plan_status_text'] = esc_html__( 'Expired', 'memberhub' );
				} else {
					$member_plan['plan_status']      = 'active';
					$member_plan['plan_status_text'] = esc_html__( 'Active', 'memberhub' );
				}
			} else {
				$member_plan['plan_status']      = 'active';
				$member_plan['plan_status_text'] = esc_html__( 'Active', 'memberhub' );
			}
			$member_plan['member_status'] = get_post_meta( $plan_details['member_id'], 'status', true );
			$member_plan['member_id']     = $plan_details['member_id'];

		}

		return $member_plan;
	}

	public static function conditional_product( $user_id = null, $col = '' ) {
		$hide_result = array();
		$result      = array(
			'hide_prod_ids'      => $hide_result,
			'hide_price_txt'     => '',
			'free_shipping'      => '',
			'cart_discount'      => '',
			'cart_discount_type' => '',
			'cart_amount'        => '',
			'plan_data'          => '',
		);

		extract( Helper::instance()->get_settings() );
		$plans = self::get_all_plans( -1, false, false );

		if ( empty( $plans ) ) {
			return $plans;
		}
		foreach ( $plans as $key => $value ) {
			$plan_id    = $value['ID'];
			$status     = get_post_meta( $plan_id, 'status', true );
			$level_type = get_post_meta( $plan_id, 'level_type', true );
			if ( $level_type == 'woo_modules' && $status == 'yes' ) {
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
					$is_exist  = MembersModel::instance()->get_all_data( -1, false, $meta_data );
					if ( empty( $is_exist ) && $col !== '' ) {
						$hide_result = self::restrict_product_by_plan( $plan_id, $col, $hide_result );
					} else {
						$result['plan_data']          = self::get_plan( $plan_id );
						$result['free_shipping']      = get_post_meta( $plan_id, 'free_shipping', true );
						$result['cart_discount']      = get_post_meta( $plan_id, 'cart_discount', true );
						$result['cart_discount_type'] = get_post_meta( $plan_id, 'cart_discount_type', true );
						$result['cart_amount']        = get_post_meta( $plan_id, 'cart_amount', true );
						$result['hide_price_txt'] 	  = get_post_meta( $plan_id, 'hide_price_txt', true );
					}
				} else {
					$hide_result = $col !== '' ? self::restrict_product_by_plan( $plan_id, $col, $hide_result ) : array();
				}
			}
		}

		$result['hide_prod_ids']  = $hide_result;

		return $result;
	}

	private static function restrict_product_by_plan( $plan_id, $col, $hide_result ) {
		$not_restrict = array( 'free_shipping', 'cart_discount' );
		if ( in_array( $col, $not_restrict ) ) {
			return $hide_result;
		}

		$products = get_post_meta( $plan_id, $col, true );

		if ( ! empty( $products ) ) {
			foreach ( $products as $key => $product_id ) {
				array_push( $hide_result, (int) $product_id );
			}
		}

		return $hide_result;
	}

	public static function get_plans_by_meta( $post_type, $data = array(), $limit = -1, $date_query = null ) {
		$args = array(
			'post_type'      => $post_type,
			'post_status'    => 'publish',
			'posts_per_page' => $limit,
		);
		if ( ! empty( $date_query ) ) {
			$args['date_query'] = $date_query;
		}
		if ( ! empty( $data ) ) {
			$args['meta_query'] = array( $data ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		return get_posts( $args );
	}

	public static function active_member_per_level( $plan_id ) {
		$meta = array(
			'relation' => 'AND',
			array(
				'key'     => 'member_plan_id',
				'value'   => $plan_id,
				'compare' => '=',
			),
			array(
				'key'     => 'status',
				'value'   => 'yes',
				'compare' => '=',
			)
		);

		$get_data = self::get_plans_by_meta( MH_MEMBERSHIP_MEMBER, $meta, -1 );

		return count( $get_data );
	}



	/**
	 * All modules for membership
	 *
	 * @return array
	 */
	public static function packages_by_modules( $modules = '', $type = 'select' ) {
		$meta = array();
		$data = array();

		// WooCommerce is only required for woo_modules plans, not wp_modules
		if ( $modules !== 'wp_modules' && ! class_exists( 'WooCommerce' ) ) {
			return $data;
		}
		if ( $modules !== '' ) {
			$meta = array(
				'key'     => 'level_type',
				'value'   => $modules,
				'compare' => '=',
			);
		}
		
		$packages = self::get_plans_by_meta( MH_MEMBER_PLAN, $meta, -1 );

		if ( empty( $packages ) ) {
			return $data;
		}
		extract( Helper::instance()->get_settings() );
		foreach ( $packages as $key => $value ) {
			$id = $value->ID;

			if ( get_post_meta( $id, 'status', true ) == 'yes' ) {
				if ( $type == 'select' ) {
					$recurring = get_post_meta( $id, 'recurring_subscription', true );
					$subscription_price =  get_post_meta( $id, 'subscription_price', true ) ;
					$ml_pkgs   = self::get_plan_packages( $id );
					if ( ! empty( $ml_pkgs ) ) {
						// Multi-level: base price is unused, show the cheapest package.
						$data[ $id ] = get_post_meta( $id, 'plan_name', true ) . ' - ' .
							sprintf(
								/* translators: %s: lowest package price */
								esc_html__( 'from %s', 'memberhub' ),
								Helper::currency_symbol() . number_format( min( wp_list_pluck( $ml_pkgs, 'price' ) ), 2 )
							);
					} elseif ( $recurring == '' ) {
						$data[ $id ] = get_post_meta( $id, 'plan_name', true ) .
						' - ' . $subscription_price .
						' - ' . self::format_duration( $id );
					} else {
						$data[ $id ] = get_post_meta( $id, 'plan_name', true ) .
						' - ' . $subscription_price .
						' ' . esc_html__( 'now', 'memberhub' ) .
						self::recurring_level_txt( $id );
					}
				} else {
					$data[ $key ]['id']          = $id;
					$data[ $key ]['plan_name']   = get_post_meta( $id, 'plan_name', true );
					$data[ $key ]['description'] = \Membership\Utils\Helper::decode_entities( get_post_meta( $id, 'description', true ) );
					$data[ $key ]['price']       = get_post_meta( $id, 'subscription_price', true );
				}
			}
			
		}

		return $data;
	}

	public static function get_all_packages( $ids = '' , $type = 'select' ) {
		$data = array();
        $packages = Plans::get_all_plans( -1 , false , false , array() , array_filter( explode( ',', $ids ) ) );

		if ( empty( $packages ) ) {
			return $data;
		}
		foreach ( $packages as $key => $value ) {
			$id = $value['ID'];

			if ( get_post_meta( $id, 'status', true ) == 'yes' ) {
				if ( $type == 'select' ) {
					$recurring = get_post_meta( $id, 'recurring_subscription', true );
					$subscription_price =  get_post_meta( $id, 'subscription_price', true ) ;
					$ml_pkgs   = self::get_plan_packages( $id );
					if ( ! empty( $ml_pkgs ) ) {
						// Multi-level: base price is unused, show the cheapest package.
						$data[ $id ] = get_post_meta( $id, 'plan_name', true ) . ' - ' .
							sprintf(
								/* translators: %s: lowest package price */
								esc_html__( 'from %s', 'memberhub' ),
								Helper::currency_symbol() . number_format( min( wp_list_pluck( $ml_pkgs, 'price' ) ), 2 )
							);
					} elseif ( $recurring == '' ) {
						$data[ $id ] = get_post_meta( $id, 'plan_name', true ) .
						' - ' . $subscription_price .
						' - ' . self::format_duration( $id );
					} else {
						$data[ $id ] = get_post_meta( $id, 'plan_name', true ) .
						' - ' . $subscription_price .
						' ' . esc_html__( 'now', 'memberhub' ) .
						self::recurring_level_txt( $id );
					}
				} else {
					$data[ $key ]['id']          = $id;
					$data[ $key ]['plan_name']   = get_post_meta( $id, 'plan_name', true );
					$data[ $key ]['description'] = \Membership\Utils\Helper::decode_entities( get_post_meta( $id, 'description', true ) );
					$data[ $key ]['price']       = get_post_meta( $id, 'subscription_price', true );
				}
			}
			
		}

		return $data;
	}



	/**
	 * Format duration
	 *
	 * @param mixed $id
	 * @return mixed
	 */
	public static function format_duration( $id ) {
		$duration    = get_post_meta( $id, 'duration', true );
		$expire_date = get_post_meta( $id, 'expire_date', true );

		if ( $duration !== '' ) {
			return $duration . ' ' . self::format_period( $id );
		}
		if ( $expire_date !== '' ) {
			return esc_html__( 'Expires', 'memberhub' ) . ' ' . date_i18n( get_option( 'date_format' ), strtotime( $expire_date ) );
		}
		return esc_html__( 'Unlimited', 'memberhub' );
	}

	/**
	 * Format duration type
	 *
	 * @param mixed $id
	 * @return mixed
	 */
	public static function format_period( $id ) {
		$duration = get_post_meta( $id, 'duration', true );
		$period   = get_post_meta( $id, 'period', true );
		$result   = $duration == '' ? '' : $period . '(s)';

		return $result;
	}

	/**
	 * Valid multi-level packages of a plan (price > 0).
	 * Empty array when multi-level is disabled.
	 *
	 * @return array List of [ 'name' => string, 'badge' => string, 'price' => float ].
	 */
	public static function get_plan_packages( $id ) {
		if ( get_post_meta( $id, 'multilevel_enabled', true ) !== 'yes' ) {
			return array();
		}

		$raw     = get_post_meta( $id, 'plan_packages', true );
		$decoded = ! empty( $raw ) ? json_decode( wp_specialchars_decode( (string) $raw, ENT_QUOTES ), true ) : array();
		$pkgs    = array();

		foreach ( (array) $decoded as $pkg ) {
			$price = isset( $pkg['price'] ) ? (float) $pkg['price'] : 0;
			if ( ! is_array( $pkg ) || $price <= 0 ) {
				continue;
			}
			$pkgs[] = array(
				'name'  => ! empty( $pkg['name'] ) ? (string) $pkg['name'] : esc_html__( 'Package', 'memberhub' ),
				'badge' => ! empty( $pkg['badge'] ) ? (string) $pkg['badge'] : '',
				'price' => $price,
			);
		}

		return $pkgs;
	}

	/**
	 * Set package price
	 */
	public static function set_package_price( $id, $price ) {
		update_post_meta( $id, '_regular_price', $price );
		update_post_meta( $id, '_price', $price );
		update_post_meta( $id, '_price', $price );
	}

	/**
	 * Set package price
	 */
	public static function membership_duration( $id ) {
		$status   = false;
		$duration = get_post_meta( $id, 'duration', true );
		if ( $duration == '' ) {
			return $status;
		}
	}

	public static function get_membership_plan( $level_type ) {
		$meta_data = array(
            array(
                'key' 		=> 'level_type',
                'value' 	=> $level_type,
                'compare' 	=> '='
            )
        );

        return self::get_all_plans( -1 , false , false , $meta_data );
	}

}
