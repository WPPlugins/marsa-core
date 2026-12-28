<?php
/** Access to the private Marsa submissions table. */
defined( 'ABSPATH' ) || exit;

final class Marsa_Core_Entries {
    // Request-local only. Never copy submissions or attachments into a shared object cache.
    // The WordPress cache sniff cannot trace remember() through callbacks. Cache invalidation
    // is deliberately synchronous on every write, including failed compare-and-swap attempts.
    private static $memo = array();

    private static function remember( $method, $arguments, $load ) {
        global $wpdb;
        $key = hash( 'sha256', serialize( [ marsa_core_table(), get_current_user_id(), $method, $arguments ] ) );
        if ( ! array_key_exists( $key, self::$memo ) ) {
            $value = $load();
            if ( $wpdb->last_error || null === $value ) {
                return $value;
            }
            if ( count( self::$memo ) >= 16 ) {
                self::$memo = array();
            }
            self::$memo[ $key ] = $value;
        }
        return self::$memo[ $key ];
    }

    public static function insert( $data ) {
        global $wpdb;
        self::$memo = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Unique request_key enforces idempotent writes to the custom table.
        return $wpdb->insert( marsa_core_table(), $data );
    }

    public static function update( $changes, $where ) {
        global $wpdb;
        if ( empty( $where['id'] ) || ! is_numeric( $where['id'] ) || (int) $where['id'] < 1 ) {
            return false;
        }
        self::$memo = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Conditional updates must atomically check the previous delivery or booking state.
        return $wpdb->update( marsa_core_table(), $changes, $where );
    }

    public static function remove( $id ) {
        global $wpdb;
        self::$memo = [];
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Delete a single private entry including its stored files.
        return $wpdb->delete( marsa_core_table(), [ 'id' => absint( $id ) ] );
    }

    public static function purge( $cutoff ) {
        global $wpdb;
        self::$memo = [];
        // The inner limit materializes the derived table on MySQL. Recheck the date at deletion.
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One bounded retention batch on the private table.
        return $wpdb->query( $wpdb->prepare(
            'DELETE FROM %i WHERE created_at < %s AND id IN
             (SELECT id FROM (SELECT id FROM %i WHERE created_at < %s ORDER BY id LIMIT 100) AS expired)',
            marsa_core_table(), $cutoff, marsa_core_table(), $cutoff
        ) );
    }

    public static function entry( $id, $files ) {
        global $wpdb;
        if ( $files ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Do not retain attachment blobs beyond the authorized download.
            return $wpdb->get_row( $wpdb->prepare( 'SELECT attachments FROM %i WHERE id=%d', marsa_core_table(), $id ), ARRAY_A );
        }
        return self::remember( __FUNCTION__, [ $id ], static function () use ( $id, $wpdb ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom entry, memoized for the current request.
            return $wpdb->get_row( $wpdb->prepare(
                'SELECT id,form_id,form_title,created_at,state,starred,source_url,answers,note,mail_state FROM %i WHERE id=%d',
                marsa_core_table(), $id
            ), ARRAY_A );
        } );
    }

