<?php
/** Responsive design widgets for Elementor Free. */
defined( 'ABSPATH' ) || exit;
use Elementor\Controls_Manager as MC;

class Marsa_Core_Design_Widget extends \Elementor\Widget_Base {
    private $kind;
    public function __construct( $data = array(), $args = null, $kind = '' ) {
        $key = $kind ?: preg_replace( '/^marsa-design-/', '', $data['widgetType'] ?? '' );
        $this->kind = isset( marsa_core_design_widgets()[$key] ) ? $key : 'headline';
        parent::__construct( $data, $args );
    }
    public function get_name() { return 'marsa-design-' . $this->kind; }
    public function get_title() { return marsa_core_widget_brand() . ' · ' . marsa_core_design_widgets()[ $this->kind ]; }
    public function get_categories() { return array( 'marsa-elements' ); }
    public function show_in_panel() { return marsa_core_in_panel( $this->get_name() ); }
    public function get_icon() {
        return array( 'headline'=>'eicon-heading', 'magnet'=>'eicon-button', 'timer'=>'eicon-countdown', 'video'=>'eicon-play',
            'works'=>'eicon-gallery-grid', 'flip'=>'eicon-flip-box', 'billing'=>'eicon-price-table', 'quotes'=>'eicon-testimonial',
            'hours'=>'eicon-clock', 'compare'=>'eicon-table', 'progress'=>'eicon-skill-bar', 'contents'=>'eicon-table-of-contents' )[$this->kind];
    }
    public function get_style_depends() { return array( 'marsa-design-kit' ); }
    public function get_script_depends() { return in_array( $this->kind, array('headline','hours','progress','compare'), true ) ? array() : array( 'marsa-design-kit' ); }

    private function text_field( $label, $default = '' ) {
        return array( 'type'=>MC::TEXT, 'label'=>$label, 'default'=>$default, 'dynamic'=>array('active'=>true) );
    }

