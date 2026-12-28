<?php
/** Product measurements, video and per-attribute styling for the WooCommerce editor. */
namespace Marsa\ProductStudio;
defined( 'ABSPATH' ) || exit;

const META = '_marsa_product_studio';
function settings( $product ) {
	return (array) $product->get_meta( META, true ) + array(
		'chart' => array(), 'note' => '', 'unit' => '', 'video' => 0, 'transcript' => '', 'attributes' => array(),
	);
}
function choices( $product ) {
	$result = array();
	if ( ! $product instanceof \WC_Product_Variable ) { return $result; }
	foreach ( $product->get_variation_attributes() as $name => $values ) {
		if ( ! $values || count( $values ) > 36 ) { continue; }
		$list = array();
		foreach ( $values as $value ) {
			$term = taxonomy_exists( $name ) ? get_term_by( 'slug', $value, $name ) : false;
			$list[ md5( (string) $value ) ] = array( (string) $value, $term ? $term->name : $value );
		}
		$result[ md5( $name ) ] = array( $name, $list );
	}
	return $result;
}

function valid_media( $id, $kind ) {
	if ( ! is_scalar( $id ) || ! absint( $id ) ) { return false; }
	$post = get_post( absint( $id ) );
	if ( ! $post || 'attachment' !== $post->post_type || ! in_array( $post->post_status, array( 'inherit', 'publish' ), true ) || $post->post_password ) { return false; }
	$allowed = 'video' === $kind ? array( 'video/mp4', 'video/webm', 'video/ogg' ) : array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif' );
	return in_array( $post->post_mime_type, $allowed, true ) && wp_get_attachment_url( $post->ID );
}

add_filter( 'woocommerce_product_data_tabs', static function( $tabs ) {
	$tabs['marsa_studio'] = array( 'label' => __( 'Marsa · Product details', 'marsa-core' ), 'target' => 'marsa_product_panel', 'priority' => 68, 'class' => array() );
	return $tabs;
} );
add_action( 'admin_enqueue_scripts', static function( $page ) {
	if ( ! in_array( $page, array( 'post.php', 'post-new.php' ), true ) || 'product' !== get_current_screen()->post_type ) { return; }
	wp_enqueue_media();
	wp_enqueue_style( 'marsa-product-editor', MARSA_CORE_URL . 'assets/product-editor.css', array(), '1.0.0-products1' );
	wp_enqueue_script( 'marsa-product-editor', MARSA_CORE_URL . 'assets/product-editor.js', array(), '1.0.0-products1', true );
	wp_localize_script( 'marsa-product-editor', 'marsaProductEditor', array(
		'pick' => __( 'Use this file', 'marsa-core' ),
		/* translators: 1: row number, 2: column number. */
		'cell' => __( 'Row %1$d, column %2$d', 'marsa-core' ),
		'row' => __( 'Delete row', 'marsa-core' ), 'column' => __( 'Delete column', 'marsa-core' ),
		'limit' => __( 'Maximum 40 rows and 10 columns, including headings.', 'marsa-core' ),
	) );
} );

function picker( $name, $id, $kind ) {
	$valid = valid_media( $id, $kind );
	?>
	<span class="mp-picker" data-kind="<?php echo esc_attr( $kind ); ?>">
		<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo absint( $id ); ?>">
		<img src="<?php echo esc_url( $valid && 'image' === $kind ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '' ); ?>" alt="" <?php if ( ! $valid || 'image' !== $kind ) { echo 'hidden'; } ?>>
		<span><?php echo $valid ? esc_html( wp_basename( wp_get_attachment_url( $id ) ) ) : ''; ?></span>
		<button type="button" class="button mp-pick"><?php echo 'video' === $kind ? esc_html__( 'Choose video', 'marsa-core' ) : esc_html__( 'Choose image', 'marsa-core' ); ?></button>
		<button type="button" class="button-link-delete mp-remove" <?php if ( ! $id ) { echo 'hidden'; } ?>><?php esc_html_e( 'Remove', 'marsa-core' ); ?></button>
	</span>
	<?php
}

