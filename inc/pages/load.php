<?php
/**
 * Page sections, project links and design history.
 *
 * Content lives in the plugin, so it survives a change of theme. Version 1.0.0 of the Marsa theme
 * shipped these tools itself. While that version is active, it keeps handling them.
 */
namespace Marsa\Pages;

defined( 'ABSPATH' ) || exit;

function start() {
	if ( function_exists( 'marsa_collection_box_register' ) || ( function_exists( 'marsa_core_module' ) && ! \marsa_core_module( 'pages' ) ) ) {
		return;
	}
	foreach ( array( 'sections', 'editor', 'links' ) as $part ) {
		require_once __DIR__ . '/' . $part . '.php';
	}
	add_filter( 'the_content', __NAMESPACE__ . '\\project_context' );
	add_filter( 'marsa_client_mode', static function ( $limited, $page ) {
		return $limited || client_mode( $page );
	}, 10, 2 );
	if ( in_marsa() ) {
		require_once __DIR__ . '/history.php';
		add_action( 'marsa_page_sections', __NAMESPACE__ . '\\render_page' );
		add_action( 'marsa_project_links', __NAMESPACE__ . '\\render_project_links' );
		add_action( 'marsa_workspace_panels', __NAMESPACE__ . '\\layout_panel' );
		add_action( 'marsa_workspace_after', __NAMESPACE__ . '\\review_panel' );
		add_action( 'admin_post_marsa_save_layout', __NAMESPACE__ . '\\save_layout' );
		return;
	}
	add_filter( 'the_content', __NAMESPACE__ . '\\append_sections', 20 );
	add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\other_theme_assets' );
}
add_action( 'after_setup_theme', __NAMESPACE__ . '\\start', 5 );

function in_marsa() {
	return 'marsa' === get_template();
}

/** Rows of one page, with the earlier before and after images of a project turned into a comparison. */
function page_rows( $page ) {
	$rows = clean_rows( get_post_meta( $page, '_riwaqo_sections', true ) );
	if ( 'templates/project.php' === get_page_template_slug( $page ) && ! in_array( 'compare', array_column( $rows, 'type' ), true ) ) {
		$before = absint( get_post_meta( $page, '_riwaqo_before', true ) );
		$after = absint( get_post_meta( $page, '_riwaqo_after', true ) );
		if ( wp_attachment_is_image( $before ) && wp_attachment_is_image( $after ) ) {
			array_unshift( $rows, array( 'type' => 'compare', 'title' => '', 'terms' => array(), 'image' => $before, 'after' => $after ) );
		}
	}
	return $rows;
}

function render_page( $page ) {
	foreach ( page_rows( absint( $page ) ) as $row ) {
		section( $row );
	}
}

/** Other themes have no Marsa page template, so the sections follow the page content. */
function append_sections( $content ) {
	if ( ! is_page() || ! in_the_loop() || ! is_main_query() || post_password_required() ) {
		return $content;
	}
	$page = get_the_ID();
	if ( $page !== get_queried_object_id() || ! has_page_data( $page ) ) {
		return $content;
	}
	ob_start();
	render_page( $page );
	render_project_links( $page );
	return $content . ob_get_clean();
}

function has_page_data( $page ) {
	foreach ( array( '_riwaqo_sections', '_riwaqo_project_services', '_riwaqo_project_products' ) as $key ) {
		if ( get_post_meta( $page, $key, true ) ) {
			return true;
		}
	}
	return false;
}

/** The Marsa theme always offers these tools. Elsewhere they appear only on pages that already use them. */
function editable( $page ) {
	return in_marsa() || has_page_data( $page );
}

function other_theme_assets() {
	if ( is_page() && has_page_data( get_queried_object_id() ) ) {
		wp_enqueue_style( 'marsa-core-pages', MARSA_CORE_URL . 'assets/pages/sections.css', array(), '1.0.0' );
		wp_enqueue_script( 'marsa-core-pages', MARSA_CORE_URL . 'assets/pages/sections.js', array(), '1.0.0', true );
	}
}

/** Stylesheets that make a section preview look like the site. */
function preview_styles() {
	if ( ! in_marsa() ) {
		return array( MARSA_CORE_URL . 'assets/pages/sections.css' );
	}
	$base = get_template_directory_uri();
	return array( $base . '/style.css', $base . '/assets/fonts/alexandria.css', $base . '/assets/studio.css', $base . '/assets/collection.css', $base . '/assets/launch.css' );
}

function arrow() {
	if ( function_exists( 'marsa_icon' ) ) {
		\marsa_icon( 'arrow' );
		return;
	}
	echo '<svg class="rq-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true" focusable="false"><path d="M5 19 19 5M7 5h12v12"/></svg>';
}

