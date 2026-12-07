#!/usr/bin/env python3
"""Lia's Travel — λεζάντες Instagram/Facebook για κάθε reel εκδρομής (7/12/2026, Tony).
Ύφος Manessis: 1 πρόταση ατμόσφαιρας, μετά Αναχωρήσεις / Διάρκεια / Τελική τιμή, επικοινωνία, λίγα hashtags.
Κανόνες: μόνο ελληνικά, ΠΟΤΕ «από» πριν την τιμή, «Το Lia's Travel» (ουδέτερο), λίγα emoji μόνο ως κουκκίδες.
Χρήση: python3 tools/captions.py feed.json > captions.json   (κλειδί = "<id>-reel.mp4")
"""
import json, re, sys, hashlib, unicodedata

PHONE = '27420 20555'
MS = ['Ιανουάριο', 'Φεβρουάριο', 'Μάρτιο', 'Απρίλιο', 'Μάιο', 'Ιούνιο', 'Ιούλιο', 'Αύγουστο', 'Σεπτέμβριο', 'Οκτώβριο', 'Νοέμβριο', 'Δεκέμβριο']

# μία πρόταση ατμόσφαιρας ανά εποχή/περίοδο — διαλέγεται σταθερά ανά εκδρομή (ίδια λεζάντα σε κάθε εκτέλεση)
OPEN = {
    'christmas': [
        'Γιορτινές μέρες με φώτα, στολισμένους δρόμους και χειμωνιάτικη ατμόσφαιρα.',
        'Ζήστε τις γιορτές αλλιώς, σε ένα ταξίδι γεμάτο φώτα και γιορτινή διάθεση.',
        'Χριστούγεννα και Πρωτοχρονιά σε έναν προορισμό που γιορτάζει μαζί σας.',
    ],
    'winter': [
        'Χειμωνιάτικη απόδραση με εικόνες που μένουν για πάντα.',
        'Ο χειμώνας έχει τη δική του γοητεία — ζήστε τη από κοντά.',
    ],
    'easter': [
        'Πάσχα σε ταξίδι, με ανοιξιάτικη διάθεση και εικόνες που μένουν αξέχαστες.',
        'Γιορτάστε το Πάσχα σε έναν προορισμό που θα θυμάστε για καιρό.',
    ],
    'spring': [
        'Ανοιξιάτικο ταξίδι με ήπιο καιρό, χρώματα και ανθισμένα τοπία.',
        'Άνοιξη: η ιδανική εποχή για να γνωρίσετε από κοντά έναν μοναδικό προορισμό.',
    ],
    'summer': [
        'Καλοκαιρινό ταξίδι με ήλιο, μεγάλες μέρες και αξέχαστες εικόνες.',
        'Καλοκαίρι σε έναν προορισμό που αξίζει να ζήσετε από κοντά.',
    ],
    'autumn': [
        'Φθινοπωρινό ταξίδι με ήπιο καιρό, χρώματα και λιγότερο κόσμο.',
        'Το φθινόπωρο αποκαλύπτει την πιο όμορφη πλευρά του προορισμού.',
    ],
    '': [
        'Ένα οργανωμένο ταξίδι με όλα φροντισμένα, για να απολαύσετε μόνο τη διαδρομή.',
        'Ανακαλύψτε έναν μοναδικό προορισμό με ασφάλεια και άνεση, σε οργανωμένη εκδρομή.',
        'Ένα ταξίδι γεμάτο εικόνες, ιστορία και εμπειρίες που μένουν αξέχαστες.',
    ],
}
FEST = re.compile(r'Χριστο[υύ]γ|Πρωτοχρον|Θεοφ[αά]ν|Γιορτ|Εορτασ|Ρεβεγι', re.I)


