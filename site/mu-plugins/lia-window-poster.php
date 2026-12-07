<?php
/**
 * Plugin Name: Lia Window Poster
 * Description: Αφίσα βιτρίνας A4 για κάθε ΔΗΜΟΣΙΕΥΜΕΝΗ εκδρομή με αναχώρηση από Κιάτο ή Αθήνα.
 *              Σχέδιο «Τρία μεγάλα» (εγκρίθηκε 25/08/2026): φωτογραφία σε όλη τη σελίδα,
 *              λογότυπο πάνω αριστερά, προορισμός — ημερομηνία — τιμή, QR χαμηλά.
 *              Χτίζεται μόνο του σε κάθε αποθήκευση/δημοσίευση, όπως ο κατάλογος Κιάτου.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'LIA_WPO_TERM', 'kiato' );   // ιστορικό: παλιά μόνο Κιάτο· βλ. LIA_WPO_TERMS παρακάτω
define( 'LIA_WPO_TERMS', array( 'kiato', 'athina' ) );  // 6/12/2026 Tony: «αφαίρεσε τελείως την αναχώρηση από Θεσσαλονίκη, δεν θα τις ανεβάζω»  // 16/11/2026 Tony: και Θεσσαλονίκη ·  // 15/09: ζήτησε ο ιδιοκτήτης και Αθήνα στη σελίδα αφισών
define( 'LIA_WPO_W', 2480 );          // A4 @ 300dpi
define( 'LIA_WPO_H', 3508 );

/* ─────────────────────────── ρυθμίσεις ─────────────────────────── */

/**
 * Όλα όσα μπορεί να αλλάξει ο ιδιοκτήτης από τον πίνακα, χωρίς κώδικα.
 * Τα μεγέθη είναι ΠΟΣΟΣΤΟ του πλάτους, ώστε να δουλεύουν σε A4 και A3 το ίδιο.
 */
function lia_wpo_defaults() {
	return array(
		'phone'     => '2742020555',
		'logo'      => 'reverse',   // reverse | colour
		'logo_align' => 'center',   // center | left  — με την πινακίδα δεξιά να λείπει, το κέντρο ισορροπεί
		'title_pct' => 6.85,        // 0 = αυτόματο (μεγαλώνει όσο χωράει)
		'price_pct' => 10.8,
		'logo_pct'  => 25.0,
		'scrim'     => 100,         // ένταση σκίασης, 60–140
		'date_pct'  => 4.2,
	);
}

function lia_wpo_opt( $key ) {
	$d = lia_wpo_defaults();
	$o = get_option( 'lia_wpo_settings', array() );
	if ( ! is_array( $o ) ) { $o = array(); }
	$v = isset( $o[ $key ] ) ? $o[ $key ] : $d[ $key ];
	if ( $key === 'phone' ) { $v = trim( (string) $v ); return $v !== '' ? $v : '2742020555'; }
	if ( $key === 'logo' ) { return in_array( $v, array( 'reverse', 'colour' ), true ) ? $v : 'reverse'; }
	if ( $key === 'logo_align' ) { return in_array( $v, array( 'center', 'left' ), true ) ? $v : 'center'; }
	return is_numeric( $v ) ? (float) $v : $d[ $key ];
}

/** Η φωτογραφία της αφίσας: χειροκίνητη επιλογή αν υπάρχει, αλλιώς η κεντρική εικόνα. */
function lia_wpo_photo_id( $id ) {
	$own = (int) get_post_meta( $id, '_lia_wpo_photo', true );
	if ( $own && wp_get_attachment_url( $own ) ) { return $own; }
	return (int) get_post_thumbnail_id( $id );
}

/* ─────────────────────────── διαδρομές ─────────────────────────── */

function lia_wpo_paths() {
	$up = wp_upload_dir();
	$dir = $up['basedir'] . '/lia-posters';
	$url = $up['baseurl'] . '/lia-posters';
	foreach ( array( $dir, $dir . '/tmp', $dir . '/assets' ) as $d ) {
		if ( ! is_dir( $d ) ) { wp_mkdir_p( $d ); }
	}
	if ( ! file_exists( $dir . '/index.html' ) ) { @file_put_contents( $dir . '/index.html', '<!-- silence -->' ); }
	return array( 'dir' => $dir, 'url' => $url, 'tmp' => $dir . '/tmp', 'assets' => $dir . '/assets' );
}

function lia_wpo_files( $id ) {
	$p = lia_wpo_paths();
	return array(
		'jpg' => $p['dir'] . '/' . $id . '-afisa.jpg',
		'pdf' => $p['dir'] . '/' . $id . '-afisa.pdf',
		'jpg_url' => $p['url'] . '/' . $id . '-afisa.jpg',
		'pdf_url' => $p['url'] . '/' . $id . '-afisa.pdf',
		/* 15/09: μορφές social media — ζήτησε ο ιδιοκτήτης, εγκρίθηκε σε demo (4:5 feed, 9:16 story/reel/tiktok). */
		'jpg_4x5'      => $p['dir'] . '/' . $id . '-afisa-4x5.jpg',
		'jpg_4x5_url'  => $p['url'] . '/' . $id . '-afisa-4x5.jpg',
		'jpg_9x16'     => $p['dir'] . '/' . $id . '-afisa-9x16.jpg',
		'jpg_9x16_url' => $p['url'] . '/' . $id . '-afisa-9x16.jpg',
		/* 17/11/2026 Tony: reels (βίντεο 15'' από αληθινά πλάνα) δίπλα στην αφίσα, ίδια κατηγορία. */
		'reel'         => $p['dir'] . '/' . $id . '-reel.mp4',
		'reel_url'     => $p['url'] . '/' . $id . '-reel.mp4',
	);
}

/** Κάθε αρχείο που ξαναγράφεται στο ΙΔΙΟ path θέλει σήμα έκδοσης — το purge δεν είναι αξιόπιστο. */
function lia_wpo_url( $file, $url ) {
	return file_exists( $file ) ? add_query_arg( 'v', filemtime( $file ), $url ) : '';
}

/**
 * 🔴 ΔΙΚΛΕΙΔΑ ΧΩΡΟΥ (25/08/2026).
 *
 * Ο λογαριασμός χτύπησε το όριο χώρου του πακέτου φιλοξενίας. Η `file_put_contents()`
 * τότε ΑΝΟΙΓΕΙ το αρχείο (μηδενίζοντάς το) και μετά αποτυγχάνει να γράψει → **έμειναν
 * έξι πρόσθετα στα 0 bytes**. Το `php -l` δεν το πιάνει: ένα κενό αρχείο είναι έγκυρη PHP.
 *
 * Η `disk_free_space()` ΔΕΝ βοηθά — δείχνει τον φυσικό δίσκο (TB ελεύθερα), όχι το όριο
 * του λογαριασμού. Ο μόνος αξιόπιστος έλεγχος είναι να **δοκιμάσεις να γράψεις**.
 */
function lia_wpo_can_write( $bytes = 2097152 ) {
	$p = lia_wpo_paths();
	$probe = $p['tmp'] . '/.probe-' . wp_generate_password( 6, false );
	$chunk = str_repeat( 'x', 65536 );
	$fh = @fopen( $probe, 'wb' );
	if ( ! $fh ) { return false; }
	$written = 0;
	while ( $written < $bytes ) {
		$n = @fwrite( $fh, $chunk );
		if ( $n === false || $n === 0 ) { break; }
		$written += $n;
	}
	@fclose( $fh );
	$size = @filesize( $probe );
	@unlink( $probe );
	return ( $size !== false && $size >= $bytes );
}

/** Μετακίνηση ΜΟΝΟ αν το προσωρινό είναι πραγματικά γεμάτο — αλλιώς το καλό αρχείο μένει. */
function lia_wpo_commit( $tmp, $dest, $min = 20000 ) {
	$size = @filesize( $tmp );
	if ( $size === false || $size < $min ) {
		@unlink( $tmp );
		return new WP_Error( 'short', sprintf( 'Το αρχείο βγήκε %s bytes (ελάχιστο %s) — πιθανόν γέμισε ο δίσκος. Το προηγούμενο αρχείο ΔΕΝ πειράχτηκε.', (int) $size, $min ) );
	}
	if ( ! @rename( $tmp, $dest ) ) {
		@unlink( $tmp );
		return new WP_Error( 'rename', 'Απέτυχε η μετακίνηση του αρχείου' );
	}
	return true;
}

function lia_wpo_font( $w = 'B' ) {
	$d = WP_CONTENT_DIR . '/uploads/lia-fonts';
	$f = $w === 'R' ? $d . '/NotoSans-Regular.ttf' : $d . '/NotoSans-Bold.ttf';
	return file_exists( $f ) ? $f : '';
}

/* ─────────────────────────── δεδομένα εκδρομής ─────────────────────────── */

/** 19/11/2026: εκδρομή χωρίς καμία θέση προς κράτηση (λίστα αναμονής ή όλες οι μελλοντικές ημερομηνίες κλειστές). */
function lia_wpo_is_full( $id ) {
	$id = (int) $id;
	if ( get_post_meta( $id, '_lia_waitlist', true ) === '1' ) { return true; }
	global $wpdb;
	$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}st_tour_availability WHERE post_id = %d AND check_in >= %d AND status = 'available'", $id, strtotime( 'today midnight' ) ) );
	return $n === 0;
}

/** 19/11/2026: διαφορετική τιμή ανάμεσα στις ανοιχτές μελλοντικές ημερομηνίες → η αφίσα γράφει «Από». */
function lia_wpo_price_varies( $id ) {
	global $wpdb;
	$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(DISTINCT ROUND(adult_price)) FROM {$wpdb->prefix}st_tour_availability WHERE post_id = %d AND check_in >= %d AND status = 'available' AND adult_price > 0", (int) $id, strtotime( 'today midnight' ) ) );
	return $n > 1;
}

/** 19/11/2026 Tony: «Τελική τιμή με φόρους» αλλά να φαίνεται για ΠΟΙΕΣ ημερομηνίες ισχύει η τιμή της αφίσας.
    Ίδια τιμή παντού → σκέτο «Τελική τιμή με φόρους». Διαφορετικές → «… · 5 & 8/12» (οι ημερομηνίες της
    φθηνότερης τιμής, έως 3). Αν το γραφείο γράφει φόρους που πληρώνονται τοπικά → «Με φόρους πτήσεων». */
function lia_wpo_air_note( $id ) {
	global $wpdb;
	$ex  = wp_strip_all_tags( (string) get_post_meta( $id, 'tours_exclude', true ) );
	$lbl = preg_match( '~φόρ[^\n]{0,60}(τοπικ|επί τόπου|στο αεροδρόμιο της)~iu', $ex ) ? 'Με φόρους πτήσεων' : 'Τελική τιμή με φόρους';
	if ( ! lia_wpo_price_varies( $id ) ) { return $lbl; }
	$rows = $wpdb->get_results( $wpdb->prepare( "SELECT check_in, ROUND(adult_price) p FROM {$wpdb->prefix}st_tour_availability WHERE post_id = %d AND check_in >= %d AND status = 'available' AND adult_price > 0 ORDER BY check_in", (int) $id, strtotime( 'today midnight' ) ) );
	if ( ! $rows ) { return $lbl; }
	$min = min( array_map( function ( $r ) { return (int) $r->p; }, $rows ) );
	$ds  = array();
	foreach ( $rows as $r ) { if ( (int) $r->p === $min ) { $ds[] = (int) $r->check_in; } }
	if ( count( $ds ) > 3 ) { return $lbl; }
	$by = array();
	foreach ( $ds as $t ) { $by[ gmdate( 'n', $t ) ][] = gmdate( 'j', $t ); }
	$parts = array();
	foreach ( $by as $m => $days ) {
		$last = array_pop( $days );
		$parts[] = ( $days ? implode( ', ', $days ) . ' & ' : '' ) . $last . '/' . $m;
	}
	return $lbl . ' · ' . implode( ', ', $parts );
}

function lia_wpo_is_eligible( $id ) {
	$id = (int) $id;
	if ( get_post_type( $id ) !== 'st_tours' ) { return false; }
	if ( get_post_status( $id ) !== 'publish' ) { return false; }

	/* 19/11/2026 Tony: «στις αφίσες όλες θέλω μόνο ελληνικά — αγγλικά μόνο τον τιμοκατάλογο».
	   Αγγλική εκδρομή (en-* / _lia_lang=en) δεν παίρνει ΠΟΤΕ αφίσα· ο αγγλικός κατάλογος μένει. */
	if ( lia_wpo_is_en( $id ) ) { return false; }

	/* 19/11/2026 Tony: «όταν θα υπάρχει εκδρομή που έχει συμπληρωθεί δεν θέλω να εμφανίζεται αφίσα».
	   Συμπληρωμένη = σημαία λίστας αναμονής Ή καμία μελλοντική ημερομηνία «available» στο ημερολόγιο κρατήσεων.
	   Όταν ξανανοίξει θέση, η καθημερινή ανανέωση ξαναφτιάχνει την αφίσα μόνη της. */
	if ( lia_wpo_is_full( $id ) ) { return false; }

	/* «Ατομικά ταξίδια» (279) δεν έχουν σταθερή ημερομηνία/τιμή — δεν κάνουν αφίσα.
	   ⚠️ ΜΟΝΟ SQL: το has_term() ψεύδεται σε WP-CLI/cron εδώ. */
	if ( function_exists( 'lia_ts_term_ids' ) ) {
		if ( in_array( 279, lia_ts_term_ids( $id ), true ) ) { return false; }
	} elseif ( has_term( 279, 'tour-type', $id ) ) {
		return false;
	}

	/* 15/09 (γ): από Αθήνα ΜΟΝΟ Ευρώπη/εκτός Ευρώπης — η ζώνη «Ελλάδα» (253) δεν παίρνει
	   αφίσα όταν η αναχώρηση είναι Αθήνα. Από Κιάτο ΠΑΝΤΑ, ανεξαρτήτως ζώνης — γι' αυτό
	   ο έλεγχος κοιτάει ΕΙΔΙΚΑ departure-from=Αθήνα (261), όχι γενικά «αν είναι Ελλάδα». */
	if ( function_exists( 'lia_ts_term_ids' ) ) {
		$t = lia_ts_term_ids( $id );
		if ( ( in_array( 261, $t, true ) || in_array( 262, $t, true ) ) && ! in_array( 260, $t, true ) ) {   /* 16/11/2026: ίδιος κανόνας για Θεσσαλονίκη */
			$zones = wp_get_object_terms( $id, 'destination', array( 'fields' => 'ids' ) );
			if ( ! is_wp_error( $zones ) && in_array( 253, $zones, true ) ) { return false; }
		}
	}

	/* Χωρίς μελλοντική αναχώρηση, η αφίσα θα τύπωνε ημερομηνία που πέρασε. */
	if ( function_exists( 'lia_te_dates' ) ) {
		$today = strtotime( 'today midnight' );
		$fut   = array_filter( (array) lia_te_dates( $id ), function ( $x ) use ( $today ) {
			return (int) $x >= $today;
		} );
		if ( ! $fut ) { return false; }
	}
	return true;
}

/**
 * Η τιμή που θα πληρώσει ο πελάτης.
 *
 * 🔴 ΣΕΙΡΑ ΠΡΟΤΕΡΑΙΟΤΗΤΑΣ — ΤΟ `min_price` ΕΙΝΑΙ ΤΕΛΕΥΤΑΙΟ, ΟΧΙ ΠΡΩΤΟ.
 * Στην #18988 (Καβάλα) το `min_price` είχε μείνει «285.000000» ενώ η αναχώρηση,
 * το `adult_price` και το `sale_price` έλεγαν όλα **290** — δηλαδή το `min_price`
 * μπαγιατεύει όταν αλλάζει η τιμή και ΔΕΝ ξαναγράφεται. Πηγή αλήθειας είναι ο
 * πίνακας διαθεσιμότητας: από εκεί διαβάζει η ΣΕΛΙΔΑ και η ΚΡΑΤΗΣΗ.
 */
function lia_wpo_price( $id ) {
	if ( function_exists( 'lia_true_price' ) ) { return lia_true_price( $id ); }
	foreach ( array( 'sale_price', 'adult_price', 'min_price', 'base_price' ) as $k ) {
		$m = (float) get_post_meta( $id, $k, true );
		if ( $m > 0 ) { return $m; }
	}
	return 0;
}

/**
 * Λέει τι ΔΕΝ περιλαμβάνει η τιμή, όταν λείπει το εισιτήριο.
 *
 * Διαβάζει τα ΔΙΚΑ ΤΟΥΣ πεδία: αν το «εισιτήριο» εμφανίζεται στα ΜΗ περιλαμβανόμενα
 * και ΟΧΙ στα περιλαμβανόμενα, τότε η τιμή είναι μόνο η μεταφορά. Τίποτα δεν μαντεύεται.
 * Στις 25/08/2026 ίσχυε μόνο για την #19068 (Λοΐζος) από τις 7 εκδρομές Κιάτου.
 */
