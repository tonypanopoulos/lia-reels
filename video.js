/* Σύνθεση: 4 διαφορετικά αληθινά πλάνα (~3,4″) με crossfade, κείμενα επάνω, κλείσιμο τύπου Manessis (3″) και μουσική. 15″. */
const { execFileSync } = require('child_process'), fs = require('fs'), path = require('path');
const XF = 0.4, FPS = 30, MAIN = 12.4, OUT = 3.0, DUR = MAIN + OUT - XF;
function make(bg, overlays, out, outro, musIx) {
  const args = ['-v', 'error', '-y'], fil = [], N = Math.min(4, bg.length), SEG = (MAIN + (N - 1) * XF) / N;
  bg.slice(0, N).forEach((s, i) => {
    args.push('-ss', String(s.ss || 0), '-stream_loop', '-1', '-t', String(SEG), '-i', s.file);
    fil.push(`[${i}:v]fps=${FPS},scale=1080:1920:force_original_aspect_ratio=increase,crop=1080:1920,setsar=1,trim=0:${SEG},setpts=PTS-STARTPTS,format=yuv420p[b${i}]`);
  });
  let last = 'b0';
  for (let i = 1; i < N; i++) { fil.push(`[${last}][b${i}]xfade=transition=fade:duration=${XF}:offset=${(i * (SEG - XF)).toFixed(3)}[x${i}]`); last = `x${i}`; }
  let k = N;
  overlays.forEach((o, j) => {
    args.push('-loop', '1', '-framerate', String(FPS), '-t', String(MAIN), '-i', o.file);
    const en = Math.min(o.en, MAIN), fade = o.base ? '' : `,fade=t=in:st=${o.st}:d=0.35:alpha=1,fade=t=out:st=${en - 0.35}:d=0.35:alpha=1`;
    fil.push(`[${k}:v]format=rgba${fade}[o${j}]`);
    fil.push(`[${last}][o${j}]overlay=0:0${o.base ? '' : `:enable='between(t,${o.st},${en})'`}[v${j}]`);
    last = `v${j}`; k++;
  });
  args.push('-i', outro);
  fil.push(`[${last}]trim=0:${MAIN},setpts=PTS-STARTPTS,format=yuv420p[m]`);
  fil.push(`[${k}:v]fps=${FPS},scale=1080:1920,setsar=1,format=yuv420p[ou]`);
  fil.push(`[m][ou]xfade=transition=fade:duration=${XF}:offset=${MAIN - XF},trim=0:${DUR},setpts=PTS-STARTPTS[vout]`);
  /* μουσική Pixabay (royalty-free): κομμάτι με τη σειρά (γειτονικά reels = διαφορετικό κομμάτι) και διαφορετικό σημείο έναρξης */
  const MUS = fs.readdirSync(path.join(__dirname, 'music')).filter(f => /\.mp3$/i.test(f)).sort();
  const hsh = [...path.basename(out)].reduce((a, c) => (a * 31 + c.charCodeAt(0)) >>> 0, 7);
  const mf = path.join(__dirname, 'music', MUS[(musIx ?? hsh) % MUS.length]);
  let mdur = 60; try { mdur = parseFloat(execFileSync('ffprobe', ['-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', mf]).toString()) || 60; } catch (e) {}
  const room = Math.max(1, Math.floor(mdur - DUR - 4)), ss = 2 + (Math.floor(hsh / 7) % room);
  args.push('-ss', String(ss), '-t', String(DUR), '-i', mf);
  fil.push(`[${k + 1}:a]atrim=0:${DUR},asetpts=PTS-STARTPTS,afade=t=in:st=0:d=0.5,afade=t=out:st=${DUR - 1.6}:d=1.6,loudnorm=I=-14:TP=-1.5:LRA=11,aresample=44100[aout]`);
  args.push('-filter_complex', fil.join(';'), '-map', '[vout]', '-map', '[aout]', '-c:a', 'aac', '-b:a', '160k', '-shortest', '-r', String(FPS),
    '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '23', '-maxrate', '7M', '-bufsize', '14M', '-profile:v', 'high', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', out);
  execFileSync('ffmpeg', args, { stdio: ['ignore', 'ignore', 'pipe'], maxBuffer: 1 << 24 });
}
module.exports = { make, DUR, MAIN };
