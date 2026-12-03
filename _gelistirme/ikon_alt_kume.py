#!/usr/bin/env python3
"""
Phosphor ikon alt kümesini yeniden üretir (Forumly'nin subset-icons.py betiğinden uyarlandı).

PHP görünümlerini, çekirdeği, denetleyicileri, JS'i ve örnek içerik SQL'ini tarar; tırnak içindeki her dize
ikon adı olarak denenir (ikon('bell'), ['house', …], kategori ikonları). Tam setteki ikonlarla kesişen adlar tutulur:
  assets/css/phosphor.css      (yalnızca kullanılan ikonların kuralları)
  assets/fonts/phosphor.woff2  (yalnızca bu glifleri içeren yazı tipi)

Kullanım:   pip install fonttools brotli
            python _gelistirme/ikon_alt_kume.py
Yeni ikon kullandığınızda yeniden çalıştırın.
"""
import glob
import os
import re
from fontTools import subset
from fontTools.ttLib import TTFont

KOK = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
TAM_CSS = os.path.join(KOK, '_gelistirme/phosphor-full/phosphor-full.css')
TAM_FONT = os.path.join(KOK, '_gelistirme/phosphor-full/phosphor.woff2')
CIKTI_CSS = os.path.join(KOK, 'assets/css/phosphor.css')
CIKTI_FONT = os.path.join(KOK, 'assets/fonts/phosphor.woff2')

css = open(TAM_CSS, encoding='utf8').read()
bas = css[:css.index('.ph.ph-')]
kurallar = dict((m.group(1), m.group(2)) for m in re.finditer(r'\.ph\.ph-([a-z0-9-]+):before \{\s*content: "\\([0-9a-f]+)";\s*\}', css))

adaylar = set()
dosyalar = []
for desen in ('gorunum/**/*.php', 'cekirdek/*.php', 'denetleyici/*.php', 'assets/js/*.js', 'kurulum/*.sql'):
    dosyalar += glob.glob(os.path.join(KOK, desen), recursive=True)
for f in dosyalar:
    metin = open(f, encoding='utf8').read()
    adaylar.update(re.findall(r'\bph-([a-z0-9-]+)', metin))
    adaylar.update(re.findall(r"['\"]([a-z0-9]+(?:-[a-z0-9]+)*)['\"]", metin))
tut = sorted(a for a in adaylar if a in kurallar)
kodlar = sorted({int(kurallar[a], 16) for a in tut})

bas = bas.replace('url("./phosphor.woff2")', 'url("../fonts/phosphor.woff2")')
# swap: PageSpeed "yazı tipi görüntüleme"; yüklenene kadar ikonlar ikon_yazi_tipi_bas() ile saydam tutulur (kutucuk görünmez)
bas = bas.replace('font-display: block;', 'font-display: swap;')
open(CIKTI_CSS, 'w', encoding='utf8', newline='\n').write(bas + ''.join('.ph.ph-%s:before {\n  content: "\\%s";\n}\n' % (a, kurallar[a]) for a in tut))

ayar = subset.Options()
ayar.flavor = 'woff2'
ayar.layout_features = ['*']
ayar.name_IDs = ['*']
ayar.notdef_outline = True
font = TTFont(TAM_FONT)
s = subset.Subsetter(ayar)
s.populate(unicodes=kodlar)
s.subset(font)
font.flavor = 'woff2'
font.save(CIKTI_FONT)
print('%d ikon -> %s (%d bayt)' % (len(tut), os.path.relpath(CIKTI_FONT, KOK), os.path.getsize(CIKTI_FONT)))
