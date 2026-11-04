<?php

namespace Membership\Core\Package;

defined('ABSPATH') || exit;

use Membership\Utils\Singleton;

class Package {

    use Singleton;

    public function init() {
        add_filter( 'woocommerce_product_type_query', array($this,'plan_woo_product_type'), 12, 2 );
		add_filter( 'woocommerce_data_stores', array( $this ,'plan_woo_data_stores')  );
		add_filter( 'woocommerce_cart_item_quantity', [$this, 'wc_cart_item_quantity'], 10, 3 );
        add_filter( 'woocommerce_add_cart_item_data',[ $this, 'add_cart_item_data' ], 10, 2 );
        add_action( 'woocommerce_new_order_item', array( $this , 'add_order_item_meta' ) , 10, 3 );
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_package_price' ), 20 );

	}

    /**
    * check product type is MH_MEMBER_PLAN
    *
    * @param [type] $false
    * @param [type] $product_id
    * @return string | bool
    */
    public function plan_woo_product_type($false, $product_id) { 

        if ($false === false) {
            global $post;
            // maybe redo it someday?!
            if ( !empty($post) && is_object($post) ) { 
                if ($post->post_type == MH_MEMBER_PLAN && $post->ID == $product_id) {
                    return MH_MEMBER_PLAN;
                } else {
                    $product = get_post( $product_id );
                    if ( is_object($product) && !is_wp_error($product) ) { // post not set but it's a MH_MEMBER_PLAN
                        if ($product->post_type == MH_MEMBER_PLAN ) return MH_MEMBER_PLAN;
                    }
                }
            } else if( wp_doing_ajax() ) { // has post set (useful when adding using ajax)
                $product_post = get_post( $product_id );
                if ( is_object( $product_post ) && ! is_wp_error( $product_post ) && $product_post->post_type == MH_MEMBER_PLAN ) return MH_MEMBER_PLAN;
            } else { 
                $product = get_post( $product_id );
                if ( is_object($product) && !is_wp_error($product) ) { // post not set but it's a MH_MEMBER_PLAN
                    if ($product->post_type == MH_MEMBER_PLAN ) return MH_MEMBER_PLAN;
                }
            }
        }
    
        return false;
    }

    /**
     * Save order item meta
     * @param mixed $item_id
     * @param mixed $cart_item
     * @param mixed $cart_item_key
     */
    public function add_order_item_meta ( $item_id, $cart_item, $cart_item_key ) {
        if ( !empty( $cart_item->legacy_values['_package_id'] ) ) {
            wc_add_order_item_meta( $item_id, '_package_id' , $cart_item->legacy_values['_package_id'] );
        }
    }

    /**
     * Adding cart meta
     */
    public function add_cart_item_data( $cart_item_data, $product_id ) {

		if ( get_post_type($product_id) !== MH_MEMBER_PLAN ) {
			return $cart_item_data;
		}
 
        if ( isset( $_POST ) && !empty( $product_id ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
            $post_data  = filter_input_array( INPUT_POST, FILTER_SANITIZE_SPECIAL_CHARS );
            $cart_item_data['_package_id']       = $post_data['package_id'];
            $cart_item_data['package_id']        = $post_data['package_id'];
            $cart_item_data['package_price']     = $post_data['package_price'];
        }

        return $cart_item_data;
    }

    /**
     * Charge the selected multi-level package price.
     * Price is only applied when it matches one of the plan's saved packages,
     * so a tampered package_price from the form is ignored.
     */
    public function apply_package_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        foreach ( $cart->get_cart() as $item ) {
            if ( empty( $item['package_price'] ) || get_post_type( $item['product_id'] ) !== MH_MEMBER_PLAN ) {
                continue;
            }
            $wanted = (float) $item['package_price'];
            foreach ( \Membership\Core\Models\Plans::get_plan_packages( $item['product_id'] ) as $pkg ) {
                if ( abs( $pkg['price'] - $wanted ) < 0.001 ) {
                    $item['data']->set_price( $pkg['price'] );
                    break;
                }
            }
        }
    }

    /**
     * Return product quantity in cart
     */
    public function wc_cart_item_quantity( $product_quantity, $cart_item_key, $cart_item ) {
        // deactivate product quantity
        if ( ( is_cart() || is_checkout() ) && ( get_post_type( $cart_item['product_id'] ) == MH_MEMBER_PLAN )  ) {
			$product_quantity = 1;
        }

        return $product_quantity;
    }

    /**
     * Set woo product
     * @param mixed $stores
     * @return mixed
     */
    public function plan_woo_data_stores( $stores ) {
        $stores['product'] = 'Subscription_Data_Store';

        return $stores;
    }

}
