<?php

defined('ABSPATH') || exit;

if ( !class_exists( 'WC_Product' ) || !class_exists('WC_Order_Item_Product')) {
    return;
}

// add_filter( 'woocommerce_product_class', 'plan_woo_product_class', 25, 3 );

// WC_Order_Item_Product::set_product_id() only accepts post type "product", so plan line items
// would be saved with product_id = 0. Use an order item class that also accepts plans.
add_filter( 'woocommerce_get_order_item_classname', 'plan_woocommerce_get_order_item', 20, 3 );
add_filter( 'woocommerce_checkout_create_order_line_item_object', 'plan_checkout_create_order_line_item_object', 20, 4 );

/**
 * enable MH_MEMBER_PLAN as wc product
 */
class Plan_Woo_Product extends WC_Product { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
    protected $post_type = MH_MEMBER_PLAN;

    public function get_type() {
        return MH_MEMBER_PLAN;
    }

    public function __construct( $product = 0 ) {
        $this->supports[] = 'ajax_add_to_cart';
        parent::__construct( $product );
    }
}

/**
 * set plan id as product id for order item 
 */
class Plan_WC_Order_Item_Product extends WC_Order_Item_Product { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedClassFound
    public function set_product_id( $value ) {
        if ( $value > 0 && ! in_array( get_post_type( absint( $value ) ), array( 'product', MH_MEMBER_PLAN ), true ) ) {
            $this->error( 'order_item_product_invalid_product_id', esc_html__( 'Invalid product ID', 'memberhub' ) );
        }
        $this->set_prop( 'product_id', absint( $value ) );
    }
}

/**
 * load class name after MH_MEMBER_PLAN is registered as woo product
 *
 * @param [type] $class_name
 * @param [type] $product_type
 * @param [type] $product_id
 * @return string
 */
function plan_woo_product_class( $class_name, $product_type, $product_id ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
    if ($product_type == MH_MEMBER_PLAN ) {
        $class_name = 'Plan_Woo_Product';
    }
 
    return $class_name; 
}

/**
 * load the new class if the item is our custom post
 *
 * @param [type] $class_name
 * @param [type] $item_type
 * @param [type] $id
 * @return string
 */

function plan_woocommerce_get_order_item($class_name, $item_type, $id) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
    if ( ! in_array( $item_type, array( 'line_item', 'product' ), true ) || ! $id ) {
        return $class_name;
    }

    $product_id = absint( wc_get_order_item_meta( $id, '_product_id', true ) );
    if ( $product_id && MH_MEMBER_PLAN === get_post_type( $product_id ) ) {
        $class_name = 'Plan_WC_Order_Item_Product';
    }

    return $class_name;
}



/**
 * if order is for MH_MEMBER_PLAN then return instance of MH_MEMBER_PLAN as order item
 *
 * @param [type] $item
 * @param [type] $cart_item_key
 * @param [type] $values
 * @param [type] $order

 */
function plan_checkout_create_order_line_item_object($item, $cart_item_key, $values, $order) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound
    $product_id = ! empty( $values['product_id'] ) ? absint( $values['product_id'] ) : 0;

    if ( $product_id && MH_MEMBER_PLAN === get_post_type( $product_id ) ) {
        return new Plan_WC_Order_Item_Product();
    }

    return $item;
}
