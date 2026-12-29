/* Lia's Travel — reels εκδρομών (από Αθήνα) + υπηρεσιών, στο GitHub Actions.
// 6/12/2026: render για Αίγυπτο, Αζερμπαϊτζάν και όσους προορισμούς απέκτησαν πλάνα.
   node reels.js --shard=k/n   (δεδομένα: feed.json από liastravel.com, προηγούμενο manifest: prev.json)
   Κανόνες Tony: μόνο ελληνικά · μόνο αληθινό βίντεο · 4 ΔΙΑΦΟΡΕΤΙΚΑ πλάνα (ποτέ το ίδιο δύο φορές) · όχι κοντινά πρόσωπα/φαγητά
   (φίλτρο στο site) · λογότυπο/κείμενα στη ζώνη ασφαλείας · κλείσιμο με το λογότυπο που σχεδιάζεται · χωρίς μουσική (v9). */
const fs = require('fs'), path = require('path');
const R = require('./render'), V = require('./video');
const STYLE = 'v9';
/* 17/12/2026 (Tony: «βγάλε τα παλιά, βάλε αυτά»): εκδρομές → reel 20″ με πλάνα ανά τόπο (cityreel.js + cityplan.json). Αν δεν βγει, μένει το 15″. */
const CITY = fs.existsSync('cityplan.json') ? JSON.parse(fs.readFileSync('cityplan.json', 'utf8')) : {};
const CR = require('./cityreel');
const arg = k => (process.argv.find(a => a.startsWith('--' + k + '=')) || '').split('=')[1];
const [SK, SN] = (arg('shard') || '0/1').split('/').map(Number);
const feed = JSON.parse(fs.readFileSync('feed.json', 'utf8'));
const prev = fs.existsSync('prev.json') ? JSON.parse(fs.readFileSync('prev.json', 'utf8')) : {};
const done = {};
/* 29/11/2026: οπτικός έλεγχος όλων των πλάνων (reviewed.json): bad = αεροπλάνα, δρόμοι, άνθρωποι κοντά, λάθος τόπος κ.λπ. */
const REV = fs.existsSync(path.join(__dirname, 'reviewed.json')) ? JSON.parse(fs.readFileSync(path.join(__dirname, 'reviewed.json'), 'utf8')) : { bad: [], good: [] };
const BAD = new Set(REV.bad), GOOD = new Set(REV.good);
const cid = u => (String(u).match(/video-files\/(\d+)/) || [])[1] || u;
const norm = s => String(s).toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
const STOP = new Set(['χριστουγεννα', 'πρωτοχρονια', 'θεοφανεια', 'γιορτες', 'πασχα', 'πασχαλινο', 'πασχαλινη', 'πανοραμα', 'ταξιδι', 'εκδρομη', 'μεγαλο', 'μεγαλη', 'μεγαλος', 'αυθεντικη', 'αυθεντικο', 'αυτοκρατορικη', 'αυτοκρατορικο', 'αυτοκρατορικες', 'παραμυθενια', 'μαγικη', 'μαγικο', 'μαγευτικο', 'εορταστικη', 'εορταστικο', 'εορταστικος', 'διαμονη', 'πτησεις', 'πληρες', 'πληρης', 'γυρος', 'αγορες', 'χριστουγεννιατικες', 'στολισμενο', 'ρομαντικη', 'εμπειρια', 'καρδια', 'ιστορικη', 'ιστορικο', 'πολιτιστικο', 'εξωτικο', 'ονειρο', 'ταξιδια', 'airways', 'aegean', 'express', 'turkish', 'premium', 'family', 'deluxe', 'εβδομαδιαιες', 'αναχωρησεις', 'μαρτιου', 'παρεα', 'μαζι', 'ολοημερη', 'επισκεψη', 'προαιρετικη', 'εκδρομες', 'χωρων', 'πολεις', 'πολη', 'βορεια', 'νοτια', 'δυτικη', 'ανατολικη', 'κεντρικη']);
/* μόνο κύρια ονόματα (κεφαλαίο πρώτο γράμμα), ολόκληρη λέξη — π.χ. «Κόστα» ντελ Σολ ≠ «Κόστα» Ρίκα δεν συγχέονται με «Κόστα Ρίκα» χάρη στο ζεύγος λέξεων */
const MORE_STOP = ['ξεχωριστη', 'διεξοδικο', 'οδοιπορικο', 'μεσαιωνικη', 'ανακαλυπτοντας', 'εξερευνηση', 'εξερευνωντας', 'χαλαρωση', 'ζηστε', 'αποκοσμο', 'αινιγματικη', 'γοητευτικη', 'αριστοκρατικη', 'θρυλικη', 'κοσμοπολιτικη', 'ανθισμενες', 'σαφαρι', 'κρουαζιερα', 'grand', 'finale', 'exploring', 'ελληνικο', 'θαυμα', 'μυστικα', 'αλπικο', 'τρενο', 'ακτη', 'λιμνες', 'καστρα', 'νησια', 'παρκο', 'βασιλεια', 'εκτεταμενη', 'ιουλιανες', 'αλπεις', 'παραμονη', 'καρναβαλι', 'φεστιβαλ', 'αποκριες', 'αρχαιολογικο', 'ολα', 'highlights', 'all', 'time', 'classic', 'inclusive', 'fly', 'safari', 'sky', 'lux', 'spa', 'κοστα', 'γαλλικη', 'αγιος', 'αγια', 'σαντα', 'νεας', 'κατω', 'ανω', 'μεγαλη', 'μικρη', 'παλια', 'λευκα', 'χρυσο', 'χρυσος', 'τριγωνο'];
MORE_STOP.forEach(w => STOP.add(w));
const words = t => String(t).replace(/[–—\-,.:;()«»"“”'!…|&]/g, ' ').split(/\s+/).filter(w => /^[A-ZΑ-ΩΆ-Ώ]/.test(w)).map(norm).filter(w => w.length >= 4 && !STOP.has(w));
let LIB = null;
function lib() {   /* καλά (ελεγμένα) πλάνα ανά λέξη-προορισμό, από όλες τις εκδρομές */
  if (LIB) return LIB; LIB = {};
  for (const t of feed.tours) for (const w of new Set(words(t.title))) for (const u of t.clips || []) if (GOOD.has(cid(u))) (LIB[w] = LIB[w] || new Set()).add(u);
  return LIB;
}
function tourClips(t) {
  /* v9 feed: πλάνα της εποχής/περιόδου της εκδρομής (Χριστούγεννα, χειμώνας, άνοιξη…), drone/4K πρώτα */
  if ((t.clips9 || []).length >= 3) return t.clips9.filter(u => !BAD.has(cid(u)));
  const own = (t.clips || []).filter(u => !BAD.has(cid(u)));
  const good = own.filter(u => GOOD.has(cid(u)));
  if (good.length >= 4) return good;
  /* συμπλήρωση με ελεγμένα πλάνα του ίδιου προορισμού από άλλες εκδρομές */
  const L = lib(), score = new Map();
  words(t.title).forEach((w, i) => { for (const u of L[w] || []) if (!good.includes(u)) score.set(u, (score.get(u) || 0) + 10 - Math.min(i, 9)); });
  const extra = [...score.entries()].filter(e => e[1] >= 8).sort((a, b) => b[1] - a[1]).map(e => e[0]);
  const out = [...good, ...extra].slice(0, 6);
  return out.length >= 3 ? out : [];   /* χωρίς 3 σωστά πλάνα → καλύτερα χωρίς reel παρά με λάθος πλάνα */
}
/* v9 (6/12/2026 Tony): στυλ Manessis / iYouth — ΜΟΝΟ μία σύντομη λευκή γραμμή κειμένου ανά πλάνο, χωρίς κουτιά/τίτλους/κάρτες,
   χωρίς λογότυπο κατά τη διάρκεια (λογότυπο μόνο στο κλείσιμο), χωρίς μουσική. */
const MON = ['Ιανουάριο', 'Φεβρουάριο', 'Μάρτιο', 'Απρίλιο', 'Μάιο', 'Ιούνιο', 'Ιούλιο', 'Αύγουστο', 'Σεπτέμβριο', 'Οκτώβριο', 'Νοέμβριο', 'Δεκέμβριο'];
/* ο κανόνας τίτλου όπως ανέβηκε στις 6/12 — μόνο για να ξαναφτιαχτούν ΜΟΝΟ τα reels που αλλάζει ο τίτλος τους */
function shortTitleV9(t) {
  let s = String(t).split(/\s*[–—]\s*|\s*-\s+|\s*\(|\s*:\s*|,\s+|\s+με\s+|\s+&\s+|\s+\|\s+/)[0].trim();
  if (s.split(/\s+/).length > 7) s = s.split(/\s+/).slice(0, 7).join(' ');
  return s;
}
/* 6/12/2026 Tony: ποτέ κομμένος τίτλος — χωρίς όριο λέξεων (το κείμενο μικραίνει/αναδιπλώνεται) */
function shortTitle(t) {
  let s = String(t).split(/\s*[–—]\s*|\s*-\s+|\s*\(|\s*:\s*|,\s+|\s+με\s+|\s+&\s+|\s+\|\s+/)[0].trim();
  /* 6/12/2026: όχι σκέτο «Χριστούγεννα» — αν μένει μία λέξη, κρατάμε τον τίτλο ως την επόμενη παύλα/κόμμα (π.χ. «Χριστούγεννα & Σκι στο Κοπαόνικ στη Σερβία») */
  if (s.split(/\s+/).length < 2) s = String(t).split(/\s*[–—]\s*|\s*-\s+|\s*\(|\s*:\s*|,\s+|\s+\|\s+/)[0].trim();
  return s;
}
const MS = ['Ιαν', 'Φεβ', 'Μαρ', 'Απρ', 'Μάι', 'Ιουν', 'Ιουλ', 'Αυγ', 'Σεπ', 'Οκτ', 'Νοε', 'Δεκ'];
/* 6/12/2026 Tony: «όπως ανεβάζει ο Μανέσσης» → «Αναχωρήσεις: Νοε – Ιαν» (με τη σειρά των ημερομηνιών, όχι των μηνών του έτους) */
function monthsLine(dates) {
  const ms = []; for (const d of [...(dates || [])].sort()) { const m = +String(d).slice(5, 7) - 1; if (m >= 0 && !ms.includes(m)) ms.push(m); }
  if (!ms.length) return '';
  return (ms.length === 1 ? 'Αναχώρηση: ' + MS[ms[0]] : 'Αναχωρήσεις: ' + MS[ms[0]] + ' – ' + MS[ms[ms.length - 1]]);
}
function textFrame(text, f, big) {   /* 6/12 Tony: μικρότερο και πιο ψηλά, όπως στα reels των γραφείων — μακριά από τα κουμπιά
     των εφαρμογών (δεξιά like/σχόλια/κοινοποίηση, κάτω λεζάντα, πάνω-πάνω το όνομα λογαριασμού). Ποτέ κομμένο κείμενο. */
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d');
  const parts = Array.isArray(text) ? text.filter(Boolean) : [text];
  const MW = 760;   /* x 160–920: εκτός της δεξιάς στήλης με τα εικονίδια */
  let s = big ? 62 : 52, L;
  for (; s >= 34; s -= 2) { ctx.font = `${s}px LB`; L = parts.flatMap(p => R.wrap(ctx, p, MW)); if (L.length <= Math.max(2, parts.length)) break; }
  if (L.length > 3) { s = 34; ctx.font = `${s}px LB`; L = parts.flatMap(p => R.wrap(ctx, p, MW)); }
  ctx.font = `${s}px LB`; ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
  const lh = s * 1.2, y0 = 400;   /* πρώτη γραμμή στο y≈400, κάτω από τη ζώνη του ονόματος λογαριασμού (≈0–290) */
  ctx.shadowColor = 'rgba(0,0,0,.75)'; ctx.shadowBlur = 22; ctx.shadowOffsetY = 3;
  L.forEach((l, i) => ctx.fillText(l, R.CX, y0 + i * lh));
  ctx.shadowBlur = 5; L.forEach((l, i) => ctx.fillText(l, R.CX, y0 + i * lh));
  return R.save(c, f);
}
function tourLines(t) {   /* μορφή Manessis: τίτλος · Αναχωρήσεις · Διάρκεια · Τελική τιμή (ποτέ «από») */
  const raw = String(t.dur || ''), nums = (raw.match(/\d+/g) || []);
  const dur = /μονοήμερ/iu.test(raw) ? 'Διάρκεια: 1 ημέρα' : nums.length ? 'Διάρκεια: ' + nums.join(', ') + ' ημέρες' : '';
  const price = (t.kind === 'Αεροπορικώς' ? 'Τελική τιμή με φόρους ' : 'Τελική τιμή ') + R.money(t.price);
  return [shortTitle(t.title), monthsLine(t.dates), dur, price].filter(Boolean);
}
function svcLines(s) {
  const b = s.bullets || [];
  return [s.title, s.sub, b.slice(0, 2), b.length > 2 ? b.slice(2, 4) : 'Lia\'s Travel · Κιάτο'];
}
async function baseGrad(f) {   /* μόνο απαλή σκίαση πίσω από το κείμενο (πάνω) για να διαβάζεται το κείμενο — χωρίς λογότυπο */
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d');
  const g = ctx.createLinearGradient(0, 200, 0, 700); g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(.45, 'rgba(0,0,0,.25)'); g.addColorStop(1, 'rgba(0,0,0,0)');
  ctx.fillStyle = g; ctx.fillRect(0, 200, R.W, 500); return R.save(c, f);
}
/* 6/12/2026 Tony: «όχι κουνημένο βίντεο, μόνο από επαγγελματική κάμερα ή drone» → κάθε πλάνο μετριέται (tools/shake.py)
   και απορρίπτεται αν τρέμει (χειροκίνητο κινητό) ή αν είναι κάτω από 1080×1920 (θολό). */
const SHAKE_MAX = 0.35, SHK = {};
function steady(f) {
  if (SHK[f] !== undefined) return SHK[f];
  let ok = false;
  try {
    const [w, h] = require('child_process').execFileSync('ffprobe', ['-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height', '-of', 'csv=p=0', f]).toString().trim().split(',').map(Number);
    const s = parseFloat(require('child_process').execFileSync('python3', [path.join(__dirname, 'tools', 'shake.py'), f, '4']).toString());
    ok = w >= 1080 && h >= 1920 && s <= SHAKE_MAX; if (!ok) console.log(`REJECT ${path.basename(f)} ${w}x${h} shake=${s}`);
  } catch (e) { ok = true; console.log('SHAKE-CHECK-ERR ' + path.basename(f)); }   /* αν δεν τρέξει ο έλεγχος, δεν μένει το reel χωρίς πλάνα */
  return (SHK[f] = ok);
}
async function clipsOf(urls) {
  const bg = [];
  for (const u of urls || []) { if (bg.length >= 4) break; const f = await R.dl(u); if (f && !bg.some(b => b.file === f) && steady(f)) bg.push({ file: f }); }
  return bg.length >= 3 ? bg : null;
}
(async () => {
  const tmp = path.join(R.CACHE, 'tmp'); fs.mkdirSync(tmp, { recursive: true });
  await R.loadLogo(); const baseF = await baseGrad(path.join(tmp, 'base.png')), OUTV = await require('./outro')();
  /* Υπηρεσίες: πλάνα από προορισμούς που ταιριάζουν στο θέμα (services.json → theme), μόνο ελεγμένα, 4 διαφορετικοί προορισμοί */
  const seenQ = new Set();
  /* χειροκίνητα διαλεγμένα πλάνα ανά υπηρεσία (services.json → clipIds), από τα ελεγμένα */
  const URL = {}; for (const t of feed.tours) for (const u of t.clips || []) URL[cid(u)] = u;
  const byIds = a => a.map(x => URL[x]).filter(Boolean);
  const pickMix = (s, i) => {
    const re = new RegExp(s.theme || '.', 'i'), out = [], heads = new Set();
    const cand = feed.tours.filter(t => re.test(t.title)), rest = feed.tours.filter(t => !re.test(t.title));
    for (const pool of [cand, rest]) {
      for (let n = 0, k = (i * 7) % Math.max(1, pool.length); n < pool.length && out.length < 6; n++, k = (k + 5) % pool.length) {
        const t = pool[k], head = words(t.title)[0]; if (!head || heads.has(head)) continue;
        const u = (t.clips || []).find(u => GOOD.has(cid(u)) && !seenQ.has(cid(u))); if (!u) continue;
        heads.add(head); seenQ.add(cid(u)); out.push(u);
      }
      if (out.length >= 4) break;
    }
    return out;
  };
  const SVCS = JSON.parse(fs.readFileSync(path.join(__dirname, 'services.json'), 'utf8')).map((s, i) => ({ ...s, clips: s.own ? ((feed.svc || {})['svc-' + s.slug] || []) : s.clipIds ? byIds(s.clipIds) : pickMix(s, i) }));
  const jobs = [...SVCS.map(s => ({ kind: 'svc', key: 'svc-' + s.slug + '-reel.mp4', s })), ...(process.env.TOURS === 'off' ? [] : feed.tours).map(t => ({ kind: 'tour', key: t.id + '-reel.mp4', t }))];
  for (const [ix, j] of jobs.entries()) {
    if (ix % SN !== SK) continue;
    if (feed._only && !(j.kind === 'svc' ? feed._only.includes(j.s.slug) : feed._only.includes(j.t.id))) continue;
    const plan = j.kind === 'tour' ? CITY[j.t.id] : null;
    const hash = (j.kind === 'svc' ? require('crypto').createHash('md5').update(JSON.stringify(j.s)).digest('hex') : require('crypto').createHash('md5').update(j.t.hash + tourClips(j.t).slice(0, 4).join() + (shortTitle(j.t.title) !== shortTitleV9(j.t.title) ? '|t2' : '') + (plan ? '|c20' + JSON.stringify(plan) : '')).digest('hex')) + STYLE;
    if (prev[j.key] && prev[j.key].hash === hash) { console.log('SKIP', j.key); continue; }
    const t0 = Date.now();
    if (plan) {
      try {
        await CR.one(j.t, plan, OUTV, path.join(R.OUT, j.key));
        done[j.key] = { hash, kind: 'tour', id: j.t.id, d: j.t.dates, p: j.t.price, c20: 1 };
        console.log(`OK20 ${j.key} ${((Date.now() - t0) / 1000).toFixed(1)}s`); continue;
      } catch (e) { console.log(`C20-ERR ${j.key}: ${String(e.message || e).slice(0, 200)} → 15″`); }
    }
    try {
      const bg = await clipsOf(j.kind === 'svc' ? j.s.clips : tourClips(j.t));
      if (!bg) { console.log('NOVID', j.key); continue; }
      const out = path.join(R.OUT, j.key);
      const L = j.kind === 'svc' ? svcLines(j.s) : tourLines(j.t), ov = [{ file: baseF, base: 1 }];
      const step = 12 / L.length; L.forEach((txt, i) => ov.push({ file: textFrame(txt, path.join(tmp, `t${i}.png`), i === 0), st: i * step + 0.3, en: (i + 1) * step }));
      V.make(bg, ov, out, OUTV);
      done[j.key] = j.kind === 'svc' ? { hash, kind: 'svc', target: j.s.target } : { hash, kind: 'tour', id: j.t.id, d: j.t.dates, p: j.t.price };
      console.log(`OK ${j.key} ${((Date.now() - t0) / 1000).toFixed(1)}s`);
    } catch (e) { console.log(`ERR ${j.key}: ${String(e.message || e).slice(0, 300)}`); }
  }
  fs.writeFileSync(path.join(R.OUT, `done-${SK}.json`), JSON.stringify(done));
})();
