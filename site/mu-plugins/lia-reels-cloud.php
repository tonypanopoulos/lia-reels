<?php
/**
 * Plugin Name: Lia — Reels από το «σύννεφο» (GitHub Actions)
 * Description: 28/11/2026: ο λάπτοπ όπου φτιάχνονταν τα reels κάηκε → τα reels φτιάχνονται πλέον στο GitHub Actions
 *              (github.com/tonypanopoulos/lia-reels), χωρίς κανέναν υπολογιστή.
 *              1) /wp-json/lia/v1/reels-feed : δημόσια στοιχεία εκδρομών Αθήνας (τίτλος, τιμή, ημερομηνίες) + πλάνα Pexels
 *                 (μόνο τοπία/αξιοθέατα, όχι πρόσωπα/φαγητά — το κλειδί Pexels μένει μόνο εδώ).
 *              2) κάθε ώρα κατεβάζει από το release «reels» ό,τι άλλαξε, σβήνει ό,τι δεν ισχύει, γράφει reels-meta.json
 *                 και καθαρίζει την cache. Χωρίς κωδικούς: το repo είναι δημόσιο.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'LIA_RC_REPO', 'tonypanopoulos/lia-reels' );

function lia_rc_home() { return dirname( dirname( dirname( rtrim( ABSPATH, '/' ) ) ) ); }
function lia_rc_json( $f ) { $p = lia_rc_home() . '/lia-tools/' . $f; return file_exists( $p ) ? (array) json_decode( preg_replace( '/^\xEF\xBB\xBF/', '', (string) file_get_contents( $p ) ), true ) : array(); }

/* Pexels: κάθετα βίντεο ≥6″, φιλτράρισμα από την περιγραφή (όχι άνθρωποι/φαγητά). Cache 30 μέρες. */
function lia_rc_pv( $q, &$budget ) {
	$ck = 'lia_reel_pv5_' . md5( $q ); $c = get_transient( $ck ); if ( false !== $c ) { return (array) $c; }
	if ( $budget <= 0 ) { return array(); } $budget--;
	$key = trim( (string) get_option( 'lia_aa_pexels_key', '' ) ); if ( '' === $key ) { return array(); }
	$r = wp_remote_get( add_query_arg( array( 'query' => $q, 'orientation' => 'portrait', 'per_page' => 60 ), 'https://api.pexels.com/videos/search' ), array( 'headers' => array( 'Authorization' => $key ), 'timeout' => 20 ) );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) ) { return array(); }
	$BAD = '/\b(wom[ae]n|m[ae]n|girls?|boys?|guy|lady|ladies|people|person|persons|couple|family|child(ren)?|kids?|baby|friends?|tourists?|travell?ers?|selfie|portrait|face|faces|smil\w*|laugh\w*|model|dancer|dancing|crowd|hands?|holding|posing|bride|groom|wedding|teen\w*|students?|worker|businessman|businesswoman|food|eat\w*|dish|meal|restaurant|cook\w*|chef|drink\w*|coffee|tea|wine|beer|cocktail|dessert|cake|pizza|pasta|burger|breakfast|dinner|lunch|plate|bread|market|markets|stall|street|streets|bazaar|souk|festival|parade|carnival|walking|walk|shopping|performer|musician|singer|fruit|vegetables?)\b/i';
	$out = array();
	foreach ( (array) ( json_decode( wp_remote_retrieve_body( $r ), true )['videos'] ?? array() ) as $v ) {
		if ( ( $v['duration'] ?? 0 ) < 6 || ( $v['width'] ?? 0 ) >= ( $v['height'] ?? 0 ) ) { continue; }
		if ( preg_match( $BAD, str_replace( '-', ' ', strtolower( (string) parse_url( (string) ( $v['url'] ?? '' ), PHP_URL_PATH ) ) ) ) ) { continue; }
		$best = null;
		foreach ( (array) $v['video_files'] as $f ) {
			if ( ( $f['file_type'] ?? '' ) !== 'video/mp4' || empty( $f['height'] ) ) { continue; }
			if ( $f['height'] >= 1600 && $f['height'] <= 2600 && ( ! $best || $f['height'] < $best['height'] ) ) { $best = $f; }
		}
		if ( $best ) { $out[] = $best['link']; }
	}
	set_transient( $ck, $out, 30 * DAY_IN_SECONDS );
	return $out;
}

