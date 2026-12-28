<?php
/** Site tools and editor visibility. Hidden widgets continue to render saved pages. */
defined( 'ABSPATH' ) || exit;

function marsa_core_design_widgets() {
    return array(
        'headline'=>__('Highlight heading','marsa-core'), 'magnet'=>__('Magnetic button','marsa-core'), 'timer'=>__('Countdown timer','marsa-core'),
        'video'=>__('Video popup','marsa-core'), 'works'=>__('Filterable portfolio','marsa-core'), 'flip'=>__('Interactive cards','marsa-core'),
        'billing'=>__('Pricing switcher','marsa-core'), 'quotes'=>__('Review spotlight','marsa-core'), 'hours'=>__('Weekly hours','marsa-core'),
        'compare'=>__('Comparison table','marsa-core'), 'progress'=>__('Progress bars','marsa-core'), 'contents'=>__('Table of contents','marsa-core'),
    );
}

function marsa_core_studio_widgets() {
    return array(
        'tabs' => __('Content tabs','marsa-core'), 'timeline' => __('Timeline','marsa-core'), 'marquee' => __('Scrolling strip','marsa-core'),
        'hotspots' => __('Image hotspots','marsa-core'), 'dialog' => __('Popup window','marsa-core'), 'drawer' => __('Side drawer','marsa-core'),
        'rotator' => __('Rotating headline','marsa-core'),
    );
}
add_action( 'init', static function () {
    wp_register_style( 'marsa-design-kit', MARSA_CORE_URL . 'assets/design-kit.css', array(), '1.0.0-d1' );
    wp_register_script( 'marsa-design-kit', MARSA_CORE_URL . 'assets/design-kit.js', array(), '1.0.0-d1', true );
    wp_register_style( 'marsa-studio-elements', MARSA_CORE_URL . 'assets/elements.css', array(), '1.0.0-art2' );
    wp_register_script( 'marsa-studio-elements', MARSA_CORE_URL . 'assets/elements.js', array(), '1.0.0-art2', true );
} );
add_action( 'elementor/widgets/register', static function ( $manager ) {
    require_once __DIR__ . '/elements.php';
    require_once __DIR__ . '/design-kit.php';
    foreach ( marsa_core_design_widgets() as $key => $title ) {
        $manager->register( new Marsa_Core_Design_Widget( array(), null, $key ) );
    }
    foreach ( marsa_core_studio_widgets() as $key => $title ) {
        $manager->register( new Marsa_Studio_Element( array(), null, $key ) );
    }
} );

function marsa_core_dashboard_choices() {
    // All registered functions are loaded before the admin screen is rendered.
    $widgets = array( 'marsa-form' => marsa_core_form_title() );
    foreach ( marsa_piece_types() as $key=>$label ) { $widgets[ 'marsa-piece-' . $key ] = $label; }
    foreach ( marsa_core_section_types() as $key => $spec ) {
        $widgets[ 'marsa-section-' . $key ] = $spec[0];
    }
    foreach ( marsa_core_studio_widgets() as $key => $title ) {
        $widgets[ 'marsa-studio-' . $key ] = $title;
    }
    foreach ( marsa_core_design_widgets() as $key => $title ) {
        $widgets[ 'marsa-design-' . $key ] = $title;
    }
    foreach ( marsa_core_library() as $key => $spec ) { $widgets['marsa-lib-'.$key] = $spec[0]; }
    foreach ( \Marsa\Atelier\catalog() as $key=>$title ) { $widgets['marsa-at-'.$key]=$title; }
    foreach ( \Marsa\Creative\components() as $key=>$title ) { $widgets['marsa-x-'.$key]=$title; }
    $widgets['marsa-nested']=\Marsa\Desk\tr(__('Reusable template','marsa-core'),'قالب متداخل');
    $modules = marsa_core_modules();
    $tools = array();
    if ( class_exists( 'WooCommerce' ) ) {
        $widgets['marsa-bundle'] = __( 'Bundle contents', 'marsa-core' );
        $widgets['marsa-products'] = __('Marsa products','marsa-core');
        $widgets['marsa-product-categories'] = __('Marsa product categories','marsa-core');
        $tools = \Marsa\Shop\labels() + array(
            'live_catalog' => __('Update the Marsa catalog without reloading the page','marsa-core'),
            'sticky_buy' => __('Sticky add to cart on Marsa product pages','marsa-core'),
            'sale_timer' => __('Scheduled sale countdown','marsa-core'),
            'shipping_goal' => __('Free shipping progress','marsa-core'),
        );
    }
    return array( 'modules'=>$modules, 'tools' => $tools, 'widgets' => $widgets );
}

