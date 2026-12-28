<?php
/** Services and products linked to a project page. */
namespace Marsa\Pages;

defined( 'ABSPATH' ) || exit;

/**
 * Normalize an ordered, bounded list of IDs from the editor or stored metadata.
 *
 * @param mixed $value Comma-separated IDs or stored array.
 * @return int[]
 */
function project_link_ids( $value ) {
	if ( is_string( $value ) ) {
		$value = preg_split( '/[\s,،]+/u', substr( $value, 0, 300 ), 12, PREG_SPLIT_NO_EMPTY );
	}
	if ( ! is_array( $value ) ) {
		return array();
	}
	$ids = array();
	foreach ( array_slice( $value, 0, 12 ) as $item ) {
		if ( ( is_int( $item ) || is_string( $item ) ) && preg_match( '/^[0-9]{1,12}$/D', (string) $item ) ) {
			$id = absint( $item );
			if ( $id ) {
				$ids[ $id ] = $id;
			}
		}
	}
	return array_slice( array_values( $ids ), 0, 6 );
}

/**
 * A published target without a password, never the project page itself.
 *
 * @param int    $id      Target ID.
 * @param string $type    Exact target post type.
 * @param int    $project Project ID.
 * @return WP_Post|null
 */
function project_link_target( $id, $type, $project ) {
	$post = $id !== $project ? get_post( $id ) : null;
	return $post && $type === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password ? $post : null;
}

/**
 * Resolve a product in the public catalog, not a draft, variation, or hidden item.
 *
 * @param int $id      Product ID.
 * @param int $project Project ID.
 * @return WC_Product|false
 */
function project_product( $id, $project ) {
	if ( ! function_exists( 'wc_get_product' ) || ! project_link_target( $id, 'product', $project ) ) {
		return false;
	}
	$product = wc_get_product( $id );
	if ( ! $product || ! in_array( $product->get_catalog_visibility(), array( 'visible', 'catalog' ), true ) ) {
		return false;
	}
	return $product;
}

function add_project_links_box( $post ) {
	if ( ! editable( $post->ID ) || client_mode( $post->ID ) ) { return; }
	add_meta_box( 'marsa-project-links', __( 'Marsa project links', 'marsa-core' ), __NAMESPACE__ . '\\project_links_box', 'page', 'normal', 'low' );
}
add_action( 'add_meta_boxes_page', __NAMESPACE__ . '\\add_project_links_box' );

/** Render the ID fields and optional search enhancements in the Page editor. */
function project_links_box( $post ) {
	wp_nonce_field( 'marsa_project_links', 'marsa_project_links_nonce' );
	$types = array(
		'page' => array(
			'meta'  => '_riwaqo_project_services',
			'label' => __( 'Service pages', 'marsa-core' ),
		),
	);
	if ( function_exists( 'wc_get_product' ) ) {
		$types['product'] = array(
			'meta'  => '_riwaqo_project_products',
			'label' => __( 'Featured products', 'marsa-core' ),
		);
	}
	?>
	<p><?php esc_html_e( 'On the Project case study template, show up to six service pages and six WooCommerce products in the order you choose.', 'marsa-core' ); ?></p>
	<p><?php esc_html_e( 'Only published, unprotected pages and public catalog products appear on the site.', 'marsa-core' ); ?></p>
	<?php foreach ( $types as $type => $field ) : ?>
		<div class="rq-link-admin" data-rq-link-kind="<?php echo esc_attr( $type ); ?>" data-project="<?php echo esc_attr( $post->ID ); ?>"
			data-empty="<?php esc_attr_e( 'No matches found.', 'marsa-core' ); ?>" data-error="<?php esc_attr_e( 'Search unavailable. Enter IDs below.', 'marsa-core' ); ?>"
			data-added="<?php esc_attr_e( 'Item linked.', 'marsa-core' ); ?>" data-full="<?php esc_attr_e( 'Six items are already linked. Remove an ID first.', 'marsa-core' ); ?>"
			data-existing="<?php esc_attr_e( 'This item is already linked.', 'marsa-core' ); ?>" data-searching="<?php esc_attr_e( 'Searching…', 'marsa-core' ); ?>">
			<h4><?php echo esc_html( $field['label'] ); ?></h4>
			<div class="rq-link-search" hidden>
				<p>
					<label for="<?php echo esc_attr( 'rq-project-search-' . $type ); ?>">
					<?php
					/* translators: %s: type of related item, e.g. service pages. */
					printf( esc_html__( 'Search: %s', 'marsa-core' ), esc_html( $field['label'] ) );
					?>
					</label>
					<input type="search" id="<?php echo esc_attr( 'rq-project-search-' . $type ); ?>" autocomplete="off" class="regular-text">
				</p>
				<p class="rq-link-status" role="status"></p>
				<ul class="rq-link-matches" aria-label="<?php esc_attr_e( 'Matching items', 'marsa-core' ); ?>"></ul>
			</div>
			<p>
				<label for="<?php echo esc_attr( 'rq-project-ids-' . $type ); ?>">
				<?php
				/* translators: %s: type of related item, e.g. service pages. */
				printf( esc_html__( 'IDs: %s', 'marsa-core' ), esc_html( $field['label'] ) );
				?>
				</label>
				<input id="<?php echo esc_attr( 'rq-project-ids-' . $type ); ?>" class="regular-text rq-link-ids" type="text"
					name="<?php echo esc_attr( 'marsa_project_ids_' . $type ); ?>" maxlength="90"
					value="<?php echo esc_attr( implode( ', ', project_link_ids( get_post_meta( $post->ID, $field['meta'], true ) ) ) ); ?>">
				<span class="description"><?php esc_html_e( 'Separate IDs with commas. To unlink an item, delete its ID and save the page.', 'marsa-core' ); ?></span>
			</p>
		</div>
	<?php endforeach;
}

