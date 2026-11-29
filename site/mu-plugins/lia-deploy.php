<?php
/**
 * Plugin Name: Lia — Αυτόματη ενημέρωση κώδικα από το GitHub
 * Description: 29/11/2026: για αλλαγές στο site χωρίς υπολογιστή. Ό,τι μπαίνει στο github.com/tonypanopoulos/lia-reels
 *              (φάκελος site/mu-plugins) ελέγχεται εκεί (php -l) και δημοσιεύεται στο release «site». Το site το κατεβάζει,
 *              ελέγχει sha256, κρατά αντίγραφο του παλιού (uploads/lia-deploy-backup) και αν το site δεν ανοίγει μετά,
 *              επαναφέρει αμέσως το παλιό. Μόνο αρχεία lia-*.php στα mu-plugins.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'LIA_DP_BASE', 'https://github.com/tonypanopoulos/lia-reels/releases/download/site/' );

function lia_dp_ok() {
	$r = wp_remote_get( home_url( '/wp-json/?lia_dp=' . time() ), array( 'timeout' => 30, 'redirection' => 3 ) );
	$c = (int) wp_remote_retrieve_response_code( $r ); $b = (string) wp_remote_retrieve_body( $r );
	return 200 === $c && false === stripos( $b, 'critical error' ) && false === stripos( $b, 'Fatal error' );
}

function lia_dp_run() {
	if ( get_transient( 'lia_dp_lock' ) ) { return 'locked'; }
	set_transient( 'lia_dp_lock', 1, 120 );
	$r = wp_remote_get( LIA_DP_BASE . 'site-manifest.json?t=' . time(), array( 'timeout' => 30, 'redirection' => 5 ) );
	$m = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) || ! is_array( $m ) || ! isset( $m['files'] ) ) { delete_transient( 'lia_dp_lock' ); return 'nomanifest'; }
	$root = WPMU_PLUGIN_DIR . '/';
	$bk   = WP_CONTENT_DIR . '/uploads/lia-deploy-backup/' . wp_date( 'Ymd-His' ) . '/';
	$done = array(); $log = array();
	foreach ( (array) $m['files'] as $f ) {
		$name = basename( (string) ( $f['name'] ?? '' ) );
		if ( ! preg_match( '/^lia-[a-z0-9-]+\.php$/', $name ) ) { continue; }
		$dst = $root . $name;
		if ( file_exists( $dst ) && hash_file( 'sha256', $dst ) === $f['sha256'] ) { continue; }
		$b = wp_remote_retrieve_body( wp_remote_get( LIA_DP_BASE . rawurlencode( $name ), array( 'timeout' => 30, 'redirection' => 5 ) ) );
		if ( '' === $b || hash( 'sha256', $b ) !== $f['sha256'] ) { $log[] = 'hash ' . $name; continue; }
		wp_mkdir_p( $bk );
		$done[ $name ] = file_exists( $dst ) ? copy( $dst, $bk . $name ) : false;
		file_put_contents( $dst . '.tmp', $b ); rename( $dst . '.tmp', $dst );
	}
	foreach ( (array) ( $m['delete'] ?? array() ) as $name ) {
		$name = basename( (string) $name );
		if ( ! preg_match( '/^lia-[a-z0-9-]+\.php$/', $name ) || 'lia-deploy.php' === $name || ! file_exists( $root . $name ) ) { continue; }
		wp_mkdir_p( $bk ); copy( $root . $name, $bk . $name ); unlink( $root . $name ); $done[ $name ] = true;
	}
	$status = 'ok';
	if ( $done ) {
		if ( ! lia_dp_ok() ) {
			foreach ( $done as $name => $had ) { if ( $had && file_exists( $bk . $name ) ) { copy( $bk . $name, $root . $name ); } elseif ( file_exists( $root . $name ) ) { unlink( $root . $name ); } }
			$status = 'ROLLBACK';
		} else {
			do_action( 'litespeed_purge_all' );
		}
	}
	$last = array( 'at' => wp_date( 'd/m/Y H:i' ), 'status' => $status, 'files' => array_keys( $done ), 'log' => $log, 'commit' => $m['commit'] ?? '' );
	update_option( 'lia_dp_last', $last, false );
	delete_transient( 'lia_dp_lock' );
	return $last;
}
add_action( 'lia_dp_cron', 'lia_dp_run' );
add_action( 'init', function () { if ( ! wp_next_scheduled( 'lia_dp_cron' ) ) { wp_schedule_event( time() + 600, 'hourly', 'lia_dp_cron' ); } } );
add_action( 'rest_api_init', function () {
	register_rest_route( 'lia/v1', '/deploy', array( 'methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
		if ( get_transient( 'lia_dp_kick' ) ) { return array( 'run' => 'wait', 'last' => get_option( 'lia_dp_last' ) ); }
		set_transient( 'lia_dp_kick', 1, 30 );
		return array( 'run' => lia_dp_run() );
	} ) );
} );
