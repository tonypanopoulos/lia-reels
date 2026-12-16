/* Lia's Travel — reel 20″ ανά εκδρομή, στο στυλ Palmos Travel αλλά ΧΩΡΙΣ ήχο (15/12/2026 Tony: «δεν μου αρέσει η φωνή,
   θα βάζω ήχο εγώ»). Ένα ταξίδι ανά reel · 8 πλάνα (~2,5″), ένα για κάθε πόλη/σταθμό του προγράμματος, κοφτές εναλλαγές ·
   σύντομο λευκό κείμενο στο πάνω-κέντρο όπως ο Μανέσσης (διαδρομή, αναχωρήσεις, διάρκεια, τελική τιμή) · λογότυπο στο τέλος.
   Πλάνα: Pexels (δωρεάν άδεια) — ΠΟΤΕ υλικό άλλων γραφείων.
   Είσοδος: scripts/<id>.json  { "clips": [url…], "route": "Ζυρίχη · Λουκέρνη · …" }   Χρήση: node cityreel.js <id> [<id>…] */
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const R = require('./render');
const FPS = 30, SEG = 2.5, XF = 0.4;
const sh = (c, a) => execFileSync(c, a, { maxBuffer: 1 << 26 }).toString();
const dur = f => parseFloat(sh('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', f]));
const MS = ['Ιαν', 'Φεβ', 'Μαρ', 'Απρ', 'Μάι', 'Ιουν', 'Ιουλ', 'Αυγ', 'Σεπ', 'Οκτ', 'Νοε', 'Δεκ'];

