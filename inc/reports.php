<?php
/** Private date-bounded aggregates. Use the same site timezone and filters as the inbox. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', static function () {
    $title = __('Form reports','marsa-core');
    $hook = add_submenu_page( 'edit.php?post_type=rqel_form', $title, $title, 'manage_options', 'marsa-reports', 'marsa_core_reports' );
    add_action( 'load-' . $hook, static function () {
        wp_enqueue_style( 'marsa-reports', MARSA_CORE_URL . 'assets/reports.css', array(), '1.0.0-r1' );
    } );
} );

function marsa_core_report_data( $days, $form_id, $end ) {
    $days = in_array( $days, array( 7, 14, 30 ), true ) ? $days : 14;
    $start = $end->modify( '-' . ( $days - 1 ) . ' days' );
    $filters = marsa_core_filters( array( 'form_id'=>$form_id, 'from_date'=>$start->format( 'Y-m-d' ), 'to_date'=>$end->format( 'Y-m-d' ) ) );
    $utc = new DateTimeZone( 'UTC' );
    $since = $start->modify( "-$days days" )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
    $until = $end->modify( '+1 day' )->setTimezone( $utc )->format( 'Y-m-d H:i:s' );
    $series = [];
    $precision = 13;
    // Preserve midnight boundaries through DST and fractional-hour UTC offsets.
    for ( $i = 0; $i <= $days; ++$i ) {
        $day = $start->modify( "+$i days" );
        if ( $day->getOffset() % 3600 ) {
            $precision = 16;
        }
        if ( $i < $days ) {
            $series[ $day->format( 'Y-m-d' ) ] = 0;
        }
    }
    [ $previous, $buckets, $rows ] = Marsa_Core_Entries::report(
        $filters['form_id'], $since, $start->setTimezone( $utc )->format( 'Y-m-d H:i:s' ), $until, $precision
    );
    foreach ( $buckets as $bucket ) {
        $date = get_date_from_gmt( $bucket->bucket . ( 13 === $precision ? ':00:00' : ':00' ), 'Y-m-d' );
        if ( isset( $series[ $date ] ) ) {
            $series[ $date ] += (int) $bucket->amount;
        }
    }
    $forms = array();
    $states = array_fill_keys( array_keys( marsa_core_statuses() ), 0 );
    $stars = 0;
    foreach ( $rows as $item ) {
        $id = (int) $item->form_id;
        if ( ! isset( $forms[$id] ) ) { $forms[$id] = array( 'title'=>$item->title, 'total'=>0, 'unread'=>0 ); }
        $forms[$id]['total'] += (int) $item->amount;
        $states[$item->state] = ( $states[$item->state] ?? 0 ) + (int) $item->amount;
        $stars += (int) $item->stars;
        if ( 'unread' === $item->state ) { $forms[$id]['unread'] += (int) $item->amount; }
    }
    uasort( $forms, static function ( $a,$b ) { return $b['total'] <=> $a['total']; } );
    return compact( 'filters','series','previous','states','stars','forms' );
}

function marsa_core_reports() {
    marsa_core_manager();
    $days = absint( marsa_core_view_arg( 'days', 14 ) );
    $id = absint( marsa_core_view_arg( 'form_id' ) );
    $date = marsa_core_filter_date( marsa_core_view_arg( 'until' ) );
    $end = new DateTimeImmutable( $date ?: 'today', wp_timezone() );
    $data = marsa_core_report_data( $days, $id, $end );
    $f = $data['filters'];
    $series = $data['series'];
    $sum = array_sum( $data['states'] );
    $diff = $sum - $data['previous'];
    $peak = max( 1, max( $series ) );
    $options = Marsa_Core_Entries::forms();
    $txt = static function ( $label ) { echo esc_html( $label ); };
    ?>
    <div class="wrap msr">
        <h1><?php $txt( __('Form reports','marsa-core') ); ?></h1>
        <form method="get" class="msr-tools">
            <input type="hidden" name="page" value="marsa-reports"><input type="hidden" name="post_type" value="rqel_form">
            <label><?php $txt( __('Form','marsa-core') ); ?><select name="form_id"><option value="0"><?php $txt( __('All forms','marsa-core') ); ?></option>
                <?php foreach ( $options as $o ) : ?><option value="<?php echo absint( $o->form_id ); ?>" <?php selected( $id, $o->form_id ); ?>><?php echo esc_html( $o->title ); ?></option><?php endforeach; ?>
            </select></label>
            <label><?php $txt( __('Period in days','marsa-core') ); ?><select name="days"><?php foreach ( array( 7,14,30 ) as $n ) : ?><option <?php selected( $n, count( $series ) ); ?>><?php echo absint( $n ); ?></option><?php endforeach; ?></select></label>
            <label><?php $txt( __('Through date','marsa-core') ); ?><input type="date" name="until" value="<?php echo esc_attr( $f['to_date'] ); ?>"></label>
            <button class="button"><?php $txt( __('Filter','marsa-core') ); ?></button>
            <a class="button msr-inbox" href="<?php echo esc_url( marsa_core_inbox_url( $f ) ); ?>"><?php $txt( __('View entries','marsa-core') ); ?> ↗</a>
            <?php foreach ( array('xlsx','csv') as $type ) : ?>
                <a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( $f + array( 'action'=>'rqel_export','format'=>$type ), admin_url( 'admin-post.php' ) ), 'rqel_export' ) ); ?>"><?php echo esc_html( 'xlsx' === $type ? 'Excel' : 'CSV' ); ?> ↓</a>
            <?php endforeach; ?>
        </form>
        <div class="msr-numbers">
            <?php foreach ( array( __('Total submissions','marsa-core')=>$sum,__('Unread','marsa-core')=>$data['states']['unread'],__('Starred','marsa-core')=>$data['stars'],__('Forms with entries','marsa-core')=>count( $data['forms'] ) ) as $title=>$value ) : ?>
                <div><span><?php $txt( $title ); ?></span><b><?php echo absint( $value ); ?></b></div>
            <?php endforeach; ?>
        </div>
        <section>
            <div class="msr-title"><h2><?php $txt( __('Daily submissions','marsa-core') ); ?></h2><span><bdi dir="ltr"><?php echo esc_html( sprintf( '%+d', $diff ) ); ?></bdi> <?php $txt( __('vs. previous period','marsa-core') ); ?></span></div>
            <div class="msr-scroll"><div class="msr-bars" dir="ltr" style="--msr-min:<?php echo absint( 34*count( $series ) ); ?>px">
                <?php foreach ( $series as $day=>$number ) :
                    $one = array_merge( $f, array( 'from_date'=>$day,'to_date'=>$day ) ); ?>
                    <a href="<?php echo esc_url( marsa_core_inbox_url( $one ) ); ?>" aria-label="<?php echo esc_attr( $day . ' · ' . $number ); ?>" title="<?php echo esc_attr( $day ); ?>">
                        <b><?php echo absint( $number ); ?></b><i style="height:<?php echo absint( 148*$number/$peak ); ?>px"></i><small><?php echo esc_html( substr( $day, 8, 2 ) . '/' . substr( $day, 5, 2 ) ); ?></small>
                    </a>
                <?php endforeach; ?>
            </div></div>
            <small><?php $txt( __('Includes all statuses. Select a day to see its entries.','marsa-core') ); ?></small>
        </section>
        <div class="msr-details"><section><h2><?php $txt( __('By form','marsa-core') ); ?></h2>
            <?php if ( ! $sum ) { $txt( __('No matching submissions.','marsa-core') ); } ?>
            <?php foreach ( $data['forms'] as $key=>$form ) : ?>
                <a href="<?php echo esc_url( marsa_core_inbox_url( array_merge( $f, array( 'form_id'=>$key ) ) ) ); ?>">
                    <span><?php echo esc_html( $form['title'] ); ?></span><b><?php echo absint( $form['total'] ); ?></b>
                    <i style="width:<?php echo absint( 100*$form['total']/max( 1,$sum ) ); ?>%"></i>
                </a>
            <?php endforeach; ?>
        </section><section><h2><?php $txt( __('Status','marsa-core') ); ?></h2>
            <?php foreach ( marsa_core_statuses() as $key=>$label ) : ?>
                <a href="<?php echo esc_url( marsa_core_inbox_url( array_merge( $f, array( 'state'=>$key ) ) ) ); ?>"><span><?php $txt( $label ); ?></span><b><?php echo absint( $data['states'][$key] ); ?></b></a>
            <?php endforeach; ?>
        </section></div>
    </div>
    <?php
}
