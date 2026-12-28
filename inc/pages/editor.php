<?php
/** Section editor, client permissions and page navigation settings. */
namespace Marsa\Pages;

defined( 'ABSPATH' ) || exit;

function collection_box_register( $post ) {
	if ( ! editable( $post->ID ) ) { return; }
	add_meta_box( 'marsa-collections', __( 'Marsa sections', 'marsa-core' ), __NAMESPACE__ . '\\collection_box', 'page', 'normal', 'high' );
}
add_action( 'add_meta_boxes_page', __NAMESPACE__ . '\\collection_box_register' );

function collection_box( $post ) {
	$rows = clean_rows( get_post_meta( $post->ID, '_riwaqo_sections', true ) );
	$terms = taxonomy_exists( 'product_cat' ) ? get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) ) : array();
	$images = $names = array();
	foreach ( $rows as $row ) {
		foreach ( array_filter( array( $row['image'], $row['after'] ) ) as $id ) { $images[ $id ] = wp_get_attachment_image_url( $id, 'medium' ); }
		foreach ( $row['points'] as $point ) { $names[ $point['id'] ] = get_the_title( $point['id'] ); }
	}
	wp_nonce_field( 'marsa_sections', 'marsa_sections_nonce' );
	handoff_controls( $post );
	?>
	<p><?php esc_html_e( 'Choose the Collection storefront, Service studio or Project case study page template. The title, excerpt and featured image form the hero. Page content appears above the ordered sections.', 'marsa-core' ); ?></p>
	<?php if ( ! client_mode( $post->ID ) || in_array( 'url', (array) get_post_meta( $post->ID, '_riwaqo_hero_fields', true ), true ) ) : ?>
	<label><?php esc_html_e( 'Hero button destination', 'marsa-core' ); ?>
	<?php wp_dropdown_pages( array( 'name' => 'marsa_target', 'selected' => absint( get_post_meta( $post->ID, '_riwaqo_target', true ) ), 'show_option_none' => esc_html__( 'Default', 'marsa-core' ), 'option_none_value' => 0 ) ); ?></label>
	<?php endif; ?>
	<?php if ( ! client_mode( $post->ID ) ) : ?><template id="rq-source-pages"><?php wp_dropdown_pages( array( 'name' => 'rq_source', 'show_option_none' => esc_html__( 'Choose a page', 'marsa-core' ) ) ); ?></template><?php endif; ?>
	<div id="marsa-composer" data-page="<?php echo absint( $post->ID ); ?>" data-restricted="<?php echo client_mode( $post->ID ) ? '1' : '0'; ?>" data-designer="<?php echo current_user_can( 'edit_theme_options' ) ? '1' : '0'; ?>"  data-layouts="<?php echo esc_attr( wp_json_encode( layouts() ) ); ?>" data-terms="<?php echo esc_attr( wp_json_encode( is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name', 'term_id' ) ) ); ?>" data-images="<?php echo esc_attr( wp_json_encode( $images ) ); ?>" data-names="<?php echo esc_attr( wp_json_encode( $names ) ); ?>"></div>
	<input type="hidden" id="marsa-rows" name="marsa_rows" value="<?php echo esc_attr( wp_json_encode( $rows ) ); ?>">
	<?php
}
function collection_save( $id ) {
	if ( ! isset( $_POST['marsa_sections_nonce'], $_POST['marsa_rows'] ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['marsa_sections_nonce'] ) ), 'marsa_sections' ) ) { return; }
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON. The helper rejects control characters and clean_rows() validates every field.
	$rows = json_decode( \marsa_core_json_input( wp_unslash( $_POST['marsa_rows'] ) ), true );
	if ( ! is_array( $rows ) ) { return; }
	$rows = clean_rows( $rows );
	$restricted = client_mode( $id );
	if ( $restricted ) {
		$rows = client_changes( $id, $rows );
	}
	update_post_meta( $id, '_riwaqo_sections', wp_slash( $rows ) );
	$input = array(
		'handoff'     => isset( $_POST['marsa_handoff'] ) ? 1 : 0,
		'toc'         => isset( $_POST['marsa_toc'] ) ? 1 : 0,
		'hero_fields' => isset( $_POST['marsa_hero_fields'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['marsa_hero_fields'] ) ) : array(),
		'hero_title'  => isset( $_POST['marsa_hero_title'] ) ? sanitize_text_field( wp_unslash( $_POST['marsa_hero_title'] ) ) : null,
		'hero_image'  => isset( $_POST['marsa_hero_image'] ) ? absint( $_POST['marsa_hero_image'] ) : null,
		'before'      => isset( $_POST['marsa_before'] ) ? absint( $_POST['marsa_before'] ) : null,
		'after'       => isset( $_POST['marsa_after'] ) ? absint( $_POST['marsa_after'] ) : null,
		'headings'    => isset( $_POST['marsa_headings'] ) ? sanitize_textarea_field( wp_unslash( $_POST['marsa_headings'] ) ) : null,
		'target'      => isset( $_POST['marsa_target'] ) ? absint( $_POST['marsa_target'] ) : null,
	);
	save_page_controls( $id, $input );
}
add_action( 'save_post_page', __NAMESPACE__ . '\\collection_save' );