function lia_wpo_price_note( $id ) {
	/* 22/09/2026 — Σάκης Ρουβάς & Κατερίνα Λιόλιου (post 24468): ρητή απόφαση του
	   ιδιοκτήτη, τα 70€ είναι τελική τιμή του δικού μας πακέτου (μεταφορά + ποτό)·
	   δεν θέλει την προειδοποίηση «Μόνο η μεταφορά» ούτε στο site ούτε στα έντυπα,
	   παρότι το εισιτήριο συναυλίας εξαιρείται ρητά. Ίδιο μοτίβο με τις υπόλοιπες
	   χειροκίνητες εξαιρέσεις αυτής της συνάρτησης (π.χ. η Νέα Υόρκη παραπάνω). */
	if ( (int) $id === 24468 ) { return ''; }

	$inc = mb_strtolower( html_entity_decode( (string) get_post_meta( $id, 'tours_include', true ) ) );
	$exc = mb_strtolower( html_entity_decode( (string) get_post_meta( $id, 'tours_exclude', true ) ) );
	if ( mb_strpos( $exc, 'εισιτήρι' ) === false ) { return ''; }
	if ( mb_strpos( $inc, 'εισιτήρι' ) !== false ) { return ''; }

	/* 🔴 03/09/2026 — ΑΣΦΑΛΕΙΑ: αν η τιμή περιλαμβάνει διαμονή ή πτήσεις, είναι
	   ΠΑΚΕΤΟ και η ετικέτα «Μόνο η μεταφορά» λέει ψέματα. Η «Νέα Υόρκη» (πτήσεις
	   Emirates + ξενοδοχείο 4*) την έπαιρνε επειδή εξαιρεί το εισιτήριο του μετρό. */
	if ( preg_match( '/διαμον|ξενοδοχ|διανυκτερεύσ|πτήσ|ημιδιατροφ|πρωιν/u', $inc ) ) { return ''; }

	/* 🔴 02/11/2026 — Tony: «διάβαζε κάθε φορά τι περιλαμβάνει το πρόγραμμα· αν περιλαμβάνει κάτι
	   πέρα από τη μεταφορά, είναι ΤΕΛΙΚΗ τιμή». Κιάμος–Πανταζής (#28261): πούλμαν + φιάλη/κρασί =
	   τελική τιμή του πακέτου μας, όχι «Μόνο η μεταφορά» (ίδια απόφαση με Ρουβά–Λιόλιου #24468).
	   Ισχύει παντού: κάρτες, πίνακας τιμών, αφίσες, κατάλογοι PDF/εικόνες. */
	if ( preg_match( '/φιάλ|ποτ[όοά]|κρασ[ίι]|τραπέζ|φαγητ|γεύμα|μενού|δείπν|bottle|drink|wine|table|meal|dinner/u', $inc ) ) { return ''; }

	if ( mb_strpos( $exc, 'συναυλ' ) !== false ) { return '+ εισιτήριο συναυλίας'; }
	if ( mb_strpos( $exc, 'θεάτρ' ) !== false || mb_strpos( $exc, 'θεατρ' ) !== false ) { return '+ εισιτήριο θεάτρου'; }

	/* 🔴 Το ΓΕΝΙΚΟ fallback αφαιρέθηκε. «Εισιτήρια εισόδων σε χώρους επισκέψεων»,
	   «εισιτήρια μουσείων», «αεροπορικά/ακτοπλοϊκά εισιτήρια» και «εισιτήρια μετρό»
	   είναι ΚΑΝΟΝΙΚΕΣ εξαιρέσεις κάθε οργανωμένης — δεν κάνουν την τιμή «μόνο μεταφορά».
	   Χτυπούσαν 7 από τις 8 εκδρομές που έπαιρναν την ετικέτα. */
	return '';
}

/** Ο τρόπος μετάβασης, από τους ΔΙΚΟΥΣ ΤΟΥΣ όρους — τίποτα δεν επινοείται. */
function lia_wpo_kind( $id ) {
	if ( get_post_meta( $id, '_lia_waitlist', true ) === '1' ) { return 'Συμπληρώθηκε'; }
	$slugs = wp_get_post_terms( $id, 'tour-type', array( 'fields' => 'slugs' ) );
	if ( is_wp_error( $slugs ) ) { $slugs = array(); }
	$s = implode( ' ', $slugs );
	if ( strpos( $s, 'aeroporik' ) !== false ) { return 'Αεροπορικώς'; }
	if ( strpos( $s, 'odik' ) !== false )      { return 'Οδικώς'; }
	if ( strpos( $s, 'krouazier' ) !== false ) { return 'Κρουαζιέρα'; }
	return '';
}

/** «06 Σεπτεμβρίου» από timestamp — γενική πτώση, όπως τη γράφει το γραφείο. */
function lia_wpo_greek_date( $ts ) {
	$m = array( 1=>'Ιανουαρίου',2=>'Φεβρουαρίου',3=>'Μαρτίου',4=>'Απριλίου',5=>'Μαΐου',6=>'Ιουνίου',
	            7=>'Ιουλίου',8=>'Αυγούστου',9=>'Σεπτεμβρίου',10=>'Οκτωβρίου',11=>'Νοεμβρίου',12=>'Δεκεμβρίου' );
	return (int) date( 'j', $ts ) . ' ' . $m[ (int) date( 'n', $ts ) ];
}

/* 12/11/2026 Tony: «η αγγλική αφίσα να είναι όλη στα αγγλικά». Αγγλική εκδρομή = slug en-* ή _lia_lang=en. */
function lia_wpo_is_en( $id ) {
	if ( function_exists( 'lia_trf_is_en' ) ) { return lia_trf_is_en( $id ); }
	return strpos( (string) get_post_field( 'post_name', $id ), 'en-' ) === 0 || get_post_meta( $id, '_lia_lang', true ) === 'en';
}
function lia_wpo_t( $id, $s ) {
	if ( $s === '' || ! lia_wpo_is_en( $id ) ) { return $s; }
	static $map = array(
		'Συμπληρώθηκε'          => 'Fully booked',
		'Τελική τιμή με φόρους' => 'Final price incl. taxes',
		'+ εισιτήριο συναυλίας' => '+ concert ticket',
		'+ εισιτήριο θεάτρου'   => '+ theatre ticket',
		'Μόνο η μεταφορά'       => 'Transport only',
		'Μαυρούλια 6, Κιάτο'    => '6 Mavroulia St, Kiato',
		'Όλες οι'               => 'All our',
		'εκδρομές μας'          => 'trips',
		'Από Ξυλόκαστρο, Κιάτο, Βραχάτι και Κόρινθο' => 'From Xylokastro, Kiato, Vrachati and Corinth',
		'Από Ξυλόκαστρο και Κιάτο' => 'From Xylokastro and Kiato',
		'Αναχώρηση από Αθήνα'      => 'Departure from Athens',
		'Αναχώρηση από Θεσσαλονίκη' => 'Departure from Thessaloniki',
	);
	return isset( $map[ $s ] ) ? $map[ $s ] : $s;
}
/** «Αναχωρήσεις 16, 23, 30 Νοεμβρίου · 7, 14 Δεκεμβρίου» — ομαδοποίηση ανά μήνα· πάνω από 10 → «από … έως …». */
function lia_wpo_dates_text( $ts, $all, $en ) {
	$tz = new DateTimeZone( 'Europe/Athens' );
	$list = array_values( array_unique( array_map( 'intval', (array) $all ) ) ); if ( ! $list ) { $list = array( (int) $ts ); }
	sort( $list );
	$GR = array( 1=>'Ιανουαρίου',2=>'Φεβρουαρίου',3=>'Μαρτίου',4=>'Απριλίου',5=>'Μαΐου',6=>'Ιουνίου',7=>'Ιουλίου',8=>'Αυγούστου',9=>'Σεπτεμβρίου',10=>'Οκτωβρίου',11=>'Νοεμβρίου',12=>'Δεκεμβρίου' );
	$fmt = function ( $t, $withMonth = true ) use ( $tz, $en, $GR ) { $d = ( new DateTime( '@' . $t ) )->setTimezone( $tz ); return $withMonth ? ( $en ? $d->format( 'j F' ) : (int) $d->format( 'j' ) . ' ' . $GR[ (int) $d->format( 'n' ) ] ) : (string) (int) $d->format( 'j' ); };
	if ( 1 === count( $list ) ) { return ( $en ? 'Departure ' : 'Αναχώρηση ' ) . $fmt( $list[0] ); }
	/* 16/11/2026 Tony: ποτέ «από – έως» με παύλα — πάντα όλες οι ημερομηνίες (μικραίνουν τα γράμματα αν είναι πολλές). */
	$by = array();
	foreach ( $list as $t ) { $d = ( new DateTime( '@' . $t ) )->setTimezone( $tz ); $k = $d->format( 'Y-n' ); $by[ $k ][] = $t; }
	$parts = array();
	foreach ( $by as $k => $ts_ ) {
		$m = (int) explode( '-', $k )[1]; $days = implode( ', ', array_map( function ( $t ) use ( $fmt ) { return $fmt( $t, false ); }, $ts_ ) );
		$parts[] = $en ? $days . ' ' . ( new DateTime( '@' . $ts_[0] ) )->setTimezone( $tz )->format( 'F' ) : $days . ' ' . $GR[ $m ];
	}
	return ( $en ? 'Departures ' : 'Αναχωρήσεις ' ) . implode( ' · ', $parts );
}

/** Αναδίπλωση ημερομηνιών ΜΟΝΟ ανάμεσα σε μήνες (« · ») ή στην παύλα εύρους (« – »), ποτέ μέσα σε μήνα. */
function lia_wpo_wrap_dates( $font, $px, $text, $maxw ) {
	$parts = preg_split( '/(?<= ·) |(?<= –) /u', (string) $text );
	$lines = array(); $cur = '';
	foreach ( $parts as $p ) {
		$try = '' === $cur ? $p : $cur . ' ' . $p;
		if ( '' !== $cur && lia_wpo_measure( $font, $px, $try )[0] > $maxw ) { $lines[] = $cur; $cur = $p; } else { $cur = $try; }
	}
	if ( '' !== $cur ) { $lines[] = $cur; }
	/* κάποια γραμμή ακόμη πολύ μακριά (μία ομάδα μήνα μόνη της) → κανονική αναδίπλωση μόνο εκείνης */
	$out = array();
	foreach ( $lines as $l ) { if ( lia_wpo_measure( $font, $px, $l )[0] > $maxw ) { $out = array_merge( $out, lia_wpo_wrap( $font, $px, $l, $maxw ) ); } else { $out[] = $l; } }
	return $out;
}

function lia_wpo_data( $id ) {
	static $memo = array(); $id = (int) $id; if ( isset( $memo[ $id ] ) ) { return $memo[ $id ]; }   /* 7/12/2026: ίδια εκδρομή ζητείται πολλές φορές στη σελίδα */
	return $memo[ $id ] = lia_wpo_data_raw( $id );
}
function lia_wpo_data_raw( $id ) {
	$dep  = function_exists( 'lia_cd_departure' ) ? lia_cd_departure( $id ) : array();
	$ts   = isset( $dep['ts'] ) ? (int) $dep['ts'] : 0;
	$all  = ( isset( $dep['all'] ) && is_array( $dep['all'] ) ) ? $dep['all'] : array();
	$wait = get_post_meta( $id, '_lia_waitlist', true ) === '1';
	/* 23/11/2026: η αφίσα γράφει μόνο ΑΝΟΙΧΤΕΣ αναχωρήσεις (Πράγα #21810 έγραφε 6 κλειστές) */
	if ( $all && function_exists( 'lia_ts_closed_dates' ) ) { $cl = lia_ts_closed_dates( $id ); if ( $cl ) { $op = array_values( array_filter( $all, function ( $t ) use ( $cl ) { return ! isset( $cl[ gmdate( 'Y-m-d', (int) $t + 7200 ) ] ) && ! isset( $cl[ date( 'Y-m-d', (int) $t ) ] ); } ) ); if ( $op ) { $all = $op; $ts = (int) $op[0]; } } }

	/* 7/12/2026 Tony: «αν είναι πολλές ημερομηνίες και τελικά έχει 1, να είναι μόνο αυτή» — μόνο ημερομηνίες με διαθεσιμότητα */
	if ( $all ) {
		global $wpdb;
		$av = $wpdb->get_col( $wpdb->prepare( "SELECT DISTINCT check_in FROM {$wpdb->prefix}st_tour_availability WHERE post_id = %d AND check_in >= %d AND status = 'available'", (int) $id, strtotime( 'today midnight' ) ) );
		if ( $av ) {
			$ok = array(); foreach ( $av as $c ) { $ok[ gmdate( 'Y-m-d', (int) $c ) ] = 1; $ok[ gmdate( 'Y-m-d', (int) $c + 7200 ) ] = 1; }
			$op = array_values( array_filter( $all, function ( $t ) use ( $ok ) { return isset( $ok[ gmdate( 'Y-m-d', (int) $t + 7200 ) ] ) || isset( $ok[ date( 'Y-m-d', (int) $t ) ] ); } ) );
			if ( $op ) { $all = $op; $ts = (int) $op[0]; }
		}
	}

	$date = '';
	if ( $ts ) {
		/* 16/11/2026 Tony: «δεν θέλω να λέει +1, +2, +3 — να εμφανίζονται οι ημερομηνίες». */
		$date = lia_wpo_dates_text( $ts, $all, lia_wpo_is_en( $id ) );
	} elseif ( ! empty( $dep['text'] ) ) {
		$date = 'Αναχώρηση ' . $dep['text'];
	}

	$dur = trim( (string) get_post_meta( $id, 'duration_day', true ) );
	$dur = preg_replace( '/^(\d+)\s+ήμερη$/u', '$1ήμερη', $dur );   // «4 ήμερη» → «4ήμερη»
	/* Ζήτημα ιδιοκτήτη 14/09: στις αφίσες «Διήμερη»→«2ημερη», «Τριήμερη»→«3μερη» — ΜΟΝΟ εδώ, όχι στο site. */
	if ( mb_strtolower( $dur, 'UTF-8' ) === 'διήμερη' ) { $dur = '2ημερη'; }
	elseif ( mb_strtolower( $dur, 'UTF-8' ) === 'τριήμερη' ) { $dur = '3μερη'; }

	return array(
		'id'    => $id,
		'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ),
		'kind'  => lia_wpo_kind( $id ),
		'date'  => $date,
		'from'  => lia_wpo_t( $id, lia_wpo_from_line( $id ) ),
		'dur'   => $dur,
		'price' => lia_wpo_price( $id ),
		'wait'  => $wait,
		'note'  => lia_wpo_t( $id, lia_wpo_price_note( $id ) ),
		'thumb' => lia_wpo_photo_id( $id ),
		'url'   => get_permalink( $id ),
	);
}

/**
 * Το σημείο παραλαβής, ανά εκδρομή.
 * ⚠️ ΜΟΝΟ SQL για τους όρους (lia_ts_term_ids): το has_term() ψεύδεται σε WP-CLI/cron.
 *    260 Κιάτο · 261 Αθήνα · 262 Θεσσαλονίκη.
 */
function lia_wpo_from_line( $id ) {
	$own = trim( (string) get_post_meta( (int) $id, '_lia_wpo_from', true ) );   /* 12/11/2026: αφετηρία ανά εκδρομή (π.χ. Φόνισσα μόνο Ξυλόκαστρο-Κιάτο) */
	if ( $own !== '' ) { return $own; }
	$t = function_exists( 'lia_ts_term_ids' ) ? lia_ts_term_ids( (int) $id ) : array();
	if ( in_array( 260, $t, true ) ) { return 'Από Ξυλόκαστρο, Κιάτο, Βραχάτι και Κόρινθο'; }
	if ( in_array( 261, $t, true ) ) { return 'Αναχώρηση από Αθήνα'; }
	if ( in_array( 262, $t, true ) ) { return 'Αναχώρηση από Θεσσαλονίκη'; }
	return '';   /* χωρίς δηλωμένη αφετηρία: καλύτερα τίποτα παρά λάθος */
}
/** Πού οδηγεί το QR της κάθε αφίσας — στον κατάλογο ΤΗΣ ΔΙΚΗΣ ΤΗΣ αφετηρίας. */
function lia_wpo_qr_url( $id ) {
	$base = 'https://liastravel.com/search-tour-sidebar/';
	$t    = function_exists( 'lia_ts_term_ids' ) ? lia_ts_term_ids( (int) $id ) : array();
	$term = 0;
	if ( in_array( 260, $t, true ) )      { $term = 260; }
	elseif ( in_array( 261, $t, true ) )  { $term = 261; }
	elseif ( in_array( 262, $t, true ) )  { $term = 262; }
	if ( ! $term ) { return $base; }
	/* 12/11/2026: η αγγλική αφίσα Κιάτου οδηγεί στον αγγλικό κατάλογο */
	if ( 260 === $term && lia_wpo_is_en( $id ) ) { return 'https://liastravel.com/wp-content/uploads/lia-catalogs/tours-from-kiato-en.pdf'; }
	/* ίδια μορφή με τα φίλτρα του θέματος: taxonomy[departure-from]=<term> */
	return $base . '?taxonomy%5Bdeparture-from%5D=' . $term;
}

/**
 * Το αρχείο QR για μια αφετηρία. Φτιάχνεται μία φορά και μένει τοπικά.
 * ⚠️ Επιστρέφει ΠΑΝΤΑ κάτι: αν αποτύχει η δημιουργία, γυρνά το γενικό qr.png,
 *    ώστε να μη βγει αφίσα χωρίς QR.
 */
