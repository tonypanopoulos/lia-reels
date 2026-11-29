/* Lia's Travel — reels εκδρομών (από Αθήνα) + υπηρεσιών, στο GitHub Actions.
   node reels.js --shard=k/n   (δεδομένα: feed.json από liastravel.com, προηγούμενο manifest: prev.json)
   Κανόνες Tony: μόνο ελληνικά · μόνο αληθινό βίντεο · 4 ΔΙΑΦΟΡΕΤΙΚΑ πλάνα (ποτέ το ίδιο δύο φορές) · όχι κοντινά πρόσωπα/φαγητά
   (φίλτρο στο site) · λογότυπο/κείμενα στη ζώνη ασφαλείας · κλείσιμο με το λογότυπο που σχεδιάζεται · μουσική. */
const fs = require('fs'), path = require('path');
const R = require('./render'), V = require('./video');
const STYLE = 'v7';
const arg = k => (process.argv.find(a => a.startsWith('--' + k + '=')) || '').split('=')[1];
const [SK, SN] = (arg('shard') || '0/1').split('/').map(Number);
const feed = JSON.parse(fs.readFileSync('feed.json', 'utf8'));
const prev = fs.existsSync('prev.json') ? JSON.parse(fs.readFileSync('prev.json', 'utf8')) : {};
const done = {};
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
  /* Υπηρεσίες: 4 αληθινά πλάνα από 4 ΔΙΑΦΟΡΕΤΙΚΟΥΣ προορισμούς (όχι 4 πλάνα αεροπλάνου). Εξαίρεση: own:true (π.χ. κρουαζιέρες). */
  const pool = feed.tours.filter(t => (t.clips || []).length >= 3), seenQ = new Set();
  const pickMix = (s, i) => {
    const fest = /Χριστ|Πρωτοχρ|Θεοφ|Ρεβεγ|Γιορτ/;
    const cand = s.slug === 'promo-christmas' ? [...pool.filter(t => fest.test(t.title)), ...pool] : pool;
    const out = []; let k = s.slug === 'promo-christmas' ? 0 : (i * 37) % Math.max(1, cand.length);
    for (let n = 0; n < cand.length && out.length < 6; n++, k = (k + 13) % cand.length) {
      const t = cand[k], q = t.clips[0]; if (seenQ.has(q)) continue;
      const head = t.title.split(/\s+[–—-]\s+|,|\(/)[0]; if (seenQ.has(head)) continue;
      seenQ.add(q); seenQ.add(head); out.push(t.clips[(i + n) % t.clips.length]);
    }
    return out;
  };
  const SVCS = JSON.parse(fs.readFileSync(path.join(__dirname, 'services.json'), 'utf8')).map((s, i) => ({ ...s, clips: s.own ? ((feed.svc || {})['svc-' + s.slug] || []) : pickMix(s, i) }));
  const jobs = [...SVCS.map(s => ({ kind: 'svc', key: 'svc-' + s.slug + '-reel.mp4', s })), ...feed.tours.map(t => ({ kind: 'tour', key: t.id + '-reel.mp4', t }))];
  for (const [ix, j] of jobs.entries()) {
    if (ix % SN !== SK) continue;
    const hash = (j.kind === 'svc' ? require('crypto').createHash('md5').update(JSON.stringify(j.s)).digest('hex') : j.t.hash) + STYLE;
    if (prev[j.key] && prev[j.key].hash === hash) { console.log('SKIP', j.key); continue; }
    const t0 = Date.now();
    try {
      const bg = await clipsOf(j.kind === 'svc' ? j.s.clips : j.t.clips);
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
