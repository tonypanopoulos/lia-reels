#!/usr/bin/env python3
"""Lia's Travel Studio: καρουζέλ, story και reel για κάθε εκδρομή, με ίδια εμφάνιση.

Φωτογραφίες και πλάνα μπαίνουν ΜΟΝΟ από το lib.json: έχουν ελεγχθεί ένα-ένα με το μάτι ότι δείχνουν το σωστό μέρος.
Χρήση:  studio.py car  <id> …     → out/<id>-car-1..5.jpg (1080x1350), out/<id>-tt-1..5.jpg (1080x1920, η 1 είναι και story)
        studio.py reel <id> …     → out/<id>-reel.mp4 (1080x1920, περίπου 20 δευτερόλεπτα)
"""
import json, os, re, subprocess, sys, unicodedata, hashlib
from PIL import Image, ImageDraw, ImageFont, ImageFilter, ImageOps, ImageEnhance

ROOT = os.path.dirname(os.path.abspath(__file__))
CACHE, OUT = os.path.join(ROOT, 'cache'), os.environ.get('OUT', os.path.join(ROOT, 'out'))
W, H, FPS = 1080, 1920, 30
GOLD, WHITE = '#ffc65c', '#ffffff'
ACC = ['Ιανουάριο', 'Φεβρουάριο', 'Μάρτιο', 'Απρίλιο', 'Μάιο', 'Ιούνιο', 'Ιούλιο', 'Αύγουστο', 'Σεπτέμβριο', 'Οκτώβριο', 'Νοέμβριο', 'Δεκέμβριο']
GEN = ['Ιανουαρίου', 'Φεβρουαρίου', 'Μαρτίου', 'Απριλίου', 'Μαΐου', 'Ιουνίου', 'Ιουλίου', 'Αυγούστου', 'Σεπτεμβρίου', 'Οκτωβρίου', 'Νοεμβρίου', 'Δεκεμβρίου']


def sh(*a, timeout=900):
    r = subprocess.run([str(x) for x in a], capture_output=True, text=True, timeout=timeout)
    if r.returncode:
        open('/tmp/err.txt', 'w').write(r.stderr); raise RuntimeError(f'{a[0]}: {r.stderr[-500:]}')
    return r.stdout


def dl(url, ext):
    os.makedirs(CACHE, exist_ok=True)
    f = os.path.join(CACHE, hashlib.md5(url.encode()).hexdigest()[:16] + ext)
    if not (os.path.exists(f) and os.path.getsize(f) > 20000):
        sh('curl', '-sfL', '--retry', '3', '-m', '600', '-A', 'Mozilla/5.0 LiasTravelStudio', '-o', f + '.part', url)
        os.replace(f + '.part', f)
    return f


_F = {}
def font(size, wght):
    if (size, wght) not in _F:
        f = ImageFont.truetype(os.path.join(ROOT, 'font', 'OpenSans.ttf'), size)
        f.set_variation_by_axes([wght if b'eight' in a['name'] else a['default'] for a in f.get_variation_axes()])
        _F[size, wght] = f
    return _F[size, wght]


def upper(s):
    """Κεφαλαία χωρίς τόνους (κρατά τα διαλυτικά: ΤΑΪΛΑΝΔΗ)."""
    s = unicodedata.normalize('NFD', s).replace('\u0301', '')
    return unicodedata.normalize('NFC', s).upper()


def tie(s):
    """Κρατά ενωμένα ονόματα και ημερομηνίες όταν αλλάζει η γραμμή (Χόι Αν, 14 Μαρτίου)."""
    nb = '\u00a0'
    s = re.sub(r'(\d) (?=[Α-Ω][α-ωίϊΐόάέύϋΰήώ]+ου)', r'\1' + nb, s)
    return re.sub('Χονγκ Κονγκ|Χόι Αν|Νιν Μπιν|Πι Πι|Ελ Νίδο|Κο Σαμούι|Άνγκορ Βατ|Πνομ Πενχ|Τάνα Λοτ|Ταζ Μαχάλ|Τσιάνγκ Ράι|Κουάνγκ Σι|Σαιν Μόριτζ|Όρος Φούτζι|Σινικό Τείχος|Φατεχπούρ Σικρί|Κόλπος Χαλόνγκ|Λίμνη \\w+|της Κίνας|της Τίγρης|του Ρήνου', lambda m: m[0].replace(' ', nb), s)


