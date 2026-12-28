<?php
/**
 * Shared helpers. Loaded before every other module, in every mode, so store
 * tools never depend on the form or Desk modules being active.
 */
namespace Marsa\Desk {
    defined( 'ABSPATH' ) || exit;

    /**
     * Built-in Arabic wording for a string that already went through gettext.
     * A language pack always wins: the fallback is used only while $text is untranslated.
     */
    function tr( $text, $ar ) {
        if ( 0 !== strpos( determine_locale(), 'ar' ) || preg_match( '/\p{Arabic}/u', $text ) ) {
            return $text;
        }
        return $ar;
    }

    function label( $text, $ar ) {
        echo esc_html( tr( $text, $ar ) );
    }
}

namespace {
    defined( 'ABSPATH' ) || exit;

    /** White-label wording belongs to the optional agency module. */
    function marsa_core_branded() {
        return function_exists( 'Marsa\Agency\branded' ) && \Marsa\Agency\branded();
    }

    function marsa_core_widget_brand() {
        return marsa_core_branded() ? esc_html( \Marsa\Agency\name() ) : __( 'Marsa', 'marsa-core' );
    }

    function marsa_core_form_title() {
        if ( marsa_core_branded() ) {
            return marsa_core_widget_brand() . ' · ' . \Marsa\Desk\tr( __( 'Form', 'marsa-core' ), 'نموذج' );
        }
        return __( 'Marsa Form', 'marsa-core' );
    }

    function marsa_core_in_panel( $name ) {
        return ! in_array( $name, (array) get_option( 'marsa_panel_hidden', array() ), true );
    }

    /** Forms offered to store tools, from whichever plugin currently handles submissions. */
    function marsa_core_available_forms() {
        if ( function_exists( 'marsa_core_form_choices' ) ) {
            return marsa_core_form_choices();
        }
        return function_exists( 'rqel_form_choices' ) ? (array) rqel_form_choices() : array();
    }

    function marsa_core_available_form( $reference ) {
        if ( function_exists( 'marsa_core_embed' ) ) {
            return (string) marsa_core_embed( $reference );
        }
        return function_exists( 'rqel_embed' ) ? (string) rqel_embed( $reference ) : '';
    }

    /**
     * Markup allowed in rendered forms and sections, used with wp_kses() at every
     * point where a block, shortcode or widget hands its HTML back to WordPress.
     */
    function marsa_core_allowed_html() {
        static $allowed = null;
        if ( null !== $allowed ) {
            return $allowed;
        }
        // wp_kses() supports a wildcard for data attributes only, so ARIA names are listed.
        $common = array_fill_keys( array( 'id', 'class', 'style', 'title', 'dir', 'lang', 'role', 'hidden', 'inert', 'tabindex', 'data-*',
            'aria-atomic', 'aria-busy', 'aria-checked', 'aria-controls', 'aria-current', 'aria-describedby', 'aria-disabled',
            'aria-errormessage', 'aria-expanded', 'aria-haspopup', 'aria-hidden', 'aria-invalid', 'aria-label', 'aria-labelledby',
            'aria-live', 'aria-modal', 'aria-multiselectable', 'aria-orientation', 'aria-owns', 'aria-placeholder', 'aria-pressed',
            'aria-readonly', 'aria-required', 'aria-roledescription', 'aria-selected', 'aria-sort', 'aria-valuemax', 'aria-valuemin',
            'aria-valuenow', 'aria-valuetext' ), true );
        $field  = $common + array_fill_keys( array(
            'name', 'value', 'type', 'required', 'disabled', 'readonly', 'placeholder', 'autocomplete', 'autofocus',
            'min', 'max', 'step', 'minlength', 'maxlength', 'pattern', 'size', 'multiple', 'checked', 'selected',
            'accept', 'capture', 'inputmode', 'rows', 'cols', 'wrap', 'for', 'form', 'label', 'list', 'src', 'alt', 'width', 'height',
        ), true );
        $forms = array(
            'form'     => $common + array_fill_keys( array( 'action', 'method', 'enctype', 'novalidate', 'name', 'target', 'autocomplete', 'accept-charset' ), true ),
            'fieldset' => $field, 'legend' => $common, 'label' => $field, 'input' => $field, 'select' => $field,
            'optgroup' => $field, 'option' => $field, 'textarea' => $field, 'button' => $field, 'datalist' => $common,
            'output'   => $field, 'canvas' => $field, 'progress' => $field, 'meter' => $field,
            'details'  => $common + array( 'open' => true, 'name' => true ), 'summary' => $common,
        );
        $image = $common + array_fill_keys( array( 'src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ), true );
        $icon  = $common + array_fill_keys( array( 'xmlns', 'viewbox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
            'fill-rule', 'clip-rule', 'opacity', 'transform', 'd', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'points', 'focusable' ), true );
        $allowed = array_merge(
            wp_kses_allowed_html( 'post' ),
            $forms,
            array( 'img' => $image, 'bdi' => $common ),
            array_fill_keys( array( 'svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse' ), $icon )
        );
        return $allowed;
    }
}