add_action( 'woocommerce_product_data_panels', static function() {
	global $product_object;
	if ( ! $product_object instanceof \WC_Product ) { return; }
	$data = settings( $product_object );
	$choices = choices( $product_object );
	?>
	<div id="marsa_product_panel" class="panel woocommerce_options_panel hidden">
		<?php wp_nonce_field( 'marsa_product_' . $product_object->get_id(), 'marsa_product_nonce' ); ?>
		<h3><?php esc_html_e( 'Size guide', 'marsa-core' ); ?></h3>
		<div><?php esc_html_e( 'Paste cells from a spreadsheet or type below. Use the first row for headings and the first column for sizes. Leave the table empty to hide it.', 'marsa-core' ); ?></div>
		<textarea id="mp-tsv" name="marsa_details[chart]" rows="5" aria-label="<?php esc_attr_e( 'Size guide', 'marsa-core' ); ?>"><?php echo esc_textarea( implode( "\n", array_map( static function( $row ) { return implode( "\t", $row ); }, $data['chart'] ) ) ); ?></textarea>
		<div id="mp-grid"></div>
		<div class="mp-actions"><button type="button" class="button" id="mp-row"><?php esc_html_e( 'Add row', 'marsa-core' ); ?></button>
		<button type="button" class="button" id="mp-col"><?php esc_html_e( 'Add column', 'marsa-core' ); ?></button>
		<select name="marsa_details[unit]" aria-label="<?php esc_attr_e( 'Measurement unit', 'marsa-core' ); ?>">
		<?php foreach ( array( '' => __( 'No conversion', 'marsa-core' ), 'cm' => __( 'Centimetres', 'marsa-core' ), 'in' => __( 'Inches', 'marsa-core' ) ) as $key => $title ) { ?>
			<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $data['unit'] ); ?>><?php echo esc_html( $title ); ?></option>
		<?php } ?>
		</select></div>
		<div role="alert" id="mp-alert"></div>
		<label><?php esc_html_e( 'How to measure', 'marsa-core' ); ?><textarea name="marsa_details[note]" rows="2" maxlength="800"><?php echo esc_textarea( $data['note'] ); ?></textarea></label>
		<h3><?php esc_html_e( 'Product video', 'marsa-core' ); ?></h3>
		<div>MP4 · WebM · Ogg</div>
		<?php picker( 'marsa_details[video]', $data['video'], 'video' ); ?>
		<label><?php esc_html_e( 'Video transcript', 'marsa-core' ); ?><textarea name="marsa_details[transcript]" rows="3" maxlength="8000"><?php echo esc_textarea( $data['transcript'] ); ?></textarea></label>
		<div class="show_if_variable">
		<h3><?php esc_html_e( 'Variation swatches', 'marsa-core' ); ?></h3>
		<div><?php esc_html_e( 'Save the variations and reload first. The Marsa theme supports up to 36 choices per attribute. Unassigned options display their names.', 'marsa-core' ); ?></div>
		<?php foreach ( $choices as $key => list( $name, $list ) ) :
			$setting = $data['attributes'][ $key ] ?? array();
			$prefix = 'marsa_details[attributes][' . $key . ']';
			?>
			<div class="mp-attribute">
			<label><?php echo esc_html( wc_attribute_label( $name, $product_object ) ); ?>
			<select name="<?php echo esc_attr( $prefix ); ?>[mode]">
			<?php foreach ( array( 'auto' => __( 'Automatic', 'marsa-core' ), 'select' => __( 'Dropdown', 'marsa-core' ), 'size' => __( 'Size buttons', 'marsa-core' ), 'color' => __( 'Color swatches', 'marsa-core' ), 'image' => __( 'Image swatches', 'marsa-core' ) ) as $mode => $text ) { ?>
				<option value="<?php echo esc_attr( $mode ); ?>" <?php selected( $mode, $setting['mode'] ?? 'auto' ); ?>><?php echo esc_html( $text ); ?></option>
			<?php } ?>
			</select></label>
			<?php foreach ( $list as $id => list( $value, $text ) ) :
				$ref = $prefix . '[options][' . $id . ']';
				$entry = $setting['options'][ $id ] ?? array();
				?>
				<div class="mp-option"><b><?php echo esc_html( $text ); ?></b>
					<input type="text" dir="ltr" class="mp-color" name="<?php echo esc_attr( $ref ); ?>[color]" value="<?php echo esc_attr( $entry['color'] ?? '' ); ?>" placeholder="#224488" maxlength="7" aria-label="<?php echo esc_attr( $text ); ?>">
					<input type="color" aria-label="<?php echo esc_attr( $text ); ?>" value="<?php echo esc_attr( $entry['color'] ?? '#224488' ); ?>">
					<?php picker( $ref . '[image]', $entry['image'] ?? 0, 'image' ); ?>
				</div>
			<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
		</div>
		<input type="hidden" name="marsa_details[end]" value="1">
	</div>
	<?php
} );

