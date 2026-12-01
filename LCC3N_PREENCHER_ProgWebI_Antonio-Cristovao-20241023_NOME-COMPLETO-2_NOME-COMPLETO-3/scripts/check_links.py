#!/usr/bin/env python3
"""Verificador de ligações quebradas (rastreia o portal público a partir de /index.php).
Uso: python3 scripts/check_links.py [URL_BASE]   (por defeito http://localhost:8080)
Verifica href/src internos e âncoras (#id) de cada página. Termina com código 1 se houver falhas."""
import re, sys, urllib.request, urllib.error
from urllib.parse import urljoin, urldefrag, urlparse
from html.parser import HTMLParser

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost:8080").rstrip("/")

class P(HTMLParser):
    def __init__(s): super().__init__(); s.links=[]; s.ids=set()
    def handle_starttag(s, tag, a):
        a = dict(a)
        if a.get("id"): s.ids.add(a["id"])
        for k in ("href", "src"):
            if a.get(k): s.links.append(a[k])

def fetch(url):
    try:
        r = urllib.request.urlopen(url, timeout=15); return r.status, r.read().decode("utf-8", "replace"), r.headers.get("Content-Type", "")
    except urllib.error.HTTPError as e: return e.code, "", ""

seen, queue, bad, pages = set(), [BASE + "/index.php"], [], {}
while queue:
    url = queue.pop()
    page, frag = urldefrag(url)
    if page in seen: continue
    seen.add(page)
    st, body, ct = fetch(page)
    if st != 200: bad.append((page, st, "(origem)")); continue
    if "html" not in ct: continue
    p = P(); p.feed(body); pages[page] = p
    for l in p.links:
        if l.startswith(("mailto:", "tel:", "javascript:")): continue
        full = urljoin(page, l)
        if urlparse(full).netloc != urlparse(BASE).netloc: continue
        if "/admin/" in full: continue   # backoffice exige sessão
        queue.append(full)

# 2.ª passagem: status das ligações e âncoras
checked = set(); total = 0
for page, p in pages.items():
    for l in p.links:
        if l.startswith(("mailto:", "tel:", "javascript:")): continue
        full = urljoin(page, l); tgt, frag = urldefrag(full)
        if urlparse(full).netloc != urlparse(BASE).netloc or "/admin/" in full: continue
        total += 1
        if tgt not in checked:
            checked.add(tgt)
            st = fetch(tgt)[0]
            if st != 200: bad.append((tgt, st, "em " + page))
        if frag:
            ids = pages.get(tgt).ids if tgt in pages else set()
            if frag not in ids: bad.append((full, "âncora inexistente", "em " + page))
print(f"{len(pages)} páginas rastreadas, {total} ligações/recursos verificados")
for b in bad: print("  QUEBRADA:", *b)
print("Resultado:", "OK — 0 ligações quebradas" if not bad else f"{len(bad)} problema(s)")
sys.exit(1 if bad else 0)
