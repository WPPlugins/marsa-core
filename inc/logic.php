<?php
/** Conditional fields, pages and delivery. Only validated visible inputs are sources. */
defined( 'ABSPATH' ) || exit;

function marsa_core_logic_types() {
    return [
        'choice' => [ 'select','multi','checks','radio','yesno','consent','terms','imagechoice','item' ],
        'number' => [ 'number','integer','quantity','currency','range','rating','nps' ],
        'text' => [ 'text','textarea','company','job','email','phone' ],
        'date' => [ 'date','time','month','datetime-local' ],
    ];
}

function marsa_core_logic_kind( $type ) {
    foreach ( marsa_core_logic_types() as $kind => $types ) {
        if ( in_array( $type, $types, true ) ) return $kind;
    }
    return '';
}

// Reading the legacy shape does not change its saved schema or invalidate a draft.
function marsa_core_groups( $field ) {
    if ( isset( $field['logic'] ) ) return $field['logic'];
    if ( empty( $field['when'] ) ) return [];
    $rules = [];
    foreach ( [ '', '2' ] as $suffix ) {
        if ( ! empty( $field['when'.$suffix] ) ) {
            $rules[] = [ 'source'=>$field['when'.$suffix], 'op'=>$field['compare'.$suffix] ?? 'eq', 'value'=>$field['equals'.$suffix] ?? '', 'kind'=>'choice' ];
        }
    }
    return [ [ 'mode'=>$field['join'] ?? 'all', 'rules'=>$rules ] ];
}

/** Reject the whole expression on a broken reference. Dropping one predicate could widen a mail route. */
function marsa_core_compile_logic( $groups, $indexed ) {
    if ( ! is_array( $groups ) || count( $groups ) > 4 ) return false;
    $clean = [];
    foreach ( $groups as $group ) {
        if ( ! is_array( $group ) || ! in_array( $group['mode'] ?? '', [ 'all','any' ], true )
            || empty( $group['rules'] ) || ! is_array( $group['rules'] ) || count( $group['rules'] ) > 8 ) return false;
        $rules = [];
        foreach ( $group['rules'] as $rule ) {
            if ( ! is_array( $rule ) || ! is_string( $rule['source'] ?? null ) || ! isset( $indexed[$rule['source']] )
                || ! is_string( $rule['op'] ?? null ) || ! is_scalar( $rule['value'] ?? '' ) ) return false;
            $source = $rule['source'];
            $field = $indexed[$source];
            $kind = marsa_core_logic_kind( $field['type'] );
            if ( ! $kind ) return false;
            $op = $rule['op'];
            $allowed = [ 'eq', 'ne', 'empty', 'filled' ];
            if ( 'text' === $kind ) $allowed = array_merge( $allowed, [ 'contains','starts','ends' ] );
            if ( 'number' === $kind || 'date' === $kind ) $allowed = array_merge( $allowed, [ 'lt','lte','gt','gte' ] );
            if ( ! in_array( $op, $allowed, true ) ) return false;
            $value = marsa_core_text( $rule['value'] ?? '', 350 );
            if ( in_array( $op, [ 'empty','filled' ], true ) ) {
                $value = '';
            } elseif ( '' === $value ) {
                return false;
            } elseif ( 'choice' === $kind ) {
                $options = in_array( $field['type'], [ 'consent','terms' ], true ) ? [ '1'=>true ] : marsa_core_specs( $field );
                if ( ! array_key_exists( $value, $options ) ) return false;
            } elseif ( 'number' === $kind ) {
                if ( ! is_numeric( $value ) || ! is_finite( (float) $value ) || abs( (float) $value ) > 1e9 ) return false;
            } elseif ( 'date' === $kind ) {
                $format = [ 'date'=>'Y-m-d','time'=>'H:i','month'=>'Y-m','datetime-local'=>'Y-m-d\TH:i' ][$field['type']];
                $date = DateTimeImmutable::createFromFormat( '!'.$format, $value );
                if ( ! $date || $date->format( $format ) !== $value ) return false;
            }
            $rules[] = compact( 'source','op','value','kind' );
        }
        $clean[] = [ 'mode'=>$group['mode'], 'rules'=>$rules ];
    }
    return $clean;
}

