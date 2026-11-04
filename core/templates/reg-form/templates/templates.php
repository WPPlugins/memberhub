<?php

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$template   = $template == '' ? 1 : $template;
$input_type = 'select';

if($template == 2){
    $input_type = 'radio';
}
else if($template == 3){
    $input_type = 'checkbox';
}

if ( count( $plans ) === 1 ) {
    // Single plan: nothing to choose, show it as a title (preselected hidden input).
    $single_id = key( $plans );
    ?>
    <div class="mh-reg-single-plan"><?php echo esc_html( current( $plans ) ); ?></div>
    <input type="hidden" class="package" value="<?php echo esc_attr( $single_id ); ?>">
    <div class="package-docs"></div>
    <?php
} elseif($template == 1){
    $args = array(
        'label'=>esc_html__('Select Subscription Level','memberhub'),
        'id'            => 'package',
        'input_class'   => 'package',
        'type' => 'random',
        'select_type' => 'single',
        'selected' => '',
        'wrapper_class' =>'group-field',
        'docs_class' =>'package-docs',
        'options'=> array( '' => esc_html__( 'All', 'memberhub' ) ) + $plans
    );
    membership_select_field($args);

}else{
    foreach($plans as $key => $plan){
        $args = array(
            'input_type'    => $input_type,
            'input_class'   => 'package',
            'checkbox_label'=> $plan,
            'name'          => 'package',
            'id'            => $key,
            'checked'       => ''
        );
        membership_checkbox_field($args);
    }
}