    public static function staff_page( $id ) {
        global $wpdb;
        return self::remember( __FUNCTION__, [ $id ], static function () use ( $id, $wpdb ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Per-user request memo for an assigned form only.
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT id,created_at,answers FROM %i WHERE form_id=%d AND state!='spam' ORDER BY id DESC LIMIT 100",
                marsa_core_table(), $id
            ) );
        } );
    }

    public static function forms() {
        global $wpdb;
        return self::remember( __FUNCTION__, [], static function () use ( $wpdb ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized list includes forms removed after submission.
            return $wpdb->get_results( $wpdb->prepare(
                'SELECT form_id,MAX(form_title) AS title FROM %i GROUP BY form_id ORDER BY title', marsa_core_table()
            ) );
        } );
    }

    private static function bounds( $filter ) {
        global $wpdb;
        $from = $filter['from_date'] ? get_gmt_from_date( $filter['from_date'] . ' 00:00:00' ) : '1000-01-01 00:00:00';
        $until = '9999-12-31 23:59:59';
        if ( $filter['to_date'] ) {
            $day = new DateTimeImmutable( $filter['to_date'], wp_timezone() );
            $until = $day->modify( '+1 day' )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
        }
        $term = '%' . $wpdb->esc_like( $filter['find'] ) . '%';
        return [ $from, $until, $filter['form_id'], $filter['state'], $filter['star'], $filter['find'], $term ];
    }

    public static function counts( $filter ) {
        global $wpdb;
        return self::remember( __FUNCTION__, func_get_args(), static function () use ( $wpdb, $filter ) {
            [ $from, $until, $form, $state, $star, $search, $term ] = self::bounds( $filter );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized request-local view over the custom entries table.
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT state, COUNT(*) AS total FROM %i WHERE created_at >= %s AND created_at < %s
                AND (%d = 0 OR form_id = %d) AND (%s = '' OR state = %s)
                AND (%d = 0 OR starred = 1)
                AND (%s = '' OR search_text LIKE %s OR form_title LIKE %s OR id = %d) GROUP BY state",
                marsa_core_table(), $from, $until, $form, $form, $state, $state,
                $star, $search, $term, $term, absint( $search )
            ), OBJECT_K );
        } );
    }

    public static function inbox( $filter, $offset ) {
        global $wpdb;
        return self::remember( __FUNCTION__, func_get_args(), static function () use ( $wpdb, $filter, $offset ) {
            [ $from, $until, $form, $state, $star, $search, $term ] = self::bounds( $filter );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized request-local view over the custom entries table.
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT id,form_title,created_at,state,starred,search_text FROM %i WHERE created_at >= %s AND created_at < %s
                AND (%d = 0 OR form_id = %d) AND (%s = '' OR state = %s)
                AND (%d = 0 OR starred = 1)
                AND (%s = '' OR search_text LIKE %s OR form_title LIKE %s OR id = %d) ORDER BY id DESC LIMIT 25 OFFSET %d",
                marsa_core_table(), $from, $until, $form, $form, $state, $state,
                $star, $search, $term, $term, absint( $search ), absint( $offset )
            ) );
        } );
    }

    public static function ceiling( $filter ) {
        global $wpdb;
        [ $from, $until, $form, $state, $star, $search, $term ] = self::bounds( $filter );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-pass private export with a fixed high-water mark. Never retain the export in cache.
        return $wpdb->get_var( $wpdb->prepare(
            "SELECT MAX(id) FROM %i WHERE created_at >= %s AND created_at < %s
            AND (%d = 0 OR form_id = %d) AND (%s = '' OR state = %s)
            AND (%d = 0 OR starred = 1)
            AND (%s = '' OR search_text LIKE %s OR form_title LIKE %s OR id = %d)",
            marsa_core_table(), $from, $until, $form, $form, $state, $state,
            $star, $search, $term, $term, absint( $search )
        ) );
    }

    public static function export_rows( $filter, $cursor, $ceiling ) {
        global $wpdb;
        [ $from, $until, $form, $state, $star, $search, $term ] = self::bounds( $filter );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One-pass private export with a fixed high-water mark. Never retain the export in cache.
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT id,form_id,form_title,created_at,state,source_url,answers FROM %i WHERE created_at >= %s AND created_at < %s
            AND (%d = 0 OR form_id = %d) AND (%s = '' OR state = %s)
            AND (%d = 0 OR starred = 1)
            AND (%s = '' OR search_text LIKE %s OR form_title LIKE %s OR id = %d) AND id > %d AND id <= %d ORDER BY id LIMIT 100",
            marsa_core_table(), $from, $until, $form, $form, $state, $state,
            $star, $search, $term, $term, absint( $search ), $cursor, $ceiling
        ) );
    }

    public static function bulk( $filter, $target, $ids ) {
        global $wpdb;
        $ids = array_values( array_filter( array_map( 'absint', $ids ) ) );
        if ( ! $ids || count( $ids ) > 25 || ! isset( marsa_core_statuses()[ $target ] ) ) {
            return false;
        }
        $ids = array_pad( $ids, 25, $ids[0] );
        self::$memo = [];
        [ $from, $until, $form, $state, $star, $search, $term ] = self::bounds( $filter );
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- One atomic update for at most 25 authorized entries. Request cache invalidated above.
        return $wpdb->query( $wpdb->prepare(
            "UPDATE %i SET state=%s WHERE created_at >= %s AND created_at < %s
            AND (%d = 0 OR form_id = %d) AND (%s = '' OR state = %s)
            AND (%d = 0 OR starred = 1)
            AND (%s = '' OR search_text LIKE %s OR form_title LIKE %s OR id = %d) AND id IN (%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d,%d)",
            marsa_core_table(), $target, $from, $until, $form, $form, $state, $state,
            $star, $search, $term, $term, absint( $search ),
            $ids[0], $ids[1], $ids[2], $ids[3], $ids[4], $ids[5], $ids[6], $ids[7], $ids[8], $ids[9], $ids[10], $ids[11], $ids[12], $ids[13], $ids[14], $ids[15], $ids[16], $ids[17], $ids[18], $ids[19], $ids[20], $ids[21], $ids[22], $ids[23], $ids[24]
        ) );
    }

    public static function leads( $stage, $owner, $query, $offset ) {
        global $wpdb;
        return self::remember( __FUNCTION__, func_get_args(), static function () use ( $wpdb, $stage, $owner, $query, $offset ) {
            $term = '%' . $wpdb->esc_like( $query ) . '%';
            $table = marsa_core_table();
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized private lead totals.
            $total = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM %i WHERE state NOT IN ('spam','archived')
                 AND (%s = '' OR lead_stage=%s) AND (%s = '' OR lead_owner=%d)
                 AND (%s = '' OR search_text LIKE %s)",
                $table, $stage, $stage, $owner, $owner, $query, $term
            ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized private lead summary.
            $counts = $wpdb->get_results( $wpdb->prepare(
                "SELECT lead_stage, COUNT(*) AS amount FROM %i WHERE state NOT IN ('spam','archived') GROUP BY lead_stage",
                $table
            ), OBJECT_K );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized private lead page.
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT id,created_at,form_title,lead_stage,lead_owner,hook_state,hook_tries,answers
                 FROM %i WHERE state NOT IN ('spam','archived')
                 AND (%s = '' OR lead_stage=%s) AND (%s = '' OR lead_owner=%d)
                 AND (%s = '' OR search_text LIKE %s) ORDER BY id DESC LIMIT 15 OFFSET %d",
                $table, $stage, $stage, $owner, $owner, $query, $term, $offset
            ) );
            return [ $total, $counts, $rows ];
        } );
    }

    public static function report( $form, $since, $start, $end, $precision ) {
        global $wpdb;
        return self::remember( __FUNCTION__, func_get_args(), static function () use ( $wpdb, $form, $since, $start, $end, $precision ) {
            $table = marsa_core_table();
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized aggregate for the preceding period.
            $previous = (int) $wpdb->get_var( $wpdb->prepare(
                'SELECT COUNT(*) FROM %i WHERE created_at >= %s AND created_at < %s AND (%d = 0 OR form_id = %d)',
                $table, $since, $start, $form, $form
            ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized UTC aggregates. No dependency on server time-zone tables.
            $buckets = $wpdb->get_results( $wpdb->prepare(
                'SELECT SUBSTR(created_at,1,%d) AS bucket, COUNT(*) AS amount FROM %i
                 WHERE created_at >= %s AND created_at < %s AND (%d = 0 OR form_id = %d) GROUP BY bucket',
                $precision, $table, $start, $end, $form, $form
            ) );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- Memoized per-form counts for the same period.
            $rows = $wpdb->get_results( $wpdb->prepare(
                'SELECT form_id,MAX(form_title) AS title,state,COUNT(*) AS amount,SUM(starred) AS stars
                 FROM %i WHERE created_at >= %s AND created_at < %s AND (%d = 0 OR form_id = %d) GROUP BY form_id,state',
                $table, $start, $end, $form, $form
            ) );
            return [ $previous, $buckets, $rows ];
        } );
    }
}