function steady(f) {
  try {
    const [w, h] = sh('ffprobe', ['-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height', '-of', 'csv=p=0', f]).trim().split(',').map(Number);
    const s = parseFloat(sh('python3', [path.join(__dirname, 'tools', 'shake.py'), f, '3']));
    /* 17/12: όχι ασπρόμαυρα πλάνα (μέσος κορεσμός χρώματος πολύ χαμηλός) */
    let sat = 99;
    try { const o = execFileSync('sh', ['-c', `ffmpeg -v error -ss 1 -t 2 -i "${f}" -vf "fps=2,scale=270:-2,signalstats,metadata=print:key=lavfi.signalstats.SATAVG:file=-" -f null - 2>/dev/null | grep -o 'SATAVG=[0-9.]*' | cut -d= -f2`]).toString().trim().split(/\s+/).map(Number).filter(x => !isNaN(x)); if (o.length) sat = o.reduce((a, b) => a + b, 0) / o.length; } catch (e) { }
    const ok = w >= 1080 && h >= 1920 && s <= 0.35 && sat >= 3; if (!ok) console.log(`REJECT ${path.basename(f)} ${w}x${h} shake=${s} sat=${sat.toFixed(1)}`); return ok;
  } catch (e) { return true; }
}
function lines(t, route) {
  const title = String(t.title).split(/\s*[–—]\s*|\s*-\s+|\s*\(|\s*:\s*|,\s+|\s+\|\s+/)[0].trim();
  const ds = [...(t.dates || [])].sort(), d0 = ds.length ? Date.parse(ds[0]) : 0;
  const ms = []; for (const d of ds.filter(x => Date.parse(x) - d0 <= 120 * 864e5)) {   /* μόνο το κοντινό τετράμηνο — όχι «Δεκ – Νοε» */ const m = +String(d).slice(5, 7) - 1; if (m >= 0 && !ms.includes(m)) ms.push(m); }
  const dep = ms.length ? (ms.length === 1 ? 'Αναχώρηση: ' + MS[ms[0]] : 'Αναχωρήσεις: ' + MS[ms[0]] + ' – ' + MS[ms[ms.length - 1]]) : '';
  const raw = String(t.dur || ''), nums = raw.match(/\d+/g) || [];
  const du = /μονοήμερ/iu.test(raw) ? 'Διάρκεια: 1 ημέρα' : nums.length ? 'Διάρκεια: ' + nums.join(' ή ') + ' ημέρες' : '';
  const price = (t.kind === 'Αεροπορικώς' ? 'Τελική τιμή με φόρους ' : 'Τελική τιμή ') + R.money(t.price);
  return [title, route, dep, du, price].filter(Boolean);
}
function textFrame(text, f, big) {   /* ίδιο με τα 15″ reels: μικρό, ψηλά, εκτός κουμπιών εφαρμογών, ποτέ κομμένο */
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d'), MW = 760;
  let s = big ? 62 : 52, L;
  for (; s >= 34; s -= 2) { ctx.font = `${s}px LB`; L = R.wrap(ctx, text, MW); if (L.length <= 2) break; }
  ctx.font = `${s}px LB`; ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
  const lh = s * 1.2, y0 = 400;
  ctx.shadowColor = 'rgba(0,0,0,.75)'; ctx.shadowBlur = 22; ctx.shadowOffsetY = 3; L.forEach((l, i) => ctx.fillText(l, R.CX, y0 + i * lh));
  ctx.shadowBlur = 5; L.forEach((l, i) => ctx.fillText(l, R.CX, y0 + i * lh));
  return R.save(c, f);
}
function shade(f) {
  const c = R.createCanvas(R.W, R.H), ctx = c.getContext('2d');
  const g = ctx.createLinearGradient(0, 200, 0, 700); g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(.45, 'rgba(0,0,0,.25)'); g.addColorStop(1, 'rgba(0,0,0,0)');
  ctx.fillStyle = g; ctx.fillRect(0, 200, R.W, 500); return R.save(c, f);
}

async function one(t, spec, outro, outPath) {
  const tmp = path.join(R.CACHE, 'city-' + t.id); fs.mkdirSync(tmp, { recursive: true });
  const bg = [];
  for (const u of spec.clips) { const f = await R.dl(u); if (f && !bg.includes(f) && steady(f)) bg.push(f); }
  if (bg.length < 6) throw new Error('λίγα πλάνα: ' + bg.length);
  const N = Math.min(8, bg.length), MAIN = N * SEG, TOT = MAIN + 3.0 - XF;
  const L = spec.lines || lines(t, spec.route), step = MAIN / L.length;
  const a = ['-v', 'error', '-y'], fil = [];
  bg.slice(0, N).forEach((f, i) => {
    const ss = Math.max(0, Math.min(0.8, dur(f) - SEG - 0.1));
    a.push('-ss', String(ss), '-stream_loop', '-1', '-t', String(SEG + 0.05), '-i', f);
    fil.push(`[${i}:v]fps=${FPS},scale=1080:1920:force_original_aspect_ratio=increase:flags=lanczos,crop=1080:1920,setsar=1,trim=0:${SEG},setpts=PTS-STARTPTS,format=yuv420p[c${i}]`);
  });
  fil.push(`${bg.slice(0, N).map((_, i) => `[c${i}]`).join('')}concat=n=${N}:v=1:a=0[b]`);
  let last = 'b', k = N;
  a.push('-loop', '1', '-framerate', String(FPS), '-t', String(MAIN), '-i', shade(path.join(tmp, 'shade.png')));
  fil.push(`[b][${k}:v]overlay=0:0[s]`); last = 's'; k++;
  L.forEach((txt, j) => {
    const st = j * step + 0.2, en = (j + 1) * step - 0.05;
    a.push('-loop', '1', '-framerate', String(FPS), '-t', String(MAIN), '-i', textFrame(txt, path.join(tmp, `t${j}.png`), j === 0));
    fil.push(`[${k}:v]format=rgba,fade=t=in:st=${st}:d=0.3:alpha=1,fade=t=out:st=${en - 0.3}:d=0.3:alpha=1[o${j}]`);
    fil.push(`[${last}][o${j}]overlay=0:0:enable='between(t,${st},${en})'[v${j}]`); last = `v${j}`; k++;
  });
  a.push('-i', outro);
  fil.push(`[${last}]trim=0:${MAIN},setpts=PTS-STARTPTS,fps=${FPS},settb=1/${FPS},format=yuv420p[m]`);
  fil.push(`[${k}:v]fps=${FPS},scale=1080:1920,setsar=1,format=yuv420p,settb=1/${FPS}[ou]`);
  fil.push(`[m][ou]xfade=transition=fade:duration=${XF}:offset=${MAIN - XF}[v]`);
  const out = outPath || path.join(R.OUT, `${t.id}-city.mp4`);
  a.push('-filter_complex', fil.join(';'), '-map', '[v]', '-an', '-r', String(FPS),
    '-c:v', 'libx264', '-preset', 'medium', '-crf', '17', '-maxrate', '14M', '-bufsize', '28M', '-profile:v', 'high', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', '-t', TOT.toFixed(3), out);
  sh('ffmpeg', a);
  console.log(`OK ${path.basename(out)} ${TOT.toFixed(1)}″ πλάνα ${N}`);
}

module.exports = { one };
if (require.main === module) (async () => {
  const feed = JSON.parse(fs.readFileSync('feed.json', 'utf8'));
  await R.loadLogo(); const outro = await require('./outro')();
  for (const id of process.argv.slice(2)) {
    const t = feed.tours.find(x => String(x.id) === String(id)), sf = path.join(__dirname, 'scripts', id + '.json');
    const PLAN = fs.existsSync('cityplan.json') ? JSON.parse(fs.readFileSync('cityplan.json', 'utf8')) : {};
    const spec = PLAN[id] || (fs.existsSync(sf) ? JSON.parse(fs.readFileSync(sf, 'utf8')) : null);
    if (!t || !spec) { console.log('ΛΕΙΠΕΙ', id); continue; }
    try { await one(t, spec, outro); } catch (e) { console.log('ERR', id, String(e.message || e).slice(0, 400)); process.exitCode = 1; }
  }
})();