function lia_wpo_qr_file( $id ) {
	$p   = lia_wpo_paths();
	$url = lia_wpo_qr_url( $id );
	$key = 'qr-' . substr( md5( $url ), 0, 10 ) . '.png';
	$out = $p['assets'] . '/' . $key;
	if ( file_exists( $out ) && filesize( $out ) > 200 ) { return $out; }

	$api = 'https://api.qrserver.com/v1/create-qr-code/?size=700x700&margin=0&ecc=M&data=' . rawurlencode( $url );
	$r   = wp_remote_get( $api, array( 'timeout' => 25 ) );
	if ( ! is_wp_error( $r ) && (int) wp_remote_retrieve_response_code( $r ) === 200 ) {
		$body = wp_remote_retrieve_body( $r );
		if ( strlen( $body ) > 200 && substr( $body, 1, 3 ) === 'PNG' ) {
			$tmp = $out . '.new';
			if ( file_put_contents( $tmp, $body ) === strlen( $body ) ) { @rename( $tmp, $out ); }
			else { @unlink( $tmp ); }
		}
	}
	if ( file_exists( $out ) && filesize( $out ) > 200 ) { return $out; }
	return $p['assets'] . '/qr.png';   /* εφεδρικό */
}
/* ─────────────────────────── βοηθοί σχεδίασης (GD) ─────────────────────────── */

/** px → pt για την imagettftext (η GD δουλεύει σε 96dpi). */
function lia_wpo_pt( $px ) { return $px * 0.75; }

function lia_wpo_measure( $font, $px, $text ) {
	$b = imagettfbbox( lia_wpo_pt( $px ), 0, $font, $text );
	if ( ! $b ) { return array( 0, 0 ); }
	return array( abs( $b[2] - $b[0] ), abs( $b[7] - $b[1] ) );
}

/** Γράφει με baseline στο $y. Επιστρέφει το πλάτος. */
function lia_wpo_text( $im, $font, $px, $x, $y, $color, $text ) {
	imagettftext( $im, lia_wpo_pt( $px ), 0, (int) $x, (int) $y, $color, $font, $text );
	$m = lia_wpo_measure( $font, $px, $text );
	return $m[0];
}

/** Άπληστο word-wrap σε δεδομένο πλάτος. */
function lia_wpo_wrap( $font, $px, $text, $maxw ) {
	$words = preg_split( '/\s+/u', trim( $text ) );
	/* Η παύλα δεν ξεκινάει ποτέ γραμμή: «Καβάλα – Ξάνθη | – Κομοτηνή» διαβάζεται άσχημα.
	   Την κολλάμε στην προηγούμενη λέξη ώστε να σπάει ΜΕΤΑ από αυτήν. */
	$merged = array();
	foreach ( $words as $w ) {
		if ( preg_match( '/^[-\x{2013}\x{2014}]$/u', $w ) && $merged ) {
			$merged[ count( $merged ) - 1 ] .= ' ' . $w;
		} else {
			$merged[] = $w;
		}
	}
	$words = $merged;
	$lines = array(); $cur = '';
	foreach ( $words as $w ) {
		$try = $cur === '' ? $w : $cur . ' ' . $w;
		$m = lia_wpo_measure( $font, $px, $try );
		if ( $m[0] <= $maxw || $cur === '' ) { $cur = $try; }
		else { $lines[] = $cur; $cur = $w; }
	}
	if ( $cur !== '' ) { $lines[] = $cur; }
	return $lines;
}

/** Μικραίνει ώσπου ο τίτλος να χωρέσει σε $maxlines γραμμές. */
function lia_wpo_fit( $font, $text, $maxw, $maxlines, $start, $min ) {
	for ( $px = $start; $px >= $min; $px -= max( 2, (int) ( $px * 0.03 ) ) ) {
		$lines = lia_wpo_wrap( $font, $px, $text, $maxw );
		if ( count( $lines ) <= $maxlines ) { return array( $px, $lines ); }
	}
	return array( $min, lia_wpo_wrap( $font, $min, $text, $maxw ) );
}

function lia_wpo_round_rect( $im, $x1, $y1, $x2, $y2, $r, $color ) {
	$x1=(int)$x1; $y1=(int)$y1; $x2=(int)$x2; $y2=(int)$y2; $r=(int)$r;
	imagefilledrectangle( $im, $x1 + $r, $y1, $x2 - $r, $y2, $color );
	imagefilledrectangle( $im, $x1, $y1 + $r, $x2, $y2 - $r, $color );
	$d = $r * 2;
	imagefilledellipse( $im, $x1 + $r, $y1 + $r, $d, $d, $color );
	imagefilledellipse( $im, $x2 - $r, $y1 + $r, $d, $d, $color );
	imagefilledellipse( $im, $x1 + $r, $y2 - $r, $d, $d, $color );
	imagefilledellipse( $im, $x2 - $r, $y2 - $r, $d, $d, $color );
}

/**
 * Γραμμική παρεμβολή σε στάσεις gradient.
 *
 * ⚠️ Οι στάσεις είναι ΖΕΥΓΗ array(θέση, άλφα), ΟΧΙ πίνακας με κλειδί τη θέση:
 * η PHP μετατρέπει τα δεκαδικά κλειδιά σε ακέραιους, οπότε τα 0.00/0.14/0.26/0.34
 * κατέρρεαν όλα στο κλειδί 0 και το gradient έβγαινε ΕΝΤΕΛΩΣ διάφανο.
 */
function lia_wpo_stop( $stops, $t ) {
	$prev = null;
	foreach ( $stops as $s ) {
		$pos = $s[0]; $a = $s[1];
		if ( $t <= $pos ) {
			if ( $prev === null ) { return $a; }
			$span = $pos - $prev[0];
			$f = $span > 0 ? ( $t - $prev[0] ) / $span : 0;
			return $prev[1] + ( $a - $prev[1] ) * $f;
		}
		$prev = array( $pos, $a );
	}
	return $prev ? $prev[1] : 0;
}

/** Cover-crop: γεμίζει τον καμβά χωρίς παραμόρφωση. */
function lia_wpo_cover( $dst, $src, $dw, $dh ) {
	$sw = imagesx( $src ); $sh = imagesy( $src );
	$scale = max( $dw / $sw, $dh / $sh );
	$cw = (int) round( $dw / $scale );
	$ch = (int) round( $dh / $scale );
	/* 29/09/2026: οριζόντιο σημείο εστίασης ανά εκδρομή (meta _lia_wpo_focus_x, 0=αριστερά · 0.5=κέντρο · 1=δεξιά) */
	$fx = isset( $GLOBALS['lia_wpo_fx'] ) ? max( 0.0, min( 1.0, (float) $GLOBALS['lia_wpo_fx'] ) ) : 0.5;
	$sx = (int) round( ( $sw - $cw ) * $fx );
	$sy = (int) round( ( $sh - $ch ) / 2 );
	imagecopyresampled( $dst, $src, 0, 0, $sx, $sy, $dw, $dh, $cw, $ch );
}

function lia_wpo_load_image( $path ) {
	$raw = @file_get_contents( $path );
	if ( $raw === false ) { return null; }
	$im = @imagecreatefromstring( $raw );   // PHP 8 διαβάζει jpg/png/webp/gif μόνο του
	return $im ?: null;
}

/* ─────────────────────────── ο ζωγράφος ─────────────────────────── */

function lia_wpo_render( $id ) {
	$d = lia_wpo_data( $id );

	$fontB = lia_wpo_font( 'B' );
	$fontR = lia_wpo_font( 'R' );
	if ( ! $fontB || ! $fontR ) { return new WP_Error( 'font', 'Λείπει η Noto Sans από το uploads/lia-fonts/' ); }
	if ( ! $d['thumb'] ) { return new WP_Error( 'photo', 'Η εκδρομή δεν έχει εικόνα — διάλεξε μία από τον πίνακα' ); }

	$src_path = get_attached_file( $d['thumb'] );
	$photo = $src_path ? lia_wpo_load_image( $src_path ) : null;
	if ( ! $photo ) { return new WP_Error( 'photo', 'Η κεντρική εικόνα δεν διαβάζεται' ); }

	$W = LIA_WPO_W; $H = LIA_WPO_H;
	$im = imagecreatetruecolor( $W, $H );
	imagealphablending( $im, true );
	imagesavealpha( $im, false );

	lia_wpo_cover( $im, $photo, $W, $H );
	imagedestroy( $photo );

	/* ── σκιάσεις: πάνω για το λογότυπο, κάτω για το κείμενο ── */
	$top_stops = array( array( 0.00, 0.86 ), array( 0.14, 0.46 ), array( 0.26, 0.10 ), array( 0.34, 0.0 ) );
	$bot_stops = array( array( 0.00, 0.97 ), array( 0.30, 0.93 ), array( 0.49, 0.56 ), array( 0.67, 0.0 ) );
	for ( $y = 0; $y < $H; $y++ ) {
		$t = $y / $H;
		$a = lia_wpo_stop( $top_stops, $t );
		$b = lia_wpo_stop( $bot_stops, 1 - $t );
		$al = max( $a, $b ) * ( lia_wpo_opt( 'scrim' ) / 100 );
		$al = min( 1, $al );
		if ( $al <= 0.004 ) { continue; }
		$c = imagecolorallocatealpha( $im, 10, 20, 29, (int) round( 127 * ( 1 - min( 1, $al ) ) ) );
		imagefilledrectangle( $im, 0, $y, $W - 1, $y, $c );
	}

	$white  = imagecolorallocate( $im, 255, 255, 255 );
	$soft   = imagecolorallocate( $im, 208, 216, 222 );
	$amber  = imagecolorallocate( $im, 245, 168, 11 );
	$aink   = imagecolorallocate( $im, 42, 27, 0 );

	$pad = (int) round( $W * 0.056 );

	/* ── πάνω αριστερά: το λογότυπο ── */
	$p = lia_wpo_paths();
	/* «reverse» = τιρκουάζ→λευκό (προεπιλογή, διαβάζεται από τον δρόμο)
	   «colour»  = τα κανονικά χρώματα της μάρκας */
	$logo_variant = lia_wpo_opt( 'logo' ) === 'colour' ? 'logo-colour.png' : 'logo-reverse.png';
	$logo_file = $p['assets'] . '/' . $logo_variant;
	if ( ! file_exists( $logo_file ) ) { $logo_file = $p['assets'] . '/logo-reverse.png'; }
	$logo_bottom = (int) round( $W * 0.054 );
	if ( file_exists( $logo_file ) ) {
		$lg = lia_wpo_load_image( $logo_file );
		if ( $lg ) {
			$lw = (int) round( $W * ( lia_wpo_opt( 'logo_pct' ) / 100 ) );
			$lh = (int) round( imagesy( $lg ) * ( $lw / imagesx( $lg ) ) );
			$ly = (int) round( $W * 0.054 );
			$lx = lia_wpo_opt( 'logo_align' ) === 'left' ? $pad : (int) round( ( $W - $lw ) / 2 );
			imagealphablending( $im, true );
			imagecopyresampled( $im, $lg, $lx, $ly, 0, 0, $lw, $lh, imagesx( $lg ), imagesy( $lg ) );
			imagedestroy( $lg );
			$logo_bottom = $ly + $lh;
		}
	}

	/* Η πινακίδα «Οδικώς / Συμπληρώθηκε» πάνω δεξιά ΑΦΑΙΡΕΘΗΚΕ (25/08/2026, ο ιδιοκτήτης
	   δεν την ήθελε). Η ένδειξη «Συμπληρώθηκε» παραμένει στην κίτρινη πινακίδα τιμής,
	   που είναι και το σημείο που κοιτάει ο περαστικός. */

	/* ── κάτω μπλοκ, χτισμένο από τη βάση προς τα πάνω ── */
	$y = $H;

	/* ταινία επικοινωνίας */
	$spx  = (int) round( $W * 0.027 );
	$sph  = (int) round( $spx * 2.6 );
	$strip_top = $H - $sph;
	$sbg = imagecolorallocatealpha( $im, 255, 255, 255, 114 );
	imagefilledrectangle( $im, 0, $strip_top, $W - 1, $H - 1, $sbg );
	$sline = imagecolorallocatealpha( $im, 255, 255, 255, 105 );
	imagefilledrectangle( $im, 0, $strip_top, $W - 1, $strip_top + 2, $sline );
	$items = array( lia_wpo_opt( 'phone' ), lia_wpo_t( $d['id'], 'Μαυρούλια 6, Κιάτο' ), 'liastravel.com' );
	$base  = $strip_top + (int) round( $sph * 0.66 );
	$w1 = lia_wpo_measure( $fontB, $spx, $items[0] );
	$w2 = lia_wpo_measure( $fontB, $spx, $items[1] );
	$w3 = lia_wpo_measure( $fontB, $spx, $items[2] );
	lia_wpo_text( $im, $fontB, $spx, $pad, $base, $white, $items[0] );
	lia_wpo_text( $im, $fontB, $spx, (int) round( ( $W - $w2[0] ) / 2 ), $base, $white, $items[1] );
	lia_wpo_text( $im, $fontB, $spx, $W - $pad - $w3[0], $base, $white, $items[2] );

	$y = $strip_top - (int) round( $W * 0.030 );

	/* γραμμή τιμής + QR */
	$qr_file = lia_wpo_qr_file( $d['id'] );
	$qsz = (int) round( $W * 0.165 );
	$qpad = (int) round( $W * 0.010 );
	$foot_h = $qsz + $qpad * 2;

	$dur_px = (int) round( $W * 0.028 );
	$amt_px = (int) round( $W * ( lia_wpo_opt( 'price_pct' ) / 100 ) );
	$box_pad_x = (int) round( $W * 0.032 );
	$box_pad_t = (int) round( $W * 0.018 );
	$box_pad_b = (int) round( $W * 0.021 );

	if ( $d['wait'] ) {
		$amt_txt = lia_wpo_t( $d['id'], 'Συμπληρώθηκε' );
		$amt_px  = (int) round( $W * 0.052 );
	} else {
		$amt_txt = ( lia_wpo_price_varies( $d['id'] ) ? 'Από ' : '' ) . number_format( $d['price'], 0, ',', '.' ) . '€';   /* 19/11/2026 Tony: «Από» όταν οι ημερομηνίες έχουν διαφορετική τιμή */
	}
	$dur_txt = $d['dur'];

	$am = lia_wpo_measure( $fontB, $amt_px, $amt_txt );
	$dm = $dur_txt !== '' ? lia_wpo_measure( $fontB, $dur_px, $dur_txt ) : array( 0, 0 );
	$box_w = max( $am[0], $dm[0] ) + $box_pad_x * 2;
	/* 15/09 (ε): «Τελική τιμή με φόρους» — ζήτησε ο ιδιοκτήτης, εγκρίθηκε σε demo.
	   Διευκρίνισε μετά: «ό,τι είναι αεροπορικό να είναι έτσι» — γι' αυτό ο πυλώνας είναι
	   ρητά $d['kind']==='Αεροπορικώς' (tour-type 259), ΟΧΙ το γενικό lia_pl_no_air_tax()
	   (θα έδειχνε τη σημείωση και σε άγνωστα/χωρίς-όρο tour-type). Ίδια θέση/στυλ με τη
	   σημείωση «Μόνο η μεταφορά» — αμοιβαία αποκλειόμενες, ποτέ μαζί. */
	if ( ! $d['wait'] && ! empty( $d['note'] ) ) {
		$note_txt = $d['note'];
	} elseif ( ! $d['wait'] && $d['price'] > 0 && $d['kind'] === 'Αεροπορικώς' ) {
		$note_txt = lia_wpo_air_note( $d['id'] );
	} else {
		$note_txt = '';
	}
	$note_px  = (int) round( $W * 0.026 );
	$nm = $note_txt !== '' ? lia_wpo_measure( $fontB, $note_px, $note_txt ) : array( 0, 0 );
	$box_w = max( $box_w, $nm[0] + $box_pad_x * 2 );
	$box_h = $box_pad_t + ( $dur_txt !== '' ? $dur_px + (int) round( $dur_px * 0.55 ) : 0 ) + $amt_px + ( $note_txt !== '' ? (int) round( $note_px * 1.75 ) : 0 ) + $box_pad_b;

	$foot_h = max( $foot_h, $box_h );
	$foot_bottom = $y;
	$foot_top = $foot_bottom - $foot_h;

	/* πινακίδα τιμής, αριστερά, ευθυγραμμισμένη στη βάση */
	$bx1 = $pad; $by2 = $foot_bottom; $by1 = $by2 - $box_h;
	lia_wpo_round_rect( $im, $bx1, $by1, $bx1 + $box_w, $by2, (int) round( $W * 0.014 ), $amber );
	$cy = $by1 + $box_pad_t;
	if ( $dur_txt !== '' ) {
		lia_wpo_text( $im, $fontB, $dur_px, $bx1 + $box_pad_x, $cy + $dur_px, $aink, $dur_txt );
		$cy += $dur_px + (int) round( $dur_px * 0.55 );
	}
	lia_wpo_text( $im, $fontB, $amt_px, $bx1 + $box_pad_x, $cy + $amt_px, $aink, $amt_txt );
	if ( $note_txt !== '' ) {
		$cy += $amt_px + (int) round( $note_px * 1.15 );
		lia_wpo_text( $im, $fontB, $note_px, $bx1 + $box_pad_x, $cy + $note_px, $aink, $note_txt );
	}

	/* QR δεξιά + λεζάντα */
	if ( file_exists( $qr_file ) ) {
		$q = lia_wpo_load_image( $qr_file );
		if ( $q ) {
			$qx2 = $W - $pad;
			$qx1 = $qx2 - $qsz - $qpad * 2;
			$qy2 = $foot_bottom;
			$qy1 = $qy2 - $qsz - $qpad * 2;
			lia_wpo_round_rect( $im, $qx1, $qy1, $qx2, $qy2, (int) round( $W * 0.010 ), $white );
			imagecopyresized( $im, $q, $qx1 + $qpad, $qy1 + $qpad, 0, 0, $qsz, $qsz, imagesx( $q ), imagesy( $q ) );
			imagedestroy( $q );

			$cpx = (int) round( $W * 0.0245 );
			$cap = array( lia_wpo_t( $d['id'], 'Όλες οι' ), lia_wpo_t( $d['id'], 'εκδρομές μας' ) );
			$cw_max = 0;
			foreach ( $cap as $line ) { $m = lia_wpo_measure( $fontB, $cpx, $line ); $cw_max = max( $cw_max, $m[0] ); }
			$cx2 = $qx1 - (int) round( $W * 0.018 );
			$cy0 = $qy1 + (int) round( ( $qsz + $qpad * 2 ) / 2 ) - (int) round( $cpx * 0.6 );
			foreach ( $cap as $i => $line ) {
				$m = lia_wpo_measure( $fontB, $cpx, $line );
				lia_wpo_text( $im, $fontB, $cpx, $cx2 - $m[0], $cy0 + $i * (int) round( $cpx * 1.32 ), $soft, $line );
			}
		}
	}

	$y = $foot_top - (int) round( $W * 0.034 );

	/* αφετηρίες */
	$fpx = (int) round( $W * 0.030 );
	$flines = lia_wpo_wrap( $fontR, $fpx, $d['from'], $W - $pad * 2 );
	for ( $i = count( $flines ) - 1; $i >= 0; $i-- ) {
		lia_wpo_text( $im, $fontR, $fpx, $pad, $y, $soft, $flines[ $i ] );
		$y -= (int) round( $fpx * 1.32 );
	}
	$y -= (int) round( $W * 0.012 );

	/* ημερομηνία με κίτρινη κουκκίδα */
	if ( $d['date'] !== '' ) {
		$wpx = (int) round( $W * ( lia_wpo_opt( 'date_pct' ) / 100 ) );
		$dot = (int) round( $W * 0.015 );
		$dx  = $pad + $dot + (int) round( $W * 0.022 );
		/* 16/11/2026: όλες οι ημερομηνίες (όχι «+N ακόμη») — αν δεν χωράνε, 2 γραμμές και μικρότερο μέγεθος */
		$dlines = lia_wpo_wrap_dates( $fontB, $wpx, $d['date'], $W - $dx - $pad );
		$wbase = $wpx;
		while ( count( $dlines ) > ( $wpx < $wbase * 0.8 ? 3 : 2 ) && $wpx > $wbase * 0.55 ) { $wpx = (int) round( $wpx * 0.9 ); $dlines = lia_wpo_wrap_dates( $fontB, $wpx, $d['date'], $W - $dx - $pad ); }
		for ( $i = count( $dlines ) - 1; $i >= 0; $i-- ) {
			lia_wpo_text( $im, $fontB, $wpx, $dx, $y, $white, $dlines[ $i ] );
			if ( 0 === $i ) { imagefilledellipse( $im, $pad + (int) ( $dot / 2 ), $y - (int) round( $wpx * 0.32 ), $dot, $dot, $amber ); }
			if ( $i > 0 ) { $y -= (int) round( $wpx * 1.22 ); }
		}
		$y -= (int) round( $wpx * 1.5 );
	}

	/* Ο τίτλος σε ΣΤΑΘΕΡΟ μέγεθος σε όλες τις αφίσες (εντολή ιδιοκτήτη 25/08/2026):
	   «όπως είναι στο Όλοι μαζί μπορούμε». Εκείνη είχε πέσει στα 170px (6,85% του πλάτους)
	   επειδή ο τίτλος της είναι ο μακρύτερος. Στη βιτρίνα οι αφίσες μπαίνουν δίπλα-δίπλα,
	   οπότε το ίδιο μέγεθος παντού δείχνει σειρά αντί για ανακατωσούρα.
	   Ασφάλεια: αν κάποιος τίτλος δεν χωρέσει σε 4 γραμμές, μικραίνει ΜΟΝΟ αυτός. */
	$tp = (float) lia_wpo_opt( 'title_pct' );
	$fixed_title_px = $tp > 0 ? (int) round( $W * ( $tp / 100 ) ) : (int) round( $W * 0.128 );
	$max_title_px = $fixed_title_px;
	$min_title_px = (int) round( $W * 0.046 );
	list( $tpx, $tlines ) = lia_wpo_fit( $fontB, $d['title'], $W - $pad * 2, 4, $max_title_px, $min_title_px );
	$lead = (int) round( $tpx * 1.02 );
	for ( $i = count( $tlines ) - 1; $i >= 0; $i-- ) {
		lia_wpo_text( $im, $fontB, $tpx, $pad, $y, $white, $tlines[ $i ] );
		$y -= $lead;
	}

	/* ── έξοδος ── */
	$files = lia_wpo_files( $id );
	$tmp = $p['tmp'] . '/' . $id . '-' . wp_generate_password( 6, false ) . '.jpg';
	imagejpeg( $im, $tmp, 88 );
	imagedestroy( $im );
	$ok = lia_wpo_commit( $tmp, $files['jpg'], 60000 );
	if ( is_wp_error( $ok ) ) { return $ok; }

	return $files['jpg'];
}