def season(t):
    if FEST.search(t['title']):
        return 'christmas'
    if re.search(r'Π[αά]σχα|Πασχαλ', t['title'], re.I):
        return 'easter'
    # εποχή μόνο όπου τη δίνει το site (Ευρώπη/Μέση Ανατολή/Ελλάδα) και μόνο αν όλες οι αναχωρήσεις είναι στην ίδια εποχή
    if not t.get('season'):
        return ''
    ss = {('winter' if m in (12, 1, 2) else 'spring' if m <= 5 else 'summer' if m <= 8 else 'autumn')
          for m in (int(d[5:7]) for d in t.get('dates') or [] if len(d) >= 7)}
    return t['season'] if len(ss) <= 1 else ''


def pick(lst, key):
    return lst[int(hashlib.md5(str(key).encode()).hexdigest(), 16) % len(lst)]


def tag(s):
    s = re.sub(r'[^\w]', '', s.replace(' ', ''), flags=re.U)
    return '#' + s if len(s) >= 3 else ''


def strip_tonos(s):
    return ''.join(c for c in unicodedata.normalize('NFD', s) if unicodedata.category(c) != 'Mn')


def caption(t):
    title = t['title'].strip()
    s = season(t)
    lines = [title, '', pick(OPEN.get(s) or OPEN[''], t['id']), '']
    d = re.sub(r'^Αναχ(ώρηση|ωρήσεις)\s*', '', t.get('date') or '').strip()
    many = len(t.get('dates') or []) > 1 or '·' in d or ',' in d
    if len(t.get('dates') or []) > 4:   # πολλές ημερομηνίες → εύρος μηνών, όπως στο reel
        ms = []
        for x in sorted(t['dates']):
            m = int(x[5:7]) - 1
            if m not in ms:
                ms.append(m)
        d = MS[ms[0]] + (' – ' + MS[ms[-1]] if len(ms) > 1 else '')
    if d:
        lines.append(('📅 Αναχωρήσεις: ' if many else '📅 Αναχώρηση: ') + d)
    m = re.match(r'(\d+)', t.get('dur') or '')
    if m:
        lines.append(f'⏳ Διάρκεια: {m.group(1)} ημέρες')
    if t.get('price'):
        p = f"{int(round(float(t['price']))):,}".replace(',', '.')
        air = t.get('air') or ''
        lbl = 'Τελική τιμή (με φόρους)' if 'φόρ' in air else 'Τελική τιμή'
        dd = re.search(r'·\s*(\d{1,2}/\d{1,2})', air)
        lines.append(f'💶 {lbl}: {p}€' + (f' (αναχώρηση {dd.group(1)})' if dd and many_dates(t) else ''))
    lines += ['', 'Πρόγραμμα & κρατήσεις: link στο bio ή στείλτε μας μήνυμα 📩', f'☎️ {PHONE}', "📍 Lia's Travel · Κιάτο", '']
    head = re.split(r'\s*[–—,(:|]\s*|\s+-\s+|\s+&\s+|\s+με\s+|\s+και\s+', title)[0]
    head = re.sub(r'^(Χριστούγεννα|Πρωτοχρονιά|Θεοφάνεια|Πάσχα|Εορταστικ\S*|Πασχαλιν\S*|Γιορτές)\s+(στη|στο|στην|στον|στις|στα|σε)?\s*', '', head).strip()
    tags = ['#LiasTravel', '#ΟργανωμένεςΕκδρομές']
    for x in [tag(head) if head and len(head.split()) == 1 else '', tag((t.get('q9') or '').split(' ')[0]),
              {'christmas': '#Χριστούγεννα', 'easter': '#Πάσχα'}.get(s, ''), '#Ταξίδια']:
        if x and x.lower() not in [y.lower() for y in tags]:
            tags.append(x)
    lines.append(' '.join(tags[:7]))
    return '\n'.join(lines)


def many_dates(t):
    return len(t.get('dates') or []) > 1


if __name__ == '__main__':
    feed = json.load(open(sys.argv[1] if len(sys.argv) > 1 else 'feed.json', encoding='utf-8'))
    out = {f"{t['id']}-reel.mp4": caption(t) for t in feed['tours']}
    json.dump(out, sys.stdout, ensure_ascii=False, indent=1)
