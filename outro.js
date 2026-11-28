/* 27/11/2026 Tony: κλείσιμο ΑΚΡΙΒΩΣ σαν του Manessis — οθόνη brand με διαβάθμιση, το λογότυπο «σχεδιάζεται»
   (η υδρόγειος γράφεται κυκλικά, μετά εμφανίζεται το LIA'S TRAVEL) και μένει στο τέλος. Χωρίς «Κλείστε θέση».
   Φτιάχνει μία φορά καρέ PNG (30fps) στο cache/outro/ και τα ξαναχρησιμοποιούν όλα τα reels. */
const fs = require('fs'), path = require('path');
const R = require('./render');
const { execFileSync } = require('child_process');
const FPS = 30, LEN = 3.0, DIR = path.join(R.CACHE, 'outro-v3'), MP4 = path.join(R.CACHE, 'outro-v3.mp4');
const ease = x => x <= 0 ? 0 : x >= 1 ? 1 : 1 - Math.pow(1 - x, 3);
const clamp = (a, b, t) => Math.max(0, Math.min(1, (t - a) / (b - a)));
async function build() {
  const LOGO = await R.loadLogo();
  if (fs.existsSync(MP4) && fs.statSync(MP4).size > 10000) return MP4;
  fs.mkdirSync(DIR, { recursive: true });
  const W = R.W, H = R.H, CX = R.CX;
  /* χωρισμός λογότυπου: υδρόγειος (πάνω) / LIA'S TRAVEL (κάτω) — βρίσκουμε την κενή γραμμή ανάμεσα */
  const sc = R.createCanvas(LOGO.width, LOGO.height), sx = sc.getContext('2d'); sx.drawImage(LOGO, 0, 0);
  const px = sx.getImageData(0, 0, LOGO.width, LOGO.height).data;
  const rowEmpty = y => { for (let x = 0; x < LOGO.width; x++) if (px[(y * LOGO.width + x) * 4 + 3] > 20) return false; return true; };
  let split = Math.round(LOGO.height * .6); for (let y = Math.round(LOGO.height * .45); y < LOGO.height * .8; y++) if (rowEmpty(y)) { split = y; break; }
  const lw = 780, k = lw / LOGO.width, lh = LOGO.height * k, top = 900 - lh / 2, x0 = CX - lw / 2;
  const iconH = split * k, gcx = CX, gcy = top + iconH / 2;
  const N = Math.round(LEN * FPS);
  for (let i = 0; i < N; i++) {
    const t = i / FPS, c = R.createCanvas(W, H), ctx = c.getContext('2d');
    /* φόντο: διαβάθμιση στα χρώματα του brand (σκούρο τυρκουάζ), μπαίνει με fade πάνω στο πλάνο */
    const g = ctx.createLinearGradient(0, 0, 0, H); g.addColorStop(0, '#0a5562'); g.addColorStop(.55, '#062f38'); g.addColorStop(1, '#031a20');
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    /* 1) η υδρόγειος «σχεδιάζεται» κυκλικά */
    const p1 = ease(clamp(.35, 1.35, t));
    if (p1 > 0) {
      ctx.save(); if (p1 < .999) { ctx.beginPath(); ctx.moveTo(gcx, gcy); ctx.arc(gcx, gcy, 2000, -Math.PI / 2, -Math.PI / 2 + p1 * Math.PI * 2); ctx.closePath(); ctx.clip(); }
      ctx.drawImage(LOGO, 0, 0, LOGO.width, split, x0, top, lw, iconH); ctx.restore();
    }
    /* 2) LIA'S TRAVEL αποκαλύπτεται από αριστερά προς δεξιά με ελαφριά άνοδο */
    const p2 = ease(clamp(1.2, 1.95, t));
    if (p2 > 0) {
      const dy = (1 - p2) * 24;
      ctx.save(); ctx.beginPath(); ctx.rect(x0 - 10, top + iconH - 10, (lw + 20) * p2, lh); ctx.clip(); ctx.globalAlpha = Math.min(1, p2 * 1.5);
      ctx.drawImage(LOGO, 0, split, LOGO.width, LOGO.height - split, x0, top + iconH + dy, lw, lh - iconH); ctx.restore();
    }
    /* 3) διακριτικά το site από κάτω */
    const p3 = ease(clamp(1.9, 2.35, t));
    if (p3 > 0) { ctx.globalAlpha = p3; ctx.fillStyle = '#ffffff'; ctx.textAlign = 'center'; ctx.font = '40px LS'; ctx.fillText('liastravel.com', CX, top + lh + 120); ctx.globalAlpha = 1; }
    R.save(c, path.join(DIR, String(i).padStart(3, '0') + '.png'));
  }
  execFileSync('ffmpeg', ['-v', 'error', '-y', '-framerate', String(FPS), '-i', path.join(DIR, '%03d.png'), '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '18', '-pix_fmt', 'yuv420p', MP4]);
  return MP4;
}
module.exports = build;
