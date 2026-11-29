/* Έλεγχος: φύλλα επισκόπησης (contact sheets) με 4 καρέ από τα πλάνα κάθε εκδρομής + τίτλο, για οπτικό έλεγχο ταιριάσματος. */
const fs = require('fs'), path = require('path'), { execFileSync } = require('child_process');
const { createCanvas, loadImage, GlobalFonts } = require('@napi-rs/canvas');
GlobalFonts.registerFromPath('/usr/share/fonts/truetype/noto/NotoSans-Bold.ttf', 'B');
const feed = JSON.parse(fs.readFileSync('feed.json', 'utf8'));
const OUT = 'probe'; fs.mkdirSync(OUT + '/f', { recursive: true });
const tours = fs.existsSync('tools/picks.json') ? JSON.parse(fs.readFileSync('tools/picks.json', 'utf8')) : feed.tours.filter(t => (t.clips || []).length >= 3);
const lines = tours.map((t, i) => `${i}\t${t.id || ''}\t${t.title}\t${t.clips.slice(0, 4).map(u => (u.match(/video-files\/(\d+)/) || [])[1]).join(',')}`);
fs.writeFileSync(OUT + '/tours.tsv', lines.join('\n'));
const jobs = [];
tours.forEach((t, i) => t.clips.slice(0, 4).forEach((u, k) => jobs.push([u, `${OUT}/f/${i}_${k}.jpg`])));
fs.writeFileSync('jobs.txt', jobs.map(j => j.join(' ')).join('\n'));
execFileSync('bash', ['-c', `cat jobs.txt | xargs -P 24 -n 2 sh -c 'ffmpeg -v error -y -ss 2 -i "$0" -frames:v 1 -vf scale=96:170:force_original_aspect_ratio=increase,crop=96:170 "$1" || true'`], { stdio: 'inherit' });
(async () => {
  const PER = 12, CW = 4 * 98 + 6, CH = 170 + 26;
  for (let s = 0; s * PER < tours.length; s++) {
    const c = createCanvas(CW * 3, CH * 4), x = c.getContext('2d'); x.fillStyle = '#111'; x.fillRect(0, 0, c.width, c.height);
    for (let j = 0; j < PER; j++) {
      const i = s * PER + j; if (i >= tours.length) break;
      const ox = (j % 3) * CW, oy = Math.floor(j / 3) * CH;
      x.fillStyle = '#ff0'; x.font = '13px B'; x.fillText(`${i}. ${tours[i].title}`.slice(0, 48), ox + 3, oy + 16);
      for (let k = 0; k < 4; k++) { const f = `${OUT}/f/${i}_${k}.jpg`; if (fs.existsSync(f)) try { x.drawImage(await loadImage(f), ox + 3 + k * 98, oy + 22); } catch (e) {} }
    }
    fs.writeFileSync(`${OUT}/sheet-${String(s).padStart(2, '0')}.jpg`, c.toBuffer('image/jpeg', 80));
  }
  console.log('sheets', Math.ceil(tours.length / PER));
})();
