#!/usr/bin/env python3
"""Ελληνική εκφώνηση (Microsoft Edge TTS, δωρεάν) + χρόνοι λέξεων για τους υπότιτλους.
Χρήση: tts.py κείμενο.txt έξοδος.mp3 λέξεις.json [φωνή]"""
import asyncio, json, sys, edge_tts
txt, mp3, js = sys.argv[1], sys.argv[2], sys.argv[3]
VOICE = sys.argv[4] if len(sys.argv) > 4 else 'el-GR-AthinaNeural'
TEXT = ' '.join(open(txt, encoding='utf8').read().split())

async def main():
    c = edge_tts.Communicate(TEXT, VOICE, rate='+6%', boundary='WordBoundary')
    words = []
    with open(mp3, 'wb') as f:
        async for ch in c.stream():
            if ch['type'] == 'audio':
                f.write(ch['data'])
            elif ch['type'] == 'WordBoundary':
                words.append({'t': ch['text'], 's': ch['offset'] / 1e7, 'd': ch['duration'] / 1e7})
    json.dump(words, open(js, 'w', encoding='utf8'), ensure_ascii=False)

asyncio.run(main())
