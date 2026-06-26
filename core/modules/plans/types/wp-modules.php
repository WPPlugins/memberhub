<?php

use Membership\Utils\Helper;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$pages      = Helper::get_content_pages();
$categories = Helper::get_categories( 'category' );
$posts      = Helper::get_all_post( 'post' );
$is_pro     = Helper::is_pro_active();
?>
<div class="wp_modules mh-access-section">

	<div class="mh-access-section-header">
		<span class="mh-access-section-title"><?php esc_html_e( 'WordPress Content', 'memberhub' ); ?></span>
		<span class="mh-access-section-desc"><?php esc_html_e( 'Restrict posts, pages, and categories.', 'memberhub' ); ?></span>
	</div>

	<div class="mh-field-group">
		<label class="mh-label" for="wp_hide_pages">
			<?php esc_html_e( 'Show Pages', 'memberhub' ); ?>
			<?php if ( ! $is_pro ) : ?>
			<span class="mh-pro-badge"><?php esc_html_e( 'Pro', 'memberhub' ); ?></span>
			<?php endif; ?>
		</label>
		<select id="wp_hide_pages" name="wp_hide_pages"
			class="mh-select<?php echo ! $is_pro ? ' mh-select--disabled' : ''; ?>"
			multiple <?php echo ! $is_pro ? 'disabled' : ''; ?>>
			<?php foreach ( $pages as $key => $label ) :
				$sel = is_array( $wp_hide_pages ) ? in_array( $key, $wp_hide_pages ) : $key == $wp_hide_pages;
			?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php echo $sel ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="mh-field-group">
		<label class="mh-label" for="post_categories"><?php esc_html_e( 'Post Categories', 'memberhub' ); ?></label>
		<select id="post_categories" name="post_categories" class="mh-select" multiple>
			<?php foreach ( $categories as $key => $label ) :
				$sel = is_array( $post_categories ) ? in_array( $key, $post_categories ) : $key == $post_categories;
			?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php echo $sel ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

	<div class="mh-field-group">
		<label class="mh-label" for="single_post"><?php esc_html_e( 'Single Post', 'memberhub' ); ?></label>
		<select id="single_post" name="single_post" class="mh-select" multiple>
			<?php foreach ( $posts as $key => $label ) :
				$sel = is_array( $single_post ) ? in_array( $key, $single_post ) : $key == $single_post;
			?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php echo $sel ? 'selected' : ''; ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</div>

</div>