/**
 * Ίδιο σχέδιο με το lia_wpo_render(), σε ΠΑΡΑΜΕΤΡΙΚΟ καμβά — για social media.
 * 15/09: 4:5 (1080×1350, ανάρτηση Instagram/Facebook) + 9:16 (1080×1920,
 * Story/Reel/TikTok). Εγκρίθηκε σε demo πριν μπει εδώ. Ποτέ δεν ρίχνει το
 * κύριο A4 αν αποτύχει — καλείται ΜΕΤΑ από εκείνο, best-effort.
 */
function lia_wpo_render_size( $id, $W, $H, $out_key ) {
	$d = lia_wpo_data( $id );

	$fontB = lia_wpo_font( 'B' );
	$fontR = lia_wpo_font( 'R' );
	if ( ! $fontB || ! $fontR ) { return new WP_Error( 'font', 'Λείπει η Noto Sans' ); }
	if ( ! $d['thumb'] ) { return new WP_Error( 'photo', 'Χωρίς εικόνα' ); }

	$src_path = get_attached_file( $d['thumb'] );
	$photo = $src_path ? lia_wpo_load_image( $src_path ) : null;
	if ( ! $photo ) { return new WP_Error( 'photo', 'Η κεντρική εικόνα δεν διαβάζεται' ); }

	$im = imagecreatetruecolor( $W, $H );
	imagealphablending( $im, true );
	imagesavealpha( $im, false );

	lia_wpo_cover( $im, $photo, $W, $H );
	imagedestroy( $photo );

	$top_stops = array( array( 0.00, 0.86 ), array( 0.14, 0.46 ), array( 0.26, 0.10 ), array( 0.34, 0.0 ) );
	$bot_stops = array( array( 0.00, 0.97 ), array( 0.30, 0.93 ), array( 0.49, 0.56 ), array( 0.67, 0.0 ) );
	for ( $y = 0; $y < $H; $y++ ) {
		$t = $y / $H;
		$a = lia_wpo_stop( $top_stops, $t );
		$b = lia_wpo_stop( $bot_stops, 1 - $t );
		$al = max( $a, $b ) * ( lia_wpo_opt( 'scrim' ) / 100 );
		$al = min( 1, $al );
		if ( $al <= 0.004 ) { continue; }
		$c = imagecolorallocatealpha( $im, 10, 20, 29, (int) round( 127 * ( 1 - min( 1, $al ) ) ) );
		imagefilledrectangle( $im, 0, $y, $W - 1, $y, $c );
	}

	$white  = imagecolorallocate( $im, 255, 255, 255 );
	$soft   = imagecolorallocate( $im, 208, 216, 222 );
	$amber  = imagecolorallocate( $im, 245, 168, 11 );
	$aink   = imagecolorallocate( $im, 42, 27, 0 );

	$pad = (int) round( $W * 0.056 );

	$p = lia_wpo_paths();
	$logo_variant = lia_wpo_opt( 'logo' ) === 'colour' ? 'logo-colour.png' : 'logo-reverse.png';
	$logo_file = $p['assets'] . '/' . $logo_variant;
	if ( ! file_exists( $logo_file ) ) { $logo_file = $p['assets'] . '/logo-reverse.png'; }
	if ( file_exists( $logo_file ) ) {
		$lg = lia_wpo_load_image( $logo_file );
		if ( $lg ) {
			$lw = (int) round( $W * ( lia_wpo_opt( 'logo_pct' ) / 100 ) );
			$lh = (int) round( imagesy( $lg ) * ( $lw / imagesx( $lg ) ) );
			$ly = (int) round( $W * 0.054 );
			$lx = lia_wpo_opt( 'logo_align' ) === 'left' ? $pad : (int) round( ( $W - $lw ) / 2 );
			imagealphablending( $im, true );
			imagecopyresampled( $im, $lg, $lx, $ly, 0, 0, $lw, $lh, imagesx( $lg ), imagesy( $lg ) );
			imagedestroy( $lg );
		}
	}

	$y = $H;

	$spx  = (int) round( $W * 0.027 );
	$sph  = (int) round( $spx * 2.6 );
	$strip_top = $H - $sph;
	$sbg = imagecolorallocatealpha( $im, 255, 255, 255, 114 );
	imagefilledrectangle( $im, 0, $strip_top, $W - 1, $H - 1, $sbg );
	$sline = imagecolorallocatealpha( $im, 255, 255, 255, 105 );
	imagefilledrectangle( $im, 0, $strip_top, $W - 1, $strip_top + 2, $sline );
	$items = array( lia_wpo_opt( 'phone' ), lia_wpo_t( $d['id'], 'Μαυρούλια 6, Κιάτο' ), 'liastravel.com' );
	$base  = $strip_top + (int) round( $sph * 0.66 );
	$w2 = lia_wpo_measure( $fontB, $spx, $items[1] );
	$w3 = lia_wpo_measure( $fontB, $spx, $items[2] );
	lia_wpo_text( $im, $fontB, $spx, $pad, $base, $white, $items[0] );
	lia_wpo_text( $im, $fontB, $spx, (int) round( ( $W - $w2[0] ) / 2 ), $base, $white, $items[1] );
	lia_wpo_text( $im, $fontB, $spx, $W - $pad - $w3[0], $base, $white, $items[2] );

	$y = $strip_top - (int) round( $W * 0.030 );

	$qr_file = lia_wpo_qr_file( $d['id'] );
	$qsz = (int) round( $W * 0.165 );
	$qpad = (int) round( $W * 0.010 );
	$foot_h = $qsz + $qpad * 2;

	$dur_px = (int) round( $W * 0.028 );
	$amt_px = (int) round( $W * ( lia_wpo_opt( 'price_pct' ) / 100 ) );
	$box_pad_x = (int) round( $W * 0.032 );
	$box_pad_t = (int) round( $W * 0.018 );
	$box_pad_b = (int) round( $W * 0.021 );

	if ( $d['wait'] ) {
		$amt_txt = lia_wpo_t( $d['id'], 'Συμπληρώθηκε' );
		$amt_px  = (int) round( $W * 0.052 );
	} else {
		$amt_txt = ( lia_wpo_price_varies( $d['id'] ) ? 'Από ' : '' ) . number_format( $d['price'], 0, ',', '.' ) . '€';   /* 19/11/2026 Tony: «Από» όταν οι ημερομηνίες έχουν διαφορετική τιμή */
	}
	$dur_txt = $d['dur'];

	$am = lia_wpo_measure( $fontB, $amt_px, $amt_txt );
	$dm = $dur_txt !== '' ? lia_wpo_measure( $fontB, $dur_px, $dur_txt ) : array( 0, 0 );
	$box_w = max( $am[0], $dm[0] ) + $box_pad_x * 2;

	if ( ! $d['wait'] && ! empty( $d['note'] ) ) {
		$note_txt = $d['note'];
	} elseif ( ! $d['wait'] && $d['price'] > 0 && $d['kind'] === 'Αεροπορικώς' ) {
		$note_txt = lia_wpo_air_note( $d['id'] );
	} else {
		$note_txt = '';
	}
	$note_px  = (int) round( $W * 0.026 );
	$nm = $note_txt !== '' ? lia_wpo_measure( $fontB, $note_px, $note_txt ) : array( 0, 0 );
	$box_w = max( $box_w, $nm[0] + $box_pad_x * 2 );
	$box_h = $box_pad_t + ( $dur_txt !== '' ? $dur_px + (int) round( $dur_px * 0.55 ) : 0 ) + $amt_px + ( $note_txt !== '' ? (int) round( $note_px * 1.75 ) : 0 ) + $box_pad_b;

	$foot_h = max( $foot_h, $box_h );
	$foot_bottom = $y;
	$foot_top = $foot_bottom - $foot_h;

	$bx1 = $pad; $by2 = $foot_bottom; $by1 = $by2 - $box_h;
	lia_wpo_round_rect( $im, $bx1, $by1, $bx1 + $box_w, $by2, (int) round( $W * 0.014 ), $amber );
	$cy = $by1 + $box_pad_t;
	if ( $dur_txt !== '' ) {
		lia_wpo_text( $im, $fontB, $dur_px, $bx1 + $box_pad_x, $cy + $dur_px, $aink, $dur_txt );
		$cy += $dur_px + (int) round( $dur_px * 0.55 );
	}
	lia_wpo_text( $im, $fontB, $amt_px, $bx1 + $box_pad_x, $cy + $amt_px, $aink, $amt_txt );
	if ( $note_txt !== '' ) {
		$cy += $amt_px + (int) round( $note_px * 1.15 );
		lia_wpo_text( $im, $fontB, $note_px, $bx1 + $box_pad_x, $cy + $note_px, $aink, $note_txt );
	}

	if ( file_exists( $qr_file ) ) {
		$q = lia_wpo_load_image( $qr_file );
		if ( $q ) {
			$qx2 = $W - $pad;
			$qx1 = $qx2 - $qsz - $qpad * 2;
			$qy2 = $foot_bottom;
			$qy1 = $qy2 - $qsz - $qpad * 2;
			lia_wpo_round_rect( $im, $qx1, $qy1, $qx2, $qy2, (int) round( $W * 0.010 ), $white );
			imagecopyresized( $im, $q, $qx1 + $qpad, $qy1 + $qpad, 0, 0, $qsz, $qsz, imagesx( $q ), imagesy( $q ) );
			imagedestroy( $q );

			$cpx = (int) round( $W * 0.0245 );
			$cap = array( lia_wpo_t( $d['id'], 'Όλες οι' ), lia_wpo_t( $d['id'], 'εκδρομές μας' ) );
			$cx2 = $qx1 - (int) round( $W * 0.018 );
			$cy0 = $qy1 + (int) round( ( $qsz + $qpad * 2 ) / 2 ) - (int) round( $cpx * 0.6 );
			foreach ( $cap as $i => $line ) {
				$m = lia_wpo_measure( $fontB, $cpx, $line );
				lia_wpo_text( $im, $fontB, $cpx, $cx2 - $m[0], $cy0 + $i * (int) round( $cpx * 1.32 ), $soft, $line );
			}
		}
	}

	$y = $foot_top - (int) round( $W * 0.034 );

	$fpx = (int) round( $W * 0.030 );
	$flines = lia_wpo_wrap( $fontR, $fpx, $d['from'], $W - $pad * 2 );
	for ( $i = count( $flines ) - 1; $i >= 0; $i-- ) {
		lia_wpo_text( $im, $fontR, $fpx, $pad, $y, $soft, $flines[ $i ] );
		$y -= (int) round( $fpx * 1.32 );
	}
	$y -= (int) round( $W * 0.012 );

	if ( $d['date'] !== '' ) {
		$wpx = (int) round( $W * ( lia_wpo_opt( 'date_pct' ) / 100 ) );
		$dot = (int) round( $W * 0.015 );
		$dx  = $pad + $dot + (int) round( $W * 0.022 );
		/* 16/11/2026: όλες οι ημερομηνίες (όχι «+N ακόμη») — αν δεν χωράνε, 2 γραμμές και μικρότερο μέγεθος */
		$dlines = lia_wpo_wrap_dates( $fontB, $wpx, $d['date'], $W - $dx - $pad );
		$wbase = $wpx;
		while ( count( $dlines ) > ( $wpx < $wbase * 0.8 ? 3 : 2 ) && $wpx > $wbase * 0.55 ) { $wpx = (int) round( $wpx * 0.9 ); $dlines = lia_wpo_wrap_dates( $fontB, $wpx, $d['date'], $W - $dx - $pad ); }
		for ( $i = count( $dlines ) - 1; $i >= 0; $i-- ) {
			lia_wpo_text( $im, $fontB, $wpx, $dx, $y, $white, $dlines[ $i ] );
			if ( 0 === $i ) { imagefilledellipse( $im, $pad + (int) ( $dot / 2 ), $y - (int) round( $wpx * 0.32 ), $dot, $dot, $amber ); }
			if ( $i > 0 ) { $y -= (int) round( $wpx * 1.22 ); }
		}
		$y -= (int) round( $wpx * 1.5 );
	}

	$tp = (float) lia_wpo_opt( 'title_pct' );
	$fixed_title_px = $tp > 0 ? (int) round( $W * ( $tp / 100 ) ) : (int) round( $W * 0.128 );
	$max_title_px = $fixed_title_px;
	$min_title_px = (int) round( $W * 0.046 );
	list( $tpx, $tlines ) = lia_wpo_fit( $fontB, $d['title'], $W - $pad * 2, 4, $max_title_px, $min_title_px );
	$lead = (int) round( $tpx * 1.02 );
	for ( $i = count( $tlines ) - 1; $i >= 0; $i-- ) {
		lia_wpo_text( $im, $fontB, $tpx, $pad, $y, $white, $tlines[ $i ] );
		$y -= $lead;
	}

	$files = lia_wpo_files( $id );
	$dest_key = 'jpg_' . $out_key;
	if ( empty( $files[ $dest_key ] ) ) { imagedestroy( $im ); return new WP_Error( 'size', 'Άγνωστη μορφή ' . $out_key ); }
	$tmp = $p['tmp'] . '/' . $id . '-' . $out_key . '-' . wp_generate_password( 6, false ) . '.jpg';
	imagejpeg( $im, $tmp, 90 );
	imagedestroy( $im );
	$ok = lia_wpo_commit( $tmp, $files[ $dest_key ], 20000 );
	if ( is_wp_error( $ok ) ) { return $ok; }

	return $files[ $dest_key ];
}

