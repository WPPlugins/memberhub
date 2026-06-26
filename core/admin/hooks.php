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
		add_action( 'add_meta_boxes', array( $this, 'add_post_subscription_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_post_subscription_packages' ) );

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
		$ids      = is_array( $package_id ) ? implode( ',', $package_id ) : $package_id;
		$is_edit  = is_object( $tag );
		$packages = Plans::packages_by_modules( 'wp_modules' );
		$disabled = Helper::is_pro_active() == '' ? 'disabled' : '';

		if ( $is_edit ) {
			?>
			<tr class="form-field">
				<th scope="row" valign="top"><label for="packages"><?php esc_html_e( 'Membership Package', 'memberhub' ); ?></label></th>
				<td>
					<select name="membership_packages[]" id="packages"
					data-packages="<?php echo esc_attr( $ids ); ?>">
						<?php foreach ( $packages as $key => $value ) : ?>
							<option <?php echo esc_attr( $disabled ); ?>
							value="<?php echo esc_html( $key ); ?>"><?php echo Helper::kses( $value ) . Helper::pro_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></option>
						<?php endforeach; ?>
					</select>
					<p class="desc"><?php esc_html_e( 'Select Membership Package', 'memberhub' ); ?></p>
				</td>
			</tr>
			<?php
		} else {
			?>
			<div class="form-field">
				<label for="packages"><?php esc_html_e( 'Membership Package', 'memberhub' ); ?></label>
				<select name="membership_packages[]" id="packages" style="width:95%"
				data-packages="<?php echo esc_attr( $ids ); ?>">
					<?php foreach ( $packages as $key => $value ) : ?>
						<option <?php echo esc_attr( $disabled ); ?>
						value="<?php echo esc_html( $key ); ?>"><?php echo Helper::kses( $value ) . Helper::pro_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></option>
					<?php endforeach; ?>
				</select>
				<p class="desc"><?php esc_html_e( 'Select Membership Package', 'memberhub' ); ?></p>
			</div>
			<?php
		}
	}

	/**
	 * save fields in Category
	 */
	public function save_custom_fields( $term_id ) {
		$package_ids = isset( $_POST['membership_packages'] ) ? array_map( 'sanitize_text_field', wp_unslash( (array) $_POST['membership_packages'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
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
		$plans = isset( $_POST['memberhub_plans'] ) ? array_map( 'intval', wp_unslash( $_POST['memberhub_plans'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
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
						<?php echo wc_help_tip( esc_html__( 'Select membership plans that can access this product. Leave empty for no restriction.', 'memberhub' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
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
		$plans = isset( $_POST['memberhub_plans'] ) ? array_map( 'intval', wp_unslash( $_POST['memberhub_plans'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_post_meta( $post_id, '_memberhub_plans', $plans );
	}

	/**
	 * Register meta box on post and page edit screens.
	 */
	public function add_post_subscription_meta_box() {
		add_meta_box(
			'memberhub_subscription_packages',
			esc_html__( 'MemberHub: Subscription Package', 'memberhub' ),
			array( $this, 'render_post_subscription_meta_box' ),
			array( 'post', 'page' ),
			'normal',
			'default'
		);
	}

	/**
	 * Render the Subscription Package meta box.
	 */
	public function render_post_subscription_meta_box( $post ) {
		$saved   = get_post_meta( $post->ID, '_membership_packages', true );
		$saved   = is_array( $saved ) ? $saved : array();
		$ids_str = implode( ',', $saved );

		$packages = Plans::get_all_plans( -1, false, true );

		$disabled = Helper::is_pro_active() == '' ? 'disabled' : '';
		wp_nonce_field( 'memberhub_post_packages', 'memberhub_post_packages_nonce' );
		?>
		<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
			<label for="post_packages" style="font-weight:600;white-space:nowrap;margin:0;">
				<?php esc_html_e( 'Select Package:', 'memberhub' ); ?>
			</label>
			<div style="width:280px;max-width:calc(100% - 110px);">
			<select name="post_membership_packages[]" id="post_packages" multiple style="width:100%"
				data-packages="<?php echo esc_attr( $ids_str ); ?>">
				<?php foreach ( $packages as $key => $value ) : ?>
					<option <?php echo esc_attr( $disabled ); ?>
						value="<?php echo esc_attr( $key ); ?>"
						<?php echo in_array( (string) $key, array_map( 'strval', $saved ), true ) ? 'selected' : ''; ?>>
						<?php echo esc_html( $value ) . Helper::pro_text(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</option>
				<?php endforeach; ?>
			</select>
			</div>
		</div>
		<p class="description" style="margin-top:6px;font-size:12px;">
			<?php esc_html_e( 'Restrict this content to members with the selected subscription package. Leave empty for no restriction.', 'memberhub' ); ?>
		</p>
		<?php
	}

	/**
	 * Save the Subscription Package meta box value.
	 */
	public function save_post_subscription_packages( $post_id ) {
		if ( ! isset( $_POST['memberhub_post_packages_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['memberhub_post_packages_nonce'] ) ), 'memberhub_post_packages' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$packages = isset( $_POST['post_membership_packages'] ) ? array_filter( array_map( 'intval', (array) $_POST['post_membership_packages'] ) ) : array();
		if ( empty( $packages ) ) {
			delete_post_meta( $post_id, '_membership_packages' );
		} else {
			update_post_meta( $post_id, '_membership_packages', array_values( $packages ) );
		}
	}
}