add_action( 'admin_menu', static function () {
    $hook = add_submenu_page( 'edit.php?post_type=rqel_form', __( 'Elements & modules', 'marsa-core' ), __( 'Elements & modules', 'marsa-core' ), 'manage_options', 'marsa-studio', 'marsa_core_dashboard' );
    add_action( 'load-' . $hook, static function () {
        wp_enqueue_style( 'marsa-console', MARSA_CORE_URL . 'assets/console.css', array(), '1.0.0-art2' );
        wp_enqueue_script( 'marsa-console', MARSA_CORE_URL . 'assets/console.js', array(), '1.0.0-art2', true );
    } );
} );

add_action( 'admin_post_marsa_studio_save', static function () {
    marsa_core_manager();
    check_admin_referer( 'marsa_studio_save' );
    $groups = marsa_core_dashboard_choices();
    $input = isset( $_POST['marsa_studio'] ) ? map_deep( (array) wp_unslash( $_POST['marsa_studio'] ), 'sanitize_text_field' ) : array();
    if ( ! isset( $_POST['marsa_studio_complete'] ) || ! is_array( $input ) ) { wp_die( esc_html( __('Invalid settings','marsa-core') ) ); }
    if (isset($_POST['marsa_studio_modules'])) {
        update_option('marsa_disabled_modules',array_values(array_diff(array_keys($groups['modules']),array_keys($input))));
    }
    $hidden = array_diff( (array) get_option( 'marsa_panel_hidden', array() ), array_keys( $groups['widgets'] ) );
    foreach ( $groups['widgets'] as $key => $label ) {
        if ( ! isset( $input[ $key ] ) ) { $hidden[] = $key; }
    }
    update_option( 'marsa_panel_hidden', array_values( $hidden ) );
    foreach ( $groups['tools'] as $key => $label ) {
        update_option( 'marsa_shop_' . $key, isset( $input[ $key ] ) ? 'yes' : 'no' );
    }
    wp_safe_redirect( admin_url( 'edit.php?post_type=rqel_form&page=marsa-studio&saved=1' ) );
    exit;
} );