/* ─────────────────────────── PDF ─────────────────────────── */

function lia_wpo_pdf( $id, $jpg ) {
	$autoload = WP_CONTENT_DIR . '/uploads/vendor/autoload.php';
	if ( ! file_exists( $autoload ) ) { return new WP_Error( 'mpdf', 'Λείπει το mPDF' ); }
	require_once $autoload;

	$p = lia_wpo_paths();
	$files = lia_wpo_files( $id );

	$mpdf = new \Mpdf\Mpdf( array(
		'tempDir' => $p['tmp'], 'format' => 'A4',
		'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0,
		'margin_header' => 0, 'margin_footer' => 0,
	) );
	$mpdf->SetTitle( get_the_title( $id ) );
	$mpdf->SetAutoPageBreak( false );

	$prev = set_error_handler( function ( $no, $str, $file ) {
		return ( strpos( (string) $file, '/mpdf/' ) !== false );
	}, E_WARNING | E_NOTICE );

	$mpdf->AddPage();
	$mpdf->Image( $jpg, 0, 0, 210, 297, 'jpg', '', true, false );
	$tmp = $p['tmp'] . '/' . $id . '-' . wp_generate_password( 6, false ) . '.pdf';
	$mpdf->Output( $tmp, 'F' );

	if ( $prev ) { set_error_handler( $prev ); } else { restore_error_handler(); }

	$ok = lia_wpo_commit( $tmp, $files['pdf'], 60000 );
	if ( is_wp_error( $ok ) ) { return $ok; }
	return $files['pdf'];
}

/* ─────────────────────────── build ─────────────────────────── */

function lia_wpo_build( $id ) {
	$fxm = get_post_meta( $id, '_lia_wpo_focus_x', true ); $GLOBALS['lia_wpo_fx'] = '' === $fxm ? 0.5 : (float) $fxm;
	$id = (int) $id;
	/* Η φραγή είναι ΕΔΩ, όχι μόνο στο κουμπί — αλλιώς ένα μαζικό τρέξιμο
	   θα γέμιζε σιωπηλά αφίσες για μη-Κιάτου ή προσχέδια. */
	if ( ! lia_wpo_is_eligible( $id ) ) {
		return new WP_Error( 'gate', 'Αφίσα μόνο για ΔΗΜΟΣΙΕΥΜΕΝΕΣ ΟΡΓΑΝΩΜΕΝΕΣ εκδρομές με μελλοντική αναχώρηση.' );
	}
	if ( get_transient( 'lia_wpo_building_' . $id ) ) { return new WP_Error( 'busy', 'Χτίζεται ήδη' ); }
	/* Χωρίς χώρο, μη ΞΕΚΙΝΗΣΕΙΣ καν — αλλιώς μηδενίζονται καλά αρχεία. */
	if ( ! lia_wpo_can_write() ) {
		return new WP_Error( 'space', 'Ο λογαριασμός δεν έχει χώρο στον δίσκο — δεν χτίστηκε τίποτα και δεν πειράχτηκε καμία υπάρχουσα αφίσα.' );
	}
	set_transient( 'lia_wpo_building_' . $id, 1, 120 );

	$jpg = lia_wpo_render( $id );
	if ( is_wp_error( $jpg ) ) { delete_transient( 'lia_wpo_building_' . $id ); return $jpg; }

	/* Social media 4:5 + 9:16 — best-effort, ΔΕΝ ρίχνει το κύριο build αν αποτύχουν. */
	lia_wpo_render_size( $id, 1080, 1350, '4x5' );
	lia_wpo_render_size( $id, 1080, 1920, '9x16' );

	$pdf = lia_wpo_pdf( $id, $jpg );
	delete_transient( 'lia_wpo_building_' . $id );
	if ( is_wp_error( $pdf ) ) { return $pdf; }

	update_post_meta( $id, '_lia_wpo_built', time() );
	return array( 'jpg' => $jpg, 'pdf' => $pdf );
}

/**
 * Οι δημοσιευμένες εκδρομές Κιάτου.
 *
 * 🔴 ΜΕ ΩΜΟ SQL, ΟΧΙ WP_Query. Στο front-end τα γλωσσικά φίλτρα του σάιτ μπαίνουν
 * με `pre_get_posts` και ΕΚΟΨΑΝ το αποτέλεσμα από 7 σε 1 — η δημόσια σελίδα έδειχνε
 * μία μόνο αφίσα. Ίδια οικογένεια με το [[reference_liastravel_get_posts_hides_english]]:
 * για μαζικές/διαχειριστικές λίστες, ρώτα τη βάση κατευθείαν.
 */
/** «Ευρώπη · Φθινόπωρο» κ.λπ. — ζήτησε ο ιδιοκτήτης 15/09 να φαίνεται σε κάθε κάρτα. */
function lia_wpo_zone_period( $id ) {
	$zone   = wp_get_object_terms( $id, 'destination', array( 'fields' => 'names' ) );
	$season = wp_get_object_terms( $id, 'lia_period', array( 'fields' => 'names' ) );
	if ( is_wp_error( $zone ) )   { $zone = array(); }
	if ( is_wp_error( $season ) ) { $season = array(); }
	$parts = array();
	if ( $zone )   { $parts[] = implode( '/', $zone ); }
	if ( $season ) { $parts[] = implode( '/', $season ); }
	return implode( ' · ', $parts );
}

/** 15/09: ταξινόμηση «φθηνότερη πρώτα» — ζήτησε ο ιδιοκτήτης για να βάζει τα οικονομικά μπροστά.
 *  Χωρίς τιμή (0) πάνε στο τέλος, όχι πρώτα. Ισοπαλία → αλφαβητικά, σταθερό αποτέλεσμα. */
function lia_wpo_sort_by_price( $list ) {
	usort( $list, function ( $a, $b ) {
		$da = lia_wpo_data( $a->ID );
		$db = lia_wpo_data( $b->ID );
		$pa = $da['price'] > 0 ? $da['price'] : PHP_INT_MAX;
		$pb = $db['price'] > 0 ? $db['price'] : PHP_INT_MAX;
		if ( $pa === $pb ) { return strcmp( $da['title'], $db['title'] ); }
		return $pa <=> $pb;
	} );
	return $list;
}

/** Κιάτο ή Αθήνα; Για την ομαδοποίηση της σελίδας «Αφίσες βιτρίνας» σε 2 κατηγορίες. */
function lia_wpo_city_slug( $id ) {
	$terms = wp_get_object_terms( $id, 'departure-from', array( 'fields' => 'slugs' ) );
	if ( is_wp_error( $terms ) ) { return ''; }
	if ( in_array( 'kiato', $terms, true ) ) { return 'kiato'; }
	if ( in_array( 'athina', $terms, true ) ) { return 'athina'; }
	if ( in_array( 'thessaloniki', $terms, true ) ) { return 'thessaloniki'; }
	return '';
}

function lia_wpo_tours() {
	global $wpdb;
	$slugs = LIA_WPO_TERMS;
	$placeholders = implode( ',', array_fill( 0, count( $slugs ), '%s' ) );
	/* 🔴 Πρέπει να αποκλείει τα «Ατομικά ταξίδια» (279) — πολλά έχουν κι αυτά
	   departure-from=Αθήνα, αφού όλες οι πτήσεις φεύγουν από εκεί, αλλά ΔΕΝ έχουν
	   ποτέ χτιστεί αφίσα γι' αυτά (lia_wpo_is_eligible() τα αποκλείει ρητά). Χωρίς
	   αυτόν τον αποκλεισμό εδώ, το πλήθος στην κεφαλίδα βγαίνει τεράστιο/λάθος
	   (718 αντί για ~215) παρότι η ίδια η σελίδα δείχνει σωστά μόνο όσες έχουν
	   πραγματικό αρχείο αφίσας.
	   15/09 (γ): ζήτησε ο ιδιοκτήτης — από Αθήνα ΜΟΝΟ Ευρώπη/εκτός Ευρώπης (ζώνη
	   destination=253 «Ελλάδα» αποκλείεται), αλλά από Κιάτο ΠΑΝΤΑ όλες ανεξαρτήτως
	   ζώνης. Ο αποκλεισμός πιάνει ΜΟΝΟ posts που είναι ΚΑΙ Αθήνα ΚΑΙ Ελλάδα μαζί —
	   ένα Κιάτο+Ελλάδα post παραμένει, δεν το αγγίζει αυτή η υποερώτηση. */
	$ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT p.ID
		   FROM {$wpdb->posts} p
		   JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
		   JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id AND tt.taxonomy = 'departure-from'
		   JOIN {$wpdb->terms} t ON t.term_id = tt.term_id AND t.slug IN ($placeholders)
		  WHERE p.post_type = 'st_tours' AND p.post_status = 'publish'
		    AND p.ID NOT IN (
		        SELECT tr2.object_id FROM {$wpdb->term_relationships} tr2
		        JOIN {$wpdb->term_taxonomy} tt2 ON tt2.term_taxonomy_id = tr2.term_taxonomy_id
		       WHERE tt2.taxonomy = 'tour-type' AND tt2.term_id = 279
		    )
		    AND p.ID NOT IN (
		        SELECT tra.object_id FROM {$wpdb->term_relationships} tra
		        JOIN {$wpdb->term_taxonomy} tta ON tta.term_taxonomy_id = tra.term_taxonomy_id
		       WHERE tta.taxonomy = 'departure-from' AND tta.term_id IN (261, 262)
		         AND tra.object_id NOT IN (
		             SELECT trk.object_id FROM {$wpdb->term_relationships} trk
		             JOIN {$wpdb->term_taxonomy} ttk ON ttk.term_taxonomy_id = trk.term_taxonomy_id
		            WHERE ttk.taxonomy = 'departure-from' AND ttk.term_id = 260
		         )
		         AND tra.object_id IN (
		             SELECT trg.object_id FROM {$wpdb->term_relationships} trg
		             JOIN {$wpdb->term_taxonomy} ttg ON ttg.term_taxonomy_id = trg.term_taxonomy_id
		            WHERE ttg.taxonomy = 'destination' AND ttg.term_id = 253
		         )
		    )
		  GROUP BY p.ID",
		$slugs ) );

	$out = array();
	foreach ( $ids as $id ) {
		$post = get_post( (int) $id );
		if ( $post ) { $out[] = $post; }
	}
	/* πιο κοντινή αναχώρηση πρώτη· όσες δεν έχουν, στο τέλος */
	usort( $out, function ( $a, $b ) {
		$da = lia_wpo_data( $a->ID );
		$db = lia_wpo_data( $b->ID );
		$ta = function_exists( 'lia_cd_departure' ) ? (int) ( lia_cd_departure( $a->ID )['ts'] ?? 0 ) : 0;
		$tb = function_exists( 'lia_cd_departure' ) ? (int) ( lia_cd_departure( $b->ID )['ts'] ?? 0 ) : 0;
		if ( $ta && $tb ) { return $ta <=> $tb; }
		if ( $ta ) { return -1; }
		if ( $tb ) { return 1; }
		return strcmp( $da['title'], $db['title'] );
	} );
	return $out;
}

function lia_wpo_build_all( $notify = true ) {
	$ok = array(); $err = array();
	foreach ( lia_wpo_tours() as $p ) {
		$r = lia_wpo_build( $p->ID );
		if ( is_wp_error( $r ) ) { $err[] = $p->ID . ' ' . get_the_title( $p->ID ) . ' — ' . $r->get_error_message(); }
		else { $ok[] = $p->ID . ' ' . get_the_title( $p->ID ); }
	}
	if ( $notify && function_exists( 'lia_wpo_mail' ) ) { lia_wpo_mail( $ok, $err ); }
	return array( 'ok' => $ok, 'err' => $err );
}

function lia_wpo_mail( $ok, $err ) {
	$to = get_option( 'admin_email' );
	if ( ! $to ) { return; }
	$b  = '<p>Οι αφίσες βιτρίνας ξαναχτίστηκαν.</p>';
	$b .= '<p><b>Έτοιμες (' . count( $ok ) . ')</b></p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $ok ) ) . '</li></ul>';
	if ( $err ) { $b .= '<p><b>Δεν βγήκαν (' . count( $err ) . ')</b></p><ul><li>' . implode( '</li><li>', array_map( 'esc_html', $err ) ) . '</li></ul>'; }
	$b .= '<p><a href="' . esc_url( admin_url( 'admin.php?page=lia-window-poster' ) ) . '">Άνοιγμα πίνακα</a></p>';
	if ( function_exists( 'lia_v3_email_shell' ) ) { $b = lia_v3_email_shell( 'Αφίσες Βιτρίνας', $b ); }
	wp_mail( $to, 'Αφίσες Βιτρίνας — ' . count( $ok ) . ' έτοιμες', $b, array( 'Content-Type: text/html; charset=UTF-8' ) );
}

/** Ένα PDF με ΟΛΕΣ τις αφίσες, μία ανά σελίδα — για να τις τυπώνει μονομιάς. */
function lia_wpo_build_sheet() {
	if ( ! lia_wpo_can_write( 8388608 ) ) {
		return new WP_Error( 'space', 'Ο λογαριασμός δεν έχει χώρο για το συγκεντρωτικό PDF — το προηγούμενο δεν πειράχτηκε.' );
	}
	$autoload = WP_CONTENT_DIR . '/uploads/vendor/autoload.php';
	if ( ! file_exists( $autoload ) ) { return new WP_Error( 'mpdf', 'Λείπει το mPDF' ); }
	require_once $autoload;

	$p = lia_wpo_paths();
	$pages = 0;

	$mpdf = new \Mpdf\Mpdf( array(
		'tempDir' => $p['tmp'], 'format' => 'A4',
		'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0,
		'margin_header' => 0, 'margin_footer' => 0,
	) );
	$mpdf->SetTitle( 'Αφίσες βιτρίνας — Lia\'s Travel' );
	$mpdf->SetAutoPageBreak( false );

	$prev = set_error_handler( function ( $no, $str, $file ) {
		return ( strpos( (string) $file, '/mpdf/' ) !== false );
	}, E_WARNING | E_NOTICE );

	foreach ( lia_wpo_tours() as $post ) {
		/* 7/12/2026 Tony: μόνο ελληνικά — καμία αγγλική/μη επιλέξιμη αφίσα στο συγκεντρωτικό PDF */
		if ( ! lia_wpo_is_eligible( $post->ID ) ) { continue; }
		$f = lia_wpo_files( $post->ID );
		if ( ! file_exists( $f['jpg'] ) ) { continue; }
		$mpdf->AddPage();
		$mpdf->Image( $f['jpg'], 0, 0, 210, 297, 'jpg', '', true, false );
		$pages++;
	}

	if ( ! $pages ) {
		if ( $prev ) { set_error_handler( $prev ); } else { restore_error_handler(); }
		return new WP_Error( 'empty', 'Δεν υπάρχει καμία έτοιμη αφίσα' );
	}

	$tmp = $p['tmp'] . '/oles-' . wp_generate_password( 6, false ) . '.pdf';
	$mpdf->Output( $tmp, 'F' );
	if ( $prev ) { set_error_handler( $prev ); } else { restore_error_handler(); }

	$ok = lia_wpo_commit( $tmp, $p['dir'] . '/oles-oi-afises.pdf', 100000 );
	if ( is_wp_error( $ok ) ) { return $ok; }
	return array( 'file' => $p['dir'] . '/oles-oi-afises.pdf', 'pages' => $pages );
}

/* ─────────────────────────── αυτόματο χτίσιμο ─────────────────────────── */

function lia_wpo_queue( $id ) {
	$id = (int) $id;
	if ( wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) ) { return; }
	if ( ! wp_next_scheduled( 'lia_wpo_build_event', array( $id ) ) ) {
		wp_schedule_single_event( time() + 20, 'lia_wpo_build_event', array( $id ) );
	}
}
add_action( 'lia_wpo_build_event', 'lia_wpo_build' );
add_action( 'save_post_st_tours', 'lia_wpo_queue', 20 );
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( isset( $post->post_type ) && $post->post_type === 'st_tours' && $new !== $old ) {
		lia_wpo_queue( $post->ID );
	}
}, 20, 3 );

/* καθημερινό δίχτυ — πιάνει ημερομηνίες που «προχώρησαν» μόνες τους */
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'lia_wpo_daily_event' ) ) {
		wp_schedule_event( time() + 3600, 'daily', 'lia_wpo_daily_event' );
	}
} );
add_action( 'lia_wpo_daily_event', function () { lia_wpo_build_all( false ); lia_wpo_build_sheet(); } );
/* 7/12/2026: αφίσες που έλειπαν (72) — το μαζικό χτίσιμο κοβόταν από τον server πριν τελειώσει.
   Συμπλήρωση σε δόσεις ~45″: όσες επιλέξιμες δεν έχουν αρχείο χτίζονται, συνεχίζει μόνη της ανά 90″ μέχρι να τελειώσουν. */
