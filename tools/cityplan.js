/* 16/12/2026: σχέδιο πλάνων για τα reels 20″ — για κάθε εκδρομή Αθήνας, οι τόποι του τίτλου (places.txt) → πλάνα Pexels
   μέσω liastravel.com/wp-json/lia/v1/reels-px (το κλειδί Pexels μένει στο site). Χειροκίνητα σχέδια: scripts/<id>.json (υπερισχύουν).
   Έξοδος: cityplan.json { id: { route, clips } }. Cache αναζητήσεων: px-cache.json (κρατιέται στο release «reels»).
   Χρήση: node tools/cityplan.js [λεπτά_μέγιστα] */
const fs = require('fs'), path = require('path'), https = require('https');
const ROOT = path.join(__dirname, '..');
const MAXMIN = +process.argv[2] || 150, T0 = Date.now();
const IDS = process.argv[3] && fs.existsSync(process.argv[3]) ? new Set(fs.readFileSync(process.argv[3], 'utf8').split(/\s+/).filter(Boolean).map(String)) : null;
const feed = JSON.parse(fs.readFileSync('feed.json', 'utf8'));
const REV = JSON.parse(fs.readFileSync(path.join(ROOT, 'reviewed.json'), 'utf8')); const BAD = new Set([...REV.bad, ...(fs.existsSync(path.join(ROOT, 'city-bad.txt')) ? fs.readFileSync(path.join(ROOT, 'city-bad.txt'), 'utf8').split(/\s+/).filter(Boolean) : [])]);   /* city-bad.txt: απορρίψεις από τον έλεγχο των reels 20″ */
const cid = u => (String(u).match(/video-files\/(\d+)/) || [])[1] || u;
const PL = fs.readFileSync(path.join(ROOT, 'places.txt'), 'utf8').split('\n').filter(l => l.includes('=') && !l.startsWith('#'))
  .map(l => { const i = l.indexOf('='); return { gr: l.slice(0, i).trim(), q: l.slice(i + 1).trim() }; }).sort((a, b) => b.gr.length - a.gr.length);
const cache = fs.existsSync('px-cache.json') ? JSON.parse(fs.readFileSync('px-cache.json', 'utf8')) : {};
const get = u => new Promise((res, rej) => https.get(u, { headers: { 'User-Agent': 'LiasTravelReels' }, timeout: 60000 }, r => { let d = ''; r.on('data', c => d += c); r.on('end', () => { try { res(JSON.parse(d)); } catch (e) { rej(new Error('json ' + r.statusCode)); } }); }).on('error', rej));
const sleep = ms => new Promise(r => setTimeout(r, ms));

function placesOf(title) {
  const found = [], taken = [];
  for (const p of PL) {
    const i = title.indexOf(p.gr); if (i < 0) continue;
    if (taken.some(([a, b]) => i < b && i + p.gr.length > a)) continue;
    taken.push([i, i + p.gr.length]); if (!found.some(f => f.q === p.q)) found.push({ ...p, i });
  }
  return found.sort((a, b) => a.i - b.i).slice(0, 5);
}
async function px(q) {
  if (cache[q] && cache[q].length) return cache[q];
  if (!process.env.PX_ENDPOINT) return cache[q] || [];   /* χωρίς endpoint: μόνο ό,τι υπάρχει στο px-cache.json */
  for (;;) {
    if ((Date.now() - T0) / 60000 > MAXMIN) return null;
    try {
      const r = await get(process.env.PX_ENDPOINT + '?q=' + encodeURIComponent(q) + '&t=' + Date.now());
      if (r.wait) { console.log('αναμονή ορίου Pexels…'); await sleep(5 * 60000); continue; }
      cache[q] = r.clips || []; fs.writeFileSync('px-cache.json', JSON.stringify(cache)); await sleep(3000); return cache[q];
    } catch (e) { console.log('px', q, e.message); await sleep(20000); }
  }
}

(async () => {
  const plan = {}; let auto = 0, manual = 0, none = 0;
  for (const t of feed.tours) {
    if (IDS && !IDS.has(String(t.id))) continue;
    const sf = path.join(ROOT, 'scripts', t.id + '.json');
    if (fs.existsSync(sf)) { plan[t.id] = JSON.parse(fs.readFileSync(sf, 'utf8')); plan[t.id].manual = 1; manual++; continue; }
    const P = placesOf(t.title);
    if (!P.length) {   /* χωρίς γνωστό τόπο: τα ελεγμένα πλάνα της εποχής (clips9) του προορισμού */
      const out = [...new Set([...(t.clips9 || []), ...(t.clips || [])])].filter(u => !BAD.has(cid(u))).slice(0, 12);
      if (out.length >= 8) { plan[t.id] = { route: '', clips: out }; auto++; } else none++;
      continue;
    }
    const lists = [];
    for (const p of P) { const L = await px(p.q); if (L === null) break; lists.push(L.filter(u => !BAD.has(cid(u)))); }
    if (lists.length < P.length) { none++; continue; }
    const per = Math.max(2, Math.ceil(10 / P.length)), out = [];
    for (let k = 0; k < per && out.length < 12; k++) for (const L of lists) if (L[k] && !out.includes(L[k])) out.push(L[k]);
    if (P.length === 1) for (const u of (t.clips9 || [])) if (out.length < 12 && !BAD.has(cid(u)) && !out.includes(u)) out.push(u);
    if (out.length < 8) { none++; continue; }
    const head = String(t.title).split(/\s*[–—]\s*|\s*-\s+|\s*\(|\s*:\s*|,\s+|\s+\|\s+/)[0];
    const extra = P.filter(p => !head.includes(p.gr)).map(p => p.gr);
    plan[t.id] = { route: extra.length && P.length >= 2 ? [...new Set(P.map(p => p.gr))].join(' · ') : '', clips: out }; auto++;
  }
  fs.writeFileSync('cityplan.json', JSON.stringify(plan));
  console.log(`σχέδια: αυτόματα ${auto}, χειροκίνητα ${manual}, χωρίς (μένει το 15″) ${none}`);
})();
