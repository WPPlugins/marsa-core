<?php
/** Optional native motion controls for Elementor. */
defined( 'ABSPATH' ) || exit;

function marsa_motion_effects() {
	return array(
		''        => __( 'None', 'marsa-core' ),
		'fade'    => __( 'Fade in', 'marsa-core' ),
		'slide'   => __( 'Slide in', 'marsa-core' ),
		'scale'   => __( 'Scale in', 'marsa-core' ),
		'wipe'    => __( 'Reveal from reading edge', 'marsa-core' ),
        'tilt'    => __( 'Perspective tilt', 'marsa-core' ),
        'blur'    => __( 'Focus in', 'marsa-core' ),
        'iris'    => __( 'Circular reveal', 'marsa-core' ),
        'swing'   => __( 'Rotate in', 'marsa-core' ),
        'curtain' => __( 'Curved reveal', 'marsa-core' ),
        'words'=>\Marsa\Desk\tr(__('Word reveal','marsa-core'),'ظهور الكلمات'),'parallax'=>\Marsa\Desk\tr(__('Parallax','marsa-core'),'تفاوت التمرير'),'magnet'=>\Marsa\Desk\tr(__('Magnetic','marsa-core'),'مغناطيسي'),'float'=>\Marsa\Desk\tr(__('Float','marsa-core'),'طفو'),'pointer'=>\Marsa\Desk\tr(__('Follow pointer','marsa-core'),'تتبّع المؤشر'),'progress'=>\Marsa\Desk\tr(__('Scroll progress','marsa-core'),'تقدم القراءة'),'pin'=>\Marsa\Desk\tr(__('Pin to top','marsa-core'),'تثبيت بالأعلى'),'cursor'=>\Marsa\Desk\tr(__('Pointer halo','marsa-core'),'هالة المؤشر'),'smooth'=>\Marsa\Desk\tr(__('Smooth page anchors','marsa-core'),'انتقال سلس للروابط الداخلية'),'transition'=>\Marsa\Desk\tr(__('Page entrance','marsa-core'),'دخول الصفحة'),
		'book'=>\Marsa\Desk\tr(__('Book opening','marsa-core'),'فتح صفحة'),
        'splitmask'=>\Marsa\Desk\tr(__('Center reveal','marsa-core'),'كشف من المنتصف'),
        'cascade'=>\Marsa\Desk\tr(__('Alternating cards','marsa-core'),'تتابع البطاقات بالتبادل'),
        'zoompan'=>\Marsa\Desk\tr(__('Photo approach','marsa-core'),'اقتراب الصورة'),
        'spring'=>\Marsa\Desk\tr(__('Soft landing','marsa-core'),'هبوط مرن'),
        'stagger' => __( 'Stagger direct children', 'marsa-core' ),
	);
}

function marsa_motion_controls( $element ) {
	$element->start_controls_section( 'marsa_motion_panel', array( 'label' => __( 'Marsa Motion', 'marsa-core' ), 'tab' => \Elementor\Controls_Manager::TAB_ADVANCED ) );
	$element->add_control( 'marsa_motion_type', array( 'label' => __( 'Entrance', 'marsa-core' ), 'type' => 'select', 'options' => marsa_motion_effects(), 'default' => '', 'render_type' => 'template' ) );
    $element->add_control('marsa_motion_recipe',[
        'label'=>\Marsa\Desk\tr(__('Timing preset','marsa-core'),'إيقاع الحركة'),'type'=>'select','default'=>'custom',
        'options'=>['custom'=>\Marsa\Desk\tr(__('Manual','marsa-core'),'يدوي'),'snap'=>\Marsa\Desk\tr(__('Quick','marsa-core'),'سريع'),'calm'=>\Marsa\Desk\tr(__('Slow reveal','marsa-core'),'ظهور هادئ'),'editorial'=>\Marsa\Desk\tr(__('Editorial','marsa-core'),'تحريري')],
        'description'=>\Marsa\Desk\tr(__('Manual timing unlocks duration, distance and stagger interval.','marsa-core'),'اختر يدوي لضبط المدة والمسافة والفاصل بين العناصر.'),
        'condition'=>['marsa_motion_type!'=>''],'render_type'=>'template'
    ]);
	$condition = array( 'marsa_motion_type!' => '' );
	foreach ( array(
		'duration' => array( __( 'Duration (ms)', 'marsa-core' ), 500, 100, 1800 ),
		'delay'    => array( __( 'Delay (ms)', 'marsa-core' ), 0, 0, 1200 ),
		'distance' => array( __( 'Distance (px)', 'marsa-core' ), 20, 0, 80 ),
		'interval' => array( __( 'Stagger interval (ms)', 'marsa-core' ), 65, 0, 200 ),
	) as $key => $spec ) {
        $visible = 'interval' === $key ? ['marsa_motion_type'=>['stagger','cascade']] : $condition;
        if(in_array($key,['duration','distance','interval'],true))$visible['marsa_motion_recipe']='custom';
        $element->add_control( 'marsa_motion_' . $key, array( 'label' => $spec[0], 'type' => 'number', 'default' => $spec[1], 'min' => $spec[2], 'max' => $spec[3], 'condition' => $visible ) );
	}
	$selects = array(
		'direction' => array( __( 'Direction', 'marsa-core' ), array( 'up' => __( 'Up', 'marsa-core' ), 'down' => __( 'Down', 'marsa-core' ), 'start' => __( 'From reading start', 'marsa-core' ), 'end' => __( 'From reading end', 'marsa-core' ) ) ),
		'easing' => array( __( 'Easing', 'marsa-core' ), array( 'ease-out' => __( 'Ease out', 'marsa-core' ), 'ease-in-out' => __( 'Ease in and out', 'marsa-core' ), 'linear' => __( 'Linear', 'marsa-core' ) ) ),
		'trigger' => array( __( 'Play when', 'marsa-core' ), array( 'view' => __( 'Entering the viewport', 'marsa-core' ), 'load' => __( 'Page ready', 'marsa-core' ) ) ),
		'threshold' => array( __( 'Viewport threshold', 'marsa-core' ), array( '0' => '0%', '10' => '10%', '30' => '30%' ) ),
	);
	foreach ( $selects as $key => $spec ) {
		$element->add_control( 'marsa_motion_' . $key, array( 'label' => $spec[0], 'type' => 'select', 'default' => (string) array_key_first( $spec[1] ), 'options' => $spec[1], 'condition' => $condition ) );
	}
	$element->add_control( 'marsa_motion_repeat', array( 'label' => __( 'Replay on re-entry', 'marsa-core' ), 'type' => 'switcher', 'return_value' => 'yes', 'condition' => array( 'marsa_motion_type!' => '', 'marsa_motion_trigger' => 'view' ) ) );
	$element->add_control( 'marsa_motion_devices', array( 'label' => __( 'Devices', 'marsa-core' ), 'type' => 'select2', 'multiple' => true, 'default' => array( 'desktop', 'tablet', 'mobile' ), 'options' => array( 'desktop' => __( 'Desktop', 'marsa-core' ), 'tablet' => __( 'Tablet', 'marsa-core' ), 'mobile' => __( 'Mobile', 'marsa-core' ) ), 'condition' => $condition ) );
	$element->end_controls_section();
}
add_action( 'elementor/element/common/_section_style/after_section_end', 'marsa_motion_controls' );
add_action( 'elementor/element/container/section_layout/after_section_end', 'marsa_motion_controls' );

