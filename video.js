/* Σύνθεση: 4 διαφορετικά αληθινά πλάνα (~3,4″) με crossfade, κείμενα επάνω, κλείσιμο τύπου Manessis (3″). v9 (6/12/2026 Tony): ΧΩΡΙΣ μουσική/ήχο. 15″. */
const { execFileSync } = require('child_process'), fs = require('fs'), path = require('path');
const XF = 0.4, FPS = 30, MAIN = 12.4, OUT = 3.0, DUR = MAIN + OUT - XF;
function make(bg, overlays, out, outro) {
  const args = ['-v', 'error', '-y'], fil = [], N = Math.min(4, bg.length), SEG = (MAIN + (N - 1) * XF) / N;
  bg.slice(0, N).forEach((s, i) => {
    args.push('-ss', String(s.ss || 0), '-stream_loop', '-1', '-t', String(SEG), '-i', s.file);
    fil.push(`[${i}:v]fps=${FPS},scale=1080:1920:force_original_aspect_ratio=increase:flags=lanczos,crop=1080:1920,setsar=1,trim=0:${SEG},setpts=PTS-STARTPTS,format=yuv420p[b${i}]`);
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
  args.push('-filter_complex', fil.join(';'), '-map', '[vout]', '-an', '-r', String(FPS),
    '-c:v', 'libx264', '-preset', 'medium', '-crf', '17', '-maxrate', '14M', '-bufsize', '28M', '-profile:v', 'high', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', out);
  execFileSync('ffmpeg', args, { stdio: ['ignore', 'ignore', 'pipe'], maxBuffer: 1 << 24 });
}
module.exports = { make, DUR, MAIN };
