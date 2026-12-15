#!/usr/bin/env python3
"""Ελληνική εκφώνηση (δωρεάν) + χρόνοι λέξεων για τους υπότιτλους.
1) Microsoft Edge TTS (φυσική φωνή, ακριβείς χρόνοι λέξεων) — με επαναλήψεις/παραλλαγές.
2) Αν αποτύχει: Google TTS ανά πρόταση, χρόνοι λέξεων κατ' αναλογία μήκους μέσα σε κάθε πρόταση.
Χρήση: tts.py κείμενο.txt έξοδος.mp3 λέξεις.json [φωνή]"""
import asyncio, json, sys, re, time, subprocess, os, tempfile
txt, mp3, js = sys.argv[1], sys.argv[2], sys.argv[3]
VOICE = sys.argv[4] if len(sys.argv) > 4 else 'el-GR-AthinaNeural'
TEXT = ' '.join(open(txt, encoding='utf8').read().split())


async def edge(voice, rate, boundary):
    import edge_tts
    kw = {'rate': rate} if rate else {}
    if boundary: kw['boundary'] = boundary
    c = edge_tts.Communicate(TEXT, voice, **kw)
    words, audio = [], bytearray()
    async for ch in c.stream():
        if ch['type'] == 'audio': audio += ch['data']
        elif ch['type'] in ('WordBoundary', 'SentenceBoundary'):
            words.append({'t': ch['text'], 's': ch['offset'] / 1e7, 'd': ch['duration'] / 1e7, 'k': ch['type']})
    if len(audio) < 2000: raise RuntimeError('χωρίς ήχο')
    return bytes(audio), words


def dur(f):
    return float(subprocess.check_output(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', f]))


def spread(chunks):
    """chunks: [(κείμενο, αρχή, διάρκεια)] → χρόνοι λέξεων κατ' αναλογία μήκους"""
    out = []
    for text, s, d in chunks:
        ws = text.split(); tot = sum(len(w) + 1 for w in ws) or 1; t = s
        for w in ws:
            wd = d * (len(w) + 1) / tot; out.append({'t': w, 's': t, 'd': wd * 0.9}); t += wd
    return out


def edge_try():
    for voice, rate, boundary in [(VOICE, '+6%', 'WordBoundary'), (VOICE, None, 'WordBoundary'), (VOICE, None, None),
                                  ('el-GR-NestorasNeural', None, 'WordBoundary'), (VOICE, None, 'SentenceBoundary')]:
        for attempt in range(3):
            try:
                audio, words = asyncio.run(edge(voice, rate, boundary))
                open(mp3, 'wb').write(audio)
                if any(w['k'] == 'WordBoundary' for w in words):
                    return [{'t': w['t'], 's': w['s'], 'd': w['d']} for w in words if w['k'] == 'WordBoundary']
                if words:
                    return spread([(w['t'], w['s'], w['d']) for w in words])
                return spread([(TEXT, 0.1, dur(mp3) - 0.2)])
            except Exception as e:
                print('edge-tts', voice, rate, boundary, attempt, str(e)[:120], file=sys.stderr); time.sleep(3 + attempt * 4)
    return None


def gtts_fallback():
    from gtts import gTTS
    sents = [s for s in re.split(r'(?<=[.;!?])\s+', TEXT) if s.strip()]
    d = tempfile.mkdtemp(); parts, chunks, t = [], [], 0.0
    for i, s in enumerate(sents):
        f = os.path.join(d, f'{i}.mp3'); gTTS(s, lang='el').save(f)
        w = os.path.join(d, f'{i}.wav')
        subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', f, '-af', 'silenceremove=start_periods=1:start_threshold=-45dB,areverse,silenceremove=start_periods=1:start_threshold=-45dB,areverse,atempo=1.12,apad=pad_dur=0.25',
                        '-ar', '48000', '-ac', '1', w], check=True)
        L = dur(w); chunks.append((s, t, L - 0.25)); parts.append(w); t += L
    lst = os.path.join(d, 'l.txt'); open(lst, 'w').write(''.join(f"file '{p}'\n" for p in parts))
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-f', 'concat', '-safe', '0', '-i', lst, '-c:a', 'libmp3lame', '-b:a', '192k', mp3], check=True)
    return spread(chunks)


words = edge_try()
if words is None:
    print('edge-tts απέτυχε — Google TTS', file=sys.stderr); words = gtts_fallback()
json.dump(words, open(js, 'w', encoding='utf8'), ensure_ascii=False)
