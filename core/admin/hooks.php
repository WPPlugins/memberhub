<?php

namespace Membership\Core\Admin;

defined( 'ABSPATH' ) || exit;

use Membership\Core\Models\Plans;
use Membership\Utils\Helper;
use Membership\Utils\Singleton;

class Hooks {
	use Singleton;

	public function init() {
		add_action( 'post_tag_edit_form_fields', array( $this, 'subscription_packages' ), 10, 1 );
		add_action( 'category_edit_form_fields', array( $this, 'subscription_packages' ), 10, 1 );
		add_action( 'category_add_form_fields', array( $this, 'subscription_packages' ), 10, 1 );
		add_action( 'post_tag_add_form_fields', array( $this, 'subscription_packages' ), 10, 1 );
		add_action( 'edited_category', array( $this, 'save_custom_fields' ) );
		add_action( 'edited_post_tag', array( $this, 'save_custom_fields' ) );
		add_action( 'created_category', array( $this, 'save_custom_fields' ) );
		add_action( 'created_post_tag', array( $this, 'save_custom_fields' ) );

		if ( class_exists( 'WooCommerce' ) && Helper::is_module_enabled( 'woo_modules' ) ) {
			// WooCommerce Product Category membership plans.
			add_action( 'product_cat_edit_form_fields', array( $this, 'woo_membership_plans_field' ), 10, 1 );
			add_action( 'product_cat_add_form_fields', array( $this, 'woo_membership_plans_field' ), 10, 1 );
			add_action( 'edited_product_cat', array( $this, 'save_woo_membership_plans' ) );
			add_action( 'created_product_cat', array( $this, 'save_woo_membership_plans' ) );

			// WooCommerce Product data tab for membership plans.
			add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_memberhub_product_tab' ) );
			add_action( 'woocommerce_product_data_panels', array( $this, 'render_memberhub_product_panel' ) );
			add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_membership_plans' ) );
		}
	}

	/**
	 * Add fields in Category
	 */
	public function subscription_packages( $tag ) {
		$package_id = '';
		if ( ! empty( $tag->term_id ) ) {
			$package_id = get_term_meta( $tag->term_id, 'membership_packages', true );
		}
		$ids = is_array( $package_id ) ? implode( ',', $package_id ) : $package_id;
		?> 
		<tr class="form-field">
			<th scope="row" valign="top"><label for="packages"><?php esc_html_e( 'Membership Package', 'memberhub' ); ?></label></th>
			<td>
				<select name="membership_packages[]" id="packages" 
				data-packages="<?php echo esc_attr( $ids ); ?>">
					<?php
						$packages = Plans::packages_by_modules( 'wp_modules' );
						$disabled = Helper::is_pro_active() == '' ? 'disabled' : '';
					foreach ( $packages as $key => $value ) {
						?>
							<option <?php echo esc_attr( $disabled ); ?>
							value="<?php echo esc_html( $key ); ?>"><?php echo Helper::kses( $value ) . Helper::pro_text(); ?></option>
							<?php
					}
					?>
				</select>
  
				<div class="desc"><?php esc_html_e( 'Select Membership Package', 'memberhub' ); ?></div>
			</td>
		</tr>
		<?php
	}

	/**
	 * save fields in Category
	 */
	public function save_custom_fields( $term_id ) {
		$package_ids = isset( $_POST['membership_packages'] ) ? $_POST['membership_packages'] : '';
		update_term_meta( $term_id, 'membership_packages', $package_ids );
	}