    protected function register_controls() {
        $k = $this->kind;
        $this->start_controls_section( 'md_content', array( 'label'=>$this->get_title() ) );
        $this->add_control( 'heading', $this->text_field( __('Title','marsa-core'), 'magnet' === $k ? __('View details','marsa-core') : marsa_core_design_widgets()[$k] ) );
        if ( 'headline' === $k ) {
            $this->add_control( 'focus_word', $this->text_field( __('Highlighted words','marsa-core'), marsa_core_widget_brand() ) );
            $this->add_control( 'kicker', $this->text_field( __('Small label','marsa-core') ) );
            $this->add_control( 'tag', array( 'label'=>__('Heading level','marsa-core'), 'type'=>MC::SELECT, 'options'=>array('h1'=>'H1','h2'=>'H2','h3'=>'H3','h4'=>'H4'), 'default'=>'h2' ) );
            $this->add_control( 'marker', array( 'label'=>__('Highlight style','marsa-core'), 'type'=>MC::SELECT, 'options'=>array('stroke'=>__('Underline','marsa-core'),'block'=>__('Color block','marsa-core'),'outline'=>__('Outline','marsa-core')), 'default'=>'stroke' ) );
        } elseif ( 'magnet' === $k ) {
            $this->add_control( 'link', array( 'type'=>MC::URL, 'label'=>__('Link','marsa-core'), 'options'=>array('url','is_external','nofollow') ) );
            $this->add_control( 'force', array( 'type'=>MC::NUMBER, 'min'=>0, 'max'=>22, 'label'=>__('Movement in pixels','marsa-core'), 'default'=>8 ) );
        } elseif ( 'timer' === $k ) {
            $this->add_control( 'deadline', array( 'type'=>MC::DATE_TIME, 'label'=>__('End date in site time','marsa-core') ) );
            $this->add_control( 'done', $this->text_field( __('Expired message','marsa-core'), __('Ended','marsa-core') ) );
        } elseif ( 'video' === $k ) {
            $this->add_control( 'cover', array( 'type'=>MC::MEDIA, 'label'=>__('Cover image','marsa-core') ) );
            $this->add_control( 'movie', array( 'type'=>MC::MEDIA, 'media_types'=>array('video'), 'label'=>__('Video from media library','marsa-core') ) );
        } elseif ( 'contents' === $k ) {
            $this->add_control( 'depth', array( 'type'=>MC::SELECT, 'label'=>__('Heading level','marsa-core'), 'options'=>array('h2'=>'H2','both'=>'H2 + H3'), 'default'=>'both' ) );
        } else {
            if ( in_array( $k, array('billing','compare'), true ) ) {
                $this->add_control( 'first', $this->text_field( __('First option','marsa-core'), ('billing' === $k ? __('Monthly','marsa-core') : __('First option','marsa-core')) ) );
                $this->add_control( 'second', $this->text_field( __('Second option','marsa-core'), ('billing' === $k ? __('Yearly','marsa-core') : __('Second option','marsa-core')) ) );
            }
            $row = new \Elementor\Repeater();
            $row->add_control( 'name', $this->text_field( __('Title','marsa-core') ) );
            if ( in_array( $k, array('works','quotes','flip'), true ) ) {
                $row->add_control( 'photo', array( 'label'=>__('Image','marsa-core'), 'type'=>MC::MEDIA ) );
            }
            if ( 'works' === $k ) { $row->add_control( 'category', $this->text_field( __('Project category','marsa-core') ) ); }
            if ( in_array( $k, array('quotes','flip','billing','works'), true ) ) {
                $row->add_control( 'body', array( 'label'=>__('Description','marsa-core'), 'type'=>MC::TEXTAREA ) );
            }
            if ( in_array( $k, array('works','flip','billing'), true ) ) {
                $row->add_control( 'link', array( 'label'=>__('Link','marsa-core'), 'type'=>MC::URL, 'options'=>array('url','is_external','nofollow') ) );
            }
            if ( in_array( $k, array('billing','compare'), true ) ) {
                $row->add_control( 'a', $this->text_field( __('First value','marsa-core') ) );
                $row->add_control( 'b', $this->text_field( __('Second value','marsa-core') ) );
            }
            if ( 'progress' === $k || 'quotes' === $k ) {
                $row->add_control( 'amount', array( 'label'=>('progress' === $k ? __('Percentage','marsa-core') : __('Rating','marsa-core')), 'type'=>MC::NUMBER,'min'=>0,'max'=>'progress' === $k ? 100 : 5,'default'=>'progress' === $k ? 65 : 5 ) );
            }
            $defaults = array( array('name'=>__('First option','marsa-core')), array('name'=>__('Second option','marsa-core')) );
            if ( 'hours' === $k ) {
                $days = array();
                $defaults = array();
                for ( $i=0; $i<7; $i++ ) {
                    $day = ( $i + (int) get_option('start_of_week') ) % 7;
                    $days[ 'day'.$day ] = $GLOBALS['wp_locale']->get_weekday( $day );
                    $defaults[] = array( 'name'=>$days[ 'day'.$day ], 'day'=>'day'.$day, 'times'=>'' );
                }
                $row->add_control( 'day', array('type'=>MC::SELECT,'label'=>__('Weekday','marsa-core'),'options'=>$days,'default'=>'day0') );
                $row->add_control( 'times', $this->text_field( __('Opening hours','marsa-core') ) );
            }
            $this->add_control( 'cards', array( 'type'=>MC::REPEATER, 'label'=>__('Items','marsa-core'), 'fields'=>$row->get_controls(), 'title_field'=>'{{{ name }}}','default'=>$defaults ) );
        }
        $this->end_controls_section();
        $this->start_controls_section( 'md_design', array( 'label'=>__('Design','marsa-core'),'tab'=>MC::TAB_STYLE ) );
        foreach ( array('ink'=>__('Text color','marsa-core'),'accent'=>__('Accent color','marsa-core'),'paper'=>__('Background color','marsa-core')) as $key=>$title ) {
            $this->add_control( 'md_'.$key, array('label'=>$title,'type'=>MC::COLOR,'selectors'=>array('{{WRAPPER}} .mdk'=>'--md-'.$key.':{{VALUE}};')) );
        }
        foreach ( array( 'gap'=>__('Spacing','marsa-core'),'round'=>__('Corner radius','marsa-core') ) as $key=>$title ) {
            $this->add_responsive_control( 'md_'.$key, array('label'=>$title,'type'=>MC::SLIDER,'range'=>array('px'=>array('min'=>0,'max'=>80)),'selectors'=>array('{{WRAPPER}} .mdk'=>'--md-'.$key.':{{SIZE}}px;')) );
        }
        if ( in_array( $k, array('works','billing','flip'), true ) ) {
            $this->add_responsive_control( 'md_cols', array('label'=>__('Columns','marsa-core'),'type'=>MC::NUMBER,'min'=>1,'max'=>6,'default'=>3,'tablet_default'=>2,'mobile_default'=>1,'selectors'=>array('{{WRAPPER}} .mdk'=>'--md-cols:{{VALUE}};')) );
        }
        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array('name'=>'md_title','label'=>__('Title','marsa-core'),'selector'=>'{{WRAPPER}} .mdk .md-title') );
        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array('name'=>'md_copy','label'=>__('Description','marsa-core'),'selector'=>'{{WRAPPER}} .mdk .md-body') );
        $this->end_controls_section();
    }

    private function photo( $image ) {
        if ( ! empty( $image['id'] ) && wp_attachment_is_image( $image['id'] ) ) {
            echo wp_get_attachment_image( absint( $image['id'] ), 'large', false, array( 'class'=>'md-photo' ) );
        } elseif ( ! empty( $image['url'] ) ) {
            echo '<img class="md-photo" alt="" loading="lazy" src="' . esc_url( $image['url'] ) . '">';
        }
    }
    private function link( $link, $name, $key ) {
        if ( empty( $link['url'] ) || ! esc_url( $link['url'] ) ) { return; }
        $this->add_link_attributes( $key, array_intersect_key( $link, array_flip( array('url','is_external','nofollow') ) ) );
        if ( ! empty( $link['is_external'] ) ) { $this->add_render_attribute( $key, 'rel', 'noopener' ); }
        $this->add_render_attribute( $key, 'class', 'md-link' );
        { echo '<a '; $this->print_render_attribute_string( $key ); echo '><span>' . esc_html( $name ) . '</span><span aria-hidden="true">↗</span></a>'; }
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $k = $this->kind;
        $heading = $s['heading'] ?? '';
        $rows = array_values( array_filter( array_slice( (array) ( $s['cards'] ?? array() ), 0, 100 ), 'is_array' ) );
        $label = static function ( $key ) { echo esc_html( $key ); };
        $editor = \Elementor\Plugin::$instance->editor->is_edit_mode();
        require __DIR__ . '/design-view.php';
    }
}
