<?php

defined( 'ABSPATH' ) || exit;

?>
<div class="onboard-wrap">
    <form id="onboard-submit">
        <?php
            if ( 
            file_exists( \Memberhub::libs_dir() . 'onboard/views/step-1.php' ) ) {
                include_once \Memberhub::libs_dir() . 'onboard/views/step-1.php';
            }
        ?>
        <div class="onboard-footer">
            <button type="submit" class="onboard-submit">
            <?php esc_html_e('Submit','memberhub')?>
            </button>
        </div>
    </form>
</div>