def wrap(s, f, maxw):
    L = []
    for w in tie(s).split(' '):  # το αδιάσπαστο κενό κρατά ενωμένα ονόματα όπως «Χόι Αν»
        if L and f.getlength(L[-1] + ' ' + w) <= maxw:
            L[-1] += ' ' + w
        else:
            L.append(w)
    return L


def fit(s, start, low, wght, maxw, lines):
    for z in range(start, low - 1, -2):
        f = font(z, wght); L = wrap(s, f, maxw)
        if len(L) <= lines and all(f.getlength(x) <= maxw for x in L):
            return z, L
    return low, wrap(s, font(low, wght), maxw)


# ── κείμενα ─────────────────────────────────────────────────────────────────
def dates_text(ds):
    ds = sorted(set(ds)); g = []
    for d in ds:
        y, m, x = map(int, d.split('-'))
        if g and g[-1][0] == (y, m): g[-1][1].append(x)
        else: g.append(((y, m), [x]))
    if len(ds) == 1:
        return f'Αναχώρηση {g[0][1][0]} {GEN[g[0][0][1]-1]}'
    parts = [', '.join(map(str, x)) + ' ' + GEN[k[1]-1] for k, x in g]
    s = 'Αναχωρήσεις ' + (', '.join(parts[:-1]) + ' και ' + parts[-1] if len(parts) > 1 else parts[0])
    if len(ds) <= 3 and len(s) <= 46:
        return s
    if len(g) == 1:
        return 'Αναχωρήσεις τον ' + ACC[g[0][0][1]-1]
    a, b = g[0][0], g[-1][0]
    if len(g) == 2:
        return f'Αναχωρήσεις {ACC[a[1]-1]} και {ACC[b[1]-1]}'
    return f'Αναχωρήσεις {ACC[a[1]-1]} έως {ACC[b[1]-1]}'


def dur_text(s):
    s = (s or '').strip()
    if re.match(r'^1\s*ήμερη', s) or 'ονοήμερ' in s: return 'Μονοήμερη'
    m = re.match(r'^(\d+)\s*ή\s*(\d+)', s)
    return f'{m[1]} ή {m[2]} ημέρες' if m else s


def price_text(t):
    p = f"{int(round(t['price'])):,}".replace(',', '.') + '€'
    tail = ' ' + t.get('air', 'με φόρους') if t.get('kind') == 'Αεροπορικώς' else ' το άτομο'
    return ('από ' if t.get('varies') else '') + p + tail


def info_line(t):
    d = dur_text(t.get('dur')); p = price_text(t)
    return f'{d}, {p}' if d else p[0].upper() + p[1:]


# ── εικόνες ─────────────────────────────────────────────────────────────────
_LOGO = None
def logo(w):
    global _LOGO
    _LOGO = _LOGO or Image.open(os.path.join(ROOT, 'logo-white.png')).convert('RGBA')
    return _LOGO.resize((w, round(_LOGO.height * w / _LOGO.width)), Image.LANCZOS)


def layer(size, items, top, cx, maxw=880):
    """items: ('logo', πλάτος, κενό) ή (κείμενο, αρχικό μέγεθος, ελάχιστο, βάρος, χρώμα, γραμμές, διάστιχο, κενό)."""
    t = Image.new('RGBA', size, (0, 0, 0, 0)); g = ImageDraw.Draw(t); y = top
    for it in items:
        if it[0] == 'logo':
            l = logo(it[1]); t.paste(l, (int(cx - l.width / 2), int(y)), l); y += l.height + it[2]; continue
        s, z0, zl, wg, col, n, lh, gap = it
        z, L = fit(s, z0, zl, wg, maxw, n); f = font(z, wg)
        for x in L:
            g.text((cx, y), x, font=f, fill=col, anchor='ma'); y += z * lh
        y += gap
    a = t.getchannel('A')
    out = Image.new('RGBA', size, (0, 0, 0, 0))
    for blur, k in ((16, .55), (4, .55)):
        s = Image.new('RGBA', size, (4, 14, 24, 0)); s.putalpha(a.filter(ImageFilter.GaussianBlur(blur)).point(lambda v: int(min(255, v * k * 1.5)))); out.alpha_composite(s, (0, 2))
    out.alpha_composite(t)
    return out, int(y)


