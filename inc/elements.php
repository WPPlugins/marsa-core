<?php
/** Interactive elements for Elementor. */
defined( 'ABSPATH' ) || exit;
use Elementor\Controls_Manager as C;

class Marsa_Studio_Element extends \Elementor\Widget_Base {
    private $kind;

    public function __construct( $data = array(), $args = null, $kind = '' ) {
        $key = $kind ?: preg_replace( '/^marsa-studio-/', '', $data['widgetType'] ?? '' );
        $this->kind = isset( marsa_core_studio_widgets()[ $key ] ) ? $key : 'tabs';
        parent::__construct( $data, $args );
    }
    public function get_name() { return 'marsa-studio-' . $this->kind; }
    public function get_title() { return marsa_core_widget_brand() . ' · ' . marsa_core_studio_widgets()[ $this->kind ]; }
    public function get_categories() { return array( 'marsa-elements' ); }
    public function show_in_panel() { return marsa_core_in_panel( $this->get_name() ); }
    public function get_icon() {
        return array( 'tabs'=>'eicon-tabs', 'timeline'=>'eicon-time-line', 'marquee'=>'eicon-slider-push',
            'hotspots'=>'eicon-hotspot', 'dialog'=>'eicon-lightbox', 'drawer'=>'eicon-sidebar', 'rotator'=>'eicon-animated-headline' )[ $this->kind ];
    }
    public function get_style_depends() { return array( 'marsa-studio-elements' ); }
    public function get_script_depends() { return array( 'marsa-studio-elements' ); }

    protected function register_controls() {
        $kind = $this->kind;
        $this->start_controls_section( 'content_main', array( 'label' => $this->get_title() ) );
        $text = static function ( $label, $default = '' ) {
            return array( 'type'=>C::TEXT, 'label'=>$label, 'default'=>$default, 'dynamic'=>array( 'active'=>true ) );
        };
        if ( in_array( $kind, array( 'dialog','drawer' ), true ) ) {
            $this->add_control( 'open', $text( __('Button label','marsa-core'), __('View details','marsa-core') ) );
            $this->add_control( 'heading', $text( __('Title','marsa-core'), __('Details','marsa-core') ) );
            $this->add_control( 'copy', array( 'label'=>__('Description','marsa-core'), 'type'=>C::WYSIWYG ) );
            $this->add_control( 'cta', $text( __('Link text','marsa-core') ) );
            $this->add_control( 'link', array( 'label'=>__('Link','marsa-core'), 'type'=>C::URL, 'options'=>array( 'url' ) ) );
        } else {
            if ( 'hotspots' === $kind ) {
                $this->add_control( 'picture', array( 'type'=>C::MEDIA, 'label'=>__('Image','marsa-core') ) );
                $this->add_control( 'alt', $text( __('Image description','marsa-core') ) );
            }
            $row = new \Elementor\Repeater();
            $row->add_control( 'title', $text( __('Title','marsa-core') ) );
            if ( 'timeline' === $kind ) { $row->add_control( 'date', $text( __('Date','marsa-core') ) ); }
            if ( ! in_array( $kind, array( 'marquee','rotator' ), true ) ) {
                $row->add_control( 'body', array( 'label'=>__('Description','marsa-core'), 'type'=>C::TEXTAREA ) );
            }
            if ( 'hotspots' === $kind ) {
                foreach ( array( 'x'=>__('From left (%)','marsa-core'), 'y'=>__('From top (%)','marsa-core') ) as $axis => $label ) {
                    $row->add_control( $axis, array( 'type'=>C::NUMBER, 'label'=>$label, 'min'=>0, 'max'=>100, 'default'=>50 ) );
                }
            }
            $this->add_control( 'items', array(
                'type'=>C::REPEATER, 'fields'=>$row->get_controls(), 'label'=>__('Items','marsa-core'),
                'title_field'=>'{{{ title }}}',
                'default'=>array( array( 'title'=>__('First option','marsa-core'), 'x'=>30, 'y'=>35 ), array( 'title'=>__('Second option','marsa-core'), 'x'=>68, 'y'=>65 ) ),
            ) );
            if ( in_array( $kind, array( 'marquee','rotator' ), true ) ) {
                $this->add_control( 'seconds', array( 'type'=>C::NUMBER, 'label'=>__('Duration in seconds','marsa-core'), 'min'=>2, 'max'=>90, 'default'=>'marquee' === $kind ? 18 : 4 ) );
            }
        }
        $this->end_controls_section();
        $this->start_controls_section( 'ms_style', array( 'label'=>__('Design','marsa-core'), 'tab'=>C::TAB_STYLE ) );
        foreach ( array( 'ink'=>__('Text color','marsa-core'), 'accent'=>__('Accent color','marsa-core'), 'paper'=>__('Background color','marsa-core') ) as $id=>$title ) {
            $this->add_control( $id, array( 'label'=>$title, 'type'=>C::COLOR, 'selectors'=>array( '{{WRAPPER}} .mse'=>'--mse-' . $id . ':{{VALUE}};' ) ) );
        }
        $this->add_group_control( \Elementor\Group_Control_Typography::get_type(), array( 'name'=>'ms_font', 'selector'=>'{{WRAPPER}} .mse' ) );
        $this->add_responsive_control( 'space', array( 'type'=>C::SLIDER, 'label'=>__('Spacing','marsa-core'), 'range'=>array( 'px'=>array( 'min'=>0,'max'=>80 ) ), 'selectors'=>array( '{{WRAPPER}} .mse'=>'--mse-gap:{{SIZE}}px;' ) ) );
        $this->end_controls_section();
    }