function lia_wpo_catchup() {
	if ( get_transient( 'lia_wpo_cu_lock' ) ) { return 'locked'; }
	set_transient( 'lia_wpo_cu_lock', 1, 100 );
	@set_time_limit( 90 ); ignore_user_abort( true );
	$t0 = time(); $n = 0; $left = 0; $gone = false; $fails = (array) get_option( 'lia_wpo_cu_fails', array() );
	/* σε δόσεις: συνεχίζει από εκεί που σταμάτησε η προηγούμενη (δρομέας), ώστε να ελέγχονται ΟΛΕΣ */
	$all = array_values( lia_wpo_tours() ); $cur = (int) get_option( 'lia_wpo_cu_cur', 0 ); if ( $cur >= count( $all ) ) { $cur = 0; }
	$all = array_slice( $all, $cur );
	foreach ( $all as $p ) {
		if ( time() - $t0 > 50 ) { $left++; break; }
		$cur++;
		$id = (int) $p->ID; $f = lia_wpo_files( $id );
		/* 7/12/2026: έκλεισαν όλες οι ημερομηνίες / συμπληρώθηκε → η αφίσα σβήνεται (δεν υπάρχει καν στο αρχείο) */
		if ( ! lia_wpo_is_eligible( $id ) ) {
			foreach ( array( 'jpg', 'pdf', 'jpg_4x5', 'jpg_9x16' ) as $k ) { if ( ! empty( $f[ $k ] ) && file_exists( $f[ $k ] ) ) { @unlink( $f[ $k ] ); $gone = true; } }
			delete_post_meta( $id, '_lia_wpo_sig' ); continue;
		}
		/* 7/12/2026: άλλαξε η διαθεσιμότητα (ημερομηνίες/τιμή) → ξαναφτιάχνεται μόνη της */
		$dd = lia_wpo_data( $id ); $sig = md5( $dd['date'] . '|' . $dd['price'] . '|' . $dd['note'] );
		$has = file_exists( $f['jpg'] ) && file_exists( $f['pdf'] ); $old = get_post_meta( $id, '_lia_wpo_sig', true );
		if ( $has && '' === $old ) { update_post_meta( $id, '_lia_wpo_sig', $sig ); continue; }
		if ( $has && $old === $sig ) { continue; }
		if ( ( $fails[ $id ] ?? 0 ) >= 3 ) { continue; }
		$r = lia_wpo_build( $id );
		if ( is_wp_error( $r ) ) { $fails[ $id ] = ( $fails[ $id ] ?? 0 ) + 1; } else { unset( $fails[ $id ] ); $n++; update_post_meta( $id, '_lia_wpo_sig', $sig ); }
	}
	update_option( 'lia_wpo_cu_cur', $left ? $cur : 0, false );
	update_option( 'lia_wpo_cu_fails', $fails, false );
	update_option( 'lia_wpo_cu_last', array( 'at' => wp_date( 'd/m/Y H:i' ), 'built' => $n, 'left' => $left, 'failed' => count( $fails ) ), false );
	delete_transient( 'lia_wpo_cu_lock' );
	if ( $n || $gone ) { update_option( 'lia_wpo_cu_dirty', 1, false ); }
	if ( $left ) { wp_schedule_single_event( time() + 90, 'lia_wpo_cu_event' ); }
	elseif ( get_option( 'lia_wpo_cu_dirty' ) ) { delete_option( 'lia_wpo_cu_dirty' ); wp_schedule_single_event( time() + 30, 'lia_wpo_sheet_event' ); do_action( 'litespeed_purge_all' ); }
	return compact( 'n', 'left' );
}
add_action( 'lia_wpo_cu_event', 'lia_wpo_catchup' );
add_action( 'lia_wpo_cu_hourly', 'lia_wpo_catchup' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'lia_wpo_cu_hourly' ) ) { wp_schedule_event( time() + 60, 'hourly', 'lia_wpo_cu_hourly' ); }
	if ( get_option( 'lia_wpo_cu_v' ) !== '20261207b' ) { update_option( 'lia_wpo_cu_v', '20261207b', false ); wp_schedule_single_event( time() + 20, 'lia_wpo_cu_event' ); }
} );
/* 7/12/2026: το «Όλες οι αφίσες σε PDF» ενημερώνεται μόνο του (καθημερινά) + μία άμεση ανανέωση χωρίς Θεσσαλονίκη */
add_action( 'lia_wpo_sheet_event', function () { lia_wpo_build_sheet(); } );
add_action( 'init', function () {
	if ( get_option( 'lia_wpo_sheet_v' ) !== '20261207' ) {
		update_option( 'lia_wpo_sheet_v', '20261207', false );
		wp_schedule_single_event( time() + 30, 'lia_wpo_sheet_event' );
	}
} );

/* ───────── Δημόσια σελίδα με κρυφή διεύθυνση (χωρίς σύνδεση) ───────── */

/** Το μυστικό κλειδί της διεύθυνσης — φτιάχνεται μία φορά και μένει σταθερό. */
function lia_wpo_token() {
	$t = get_option( 'lia_wpo_token' );
	if ( ! $t ) {
		$t = strtolower( wp_generate_password( 20, false, false ) );
		update_option( 'lia_wpo_token', $t, false );
	}
	return $t;
}

function lia_wpo_public_url() {
	return home_url( '/?lia_afises=' . lia_wpo_token() );
}

/** Στέλνει ΚΑΤΕΥΘΕΙΑΝ ένα συγκεντρωτικό PDF μόνο με τις εκδρομές του $tours (φίλτρο ζώνης/περιόδου). */
function lia_wpo_stream_filtered_pdf( $tours, $label ) {
	$autoload = WP_CONTENT_DIR . '/uploads/vendor/autoload.php';
	if ( ! file_exists( $autoload ) ) { wp_die( 'Λείπει το mPDF' ); }
	require_once $autoload;
	$p = lia_wpo_paths();

	$mpdf = new \Mpdf\Mpdf( array(
		'tempDir' => $p['tmp'], 'format' => 'A4',
		'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0,
		'margin_header' => 0, 'margin_footer' => 0,
	) );
	$mpdf->SetTitle( 'Αφίσες — ' . $label . ' — Lia\'s Travel' );
	$mpdf->SetAutoPageBreak( false );

	$prev = set_error_handler( function ( $no, $str, $file ) {
		return ( strpos( (string) $file, '/mpdf/' ) !== false );
	}, E_WARNING | E_NOTICE );

	$pages = 0;
	foreach ( $tours as $post ) {
		$f = lia_wpo_files( $post->ID );
		if ( ! file_exists( $f['jpg'] ) ) { continue; }
		$mpdf->AddPage();
		$mpdf->Image( $f['jpg'], 0, 0, 210, 297, 'jpg', '', true, false );
		$pages++;
	}
	if ( $prev ) { set_error_handler( $prev ); } else { restore_error_handler(); }

	if ( ! $pages ) { wp_die( 'Καμία αφίσα σε αυτή την κατηγορία.' ); }

	$fname = 'afises-' . sanitize_title( $label ) . '.pdf';
	$mpdf->Output( $fname, 'I' );   // I = εμφάνιση στον browser (inline)
	exit;
}

