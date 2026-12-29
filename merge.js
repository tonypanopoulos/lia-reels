/* Ενώνει τα αποτελέσματα όλων των παράλληλων jobs σε manifest.json (τι reel υπάρχει, για ποια ημερομηνία/τιμή) */
const fs = require('fs'), path = require('path');
const feed = JSON.parse(fs.readFileSync('feed.json', 'utf8'));
const prev = fs.existsSync('prev.json') ? JSON.parse(fs.readFileSync('prev.json', 'utf8')) : {};
const svcs = JSON.parse(fs.readFileSync('services.json', 'utf8'));
const OFF = process.env.TOURS === 'off';   /* 29/12/2026 Tony: χωρίς reels εκδρομών μέχρι να εγκριθούν τα καινούργια· τα παλιά αρχεία μένουν στο release ως αντίγραφο */
const want = new Set([...svcs.map(s => 'svc-' + s.slug + '-reel.mp4'), ...(OFF ? [] : feed.tours).map(t => t.id + '-reel.mp4')]);
const man = {};
for (const [k, v] of Object.entries(prev)) if (want.has(k)) man[k] = v;          /* αμετάβλητα: μένουν όπως είναι */
for (const f of fs.readdirSync('out').filter(f => /^done-\d+\.json$/.test(f))) Object.assign(man, JSON.parse(fs.readFileSync(path.join('out', f), 'utf8')));
for (const k of Object.keys(man)) if (!fs.existsSync(path.join('out', k)) && !prev[k]) delete man[k];
fs.writeFileSync('manifest.json', JSON.stringify(man));
fs.writeFileSync('removed.txt', Object.keys(prev).filter(k => !man[k] && !(OFF && /^\d+-reel\.mp4$/.test(k))).join('\n'));
console.log('manifest', Object.keys(man).length, 'νέα/αλλαγμένα', fs.readdirSync('out').filter(f => f.endsWith('.mp4')).length, 'αφαιρέθηκαν', Object.keys(prev).filter(k => !man[k]).length);