function marsa_core_rule_passes( $rule, $answers ) {
    if ( ! isset( $answers[$rule['source']] ) ) return false;
    $values = $answers[$rule['source']];
    $op = $rule['op'];
    $target = $rule['value'];
    if ( 'empty' === $op ) return ! $values;
    if ( 'filled' === $op ) return (bool) $values;
    if ( ! $values ) return 'ne' === $op;
    $value = $values[0];
    if ( 'number' === $rule['kind'] ) {
        $value = (float) $value;
        $target = (float) $target;
        $values = [ $value ];
    }
    switch ( $op ) {
        case 'eq': return in_array( $target, $values, true );
        case 'ne': return ! in_array( $target, $values, true );
        case 'contains': return str_contains( $value, $target );
        case 'starts': return str_starts_with( $value, $target );
        case 'ends': return str_ends_with( $value, $target );
        case 'gt': return $value > $target;
        case 'gte': return $value >= $target;
        case 'lt': return $value < $target;
        case 'lte': return $value <= $target;
    }
    return false;
}

function marsa_core_matches_rules( $field, $answers ) {
    $groups = marsa_core_groups( $field );
    if ( false === $groups ) return false;
    if ( ! $groups ) return true;
    foreach ( $groups as $group ) {
        $all = 'all' === $group['mode'];
        $pass = $all;
        foreach ( $group['rules'] as $rule ) {
            $pass = marsa_core_rule_passes( $rule, $answers );
            if ( $all !== $pass ) break;
        }
        if ( $pass ) return true;
    }
    return false;
}

function marsa_core_rule_attributes( $field ) {
    $groups = marsa_core_groups( $field );
    if ( [] !== $groups ) echo ' data-logic="'.esc_attr( wp_json_encode( $groups, JSON_UNESCAPED_UNICODE ) ).'"';
}

/** Portable templates. The stored choice values are the translated labels at creation time. */
function marsa_core_logic_presets( $email, $phone ) {
    $field = static function( $id, $type, $title, $extra=[] ) {
        return [ 'type'=>$type, 'id'=>$id, 'label'=>$title, 'required'=>true ] + $extra;
    };
    $options = static function( $a, $b ) { return [ 'options'=>$a."\n".$b ]; };
    $rule = static function( $source, $op, $value ) { return compact('source','op','value'); };
    $all = static function( ...$rules ) { return [ 'mode'=>'all', 'rules'=>$rules ]; };
    $store = $rule('fkind','eq',__('Online store','marsa-core'));
    return [
        'planner'=>[
            $field('fkind','radio',__('Project type','marsa-core'),$options(__('Online store','marsa-core'),__('Service website','marsa-core'))),
            $field('fbudget','currency',__('Budget','marsa-core'),['min'=>'0']),
            $field('furgent','yesno',__('Urgent delivery','marsa-core')),
            $field('fproducts','quantity',__('Number of products','marsa-core'),['logic'=>[$all($store)]]),
            $field('fpriority','step',__('Priority project details','marsa-core'),['logic'=>[
                $all($store,$rule('fbudget','gte','10000')),
                $all($rule('furgent','eq','yes')),
            ]]),
            $field('flaunch','date',__('Launch date','marsa-core')),
            $field('fscope','textarea',__('Project requirements','marsa-core')),
            $field('fcontact','step',__('How can we contact you?','marsa-core')),
            $email,$phone,
        ],
        'trade'=>[
            $field('fkind','select',__('Customer type','marsa-core'),$options(__('Business','marsa-core'),__('Individual','marsa-core'))),
            $field('fcompany','company',__('Trade name','marsa-core'),['logic'=>[$all($rule('fkind','eq',__('Business','marsa-core')))]]),
            $field('famount','quantity',__('Order volume','marsa-core')),
            $field('fdetails','textarea',__('Extra details','marsa-core'),['logic'=>[$all($rule('fkind','eq',__('Business','marsa-core')),$rule('famount','gte','50'))]]),
            $email,$phone,
        ],
        'training'=>[
            $field('fmethod','radio',__('Training format','marsa-core'),$options(__('On site','marsa-core'),__('Remote','marsa-core'))),
            $field('flocation','text',__('Training location','marsa-core'),['logic'=>[$all($rule('fmethod','eq',__('On site','marsa-core')))]]),
            $field('fpeople','quantity',__('Participants','marsa-core')),
            $field('fnotes','textarea',__('Group requirements','marsa-core'),['logic'=>[$all($rule('fpeople','gte','5'))]]),
            $email,$phone,
        ],
    ];
}
