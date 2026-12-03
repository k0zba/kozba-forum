"""
Inter yazı tipini küçültür (fontTools gerekir: pip install fonttools brotli).

Kaynak: _gelistirme/inter-full/ (Fontsource'un latin ve latin-ext değişken dosyaları, 100–900)
Çıktı (assets/fonts/):
  inter-latin-400-800.woff2      temel Latin + noktalama; her sayfada, önceden yüklenir
  inter-tr-400-800.woff2         yalnızca Ğ ğ İ Ş ş (ı ve Ç Ö Ü temel Latin dosyasında); her sayfada, önceden yüklenir
  inter-latin-ext-400-800.woff2  kalan Latin genişletilmiş harfler; yalnızca sayfada böyle bir harf varsa iner

Ağırlık ekseni 400–800'e daraltılır (site yalnızca normal … extrabold kullanır).
Dosya adı değişirse src/css/input.css'teki @font-face'leri ve yardimci.php'deki ön yüklemeyi de güncelleyin.
Çalıştırma: python _gelistirme/inter_alt_kume.py
"""
import os
from fontTools.ttLib import TTFont
from fontTools.varLib import instancer
from fontTools import subset

KOK = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
KAYNAK = os.path.join(KOK, '_gelistirme', 'inter-full')
CIKTI = os.path.join(KOK, 'assets', 'fonts')
AGIRLIK = (400, 800)
TURKCE = [0x011E, 0x011F, 0x0130, 0x015E, 0x015F]


def uret(kaynak, hedef, unicodes=None, haric=()):
    font = TTFont(os.path.join(KAYNAK, kaynak))
    if unicodes is not None or haric:
        harita = font.getBestCmap()
        kodlar = [k for k in (unicodes if unicodes is not None else harita) if k in harita and k not in haric]
        ayar = subset.Options()
        ayar.layout_features = ['*']
        ayar.name_IDs = ['*']
        ayar.notdef_outline = True
        s = subset.Subsetter(ayar)
        s.populate(unicodes=kodlar)
        s.subset(font)
    font = instancer.instantiateVariableFont(font, {'wght': AGIRLIK})
    font.flavor = 'woff2'
    yol = os.path.join(CIKTI, hedef)
    font.save(yol)
    print('%-32s %6d bayt' % (hedef, os.path.getsize(yol)))


uret('inter-latin-wght-normal.woff2', 'inter-latin-400-800.woff2')
uret('inter-latin-ext-wght-normal.woff2', 'inter-tr-400-800.woff2', unicodes=TURKCE)
uret('inter-latin-ext-wght-normal.woff2', 'inter-latin-ext-400-800.woff2', haric=set(TURKCE))