/** Black or white, whichever reads better on the given color. */
function contrast( $color ) {
	if ( function_exists( 'marsa_contrast' ) ) {
		return \marsa_contrast( $color );
	}
	list( $r, $g, $b ) = sscanf( $color, '#%02x%02x%02x' ) + array( 0, 0, 0 );
	return ( $r * 299 + $g * 587 + $b * 114 ) / 1000 > 140 ? '#000000' : '#ffffff';
}

/** Supply one feature's data before its script, without overwriting other features. */
function script_data( $handle, $key, $data ) {
	$json = wp_json_encode( array( $key => $data ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	if ( false !== $json ) {
		wp_add_inline_script( $handle, 'window.Marsa=Object.assign(window.Marsa||{},' . $json . ');', 'before' );
	}
}

function image_field( $page, $key, $label ) {
	$image = absint( get_post_meta( $page, '_riwaqo_' . $key, true ) );
	?>
	<div class="marsa-core-image-field">
		<p><strong><?php echo esc_html( $label ); ?></strong></p>
		<input type="hidden" name="<?php echo esc_attr( 'marsa_' . $key ); ?>" value="<?php echo esc_attr( $image ); ?>">
		<div data-rq-preview><?php echo wp_get_attachment_image( $image, 'thumbnail' ); ?></div>
		<button type="button" class="button" data-rq-select aria-label="<?php echo esc_attr( $label ); ?>"><?php esc_html_e( 'Choose image', 'marsa-core' ); ?></button>
		<button type="button" class="button-link" data-rq-clear><?php esc_html_e( 'Remove image', 'marsa-core' ); ?></button>
	</div>
	<?php
}

/** Section editor on the theme's design screen, for the page chosen there. */
function layout_panel( $page ) {
	?>
	<section class="rq-workspace-panel rq-workspace-layout"><h2><?php esc_html_e( 'Page layout editor', 'marsa-core' ); ?></h2>
	<form method="get" action="<?php echo esc_url( admin_url( 'themes.php' ) ); ?>"><input type="hidden" name="page" value="marsa-workspace">
	<label class="screen-reader-text" for="marsa_page"><?php esc_html_e( 'Choose a page', 'marsa-core' ); ?></label>
	<?php wp_dropdown_pages( array( 'name' => 'marsa_page', 'selected' => absint( $page ), 'show_option_none' => esc_html__( 'Choose a page', 'marsa-core' ) ) ); ?>
	<button class="button"><?php esc_html_e( 'Open layout editor', 'marsa-core' ); ?></button></form>
	<?php if ( $page && 'page' === get_post_type( $page ) && current_user_can( 'edit_post', $page ) ) : ?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="marsa_save_layout"><input type="hidden" name="marsa_page" value="<?php echo absint( $page ); ?>">
	<?php wp_nonce_field( 'marsa_layout_' . $page, 'marsa_layout_nonce' ); collection_box( get_post( $page ) ); ?>
	<p><button class="button button-primary"><?php esc_html_e( 'Save page layout', 'marsa-core' ); ?></button></p></form>
	<?php endif; ?>
	</section>
	<?php
}

function save_layout() {
	$id = absint( $_POST['marsa_page'] ?? 0 );
	check_admin_referer( 'marsa_layout_' . $id, 'marsa_layout_nonce' );
	if ( ! $id || 'page' !== get_post_type( $id ) || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_post', $id ) ) {
		wp_die( esc_html__( 'Access denied.', 'marsa-core' ), '', array( 'response' => 403 ) );
	}
	collection_save( $id );
	wp_safe_redirect( add_query_arg( array( 'page' => 'marsa-workspace', 'marsa_page' => $id ), admin_url( 'themes.php' ) ) );
	exit;
}

/** Tell the visitor and the site owner which project an enquiry refers to. */
function project_context( $content ) {
	if ( ! is_page() || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public view context, resolved to a published page below.
	$id = absint( $_GET['marsa_project'] ?? $_GET['riwaqo_project'] ?? 0 );
	if ( ! $id ) {
		return $content;
	}
	$destination = absint( get_post_meta( $id, '_riwaqo_target', true ) ) ?: absint( get_theme_mod( 'marsa_project_contact' ) );
	if ( 'templates/project.php' !== get_page_template_slug( $id ) || ! public_item( $id ) || get_queried_object_id() !== $destination ) {
		return $content;
	}
	return '<p class="rq-project-context">' . esc_html__( 'Project enquiry', 'marsa-core' ) . ' · <a href="' . esc_url( get_permalink( $id ) ) . '">' . esc_html( get_the_title( $id ) ) . '</a></p>' . $content;
}