add_action( 'template_redirect', function () {
	if ( ! isset( $_GET['lia_afises'] ) ) { return; }
	if ( ! hash_equals( lia_wpo_token(), (string) $_GET['lia_afises'] ) ) { return; }

	/* 6/12/2026 Tony: «στην αναχώρηση από Κιάτο θέλω μόνο ελληνικά» → οι αγγλικές εκδρομές δεν εμφανίζονται στη σελίδα αφισών (ο αγγλικός κατάλογος μένει) */
	/* 7/12/2026 Tony: «αν έχουν κλείσει όλες οι ημερομηνίες να μην υπάρχει καν» — μόνο επιλέξιμες (ελληνικές, με ανοιχτή μελλοντική ημερομηνία) */
	$tours = array_values( array_filter( lia_wpo_tours(), function ( $p ) { if ( lia_wpo_is_en( $p->ID ) || lia_wpo_is_full( $p->ID ) ) { return false; } $ff = lia_wpo_files( $p->ID ); return file_exists( $ff['jpg'] ); } ) );   /* ελαφρύ: ο πλήρης έλεγχος γίνεται ωριαία (lia_wpo_catchup σβήνει/φτιάχνει τις αφίσες) */

	/* 15/09: φίλτρο ζώνης/περιόδου (κουμπιά στη σελίδα) + κατέβασμα PDF μόνο γι' αυτές. */
	$zone_id   = isset( $_GET['zone'] )   ? (int) $_GET['zone']   : 0;
	$period_id = isset( $_GET['period'] ) ? (int) $_GET['period'] : 0;
	/* 15/09 (β): ταξινόμηση «φθηνότερη πρώτα» — ζήτησε ο ιδιοκτήτης για να ξεχωρίζει τα οικονομικά. */
	/* 16/11/2026 Tony: φίλτρα σε dropdown — ταξινόμηση με 4 επιλογές, φίλτρο αναχώρησης Κιάτο/Αθήνα. */
	$sort      = ( isset( $_GET['sort'] ) && in_array( $_GET['sort'], array( 'price', 'price_desc', 'title' ), true ) ) ? (string) $_GET['sort'] : '';
	$from_slug = ( isset( $_GET['from'] ) && in_array( $_GET['from'], LIA_WPO_TERMS, true ) ) ? (string) $_GET['from'] : '';
	/* 15/09 (δ): φίλτρο μεταφοράς Οδικό/Αεροπορικό (258/259 στο tour-type) — ζήτησε ο ιδιοκτήτης. */
	$transport_id = isset( $_GET['transport'] ) ? (int) $_GET['transport'] : 0;
	if ( ! in_array( $transport_id, array( 258, 259 ), true ) ) { $transport_id = 0; }
	$filtered  = $tours;
	$label_bits = array();
	if ( $zone_id ) {
		$t = get_term( $zone_id, 'destination' );
		if ( $t && ! is_wp_error( $t ) ) { $label_bits[] = $t->name; }
		$filtered = array_values( array_filter( $filtered, function ( $post ) use ( $zone_id ) {
			$ids = wp_get_object_terms( $post->ID, 'destination', array( 'fields' => 'ids' ) );
			return ! is_wp_error( $ids ) && in_array( $zone_id, $ids, true );
		} ) );
	}
	if ( $period_id ) {
		$t = get_term( $period_id, 'lia_period' );
		if ( $t && ! is_wp_error( $t ) ) { $label_bits[] = $t->name; }
		$filtered = array_values( array_filter( $filtered, function ( $post ) use ( $period_id ) {
			$ids = wp_get_object_terms( $post->ID, 'lia_period', array( 'fields' => 'ids' ) );
			return ! is_wp_error( $ids ) && in_array( $period_id, $ids, true );
		} ) );
	}
	if ( $transport_id ) {
		$t = get_term( $transport_id, 'tour-type' );
		if ( $t && ! is_wp_error( $t ) ) { $label_bits[] = $t->name; }
		$filtered = array_values( array_filter( $filtered, function ( $post ) use ( $transport_id ) {
			$ids = wp_get_object_terms( $post->ID, 'tour-type', array( 'fields' => 'ids' ) );
			return ! is_wp_error( $ids ) && in_array( $transport_id, $ids, true );
		} ) );
	}
	if ( $from_slug ) {
		$label_bits[] = array( 'kiato' => 'Από Κιάτο', 'athina' => 'Από Αθήνα', 'thessaloniki' => 'Από Θεσσαλονίκη' )[ $from_slug ];
		$filtered = array_values( array_filter( $filtered, function ( $post ) use ( $from_slug ) { return lia_wpo_city_slug( $post->ID ) === $from_slug; } ) );
	}
	if ( $sort === 'price' ) {
		$filtered = lia_wpo_sort_by_price( $filtered );
		$label_bits[] = 'Φθηνότερες πρώτα';
	} elseif ( $sort === 'price_desc' ) {
		$priced = array(); $none = array();
		foreach ( lia_wpo_sort_by_price( $filtered ) as $post ) { $dd = lia_wpo_data( $post->ID ); if ( $dd['price'] > 0 ) { $priced[] = $post; } else { $none[] = $post; } }
		$filtered = array_merge( array_reverse( $priced ), $none );
		$label_bits[] = 'Ακριβότερες πρώτα';
	} elseif ( $sort === 'title' ) {
		usort( $filtered, function ( $a, $b ) { return strcmp( mb_strtolower( remove_accents( get_the_title( $a ) ), 'UTF-8' ), mb_strtolower( remove_accents( get_the_title( $b ) ), 'UTF-8' ) ); } );
		$label_bits[] = 'Αλφαβητικά';
	}

	$reel_only = ! empty( $_GET['reel'] );
	if ( $reel_only ) {
		$label_bits[] = 'Μόνο με reel';
		$filtered = array_values( array_filter( $filtered, function ( $post ) { $ff = lia_wpo_files( $post->ID ); return file_exists( $ff['reel'] ); } ) );
	}
	$any_filter = ( $zone_id || $period_id || $transport_id || $sort || $from_slug || $reel_only );
	if ( isset( $_GET['pdf'] ) && $any_filter ) {
		lia_wpo_stream_filtered_pdf( $filtered, implode( ' · ', $label_bits ) ?: 'Επιλογή' );
	}

	$all_tours = $tours;   // κρατάμε το πλήρες σύνολο για τα κουμπιά φίλτρου (μετρήσεις)
	if ( $any_filter ) { $tours = $filtered; }

	nocache_headers();
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, nofollow', true );

	$p     = lia_wpo_paths();
	$sheet = $p['dir'] . '/oles-oi-afises.pdf';

	echo '<!doctype html><html lang="el"><head><meta charset="utf-8">';
	echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
	echo '<meta name="robots" content="noindex,nofollow">';
	echo '<title>Αφίσες βιτρίνας — Lia\'s Travel</title><style>';
	echo '*{box-sizing:border-box}body{margin:0;background:#eef2f5;color:#12202c;'
	   . 'font:16px/1.55 -apple-system,"Segoe UI",Roboto,sans-serif;-webkit-font-smoothing:antialiased}'
	   . '.w{max-width:1360px;margin:0 auto;padding:22px 16px 60px}'
	   . 'header{background:#fff;border-bottom:1px solid #d6dfe6;padding:22px 0}'
	   . 'h1{margin:0 0 6px;font-size:24px;letter-spacing:-.02em;text-align:center}'
	   . '.sub{color:#5d7183;font-size:15px;text-align:center}'
	   . '.top{display:flex;flex-wrap:wrap;gap:10px;margin-top:14px}'
	   . '.btn{display:inline-block;padding:11px 18px;border-radius:9px;text-decoration:none;font-weight:700;font-size:15px}'
	   . '.btn.p{background:#027987;color:#fff}.btn.s{background:#f3f6f8;color:#12202c;border:1px solid #d6dfe6}'
	   /* 17/11/2026 Tony: «ό,τι είναι τετράδες να γίνουν εξάδες ή να μη φαίνονται αν δεν πατήσεις την κατηγορία» —
	      πλέγμα 6 ανά σειρά (4/3/2 σε μικρότερες οθόνες) και κάθε κατηγορία κλειστή μέχρι να την πατήσεις.
	      Κλειστή κατηγορία = οι εικόνες της δεν φορτώνουν καθόλου (loading=lazy), άρα η σελίδα ανοίγει γρήγορα. */
	   . '.grid{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:14px;margin-top:14px}'
	   . '@media(max-width:1100px){.grid{grid-template-columns:repeat(4,minmax(0,1fr))}}@media(max-width:800px){.grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:520px){.grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}}'
	   . 'details.sec{background:#fff;border:1px solid #d6dfe6;border-radius:12px;margin-top:14px;padding:0 14px}'
	   . 'details.sec>summary{list-style:none;cursor:pointer;display:flex;align-items:center;gap:10px;padding:14px 0;font-weight:700;font-size:17px}'
	   . 'details.sec>summary::-webkit-details-marker{display:none}'
	   . 'details.sec>summary .n{color:#5d7183;font-weight:400;font-size:14.5px}'
	   . 'details.sec>summary::after{content:"";margin-left:auto;width:9px;height:9px;border-right:2px solid #5d7183;border-bottom:2px solid #5d7183;transform:rotate(45deg);transition:transform .2s}'
	   . 'details.sec[open]>summary::after{transform:rotate(-135deg)}'
	   . 'details.sec[open]{padding-bottom:16px}'
	   . '.card .b{padding:10px 10px 12px;gap:7px}.card .t{font-size:13.5px}.card .m{font-size:12.5px}.card .acts a{font-size:12px;padding:7px 4px;min-width:0}'
	   . '.card{background:#fff;border:1px solid #d6dfe6;border-radius:12px;overflow:hidden;display:flex;flex-direction:column}'
	   . '.card img{width:100%;height:auto;display:block;background:#0a141d}'
	   . '.b{padding:13px 14px 15px;display:flex;flex-direction:column;gap:9px;flex:1}'
	   . '.t{font-weight:700;font-size:15px;line-height:1.3}'
	   . '.m{color:#5d7183;font-size:13.5px}'
	   . '.acts{display:flex;flex-wrap:wrap;gap:8px;margin-top:auto}'
	   . '.acts a{flex:1;min-width:64px;text-align:center;padding:9px 6px;border-radius:8px;text-decoration:none;font-weight:700;font-size:13.5px}'
	   . '.acts .pdf{background:#027987;color:#fff;flex-basis:100%}.acts .jpg{background:#f3f6f8;color:#12202c;border:1px solid #d6dfe6;font-size:12px}'
	   . '.none{color:#a33;font-size:13.5px}'
	   . '.catlinks{display:flex;flex-wrap:wrap;gap:9px;align-items:center;margin-top:12px}'
	   . '.catlinks a{display:inline-block;padding:8px 14px;border-radius:20px;background:#fff;border:1px solid #d6dfe6;color:#12202c;text-decoration:none;font-size:13.5px;font-weight:700}'
	   . '.chips{display:flex;flex-wrap:wrap;gap:7px;align-items:center;margin-top:10px}'
	   . '.chip-label{font-size:13px;font-weight:700;color:#5d7183;margin-right:2px}'
	   . '.chip{display:inline-block;padding:5px 11px;border-radius:20px;background:#f3f6f8;border:1px solid #d6dfe6;color:#12202c;text-decoration:none;font-size:13px;font-weight:600}'
	   . '.chip.active{background:#027987;border-color:#027987;color:#fff}'
	   . '.fbar{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:12px;margin-top:18px;background:#f7f9fb;border:1px solid #d6dfe6;border-radius:12px;padding:14px}'
	   . '.fbar .f{display:flex;flex-direction:column;gap:5px;min-width:0}'
	   . '.fbar .f span{font-size:12px;font-weight:700;color:#5d7183;text-transform:uppercase;letter-spacing:.04em}'
	   . '.fbar select{width:100%;padding:10px 34px 10px 12px;border:1px solid #c9d5de;border-radius:9px;background:#fff url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2712%27 height=%278%27%3E%3Cpath d=%27M1 1l5 5 5-5%27 fill=%27none%27 stroke=%27%235d7183%27 stroke-width=%271.6%27/%3E%3C/svg%3E") no-repeat right 12px center;-webkit-appearance:none;appearance:none;font:600 14.5px/1.3 inherit;color:#12202c;cursor:pointer;text-overflow:ellipsis}'
	   . '.fbar select:focus{outline:2px solid #027987;outline-offset:1px}'
	   . '.fbar select.on{border-color:#027987;background-color:#e8f4f5;color:#02606b}'
	   . '.fsum{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px;margin-top:12px;color:#5d7183;font-size:14.5px}'
	   . '.fsum strong{color:#12202c}.fsum .lnk{color:#027987;font-weight:700;text-decoration:underline}'
	   . '.btn.sm{padding:8px 14px;font-size:14px}'
	   . '.top.dl{display:grid;grid-template-columns:auto minmax(0,1fr) minmax(0,1fr);gap:12px;align-items:end}'
	   . '.top.dl .btn{display:flex;align-items:center;gap:8px;height:42px}.top.dl .sz{font-weight:400;opacity:.8;font-size:13px}'
	   . '.dlf{display:flex;flex-direction:column;gap:5px;min-width:0}.dlf span{font-size:12px;font-weight:700;color:#5d7183;text-transform:uppercase;letter-spacing:.04em}'
	   . '.dlf select,.fbar select{width:100%;padding:10px 34px 10px 12px;border:1px solid #c9d5de;border-radius:9px;background:#fff url("data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 width=%2712%27 height=%278%27%3E%3Cpath d=%27M1 1l5 5 5-5%27 fill=%27none%27 stroke=%27%235d7183%27 stroke-width=%271.6%27/%3E%3C/svg%3E") no-repeat right 12px center;-webkit-appearance:none;appearance:none;font:600 14.5px/1.3 inherit;color:#12202c;cursor:pointer}'
	   . '@media(max-width:700px){.top.dl{grid-template-columns:1fr}}'
	   . '@media(max-width:900px){.fbar{grid-template-columns:repeat(2,minmax(0,1fr))}}'
	   . '@media(max-width:520px){.fbar{grid-template-columns:1fr}}'
	   . '</style></head><body>';

	echo '<header><div class="w" style="padding-bottom:0">';
	echo '<h1>Αφίσες βιτρίνας</h1>';
	echo '<div class="sub">' . count( $all_tours ) . ' εκδρομές με αναχώρηση από Κιάτο ή Αθήνα · ενημερώνονται μόνες τους σε κάθε αλλαγή</div>';
	/* 16/11/2026 Tony: «και αυτά dropdown» — τα 9 κουμπιά λήψης έγιναν 2 λίστες (Ελληνικά / English) + το PDF όλων.
	   Η επιλογή ανοίγει σε ΝΕΟ παράθυρο (όπως πριν) και η λίστα επιστρέφει στην αρχική θέση. */
	echo '<div class="top dl">';
	if ( file_exists( $sheet ) ) {
		echo '<a class="btn p" target="_blank" href="' . esc_url( lia_wpo_url( $sheet, $p['url'] . '/oles-oi-afises.pdf' ) ) . '">Όλες οι αφίσες σε PDF <span class="sz">' . esc_html( size_format( filesize( $sheet ) ) ) . '</span></a>';
	}
	foreach ( array( 'el' => array( 'Κατάλογος εκδρομών — Ελληνικά', 'Ελληνικά' ), 'en' => array( 'Tour Catalogue — English', 'English' ) ) as $kl => $kt ) {
		$q = $kl === 'en' ? '&lang=en' : '';
		echo '<label class="f dlf"><span>' . esc_html( $kt[1] ) . '</span><select onchange="if(this.value){window.open(this.value,\'_blank\');this.selectedIndex=0;}">';
		echo '<option value="">' . esc_html( $kt[0] ) . '</option>';
		echo '<option value="' . esc_url( home_url( '/?lia_kcat=1' . $q ) ) . '">' . ( $kl === 'en' ? 'Catalogue (PDF)' : 'Κατάλογος (PDF)' ) . '</option>';
		if ( function_exists( 'lia_kcati_formats' ) ) {
			echo '<option value="' . esc_url( home_url( '/?lia_kcat=1&img=jpg' . $q ) ) . '">' . ( $kl === 'en' ? 'Poster (image)' : 'Αφίσα (εικόνα)' ) . '</option>';
			echo '<option value="' . esc_url( home_url( '/?lia_kcat=1&img=4x5' . $q ) ) . '">Post 4:5 (Instagram / Facebook)</option>';
			echo '<option value="' . esc_url( home_url( '/?lia_kcat=1&img=9x16' . $q ) ) . '">Story 9:16 (Instagram / TikTok)</option>';
		}
		echo '</select></label>';
	}
	echo '</div>';

	/* 15/09: κουμπιά-φίλτρα ζώνης και περιόδου, ζήτησε ο ιδιοκτήτης — μαζί με ξεχωριστό PDF ανά φίλτρο. */
	$zone_counts = array(); $period_counts = array();
	foreach ( $all_tours as $post ) {
		foreach ( wp_get_object_terms( $post->ID, 'destination' ) as $t ) {
			if ( is_wp_error( $t ) ) { continue; }
			if ( ! isset( $zone_counts[ $t->term_id ] ) ) { $zone_counts[ $t->term_id ] = array( 'name' => $t->name, 'n' => 0 ); }
			$zone_counts[ $t->term_id ]['n']++;
		}
		foreach ( wp_get_object_terms( $post->ID, 'lia_period' ) as $t ) {
			if ( is_wp_error( $t ) ) { continue; }
			if ( ! isset( $period_counts[ $t->term_id ] ) ) { $period_counts[ $t->term_id ] = array( 'name' => $t->name, 'n' => 0 ); }
			$period_counts[ $t->term_id ]['n']++;
		}
	}
	uasort( $zone_counts, function ( $a, $b ) { return $b['n'] <=> $a['n']; } );
	uasort( $period_counts, function ( $a, $b ) { return $b['n'] <=> $a['n']; } );

	/* 16/11/2026 Tony: «να είναι με dropdown, επαγγελματικά — χάνομαι». Μία μπάρα φίλτρων αντί για 4 γραμμές κουμπιών.
	   Κάθε επιλογή εφαρμόζεται αμέσως (αλλαγή = υποβολή), όλα τα φίλτρα συνδυάζονται. */
	$transport_counts = array(); $from_counts = array( 'kiato' => 0, 'athina' => 0, 'thessaloniki' => 0 );
	foreach ( $all_tours as $post ) {
		$cs = lia_wpo_city_slug( $post->ID ); if ( isset( $from_counts[ $cs ] ) ) { $from_counts[ $cs ]++; }
		foreach ( wp_get_object_terms( $post->ID, 'tour-type' ) as $t ) {
			if ( is_wp_error( $t ) || ! in_array( $t->term_id, array( 258, 259 ), true ) ) { continue; }
			if ( ! isset( $transport_counts[ $t->term_id ] ) ) { $transport_counts[ $t->term_id ] = array( 'name' => $t->name, 'n' => 0 ); }
			$transport_counts[ $t->term_id ]['n']++;
		}
	}
	uasort( $transport_counts, function ( $a, $b ) { return $b['n'] <=> $a['n']; } );
	$sel = function ( $name, $label, $all_label, $opts, $cur ) {
		$h = '<label class="f"><span>' . esc_html( $label ) . '</span><select name="' . esc_attr( $name ) . '" onchange="this.form.submit()"' . ( $cur ? ' class="on"' : '' ) . '>';
		$h .= '<option value="">' . esc_html( $all_label ) . '</option>';
		foreach ( $opts as $v => $t ) { $h .= '<option value="' . esc_attr( $v ) . '"' . ( (string) $cur === (string) $v ? ' selected' : '' ) . '>' . esc_html( $t ) . '</option>'; }
		return $h . '</select></label>';
	};
	$o_from = array();
	if ( $from_counts['kiato'] )  { $o_from['kiato']  = 'Κιάτο (' . $from_counts['kiato'] . ')'; }
	if ( $from_counts['athina'] ) { $o_from['athina'] = 'Αθήνα (' . $from_counts['athina'] . ')'; }
	if ( $from_counts['thessaloniki'] ) { $o_from['thessaloniki'] = 'Θεσσαλονίκη (' . $from_counts['thessaloniki'] . ')'; }
	$o_zone = array(); foreach ( $zone_counts as $tid => $z ) { $o_zone[ $tid ] = $z['name'] . ' (' . $z['n'] . ')'; }
	$o_per  = array(); foreach ( $period_counts as $tid => $z ) { $o_per[ $tid ] = $z['name'] . ' (' . $z['n'] . ')'; }
	$o_tr   = array(); foreach ( $transport_counts as $tid => $z ) { $o_tr[ $tid ] = $z['name'] . ' (' . $z['n'] . ')'; }
	$o_sort = array( 'price' => 'Φθηνότερη πρώτα', 'price_desc' => 'Ακριβότερη πρώτα', 'title' => 'Αλφαβητικά (Α–Ω)' );

	echo '<form class="fbar" method="get" action="' . esc_url( home_url( '/' ) ) . '">';
	echo '<input type="hidden" name="lia_afises" value="' . esc_attr( lia_wpo_token() ) . '">';
	echo $sel( 'from', 'Αναχώρηση από', 'Όλες οι πόλεις', $o_from, $from_slug );
	echo $sel( 'zone', 'Προορισμός', 'Όλοι οι προορισμοί', $o_zone, $zone_id ?: '' );
	echo $sel( 'period', 'Περίοδος', 'Όλες οι περίοδοι', $o_per, $period_id ?: '' );
	echo $sel( 'transport', 'Μεταφορά', 'Όλα τα μέσα', $o_tr, $transport_id ?: '' );
	echo $sel( 'sort', 'Ταξινόμηση', 'Πλησιέστερη αναχώρηση', $o_sort, $sort );
	echo '<label class="fsel"><span>Reel</span><select name="reel" onchange="this.form.submit()"><option value="">Όλες</option><option value="1"' . ( $reel_only ? ' selected' : '' ) . '>Μόνο με reel</option></select></label>';
	echo '<noscript><button type="submit">Εφαρμογή</button></noscript>';
	echo '</form>';
	echo '<div class="fsum"><strong>' . count( $tours ) . '</strong> ' . ( 1 === count( $tours ) ? 'αφίσα' : 'αφίσες' );
	if ( $any_filter ) {
		$aq = array( 'lia_afises' => lia_wpo_token() );
		if ( $from_slug )    { $aq['from'] = $from_slug; }
		if ( $zone_id )      { $aq['zone'] = $zone_id; }
		if ( $period_id )    { $aq['period'] = $period_id; }
		if ( $transport_id ) { $aq['transport'] = $transport_id; }
		if ( $sort )         { $aq['sort'] = $sort; }
		echo ' · ' . esc_html( implode( ' · ', $label_bits ) );
		echo '<a class="lnk" href="' . esc_url( home_url( '/?lia_afises=' . lia_wpo_token() ) ) . '">Καθαρισμός φίλτρων</a>';
		echo '<a class="btn p sm" target="_blank" href="' . esc_url( add_query_arg( array_merge( $aq, array( 'pdf' => 1 ) ), home_url( '/' ) ) ) . '">PDF μόνο αυτών (' . count( $tours ) . ')</a>';
	}
	echo '</div>';

	echo '</div></header>';

	/* 15/09: ζήτησε ο ιδιοκτήτης 2 ξεχωριστές κατηγορίες — Αθήνα και Κιάτο, όχι ένα ενιαίο πλέγμα. */
	$groups = array( 'kiato' => array(), 'athina' => array(), 'thessaloniki' => array() );  // 15/09: Κιάτο πρώτο, μετά Αθήνα
	foreach ( $tours as $post ) {
		$slug = lia_wpo_city_slug( $post->ID );
		if ( isset( $groups[ $slug ] ) ) { $groups[ $slug ][] = $post; }
	}
	$labels = array( 'athina' => 'Αναχώρηση από Αθήνα', 'kiato' => 'Αναχώρηση από Κιάτο', 'thessaloniki' => 'Αναχώρηση από Θεσσαλονίκη' );

	echo '<div class="w">';
	/* 29/09/2026: ζήτησε ο ιδιοκτήτης — υλικό social media σε αυτή τη σελίδα (lia-social-kit.php). */
	do_action( 'lia_wpo_before_groups' );
	foreach ( $groups as $slug => $list ) {
		if ( ! $list ) { continue; }
		/* 17/11/2026: κλειστή μέχρι να πατηθεί· ανοιχτή μόνο όταν έχει επιλεγεί φίλτρο (τότε ψάχνεις συγκεκριμένα) */
		echo '<details class="sec"' . ( $any_filter ? ' open' : '' ) . '><summary>' . esc_html( $labels[ $slug ] )
		   . ' <span class="n">(' . count( $list ) . ')</span></summary>';
		echo '<div class="grid">';
		foreach ( $list as $post ) {
			$d = lia_wpo_data( $post->ID );
			$f = lia_wpo_files( $post->ID );
			echo '<div class="card">';
			if ( file_exists( $f['jpg'] ) ) {
				echo '<img loading="lazy" src="' . esc_url( lia_wpo_url( $f['jpg'], $f['jpg_url'] ) ) . '" alt="' . esc_attr( $d['title'] ) . '">';
			}
			echo '<div class="b"><div class="t">' . esc_html( $d['title'] ) . '</div>';
			echo '<div class="m">' . esc_html( $d['date'] ?: '—' );
			if ( $d['dur'] ) { echo ' · ' . esc_html( $d['dur'] ); }
			$zp = lia_wpo_zone_period( $post->ID );
			if ( $zp ) { echo '<br>' . esc_html( $zp ); }
			echo '<br>' . ( $d['wait'] ? 'Συμπληρώθηκε' : ( $d['price'] ? esc_html( number_format( $d['price'], 0, ',', '.' ) ) . '€' : '—' ) ) . '</div>';
			if ( file_exists( $f['pdf'] ) ) {
				echo '<div class="acts">'
				   . '<a class="pdf" target="_blank" href="' . esc_url( lia_wpo_url( $f['pdf'], $f['pdf_url'] ) ) . '">Εκτύπωση</a>'
				   . '<a class="jpg" target="_blank" href="' . esc_url( lia_wpo_url( $f['jpg'], $f['jpg_url'] ) ) . '">🖼 Αφίσα</a>';
				if ( ! empty( $f['jpg_4x5'] ) && file_exists( $f['jpg_4x5'] ) ) {
					echo '<a class="jpg" target="_blank" href="' . esc_url( lia_wpo_url( $f['jpg_4x5'], $f['jpg_4x5_url'] ) ) . '">📱 Post 4:5</a>';
				}
				if ( ! empty( $f['jpg_9x16'] ) && file_exists( $f['jpg_9x16'] ) ) {
					echo '<a class="jpg" target="_blank" href="' . esc_url( lia_wpo_url( $f['jpg_9x16'], $f['jpg_9x16_url'] ) ) . '">📱 Story 9:16</a>';
				}
				if ( ! empty( $f['reel'] ) && file_exists( $f['reel'] ) ) {
					echo '<a class="jpg" target="_blank" download href="' . esc_url( lia_wpo_url( $f['reel'], $f['reel_url'] ) ) . '">🎬 Reel 15&#8243;</a>';
				}
				echo '</div>';
			} else {
				/* 7/12/2026: σαφές μήνυμα — συμπληρωμένη δεν παίρνει αφίσα (κανόνας 19/11), οι υπόλοιπες βγαίνουν αυτόματα σε λίγα λεπτά */
				echo '<div class="none">' . ( $d['wait'] ? 'Συμπληρώθηκε — δεν φτιάχνεται αφίσα/reel' : 'Ετοιμάζεται — βγαίνει αυτόματα σε λίγα λεπτά' ) . '</div>';
			}
			echo '</div></div>';
		}
		echo '</div></details>';
	}
	echo '</div></body></html>';
	exit;
}, 0 );