function marsa_motion_enqueue() {
	wp_enqueue_script( 'marsa-motion', plugins_url( '../assets/motion.js', __FILE__ ), array(), '1.0.0-motion4', true );
}
function marsa_motion_markup( $element ) {
	$settings = $element->get_settings_for_display();
	$type = $settings['marsa_motion_type'] ?? '';
	if ( ! is_string( $type ) || '' === $type || ! array_key_exists( $type, marsa_motion_effects() ) ) {
		return;
	}
	$config = array( 'type' => $type );
	foreach ( array( 'duration' => array( 500, 100, 1800 ), 'delay' => array( 0, 0, 1200 ), 'distance' => array( 20, 0, 80 ), 'interval' => array( 65, 0, 200 ), 'threshold' => array( 0, 0, 30 ) ) as $key => $range ) {
		$config[ $key ] = max( $range[1], min( $range[2], (int) ( $settings[ 'marsa_motion_' . $key ] ?? $range[0] ) ) );
	}
	foreach ( array( 'direction' => array( 'up', 'down', 'start', 'end' ), 'easing' => array( 'ease-out', 'ease-in-out', 'linear' ), 'trigger' => array( 'view', 'load' ) ) as $key => $allowed ) {
		$value = $settings[ 'marsa_motion_' . $key ] ?? '';
		$config[ $key ] = in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}
    $recipes=['snap'=>[240,10,35],'calm'=>[1080,32,130],'editorial'=>[690,24,85]];
    $recipe=$settings['marsa_motion_recipe']??'';
    if(isset($recipes[$recipe]))[$config['duration'],$config['distance'],$config['interval']]=$recipes[$recipe];
	$config['repeat']  = 'yes' === ( $settings['marsa_motion_repeat'] ?? '' );
	$config['devices'] = array_values( array_intersect( array( 'desktop', 'tablet', 'mobile' ), (array) ( $settings['marsa_motion_devices'] ?? array( 'desktop', 'tablet', 'mobile' ) ) ) );
	if ( $config['devices'] ) {
		$element->add_render_attribute( '_wrapper', 'data-marsa-motion', wp_json_encode( $config ) );
		marsa_motion_enqueue();
	}
}
add_action( 'elementor/frontend/before_render', 'marsa_motion_markup' );
// Cached templates retain the data attribute when Elementor skips the element hooks.
add_filter( 'elementor/frontend/the_content', function ( $content ) {
	if ( false !== strpos( $content, 'data-marsa-motion=' ) ) {
		marsa_motion_enqueue();
	}
	return $content;
} );

add_action('wp_enqueue_scripts',static function(){
    if(!\Marsa\Desk\settings()['page_fx']||is_admin()||( null !== marsa_core_view_arg( 'elementor-preview', null ) )||is_customize_preview())return;
    if(function_exists('is_checkout')&&(is_checkout()||is_cart()||is_account_page()))return;
    wp_register_style('marsa-page-fade',false,array(),'1.0.0');
    wp_enqueue_style('marsa-page-fade');
    wp_add_inline_style('marsa-page-fade','@media(prefers-reduced-motion:no-preference){@view-transition{navigation:auto}::view-transition-old(root),::view-transition-new(root){animation-duration:.22s}}');
},30);