def photo(ph, w, h):
    """Κόβει στο ζητούμενο σχήμα χωρίς μεγέθυνση πάνω από 1:1,15· κρατά περισσότερο ουρανό πάνω για το κείμενο."""
    pid = ph[0]; box = ph[3] if len(ph) > 3 else None
    f = dl(f'https://images.pexels.com/photos/{pid}/pexels-photo-{pid}.jpeg?cs=srgb&fm=jpg&w=3000', '.jpg')
    im = ImageOps.exif_transpose(Image.open(f)).convert('RGB'); iw, ih = im.size
    s = min(iw / w, ih / h); cw, ch = w * s, h * s
    fx, fy = box or (.5, .4)
    x = max(0, min(iw * fx - cw / 2, iw - cw)); y = max(0, min(ih * fy - ch / 2, ih - ch))
    return im.resize((w, h), Image.LANCZOS, box=(x, y, min(iw, x + cw), min(ih, y + ch)))


def shade(im, y_end, strong):
    """Απαλή σκίαση πάνω, τόση όση χρειάζεται για να διαβάζεται το κείμενο: δυνατότερη σε φωτεινό ουρανό."""
    w, h = im.size
    top = im.crop((int(w * .15), 0, int(w * .85), max(10, y_end))).convert('L').resize((1, 1), Image.BOX).getpixel((0, 0))
    k = min(.66, max(.16, (top - 60) / 250 + (.12 if strong else .02)))
    m = Image.new('L', (1, h)); e = min(h, y_end + 260)
    m.putdata([int(255 * k * (1 if y < y_end * .75 else max(0, 1 - (y - y_end * .75) / (e - y_end * .75)))) for y in range(h)])
    return Image.composite(Image.new('RGB', im.size, (6, 22, 40)), im, m.resize(im.size))


def cover_items(t, p):
    L = [('logo', 230, 40)]
    if p.get('kick'): L.append((p['kick'], 46, 36, 700, WHITE, 1, 1.25, 6))
    L.append((upper(tie(p['big'])), 150, 78, 850, WHITE, 2, 1.12, 26))
    if p.get('sub'): L.append((p['sub'], 44, 36, 600, WHITE, 2, 1.32, 16))
    L.append((dates_text(t['dates']), 42, 34, 700, GOLD, 2, 1.32, 4))
    L.append((info_line(t), 42, 34, 600, WHITE, 1, 1.32, 0))
    return L