function lia_rc_feed() {
	$c = get_transient( 'lia_rc_feed' ); if ( false !== $c ) { return $c; }
	global $wpdb;
	$Q = lia_rc_json( 'dest-queries.json' ); $SQ = lia_rc_json( 'svc-queries.json' ); $budget = 40; $used = array();
	$img = function ( $aid ) { $u = $aid ? wp_get_attachment_image_url( (int) $aid, 'full' ) : ''; return $u ?: ''; };
	$head = function ( $t ) {
		$s = preg_replace( '/^(Χριστούγεννα|Πρωτοχρονιά|Θεοφάνεια|Απόκριες|Πάσχα|Ρεβεγιόν|Γιορτές|Εορταστικ\S*|Πρωτομαγιά)\s+(στη|στο|στην|στον|στις|στα|σε)?\s*/u', '', $t );
		return trim( preg_split( '/\s*(?:–|—|-|,|\||\(|:|&| και )\s*/u', $s )[0] );
	};
	$out = array( 'tours' => array(), 'svc' => array(), 'generated' => wp_date( 'c' ) );
	$today = strtotime( 'today midnight' );
	foreach ( lia_wpo_tours() as $p ) {
		$id = $p->ID;
		if ( lia_wpo_city_slug( $id ) !== 'athina' || lia_wpo_is_full( $id ) ) { continue; }
		$d = lia_wpo_data( $id ); if ( '' === trim( (string) $d['date'] ) || ! empty( $d['wait'] ) ) { continue; }
		$dp = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( "SELECT check_in, CAST(adult_price AS DECIMAL(12,2)) p FROM {$wpdb->prefix}st_tour_availability WHERE post_id=%d AND status='available' AND check_in>=%d", $id, $today ) ) as $r ) {
			$k = wp_date( 'Y-m-d', (int) $r->check_in ); if ( (float) $r->p > 0 ) { $dp[ $k ] = isset( $dp[ $k ] ) ? min( $dp[ $k ], (float) $r->p ) : (float) $r->p; }
		}
		$closed = function_exists( 'lia_ts_closed_dates' ) ? lia_ts_closed_dates( $id ) : array();
		foreach ( array_keys( $dp ) as $k ) { if ( isset( $closed[ $k ] ) ) { unset( $dp[ $k ] ); } }
		if ( ! $dp ) { continue; } ksort( $dp );
		$title = html_entity_decode( (string) $d['title'], ENT_QUOTES, 'UTF-8' );
		$q = trim( (string) ( $Q[ $head( $title ) ] ?? '' ) ); $clips = array();
		if ( '' !== $q ) {
			foreach ( array( $q . ' aerial', $q ) as $qq ) { $clips = array_values( array_unique( array_merge( $clips, lia_rc_pv( $qq, $budget ) ) ) ); if ( count( $clips ) >= 12 ) { break; } }
			if ( count( $clips ) >= 3 ) { $k = $used[ $q ] = ( $used[ $q ] ?? -1 ) + 1; $L = count( $clips ); $pick = array(); for ( $i = 0; $i < min( 12, $L ); $i++ ) { $pick[] = $clips[ ( $k * 4 + $i ) % $L ]; } $clips = array_values( array_unique( $pick ) ); } else { $clips = array(); }
		}
		$air = function_exists( 'lia_wpo_air_note' ) && 'Αεροπορικώς' === $d['kind'] ? lia_wpo_air_note( $id ) : 'Τελική τιμή';
		$t = array( 'id' => $id, 'title' => $title, 'kind' => $d['kind'], 'dur' => $d['dur'], 'date' => $d['date'], 'price' => (float) $d['price'], 'note' => $d['note'], 'air' => $air, 'dates' => array_keys( $dp ), 'clips' => $clips );
		$t['hash'] = md5( wp_json_encode( array( $t['title'], $t['dur'], $t['date'], $t['price'], $t['note'], $t['air'], $t['dates'], array_slice( $clips, 0, 4 ) ) ) );
		$out['tours'][] = $t;
	}
	foreach ( $SQ as $slug => $qs ) { $all = array(); foreach ( (array) $qs as $q ) { $all = array_merge( $all, array_slice( lia_rc_pv( $q, $budget ), 0, 4 ) ); } $out['svc'][ 'svc-' . $slug ] = array_values( array_unique( $all ) ); }
	set_transient( 'lia_rc_feed', $out, $budget > 0 ? 6 * HOUR_IN_SECONDS : 20 * MINUTE_IN_SECONDS );
	return $out;
}
add_action( 'rest_api_init', function () {
	register_rest_route( 'lia/v1', '/reels-feed', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () { return rest_ensure_response( lia_rc_feed() ); } ) );
} );

