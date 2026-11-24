<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
$action  = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$cat_id  = isset( $_GET['cat_id'] ) ? sanitize_text_field( wp_unslash( $_GET['cat_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$notice  = '';
$notice_type = 'success';

// Handle save
if ( isset( $_POST['mh_save_category'] ) && check_admin_referer( 'mh_category_action' ) ) {
	$categories = get_option( 'mh_plan_categories', array() );
	$name       = sanitize_text_field( wp_unslash( $_POST['cat_name'] ?? '' ) );
	$raw_slug   = sanitize_text_field( wp_unslash( $_POST['cat_slug'] ?? '' ) );
	$slug       = ! empty( $raw_slug ) ? sanitize_title( $raw_slug ) : sanitize_title( $name );
	$desc       = sanitize_textarea_field( wp_unslash( $_POST['cat_desc'] ?? '' ) );
	$edit_id    = sanitize_text_field( wp_unslash( $_POST['edit_id'] ?? '' ) );

	if ( ! empty( $name ) ) {
		if ( $edit_id !== '' ) {
			foreach ( $categories as $i => $cat ) {
				if ( is_array( $cat ) && isset( $cat['id'] ) && $cat['id'] === $edit_id ) {
					$categories[ $i ] = array( 'id' => $edit_id, 'name' => $name, 'slug' => $slug, 'desc' => $desc );
				}
			}
			$notice = esc_html__( 'Category updated.', 'memberhub' );
		} else {
			$categories[] = array( 'id' => uniqid( 'mhcat_' ), 'name' => $name, 'slug' => $slug, 'desc' => $desc );
			$notice = esc_html__( 'Category added.', 'memberhub' );
		}
		update_option( 'mh_plan_categories', $categories );
		// Reset form state after save
		$action  = '';
		$cat_id  = '';
		$edit_id = '';
	} else {
		$notice      = esc_html__( 'Name is required.', 'memberhub' );
		$notice_type = 'error';
	}
}

// Handle delete
if ( isset( $_GET['mh_delete'] ) && $cat_id !== '' &&
	isset( $_GET['_wpnonce'] ) &&
	wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ), 'mh_delete_cat_' . $cat_id )
) {
	$categories = get_option( 'mh_plan_categories', array() );
	$categories = array_values( array_filter( $categories, function( $c ) use ( $cat_id ) {
		return ! ( is_array( $c ) && isset( $c['id'] ) && $c['id'] === $cat_id );
	} ) );
	update_option( 'mh_plan_categories', $categories );
	$notice  = esc_html__( 'Category deleted.', 'memberhub' );
	$cat_id  = '';
	$action  = '';
}

$categories = get_option( 'mh_plan_categories', array() );

// Fill in a slug for categories saved without one (shown in the form and table).
foreach ( $categories as $i => $cat ) {
	if ( is_array( $cat ) && empty( $cat['slug'] ) ) {
		$categories[ $i ]['slug'] = sanitize_title( $cat['name'] ?? '' );
	}
}

// Check if editing
$editing  = false;
$edit_cat = array( 'id' => '', 'name' => '', 'slug' => '', 'desc' => '' );
if ( $action === 'edit' && $cat_id !== '' ) {
	foreach ( $categories as $cat ) {
		if ( is_array( $cat ) && isset( $cat['id'] ) && $cat['id'] === $cat_id ) {
			$editing  = true;
			$edit_cat = wp_parse_args( $cat, $edit_cat );
			break;
		}
	}
}

// Notice from query string (legacy)
if ( empty( $notice ) && isset( $_GET['mh_saved'] ) ) {
	$notice = esc_html__( 'Changes saved.', 'memberhub' );
}
?>
<div class="mh-plan-page">

	<div class="mh-breadcrumb">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-plans' ) ); ?>"><?php esc_html_e( 'Subscriptions', 'memberhub' ); ?></a>
		<span class="mh-bc-sep">&rsaquo;</span>
		<span><?php esc_html_e( 'Categories', 'memberhub' ); ?></span>
	</div>

	<div class="mh-page-header">
		<div class="mh-page-header__info">
			<h1 class="mh-page-title"><?php esc_html_e( 'Subscription Categories', 'memberhub' ); ?></h1>
			<p class="mh-page-desc"><?php esc_html_e( 'Organize your subscriptions into categories.', 'memberhub' ); ?></p>
		</div>
	</div>

	<?php if ( ! empty( $notice ) ) : ?>
	<div class="notice notice-<?php echo esc_attr( $notice_type ); ?> is-dismissible" style="margin:0 0 16px">
		<p><?php echo esc_html( $notice ); ?></p>
	</div>
	<?php endif; ?>

	<div class="mh-plan-grid mh-plan-grid--categories">

		<!-- Add / Edit Form -->
		<div class="mh-plan-col">
			<div class="mh-card">
				<div class="mh-card-header">
					<?php echo $editing ? esc_html__( 'Edit Category', 'memberhub' ) : esc_html__( 'Add New Category', 'memberhub' ); ?>
				</div>
				<div class="mh-card-body">
					<form method="post"
						action="<?php echo esc_url( admin_url( 'admin.php?page=um-plan-categories' . ( $editing ? '&action=edit&cat_id=' . esc_attr( $cat_id ) : '' ) ) ); ?>">
						<?php wp_nonce_field( 'mh_category_action' ); ?>
						<input type="hidden" name="edit_id" value="<?php echo esc_attr( $edit_cat['id'] ); ?>">

						<div class="mh-field-group">
							<label class="mh-label mh-required" for="cat_name"><?php esc_html_e( 'Name', 'memberhub' ); ?></label>
							<input type="text" id="cat_name" name="cat_name"
								value="<?php echo esc_attr( $edit_cat['name'] ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. Premium', 'memberhub' ); ?>"
								class="mh-input" required>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="cat_slug"><?php esc_html_e( 'Slug', 'memberhub' ); ?></label>
							<input type="text" id="cat_slug" name="cat_slug"
								value="<?php echo esc_attr( $edit_cat['slug'] ); ?>"
								placeholder="<?php esc_attr_e( 'e.g. premium', 'memberhub' ); ?>"
								class="mh-input"
								data-auto="<?php echo ( '' === $edit_cat['slug'] || sanitize_title( $edit_cat['name'] ) === $edit_cat['slug'] ) ? '1' : '0'; ?>">
							<span class="mh-field-hint"><?php esc_html_e( 'Auto-generated from name if left blank.', 'memberhub' ); ?></span>
						</div>

						<div class="mh-field-group">
							<label class="mh-label" for="cat_desc"><?php esc_html_e( 'Description', 'memberhub' ); ?></label>
							<textarea id="cat_desc" name="cat_desc" rows="3"
								class="mh-textarea"><?php echo esc_textarea( $edit_cat['desc'] ?? '' ); ?></textarea>
						</div>

						<div class="mh-cat-actions">
							<button type="submit" name="mh_save_category" value="1" class="button button-primary mh-cat-submit">
								<?php echo $editing ? esc_html__( 'Update Category', 'memberhub' ) : esc_html__( 'Add Category', 'memberhub' ); ?>
							</button>
							<?php if ( $editing ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=um-plan-categories' ) ); ?>" class="button mh-cat-cancel">
								<?php esc_html_e( 'Cancel', 'memberhub' ); ?>
							</a>
							<?php endif; ?>
						</div>
					</form>
				</div>
			</div>
		</div>

		<!-- Categories Table -->
		<div class="mh-plan-col mh-plan-col--aside">
			<div class="mh-card">
				<div class="mh-card-header"><?php esc_html_e( 'All Categories', 'memberhub' ); ?></div>
				<div class="mh-card-body mh-card-body--flush">
					<?php if ( empty( $categories ) ) : ?>
					<p class="mh-empty-msg"><?php esc_html_e( 'No categories yet. Add one to get started.', 'memberhub' ); ?></p>
					<?php else : ?>
					<table class="wp-list-table widefat fixed striped mh-cat-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Name', 'memberhub' ); ?></th>
								<th><?php esc_html_e( 'Slug', 'memberhub' ); ?></th>
								<th class="mh-col-actions"><?php esc_html_e( 'Actions', 'memberhub' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $categories as $cat ) :
							if ( ! is_array( $cat ) || empty( $cat['id'] ) ) continue;
							$edit_url   = admin_url( 'admin.php?page=um-plan-categories&action=edit&cat_id=' . rawurlencode( $cat['id'] ) );
							$delete_url = wp_nonce_url(
								admin_url( 'admin.php?page=um-plan-categories&mh_delete=1&cat_id=' . rawurlencode( $cat['id'] ) ),
								'mh_delete_cat_' . $cat['id']
							);
						?>
						<tr>
							<td><strong><?php echo esc_html( $cat['name'] ); ?></strong></td>
							<td><code><?php echo esc_html( $cat['slug'] ?: '—' ); ?></code></td>
							<td>
								<a href="<?php echo esc_url( $edit_url ); ?>"><?php esc_html_e( 'Edit', 'memberhub' ); ?></a>
								<span class="mh-sep">|</span>
								<a href="<?php echo esc_url( $delete_url ); ?>"
									class="mh-link-danger"
									onclick="return confirm('<?php esc_attr_e( 'Delete this category?', 'memberhub' ); ?>')">
									<?php esc_html_e( 'Delete', 'memberhub' ); ?>
								</a>
							</td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<?php endif; ?>
				</div>
			</div>
		</div>

	</div>
</div>

<script>
(function () {
	var name = document.getElementById('cat_name');
	var slug = document.getElementById('cat_slug');
	if (!name || !slug) return;

	function slugify(v) {
		return v.toString().normalize('NFKD').replace(/[\u0300-\u036f]/g, '')
			.toLowerCase().trim()
			.replace(/[^\p{L}\p{N}\s-]/gu, '')
			.replace(/[\s_-]+/g, '-')
			.replace(/^-+|-+$/g, '');
	}

	// Keep slug in sync with the name until the user edits the slug by hand.
	name.addEventListener('input', function () {
		if (slug.dataset.auto === '1') slug.value = slugify(name.value);
	});
	slug.addEventListener('input', function () {
		slug.dataset.auto = slug.value.trim() === '' ? '1' : '0';
	});
	slug.addEventListener('blur', function () {
		if (slug.value.trim() === '') { slug.value = slugify(name.value); slug.dataset.auto = '1'; }
		else slug.value = slugify(slug.value);
	});
})();
</script>