function marsa_core_dashboard() {
    marsa_core_manager();
    $choices = marsa_core_dashboard_choices();
    $environment = array(
        'WordPress' => get_bloginfo( 'version' ), 'PHP' => PHP_VERSION,
        'Elementor' => defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '—',
        'WooCommerce' => defined( 'WC_VERSION' ) ? WC_VERSION : '—',
        __('Memory limit','marsa-core') => ini_get( 'memory_limit' ),
        __('Upload limit','marsa-core') => size_format( wp_max_upload_size() ),
    );
    ?>
    <div class="wrap ms-console">
        <h1><?php echo esc_html( __( 'Elements & modules', 'marsa-core' ) ); ?> <a class="page-title-action" href="<?php echo esc_url(admin_url('edit.php?post_type=rqel_form&page=marsa-desk')); ?>">Marsa Desk ↗</a></h1>
        <?php if ( ( null !== marsa_core_view_arg( 'saved', null ) ) ) : ?><div class="notice notice-success"><p><?php echo esc_html( __('Settings saved.','marsa-core') ); ?></p></div><?php endif; ?>
        <header>
            <h2><?php echo esc_html( __('Set up your site','marsa-core') ); ?></h2>
            <nav>
                <button id="ms-start" hidden type="button" aria-haspopup="dialog"><?php echo esc_html( __('Quick setup','marsa-core') ); ?></button>
            <?php $links = array( 'customize.php' => __('Site design','marsa-core'), 'post-new.php?post_type=rqel_form' => __('Create form','marsa-core'), 'edit.php?post_type=rqel_form&page=rqel-inbox' => __('Submissions','marsa-core'), 'edit.php?post_type=rqel_form&page=marsa-reports' => __('Form reports','marsa-core'), 'site-health.php' => __('Site Health','marsa-core') ); if(!marsa_core_module('reports'))unset($links['edit.php?post_type=rqel_form&page=marsa-reports']); foreach ($links as $url => $label ) : ?>
                <a href="<?php echo esc_url( admin_url( $url ) ); ?>"><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
            </nav>
        </header>
        <dialog id="ms-wizard" aria-labelledby="ms-setup-title">
            <h2 id="ms-setup-title"><?php echo esc_html( __('Quick setup','marsa-core') ); ?></h2>
            <fieldset>
                <legend><?php echo esc_html( __('Choose a starting point','marsa-core') ); ?></legend>
                <label><input type="radio" name="ms-kind" value="service" checked> <?php echo esc_html( __('Service site','marsa-core') ); ?></label>
                <?php if ( $choices['tools'] ) : ?>
                    <label><input type="radio" name="ms-kind" value="shop"> <?php echo esc_html( __('Online store','marsa-core') ); ?></label>
                    <label><input type="radio" name="ms-kind" value="both"> <?php echo esc_html( __('Services and store','marsa-core') ); ?></label>
                <?php endif; ?>
                <button type="button" id="ms-next" class="button button-primary"><?php echo esc_html( __('Next','marsa-core') ); ?></button>
            </fieldset>
            <div id="ms-confirm" hidden>
                <p><?php echo esc_html( __('Suggested switches. Review and save on the dashboard to apply.','marsa-core') ); ?></p>
                <ul></ul>
                <button type="button" class="button" id="ms-back"><?php echo esc_html( __('Previous','marsa-core') ); ?></button>
                <button type="button" class="button button-primary" id="ms-review"><?php echo esc_html( __('Review switches','marsa-core') ); ?></button>
            </div>
            <button type="button" class="button-link" id="ms-cancel"><?php echo esc_html( __('Cancel','marsa-core') ); ?></button>
        </dialog>
        <dl><?php foreach ( $environment as $label => $value ) : ?><div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div><?php endforeach; ?></dl>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'marsa_studio_save' ); ?>
            <input type="hidden" name="action" value="marsa_studio_save">
            <?php if ( ! defined( 'ELEMENTOR_VERSION' ) ) : ?><p><?php echo esc_html( __('Activate Elementor to use the widget panel.','marsa-core') ); ?></p><?php endif; ?>
            <?php marsa_core_hub(); ?>
            <input type="hidden" name="marsa_studio_modules" value="1">
            <div class="ms-tools">
                <select id="ms-group" aria-label="<?php echo esc_attr(__('Filter','marsa-core')); ?>">
                    <?php foreach(array('all'=>__('All','marsa-core'),'modules'=>__('Modules','marsa-core'),'tools'=>__('Shop tools','marsa-core'),'studio'=>__('Studio','marsa-core'),'content'=>__('Content','marsa-core'),'media'=>__('Media','marsa-core'),'navigation'=>__('Navigation','marsa-core'),'dynamic'=>__('Dynamic content','marsa-core'),'commerce'=>'WooCommerce') as $id=>$title): ?>
                    <option value="<?php echo esc_attr($id); ?>"><?php echo esc_html($title); ?></option><?php endforeach; ?>
                </select>
                <label><?php echo esc_html( __('Find a setting','marsa-core') ); ?> <input type="search" id="ms-filter"></label>
                <button type="button" class="button" id="ms-export"><?php echo esc_html( __('Export switches','marsa-core') ); ?></button>
                <button type="button" class="button" id="ms-import"><?php echo esc_html( __('Import switches','marsa-core') ); ?></button>
                <input type="file" accept=".json,application/json" hidden id="ms-file">
            </div>
            <div role="status" id="ms-notice" data-bad="<?php echo esc_attr( __('Invalid settings','marsa-core') ); ?>" data-ok="<?php echo esc_attr( __('Review the imported switches before saving.','marsa-core') ); ?>"></div>
            <?php foreach ( $choices as $group => $items ) : ?>
                <section>
                    <h2><?php echo esc_html( array('tools'=>__('Marsa shopping tools','marsa-core'),'widgets'=>__('Elementor widget panel','marsa-core'),'modules'=>__('Modules','marsa-core'))[$group] ); ?> · <?php echo count( $items ); ?></h2>
                    <?php if ( 'widgets' === $group ) : ?><p><?php echo esc_html( __('Hidden widgets still work on existing pages. Reopen Elementor after saving.','marsa-core') ); ?></p><?php endif; ?>
                    <?php if ( ! $items ) : ?><p><?php echo esc_html( __('Activate WooCommerce for store settings.','marsa-core') ); ?></p><?php endif; ?>
                    <div class="ms-list">
                    <?php foreach ( $items as $id => $label ) :
                        $on = 'modules' === $group ? marsa_core_module($id) : ('tools' === $group ? 'yes' === get_option( 'marsa_shop_' . $id, 'yes' ) : marsa_core_in_panel( $id )); ?>
                        <label title="<?php echo esc_attr($label); ?>"><input data-group="<?php echo esc_attr(marsa_core_group($id,$group)); ?>" type="checkbox" name="marsa_studio[<?php echo esc_attr( $id ); ?>]" data-key="<?php echo esc_attr( $id ); ?>" value="1" <?php checked( $on ); ?>><?php echo esc_html( $label ); ?></label>
                    <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
            <input type="hidden" name="marsa_studio_complete" value="1">
            <footer><button class="button button-primary button-hero"><?php echo esc_html( __('Save changes','marsa-core') ); ?></button></footer>
        </form>
    </div>
    <?php
}

