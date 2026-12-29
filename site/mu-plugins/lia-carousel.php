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

add_action( 'lia_wpo_before_groups', function () {
	if ( is_admin() ) { return; }
	$ok = lia_car_valid(); if ( ! $ok ) { return; }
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
</style>
<script>
(function(){
var C=<?php echo wp_json_encode( $ok, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP ); ?>,B=<?php echo wp_json_encode( $base, JSON_UNESCAPED_SLASHES ); ?>;
function url(id,k,n){return B+id+'/'+id+'-'+k+'-'+n+'.jpg?v='+C[id].v;}
function go(){
 var box=document.createElement('div');box.id='lcar';box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');box.setAttribute('aria-label','Καρουζέλ');
 box.innerHTML='<div class="h"><b></b><button class="x" type="button" aria-label="Κλείσιμο">&times;</button></div><div class="tb"><button type="button" data-k="car">Facebook / Instagram</button><button type="button" data-k="tt">TikTok</button></div><div class="w"><button class="n p" type="button" aria-label="Προηγούμενη">&#8249;</button><div class="r"></div><button class="n f" type="button" aria-label="Επόμενη">&#8250;</button></div><div class="k" aria-live="polite"></div><div class="a"><a class="one" download>Λήψη εικόνας</a><a class="all" download>Λήψη όλων (zip)</a></div>';
 document.body.appendChild(box);
<?php if ( function_exists( 'lia_rl_all' ) && ! lia_rl_all() ) { /* 29/12/2026: χωρίς reels εκδρομών το φίλτρο «Reel» δεν έχει νόημα */ ?> [].forEach.call(document.querySelectorAll('select[name="reel"]'),function(s){var l=s.closest('label');if(l)l.style.display='none';});
<?php } ?> var q=function(s){return box.querySelector(s);},R=q('.r'),id=0,k='car',i=0,back=null;
 function info(){q('.k').textContent=(i+1)+' από 5'+(i?' · '+C[id].s[i]:' · Εξώφυλλο');var o=q('.one');o.href=url(id,k,i+1);o.setAttribute('download','lias-travel-'+id+'-'+k+'-'+(i+1)+'.jpg');q('.p').style.visibility=i?'visible':'hidden';q('.f').style.visibility=i<4?'visible':'hidden';}
 function to(n,s){i=Math.max(0,Math.min(4,n));R.scrollTo({left:i*R.clientWidth,behavior:s?'smooth':'auto'});info();}
 function draw(){R.innerHTML='';for(var n=1;n<6;n++){var d=document.createElement('div'),m=document.createElement('img');m.src=url(id,k,n);m.alt=n>1?C[id].s[n-1]:'Εξώφυλλο';d.appendChild(m);R.appendChild(d);}
  [].forEach.call(box.querySelectorAll('.tb button'),function(b){b.classList.toggle('on',b.dataset.k===k);b.setAttribute('aria-pressed',b.dataset.k===k);});
  var z=q('.all');z.href=B+id+'/'+id+'-karouzel.zip?v='+C[id].v;z.setAttribute('download','lias-travel-'+id+'-karouzel.zip');to(0);}
 function shut(){box.classList.remove('on');document.body.classList.remove('lcar-l');R.innerHTML='';if(back)back.focus();}
 var tm;R.addEventListener('scroll',function(){clearTimeout(tm);tm=setTimeout(function(){var n=Math.round(R.scrollLeft/(R.clientWidth||1));if(n!==i){i=n;info();}},90);});
 box.addEventListener('click',function(e){var t=e.target;if(t.classList.contains('x'))shut();else if(t.classList.contains('p'))to(i-1,1);else if(t.classList.contains('f'))to(i+1,1);else if(t.dataset.k){k=t.dataset.k;draw();}});
 document.addEventListener('keydown',function(e){if(!box.classList.contains('on'))return;if(e.key==='Escape')shut();if(e.key==='ArrowLeft')to(i-1,1);if(e.key==='ArrowRight')to(i+1,1);});
 window.addEventListener('resize',function(){if(box.classList.contains('on'))to(i);});
 [].forEach.call(document.querySelectorAll('.card[data-id]'),function(c){
  var d=c.dataset.id,A=c.querySelector('.acts');if(!C[d]||!A)return;
  var b=document.createElement('a');b.href=url(d,'car',1);b.className='jpg lcar-b';b.textContent='Καρουζέλ';b.setAttribute('role','button');
  var post=null;[].forEach.call(A.querySelectorAll('a.jpg'),function(a){if(/-afisa-4x5\.jpg/.test(a.href))post=a;if(/-afisa-9x16\.jpg/.test(a.href))a.href=url(d,'tt',1);});
  if(post)A.replaceChild(b,post);else A.appendChild(b);
 });
 /* στο window, πριν από την προβολή αφισών, ώστε το «Καρουζέλ» να ανοίγει τις 5 εικόνες */
 window.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.lcar-b');if(!b)return;e.preventDefault();e.stopImmediatePropagation();var c=b.closest('.card'),t=c.querySelector('.t');id=c.dataset.id;k='car';back=b;q('.h b').textContent=t?t.textContent.trim():'';box.classList.add('on');document.body.classList.add('lcar-l');draw();q('.x').focus();},true);
}
document.readyState!=='loading'?go():document.addEventListener('DOMContentLoaded',go);
})();
</script>
	<?php
}, 45 );
