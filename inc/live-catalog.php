<?php
/** Enhance standard shop navigation only on compatible Marsa archive pages. */
namespace Marsa\Shop;
defined( 'ABSPATH' ) || exit;
add_action( 'wp_enqueue_scripts', static function() {
	if ( 'marsa' !== get_template() || ! ( is_shop() || is_product_taxonomy() ) || is_customize_preview() || 'yes' !== get_option( 'marsa_shop_live_catalog', 'yes' ) ) { return; }
	wp_enqueue_script( 'marsa-live-catalog', MARSA_CORE_URL . 'assets/live-catalog.js', array(), '1.0.0-catalog1', true );
	wp_enqueue_style( 'marsa-live-catalog', MARSA_CORE_URL . 'assets/live-catalog.css', array(), '1.0.0-catalog1' );
	wp_localize_script( 'marsa-live-catalog', 'marsaArchiveLabels', array(
		'loading' => __( 'Updating products…', 'marsa-core' ),
		'updated' => __( 'Products updated.', 'marsa-core' ),
		'failed' => __( 'The catalog could not be refreshed.', 'marsa-core' ),
		'retry' => __( 'Try again', 'marsa-core' ),
		'open' => __( 'Open the page', 'marsa-core' ),
	) );
}, 32 );
