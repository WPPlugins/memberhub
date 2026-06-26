<?php

use Membership\Core\Models\Plans;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound, WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
if ( file_exists( \Memberhub::base_dir(). 'input-fields.php' ) ) {
    include_once \Memberhub::base_dir(). 'input-fields.php'; 
}
wc_print_notices();
?>
<form method="post" class="reg-form form-block" action="<?php echo esc_url( get_permalink() )?>">
    <h3 class="mem-title"><?php esc_html_e('Subscription Form','memberhub');?></h3>
    <?php
        $plans = Plans::get_all_packages( $subscriptions );
        do_action('memberhub/subscription-reg-form/before');
		if ( file_exists( \Memberhub::template_dir().'reg-form/templates/templates.php' ) ) {
			include \Memberhub::template_dir().'reg-form/templates/templates.php';
		}
        $ids = array_keys($plans);
        foreach ($ids as $id) {
            $value = Plans::get_plan($id);
        ?>
            <div class="id-<?php echo esc_attr($value['ID'])?>" data-id="<?php echo esc_html($value['ID'])?>"></div>
            <div class="price-<?php echo esc_attr($value['ID'])?>" data-price="<?php echo esc_html($value['price'])?>"></div>
            <div class="plan_name-<?php echo esc_attr($value['ID'])?>" data-plan_name="<?php echo esc_html($value['plan_name'])?>"></div>
            <div class="plan-desc-<?php echo esc_attr($value['ID'])?>" data-desc="<?php echo esc_html($value['description'])?>"></div>
        <?php
        }
        ?>
        <input type="hidden" name="package_id" id="id" value=""/>
        <input type="hidden" name="quantity" id="quantity" value="1"/>
        <input type="hidden" name="package_price" id="price" value=""/>
        <input type="hidden" name="plan_name"  id="plan_name" value=""/>
        <button type="submit" name="add-to-cart" value=""
        class="button button-primary" id="add-to-cart"
        ><?php esc_html_e('Add to Cart','memberhub'); ?></button>
        <?php
        do_action('memberhub/subscription-reg-form/after');
    ?>
</form>