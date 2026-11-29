/* Lia's Travel — reels εκδρομών (από Αθήνα) + υπηρεσιών, στο GitHub Actions.
   node reels.js --shard=k/n   (δεδομένα: feed.json από liastravel.com, προηγούμενο manifest: prev.json)
   Κανόνες Tony: μόνο ελληνικά · μόνο αληθινό βίντεο · 4 ΔΙΑΦΟΡΕΤΙΚΑ πλάνα (ποτέ το ίδιο δύο φορές) · όχι κοντινά πρόσωπα/φαγητά
   (φίλτρο στο site) · λογότυπο/κείμενα στη ζώνη ασφαλείας · κλείσιμο με το λογότυπο που σχεδιάζεται · μουσική. */
const fs = require('fs'), path = require('path');
const R = require('./render'), V = require('./video');
const STYLE = 'v8';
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
function s1t(t, f) {
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d');
  let tt = R.fit(ctx, t.title, 'LB', 100, 62, R.MAXW - 70, 3);
  if (tt.l.join(' ').length < t.title.trim().length - 1) { const short = t.title.split(/\s+[–—-]\s+|\s*\(/)[0].trim(); tt = R.fit(ctx, short, 'LB', 100, 62, R.MAXW - 70, 3); }
  const hh = 120 + tt.l.length * tt.s * 1.12 + 90; let y = 1000 - hh / 2; R.card(ctx, y, hh);
  y = R.pill(ctx, 'ΟΡΓΑΝΩΜΕΝΗ ΕΚΔΡΟΜΗ · ΑΠΟ ΑΘΗΝΑ', y + 34, R.GOLD, R.DARK, 30);
  y = R.lines(ctx, tt.l, tt.s, 'LB', y + 18, '#fff', 1.12);
  R.lines(ctx, [[t.dur, t.kind].filter(Boolean).join(' · ')], 42, 'LS', y + 8, R.GOLD);
  return R.save(c, f);
}
function s2t(t, f) {
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d');
  const dates = String(t.date).replace(/^Αναχωρήσ(εις|η)\s*/u, '');
  const dd = R.fit(ctx, dates, 'LB', 58, 38, R.MAXW - 90, 3);
  const hh = 110 + dd.l.length * dd.s * 1.18 + 330; let y = 1010 - hh / 2; R.card(ctx, y, hh);
  y = R.lines(ctx, ['ΑΝΑΧΩΡΗΣΕΙΣ'], 34, 'LB', y + 36, R.GOLD);
  y = R.lines(ctx, dd.l, dd.s, 'LB', y + 16, '#fff', 1.18);
  const bw = 560, bh = 230, bx = R.CX - bw / 2, by = y + 40;
  ctx.fillStyle = R.GOLD; R.rr(ctx, bx, by, bw, bh, 30); ctx.fill();
  ctx.fillStyle = R.DARK; ctx.textAlign = 'center'; ctx.font = '128px LB'; ctx.fillText(R.money(t.price), R.CX, by + 140);
  const note = [t.air, t.note].filter(Boolean).join(' · ');
  const nn = R.fit(ctx, note, 'LS', 30, 22, bw - 40, 2); ctx.font = `${nn.s}px LS`; nn.l.forEach((l, i) => ctx.fillText(l, R.CX, by + 186 + i * nn.s * 1.1));
  return R.save(c, f);
}
function s1s(s, f) {
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d');
  const tt = R.fit(ctx, s.title, 'LB', 104, 64, R.MAXW - 70, 2), sb = R.fit(ctx, s.sub, 'LS', 42, 32, R.MAXW - 100, 2);
  const hh = 120 + tt.l.length * tt.s * 1.12 + sb.l.length * sb.s * 1.25 + 70; let y = 1000 - hh / 2; R.card(ctx, y, hh);
  y = R.pill(ctx, s.pill, y + 34, R.GOLD, R.DARK, 30);
  y = R.lines(ctx, tt.l, tt.s, 'LB', y + 18, '#fff', 1.12);
  R.lines(ctx, sb.l, sb.s, 'LS', y + 10, '#dfe7ee', 1.25);
  return R.save(c, f);
}
function s2s(s, f) {
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d');
  const n = s.bullets.length, rowH = 96, hh = 110 + n * rowH + 30; let y = 1010 - hh / 2; R.card(ctx, y, hh);
  y = R.lines(ctx, [s.head || 'ΤΙ ΚΑΝΟΥΜΕ ΓΙΑ ΕΣΑΣ'], 34, 'LB', y + 40, R.GOLD); y += 30;
  for (const b of s.bullets) {
    const x0 = R.SAFE.l + 70; ctx.fillStyle = R.GOLD; ctx.beginPath(); ctx.arc(x0 + 22, y + 34, 22, 0, Math.PI * 2); ctx.fill();
    ctx.strokeStyle = R.DARK; ctx.lineWidth = 6; ctx.lineCap = 'round'; ctx.beginPath(); ctx.moveTo(x0 + 12, y + 35); ctx.lineTo(x0 + 20, y + 43); ctx.lineTo(x0 + 33, y + 26); ctx.stroke();
    const t = R.fit(ctx, b, 'LS', 42, 30, R.MAXW - 190, 1); ctx.font = `${t.s}px LS`; ctx.fillStyle = '#fff'; ctx.textAlign = 'left'; R.shadow(ctx, true);
    ctx.fillText(t.l[0], x0 + 66, y + 48); R.shadow(ctx, false); ctx.textAlign = 'center'; y += rowH;
  }
  return R.save(c, f);
}
async function clipsOf(urls) {
  const bg = [];
  for (const u of urls || []) { if (bg.length >= 4) break; const f = await R.dl(u); if (f && !bg.some(b => b.file === f)) bg.push({ file: f }); }
  return bg.length >= 3 ? bg : null;
}
(async () => {
  const tmp = path.join(R.CACHE, 'tmp'); fs.mkdirSync(tmp, { recursive: true });
  const baseF = await R.base(path.join(tmp, 'base.png')), OUTV = await require('./outro')();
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
  const jobs = [...SVCS.map(s => ({ kind: 'svc', key: 'svc-' + s.slug + '-reel.mp4', s })), ...feed.tours.map(t => ({ kind: 'tour', key: t.id + '-reel.mp4', t }))];
  for (const [ix, j] of jobs.entries()) {
    if (ix % SN !== SK) continue;
    const hash = (j.kind === 'svc' ? require('crypto').createHash('md5').update(JSON.stringify(j.s)).digest('hex') : require('crypto').createHash('md5').update(j.t.hash + tourClips(j.t).slice(0, 4).join()).digest('hex')) + STYLE;
    if (prev[j.key] && prev[j.key].hash === hash) { console.log('SKIP', j.key); continue; }
    const t0 = Date.now();
    try {
      const bg = await clipsOf(j.kind === 'svc' ? j.s.clips : tourClips(j.t));
      if (!bg) { console.log('NOVID', j.key); continue; }
      const out = path.join(R.OUT, j.key);
      const a = j.kind === 'svc' ? s1s(j.s, path.join(tmp, 'a.png')) : s1t(j.t, path.join(tmp, 'a.png'));
      const b = j.kind === 'svc' ? s2s(j.s, path.join(tmp, 'b.png')) : s2t(j.t, path.join(tmp, 'b.png'));
      V.make(bg, [{ file: baseF, base: 1 }, { file: a, st: 0.2, en: 5.9 }, { file: b, st: 5.9, en: 12.2 }], out, OUTV, ix);
      done[j.key] = j.kind === 'svc' ? { hash, kind: 'svc', target: j.s.target } : { hash, kind: 'tour', id: j.t.id, d: j.t.dates, p: j.t.price };
      console.log(`OK ${j.key} ${((Date.now() - t0) / 1000).toFixed(1)}s`);
    } catch (e) { console.log(`ERR ${j.key}: ${String(e.message || e).slice(0, 300)}`); }
  }
  fs.writeFileSync(path.join(R.OUT, `done-${SK}.json`), JSON.stringify(done));
})();
