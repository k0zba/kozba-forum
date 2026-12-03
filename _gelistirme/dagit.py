#!/usr/bin/env python3
"""
Forumu SSH ile sunucuya yükler (Plesk). Gerekli dosyaları tar.gz olarak paketler, sunucuda site kullanıcısı adına açar.
Dokunulmayanlar: ayar.php (sunucudaki yapılandırma), yuklemeler/ içeriği (yalnız .htaccess ve boş klasörler gider),
_gelistirme/, src/, tailwind.config.js. Sunucuda olup yerelde olmayan dosyalar silinmez.

  python _gelistirme/dagit.py --sunucu 203.0.113.10 --kullanici deploy --anahtar ~/.ssh/id_ed25519 \
      --hedef /var/www/vhosts/example.com/forum.example.com --sudo-kullanici site_kullanicisi [--uygula]
"""
import argparse
import io
import os
import shlex
import subprocess
import sys
import tarfile

KOK = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
HARIC_KLASOR = {'_gelistirme', 'src', 'node_modules', '.git', 'onbellek'}
HARIC_DOSYA = {'ayar.php', 'tailwind.config.js'}


def dosyalar():
    for kok, klasorler, adlar in os.walk(KOK):
        goreli = os.path.relpath(kok, KOK).replace(os.sep, '/')
        ust = goreli.split('/')[0]
        klasorler[:] = [k for k in klasorler if not (goreli == '.' and k in HARIC_KLASOR)]
        for ad in adlar:
            yol = ad if goreli == '.' else goreli + '/' + ad
            if goreli == '.' and ad in HARIC_DOSYA:
                continue
            if ust == 'yuklemeler' and ad != '.htaccess':
                continue
            yield yol


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--sunucu', required=True, help='SSH sunucu adresi')
    ap.add_argument('--kullanici', required=True, help='SSH kullanıcı adı')
    ap.add_argument('--anahtar', default=os.path.expanduser('~/.ssh/id_ed25519'), help='SSH özel anahtar yolu')
    ap.add_argument('--hedef', required=True)
    ap.add_argument('--sudo-kullanici', required=True)
    ap.add_argument('--uygula', action='store_true')
    a = ap.parse_args()
    liste = sorted(dosyalar())
    print('%d dosya paketlenecek' % len(liste))
    if not a.uygula:
        for y in liste[:40]:
            print('  ' + y)
        print('  …\n(--uygula ile yükleyin)')
        return
    tampon = io.BytesIO()
    with tarfile.open(fileobj=tampon, mode='w:gz') as t:
        for y in liste:
            bilgi = t.gettarinfo(os.path.join(KOK, y), arcname=y)
            bilgi.uid = bilgi.gid = 0
            bilgi.uname = bilgi.gname = ''
            bilgi.mode = 0o644
            with open(os.path.join(KOK, y), 'rb') as f:
                t.addfile(bilgi, f)
        for k in ('yuklemeler/avatar', 'yuklemeler/medya'):
            d = tarfile.TarInfo(k)
            d.type = tarfile.DIRTYPE
            d.mode = 0o755
            t.addfile(d)
    veri = tampon.getvalue()
    h, s = shlex.quote(a.hedef), shlex.quote(a.sudo_kullanici)
    komut = (f'set -e; T=$(mktemp); cat > "$T"; chmod 644 "$T"; sudo -u {s} mkdir -p {h}; '
             f'sudo -u {s} tar --no-same-owner -xzf "$T" -C {h}; rm -f "$T"; '
             f'sudo -u {s} find {h}/yuklemeler -type d -exec chmod 755 {{}} +; echo tamam')
    sonuc = subprocess.run(['ssh', '-i', a.anahtar, '-o', 'BatchMode=yes', f'{a.kullanici}@{a.sunucu}', komut], input=veri, capture_output=True)
    sys.stdout.write(sonuc.stdout.decode('utf-8', 'replace'))
    sys.stderr.write(sonuc.stderr.decode('utf-8', 'replace'))
    print('%d dosya, %.1f KB yüklendi' % (len(liste), len(veri) / 1024))
    sys.exit(sonuc.returncode)


if __name__ == '__main__':
    main()