/** Reject a truncated submission, preserving previously saved settings. */
function parse_chart( $text ) {
	if ( ! is_string( $text ) || strlen( $text ) > 72000 ) { return false; }
	if ( '' === trim( $text ) ) { return array(); }
	$rows = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
		if ( '' === trim( $line ) ) { continue; }
		$cells = array_map( 'sanitize_text_field', explode( "\t", $line ) );
		if ( count( $cells ) > 10 || count( $rows ) >= 40 ) { return false; }
		foreach ( $cells as $cell ) { if ( mb_strlen( $cell ) > 60 ) { return false; } }
		$rows[] = $cells;
	}
	if ( count( $rows ) < 2 || count( $rows[0] ) < 2 ) { return false; }
	$width = max( array_map( 'count', $rows ) );
	while ( $width > 0 && ! array_filter( array_column( $rows, $width - 1 ), 'strlen' ) ) { --$width; }
	if ( $width < 2 ) { return false; }
	foreach ( $rows as $i => $row ) {
		$row = array_pad( array_slice( $row, 0, $width ), $width, '' );
		if ( '' === $row[0] || ( ! $i && in_array( '', $row, true ) ) || ! array_filter( array_slice( $row, 1 ), 'strlen' ) ) { return false; }
		$rows[ $i ] = $row;
	}
	return $rows;
}
add_action( 'woocommerce_admin_process_product_object', static function( $product ) {
	$id = $product->get_id();
	if ( ! current_user_can( 'edit_post', $id ) || ! isset( $_POST['marsa_product_nonce'], $_POST['marsa_details'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['marsa_product_nonce'] ) ), 'marsa_product_' . $id ) ) { return; }
	$raw = map_deep( wp_unslash( $_POST['marsa_details'] ), 'sanitize_textarea_field' );
	if ( ! is_array( $raw ) || empty( $raw['end'] ) ) {
		\WC_Admin_Meta_Boxes::add_error( __( 'Incomplete submission. Previous Marsa details were retained.', 'marsa-core' ) );
		return;
	}
	$data = settings( $product );
	$chart = parse_chart( $raw['chart'] ?? null );
	if ( false === $chart ) {
		\WC_Admin_Meta_Boxes::add_error( __( 'Check the size guide headings and measurements. The previous table was retained.', 'marsa-core' ) );
	} else {
		$data['chart'] = $chart;
		$data['unit'] = in_array( $raw['unit'] ?? '', array( 'cm', 'in' ), true ) ? $raw['unit'] : '';
		$data['note'] = mb_substr( sanitize_textarea_field( $raw['note'] ?? '' ), 0, 800 );
	}
	$video = $raw['video'] ?? '';
	if ( empty( $video ) || ( valid_media( $video, 'video' ) && current_user_can( 'read_post', absint( $video ) ) ) ) {
		$data['video'] = absint( $video );
		$data['transcript'] = mb_substr( sanitize_textarea_field( $raw['transcript'] ?? '' ), 0, 8000 );
	} else { \WC_Admin_Meta_Boxes::add_error( __( 'Select a supported video from the media library.', 'marsa-core' ) ); }
	foreach ( choices( $product ) as $key => list( $name, $list ) ) {
		$input = $raw['attributes'][ $key ] ?? null;
		if ( ! is_array( $input ) || ! in_array( $input['mode'] ?? '', array( 'auto', 'image', 'size', 'select', 'color' ), true ) ) { continue; }
		$setting = array( 'mode' => $input['mode'], 'options' => array() );
		foreach ( $list as $index => $pair ) {
			$option = $input['options'][ $index ] ?? array();
			$color = sanitize_hex_color( sanitize_text_field( $option['color'] ?? '' ) );
			if ( $color ) { $setting['options'][ $index ]['color'] = $color; }
			$image = $option['image'] ?? 0;
			if ( valid_media( $image, 'image' ) && current_user_can( 'read_post', absint( $image ) ) ) { $setting['options'][ $index ]['image'] = absint( $image ); }
		}
		$data['attributes'][ $key ] = $setting;
	}
	$product->update_meta_data( META, $data );
} );

/** Use the WooCommerce select value as the source of truth for price, stock and ordering. */
add_filter( 'woocommerce_dropdown_variation_attribute_options_html', static function( $html, $args ) {
	$product = $args['product'] ?? null;
	if ( ! $product instanceof \WC_Product_Variable || 'marsa' !== get_template() ) { return $html; }
	$name = $args['attribute'] ?? '';
	$saved = settings( $product )['attributes'][ md5( $name ) ] ?? array();
	if ( empty( $saved['mode'] ) || 'auto' === $saved['mode'] ) { return $html; }
	$config = array( 'mode' => $saved['mode'], 'options' => array() );
	foreach ( $args['options'] ?: array() as $option ) {
		$entry = $saved['options'][ md5( (string) $option ) ] ?? array();
		$img = $entry['image'] ?? 0;
		if ( 'image' === $saved['mode'] && valid_media( $img, 'image' ) ) {
			$config['options'][ $option ] = wp_get_attachment_image_url( $img, 'thumbnail' );
		} elseif ( 'color' === $saved['mode'] && ! empty( $entry['color'] ) ) {
			$config['options'][ $option ] = sanitize_hex_color( $entry['color'] );
		}
	}
	return $html . '<span hidden data-marsa-options="' . esc_attr( wp_json_encode( $config ) ) . '"></span>';
}, 10, 2 );