def carousel(t, p):
    os.makedirs(OUT, exist_ok=True); files = []
    for n, (cap, ph) in enumerate(p['slides'], 1):
        for tag, h, top in (('car', 1350, 96), ('tt', 1920, 250)):
            items = cover_items(t, p) if n == 1 else ([(cap, 70, 48, 750, WHITE, 2, 1.25, 0)] if cap else [])
            im = photo(ph, W, h)
            if items:
                ly, y = layer((W, h), items, top if n == 1 else top + 40, W // 2 if tag == 'car' else 520)
                im = shade(im, y + (90 if n == 1 else 0), n == 1).convert('RGBA'); im.alpha_composite(ly); im = im.convert('RGB')
            f = os.path.join(OUT, f"{t['id']}-{tag}-{n}.jpg")
            im.save(f, quality=88, subsampling=0, optimize=True); files.append(f)
    return files


# ── reel ────────────────────────────────────────────────────────────────────
def probe(f):
    o = sh('ffprobe', '-v', 'error', '-select_streams', 'v:0', '-show_entries', 'stream=width,height:format=duration', '-of', 'csv=p=0', f).split()
    w, h = map(int, o[0].split(',')[:2]); return w, h, float(o[1])


def outro():
    f = os.path.join(CACHE, 'outro-v6.mp4')
    if os.path.exists(f): return f
    d = os.path.join(CACHE, 'outro'); os.makedirs(d, exist_ok=True)
    g = Image.new('RGB', (1, H)); a, b, c = (10, 85, 98), (6, 47, 56), (3, 26, 32)
    mix = lambda p, q, k: tuple(int(x + (y - x) * k) for x, y in zip(p, q))
    g.putdata([mix(a, b, y / H / .55) if y / H < .55 else mix(b, c, (y / H - .55) / .45) for y in range(H)]); bg = g.resize((W, H))
    L = logo(820); al = L.getchannel('A'); rows = [al.crop((0, y, L.width, y + 1)).getbbox() is None for y in range(L.height)]
    sp = next((y for y in range(int(L.height * .45), int(L.height * .85)) if rows[y]), int(L.height * .62))
    icon, word = L.crop((0, 0, L.width, sp)), L.crop((0, sp, L.width, L.height)); x0, y0 = (W - L.width) // 2, 900 - L.height // 2
    ease = lambda x: 1 - (1 - min(1, max(0, x))) ** 3
    for i in range(int(2.8 * FPS)):
        t = i / FPS; im = bg.copy(); p = ease((t - .25) / .9)
        if p > 0:
            m = Image.new('L', icon.size, 0); r = icon.width * 2; cx, cy = icon.width / 2, icon.height / 2
            ImageDraw.Draw(m).pieslice((cx - r, cy - r, cx + r, cy + r), -90, -90 + 360 * p, fill=255)
            im.paste(icon, (x0, y0), Image.composite(icon.getchannel('A'), Image.new('L', icon.size, 0), m))
        q = ease((t - .95) / .75)
        if q > 0:
            k = word.getchannel('A').point(lambda v: int(v * q)); im.paste(word, (x0, int(y0 + sp + (1 - q) * 26)), k)
        im.save(f'{d}/{i:03d}.png', compress_level=1)
    sh('ffmpeg', '-v', 'error', '-y', '-framerate', FPS, '-i', d + '/%03d.png', '-c:v', 'libx264', '-crf', '15', '-pix_fmt', 'yuv420p', f)
    return f


def reel(t, p, music=None):
    """Άνοιγμα με τον προορισμό, ένα πλάνο ανά στάση με το όνομά της, τέλος με αναχωρήσεις και τιμή, λογότυπο."""
    os.makedirs(OUT, exist_ok=True); X = .4; clips = []
    for cap, v in p['clips']:
        f = dl(v[1], '.mp4'); w, h, d = probe(f)
        if d >= 3 and min(w, h) >= 1080: clips.append((cap, f, w, h, d))
    if len(clips) < 5: raise RuntimeError(f'λίγα πλάνα: {len(clips)}')
    n = len(clips); D = [3.3] + [2.7] * (n - 2) + [3.9]; tmp = os.path.join(CACHE, f"r{t['id']}"); os.makedirs(tmp, exist_ok=True)
    a = ['ffmpeg', '-v', 'error', '-y']; fl = []; st = 0; starts = []
    for i, (cap, f, w, h, d) in enumerate(clips):
        L = D[i]; ss = max(0, min(1.0, d - L - .1)); a += ['-ss', f'{ss:.2f}', '-t', f'{min(L, d - ss):.3f}', '-i', f]
        slow = max(1, L / (d - ss)) if d - ss < L else 1
        fl.append(f'[{i}:v]setpts=(PTS-STARTPTS)*{slow:.4f},fps={FPS},scale={W}:{H}:force_original_aspect_ratio=increase:flags=lanczos,crop={W}:{H},setsar=1,'
                  f'eq=saturation=1.06:contrast=1.03,tpad=stop_mode=clone:stop_duration=1,trim=0:{L},setpts=PTS-STARTPTS,format=yuv420p,settb=1/{FPS}[c{i}]')
        starts.append(st); st += L - X
    last = 'c0'
    for i in range(1, n):
        fl.append(f'[{last}][c{i}]xfade=transition=fade:duration={X}:offset={starts[i]:.3f}[x{i}]'); last = f'x{i}'
    main = starts[-1] + D[-1]; k = n
    texts = []
    for i, (cap, *_) in enumerate(clips):
        if i == 0:
            it = ([(p['kick'], 50, 40, 700, WHITE, 1, 1.25, 4)] if p.get('kick') else []) + [(upper(tie(p['big'])), 140, 76, 850, WHITE, 2, 1.1, 14)]
            if dur_text(t.get('dur')): it.append((dur_text(t['dur']) + (' εκδρομή' if dur_text(t['dur']).endswith('μερη') else ''), 52, 40, 600, WHITE, 1, 1.3, 0))
        elif i == n - 1:
            it = [(dates_text(t['dates']), 58, 42, 750, GOLD, 2, 1.28, 12), (price_text(t)[0].upper() + price_text(t)[1:], 64, 46, 800, WHITE, 1, 1.25, 0)]
        else:
            it = [(cap, 76, 50, 800, WHITE, 2, 1.22, 0)] if cap else []
        if it: texts.append((i, it))
    for i, it in texts:
        ly, y = layer((W, H), it, 330, 520, 820)
        sd = Image.new('RGBA', (W, H), (4, 16, 28, 0)); m = Image.new('L', (1, H))
        m.putdata([int(96 * (1 if q < y else max(0, 1 - (q - y) / 420) ** 1.3)) for q in range(H)]); sd.putalpha(m.resize((W, H)))
        sd.alpha_composite(ly); f = f'{tmp}/t{i}.png'; sd.save(f, compress_level=1)
        s0, e0 = starts[i] + (.25 if i else .15), starts[i] + D[i] - (X if i < n - 1 else .1)
        a += ['-loop', '1', '-framerate', FPS, '-t', f'{main:.2f}', '-i', f]
        fl.append(f'[{k}:v]format=rgba,fade=t=in:st={s0:.2f}:d=0.35:alpha=1,fade=t=out:st={e0-.3:.2f}:d=0.3:alpha=1[o{i}]')
        fl.append(f"[{last}][o{i}]overlay=0:0:enable='between(t,{s0:.2f},{e0:.2f})'[y{i}]"); last = f'y{i}'; k += 1
    a += ['-i', outro()]; total = main + 2.8 - X
    fl.append(f'[{last}]trim=0:{main:.3f},setpts=PTS-STARTPTS,fps={FPS},settb=1/{FPS},format=yuv420p[mm];[{k}:v]fps={FPS},settb=1/{FPS},format=yuv420p[oo];[mm][oo]xfade=transition=fade:duration={X}:offset={main-X:.3f}[v]')
    maps = ['-map', '[v]']; k += 1
    if music:
        a += ['-i', music]; fl.append(f'[{k}:a]atrim=0:{total:.2f},loudnorm=I=-16:TP=-1.5,aresample=48000,afade=t=in:d=0.4,afade=t=out:st={total-2:.2f}:d=2[au]'); maps += ['-map', '[au]', '-c:a', 'aac', '-b:a', '192k']
    out = os.path.join(OUT, f"{t['id']}-reel.mp4")
    sh(*a, '-filter_complex', ';'.join(fl), *maps, '-r', FPS, '-c:v', 'libx264', '-preset', os.environ.get('PRESET', 'medium'), '-crf', '18', '-maxrate', '14M', '-bufsize', '28M',
       '-profile:v', 'high', '-pix_fmt', 'yuv420p', '-movflags', '+faststart', '-t', f'{total:.3f}', out, timeout=1800)
    return out


if __name__ == '__main__':
    mode, ids = sys.argv[1], sys.argv[2:]
    T = json.load(open(os.environ.get('TOURS', 'tours.json'))); P = json.load(open(os.environ.get('PLAN', 'plan.json')))
    M = [l.strip() for l in open(os.path.join(ROOT, '..', 'music.txt')) if l.strip()]; bad = 0
    for i in ids:
        try:
            if mode == "car":
                if P[i].get("slides"): carousel(T[i], P[i])
            elif not P[i].get("clips"): continue
            else: reel(T[i], P[i], dl(M[int(i) % len(M)], '.mp3'))
            print('OK', mode, i, flush=True)
        except Exception as e:
            bad += 1; print('ERR', mode, i, str(e)[:500], flush=True)
    sys.exit(1 if bad == len(ids) and ids else 0)
