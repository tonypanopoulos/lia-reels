/* Lia's Travel — reels με εκφώνηση, στο στυλ Palmos Travel (15/12/2026 Tony: «μου αρέσει πώς τα ανεβάζει»).
   ~35–45″ · ένα ταξίδι ανά reel · ελληνική εκφώνηση (Edge TTS, δωρεάν) · υπότιτλοι λέξη-λέξη στο πάνω-κέντρο
   (η λέξη που ακούγεται σε χρυσό) · 8–10 διαφορετικά σταθερά 4K πλάνα με κοφτές εναλλαγές · κλείσιμο με το λογότυπο.
   Χωρίς μουσική. Χωρίς emoji.
   Σενάριο: scripts/<id>.txt — [κείμενο οθόνης](εκφώνηση) όταν η οθόνη δείχνει άλλο απ' ό,τι ακούγεται, π.χ. [650€](εξακόσια πενήντα ευρώ).
   Χρήση: node narrated.js <id> [<id>…]   (χρειάζεται feed.json) */
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const R = require('./render');
const FPS = 30, OUTRO = 3.0, XF = 0.4, TAIL = 0.6;
const REV = JSON.parse(fs.readFileSync(path.join(__dirname, 'reviewed.json'), 'utf8'));
const BAD = new Set(REV.bad);
const cid = u => (String(u).match(/video-files\/(\d+)/) || [])[1] || u;
const FONT = process.env.REEL_FONT || 'Noto Sans';
const sh = (c, a, o = {}) => execFileSync(c, a, { maxBuffer: 1 << 26, ...o }).toString();

function parseScript(src) {   /* → λίστα λέξεων οθόνης, η καθεμία με τις λέξεις εκφώνησης που της αντιστοιχούν */
  const disp = [];
  const re = /\[([^\]]+)\]\(([^)]+)\)|(\S+)/g; let m;
  const text = src.replace(/\s+/g, ' ').trim();
  while ((m = re.exec(text))) {
    if (m[3]) disp.push({ show: m[3], say: [m[3]] });
    else disp.push({ show: m[1], say: m[2].split(/\s+/) });
  }
  return disp;
}
const clean = w => w.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^\p{L}\p{N}]/gu, '');

function steady(f) {
  try {
    const [w, h] = sh('ffprobe', ['-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height', '-of', 'csv=p=0', f]).trim().split(',').map(Number);
    const s = parseFloat(sh('python3', [path.join(__dirname, 'tools', 'shake.py'), f, '4']));
    const ok = w >= 1080 && h >= 1920 && s <= 0.35; if (!ok) console.log(`REJECT ${path.basename(f)} ${w}x${h} shake=${s}`); return ok;
  } catch (e) { return true; }
}
const dur = f => parseFloat(sh('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', f]));
const t2a = t => { const h = Math.floor(t / 3600), m = Math.floor(t / 60) % 60, s = (t % 60).toFixed(2).padStart(5, '0'); return `${h}:${String(m).padStart(2, '0')}:${s}`; };
const esc = s => s.replace(/[{}]/g, '').replace(/\\/g, '');

function buildAss(disp, words, file) {
  /* αντιστοίχιση λέξεων εκφώνησης (TTS) → λέξεις οθόνης */
  let wi = 0;
  for (const d of disp) {
    d.s = null;
    for (const sw of d.say) {
      const target = clean(sw); if (!target) continue;
      let k = wi; while (k < words.length && k < wi + 4 && clean(words[k].t) !== target) k++;
      if (k < words.length && clean(words[k].t) === target) { if (d.s === null) d.s = words[k].s; d.e = words[k].s + words[k].d; wi = k + 1; }
      else if (wi < words.length) { if (d.s === null) d.s = words[wi].s; d.e = words[wi].s + words[wi].d; wi++; }
    }
  }
  disp.forEach((d, i) => { if (d.s === null) d.s = i ? disp[i - 1].e : 0; if (d.e == null) d.e = d.s + 0.3; });
  /* ομάδες έως 3 λέξεων / ~22 χαρακτήρων, σπάσιμο μετά από στίξη */
  const groups = []; let g = [];
  disp.forEach((d, i) => {
    g.push(i);
    const len = g.map(j => disp[j].show).join(' ').length;
    if (/[.,;!?·:]$/.test(d.show) || g.length >= 3 || len >= 20) { groups.push(g); g = []; }
  });
  if (g.length) groups.push(g);
  const ev = [];
  groups.forEach((G, gi) => {
    const gEnd = gi + 1 < groups.length ? Math.min(disp[groups[gi + 1][0]].s, disp[G[G.length - 1]].e + 0.5) : disp[G[G.length - 1]].e + TAIL;
    G.forEach((j, n) => {
      const st = disp[j].s, en = n + 1 < G.length ? disp[G[n + 1]].s : gEnd;
      const txt = G.map(k => k === j ? `{\\c&H0028C8FF&}${esc(disp[k].show)}{\\c&H00FFFFFF&}` : esc(disp[k].show)).join(' ');
      ev.push(`Dialogue: 0,${t2a(st)},${t2a(Math.max(en, st + 0.05))},L,,0,0,0,,${txt}`);
    });
  });
  /* ζώνη ασφαλείας: πάνω-κέντρο (y≈420), πλάτος 160–920 — μακριά από όνομα λογαριασμού, κουμπιά δεξιά, λεζάντα κάτω */
  fs.writeFileSync(file, `[Script Info]
ScriptType: v4.00+
PlayResX: 1080
PlayResY: 1920
WrapStyle: 0
ScaledBorderAndShadow: yes

[V4+ Styles]
Format: Name, Fontname, Fontsize, PrimaryColour, SecondaryColour, OutlineColour, BackColour, Bold, Italic, Underline, StrikeOut, ScaleX, ScaleY, Spacing, Angle, BorderStyle, Outline, Shadow, Alignment, MarginL, MarginR, MarginV, Encoding
Style: L,${FONT},64,&H00FFFFFF,&H00FFFFFF,&H00141414,&H96000000,1,0,0,0,100,100,0,0,1,3.2,2.5,8,160,160,420,1

[Events]
Format: Layer, Start, End, Style, Name, MarginL, MarginR, MarginV, Effect, Text
${ev.join('\n')}
`);
}

