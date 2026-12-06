/* Lia's Travel — γεννήτρια reels 15″ 1080×1920 (GitHub Actions). Ζώνη ασφαλείας Instagram/TikTok/Facebook:
   όλα μέσα στο x 80–940, y 290–1410 (πάνω όνομα λογαριασμού, κάτω λεζάντα, δεξιά like/σχόλια). */
const fs = require('fs'), path = require('path'), crypto = require('crypto');
const { execFileSync } = require('child_process');
const { createCanvas, loadImage, GlobalFonts } = require('@napi-rs/canvas');
const FD = '/usr/share/fonts/truetype/noto/';
GlobalFonts.registerFromPath(FD + 'NotoSans-Bold.ttf', 'LB');
GlobalFonts.registerFromPath(FD + 'NotoSans-SemiBold.ttf', 'LS');
GlobalFonts.registerFromPath(FD + 'NotoSans-Regular.ttf', 'LR');
const W = 1080, H = 1920, SAFE = { l: 80, r: 940, t: 290, b: 1410 }, CX = (SAFE.l + SAFE.r) / 2, MAXW = SAFE.r - SAFE.l;
const GOLD = '#ffc828', DARK = '#0a0e14';
const ROOT = __dirname, CACHE = path.join(ROOT, 'cache'), OUT = path.join(ROOT, 'out');
[CACHE, OUT].forEach(d => fs.mkdirSync(d, { recursive: true }));
const money = p => Math.round(p).toLocaleString('de-DE') + '€';
const h = s => crypto.createHash('md5').update(s).digest('hex').slice(0, 16);
async function dl(url) {
  const ext = (url.split('?')[0].match(/\.(mp4|jpe?g|png|webp|mp3)$/i) || ['', 'bin'])[1].toLowerCase();
  const f = path.join(CACHE, h(url) + '.' + ext);
  if (fs.existsSync(f) && fs.statSync(f).size > 5000) return f;
  for (let i = 0; i < 3; i++) {
    try {
      const r = await fetch(url, { headers: { 'User-Agent': 'Mozilla/5.0 LiasTravelReels' } });
      if (!r.ok) throw new Error('HTTP ' + r.status);
      fs.writeFileSync(f, Buffer.from(await r.arrayBuffer())); return f;
    } catch (e) { if (i === 2) return null; await new Promise(r => setTimeout(r, 1500)); }
  }
}
function wrap(ctx, text, maxw) {
  const words = String(text).split(/\s+/), lines = []; let cur = '';
  for (const w of words) { const t = cur ? cur + ' ' + w : w; if (ctx.measureText(t).width > maxw && cur) { lines.push(cur); cur = w; } else cur = t; }
  if (cur) lines.push(cur); return lines;
}
function fit(ctx, text, font, start, min, maxw, maxLines) {
  for (let s = start; s >= min; s -= 2) { ctx.font = `${s}px ${font}`; const l = wrap(ctx, text, maxw); if (l.length <= maxLines) return { s, l }; }
  ctx.font = `${min}px ${font}`; const l = wrap(ctx, text, maxw); return { s: min, l: l.slice(0, maxLines) };
}
function shadow(ctx, on) { ctx.shadowColor = on ? 'rgba(0,0,0,.65)' : 'transparent'; ctx.shadowBlur = on ? 18 : 0; ctx.shadowOffsetY = on ? 3 : 0; }
function lines(ctx, arr, size, font, y, color, lh = 1.15) {
  ctx.font = `${size}px ${font}`; ctx.fillStyle = color; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic'; shadow(ctx, true);
  for (const t of arr) { y += size; ctx.fillText(t, CX, y); y += size * (lh - 1); } shadow(ctx, false); return y;
}
function rr(ctx, x, y, w, hh, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + hh, r); ctx.arcTo(x + w, y + hh, x, y + hh, r); ctx.arcTo(x, y + hh, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
function pill(ctx, text, y, bg = GOLD, fg = DARK, size = 34) {
  ctx.font = `${size}px LB`; const w = Math.min(MAXW, ctx.measureText(text).width + 56), hh = size + 30;
  ctx.fillStyle = bg; rr(ctx, CX - w / 2, y, w, hh, hh / 2); ctx.fill();
  ctx.fillStyle = fg; ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillText(text, CX, y + hh / 2 + 2); ctx.textBaseline = 'alphabetic';
  return y + hh;
}
function card(ctx, y, hh) { ctx.fillStyle = 'rgba(8,14,22,.62)'; rr(ctx, SAFE.l, y, MAXW, hh, 34); ctx.fill(); }
function save(c, f) { fs.writeFileSync(f, c.toBuffer('image/png')); return f; }
let LOGO;
/* το ΑΚΡΙΒΕΣ λογότυπο (πορτοκαλί LIA'S, τυρκουάζ TRAVEL), χωρίς θολή σκιά — ήπιο «3D» για να ξεχωρίζει */
/* 6/12/2026 Tony: «το λογότυπο στο τελευταίο κλιπ είναι θολό» → logo-hd.png: το ίδιο ακριβώς λογότυπο (ίδια σχήματα/χρώματα),
   σε διανυσματική ανακατασκευή 2304px, ώστε να είναι πεντακάθαρο. */
async function loadLogo() { LOGO = LOGO || await loadImage(path.join(ROOT, fs.existsSync(path.join(ROOT, 'logo-hd.png')) ? 'logo-hd.png' : 'logo.png')); return LOGO; }
function logo3d(ctx, cx, top, lw, depth = 3) {
  const lh = Math.round(LOGO.height * lw / LOGO.width), x = cx - lw / 2;
  const s = createCanvas(lw, lh), sc = s.getContext('2d');
  sc.drawImage(LOGO, 0, 0, lw, lh); sc.globalCompositeOperation = 'source-in'; sc.fillStyle = '#0b1d24'; sc.fillRect(0, 0, lw, lh);
  for (const [dx, dy] of [[-1, 0], [1, 0], [0, -1], [0, 1]]) ctx.drawImage(s, x + dx, top + dy);
  for (let k = depth; k >= 1; k--) ctx.drawImage(s, x + k, top + k);
  ctx.drawImage(LOGO, x, top, lw, lh);
  return top + lh;
}
async function base(f) {
  const c = createCanvas(W, H), ctx = c.getContext('2d');
  let g = ctx.createLinearGradient(0, 0, 0, 700); g.addColorStop(0, 'rgba(0,0,0,.55)'); g.addColorStop(1, 'rgba(0,0,0,0)'); ctx.fillStyle = g; ctx.fillRect(0, 0, W, 700);
  g = ctx.createLinearGradient(0, 900, 0, H); g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(.55, 'rgba(0,0,0,.55)'); g.addColorStop(1, 'rgba(0,0,0,.7)'); ctx.fillStyle = g; ctx.fillRect(0, 900, W, H - 900);
  await loadLogo(); logo3d(ctx, CX, SAFE.t, 420);
  return save(c, f);
}
module.exports = { loadLogo, logo3d, W, H, SAFE, CX, MAXW, GOLD, DARK, CACHE, OUT, ROOT, money, h, dl, wrap, fit, lines, pill, card, save, base, createCanvas, shadow, rr };
