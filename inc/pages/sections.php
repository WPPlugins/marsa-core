<?php
/** Ordered page sections: data, validation and output. */
namespace Marsa\Pages;

defined( 'ABSPATH' ) || exit;

function layouts() {
	return array( 'tiles' => __( 'Category tiles', 'marsa-core' ), 'rail' => __( 'Product carousel', 'marsa-core' ), 'feature' => __( 'Gallery carousel', 'marsa-core' ), 'compact' => __( 'Compact carousel', 'marsa-core' ), 'scene' => __( 'Shop the picture', 'marsa-core' ), 'compare' => __( 'Before and after', 'marsa-core' ), 'cta' => __( 'Contact panel', 'marsa-core' ), 'shared' => __( 'Linked section', 'marsa-core' ), 'pages' => __( 'Linked pages', 'marsa-core' ) );
}
function public_item( $id ) {
	$post = get_post( absint( $id ) );
	if ( ! $id || ! $post || 'publish' !== $post->post_status || $post->post_password || ! in_array( $post->post_type, array( 'page', 'product' ), true ) ) {
		return false;
	}
	if ( 'product' === $post->post_type ) {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( $post->ID ) : false;
		if ( ! $product || ! $product->is_visible() ) { return false; }
	}
	return $post;
}
function card_action( $product ) {
	// WooCommerce's button template reads the current product from this global. Put it back afterwards.
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	$old = isset( $GLOBALS['product'] ) ? $GLOBALS['product'] : null;
	$GLOBALS['product'] = $product;
	woocommerce_template_loop_add_to_cart( array( 'aria-describedby_text' => '' ) );
	$GLOBALS['product'] = $old;
	// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
}
function card( $product ) {
	$id = $product->get_id(); ?>
	<article class="rq-item">
	<a class="rq-item-image" href="<?php echo esc_url( $product->get_permalink() ); ?>" aria-label="<?php echo esc_attr( $product->get_name() ); ?>"><?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?></a>
	<div class="rq-item-info"><h3><a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a></h3>
	<?php do_action( 'marsa_card_details', $product ); ?>
	<div class="rq-purchase"><span class="price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span><?php card_action( $product ); ?></div></div>
	</article>
	<?php
}
function section( $row ) {
	$local_uid = $row['uid'] ?? '';
	if ( 'shared' === $row['type'] ) {
		$row = resolve_section( $row );
		if ( ! $row ) { return; }
	}
	$type = $row['type'];
	$commerce = in_array( $type, array( 'rail', 'feature', 'compact', 'tiles' ), true );
	if ( $commerce && ! function_exists( 'wc_get_products' ) ) { return; }
	$terms = $row['terms'];
	$rail = in_array( $type, array( 'rail', 'feature', 'compact' ), true );
	if ( $rail ) {
		$tax = WC()->query->get_tax_query();
		if ( $terms ) { $tax[] = array( 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => $terms ); }
		$query = new \WP_Query( array( 'post_type' => 'product', 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => $row['count'] ?? 16, 'no_found_rows' => true, 'tax_query' => $tax ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		$products = array();
		foreach ( $query->posts as $entry ) {
			$product = wc_get_product( $entry->ID );
			if ( $product && $product->is_visible() ) { $products[] = $product; }
		}
		if ( ! $products ) { return; }
	} elseif ( 'tiles' === $type ) {
		$args = array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => 12 );
		if ( $terms ) { $args['include'] = $terms; $args['orderby'] = 'include'; }
		$categories = get_terms( $args );
		if ( ! $categories || is_wp_error( $categories ) ) { return; }
	} elseif ( 'compare' === $type && ( ! wp_attachment_is_image( $row['image'] ) || ! wp_attachment_is_image( $row['after'] ) ) ) { return;
	} elseif ( 'scene' === $type && ! wp_attachment_is_image( $row['image'] ) ) { return; }
	$id = wp_unique_id( 'marsa-collection-' );
	$layouts = layouts(); ?>
	<section data-rq-uid="<?php echo esc_attr( $local_uid ); ?>" <?php echo mobile_attributes( $row ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by helper. ?> class="rq-composed-collection rq-layout-<?php echo esc_attr( $type ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>">
	<div class="rq-section-head marsa-section-head"><h2 id="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $row['title'] ?: $layouts[ $type ] ); ?></h2>
	<?php if ( $rail ) : ?><div class="rq-arrows"><button type="button" data-step="-1" aria-label="<?php esc_attr_e( 'Previous products', 'marsa-core' ); ?>">&#8592;</button><button type="button" data-step="1" aria-label="<?php esc_attr_e( 'Next products', 'marsa-core' ); ?>">&#8594;</button></div><?php endif; ?></div>
	<?php if ( $rail ) : ?><div class="rq-track" tabindex="0" role="region" aria-labelledby="<?php echo esc_attr( $id ); ?>"><?php foreach ( $products as $product ) { card( $product ); } ?></div>
	<?php elseif ( 'tiles' === $type ) : ?><div class="rq-tiles"><?php foreach ( $categories as $term ) :
		$link = get_term_link( $term ); if ( is_wp_error( $link ) ) { continue; } ?>
		<a class="rq-tile" href="<?php echo esc_url( $link ); ?>"><?php echo wp_get_attachment_image( get_term_meta( $term->term_id, 'thumbnail_id', true ), 'large', false, array( 'alt' => '' ) ); ?><span><?php echo esc_html( $term->name ); ?></span><i aria-hidden="true"><?php arrow(); ?></i></a>
	<?php endforeach; ?></div>
	<?php elseif ( 'scene' === $type ) : ?><div class="rq-composed-scene"><?php echo wp_get_attachment_image( $row['image'], 'full' ); ?>
	<?php foreach ( $row['points'] as $point ) :
		$item = public_item( $point['id'] ); if ( ! $item ) { continue; }
		$product = 'product' === $item->post_type ? wc_get_product( $item->ID ) : false; ?>
		<details class="rq-pin" style="--x:<?php echo absint( $point['x'] ); ?>%;--y:<?php echo absint( $point['y'] ); ?>%"><summary aria-label="<?php echo esc_attr( $item->post_title ); ?>">+</summary>
		<div class="rq-pin-card"><?php echo get_the_post_thumbnail( $item, 'thumbnail', array( 'alt' => '' ) ); ?><a href="<?php echo esc_url( get_permalink( $item ) ); ?>"><?php echo esc_html( $item->post_title ); ?></a><?php if ( $product ) : ?><span><?php echo wp_kses_post( $product->get_price_html() ); ?></span><?php card_action( $product ); endif; ?></div></details>
	<?php endforeach; ?></div>
	<?php elseif ( 'compare' === $type ) : ?><div class="rq-composed-compare"><?php echo wp_get_attachment_image( $row['after'], 'full' ); ?><div class="rq-before"><?php echo wp_get_attachment_image( $row['image'], 'full' ); ?></div><span class="rq-old"><?php esc_html_e( 'Before', 'marsa-core' ); ?></span><span class="rq-new"><?php esc_html_e( 'After', 'marsa-core' ); ?></span><input type="range" min="0" max="100" value="50" aria-label="<?php esc_attr_e( 'Compare the two images', 'marsa-core' ); ?>"></div>
	<?php elseif ( 'cta' === $type ) : ?>
	<div class="rq-contact-panel"><?php if ( $row['image'] ) { echo wp_get_attachment_image( $row['image'], 'large' ); } ?><div><p><?php echo esc_html( $row['copy'] ); ?></p><?php if ( $row['url'] && $row['label'] ) : ?><a class="rq-cta" href="<?php echo esc_url( $row['url'] ); ?>"><?php echo esc_html( $row['label'] ); ?></a><?php endif; ?></div></div>
	<?php elseif ( 'pages' === $type ) : ?><div class="rq-linked"><?php foreach ( $row['points'] as $point ) :
		$item = public_item( $point['id'] ); if ( ! $item ) { continue; } ?>
		<a href="<?php echo esc_url( get_permalink( $item ) ); ?>"><?php echo get_the_post_thumbnail( $item, 'medium_large' ); ?><strong><?php echo esc_html( $item->post_title ); ?></strong><span aria-hidden="true"><?php arrow(); ?></span></a>
	<?php endforeach; ?></div><?php endif; ?></section><?php
}
function clean_rows( $rows ) {
	$clean = array();
	$seen = array();
	foreach ( array_slice( (array) $rows, 0, 32 ) as $row ) {
		if ( ! is_array( $row ) || ! is_string( $row['type'] ?? null ) || ! isset( layouts()[ $row['type'] ?? '' ] ) ) { continue; }
		$points = array();
		foreach ( array_slice( (array) ( $row['points'] ?? array() ), 0, 20 ) as $pin ) {
			if ( ! is_array( $pin ) || empty( $pin['id'] ) ) { continue; }
			$points[] = array( 'id' => absint( $pin['id'] ), 'x' => min( 100, absint( $pin['x'] ?? 50 ) ), 'y' => min( 100, absint( $pin['y'] ?? 50 ) ) );
		}
		$fields = section_fields( $row, count( $clean ) );
		while ( isset( $seen[ $fields['uid'] ] ) ) { $fields['uid'] = md5( $fields['uid'] . ':' . count( $clean ) ); }
		$seen[ $fields['uid'] ] = true;
		$clean[] = array( 'type' => $row['type'], 'title' => sanitize_text_field( $row['title'] ?? '' ), 'terms' => array_values( array_filter( array_map( 'absint', (array) ( $row['terms'] ?? array() ) ) ) ), 'image' => absint( $row['image'] ?? 0 ), 'after' => absint( $row['after'] ?? 0 ), 'points' => $points ) + $fields;
	}
	return $clean;
}

function client_mode( $id ) {
	return ! current_user_can( 'edit_theme_options' ) && (bool) get_post_meta( $id, '_riwaqo_handoff', true );
}

function section_fields( $row, $position ) {
	$uid = sanitize_key( $row['uid'] ?? '' );
	$fields = array( 'title', 'image', 'after', 'terms', 'count', 'copy', 'url', 'label' );
	return array(
		'uid'     => $uid ?: md5( $position . wp_json_encode( $row ) ),
		'origin'  => absint( $row['origin'] ?? 0 ),
		'source'  => sanitize_key( $row['source'] ?? '' ),
		'allowed' => array_values( array_intersect( $fields, (array) ( $row['allowed'] ?? array() ) ) ),
		'count'   => max( 1, min( 24, (int) ( $row['count'] ?? 16 ) ) ),
		'columns' => min( 3, absint( $row['columns'] ?? 0 ) ),
		'gap'     => max( -1, min( 32, (int) ( $row['gap'] ?? -1 ) ) ),
		'ratio'   => in_array( $row['ratio'] ?? '', array( '1/1', '4/5', '16/9' ), true ) ? $row['ratio'] : '',
		'copy'    => sanitize_textarea_field( $row['copy'] ?? '' ),
		'url'     => esc_url_raw( $row['url'] ?? '' ),
		'label'   => sanitize_text_field( $row['label'] ?? '' ),
	);
}

function resolve_section( $row ) {
	$page = public_item( $row['origin'] );
	if ( ! $page || 'page' !== $page->post_type ) { return null; }
	foreach ( clean_rows( get_post_meta( $page->ID, '_riwaqo_sections', true ) ) as $source ) {
		if ( $source['uid'] === $row['source'] && 'shared' !== $source['type'] ) {
			if ( '' !== $row['title'] ) { $source['title'] = $row['title']; }
			return $source;
		}
	}
	return null;
}

function client_changes( $id, $incoming ) {
	$by_id = array_column( $incoming, null, 'uid' );
	$rows = clean_rows( get_post_meta( $id, '_riwaqo_sections', true ) );
	foreach ( $rows as &$row ) {
		$changes = $by_id[ $row['uid'] ] ?? array();
		foreach ( $row['allowed'] as $key ) {
			if ( array_key_exists( $key, $changes ) ) { $row[ $key ] = $changes[ $key ]; }
		}
	}
	return $rows;
}

function mobile_attributes( $row ) {
	$css = array();
	if ( ! empty( $row['columns'] ) ) { $css[] = '--rq-columns:' . absint( $row['columns'] ); }
	if ( isset( $row['gap'] ) && $row['gap'] >= 0 ) { $css[] = '--rq-mobile-gap:' . absint( $row['gap'] ) . 'px'; }
	if ( ! empty( $row['ratio'] ) ) { $css[] = '--rq-mobile-ratio:' . $row['ratio']; }
	return $css ? 'style="' . esc_attr( implode( ';', $css ) ) . '" data-rq-mobile="' . ( empty( $row['columns'] ) ? 'auto' : 'columns' ) . '"' . ( ! empty( $row['ratio'] ) ? ' data-rq-ratio' : '' ) : '';
}
