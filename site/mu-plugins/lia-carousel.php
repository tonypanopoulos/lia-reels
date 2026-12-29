<?php
/**
 * Plugin Name: Lia's Studio — Καρουζέλ εκδρομών
 * Description: 29/12/2026 (Tony): στις κάρτες του Studio το κουμπί «Καρουζέλ» στη θέση του Post 4:5 και νέο Story 9:16.
 *              Αρχεία: uploads/lia-carousel/{id}/ (τα φτιάχνει το GitHub lia-reels, workflow «studio»).
 *              Αν αλλάξει τιμή, ημερομηνίες ή διάρκεια, το καρουζέλ κρύβεται μόνο του και μένουν τα παλιά κουμπιά, ώστε να μη δοθεί ποτέ λάθος στοιχείο.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Η γραμμή ημερομηνιών όπως τη γράφει το εξώφυλλο, από το κείμενο ημερομηνιών του Studio. */
function lia_car_dates( $s ) {
	$gen = array( 'Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου' );
	$acc = array( 'Ιανουάριο', 'Φεβρουάριο', 'Μάρτιο', 'Απρίλιο', 'Μάιο', 'Ιούνιο', 'Ιούλιο', 'Αύγουστο', 'Σεπτέμβριο', 'Οκτώβριο', 'Νοέμβριο', 'Δεκέμβριο' );
	if ( ! preg_match_all( '/((?:\d+\s*(?:,|και|&)?\s*)+)(' . implode( '|', $gen ) . ')/u', (string) $s, $m, PREG_SET_ORDER ) ) { return ''; }
	$g = array(); $n = 0;
	foreach ( $m as $x ) { preg_match_all( '/\d+/', $x[1], $d ); $g[] = array( array_search( $x[2], $gen, true ), $d[0] ); $n += count( $d[0] ); }
	if ( 1 === $n ) { return 'Αναχώρηση ' . $g[0][1][0] . ' ' . $gen[ $g[0][0] ]; }
	$p = array_map( function ( $x ) use ( $gen ) { return implode( ', ', $x[1] ) . ' ' . $gen[ $x[0] ]; }, $g );
	$last = array_pop( $p ); $t = 'Αναχωρήσεις ' . ( $p ? implode( ', ', $p ) . ' και ' . $last : $last );
	if ( $n <= 3 && mb_strlen( $t ) <= 46 ) { return $t; }
	$c = count( $g );
	if ( 1 === $c ) { return 'Αναχωρήσεις τον ' . $acc[ $g[0][0] ]; }
	return 'Αναχωρήσεις ' . $acc[ $g[0][0] ] . ( 2 === $c ? ' και ' : ' έως ' ) . $acc[ $g[ $c - 1 ][0] ];
}
/** Διάρκεια και τιμή όπως τις γράφει το εξώφυλλο. */
function lia_car_info( $id, $d ) {
	$s = trim( (string) $d['dur'] );
	if ( preg_match( '/^1\s*ήμερη/u', $s ) || false !== mb_strpos( $s, 'ονοήμερ' ) ) { $s = 'Μονοήμερη'; }
	elseif ( preg_match( '/^(\d+)\s*ή\s*(\d+)/u', $s, $m ) ) { $s = $m[1] . ' ή ' . $m[2] . ' ημέρες'; }
	$p = ( lia_wpo_price_varies( $id ) ? 'από ' : '' ) . number_format( round( (float) $d['price'] ), 0, ',', '.' ) . '€' . ( 'Αεροπορικώς' === $d['kind'] ? ( false !== mb_strpos( (string) lia_wpo_air_note( $id ), 'φόρους πτήσεων' ) ? ' με φόρους πτήσεων' : ' με φόρους' ) : ' το άτομο' );
	return $s ? $s . ', ' . $p : $p;
}
/** Όσα καρουζέλ συμφωνούν ΤΩΡΑ με την εκδρομή. $why: επιστρέφει τι δεν ταιριάζει (για έλεγχο). */
function lia_car_valid( $why = false ) {
	$u = wp_upload_dir(); $dir = $u['basedir'] . '/lia-carousel'; $f = $dir . '/data.json';
	$all = is_file( $f ) ? (array) json_decode( (string) file_get_contents( $f ), true ) : array(); $ok = array(); $no = array();
	foreach ( $all as $id => $c ) {
		$id = (int) $id;
		if ( 'publish' !== get_post_status( $id ) || ! is_file( "$dir/$id/$id-car-5.jpg" ) || ! is_file( "$dir/$id/$id-tt-5.jpg" ) ) { $no[ $id ] = 'αρχεία ή μη δημοσιευμένη'; continue; }
		$d = lia_wpo_data( $id ); $a = lia_car_dates( $d['date'] ); $b = lia_car_info( $id, $d );
		if ( ! empty( $d['wait'] ) || $a !== $c['d'] || $b !== $c['n'] ) { $no[ $id ] = $c['d'] . ' | ' . $c['n'] . ' ≠ ' . $a . ' | ' . $b; continue; }
		$ok[ $id ] = array( 'v' => (int) filemtime( "$dir/$id/$id-car-1.jpg" ), 's' => array_values( $c['s'] ) );
	}
	return $why ? array( $ok, $no ) : $ok;
}

