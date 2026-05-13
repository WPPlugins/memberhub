<?php

use Membership\Utils\Helper;

 if ( ! defined( 'ABSPATH' ) ) {
	exit; }

?>
<ul class="doc_list p-2">
    <li>
        <strong><?php echo esc_html__('Subscription Level', 'memberhub'); ?>:</strong>
        <a href="<?php echo esc_url(admin_url('admin.php?page=um-plans&plan=new-plan')); ?>" target="_blank">
            <?php echo esc_html__('Create Subscription Level', 'memberhub'); ?>
        </a>
    </li>
    <?php if ( Helper::is_module_enabled( 'woo_modules' ) ) : ?>
    <li>
        <strong><?php echo esc_html__('WooCommerce Subscription Product', 'memberhub'); ?>:</strong>
        <?php echo esc_html__('Visit', 'memberhub'); ?>
        <a href="<?php echo esc_url('https://wpbens.com/docs/memberhub/subscription/product/'); ?>" target="_blank">
            <?php echo esc_html__('Documentation', 'memberhub'); ?>
        </a>
        <?php echo esc_html__('to create WooCommerce Subscription with recurring payment', 'memberhub'); ?>
    </li>
    <?php endif; ?>
</ul>
