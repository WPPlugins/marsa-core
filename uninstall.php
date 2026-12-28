<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Forms and entries are kept unless the site owner asked for their removal under Data and privacy.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

function marsa_core_uninstall_site() {
	global $wpdb;

	foreach ( array( 'marsa_purge', 'marsa_send_hook', 'marsa_route_send', 'marsa_guest_expire', 'marsa_guest_send', 'marsa_stock_batch', 'marsa_expire_draft' ) as $marsa_core_hook ) {
		wp_unschedule_hook( $marsa_core_hook );
	}
	if ( 'yes' !== get_option( 'marsa_delete_everything' ) ) {
		return;
	}

	// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery -- One-time clean-up of this plugin's own rows. There is nothing to cache.
	foreach ( array( 'rqel_form', 'rqel_section' ) as $type ) {
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", $type ) );
		foreach ( $ids as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'rqel_entries' ) );

	// Settings stored on pages and products. Orders keep their history.
	foreach ( array(
		'_marsa_selling', '_marsa_product_studio', '_marsa_product_guide', '_marsa_service_notes', '_marsa_kit_v1',
		'_riwaqo_sections', '_riwaqo_target', '_riwaqo_handoff', '_riwaqo_hero_fields', '_riwaqo_hero_title', '_riwaqo_hero_image',
		'_riwaqo_toc', '_riwaqo_headings', '_riwaqo_before', '_riwaqo_after', '_riwaqo_project_services', '_riwaqo_project_products', '_riwaqo_snapshot',
	) as $key ) {
		delete_post_meta_by_key( $key );
	}

	$users = $wpdb->get_results( $wpdb->prepare(
		"SELECT user_id, meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s OR meta_key LIKE %s",
		$wpdb->esc_like( '_marsa_draft_' . get_current_blog_id() . '_' ) . '%',
		$wpdb->esc_like( '_marsa_watch_' ) . '%'
	) );
	foreach ( $users as $row ) {
		delete_user_meta( (int) $row->user_id, $row->meta_key );
	}

	$options = $wpdb->get_col( $wpdb->prepare(
		"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( 'marsa_guest_' ) . '%',
		$wpdb->esc_like( 'marsa_shop_' ) . '%',
		$wpdb->esc_like( 'marsa_desk_' ) . '%'
	) );
	// phpcs:enable WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery

	$options = array_merge( $options, array(
		'marsa_agency', 'marsa_agency_locks', 'marsa_bump', 'marsa_checkout_layout', 'marsa_classic_company', 'marsa_classic_phone',
		'marsa_disabled_modules', 'marsa_express', 'marsa_flow_schema', 'marsa_more', 'marsa_panel_hidden', 'marsa_receipt',
		'marsa_retention', 'marsa_turnstile', 'marsa_turnstile_notice', 'riwaqo_direct_checkout', 'rqel_schema', 'marsa_delete_everything',
	) );
	foreach ( $options as $name ) {
		delete_option( $name );
	}
}

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $marsa_core_site ) {
		switch_to_blog( $marsa_core_site );
		marsa_core_uninstall_site();
		restore_current_blog();
	}
} else {
	marsa_core_uninstall_site();
}