function project_links_admin_assets( $hook ) {
	$screen = get_current_screen();
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! $screen || 'page' !== $screen->post_type || ! editable( absint( get_the_ID() ) ) ) {
		return;
	}
	wp_enqueue_script( 'marsa-project-links', MARSA_CORE_URL . 'assets/pages/project-links.js', array( 'wp-api-fetch' ), '1.0.0', true );
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\project_links_admin_assets' );

function save_project_links( $project ) {
	if ( client_mode( $project ) ) { return; }
	if ( ! isset( $_POST['marsa_project_links_nonce'] ) || ! is_string( $_POST['marsa_project_links_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['marsa_project_links_nonce'] ) ), 'marsa_project_links' ) || ! current_user_can( 'edit_post', $project ) || wp_is_post_autosave( $project ) || wp_is_post_revision( $project ) ) {
		return;
	}
	foreach ( array( 'page' => '_riwaqo_project_services', 'product' => '_riwaqo_project_products' ) as $type => $meta ) {
		$key = 'marsa_project_ids_' . $type;
		if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) || ( 'product' === $type && ! function_exists( 'wc_get_product' ) ) ) {
			continue;
		}
		$ids = project_link_ids( sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
		$ids = array_values(
			array_filter(
				$ids,
				static function ( $id ) use ( $type, $project ) {
					return 'product' === $type ? project_product( $id, $project ) : project_link_target( $id, 'page', $project );
				}
			)
		);
		if ( $ids ) {
			update_post_meta( $project, $meta, $ids );
		} else {
			delete_post_meta( $project, $meta );
		}
	}
}
add_action( 'save_post_page', __NAMESPACE__ . '\\save_project_links' );

/** Display the chosen services and products between the story and the enquiry CTA. */
function render_project_links( $project ) {
	$services = array();
	foreach ( project_link_ids( get_post_meta( $project, '_riwaqo_project_services', true ) ) as $id ) {
		$service = project_link_target( $id, 'page', $project );
		if ( $service ) {
			$services[] = $service;
		}
	}
	$products = array();
	if ( function_exists( 'wc_get_product' ) ) {
		foreach ( project_link_ids( get_post_meta( $project, '_riwaqo_project_products', true ) ) as $id ) {
			$product = project_product( $id, $project );
			if ( $product && $product->is_visible() ) {
				$products[] = $product;
			}
		}
	}
	if ( ! $services && ! $products ) {
		return;
	}
	?>
	<div class="rq-project-links">
		<?php if ( $services ) : ?>
			<section class="rq-project-services" aria-labelledby="rq-project-services-title">
				<p class="rq-eyebrow"><?php esc_html_e( 'Behind the project', 'marsa-core' ); ?></p>
				<h2 id="rq-project-services-title"><?php esc_html_e( 'Services used in this project', 'marsa-core' ); ?></h2>
				<ul>
					<?php foreach ( $services as $service ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $service ) ); ?>"><?php echo esc_html( get_the_title( $service ) ?: __( 'Untitled page', 'marsa-core' ) ); ?><span aria-hidden="true">&larr;</span></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
		<?php if ( $products ) : ?>
			<section class="rq-project-products" aria-labelledby="rq-project-products-title">
				<p class="rq-eyebrow"><?php esc_html_e( 'From the store', 'marsa-core' ); ?></p>
				<h2 id="rq-project-products-title"><?php esc_html_e( 'Products featured in this project', 'marsa-core' ); ?></h2>
				<ul class="rq-project-product-grid">
					<?php foreach ( $products as $product ) : ?>
						<li class="rq-project-product">
							<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ) ); ?>
							<div class="rq-project-product-copy">
								<h3><?php echo esc_html( $product->get_name() ); ?></h3>
								<?php $price = $product->get_price_html(); ?>
								<?php if ( '' !== $price ) : ?><div class="rq-project-price"><?php echo wp_kses_post( $price ); ?></div><?php endif; ?>
								<?php
								$availability = $product->get_availability();
								if ( ! empty( $availability['availability'] ) ) :
									?>
									<p class="rq-project-availability"><?php echo esc_html( $availability['availability'] ); ?></p>
								<?php elseif ( $product->is_in_stock() && $product->is_type( 'simple' ) && $product->is_purchasable() ) : ?>
									<p class="rq-project-availability"><?php esc_html_e( 'In stock', 'marsa-core' ); ?></p>
								<?php endif; ?>
								<a class="rq-project-product-link" href="<?php echo esc_url( $product->get_permalink() ); ?>">
									<?php esc_html_e( 'View product', 'marsa-core' ); ?>
									<span class="screen-reader-text"><?php echo esc_html( $product->get_name() ); ?></span>
								</a>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
	</div>
	<?php
}
