<?php
/**
 * Plugin Name: Lia — Reels v9: σωστός τόπος ανά εκδρομή
 * Description: 7/12/2026 Tony: «μόνο πλάνα του τόπου», «αναλόγως η εποχή». Διορθώνει τα reels όπου ο γενικός κανόνας
 *              έπιανε λάθος τόπο (Κοπαόνικ → φθινοπωρινό Βελιγράδι) ή κανένα πλάνο (Κάιρο, Κίνα → παλιά γενικά πλάνα,
 *              ίδιο πρώτο πλάνο σε όλες τις εκδρομές Κίνας). Ψάχνει με τον συγκεκριμένο τόπο που αναφέρει πρώτος ο τίτλος
 *              και αλλάζει τη σειρά ανά εκδρομή, ώστε να μην ξεκινούν όλα με το ίδιο πλάνο. Αν δεν βρει ≥3 πλάνα, αφήνει ό,τι υπήρχε.
 *              Χρησιμοποιεί τις συναρτήσεις του lia-reels-feed-v9.php (ίδια φίλτρα: χωρίς ανθρώπους/φαγητά, κάθετα, ≥1080×1920).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lia_r9p_places() {
	return array(
		'Κοπαόνικ' => 'Kopaonik ski resort', 'Ζανγκτζιατζιέ' => 'Zhangjiajie', 'Άβαταρ' => 'Zhangjiajie',
		'Τσονγκτσίνγκ' => 'Chongqing', 'Θιβέτ' => 'Tibet Lhasa', 'Γιουνάν' => 'Yunnan', 'Σιτσουάν' => 'Sichuan mountains',
		'Γκουιλίν' => 'Guilin', 'Σουτσόου' => 'Suzhou', 'Υδάτινες' => 'Suzhou canal', 'Σαγκάη' => 'Shanghai', 'Σανγκάη' => 'Shanghai',
		'Σιάν' => 'Xian', 'Ξιάν' => 'Xian', 'Πεκίνο' => 'Beijing Forbidden City', 'Δρόμο του Μεταξιού' => 'Great Wall China',
		'Πυραμίδ' => 'Giza pyramids', 'Κάιρο' => 'Giza pyramids', 'Αμπού Σιμπέλ' => 'Abu Simbel', 'Νείλο' => 'Nile river',
		'Τζιμπουτί' => 'Djibouti Lake Assal',
	);
}

/* ο τόπος που αναφέρεται ΠΡΩΤΟΣ στον τίτλο */
function lia_r9p_query( $title ) {
	$best = ''; $pos = PHP_INT_MAX;
	foreach ( lia_r9p_places() as $gr => $en ) {
		$p = mb_stripos( $title, $gr );
		if ( false !== $p && $p < $pos ) { $pos = $p; $best = $en; }
	}
	return $best;
}

function lia_r9p_clips( $t, &$budget ) {
	$q = lia_r9p_query( (string) $t['title'] );
	if ( '' === $q || ! function_exists( 'lia_r9_pv' ) || ! function_exists( 'lia_r9_queries' ) ) { return null; }
	$season = (string) ( $t['season'] ?? '' ); $seasonal = '' !== $season;
	$SW = array( 'christmas' => 'christmas|xmas|festive|holiday|lights|snow|winter', 'winter' => 'snow|winter|frozen|ice', 'spring' => 'spring|blossom|bloom|flowers|tulip|cherry', 'summer' => 'summer|beach|sunny', 'autumn' => 'autumn|fall|foliage' );
	$rx = ( $seasonal && isset( $SW[ $season ] ) ) ? '/\b(' . $SW[ $season ] . ')/' : '';
	$qw = preg_split( '/\s+/', strtolower( $q ) ); usort( $qw, function ( $a, $b ) { return strlen( $b ) - strlen( $a ); } );
	$place = '/\b' . preg_quote( substr( $qw[0], 0, max( 4, strlen( $qw[0] ) - 1 ) ), '/' ) . '/';
	$sc = array();
	foreach ( lia_r9_queries( $q, $season, $seasonal ) as $qq ) {
		foreach ( array_slice( lia_r9_pv( $qq, $budget ), 0, 8 ) as $x ) {
			if ( ! is_array( $x ) || isset( $sc[ $x[0] ] ) ) { continue; }
			$sc[ $x[0] ] = ( preg_match( $place, $x[1] ) ? 20 : 0 ) + ( $rx && preg_match( $rx, $x[1] ) ? 10 : 0 ) + ( $x[2] ? 3 : 0 ) - count( $sc ) * 0.01;
		}
		if ( count( $sc ) >= 24 ) { break; }
	}
	$own = array_filter( $sc, function ( $v ) { return $v >= 19; } );
	if ( count( $own ) < 3 ) { return null; }   /* μόνο πλάνα που ονομάζουν τον τόπο — αλλιώς δεν αλλάζουμε τίποτα */
	arsort( $own ); $clips = array_slice( array_keys( $own ), 0, 10 );
	/* διαφορετικό πρώτο πλάνο ανά εκδρομή (ίδιος τόπος, ίδια ποιότητα) */
	$k = (int) $t['id'] % min( 4, count( $clips ) );
	$clips = array_merge( array_slice( $clips, $k ), array_slice( $clips, 0, $k ) );
	return array( $q, $clips );
}

function lia_r9p_feed( $only ) {
	if ( ! function_exists( 'lia_r9_feed' ) ) { return array( 'tours' => array(), 'svc' => array() ); }
	if ( ! $only ) { $c = get_transient( 'lia_r9p_feed' ); if ( false !== $c ) { return $c; } }
	$f = lia_r9_feed( $only ); $budget = 30; @set_time_limit( 150 );
	foreach ( $f['tours'] as &$t ) {
		$r = lia_r9p_clips( $t, $budget );
		if ( ! $r ) { continue; }
		$t['q9'] = $r[0]; $t['clips9'] = $r[1];
		$t['hash'] = md5( $t['hash'] . wp_json_encode( array_slice( $r[1], 0, 6 ) ) . 'p1' );
	}
	unset( $t );
	if ( ! $only ) { set_transient( 'lia_r9p_feed', $f, $budget > 0 ? 6 * HOUR_IN_SECONDS : 10 * MINUTE_IN_SECONDS ); }
	return $f;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'lia/v1', '/reels-feed-v9', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
		$only = array_filter( array_map( 'intval', explode( ',', (string) $req->get_param( 'only' ) ) ) );
		return rest_ensure_response( lia_r9p_feed( $only ) );
	} ), true );
}, 30 );
