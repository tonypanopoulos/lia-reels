#!/usr/bin/env python3
"""Βαθμός «κουνήματος» πλάνου (6/12/2026 Tony: όχι κουνημένα βίντεο — μόνο επαγγελματική κάμερα/drone).
Μετράει τη μετατόπιση κάθε καρέ (phase correlation) και κρατά μόνο το «τρεμούλιασμα»: απόκλιση από την ομαλή κίνηση.
Ομαλό pan/drone ≈ 0–0.3 · χειροκίνητο κινητό ≥ ~0.6.  Χρήση: shake.py αρχείο [δευτ.] → τυπώνει αριθμό."""
import sys, subprocess, numpy as np
f = sys.argv[1]; dur = sys.argv[2] if len(sys.argv) > 2 else '4'
W, H = 360, 640
raw = subprocess.run(['ffmpeg', '-v', 'error', '-ss', '0.3', '-t', dur, '-i', f, '-vf', f'fps=30,scale={W}:{H}:force_original_aspect_ratio=increase,crop={W}:{H},format=gray',
                      '-f', 'rawvideo', '-'], capture_output=True).stdout
n = len(raw) // (W * H)
if n < 10: print('9'); sys.exit()
fr = np.frombuffer(raw[:n * W * H], np.uint8).reshape(n, H, W).astype(np.float32)
win = np.outer(np.hanning(H), np.hanning(W))
def shift(a, b):
    A = np.fft.fft2((a - a.mean()) * win); B = np.fft.fft2((b - b.mean()) * win)
    R = A * np.conj(B); R /= np.abs(R) + 1e-6
    r = np.fft.ifft2(R).real; y, x = np.unravel_index(np.argmax(r), r.shape)
    def sub(c, m, L):  # υπο-εικονοστοιχειακή εκτίμηση (παραβολή)
        a, b, cc = c[(m - 1) % L], c[m], c[(m + 1) % L]; den = a - 2 * b + cc
        return 0.0 if abs(den) < 1e-9 else 0.5 * (a - cc) / den
    fx = x + sub(r[y, :], x, W); fy = y + sub(r[:, x], y, H)
    if fy > H / 2: fy -= H
    if fx > W / 2: fx -= W
    return fx, fy
d = np.array([shift(fr[i], fr[i + 1]) for i in range(n - 1)], dtype=float)
k = 9; ker = np.ones(k) / k
sm = np.stack([np.convolve(np.pad(d[:, j], k // 2, mode='edge'), ker, 'valid') for j in range(2)], 1)
print(round(float(np.mean(np.hypot(*(d - sm).T))), 3))