/* ───────── 29/12/2026 (Tony): κάθετη αφίσα για Viber, αυτόματα σε κάθε εκδρομή από Κιάτο ───────── */
function lia_vb_paths( $id ) { $u = wp_upload_dir(); return $u['basedir'] . '/lia-carousel/viber/' . (int) $id . '-viber.jpg'; }
/** Όλα όσα γράφει η εικόνα· αν αλλάξει κάτι, ξαναφτιάχνεται. */
function lia_vb_sig( $d ) { return md5( wp_json_encode( array( $d['title'], $d['date'], $d['from'], $d['dur'], $d['price'], $d['wait'], $d['note'], $d['kind'], $d['thumb'], lia_wpo_price_varies( $d['id'] ), lia_wpo_opt( 'phone' ), get_post_meta( $d['id'], '_lia_wpo_focus_x', true ), 'v5' ) ) ); }
function lia_vb_is_kiato( $id ) { return function_exists( 'lia_ts_term_ids' ) && in_array( 260, array_map( 'intval', (array) lia_ts_term_ids( (int) $id ) ), true ) && ! lia_wpo_is_en( $id ); }
/** «Αναχώρηση 10 Ιανουαρίου» → «Κυριακή 10 Ιανουαρίου»· με πολλές ημερομηνίες μένει ως έχει. */
function lia_vb_date( $s ) {
	$gen = array( 1 => 'Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου' );
	if ( ! preg_match( '/^Αναχώρηση (\d{1,2}) (\S+)$/u', trim( $s ), $m ) || ! ( $mo = array_search( $m[2], $gen, true ) ) ) { return $s; }
	$y = (int) wp_date( 'Y' ); if ( sprintf( '%04d-%02d-%02d', $y, $mo, $m[1] ) < wp_date( 'Y-m-d' ) ) { $y++; }
	$w = array( 'Κυριακή', 'Δευτέρα', 'Τρίτη', 'Τετάρτη', 'Πέμπτη', 'Παρασκευή', 'Σάββατο' );
	return $w[ (int) gmdate( 'w', gmmktime( 12, 0, 0, $mo, (int) $m[1], $y ) ) ] . ' ' . $m[1] . ' ' . $m[2];
}
function lia_vb_render( $id ) {
	$d = lia_wpo_data( $id ); $B = lia_wpo_font( 'B' ); $R = lia_wpo_font( 'R' );
	$src = $d['thumb'] ? get_attached_file( $d['thumb'] ) : ''; $ph = $src ? lia_wpo_load_image( $src ) : null;
	if ( ! $B || ! $R || ! $ph ) { return false; }
	$W = 1080; $H = 1920; $m = 64; $mw = $W - 2 * $m;
	$im = imagecreatetruecolor( $W, $H ); imagealphablending( $im, true );
	$dark = imagecolorallocate( $im, 9, 20, 28 ); $white = imagecolorallocate( $im, 255, 255, 255 ); $soft = imagecolorallocate( $im, 207, 216, 222 );
	$amber = imagecolorallocate( $im, 249, 166, 26 ); $ink = imagecolorallocate( $im, 20, 32, 42 ); $bar = imagecolorallocate( $im, 35, 47, 58 );
	imagefilledrectangle( $im, 0, 0, $W, $H, $dark );
	$wd = function ( $f, $px, $t ) { $q = lia_wpo_measure( $f, $px, $t ); return $q[0]; };
	$right = function ( $f, $px, $x, $y, $c, $t ) use ( $im, $wd ) { lia_wpo_text( $im, $f, $px, $x - $wd( $f, $px, $t ), $y, $c, $t ); };
	$mid = function ( $f, $px, $x, $y, $c, $t ) use ( $im, $wd ) { lia_wpo_text( $im, $f, $px, $x - $wd( $f, $px, $t ) / 2, $y, $c, $t ); };
	$fit = function ( $f, $px, $t, $w ) use ( $wd ) { while ( $px > 18 && $wd( $f, $px, $t ) > $w ) { $px--; } return $px; };
	/* κάτω λωρίδα: επικοινωνία, με τη διατύπωση του site («Viber ή WhatsApp», μόνο μηνύματα) */
	$bt = 1690; imagefilledrectangle( $im, 0, $bt, $W, $H, $bar );
	$tel = preg_replace( '/^(\d{5})(\d{5})$/', '$1 $2', preg_replace( '/\D/', '', (string) lia_wpo_opt( 'phone' ) ) );
	lia_wpo_text( $im, $B, 42, $m, $bt + 72, $white, 'Τηλέφωνο: ' . $tel );
	$right( $B, 40, $W - $m, $bt + 72, $amber, 'liastravel.com' );
	$a = 'Viber ή WhatsApp: 694 417 3101'; $b = '(μόνο μηνύματα)'; $px = 40;
	while ( $wd( $B, $px, $a ) + 18 + $wd( $R, $px - 4, $b ) > $mw ) { $px--; }
	lia_wpo_text( $im, $B, $px, $m, $bt + 134, $white, $a );
	lia_wpo_text( $im, $R, $px - 4, $m + $wd( $B, $px, $a ) + 16, $bt + 134, $white, $b );
	lia_wpo_text( $im, $R, 34, $m, $bt + 192, $soft, 'Μαυρούλια 6, Κιάτο' );
	/* τιμή και QR */
	$y1 = $bt - 44; $y0 = $y1 - 260;
	$dur = trim( (string) $d['dur'] );
	if ( preg_match( '/^1\s*ήμερη/u', $dur ) || false !== mb_strpos( $dur, 'ονοήμερ' ) ) { $dur = 'Μονοήμερη'; } elseif ( preg_match( '/^(\d+)\s*[ήη]?μερη/u', $dur, $q ) ) { $dur = $q[1] . ' ημέρες'; }
	$pr = $d['wait'] ? 'Συμπληρώθηκε' : ( lia_wpo_price_varies( $id ) ? 'Από ' : '' ) . number_format( (float) $d['price'], 0, ',', '.' ) . '€';
	$nt = $d['wait'] ? '' : ( ! empty( $d['note'] ) ? $d['note'] : ( 'Αεροπορικώς' === $d['kind'] ? (string) lia_wpo_air_note( $id ) : 'το άτομο' ) );
	$ppx = $fit( $B, 122, $pr, 470 ); $npx = $nt ? $fit( $B, 40, $nt, 470 ) : 0;
	$bw = max( 330, $wd( $B, $ppx, $pr ) + 64, $nt ? $wd( $B, $npx, $nt ) + 64 : 0 );
	lia_wpo_round_rect( $im, $m, $y0, $m + $bw, $y1, 24, $amber ); $cx = $m + $bw / 2;
	if ( $dur ) { $mid( $B, 40, $cx, $y0 + 60, $ink, $dur ); }
	$mid( $B, $ppx, $cx, $y0 + 134 + $ppx * 0.36, $ink, $pr );
	if ( $nt ) { $mid( $B, $npx, $cx, $y1 - 28, $ink, $nt ); }
	$f = lia_wpo_qr_file( $id ); $q = is_file( $f ) ? lia_wpo_load_image( $f ) : null;
	if ( $q ) {
		lia_wpo_round_rect( $im, $W - $m - 260, $y0, $W - $m, $y1, 20, $white );
		imagecopyresampled( $im, $q, $W - $m - 238, $y0 + 22, 0, 0, 216, 216, imagesx( $q ), imagesy( $q ) ); imagedestroy( $q );
		$cr = $W - $m - 288; $c = array( 'Όλες οι', 'εκδρομές', 'μας' );
		if ( $cr - $wd( $B, 36, $c[1] ) > $m + $bw + 20 ) { foreach ( $c as $i => $t ) { $right( $B, 36, $cr, $y0 + 96 + $i * 50, $white, $t ); } }
	}
	/* κείμενα, από κάτω προς τα πάνω */
	$y = $y0 - 52;
	if ( $d['from'] ) { $px = max( 34, $fit( $R, 42, $d['from'], $mw ) ); $l = lia_wpo_wrap( $R, $px, $d['from'], $mw ); for ( $i = count( $l ) - 1; $i >= 0; $i-- ) { lia_wpo_text( $im, $R, $px, $m, $y, $white, $l[ $i ] ); $y -= $px * 1.3; } $y -= 14; }
	$tx = array(); $dt = lia_vb_date( $d['date'] );
	if ( $dt ) { $px = 58; do { $px -= 2; $l = lia_wpo_wrap_dates( $B, $px, $dt, $mw ); } while ( count( $l ) > 2 && $px > 34 ); for ( $i = count( $l ) - 1; $i >= 0; $i-- ) { $tx[] = array( $px, $y, $amber, $l[ $i ] ); $y -= $px * 1.25; } $y -= 22; }
	list( $px, $l ) = lia_wpo_fit( $B, $d['title'], $mw, 3, 92, 50 );
	for ( $i = 0; $i < count( $l ) - 1; $i++ ) { if ( preg_match( '/^(.+) &$/u', $l[ $i ], $q ) && $wd( $B, $px, '& ' . $l[ $i + 1 ] ) <= $mw ) { $l[ $i ] = $q[1]; $l[ $i + 1 ] = '& ' . $l[ $i + 1 ]; } }   /* το «&» πάει με την επόμενη λέξη */
	for ( $i = count( $l ) - 1; $i >= 0; $i-- ) { $tx[] = array( $px, $y, $white, $l[ $i ] ); $y -= $px * 1.14; }
	$top = $y + $px * 0.2; $hh = (int) min( $H, $top + 150 );
	$fx = get_post_meta( $id, '_lia_wpo_focus_x', true ); $old = $GLOBALS['lia_wpo_fx'] ?? 0.5; $GLOBALS['lia_wpo_fx'] = '' === $fx ? 0.5 : (float) $fx;
	lia_wpo_cover( $im, $ph, $W, $hh ); imagedestroy( $ph ); $GLOBALS['lia_wpo_fx'] = $old;
	for ( $i = 0; $i < $hh; $i++ ) {
		$al = max( $i < 420 ? 0.84 * ( 1 - pow( $i / 420, 2.2 ) ) : 0, $i <= $top - 150 ? 0 : ( $i < $top ? 0.8 * pow( ( $i - $top + 150 ) / 150, 1.3 ) : 0.8 + 0.2 * ( $i - $top ) / max( 1, $hh - 1 - $top ) ) );
		if ( $al > 0.004 ) { imagefilledrectangle( $im, 0, $i, $W, $i, imagecolorallocatealpha( $im, 9, 20, 28, (int) round( 127 * ( 1 - min( 1, $al ) ) ) ) ); }
	}
	foreach ( $tx as $t ) { lia_wpo_text( $im, $B, $t[0], $m, $t[1], $t[2], $t[3] ); }
	$p = lia_wpo_paths(); $lg = is_file( $p['assets'] . '/logo-reverse.png' ) ? lia_wpo_load_image( $p['assets'] . '/logo-reverse.png' ) : null;
	if ( $lg ) { $lw = 330; $lh = (int) round( imagesy( $lg ) * $lw / imagesx( $lg ) ); imagecopyresampled( $im, $lg, ( $W - $lw ) / 2, 84, 0, 0, $lw, $lh, imagesx( $lg ), imagesy( $lg ) ); imagedestroy( $lg ); }
	$out = lia_vb_paths( $id ); wp_mkdir_p( dirname( $out ) );
	$tmp = $out . '.' . wp_generate_password( 6, false ) . '.tmp'; imagejpeg( $im, $tmp, 91 ); imagedestroy( $im );
	return true === lia_wpo_commit( $tmp, $out, 40000 );
}
/** Φτιάχνει ό,τι λείπει ή άλλαξε, σβήνει ό,τι δεν ισχύει. Επιστρέφει id => έκδοση. */
function lia_vb_sync() {
	static $done = null; if ( null !== $done ) { return $done; }
	$done = array(); if ( ! function_exists( 'lia_wpo_tours' ) || ! function_exists( 'lia_wpo_data' ) ) { return $done; }
	$sg = (array) get_option( 'lia_vb_sigs', array() ); $new = array(); $t0 = microtime( true );
	foreach ( lia_wpo_tours() as $t ) {
		$id = (int) $t->ID; if ( ! lia_vb_is_kiato( $id ) || ! lia_wpo_is_eligible( $id ) ) { continue; }
		$s = lia_vb_sig( lia_wpo_data( $id ) ); $f = lia_vb_paths( $id );
		if ( ( $sg[ $id ] ?? '' ) !== $s || ! is_file( $f ) ) {
			if ( microtime( true ) - $t0 > 25 || ! lia_vb_render( $id ) ) { continue; }
			clearstatcache( true, $f );
		}
		$new[ $id ] = $s; $done[ $id ] = (int) filemtime( $f );
	}
	foreach ( array_diff_key( $sg, $new ) as $id => $x ) { $f = lia_vb_paths( $id ); if ( is_file( $f ) ) { @unlink( $f ); } }
	if ( $new !== $sg ) { update_option( 'lia_vb_sigs', $new, false ); }
	return $done;
}
/* μαζί με τον υπάρχοντα έλεγχο αφισών (κάθε ώρα και σε κάθε αλλαγή εκδρομής) */
add_action( 'lia_wpo_cu_hourly', 'lia_vb_sync', 30, 0 );
add_action( 'lia_wpo_build_event', 'lia_vb_sync', 30, 0 );