function editor_assets( $hook ) {
	if ( 'appearance_page_marsa-workspace' !== $hook && ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'page' !== get_current_screen()->post_type || ! editable( absint( get_the_ID() ) ) ) ) { return; }
	wp_enqueue_media();
	wp_enqueue_script( 'marsa-composer', MARSA_CORE_URL . 'assets/pages/composer.js', array( 'media-editor' ), '1.0.0-studio4', true );
	script_data( 'marsa-composer', 'composer', array(
		'nonce' => wp_create_nonce( 'marsa_find_items' ), 'add' => __( 'Add section', 'marsa-core' ), 'title' => __( 'Section heading', 'marsa-core' ), 'categories' => __( 'Categories (no selection shows all)', 'marsa-core' ),
		'image' => __( 'Choose image', 'marsa-core' ), 'after' => __( 'Choose after image', 'marsa-core' ), 'search' => __( 'Find a product or page', 'marsa-core' ), 'up' => __( 'Move up', 'marsa-core' ), 'down' => __( 'Move down', 'marsa-core' ), 'remove' => __( 'Remove', 'marsa-core' ), 'pins' => __( 'Select a point, then click its position on the image or enter X and Y percentages.', 'marsa-core' ),
	) );
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\editor_assets' );

function find_items() {
	check_ajax_referer( 'marsa_find_items', 'nonce' );
	if ( ! current_user_can( 'edit_pages' ) ) { wp_send_json_error( null, 403 ); }
	$term = sanitize_text_field( wp_unslash( $_GET['term'] ?? '' ) );
	$items = get_posts( array( 's' => $term, 'post_type' => array( 'page', 'product' ), 'post_status' => 'publish', 'has_password' => false, 'posts_per_page' => 20 ) );
	$result = array();
	foreach ( $items as $item ) { $result[] = array( 'id' => $item->ID, 'name' => $item->post_title ); }
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_marsa_find_items', __NAMESPACE__ . '\\find_items' );







function handoff_controls( $post ) {
	$designer = current_user_can( 'edit_theme_options' );
	$allowed = (array) get_post_meta( $post->ID, '_riwaqo_hero_fields', true );
	if ( $designer ) {
		?>
		<details class="rq-editor-tools"><summary><?php esc_html_e( 'Client editing permissions', 'marsa-core' ); ?></summary>
		<label><input type="checkbox" name="marsa_handoff" value="1" <?php checked( get_post_meta( $post->ID, '_riwaqo_handoff', true ) ); ?>> <?php esc_html_e( 'Limit page editors to the selected Marsa fields', 'marsa-core' ); ?></label>
		<p><?php esc_html_e( 'Editable hero fields', 'marsa-core' ); ?></p>
		<?php foreach ( array( 'title' => __( 'Heading', 'marsa-core' ), 'image' => __( 'Cover image', 'marsa-core' ), 'url' => __( 'Button destination', 'marsa-core' ) ) as $key => $label ) : ?>
		<label><input type="checkbox" name="marsa_hero_fields[]" value="<?php echo esc_attr( $key ); ?>" <?php checked( in_array( $key, $allowed, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
		<?php endforeach; ?></details>
		<?php
	}
	if ( ! client_mode( $post->ID ) || in_array( 'title', $allowed, true ) ) {
		?><p><label><?php esc_html_e( 'Hero heading override', 'marsa-core' ); ?> <input name="marsa_hero_title" value="<?php echo esc_attr( get_post_meta( $post->ID, '_riwaqo_hero_title', true ) ); ?>"></label></p><?php
	}
	if ( ! client_mode( $post->ID ) || in_array( 'image', $allowed, true ) ) {
		image_field( $post->ID, 'hero_image', __( 'Hero image override', 'marsa-core' ) );
	}
	if ( ! client_mode( $post->ID ) ) {
		echo '<details class="rq-editor-tools"><summary>' . esc_html__( 'Before and after images for the Project case study template', 'marsa-core' ) . '</summary>';
		image_field( $post->ID, 'before', __( 'Before image', 'marsa-core' ) );
		image_field( $post->ID, 'after', __( 'After image', 'marsa-core' ) );
		echo '</details>';
		?><details class="rq-editor-tools"><summary><?php esc_html_e( 'Service page navigation', 'marsa-core' ); ?></summary><label><input type="checkbox" name="marsa_toc" value="1" <?php checked( get_post_meta( $post->ID, '_riwaqo_toc', true ) ); ?>> <?php esc_html_e( 'Show the service index', 'marsa-core' ); ?></label><p><label><?php esc_html_e( 'Headings to include, one per line. Leave blank for all H2 and H3 headings.', 'marsa-core' ); ?><br><textarea name="marsa_headings" rows="3" id="marsa-headings"><?php echo esc_textarea( get_post_meta( $post->ID, '_riwaqo_headings', true ) ); ?></textarea></label></p><button type="button" class="button" id="rq-heading-picker" data-url="<?php echo esc_url( get_permalink( $post ) ); ?>"><?php esc_html_e( 'Choose headings from the page', 'marsa-core' ); ?></button><div id="rq-heading-list" aria-live="polite" data-empty="<?php esc_attr_e( 'No headings found on the saved page.', 'marsa-core' ); ?>"></div></details><?php
	}

}

/** Store the page fields. The caller has checked the nonce and the right to edit this page. */
function save_page_controls( $id, $input ) {
	if ( current_user_can( 'edit_theme_options' ) ) {
		update_post_meta( $id, '_riwaqo_handoff', $input['handoff'] );
		update_post_meta( $id, '_riwaqo_hero_fields', array_values( array_intersect( array( 'title', 'image', 'url' ), $input['hero_fields'] ) ) );
	}
	$restricted = client_mode( $id );
	$fields = (array) get_post_meta( $id, '_riwaqo_hero_fields', true );
	$allowed = static function ( $name ) use ( $restricted, $fields ) {
		return ! $restricted || in_array( $name, $fields, true );
	};
	if ( null !== $input['hero_title'] && $allowed( 'title' ) ) {
		update_post_meta( $id, '_riwaqo_hero_title', wp_slash( $input['hero_title'] ) );
	}
	if ( null !== $input['hero_image'] && $allowed( 'image' ) && ( ! $input['hero_image'] || wp_attachment_is_image( $input['hero_image'] ) ) ) {
		update_post_meta( $id, '_riwaqo_hero_image', $input['hero_image'] );
	}
	if ( null !== $input['target'] && $allowed( 'url' ) ) {
		update_post_meta( $id, '_riwaqo_target', $input['target'] );
	}
	if ( $restricted ) {
		return;
	}
	foreach ( array( 'before', 'after' ) as $field ) {
		if ( 0 === $input[ $field ] ) {
			delete_post_meta( $id, '_riwaqo_' . $field );
		} elseif ( $input[ $field ] && wp_attachment_is_image( $input[ $field ] ) ) {
			update_post_meta( $id, '_riwaqo_' . $field, $input[ $field ] );
		}
	}
	if ( null !== $input['headings'] ) {
		update_post_meta( $id, '_riwaqo_toc', $input['toc'] );
		update_post_meta( $id, '_riwaqo_headings', wp_slash( $input['headings'] ) );
	}
}

function section_request( $id ) {
	if ( ! $id || 'page' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error( null, 403 ); }
}

function source_rows() {
	check_ajax_referer( 'marsa_section_tools', 'nonce' );
	$id = absint( $_POST['page'] ?? 0 );
	section_request( $id );
	$source = absint( $_POST['source'] ?? 0 );
	if ( $id === $source || ! current_user_can( 'edit_post', $source ) || 'page' !== get_post_type( $source ) || ! public_item( $source ) ) { wp_send_json_error( null, 403 ); }
	$rows = clean_rows( get_post_meta( $source, '_riwaqo_sections', true ) );
	wp_send_json_success( array_values( array_filter( $rows, static function( $row ) { return 'shared' !== $row['type']; } ) ) );
}
add_action( 'wp_ajax_marsa_source_rows', __NAMESPACE__ . '\\source_rows' );

function slider_preview() {
	check_ajax_referer( 'marsa_section_tools', 'nonce' );
	section_request( absint( $_POST['page'] ?? 0 ) );
	if ( ! function_exists( 'wc_get_products' ) ) { wp_send_json_success( array() ); }
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON. The helper rejects control characters and clean_rows() validates every field.
	$rows = clean_rows( array( json_decode( \marsa_core_json_input( wp_unslash( $_POST['row'] ?? '' ) ), true ) ) );
	if ( ! $rows ) { wp_send_json_error(); }
	$row = $rows[0];
	$row['count'] = min( 4, $row['count'] );
	$result = array();
	foreach ( array( 'rail', 'feature', 'compact' ) as $type ) {
		$row['type'] = $type;
		ob_start();
		section( $row );
		$result[ $type ] = ob_get_clean();
	}
	wp_send_json_success( $result );
}
add_action( 'wp_ajax_marsa_slider_preview', __NAMESPACE__ . '\\slider_preview' );

function tools_assets( $hook ) {
	$screen = get_current_screen();
	$editor = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && 'page' === $screen->post_type && editable( absint( get_the_ID() ) );
	if ( ! $editor && 'appearance_page_marsa-workspace' !== $hook ) { return; }
	wp_enqueue_style( 'marsa-section-tools', MARSA_CORE_URL . 'assets/pages/section-tools.css', array(), '1.0.0-studio4' );
	wp_enqueue_script( 'marsa-core-image-field', MARSA_CORE_URL . 'assets/pages/image-field.js', array( 'media-editor' ), '1.0.0', true );
	if ( 'appearance_page_marsa-workspace' === $hook ) { wp_enqueue_script( 'marsa-core-history', MARSA_CORE_URL . 'assets/pages/history.js', array(), '1.0.0', true ); }
	wp_enqueue_script( 'marsa-section-tools', MARSA_CORE_URL . 'assets/pages/section-tools.js', array(), '1.0.0-studio4', true );
	script_data( 'marsa-composer', 'sectionTools', array(
		'nonce' => wp_create_nonce( 'marsa_section_tools' ),
		'styles' => preview_styles(),
		'ink' => sanitize_hex_color( get_theme_mod( 'marsa_ink' ) ) ?: '#1f1f1f',
		'accent' => sanitize_hex_color( get_theme_mod( 'marsa_accent' ) ) ?: '#c9a36a',
		'buy' => sanitize_html_class( get_theme_mod( 'marsa_buy', get_theme_mod( 'marsa_cart', 'solid' ) ) ),
		'on' => contrast( sanitize_hex_color( get_theme_mod( 'marsa_ink' ) ) ?: '#1f1f1f' ),
		'labels' => array(
			'title' => __( 'Section heading', 'marsa-core' ),
			'image' => __( 'Image', 'marsa-core' ),
			'after' => __( 'After image', 'marsa-core' ),
			'terms' => __( 'Product categories', 'marsa-core' ),
			'count' => __( 'Number of products', 'marsa-core' ),
			'copy' => __( 'Description', 'marsa-core' ),
			'url' => __( 'Button URL', 'marsa-core' ),
			'label' => __( 'Button text', 'marsa-core' ),
			'permissions' => __( 'Fields the client can edit', 'marsa-core' ),
			'columns' => __( 'Cards per mobile screen', 'marsa-core' ),
			'gap' => __( 'Mobile spacing in pixels', 'marsa-core' ),
			'ratio' => __( 'Mobile image ratio', 'marsa-core' ),
			'default' => __( 'Theme default', 'marsa-core' ),
			'preview' => __( 'Preview with store products', 'marsa-core' ),
			'choose' => __( 'Use this layout', 'marsa-core' ),
			'empty' => __( 'No matching products or sections.', 'marsa-core' ),
			'error' => __( 'Could not load this preview. Try again.', 'marsa-core' ),
			'override' => __( 'Local title override (optional)', 'marsa-core' ),
			'locked' => __( 'Layout managed by the designer', 'marsa-core' ),
			'source' => __( 'Copy from a page', 'marsa-core' ),
			'load' => __( 'Find sections', 'marsa-core' ),
			'linked' => __( 'Insert linked section', 'marsa-core' ),
			'independent' => __( 'Insert independent copy', 'marsa-core' ),
			'desktop' => __( 'Desktop', 'marsa-core' ),
			'mobile' => __( 'Mobile', 'marsa-core' ),
		),
	) );
}
add_action( 'admin_enqueue_scripts', __NAMESPACE__ . '\\tools_assets', 22 );