/* Κάθε ώρα: συγχρονισμός με το release «reels» του GitHub (απευθείας λήψεις, χωρίς GitHub API — όχι όρια) */
function lia_rc_pull() {
	if ( get_transient( 'lia_rc_lock' ) ) { return 'locked'; } set_transient( 'lia_rc_lock', 1, 240 );
	@set_time_limit( 280 );
	$base = 'https://github.com/' . LIA_RC_REPO . '/releases/download/reels/';
	$r = wp_remote_get( $base . 'manifest.json?t=' . time(), array( 'timeout' => 40, 'redirection' => 5 ) );
	$m = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) || ! is_array( $m ) || ! $m ) { delete_transient( 'lia_rc_lock' ); update_option( 'lia_rc_last', array( 'at' => wp_date( 'd/m/Y H:i' ), 'err' => 'manifest ' . wp_remote_retrieve_response_code( $r ) . ' ' . ( is_wp_error( $r ) ? $r->get_error_message() : '' ) ), false ); return 'nomanifest'; }
	$u = wp_upload_dir(); $dir = $u['basedir'] . '/lia-posters'; wp_mkdir_p( $dir . '/social/videos' );
	$st = (array) get_option( 'lia_rc_state', array() );
	$n = 0; $left = 0; $t0 = time(); $meta = array();
	foreach ( $m as $key => $x ) {
		if ( 'tour' === ( $x['kind'] ?? '' ) ) { $meta[ (int) $x['id'] ] = array( 'd' => (array) $x['d'], 'p' => (float) $x['p'] ); }
		$target = $dir . '/' . ( 'svc' === ( $x['kind'] ?? '' ) ? $x['target'] : $key );
		if ( file_exists( $target ) && ( $st[ $key ] ?? '' ) === ( $x['hash'] ?? '' ) ) { continue; }
		if ( time() - $t0 > 200 ) { $left++; continue; }
		$tmp = $target . '.part';
		$res = wp_remote_get( $base . rawurlencode( $key ), array( 'timeout' => 90, 'redirection' => 5, 'stream' => true, 'filename' => $tmp ) );
		if ( 200 === (int) wp_remote_retrieve_response_code( $res ) && file_exists( $tmp ) && filesize( $tmp ) > 100000 ) { rename( $tmp, $target ); $st[ $key ] = $x['hash'] ?? ''; $n++; } else { @unlink( $tmp ); $left++; }
	}
	foreach ( (array) glob( $dir . '/*-reel.mp4' ) as $f ) { if ( ! isset( $m[ basename( $f ) ] ) ) { @unlink( $f ); unset( $st[ basename( $f ) ] ); $n++; } }
	update_option( 'lia_rc_state', $st, false );
	file_put_contents( $dir . '/reels-meta.json', wp_json_encode( $meta ) );
	update_option( 'lia_rc_last', array( 'at' => wp_date( 'd/m/Y H:i' ), 'new' => $n, 'left' => $left, 'total' => count( $m ) ), false );
	delete_transient( 'lia_rc_lock' );
	if ( $n ) { do_action( 'litespeed_purge_all' ); }
	if ( $left ) { wp_schedule_single_event( time() + 60, 'lia_rc_pull_more' ); }
	return compact( 'n', 'left' );
}
add_action( 'lia_rc_pull', 'lia_rc_pull' );
add_action( 'lia_rc_pull_more', 'lia_rc_pull' );
add_action( 'init', function () { if ( ! wp_next_scheduled( 'lia_rc_pull' ) ) { wp_schedule_event( time() + 300, 'hourly', 'lia_rc_pull' ); } } );
/* κατάσταση + χειροκίνητη εκκίνηση (το πολύ μία φορά ανά 4 λεπτά λόγω κλειδώματος) */
add_action( 'rest_api_init', function () {
	register_rest_route( 'lia/v1', '/reels-sync', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
		$res = get_transient( 'lia_rc_kick' ) ? 'skipped' : ( set_transient( 'lia_rc_kick', 1, 240 ) ? lia_rc_pull() : '' );
		return array( 'run' => $res, 'last' => get_option( 'lia_rc_last' ), 'next' => wp_next_scheduled( 'lia_rc_pull' ), 'cron_disabled' => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON );
	} ) );
} );