add_action( 'lia_wpo_before_groups', function () {
	if ( is_admin() ) { return; }
	$vb = lia_vb_sync(); $ok = lia_car_valid(); /* χωρίς καρουζέλ μένουν οι διαστάσεις και η αποθήκευση */
	$u = wp_upload_dir(); $base = set_url_scheme( $u['baseurl'], 'https' ) . '/lia-carousel/';
	?>
<style>
#lcar{position:fixed;inset:0;z-index:1000000;background:rgba(8,20,24,.95);display:none;flex-direction:column;align-items:center;padding:12px 12px max(14px,env(safe-area-inset-bottom));box-sizing:border-box;color:#fff;font-family:system-ui,sans-serif}
#lcar.on{display:flex}#lcar *{box-sizing:border-box}
#lcar .h{width:100%;max-width:1100px;display:flex;gap:10px;align-items:center;justify-content:space-between}
#lcar .h b{font-size:16px;line-height:1.3;min-width:0}
#lcar .x{flex:0 0 44px;height:44px;border:0;border-radius:50%;background:rgba(255,255,255,.14);color:#fff;font-size:26px;line-height:1;cursor:pointer}
#lcar .tb{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin:8px 0}
#lcar .tb button{min-height:44px;padding:0 16px;border-radius:22px;border:1px solid rgba(255,255,255,.4);background:none;color:#fff;font:600 14px system-ui,sans-serif;cursor:pointer}
#lcar .tb button.on{background:#fff;color:#0b2b52}
#lcar .w{flex:1;min-height:0;width:100%;max-width:1100px;position:relative;display:flex}
#lcar .r{flex:1;min-width:0;display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none}#lcar .r::-webkit-scrollbar{display:none}
#lcar .r div{flex:0 0 100%;scroll-snap-align:center;display:flex;align-items:center;justify-content:center;min-height:0}
#lcar .r img{max-width:100%;max-height:100%;object-fit:contain;border-radius:8px;display:block}
#lcar .n{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:60px;border:0;border-radius:8px;background:rgba(0,0,0,.5);color:#fff;font-size:28px;cursor:pointer;z-index:2}#lcar .p{left:0}#lcar .f{right:0}
#lcar .k{margin:8px 0;font-size:14px}
#lcar .a{display:flex;flex-wrap:wrap;gap:8px;justify-content:center}
#lcar .a a{min-height:44px;display:inline-flex;align-items:center;padding:0 18px;border-radius:8px;background:#027987;color:#fff;text-decoration:none;font:600 15px system-ui,sans-serif}
body.lcar-l{overflow:hidden}
@media(max-height:500px) and (orientation:landscape){#lcar.on{display:grid;grid-template:auto auto auto 1fr/minmax(0,1fr) auto;gap:4px 14px;align-items:center}#lcar .h{grid-column:1/-1;max-width:none}#lcar .w{grid-area:2/1/5/2;height:100%}#lcar .tb{grid-area:2/2;flex-direction:column;margin:0}#lcar .k{grid-area:3/2;margin:0;text-align:center;max-width:190px}#lcar .a{grid-area:4/2;flex-direction:column;align-self:start}#lcar .a a{justify-content:center}}
/* 29/12/2026 (Tony): κάρτες και κουμπιά σωστά σε κάθε οθόνη */
.lay main .acts{display:grid;grid-template-columns:repeat(auto-fit,minmax(max(74px,calc(50% - 4px)),1fr));gap:8px}
.lay main .acts a{min-width:0;min-height:42px;padding:6px 4px;display:flex;align-items:center;justify-content:center;font-size:12.5px;line-height:1.2;text-align:center}
.lay main .acts .pdf,.lay main .acts a.jpg:last-child:nth-child(even){grid-column:1/-1}
.lay main .zsend{min-height:44px;font-family:inherit;font-weight:700;font-size:13px;line-height:1.2}
/* πάντα ολόκληρες κάρτες: πόσες χωράνε, με βάση το πραγματικό πλάτος της σειράς */
.lay main .sl{container-type:inline-size}
.lay main .sl .hs,.lay main .sl .zrow{padding:2px 0 10px;gap:12px!important;scroll-snap-type:x mandatory;scrollbar-width:none;--n:1}
.lay main .sl .hs::-webkit-scrollbar,.lay main .sl .zrow::-webkit-scrollbar{display:none}
.lay main .sl .hs>*,.lay main .sl .zrow>.pc{flex:0 0 calc((100% - 12px*(var(--n) - 1))/var(--n))!important;min-width:0;box-sizing:border-box;scroll-snap-align:start}
@container (min-width:430px){.lay main .sl .hs{--n:2}}@container (min-width:624px){.lay main .sl .hs{--n:3}}@container (min-width:836px){.lay main .sl .hs{--n:4}}@container (min-width:1040px){.lay main .sl .hs{--n:5}}
.lay main #reels .sl .hs,.lay main #social-media .sl .hs,.lay main .sl .zrow{--n:2}
@container (min-width:480px){.lay main #reels .sl .hs,.lay main #social-media .sl .hs,.lay main .sl .zrow{--n:3}}@container (min-width:700px){.lay main #reels .sl .hs,.lay main #social-media .sl .hs,.lay main .sl .zrow{--n:4}}@container (min-width:900px){.lay main #reels .sl .hs,.lay main #social-media .sl .hs{--n:6}.lay main .sl .zrow{--n:5}}
/* βέλη: έξω από τις εικόνες, ποτέ πάνω σε αφίσα ή κουμπί */
.lay main .sl{padding-bottom:54px}
.lay main .sl .nv{background:#027987;color:#fff;box-shadow:none;top:auto;bottom:4px;transform:none}.lay main .sl .nv.p{left:calc(50% - 50px);right:auto}.lay main .sl .nv.n{right:calc(50% - 50px);left:auto}
.lay main .hrow{min-height:44px;margin-top:10px;padding-right:104px;display:flex;align-items:center;flex-wrap:wrap;gap:0 6px}
.lay main .hrow+.sl{padding-bottom:0;margin-top:0}.lay main .hrow+.sl .nv{top:-46px;bottom:auto}.lay main .hrow+.sl .nv.p{left:auto;right:52px}.lay main .hrow+.sl .nv.n{right:0}
.lay main .sl .nv[disabled]{opacity:.3}
.lay main .sl:has(.nv.p[disabled]):has(.nv.n[disabled]){padding-bottom:0}.lay main .sl:has(.nv.p[disabled]):has(.nv.n[disabled]) .nv{display:none}
@media(min-width:521px){.lay main .grid:not(.hs){grid-template-columns:repeat(auto-fill,minmax(200px,1fr))}}
.lay main .pc{padding-top:36px}.lay main .pc .pk,.lay main .pc .pd{top:6px;white-space:nowrap}.lay main .pc .pk{left:6px}.lay main .pc .pd{right:6px}.lay main .pc>img{aspect-ratio:210/297}.lay main .pb{padding:10px}.lay main .pa{display:grid;grid-template-columns:1fr 1fr;gap:6px}.lay main .pa .ps{grid-column:1/-1}
.lay main .pa a,.lay main .pa button{min-width:0;min-height:42px;padding:4px 6px;display:flex;align-items:center;justify-content:center;flex:1 1 auto;font-family:inherit;font-weight:700;font-size:12.5px;line-height:1.2}
body .ztabs button,body .zseg button,body .zmore,body .zpmore button,body .zfbtn,body .zbar button{font-family:inherit;font-weight:600}
body .zseg button{min-height:40px;font-size:13.5px}body .zpmore button{min-height:44px;padding:6px 16px;font-size:14px}body .zmore{min-height:44px}
.nv{width:44px!important;height:44px!important}
body .kc-fmt a{min-height:44px;box-sizing:border-box}
@media(max-width:520px){body .ztabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:0;overflow:visible}body .ztabs button{min-width:0;flex-direction:column;justify-content:flex-start;gap:4px;padding:8px 4px;font-size:13px;white-space:normal;text-align:center}
body .kc-fmt{display:grid;grid-template-columns:1fr 1fr}body .kc-fmt a{justify-content:center;padding:9px 6px}body .kc-fmt a span{display:none}
body .lay main .zseg2{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;width:100%}body .lay main .zseg2 button{white-space:normal;padding:6px 4px;font-size:13px;line-height:1.25;border-radius:12px;overflow:visible}body .lay main .zseg2 small{display:block;margin:0}}
@media(max-height:500px) and (orientation:landscape){body .zsh{max-width:620px;display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:12px 14px}body .zsh h3,body .zsh p,body .zsh .cl{grid-column:1/-1;margin:0}body .zsh .o{margin:0}}
@media(max-width:360px){body .kc-card{padding:14px 12px}body .kc-fmt a{font-size:13px;gap:6px}}
@media(pointer:coarse){.lay main .zck{width:40px;height:40px}
/* iPhone: κάτω από 16px η σελίδα ζουμάρει μόνη της στο πάτημα και βγαίνουν έξω τα κουμπιά */
body input[type=search],body input[type=text],body #liaq,body select{font-size:16px!important}}
html{-webkit-text-size-adjust:100%;text-size-adjust:100%}
body button,body .acts a,body .pa a{-webkit-appearance:none;appearance:none;-webkit-tap-highlight-color:transparent;touch-action:manipulation}
body .zsh{max-height:92vh;max-height:92dvh}
/* προβολή εικόνας: η εικόνα παίρνει όσο χώρο μένει, τα κουμπιά φαίνονται πάντα */
#zzlb.on{height:100vh;height:100dvh;bottom:auto;justify-content:flex-start;padding:58px 12px max(14px,env(safe-area-inset-bottom))}
#zzlb.on .zzlb-m{flex:1 1 0;min-height:0;width:100%;max-width:1100px;max-height:none}
#zzlb.on .zzlb-m img,#zzlb.on .zzlb-m video{max-width:100%;max-height:100%;object-fit:contain}
#zzlb.on .zzlb-t,#zzlb.on .zzlb-a{flex:0 0 auto}
#zzlb .zzlb-a a.off{display:none}
#lcar.on{height:100vh;height:100dvh;bottom:auto}
#zzlb a.busy,#lcar a.busy,.busy{opacity:.65;pointer-events:none}
@media(max-width:700px){#zzlb.on .zzlb-a{display:grid;grid-template-columns:1fr 1fr;gap:8px;width:100%;max-width:440px}#zzlb.on .zzlb-a a{justify-content:center;padding:8px 6px;font-size:14.5px;text-align:center;line-height:1.2}#zzlb.on .zzlb-a a.solo,#zzlb.on .zzlb-a a:only-child{grid-column:1/-1;font-size:16px;min-height:48px}
#lcar .a{width:100%;max-width:440px;flex-wrap:nowrap}#lcar .a a{flex:1 1 0;justify-content:center;text-align:center;padding:6px 8px;font-size:14.5px;line-height:1.2}#lcar .tb{flex-wrap:nowrap}#lcar .tb button{padding:0 14px;white-space:nowrap}}
@media(max-height:500px) and (orientation:landscape){#zzlb.on{flex-direction:row;align-items:center;justify-content:center;gap:18px;padding:10px 64px}#zzlb.on .zzlb-m{height:100%}#zzlb.on .zzlb-t{max-width:150px}#zzlb.on .zzlb-a{display:flex;flex-direction:column;width:auto;flex-wrap:nowrap}#lcar .a{width:auto}#lcar .a a{flex:0 0 auto}}
/* ίδιο ύψος κουμπιών παντού, και σε πολύ μικρές ή πλάγιες οθόνες */
body .lay main .it .a a,body .lay main .it a[download],body .lay main #social-media .it a{min-height:42px;padding:6px 8px;display:flex;align-items:center;justify-content:center;box-sizing:border-box}
body .fbar select,body .zbar button{min-height:44px}
@media(min-width:521px) and (max-width:640px){body .ztabs button{padding:10px 8px;font-size:13.5px;gap:6px}}
@media(max-width:340px){body .lay main .zseg button{white-space:normal;line-height:1.2;border-radius:14px}body .lay main .zseg2 button{font-size:11.5px;padding:6px 2px}}
@media(max-height:500px) and (orientation:landscape){body .zsheet{align-items:center}body .zsh{display:block;border-radius:14px;max-height:calc(100vh - 12px);max-height:calc(100dvh - 12px)}body .zsh p{display:none}body .zsh .ops{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin:8px 0}body .zsh .o{padding:5px 10px;font-size:14px}body .zsh i{width:32px;height:32px}body .zsh .cl{min-height:44px;padding:8px}}
/* μπάρα επιλεγμένων: τρία ίσα κουμπιά, ο καθαρισμός πάνω δεξιά */
@media(max-width:900px){body .zbar .in{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}body .zbar b{grid-column:1/3;grid-row:1;width:auto}body .zbar button{min-height:44px;padding:4px 6px;font-size:13px;line-height:1.2}body .zbar button.x{grid-column:3;grid-row:1;justify-self:end}}
</style>
<script>
(function(){
var C=<?php echo wp_json_encode( (object) $ok, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?>,V=<?php echo wp_json_encode( (object) $vb ); ?>,B=<?php echo wp_json_encode( $base, JSON_UNESCAPED_SLASHES ); ?>;
var MB=/Android|iPad|iPhone|iPod/.test(navigator.userAgent)||(/Macintosh/.test(navigator.userAgent)&&navigator.maxTouchPoints>1);
function url(id,k,n){return B+id+'/'+id+'-'+k+'-'+n+'.jpg?v='+C[id].v;}
function go(){
 var box=document.createElement('div');box.id='lcar';box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');box.setAttribute('aria-label','Καρουζέλ');
 box.innerHTML='<div class="h"><b></b><button class="x" type="button" aria-label="Κλείσιμο">&times;</button></div><div class="tb"><button type="button" data-k="car">Facebook / Instagram</button><button type="button" data-k="tt">TikTok</button></div><div class="w"><button class="n p" type="button" aria-label="Προηγούμενη">&#8249;</button><div class="r"></div><button class="n f" type="button" aria-label="Επόμενη">&#8250;</button></div><div class="k" aria-live="polite"></div><div class="a"><a class="one" download>Λήψη εικόνας</a><a class="all" download>Λήψη όλων (zip)</a></div>';
 document.body.appendChild(box);
<?php if ( function_exists( 'lia_rl_all' ) && ! lia_rl_all() ) { /* 29/12/2026: χωρίς reels εκδρομών το φίλτρο «Reel» δεν έχει νόημα */ ?> [].forEach.call(document.querySelectorAll('select[name="reel"]'),function(s){var l=s.closest('label');if(l)l.style.display='none';});
<?php } ?> if(window.matchMedia('(max-width:620px)').matches){var qi=document.getElementById('liaq');if(qi)qi.placeholder='Αναζήτηση εκδρομής';}
 
 /* βέλη και στη σειρά «Για προώθηση τώρα» */
 var zr=document.querySelector('.zrow');if(zr){var zs=document.createElement('div');zs.className='sl lt';zr.parentNode.insertBefore(zs,zr);zs.appendChild(zr);
  var zb=['p','n'].map(function(k){var b=document.createElement('button');b.type='button';b.className='nv '+k;b.textContent=k==='p'?'‹':'›';b.setAttribute('aria-label',k==='p'?'Προηγούμενο':'Επόμενο');b.onclick=function(){zr.scrollBy({left:(k==='p'?-1:1)*(zr.clientWidth+12),behavior:'smooth'});};zs.appendChild(b);return b;});
  var zu=function(){zb[0].disabled=zr.scrollLeft<5;zb[1].disabled=zr.scrollLeft+zr.clientWidth>=zr.scrollWidth-5;};zr.addEventListener('scroll',zu,{passive:true});window.addEventListener('resize',zu);new MutationObserver(zu).observe(zr,{childList:true,subtree:true,attributes:true,attributeFilter:['style']});zu();}
 var q=function(s){return box.querySelector(s);},R=q('.r'),id=0,k='car',i=0,back=null;
 function info(){q('.k').textContent=(i+1)+' από 5'+(i?' · '+C[id].s[i]:' · Εξώφυλλο');var o=q('.one');o.href=url(id,k,i+1);o.setAttribute('download','lias-travel-'+id+'-'+k+'-'+(i+1)+'.jpg');q('.p').style.visibility=i?'visible':'hidden';q('.f').style.visibility=i<4?'visible':'hidden';}
 function to(n,s){i=Math.max(0,Math.min(4,n));R.scrollTo({left:i*R.clientWidth,behavior:s?'smooth':'auto'});info();}
 function draw(){R.innerHTML='';for(var n=1;n<6;n++){var d=document.createElement('div'),m=document.createElement('img');m.src=url(id,k,n);m.alt=n>1?C[id].s[n-1]:'Εξώφυλλο';d.appendChild(m);R.appendChild(d);}
  [].forEach.call(box.querySelectorAll('.tb button'),function(b){b.classList.toggle('on',b.dataset.k===k);b.setAttribute('aria-pressed',b.dataset.k===k);});
  var z=q('.all');z.href=B+id+'/'+id+'-karouzel.zip?v='+C[id].v;z.setAttribute('download','lias-travel-'+id+'-karouzel.zip');if(MB){z.dataset.five=url(id,k,1);z.textContent='Αποθήκευση και των 5';q('.one').textContent='Αποθήκευση εικόνας';}to(0);}
 function shut(){box.classList.remove('on');document.body.classList.remove('lcar-l');R.innerHTML='';if(back)back.focus();}
 var tm;R.addEventListener('scroll',function(){clearTimeout(tm);tm=setTimeout(function(){var n=Math.round(R.scrollLeft/(R.clientWidth||1));if(n!==i){i=n;info();}},90);});
 box.addEventListener('click',function(e){var t=e.target;if(t.classList.contains('x'))shut();else if(t.classList.contains('p'))to(i-1,1);else if(t.classList.contains('f'))to(i+1,1);else if(t.dataset.k){k=t.dataset.k;draw();}});
 document.addEventListener('keydown',function(e){if(!box.classList.contains('on'))return;if(e.key==='Escape')shut();if(e.key==='ArrowLeft')to(i-1,1);if(e.key==='ArrowRight')to(i+1,1);});
 window.addEventListener('resize',function(){if(box.classList.contains('on'))to(i);});
 [].forEach.call(document.querySelectorAll('.card[data-id]'),function(c){
  var d=c.dataset.id,A=c.querySelector('.acts');if(!A||(!C[d]&&!V[d]))return;
  var v=null;if(V[d]){v=document.createElement('a');v.href=B+'viber/'+d+'-viber.jpg?v='+V[d];v.className='jpg';v.textContent='Viber';v.setAttribute('download','');}
  if(!C[d]){A.appendChild(v);return;}
  var b=document.createElement('a');b.href=url(d,'car',1);b.className='jpg lcar-b';b.textContent='Καρουζέλ';b.setAttribute('role','button');
  var post=null;[].forEach.call(A.querySelectorAll('a.jpg'),function(a){if(/-afisa-4x5\.jpg/.test(a.href))post=a;if(/-afisa-9x16\.jpg/.test(a.href))a.href=url(d,'tt',1);});
  if(post)A.replaceChild(b,post);else A.appendChild(b);if(v)A.appendChild(v);
 });
 /* στο window, πριν από την προβολή αφισών, ώστε το «Καρουζέλ» να ανοίγει τις 5 εικόνες */
 window.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.lcar-b');if(!b)return;e.preventDefault();e.stopImmediatePropagation();var c=b.closest('.card'),t=c.querySelector('.t');id=c.dataset.id;k='car';back=b;q('.h b').textContent=t?t.textContent.trim():'';box.classList.add('on');document.body.classList.add('lcar-l');draw();q('.x').focus();},true);
}
document.readyState!=='loading'?go():document.addEventListener('DOMContentLoaded',go);
})();
</script>
<script>
/* 29/12/2026 (Tony): στο κινητό οι εικόνες πάνε στις Φωτογραφίες, όχι στα Αρχεία.
   iPhone/iPad: ανοίγει το μενού του iOS με «Αποθήκευση εικόνας» (το iOS δεν επιτρέπει σε σελίδα να γράψει μόνη της στις Φωτογραφίες).
   Android: κατεβαίνει ως εικόνα και φαίνεται στη Συλλογή. Υπολογιστής: όπως πριν. */
(function(){
var ua=navigator.userAgent,ios=/iPad|iPhone|iPod/.test(ua)||(/Macintosh/.test(ua)&&navigator.maxTouchPoints>1),mob=ios||/Android/.test(ua),mem={},can=false;
try{can=!!(navigator.canShare&&navigator.canShare({files:[new File(['x'],'a.jpg',{type:'image/jpeg'})]}));}catch(e){}
var UP=<?php echo wp_json_encode( set_url_scheme( $u['baseurl'], 'https' ) . '/', JSON_UNESCAPED_SLASHES ); ?>;
/* από σύνδεσμο → πραγματική εικόνα και καθαρό όνομα */
function info(h){try{var x=new URL(h,location.href),k=x.searchParams.get('img');if(x.searchParams.get('lia_kcat')&&k)return{u:x.href,n:(x.searchParams.get('lang')==='en'?'Tour catalogue Kiato ':'Κατάλογος εκδρομών Κιάτου ')+(k==='jpg'?'A4':k),e:'jpg'};var z=x.searchParams.get('zdl'),f=z?UP+z:x.origin+x.pathname;if(!/\.(jpe?g|png|webp)$/i.test(f))return null;if(!z&&f.indexOf('/uploads/')<0)return null;var n=x.searchParams.get('n')||decodeURIComponent(f.split('/').pop()).replace(/\.\w+$/,'');return{u:f+(z?'':x.search),n:n.replace(/[\\/:*?"<>|]+/g,' ').trim(),e:f.split('.').pop().toLowerCase()};}catch(e){return null;}}
function five(o){var m=o&&o.u.match(/^(.*\/\d+-(?:car|tt)-)1(\.jpg.*)$/);return m?[1,2,3,4,5].map(function(i){return{u:m[1]+i+m[2],n:o.n+' '+i,e:'jpg'};}):[o];}
function file(o){if(!mem[o.u])mem[o.u]=fetch(o.u).then(function(r){if(!r.ok)throw 0;return r.blob();}).then(function(b){var t=o.e==='png'?'image/png':o.e==='webp'?'image/webp':'image/jpeg';return new File([b],o.n+'.'+o.e,{type:t});}).catch(function(e){delete mem[o.u];throw e;});return mem[o.u];}
function down(L){L.forEach(function(o,i){setTimeout(function(){var a=document.createElement('a');a.href=o.u;a.download=o.n+'.'+o.e;a.dataset.raw=1;document.body.appendChild(a);a.click();a.remove();},i*500);});}
function save(L,b){
 if(!ios||!can){down(L);return;}
 var t=b.dataset.lbl||(b.dataset.lbl=b.textContent);b.textContent='Ετοιμάζεται…';b.classList.add('busy');
 var back=function(x){b.textContent=x||t;b.classList.remove('busy');};
 Promise.all(L.map(file)).then(function(F){return navigator.share({files:F}).then(function(){back();},function(e){back(e&&e.name==='NotAllowedError'?'Έτοιμο, πατήστε ξανά':'');});}).catch(function(){back();down(L);});
}
window.liaSave=save;
window.addEventListener('click',function(e){
 var a=e.target.closest&&e.target.closest('a[href]');if(!a||a.dataset.raw||!mob)return;
 if(a.matches('.card a.jpg'))return; /* ανοίγει την προβολή */
 var L=null;if(a.dataset.five){L=five(info(a.dataset.five));}else{var o=info(a.href);if(o)L=[o];}
 if(!L||!L[0])return;var tb=a.closest('#lcar')&&document.querySelector('#lcar .h b');if(tb&&tb.textContent)L.forEach(function(o){var q=o.u.match(/-(?:car|tt)-(\d)\.jpg/);if(q)o.n=tb.textContent.replace(/[\\/:*?"<>|]+/g,' ')+' '+q[1];});e.preventDefault();e.stopImmediatePropagation();save(L,a);
},true);
/* πολλές επιλεγμένες αφίσες: μία μία στις Φωτογραφίες αντί για zip */
window.addEventListener('click',function(e){
 var b=e.target.closest&&e.target.closest('.zbar button[data-f]');if(!b||!mob||b.dataset.f==='pdf')return;
 var L=[].map.call(document.querySelectorAll('.card.zsel[data-id]'),function(c){var t=c.querySelector('.t');return{u:UP+'lia-posters/'+c.dataset.id+'-afisa-'+b.dataset.f+'.jpg',n:(t?t.textContent.trim():c.dataset.id).replace(/[\\/:*?"<>|]+/g,' ')+' '+b.dataset.f,e:'jpg'};});
 if(!L.length||L.length>20)return;e.preventDefault();e.stopImmediatePropagation();save(L,b);
},true);
function boot(){
 var A=document.querySelector('#zzlb .zzlb-a');if(!A)return setTimeout(boot,200);
 var key=function(h){var o=info(h);return o?o.u.split('?')[0]:h;};
 var fix=function(){
  var im=document.querySelector('#zzlb .zzlb-m img'),L=[].slice.call(A.querySelectorAll('a')),hit=null;if(!im||!L.length)return;
  L.forEach(function(a){if(key(a.href)===key(im.src))hit=a;
   if(/-car-1\.jpg/.test(decodeURIComponent(a.href))&&!a.dataset.five){a.dataset.five=a.href;if(!mob){var o=info(a.href),id=o.u.match(/\/(\d+)-car-1/)[1];a.href=UP+'lia-carousel/'+id+'/'+id+'-karouzel.zip';a.setAttribute('download','lias-travel-'+id+'-karouzel.zip');}}
   if(mob)a.textContent=a.textContent.replace(/^Λήψη( · )?/,function(m,p){return p?'':'Αποθήκευση';});});
  /* άνοιξε από κουμπί μορφής: μόνο η δική του αποθήκευση */
  var one=hit&&L.length>1&&!/-afisa\.jpg/.test(decodeURIComponent(im.src));
  if(one){L.forEach(function(a){a.classList.toggle('off',a!==hit);});hit.classList.add('solo');hit.textContent=mob?'Αποθήκευση εικόνας':'Λήψη';}
  else if(mob&&L.length>1){L.forEach(function(a){a.setAttribute('aria-label','Αποθήκευση '+a.textContent);});var T=document.querySelector('#zzlb .zzlb-t');if(T&&!/Αποθήκευση/.test(T.textContent))T.textContent+=' · Αποθήκευση:';}
  if(ios&&can&&hit){var o=info(hit.href);if(o)file(o).catch(function(){});}
 };
 new MutationObserver(fix).observe(A,{childList:true});
}
document.readyState!=='loading'?boot():document.addEventListener('DOMContentLoaded',boot);
})();
</script>
	<?php
}, 45 );