/** Small, independent building blocks shared with the site importer. */
function marsa_piece_types() {
    return array(
        'title' => \Marsa\Desk\tr( __( 'Heading', 'marsa-core' ), 'عنوان' ),
        'copy' => \Marsa\Desk\tr( __( 'Description', 'marsa-core' ), 'وصف' ),
        'badge' => \Marsa\Desk\tr( __( 'Icon label', 'marsa-core' ), 'شارة وأيقونة' ),
        'action' => \Marsa\Desk\tr( __( 'Action link', 'marsa-core' ), 'زر ورابط' ),
        'image' => \Marsa\Desk\tr( __( 'Framed image', 'marsa-core' ), 'صورة وقصّ' ),
        'brand' => \Marsa\Desk\tr( __( 'Logo', 'marsa-core' ), 'شعار' ),
        'faq' => \Marsa\Desk\tr( __( 'Question & answer', 'marsa-core' ), 'سؤال وإجابة' ),
    );
}
add_action( 'init', static function() {
    wp_register_script( 'marsa-chapters', MARSA_CORE_URL . 'assets/chapters.js', array(), '1.0.0-release1', true );
    wp_register_style( 'marsa-pieces', MARSA_CORE_URL . 'assets/pieces.css', array(), '1.0.0-pair1' );
} );
add_action( 'elementor/widgets/register', static function( $manager ) {
    require_once __DIR__ . '/piece.php';
    foreach ( marsa_piece_types() as $key=>$label ) {
        $manager->register( new Marsa_Piece( array(), null, $key ) );
    }
} );