add_action( 'wp_enqueue_scripts', static function() {
	if ( ! is_product() || post_password_required() ) { return; }
	$product = wc_get_product( get_queried_object_id() );
	if ( ! $product ) { return; }
	$data = settings( $product );
	if ( ! $data['chart'] && ! $data['video'] ) { return; }
	wp_enqueue_style( 'marsa-measurements', MARSA_CORE_URL . 'assets/product.css', array(), '1.0.0-products1' );
	wp_enqueue_script( 'marsa-measurements', MARSA_CORE_URL . 'assets/product.js', array(), '1.0.0-products1', true );
} );

function decimal_value( $text ) {
	return strtr( $text, array( '٠'=>'0', '١'=>'1', '٢'=>'2', '٣'=>'3', '٤'=>'4', '٥'=>'5', '٦'=>'6', '٧'=>'7', '٨'=>'8', '٩'=>'9', '٫'=>'.', ','=>'.' ) );
}

add_action( 'woocommerce_single_product_summary', static function() {
	global $product;
	if ( ! $product instanceof \WC_Product || post_password_required( $product->get_id() ) ) { return; }
	$data = settings( $product );
	$chart = $data['chart'];
	$video = valid_media( $data['video'], 'video' );
	if ( ! $chart && ! $video ) { return; }
	?>
	<div class="marsa-details">
	<?php if ( $chart ) :
		$head = array_shift( $chart );
		$unit = $data['unit'];
		$convert = $unit && array_reduce( $chart, static function( $ok, $row ) {
			foreach ( array_slice( $row, 1 ) as $cell ) {
				if ( '' !== $cell && ! preg_match( '/^\d{1,6}(?:[.,]\d{1,4})?$/D', decimal_value( $cell ) ) ) { return false; }
			}
			return $ok;
		}, true );
		?>
		<details class="marsa-guide"><summary><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2 6h20v12H2zM6 6v6m4-6v4m4-4v6m4-6v4"/></svg><?php esc_html_e( 'Size guide', 'marsa-core' ); ?></summary>
			<div class="marsa-detail-body">
				<?php if ( $data['note'] ) { echo '<p>' . nl2br( esc_html( $data['note'] ) ) . '</p>'; } ?>
				<?php if ( $convert ) : ?>
				<div class="marsa-unit" hidden data-origin="<?php echo esc_attr( $unit ); ?>" role="group" aria-label="<?php esc_attr_e( 'Measurement unit', 'marsa-core' ); ?>">
					<?php foreach ( array( 'cm' => __( 'cm', 'marsa-core' ), 'in' => __( 'in', 'marsa-core' ) ) as $value => $label ) { ?>
						<button type="button" data-unit="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo $value === $unit ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<?php } ?>
				</div>
				<?php endif; ?>
				<div class="marsa-table-frame" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Size guide', 'marsa-core' ); ?>">
				<table>
				<caption aria-live="polite"><?php echo esc_html( $unit ? ( 'cm' === $unit ? __( 'cm', 'marsa-core' ) : __( 'in', 'marsa-core' ) ) : __( 'Size guide', 'marsa-core' ) ); ?></caption>
				<thead><tr><?php foreach ( $head as $title ) { echo '<th scope="col">' . esc_html( $title ) . '</th>'; } ?></tr></thead>
				<tbody>
				<?php foreach ( $chart as $row ) :
					echo '<tr><th scope="row">' . esc_html( array_shift( $row ) ) . '</th>';
					foreach ( $row as $cell ) {
						echo '<td data-number="' . esc_attr( decimal_value( $cell ) ) . '" data-raw="' . esc_attr( $cell ) . '">' . esc_html( $cell ) . '</td>';
					}
					echo '</tr>';
				endforeach; ?>
				</tbody></table></div>
			</div>
		</details>
	<?php endif; ?>
	<?php if ( $video ) : ?>
		<details class="marsa-video"><summary><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><path d="M10 8l6 4-6 4z"/></svg><?php esc_html_e( 'Product video', 'marsa-core' ); ?></summary>
			<div class="marsa-detail-body">
			<video controls playsinline preload="none" aria-label="<?php echo esc_attr( $product->get_name() ); ?>" src="<?php echo esc_url( wp_get_attachment_url( $data['video'] ) ); ?>"></video>
			<?php if ( $data['transcript'] ) { ?>
				<details><summary><?php esc_html_e( 'Video transcript', 'marsa-core' ); ?></summary><p><?php echo nl2br( esc_html( $data['transcript'] ) ); ?></p></details>
			<?php } ?>
			</div>
		</details>
	<?php endif; ?>
	</div>
	<?php
}, 26 );
