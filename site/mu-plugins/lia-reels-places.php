<?php
/**
 * Plugin Name: Lia — Reels v9: ελεγμένα πλάνα τόπου
 * Description: 7/12/2026 Tony: «μόνο πλάνα του τόπου», «αναλόγως η εποχή», «όχι κουνημένο». Η αυτόματη αναζήτηση Pexels
 *              έδινε λάθος πλάνα σε μερικούς προορισμούς (Κοπαόνικ → φθινοπωρινό Βελιγράδι, Κίνα → drones/ίδιο πρώτο πλάνο).
 *              Εδώ μπαίνουν ΜΟΝΟ πλάνα που ελέγχθηκαν οπτικά ένα-ένα, με διαφορετικό πρώτο πλάνο ανά εκδρομή.
 *              Για να προστεθεί προορισμός: λέξη του τίτλου → λίστα ελεγμένων πλάνων (≥4).
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function lia_r9p_pools() {
	$v = 'https://videos.pexels.com/video-files/';
	$china = array(   /* Σαγκάη (Pearl Tower, ουρανοξύστες, Bund), Σουτσόου παλιά πόλη, Πεκίνο Πύργος Τυμπάνου — ελεγμένα 7/12/2026 */
		$v . '15911231/15911231-uhd_2160_3840_30fps.mp4', $v . '16032126/16032126-uhd_2160_3840_30fps.mp4',
		$v . '35473020/15028255_2160_3840_30fps.mp4', $v . '36546365/15496673_2160_3840_30fps.mp4',
		$v . '34818831/14762035_2160_3840_60fps.mp4', $v . '16032122/16032122-uhd_2160_3840_30fps.mp4',
		$v . '16265146/16265146-uhd_2160_3840_30fps.mp4',
	);
	return array(
		/* χιονισμένο χιονοδρομικό βουνό με πίστες/έλατα — Χριστούγεννα/χειμώνας */
		'Κοπαόνικ' => array( 'Kopaonik ski', array(
			$v . '34982258/14819488_2160_3840_60fps.mp4', $v . '35612513/15091917_2160_3840_60fps.mp4',
			$v . '35890293/15222595_2160_3840_60fps.mp4', $v . '15270182/15270182-uhd_2160_2700_60fps.mp4',
		) ),
		'Κίνα' => array( 'China', $china ), 'Κίνας' => array( 'China', $china ), 'Πεκίνο' => array( 'China', $china ),
		'Σαγκάη' => array( 'China', $china ), 'Σανγκάη' => array( 'China', $china ),
	);
}

function lia_r9p_apply( $t ) {
	/* μόνο όπου ο κύριος προορισμός είναι αυτός (όχι «Ταϊλάνδη, Σανγκάη», «Θιβέτ», «Μπαλί… Σαγκάη») */
	if ( ! in_array( (string) ( $t['q9'] ?? '' ), array( 'China', 'Beijing', 'Belgrade' ), true ) ) { return null; }
	foreach ( lia_r9p_pools() as $gr => $p ) {
		if ( ! preg_match( '/(?<![\p{L}])' . preg_quote( $gr, '/' ) . '/iu', (string) $t['title'] ) ) { continue; }
		$c = $p[1]; $k = (int) $t['id'] % count( $c );   /* διαφορετικό πρώτο πλάνο ανά εκδρομή */
		return array( $p[0], array_merge( array_slice( $c, $k ), array_slice( $c, 0, $k ) ) );
	}
	return null;
}

function lia_r9p_feed( $only ) {
	if ( ! function_exists( 'lia_r9_feed' ) ) { return array( 'tours' => array(), 'svc' => array() ); }
	$f = lia_r9_feed( $only );
	foreach ( $f['tours'] as &$t ) {
		$r = lia_r9p_apply( $t );
		if ( ! $r ) { continue; }
		$t['q9'] = $r[0]; $t['clips9'] = $r[1];
		$t['hash'] = md5( $t['hash'] . wp_json_encode( array_slice( $r[1], 0, 6 ) ) . 'p2' );
	}
	unset( $t );
	return $f;
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'lia/v1', '/reels-feed-v9', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ( $req ) {
		$only = array_filter( array_map( 'intval', explode( ',', (string) $req->get_param( 'only' ) ) ) );
		return rest_ensure_response( lia_r9p_feed( $only ) );
	} ), true );
}, 30 );