    protected function render() {
        $s = $this->get_settings_for_display();
        $k = $this->kind;
        $rows = array_slice( (array) ( $s['items'] ?? array() ), 0, 100 );
        $uid = wp_unique_id( 'mse-' . sanitize_key( $this->get_id() ) . '-' );
        $duration = max( 2, min( 90, absint( $s['seconds'] ?? 5 ) ) );
        $heading = $s['heading'] ?? '';
        ?>
        <div class="mse mse-<?php echo esc_attr( $k ); ?>" data-mse="<?php echo esc_attr( $k ); ?>" style="--mse-time:<?php echo (int) $duration; ?>s">
        <?php if ( 'dialog' === $k || 'drawer' === $k ) : ?>
            <button type="button" data-open aria-haspopup="dialog"><?php echo esc_html( $s['open'] ?: __('View details','marsa-core') ); ?></button>
            <dialog aria-label="<?php echo esc_attr( $heading ?: __('Details','marsa-core') ); ?>">
                <button type="button" data-close aria-label="<?php echo esc_attr( __('Close','marsa-core') ); ?>">×</button>
                <h3><?php echo esc_html( $heading ); ?></h3>
                <?php echo wp_kses_post( wpautop( $s['copy'] ?? '' ) ); ?>
                <?php if ( ! empty( $s['link']['url'] ) && ! empty( $s['cta'] ) ) : ?><a href="<?php echo esc_url( $s['link']['url'] ); ?>"><?php echo esc_html( $s['cta'] ); ?></a><?php endif; ?>
            </dialog>
        <?php elseif ( 'timeline' === $k ) : ?>
            <ol><?php foreach ( $rows as $row ) : ?>
                <li><small><?php echo esc_html( $row['date'] ?? '' ); ?></small><strong><?php echo esc_html( $row['title'] ); ?></strong><p><?php echo esc_html( $row['body'] ?? '' ); ?></p></li>
            <?php endforeach; ?></ol>
        <?php elseif ( 'rotator' === $k || 'marquee' === $k ) : ?>
            <div class="mse-track"><div><?php foreach ( $rows as $row ) : ?><span><?php echo esc_html( $row['title'] ); ?></span><?php endforeach; ?></div></div>
            <button type="button" hidden data-motion="<?php echo (int) $duration; ?>" data-pause="<?php echo esc_attr( __('Pause','marsa-core') ); ?>" data-play="<?php echo esc_attr( __('Play','marsa-core') ); ?>"></button>
        <?php else : ?>
            <div class="mse-choices" aria-label="<?php echo esc_attr( $this->get_title() ); ?>">
            <?php if ( 'hotspots' === $k && ! empty( $s['picture']['url'] ) ) : ?><img src="<?php echo esc_url( $s['picture']['url'] ); ?>" loading="lazy" alt="<?php echo esc_attr( $s['alt'] ?? '' ); ?>"><?php endif; ?>
            <?php foreach ( $rows as $i=>$row ) :
                $pos = sprintf( '--mx:%d%%;--my:%d%%', min( 100, absint( $row['x'] ?? 50 ) ), min( 100, absint( $row['y'] ?? 50 ) ) ); ?>
                <button type="button" data-choice style="<?php echo esc_attr( $pos ); ?>" id="<?php echo esc_attr( $uid . 't' . $i ); ?>" aria-controls="<?php echo esc_attr( $uid . 'p' . $i ); ?>" aria-label="<?php echo esc_attr( $row['title'] ); ?>"><?php echo esc_html( 'tabs' === $k ? $row['title'] : $i + 1 ); ?></button>
            <?php endforeach; ?>
            </div>
            <?php foreach ( $rows as $i=>$row ) : ?>
                <div data-pane id="<?php echo esc_attr( $uid . 'p' . $i ); ?>" aria-labelledby="<?php echo esc_attr( $uid . 't' . $i ); ?>"><strong><?php echo esc_html( $row['title'] ); ?></strong><p><?php echo esc_html( $row['body'] ?? '' ); ?></p></div>
            <?php endforeach; ?>
        <?php endif; ?>
        </div>
        <?php
    }
}
