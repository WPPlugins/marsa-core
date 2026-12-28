<?php
/** Named design snapshots and private comparison views for the Marsa theme. */
namespace Marsa\Pages;

defined( 'ABSPATH' ) || exit;

function history_keys() {
	return array(
		'header' => array( 'marsa_header', 'marsa_shop_header', 'marsa_header_layout', 'marsa_header_mobile', 'marsa_header_regions', 'marsa_header_brand', 'marsa_header_search', 'marsa_header_order', 'marsa_header_shop_layout', 'marsa_header_cart', 'marsa_contact_label', 'marsa_contact_url', 'marsa_scroll', 'custom_logo' ),
		'brand' => array( 'marsa_ink', 'marsa_accent', 'marsa_paper', 'marsa_onbrand', 'marsa_hover', 'marsa_pressed', 'marsa_width', 'marsa_base_size', 'marsa_leading', 'marsa_type', 'marsa_skin', 'marsa_auto_palette' ),
		'page' => array( '_riwaqo_sections', '_riwaqo_target', '_riwaqo_hero_title', '_riwaqo_hero_image', '_riwaqo_mobile_cover', '_riwaqo_before', '_riwaqo_after', '_riwaqo_toc', '_riwaqo_headings', '_riwaqo_header', '_riwaqo_footer', '_riwaqo_handoff', '_riwaqo_hero_fields', '_wp_page_template', '_thumbnail_id' ),
	);
}
function snapshot( $id ) {
	$fields = history_keys();
	$mods = get_theme_mods() ?: array();
	$data = array( 'page' => array() );
	foreach ( array( 'brand', 'header' ) as $scope ) { $data[ $scope ] = array_intersect_key( $mods, array_flip( $fields[ $scope ] ) ); }
	foreach ( $fields['page'] as $key ) {
		if ( metadata_exists( 'post', $id, $key ) ) { $data['page'][ $key ] = get_post_meta( $id, $key, true ); }
	}
	return $data;
}
function find_snapshot( $page, $key ) {
	foreach ( get_post_meta( $page, '_riwaqo_snapshot', false ) as $entry ) {
		if ( $key === $entry['key'] ) {
			foreach ( array( 'header', 'brand' ) as $scope ) {
				$stored = (array) ( $entry['design'][ $scope ] ?? array() );
				$entry['design'][ $scope ] = array_intersect_key( $stored + ( class_exists( '\\Marsa\\Migration' ) ? \Marsa\Migration::settings( $stored ) : array() ), array_flip( history_keys()[ $scope ] ) );
			}
			return $entry;
		}
	}
	return null;
}
function store_snapshot( $page, $name ) {
	$entry = array( 'key' => wp_generate_uuid4(), 'name' => $name, 'date' => time(), 'design' => snapshot( $page ) );
	return add_post_meta( $page, '_riwaqo_snapshot', wp_slash( $entry ) );
}
function history_action() {
	$id = absint( $_POST['marsa_page'] ?? 0 );
	check_admin_referer( 'marsa_history_' . $id );
	if ( ! $id || 'page' !== get_post_type( $id ) || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_post', $id ) ) { wp_die( esc_html__( 'Access denied.', 'marsa-core' ) ); }
	$mode = sanitize_key( wp_unslash( $_POST['marsa_mode'] ?? '' ) );
	if ( 'save' === $mode ) {
		$name = sanitize_text_field( wp_unslash( $_POST['marsa_name'] ?? '' ) );
		if ( ! $name || ! store_snapshot( $id, wp_html_excerpt( $name, 100 ) ) ) { wp_die( esc_html__( 'Give the snapshot a name.', 'marsa-core' ) ); }
	} else {
		$entry = find_snapshot( $id, sanitize_key( $_POST['marsa_key'] ?? '' ) );
		if ( ! $entry ) { wp_die( esc_html__( 'Snapshot unavailable.', 'marsa-core' ) ); }
		if ( 'restore' === $mode ) {
			$scope = sanitize_key( $_POST['marsa_scope'] ?? '' );
			$groups = history_keys();
			if ( ! isset( $groups[ $scope ] ) ) { wp_die( esc_html__( 'Choose what to restore.', 'marsa-core' ) ); }
			foreach ( $groups[ $scope ] as $key ) {
				$exists = array_key_exists( $key, $entry['design'][ $scope ] );
				if ( 'page' === $scope ) {
					if ( $exists ) { update_post_meta( $id, $key, wp_slash( $entry['design'][ $scope ][ $key ] ) ); } else { delete_post_meta( $id, $key ); }
				} elseif ( $exists ) { set_theme_mod( $key, $entry['design'][ $scope ][ $key ] ); } else { remove_theme_mod( $key ); }
			}
		}
	}
	$url = add_query_arg( array( 'page' => 'marsa-workspace', 'marsa_page' => $id, 'marsa_history_done' => $mode ), admin_url( 'themes.php' ) );
	wp_safe_redirect( $url . '#rq-history' ); exit;
}
add_action( 'admin_post_marsa_history', __NAMESPACE__ . '\\history_action' );

function private_view_url( $url, $page, $key ) {
	return add_query_arg( array( 'marsa_view' => $key, 'marsa_owner' => $page, 'marsa_view_nonce' => wp_create_nonce( 'marsa_view_' . $page . '_' . $key ) ), $url );
}
function private_view() {
	if ( empty( $_GET['marsa_view'] ) || ! current_user_can( 'edit_theme_options' ) ) { return; }
	$id = absint( $_GET['marsa_owner'] ?? 0 );
	$key = sanitize_key( wp_unslash( $_GET['marsa_view'] ) );
	if ( ! current_user_can( 'edit_post', $id ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['marsa_view_nonce'] ?? '' ) ), 'marsa_view_' . $id . '_' . $key ) ) { return; }
	nocache_headers();
	if ( 'current' !== $key ) {
		$entry = find_snapshot( $id, $key );
		if ( ! $entry ) { return; }
		$groups = history_keys();
		add_filter( 'option_theme_mods_' . get_stylesheet(), static function( $mods ) use ( $groups, $entry ) {
			foreach ( array( 'brand', 'header' ) as $scope ) { $mods = array_replace( array_diff_key( (array) $mods, array_flip( $groups[ $scope ] ) ), $entry['design'][ $scope ] ); }
			return $mods;
		} );
		add_filter( 'get_post_metadata', static function( $value, $object, $meta_key, $single ) use ( $id, $groups, $entry ) {
			if ( $id !== (int) $object || ! in_array( $meta_key, $groups['page'], true ) ) { return $value; }
			if ( ! array_key_exists( $meta_key, $entry['design']['page'] ) ) { return $single ? '' : array(); }
			$previous = $entry['design']['page'][ $meta_key ];
			return $single && ! is_array( $previous ) ? $previous : array( $previous );
		}, 10, 4 );
	}
	if ( ! empty( $_GET['marsa_sample'] ) ) {
		add_action( 'wp_body_open', __NAMESPACE__ . '\\sample_strip', 6 );
	}
}
add_action( 'template_redirect', __NAMESPACE__ . '\\private_view', 0 );
function sample_strip() {
	$product = function_exists( 'wc_get_product' ) && is_singular( 'product' ) ? wc_get_product( get_queried_object_id() ) : false;
	if ( ! $product && function_exists( 'wc_get_products' ) ) {
		$items = wc_get_products( array( 'limit' => 1, 'status' => 'publish', 'visibility' => 'visible' ) );
		$product = $items ? reset( $items ) : false;
	}
	?>
	<aside class="rq-stress"><strong><?php esc_html_e( 'Layout test sample', 'marsa-core' ); ?></strong><div>
	<?php if ( $product && ! post_password_required( $product->get_id() ) ) { echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'rq-stress-image', 'alt' => '' ) ) ); } ?>
	<h2><?php esc_html_e( 'Hand-finished modular lounge chair with interchangeable cushions and an extended warranty', 'marsa-core' ); ?></h2>
	<p><del><?php echo function_exists( 'wc_price' ) ? wp_kses_post( wc_price( 12950 ) ) : '12,950.00'; ?></del> <ins><?php echo function_exists( 'wc_price' ) ? wp_kses_post( wc_price( 9750 ) ) : '9,750.00'; ?></ins></p><button type="button"><?php esc_html_e( 'Choose options', 'marsa-core' ); ?></button>
	</div></aside><?php
}
function review_panel( $page ) {
	if ( ! $page ) { $page = absint( get_option( 'page_on_front' ) ); }
	if ( ! $page || 'page' !== get_post_type( $page ) || ! current_user_can( 'edit_post', $page ) ) { return; }
	$url = get_permalink( $page );
	$entries = array_reverse( get_post_meta( $page, '_riwaqo_snapshot', false ) );
	?><section class="rq-workspace-panel rq-review" id="rq-history"><h2><?php esc_html_e( 'Design history and previews', 'marsa-core' ); ?></h2>
	<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Shows a fixed message after a redirect.
	if ( isset( $_GET['marsa_history_done'] ) ) : ?><p role="status"><?php esc_html_e( 'Design history updated.', 'marsa-core' ); ?></p><?php endif; ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="marsa_history"><input type="hidden" name="marsa_page" value="<?php echo absint( $page ); ?>"><input type="hidden" name="marsa_mode" value="save"><?php wp_nonce_field( 'marsa_history_' . $page ); ?>
	<label><?php esc_html_e( 'Snapshot name', 'marsa-core' ); ?> <input name="marsa_name" maxlength="100" required></label> <button class="button"><?php esc_html_e( 'Save current design', 'marsa-core' ); ?></button></form>
	<?php if ( $entries ) : ?><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="marsa_history"><input type="hidden" name="marsa_page" value="<?php echo absint( $page ); ?>"><input type="hidden" name="marsa_mode" value="restore"><?php wp_nonce_field( 'marsa_history_' . $page, '_wpnonce', false ); ?>
	<label><?php esc_html_e( 'Saved design', 'marsa-core' ); ?> <select name="marsa_key" id="rq-snapshot"><?php foreach ( $entries as $entry ) : ?><option value="<?php echo esc_attr( $entry['key'] ); ?>" data-url="<?php echo esc_url( private_view_url( $url, $page, $entry['key'] ) ); ?>"><?php echo esc_html( $entry['name'] . ' · ' . wp_date( 'Y-m-d H:i', $entry['date'] ) ); ?></option><?php endforeach; ?></select></label>
	<label><?php esc_html_e( 'Restore only', 'marsa-core' ); ?> <select name="marsa_scope"><option value="header"><?php esc_html_e( 'Header', 'marsa-core' ); ?></option><option value="brand"><?php esc_html_e( 'Brand and typography', 'marsa-core' ); ?></option><option value="page"><?php esc_html_e( 'Page layout', 'marsa-core' ); ?></option></select></label>
	<button class="button"><?php esc_html_e( 'Restore selection', 'marsa-core' ); ?></button></form><?php endif; ?>
	<?php
	$targets = array( array( get_the_title( $page ), $url ) );
	foreach ( function_exists( 'marsa_handoff_product_samples' ) ? \marsa_handoff_product_samples() : array() as $sample ) { $targets[] = $sample; }
	$arabic = in_array( 'ar', get_available_languages(), true ) || 'ar' === get_locale();
	?>
	<p><label><?php esc_html_e( 'Preview page or product', 'marsa-core' ); ?> <select id="rq-review-target"><?php foreach ( $targets as $target ) :
		$link = private_view_url( $target[1], $page, 'current' ); ?>
	<option data-ar="<?php echo esc_url( \marsa_handoff_preview_url( $link, 'ar' ) ); ?>" data-en="<?php echo esc_url( \marsa_handoff_preview_url( $link, 'en_US' ) ); ?>"><?php echo esc_html( $target[0] ); ?></option><?php endforeach; ?></select></label>
	<label><input type="checkbox" id="rq-stress"><?php esc_html_e( 'Test long text and sale prices', 'marsa-core' ); ?></label></p>
	<?php if ( $arabic ) : ?><button class="button" type="button" data-rq-review="languages"><?php esc_html_e( 'Compare Arabic and English', 'marsa-core' ); ?></button><?php else : ?><p><?php esc_html_e( 'Install the Arabic WordPress language pack to enable both previews.', 'marsa-core' ); ?></p><?php endif; ?>
	<?php if ( $entries ) : ?><button class="button" type="button" data-rq-review="history"><?php esc_html_e( 'Compare saved and current design', 'marsa-core' ); ?></button><?php endif; ?>
	<div id="rq-review-frames" data-current="<?php echo esc_url( private_view_url( $url, $page, 'current' ) ); ?>" data-old="<?php esc_attr_e( 'Saved design', 'marsa-core' ); ?>" data-new="<?php esc_attr_e( 'Current design', 'marsa-core' ); ?>"></div></section><?php
}