	/**
	 * Add membership plans field to WooCommerce product category add/edit.
	 */
	public function woo_membership_plans_field( $tag ) {
		$selected_plans = array();
		if ( is_object( $tag ) && ! empty( $tag->term_id ) ) {
			$selected_plans = get_term_meta( $tag->term_id, '_memberhub_plans', true );
			if ( ! is_array( $selected_plans ) ) {
				$selected_plans = array();
			}
		}

		$plans    = Plans::packages_by_modules( 'woo_modules' );
		$is_pro   = Helper::is_pro_active();
		$disabled = ! $is_pro ? 'disabled' : '';
		?>
		<tr class="form-field">
			<th scope="row" valign="top">
				<label for="memberhub_plans"><?php esc_html_e( 'Available to Selected Memberships', 'memberhub' ); ?></label>
			</th>
			<td>
				<?php if ( ! $is_pro ) : ?>
					<a class="pro-link" target="_blank" href="<?php echo esc_url( 'https://wpbens.com/plugin/memberhub' ); ?>">
				<?php endif; ?>
				<select name="memberhub_plans[]" id="memberhub_plans" multiple="multiple" style="width: 100%; max-width: 500px;" <?php echo esc_attr( $disabled ); ?>>
					<?php foreach ( $plans as $plan_id => $plan_label ) : ?>
						<option value="<?php echo esc_attr( $plan_id ); ?>"
							<?php echo in_array( $plan_id, $selected_plans ) ? 'selected' : ''; ?>>
							<?php echo esc_html( $plan_label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php if ( ! $is_pro ) : ?>
					<span class="pro-fr"><?php esc_html_e( 'Upgrade to Pro', 'memberhub' ); ?></span>
					</a>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'Select membership plans that can access products in this category. Leave empty for no restriction.', 'memberhub' ); ?></p>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save membership plans for WooCommerce product category.
	 */
	public function save_woo_membership_plans( $term_id ) {
		if ( ! Helper::is_pro_active() ) {
			return;
		}
		$plans = isset( $_POST['memberhub_plans'] ) ? array_map( 'intval', $_POST['memberhub_plans'] ) : array();
		update_term_meta( $term_id, '_memberhub_plans', $plans );
	}

	/**
	 * Add MemberHub tab to WooCommerce product data tabs.
	 */
	public function add_memberhub_product_tab( $tabs ) {
		$tabs['memberhub'] = array(
			'label'    => esc_html__( 'MemberHub', 'memberhub' ),
			'target'   => 'memberhub_product_data',
			'class'    => array(),
			'priority' => 80,
		);
		return $tabs;
	}

	/**
	 * Render MemberHub product data panel.
	 */
	public function render_memberhub_product_panel() {
		global $post;

		$selected_plans = get_post_meta( $post->ID, '_memberhub_plans', true );
		if ( ! is_array( $selected_plans ) ) {
			$selected_plans = array();
		}

		$plans  = Plans::packages_by_modules( 'woo_modules' );
		$is_pro = Helper::is_pro_active();
		$disabled = ! $is_pro ? 'disabled' : '';

		?>
		<div id="memberhub_product_data" class="panel woocommerce_options_panel">
			<div class="options_group">
				<p class="form-field">
					<label for="memberhub_product_plans"><?php esc_html_e( 'Available to Selected Memberships', 'memberhub' ); ?></label>
					<?php if ( ! $is_pro ) : ?>
						<a class="pro-link" target="_blank" href="<?php echo esc_url( 'https://wpbens.com/plugin/memberhub' ); ?>">
					<?php endif; ?>
					<select name="memberhub_plans[]" id="memberhub_product_plans" multiple="multiple" class="wc-enhanced-select" style="width: 50%;" <?php echo esc_attr( $disabled ); ?>>
						<?php foreach ( $plans as $plan_id => $plan_label ) : ?>
							<option value="<?php echo esc_attr( $plan_id ); ?>"
								<?php echo in_array( $plan_id, $selected_plans ) ? 'selected' : ''; ?>>
								<?php echo esc_html( $plan_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<?php if ( ! $is_pro ) : ?>
						<span class="pro-fr"><?php esc_html_e( 'Upgrade to Pro', 'memberhub' ); ?></span>
						</a>
					<?php else : ?>
						<?php echo wc_help_tip( esc_html__( 'Select membership plans that can access this product. Leave empty for no restriction.', 'memberhub' ) ); ?>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<?php
	}

	/**
	 * Save membership plans for WooCommerce product.
	 */
	public function save_product_membership_plans( $post_id ) {
		if ( ! Helper::is_pro_active() ) {
			return;
		}
		$plans = isset( $_POST['memberhub_plans'] ) ? array_map( 'intval', $_POST['memberhub_plans'] ) : array();
		update_post_meta( $post_id, '_memberhub_plans', $plans );
	}
}