async function one(t, scriptFile, outroMp4) {
  const tmp = path.join(R.CACHE, 'nar-' + t.id); fs.mkdirSync(tmp, { recursive: true });
  const disp = parseScript(fs.readFileSync(scriptFile, 'utf8'));
  const spoken = path.join(tmp, 'say.txt'); fs.writeFileSync(spoken, disp.flatMap(d => d.say).join(' '));
  const vo = path.join(tmp, 'vo.mp3'), wj = path.join(tmp, 'words.json');
  sh('python3', [process.env.REEL_TTS || path.join(__dirname, 'tools', 'tts.py'), spoken, vo, wj, process.env.REEL_VOICE || 'el-GR-AthinaNeural']);
  const words = JSON.parse(fs.readFileSync(wj, 'utf8')), D = dur(vo) + TAIL;
  const ass = path.join(tmp, 'subs.ass'); buildAss(disp, words, ass);
  /* πλάνα: της εποχής της εκδρομής (clips9), ελεγμένα, σταθερά, όλα διαφορετικά */
  const urls = [...(t.clips9 || []), ...(t.clips || [])].filter(u => !BAD.has(cid(u)));
  const bg = [];
  for (const u of urls) { if (bg.length >= 10) break; const f = await R.dl(u); if (f && !bg.includes(f) && steady(f)) bg.push(f); }
  if (bg.length < 5) throw new Error('λίγα πλάνα: ' + bg.length);
  const N = Math.min(bg.length, Math.max(6, Math.round(D / 2.6))), SEG = D / N;
  const a = ['-v', 'error', '-y'], fil = [];
  bg.slice(0, N).forEach((f, i) => {
    const L = dur(f), ss = Math.max(0, Math.min(0.6, L - SEG - 0.1));
    a.push('-ss', String(ss), '-stream_loop', '-1', '-t', String(SEG + 0.05), '-i', f);
    fil.push(`[${i}:v]fps=${FPS},scale=1080:1920:force_original_aspect_ratio=increase:flags=lanczos,crop=1080:1920,setsar=1,trim=0:${SEG.toFixed(3)},setpts=PTS-STARTPTS,format=yuv420p[c${i}]`);
  });
  a.push('-i', outroMp4, '-i', vo);
  const ass2 = ass.replace(/\\/g, '/').replace(/:/g, '\\:');
  const fd = process.env.REEL_FONTDIR ? `:fontsdir=${process.env.REEL_FONTDIR}` : '';
  fil.push(`${bg.slice(0, N).map((_, i) => `[c${i}]`).join('')}concat=n=${N}:v=1:a=0,ass=${ass2}${fd},fps=${FPS},settb=1/${FPS}[m]`);
  fil.push(`[${N}:v]fps=${FPS},scale=1080:1920,setsar=1,format=yuv420p,settb=1/${FPS}[ou]`);
  fil.push(`[m][ou]xfade=transition=fade:duration=${XF}:offset=${(D - XF).toFixed(3)}[v]`);
  const TOT = D + OUTRO - XF;
  fil.push(`[${N + 1}:a]aresample=48000,apad,atrim=0:${TOT.toFixed(3)},afade=t=out:st=${(TOT - 0.4).toFixed(3)}:d=0.4[au]`);
  const out = path.join(R.OUT, `${t.id}-narrated.mp4`);
  a.push('-filter_complex', fil.join(';'), '-map', '[v]', '-map', '[au]', '-r', String(FPS),
    '-c:v', 'libx264', '-preset', 'medium', '-crf', '18', '-maxrate', '14M', '-bufsize', '28M', '-profile:v', 'high', '-pix_fmt', 'yuv420p',
    '-c:a', 'aac', '-b:a', '160k', '-movflags', '+faststart', '-t', TOT.toFixed(3), out);
  sh('ffmpeg', a);
  console.log(`OK ${path.basename(out)} ${TOT.toFixed(1)}″ πλάνα ${N}`);
  return out;
}

(async () => {
  const feed = JSON.parse(fs.readFileSync('feed.json', 'utf8'));
  await R.loadLogo(); const outro = await require('./outro')();
  for (const id of process.argv.slice(2)) {
    const t = feed.tours.find(x => String(x.id) === String(id)), sf = path.join(__dirname, 'scripts', id + '.txt');
    if (!t || !fs.existsSync(sf)) { console.log('ΛΕΙΠΕΙ', id); continue; }
    try { await one(t, sf, outro); } catch (e) { console.log('ERR', id, String(e.message || e).slice(0, 400)); process.exitCode = 1; }
  }
})();