/* ─────────────────────────── πίνακας ─────────────────────────── */

/* Δικό του μενού στην κορυφή — ο ιδιοκτήτης δεν το έβρισκε θαμμένο σε υπομενού.
   Μπαίνει ΚΑΙ ως υπομενού όπου υπάρχει γονέας, ώστε να είναι και στις δύο θέσεις. */
add_action( 'admin_menu', function () {
	add_menu_page( 'Αφίσες Βιτρίνας', '🖼 Αφίσες', 'manage_options', 'lia-window-poster', 'lia_wpo_render_admin', 'dashicons-format-image', 4 );
	foreach ( array( defined( 'LIA_CP_SLUG' ) ? LIA_CP_SLUG : null, 'lia-hub' ) as $parent ) {
		if ( $parent ) {
			add_submenu_page( $parent, 'Αφίσες Βιτρίνας', '🖼 Αφίσες Βιτρίνας', 'manage_options', 'lia-window-poster', 'lia_wpo_render_admin' );
		}
	}
}, 20 );

function lia_wpo_render_admin() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$paths = lia_wpo_paths();
	echo '<div class="wrap"><h1>🖼 Αφίσες Βιτρίνας</h1>';
	echo '<p>Μία αφίσα A4 για κάθε <b>δημοσιευμένη</b> εκδρομή με <b>αναχώρηση από Κιάτο ή Αθήνα</b>. Χτίζεται μόνη της σε κάθε αποθήκευση της εκδρομής.</p>';

	$pub = lia_wpo_public_url();
	echo '<div class="notice notice-info" style="padding:14px 16px"><p style="margin:0 0 8px"><b>📱 Δες τις χωρίς σύνδεση</b> — άνοιξέ το στο κινητό ή στείλ\' το στο τυπογραφείο. Η διεύθυνση είναι κρυφή και δεν μπαίνει στη Google:</p>'
	   . '<p style="margin:0"><input type="text" readonly onclick="this.select()" value="' . esc_attr( $pub ) . '" style="width:100%;max-width:640px;font-family:monospace;padding:7px 9px"> '
	   . '<a class="button button-primary" target="_blank" href="' . esc_url( $pub ) . '">Άνοιγμα</a></p></div>';
	/* 29/09/2026: ζήτησε ο ιδιοκτήτης — το υλικό social media ΚΑΙ στον πίνακα ελέγχου (lia-social-kit.php). */
	do_action( 'lia_wpo_before_groups' );

	if ( isset( $_GET['wpo_msg'] ) ) {
		echo '<div class="notice notice-success"><p>' . esc_html( wp_unslash( $_GET['wpo_msg'] ) ) . '</p></div>';
	}
	if ( isset( $_GET['wpo_err'] ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( wp_unslash( $_GET['wpo_err'] ) ) . '</p></div>';
	}

	echo '<div style="display:flex;gap:10px;align-items:center;margin:16px 0;flex-wrap:wrap">';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'lia_wpo_all' );
	echo '<input type="hidden" name="action" value="lia_wpo_all">';
	echo '<button class="button button-primary">Ξαναχτίσε όλες</button></form>';

	$sheet = $paths['dir'] . '/oles-oi-afises.pdf';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'lia_wpo_sheet' );
	echo '<input type="hidden" name="action" value="lia_wpo_sheet">';
	echo '<button class="button">🖨 Τύπωσε όλες σε ένα PDF</button></form>';
	if ( file_exists( $sheet ) ) {
		echo '<a class="button button-secondary" target="_blank" href="' . esc_url( lia_wpo_url( $sheet, $paths['url'] . '/oles-oi-afises.pdf' ) ) . '">Άνοιγμα (' . esc_html( size_format( filesize( $sheet ) ) ) . ')</a>';
	}
	echo '</div>';

	/* ── ρυθμίσεις εμφάνισης ── */
	$o = array();
	foreach ( array_keys( lia_wpo_defaults() ) as $k ) { $o[ $k ] = lia_wpo_opt( $k ); }
	echo '<h2 style="margin-top:26px">Εμφάνιση</h2>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'lia_wpo_settings' );
	echo '<input type="hidden" name="action" value="lia_wpo_settings">';
	echo '<table class="form-table" role="presentation"><tbody>';

	echo '<tr><th scope="row"><label for="lia_wpo_phone">Τηλέφωνο</label></th><td>'
	   . '<input type="text" id="lia_wpo_phone" name="phone" value="' . esc_attr( $o['phone'] ) . '" class="regular-text">'
	   . ' <span class="description">Όπως θα τυπωθεί στις αφίσες ΚΑΙ στον κατάλογο.</span></td></tr>';

	echo '<tr><th scope="row">Λογότυπο</th><td>'
	   . '<label style="margin-right:18px"><input type="radio" name="logo" value="reverse"' . checked( $o['logo'], 'reverse', false ) . '> Αντίστροφο — άσπρο «TRAVEL» <span style="color:#777">(διαβάζεται από τον δρόμο)</span></label>'
	   . '<label><input type="radio" name="logo" value="colour"' . checked( $o['logo'], 'colour', false ) . '> Κανονικά χρώματα μάρκας</label>'
	   . '</td></tr>';

	echo '<tr><th scope="row">Θέση λογοτύπου</th><td>'
	   . '<label style="margin-right:18px"><input type="radio" name="logo_align" value="center"' . checked( $o['logo_align'], 'center', false ) . '> Κέντρο</label>'
	   . '<label><input type="radio" name="logo_align" value="left"' . checked( $o['logo_align'], 'left', false ) . '> Αριστερά</label>'
	   . '</td></tr>';

	$rows = array(
		'title_pct' => array( 'Μέγεθος τίτλου', '0 = αυτόματο (κάθε τίτλος όσο μεγάλος χωράει). Σταθερό μέγεθος = όλες οι αφίσες ίδιες.', 0, 14 ),
		'price_pct' => array( 'Μέγεθος τιμής', 'Το νούμερο στην κίτρινη πινακίδα.', 5, 16 ),
		'date_pct'  => array( 'Μέγεθος ημερομηνίας', '', 2.5, 7 ),
		'logo_pct'  => array( 'Πλάτος λογοτύπου', 'Ποσοστό του πλάτους της αφίσας.', 12, 45 ),
		'scrim'     => array( 'Ένταση σκίασης', '100 = κανονική. Πιο ψηλά = πιο σκούρο φόντο, πιο ευανάγνωστα γράμματα.', 50, 150 ),
	);
	foreach ( $rows as $k => $r ) {
		echo '<tr><th scope="row"><label for="lia_wpo_' . esc_attr( $k ) . '">' . esc_html( $r[0] ) . '</label></th><td>'
		   . '<input type="number" step="0.05" min="' . esc_attr( $r[2] ) . '" max="' . esc_attr( $r[3] ) . '" id="lia_wpo_' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( $o[ $k ] ) . '" class="small-text">'
		   . ( $r[1] ? ' <span class="description">' . esc_html( $r[1] ) . '</span>' : '' )
		   . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<p><button class="button button-primary">Αποθήκευση και ξαναχτίσιμο όλων</button></p></form>';

	$tours = lia_wpo_tours();
	echo '<h2 style="margin-top:26px">Οι αφίσες</h2>';
	echo '<table class="widefat striped"><thead><tr><th>Εκδρομή</th><th>Αναχώρηση</th><th>Διάρκεια</th><th>Τιμή</th><th>Φωτογραφία</th><th>Αφίσα</th><th></th></tr></thead><tbody>';
	foreach ( $tours as $p ) {
		$d = lia_wpo_data( $p->ID );
		$f = lia_wpo_files( $p->ID );
		echo '<tr>';
		echo '<td><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">' . esc_html( $d['title'] ) . '</a><br><span style="color:#777">#' . (int) $p->ID . '</span></td>';
		echo '<td>' . esc_html( $d['date'] ?: '—' ) . '</td>';
		echo '<td>' . esc_html( $d['dur'] ?: '—' ) . '</td>';
		echo '<td>' . ( $d['wait'] ? 'Συμπληρώθηκε' : ( $d['price'] ? number_format( $d['price'], 0, ',', '.' ) . '€' : '—' ) ) . '</td>';

		/* φωτογραφία: ποια χρησιμοποιείται και πώς την αλλάζεις */
		$pid   = lia_wpo_photo_id( $p->ID );
		$own   = (int) get_post_meta( $p->ID, '_lia_wpo_photo', true );
		$thumb = $pid ? wp_get_attachment_image_url( $pid, 'thumbnail' ) : '';
		echo '<td style="min-width:170px">';
		if ( $thumb ) { echo '<img src="' . esc_url( $thumb ) . '" style="width:64px;height:48px;object-fit:cover;border-radius:4px;vertical-align:middle"> '; }
		echo '<span style="color:#777;font-size:12px">' . ( $own ? 'δική σου επιλογή' : 'κεντρική εικόνα' ) . '</span><br>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:5px">';
		wp_nonce_field( 'lia_wpo_photo_' . $p->ID );
		echo '<input type="hidden" name="action" value="lia_wpo_photo"><input type="hidden" name="id" value="' . (int) $p->ID . '">';
		echo '<input type="number" name="att" value="' . esc_attr( $own ?: '' ) . '" placeholder="ID εικόνας" style="width:100px" title="Άνοιξε τη Βιβλιοθήκη Πολυμέσων, διάλεξε εικόνα και αντίγραψε τον αριθμό της">';
		echo ' <button class="button button-small">Αλλαγή</button>';
		if ( $own ) { echo ' <button class="button button-small" name="clear" value="1" title="Επιστροφή στην κεντρική εικόνα">✕</button>'; }
		echo '</form>';
		echo '<a href="' . esc_url( admin_url( 'upload.php' ) ) . '" target="_blank" style="font-size:12px">Βιβλιοθήκη →</a>';
		echo '</td>';
		if ( file_exists( $f['pdf'] ) ) {
			echo '<td><a href="' . esc_url( lia_wpo_url( $f['pdf'], $f['pdf_url'] ) ) . '" target="_blank">PDF</a> · '
			   . '<a href="' . esc_url( lia_wpo_url( $f['jpg'], $f['jpg_url'] ) ) . '" target="_blank">JPG</a><br>'
			   . '<span style="color:#777">' . esc_html( size_format( filesize( $f['pdf'] ) ) ) . ' · ' . esc_html( date_i18n( 'd/m H:i', filemtime( $f['pdf'] ) ) ) . '</span></td>';
		} else {
			echo '<td style="color:#a00">—</td>';
		}
		echo '<td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'lia_wpo_one_' . $p->ID );
		echo '<input type="hidden" name="action" value="lia_wpo_one"><input type="hidden" name="id" value="' . (int) $p->ID . '">';
		echo '<button class="button button-small">Φτιάξ&#039; το</button></form></td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '<p style="color:#777;margin-top:14px">Φάκελος: <code>' . esc_html( str_replace( ABSPATH, '', $paths['dir'] ) ) . '</code></p>';
	echo '</div>';
}

add_action( 'admin_post_lia_wpo_all', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'no' ); }
	check_admin_referer( 'lia_wpo_all' );
	$r = lia_wpo_build_all( true );
	wp_safe_redirect( add_query_arg( array( 'page' => 'lia-window-poster', 'wpo_msg' => sprintf( 'Έτοιμες %d, απέτυχαν %d.', count( $r['ok'] ), count( $r['err'] ) ) ), admin_url( 'admin.php' ) ) );
	exit;
} );

/* ── Η αφίσα ΜΕΣΑ στην καρτέλα της εκδρομής, εκεί που δουλεύει ο ιδιοκτήτης ── */

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'lia_wpo_box', '🖼 Αφίσα βιτρίνας', 'lia_wpo_metabox', 'st_tours', 'side', 'high' );
} );

function lia_wpo_metabox( $post ) {
	if ( ! lia_wpo_is_eligible( $post->ID ) ) {
		echo '<p style="color:#777;margin:0">Η αφίσα βγαίνει μόνο για <b>δημοσιευμένες</b> εκδρομές με <b>Αναχώρηση από: Κιάτο</b>.</p>';
		if ( get_post_status( $post->ID ) === 'publish' ) {
			echo '<p style="margin:8px 0 0;color:#777">Αυτή η εκδρομή δεν έχει τον όρο «Κιάτο».</p>';
		}
		return;
	}
	$f = lia_wpo_files( $post->ID );
	if ( file_exists( $f['jpg'] ) ) {
		echo '<a href="' . esc_url( lia_wpo_url( $f['jpg'], $f['jpg_url'] ) ) . '" target="_blank">'
		   . '<img src="' . esc_url( lia_wpo_url( $f['jpg'], $f['jpg_url'] ) ) . '" style="width:100%;height:auto;border:1px solid #dcdcde;border-radius:4px"></a>';
		echo '<p style="margin:10px 0 6px">'
		   . '<a class="button button-primary" target="_blank" href="' . esc_url( lia_wpo_url( $f['pdf'], $f['pdf_url'] ) ) . '">📄 PDF για εκτύπωση</a> '
		   . '<a class="button" target="_blank" href="' . esc_url( lia_wpo_url( $f['jpg'], $f['jpg_url'] ) ) . '">🖼 JPG για social</a></p>';
		echo '<p style="color:#777;margin:0">Φτιάχτηκε ' . esc_html( date_i18n( 'd/m/Y H:i', filemtime( $f['pdf'] ) ) ) . '. Ξαναχτίζεται μόνη της σε κάθε αποθήκευση.</p>';
	} else {
		echo '<p style="margin:0 0 8px">Δεν έχει φτιαχτεί ακόμη — θα βγει μόνη της μέσα σε 20 δευτερόλεπτα από την επόμενη αποθήκευση.</p>';
	}
	echo '<p style="margin:10px 0 0"><a href="' . esc_url( admin_url( 'admin.php?page=lia-window-poster' ) ) . '">Όλες οι αφίσες →</a></p>';
}

add_action( 'admin_post_lia_wpo_settings', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'no' ); }
	check_admin_referer( 'lia_wpo_settings' );
	$d = lia_wpo_defaults();
	$new = array();
	foreach ( $d as $k => $def ) {
		if ( ! isset( $_POST[ $k ] ) ) { $new[ $k ] = $def; continue; }
		$v = wp_unslash( $_POST[ $k ] );
		if ( $k === 'phone' )           { $v = sanitize_text_field( $v ); $new[ $k ] = $v !== '' ? $v : $def; }
		elseif ( $k === 'logo' )        { $new[ $k ] = in_array( $v, array( 'reverse', 'colour' ), true ) ? $v : 'reverse'; }
		elseif ( $k === 'logo_align' )  { $new[ $k ] = in_array( $v, array( 'center', 'left' ), true ) ? $v : 'center'; }
		else                            { $new[ $k ] = is_numeric( $v ) ? (float) $v : $def; }
	}
	update_option( 'lia_wpo_settings', $new, false );
	$r = lia_wpo_build_all( false );
	lia_wpo_build_sheet();
	wp_safe_redirect( add_query_arg( array( 'page' => 'lia-window-poster', 'wpo_msg' => sprintf( 'Οι ρυθμίσεις αποθηκεύτηκαν και ξαναχτίστηκαν %d αφίσες.', count( $r['ok'] ) ) ), admin_url( 'admin.php' ) ) );
	exit;
} );

add_action( 'admin_post_lia_wpo_photo', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'no' ); }
	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	check_admin_referer( 'lia_wpo_photo_' . $id );
	$args = array( 'page' => 'lia-window-poster' );
	if ( ! empty( $_POST['clear'] ) ) {
		delete_post_meta( $id, '_lia_wpo_photo' );
		$args['wpo_msg'] = 'Επιστροφή στην κεντρική εικόνα.';
	} else {
		$att = isset( $_POST['att'] ) ? (int) $_POST['att'] : 0;
		if ( $att && wp_attachment_is_image( $att ) ) {
			update_post_meta( $id, '_lia_wpo_photo', $att );
			$args['wpo_msg'] = 'Η φωτογραφία άλλαξε.';
		} else {
			$args['wpo_err'] = 'Το ' . $att . ' δεν είναι εικόνα της Βιβλιοθήκης.';
		}
	}
	if ( empty( $args['wpo_err'] ) ) {
		$r = lia_wpo_build( $id );
		if ( is_wp_error( $r ) ) { $args['wpo_err'] = $r->get_error_message(); }
	}
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
} );

add_action( 'admin_post_lia_wpo_sheet', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'no' ); }
	check_admin_referer( 'lia_wpo_sheet' );
	$r = lia_wpo_build_sheet();
	$args = array( 'page' => 'lia-window-poster' );
	if ( is_wp_error( $r ) ) { $args['wpo_err'] = $r->get_error_message(); }
	else { $args['wpo_msg'] = sprintf( 'Το συγκεντρωτικό PDF έγινε — %d σελίδες.', $r['pages'] ); }
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
} );

add_action( 'admin_post_lia_wpo_one', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'no' ); }
	$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	check_admin_referer( 'lia_wpo_one_' . $id );
	$r = lia_wpo_build( $id );
	$args = array( 'page' => 'lia-window-poster' );
	if ( is_wp_error( $r ) ) { $args['wpo_err'] = $r->get_error_message(); }
	else { $args['wpo_msg'] = 'Η αφίσα έγινε.'; }
	wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
	exit;
} );