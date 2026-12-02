#!/usr/bin/env python3
"""
Örnek içerik SQL'ini üretir: kurulum/ornek-icerik.sql
Bölümler + forumlar, örnek üyeler (giriş yapılamaz: parola özeti geçersiz), tartışmalar, makaleler, yanıtlar,
çözümler, etiketler ve beğeniler. Tarihler kurulum anına göre geriye doğru (DATE_SUB(NOW(), …)) yazılır.
Kurulum sihirbazı "örnek içerik" seçilirse bu dosyayı yükler; ardından sayaçlar yeniden hesaplanır.
"""
import os
import random

KOK = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
random.seed(42)


def q(s):
    if s is None:
        return 'NULL'
    if isinstance(s, (int, float)):
        return str(s)
    return "'" + str(s).replace('\\', '\\\\').replace("'", "''").replace('\n', '\\n') + "'"


def once(dk):
    return "DATE_SUB(NOW(), INTERVAL %d MINUTE)" % dk


def slug(s):
    tr = str.maketrans('ıİğĞüÜşŞöÖçÇ', 'iigguussoocc')
    s = s.translate(tr).lower()
    out = ''.join(c if c.isalnum() and c.isascii() else '-' for c in s)
    while '--' in out:
        out = out.replace('--', '-')
    return out.strip('-')[:80]


bolumler = [
    ('Topluluk', 'topluluk', 'Tanışın, duyuruları takip edin, her şey hakkında sohbet edin.', 'users-three', 'brand', [
        ('Duyurular', 'duyurular', 'Yönetim ekibinden haberler ve güncellemeler.', 'megaphone-simple', 'brand', 1),
        ('Genel Sohbet', 'genel-sohbet', 'Teknoloji, araçlar, hayat: aklınıza gelen her konu.', 'chat-circle-dots', 'emerald', 0),
        ('Tanışma', 'tanisma', 'Yeni misiniz? Merhaba deyin, kendinizden bahsedin.', 'hand-waving', 'amber', 0),
    ]),
    ('Yardım ve Destek', 'yardim-ve-destek', 'Sorunuzu sorun, topluluktan yanıt alın.', 'lifebuoy', 'amber', [
        ('Soru & Cevap', 'soru-cevap', 'Takıldığınız her konuda soru sorun.', 'question', 'sky', 0),
        ('Hata Bildirimleri', 'hata-bildirimleri', 'Bir sorun mu buldunuz? Ayrıntılarıyla bildirin.', 'bug', 'rose', 0),
        ('Öneriler', 'oneriler', 'Yeni özellik fikirlerinizi paylaşın, oylayın.', 'lightbulb', 'violet', 0),
    ]),
    ('Geliştirme', 'gelistirme', 'Kod, tasarım ve ürün geliştirme üzerine her şey.', 'code', 'violet', [
        ('Web Geliştirme', 'web-gelistirme', 'PHP, JavaScript, CSS ve sunucu tarafı.', 'browser', 'sky', 0),
        ('Mobil', 'mobil', 'iOS, Android ve mobil uyumlu web.', 'device-mobile', 'teal', 0),
        ('Tasarım & UX', 'tasarim-ux', 'Arayüz, kullanılabilirlik ve erişilebilirlik.', 'paint-brush', 'fuchsia', 0),
    ]),
]

uyeler = [
    ('ayse_k', 'Ayşe Kaya', 'moderator', 'Topluluk moderatörü', 'İstanbul', 'Arka uç geliştirici. Soruların net, yanıtların sabırlı olduğu forumları severim.', 1480),
    ('mert_dev', 'Mert Demir', 'yazar', 'Full-stack geliştirici', 'Ankara', 'PHP ve JavaScript ile ürün geliştiriyorum. Rehber yazmayı seviyorum.', 1215),
    ('zeynep_ux', 'Zeynep Arslan', 'yazar', 'UX tasarımcısı', 'İzmir', 'Erişilebilir ve sade arayüzler tasarlıyorum.', 960),
    ('can_yilmaz', 'Can Yılmaz', 'uye', 'Mobil geliştirici', 'Bursa', 'Flutter ve Kotlin. Kahvesiz kod yazmam.', 640),
    ('elif_s', 'Elif Şahin', 'uye', '', 'Eskişehir', 'Bilgisayar mühendisliği öğrencisi, öğrenmeye açığım.', 310),
    ('burak_t', 'Burak Tekin', 'uye', 'DevOps', 'Antalya', 'Sunucular, konteynerler ve otomasyon.', 455),
    ('selin_a', 'Selin Aydın', 'uye', 'Ön yüz geliştirici', 'İstanbul', 'CSS ile resim yaparım.', 380),
    ('emre_k', 'Emre Koç', 'uye', '', 'Konya', 'Hobi olarak oyun geliştiriyorum.', 120),
    ('deniz_o', 'Deniz Öztürk', 'uye', 'Ürün yöneticisi', 'Ankara', 'Kullanıcıyı dinleyen ürünler yapmayı seviyorum.', 205),
    ('kaan_e', 'Kaan Erdem', 'uye', '', 'Trabzon', 'Yeni başladım, sorularım çok olacak.', 45),
]

gonderiler = [
    # (tur, forum_slug, yazar, baslik, icerik, etiketler, dk_once, sabit, one_cikan, kapak)
    ('tartisma', 'duyurular', 'ayse_k', 'Topluluğa hoş geldiniz: başlamadan önce okuyun',
     "Merhaba ve hoş geldiniz! 👋\n\nBu forum; soru sormak, deneyim paylaşmak ve **makale** yayınlamak için kuruldu. Birkaç ipucu:\n\n- Soru sormadan önce aramayı kullanın, sorunuz daha önce yanıtlanmış olabilir.\n- Başlıkta sorunu açıkça yazın.\n- Sorunuz çözülünce işe yarayan yanıtı **çözüm** olarak işaretleyin.\n\nKuralların tamamı için [topluluk kurallarına](/kurallar) göz atın. İyi sohbetler!",
     ['duyuru', 'başlangıç'], 60 * 24 * 20, 1, 0, ''),
    ('makale', 'web-gelistirme', 'mert_dev', "PHP 8.5'te güvenli oturum yönetimi: adım adım rehber",
     "Oturum yönetimi, web uygulamalarında en sık hata yapılan konulardan biri. Bu yazıda PHP 8.5 ile güvenli bir oturum altyapısını adım adım kuruyoruz.\n\n## Çerez ayarları\n\nOturum çerezini her zaman `HttpOnly`, `Secure` ve `SameSite=Lax` ile başlatın:\n\n```php\nsession_set_cookie_params([\n    'httponly' => true,\n    'secure' => true,\n    'samesite' => 'Lax',\n]);\nsession_start();\n```\n\n## Oturum sabitlemeye karşı\n\nGiriş yapıldığı anda `session_regenerate_id(true)` çağırın. Böylece saldırganın önceden bildiği bir oturum kimliği geçersiz olur.\n\n## Şifre değişince\n\nKullanıcı şifresini değiştirdiğinde diğer cihazlardaki oturumları da kapatın. Bunun için kullanıcı tablosunda bir *oturum sürümü* tutup her istekte karşılaştırmak yeterli.\n\n> Güvenlik bir özellik değil, bir süreçtir.\n\nSorularınızı yorumlara yazabilirsiniz.",
     ['php', 'güvenlik', 'oturum'], 60 * 26, 0, 1, ''),
    ('tartisma', 'soru-cevap', 'elif_s', 'Mobil menü bir bağlantıya tıklayınca kapanmıyor',
     "Merhaba, sitemdeki mobil menü açılıyor ama bir bağlantıya tıkladığımda sayfa değişiyor, menü açık kalıyor (tek sayfalık bir uygulama).\n\nŞu an şöyle yapıyorum:\n\n```js\nmenuBtn.addEventListener('click', () => menu.classList.toggle('acik'));\n```\n\nNe eklemem gerekiyor?",
     ['javascript', 'mobil'], 95, 0, 0, ''),
    ('tartisma', 'web-gelistirme', 'selin_a', 'Tailwind ile koyu tema: class mı, media query mi?',
     "Yeni projede koyu temayı nasıl yöneteceğime karar veremedim. `prefers-color-scheme` ile otomatik mi gitmeli, yoksa kullanıcıya düğme verip `data-theme` ile mi?\n\nSizin tercihiniz ve gerekçeniz nedir?",
     ['css', 'tailwind', 'tasarım'], 60 * 5, 0, 0, ''),
    ('makale', 'tasarim-ux', 'zeynep_ux', 'Mobilde form tasarımı: dokunmatik ekran için 9 kural',
     "Mobil kullanıcıların çoğu formu yarıda bırakır. Çoğu zaman sorun içerik değil, dokunmatik ekrana uygun olmayan tasarımdır.\n\n## 1. Dokunma alanı en az 44 piksel\n\nDüğme ve bağlantıların dokunma alanı en az 44×44 px olmalı.\n\n## 2. Doğru klavyeyi açın\n\nE-posta alanında `type=\"email\"`, telefon alanında `type=\"tel\"` kullanın. Doğru klavye yazmayı hızlandırır.\n\n## 3. Yazı boyutu 16 px\n\niOS, 16 pikselden küçük yazılı alanlara odaklanınca sayfayı yakınlaştırır.\n\n## 4. Etiketleri gizlemeyin\n\nYer tutucu metin etiketin yerini tutmaz; yazmaya başlayınca kaybolur.\n\n## 5. Hataları alanın hemen altında gösterin\n\n…ve kalan dört kural için yorumlarda tartışalım!",
     ['mobil', 'ux', 'formlar', 'erişilebilirlik'], 60 * 50, 0, 0, ''),
    ('tartisma', 'mobil', 'can_yilmaz', 'Flutter mı, yerel geliştirme mi? 2026 itibarıyla deneyimleriniz',
     "Küçük bir ekip olarak yeni bir uygulamaya başlıyoruz. Flutter ile tek kod tabanı mı, yoksa Kotlin + Swift ile yerel geliştirme mi?\n\nPerformans, ekip yetkinliği ve bakım maliyeti açısından deneyimlerinizi merak ediyorum.",
     ['flutter', 'mobil', 'kotlin'], 60 * 9, 0, 0, ''),
    ('tartisma', 'hata-bildirimleri', 'burak_t', 'Arama sonuçlarında Türkçe karakterli kelimeler eksik çıkıyor',
     "\"şifre\" diye arattığımda sonuç çıkmıyor ama \"sifre\" yazınca çıkıyor. Veritabanı karşılaştırma ayarıyla (collation) ilgili olabilir mi?",
     ['arama', 'mysql', 'türkçe'], 60 * 30, 0, 0, ''),
    ('tartisma', 'oneriler', 'deniz_o', 'Öneri: konulara anket ekleyebilelim',
     "Bazı tartışmalar aslında bir oylamaya dönüşüyor. Konu açarken isteğe bağlı bir anket eklenebilse güzel olur. Siz ne dersiniz?",
     ['öneri', 'anket'], 60 * 70, 0, 0, ''),
    ('tartisma', 'tanisma', 'kaan_e', 'Merhaba, ben Kaan — yazılıma yeni başladım',
     "Herkese merhaba! Trabzon'dan yazıyorum, birkaç aydır Python öğreniyorum. Burada çok şey öğreneceğimi düşünüyorum. Başlangıç için önerileriniz var mı?",
     ['tanışma', 'başlangıç'], 60 * 3, 0, 0, ''),
    ('makale', 'web-gelistirme', 'mert_dev', 'REST API tasarlarken yapılan 7 yaygın hata',
     "İyi bir API, onu kullanan geliştiricinin zamanına saygı duyar. İşte en sık gördüğüm hatalar:\n\n1. Tutarsız adlandırma (`/getUsers`, `/user-list`…)\n2. Her hatada `200` döndürmek\n3. Sayfalama olmadan liste döndürmek\n4. Kimlik doğrulama için oturum çerezine güvenmek\n5. Hata mesajlarında iç ayrıntıları sızdırmak\n6. Sürümlendirme yapmamak\n7. Hız sınırı koymamak\n\n## Uygulama parolaları\n\nBetiklerin ve otomasyon araçlarının API'ye erişimi için kullanıcının asıl şifresi yerine **uygulama parolası** kullanmak hem güvenli hem pratik: her parola ayrı ayrı iptal edilebilir.\n\n```bash\ncurl -u \"kullanici:abcd efgh ijkl mnop qrst uvwx\" https://ornek.com/api/v1/ben\n```",
     ['api', 'rest', 'güvenlik'], 60 * 24 * 4, 0, 0, ''),
    ('tartisma', 'soru-cevap', 'emre_k', 'Docker konteynerinde saat dilimi yanlış görünüyor',
     "Konteyner içinde `date` komutu UTC gösteriyor, uygulama da kayıtları 3 saat geri yazıyor. Saat dilimini nasıl ayarlarım?",
     ['docker', 'saat-dilimi'], 60 * 14, 0, 0, ''),
    ('tartisma', 'genel-sohbet', 'ayse_k', 'Haftalık konu: bu hafta ne üzerinde çalışıyorsunuz?',
     "Her hafta olduğu gibi: üzerinde çalıştığınız projeyi, öğrendiğiniz yeni bir şeyi ya da takıldığınız bir konuyu paylaşın. 🚀",
     ['haftalık'], 60 * 20, 1, 0, ''),
    ('makale', 'tasarim-ux', 'zeynep_ux', 'Erişilebilirlik kontrol listesi: yayına almadan önce 10 madde',
     "Erişilebilirlik sonradan eklenen bir özellik değil; baştan tasarımın parçası olmalı. Yayına almadan önce şu listeyi kontrol edin:\n\n- Her sayfada tek bir `h1` var mı?\n- Görsellerde anlamlı `alt` metni var mı?\n- Klavyeyle tüm etkileşimlere ulaşılabiliyor mu?\n- Odak göstergesi görünür mü?\n- Renk kontrastı en az 4.5:1 mi?\n- Form alanlarının etiketleri var mı?\n- Hata mesajları alanla ilişkilendirilmiş mi?\n- Hareket azaltma tercihine uyuluyor mu?\n- Sayfa 200% yakınlaştırmada bozulmuyor mu?\n- Ekran okuyucuyla en az bir kez test edildi mi?",
     ['erişilebilirlik', 'ux', 'kontrol-listesi'], 60 * 24 * 8, 0, 0, ''),
    ('tartisma', 'web-gelistirme', 'can_yilmaz', 'MySQL FULLTEXT araması kısa kelimeleri bulmuyor',
     "3 harfli kelimeler (ör. \"php\", \"api\") aramada çıkmıyor. `innodb_ft_min_token_size` değerini düşürmek dışında bir yol var mı?",
     ['mysql', 'arama'], 60 * 40, 0, 0, ''),
    ('tartisma', 'oneriler', 'selin_a', 'Koyu temada kod bloklarının rengi daha okunaklı olabilir',
     "Koyu temada satır içi kod parçaları zeminle fazla karışıyor. Biraz daha kontrastlı bir zemin önerebilir miyim?",
     ['tasarım', 'koyu-tema'], 60 * 24 * 2, 0, 0, ''),
]

yanitlar = {
    'Mobil menü bir bağlantıya tıklayınca kapanmıyor': [
        ('selin_a', "Menüdeki bağlantılara da bir dinleyici ekleyip menüyü kapatman yeterli:\n\n```js\nmenu.querySelectorAll('a').forEach(a =>\n  a.addEventListener('click', () => menu.classList.remove('acik'))\n);\n```\n\nAyrıca `aria-expanded` değerini de güncellemeyi unutma.", 80, True),
        ('elif_s', "Çok teşekkürler @selin_a, işe yaradı! 🙏", 70, False),
    ],
    'Tailwind ile koyu tema: class mı, media query mi?': [
        ('zeynep_ux', "İkisini birleştiriyorum: varsayılan olarak sistem tercihini okuyup kullanıcı seçimini `localStorage`'a yazıyorum. Böylece hem otomatik hem de kontrol kullanıcıda.", 250, False),
        ('mert_dev', "Ben de aynı yöntemi kullanıyorum. Sayfa yüklenmeden önce `<head>` içinde küçük bir betikle temayı uygularsan beyaz yanıp sönme de olmuyor.", 200, False),
        ('ayse_k', "Bir not: kullanıcı seçimini saklarken CSP kullanıyorsan satır içi betiğe nonce vermen gerekecek.", 150, False),
    ],
    'Flutter mı, yerel geliştirme mi? 2026 itibarıyla deneyimleriniz': [
        ('burak_t', "Küçük ekip ve hızlı teslim önemliyse Flutter. Platforma özgü yoğun donanım işi varsa yerel.", 400, False),
        ('mert_dev', "Ekibinizde zaten Kotlin bilen varsa Kotlin Multiplatform'a da bakın; iş mantığını paylaşıp arayüzü yerel yazabilirsiniz.", 380, False),
    ],
    'Arama sonuçlarında Türkçe karakterli kelimeler eksik çıkıyor': [
        ('ayse_k', "Evet, tablo `utf8mb4_turkish_ci` karşılaştırmasıyla oluşturulmuş olmalı. Bunu düzelttik, tekrar dener misin?", 1500, True),
        ('burak_t', "Şimdi düzgün çalışıyor, teşekkürler!", 1400, False),
    ],
    'Öneri: konulara anket ekleyebilelim': [
        ('can_yilmaz', "+1, özellikle Öneriler forumunda çok işe yarar.", 4000, False),
        ('elif_s', "Ben de destekliyorum. Sonuçlar oy verince görünse daha tarafsız olur.", 3800, False),
    ],
    'Merhaba, ben Kaan — yazılıma yeni başladım': [
        ('ayse_k', "Hoş geldin Kaan! Soru & Cevap forumu tam sana göre. Takıldığın yerde çekinmeden sor.", 150, False),
        ('elif_s', "Hoş geldin! Ben de öğrenciyim, Python için küçük projeler yapmanı öneririm.", 120, False),
    ],
    'Docker konteynerinde saat dilimi yanlış görünüyor': [
        ('burak_t', "`TZ` ortam değişkenini ver ve `tzdata` paketinin kurulu olduğundan emin ol:\n\n```yaml\nenvironment:\n  - TZ=Europe/Istanbul\n```\n\nPHP için ayrıca `date.timezone` ayarını yap.", 700, True),
    ],
    'Haftalık konu: bu hafta ne üzerinde çalışıyorsunuz?': [
        ('mert_dev', "Uygulama parolalarıyla çalışan küçük bir REST API yazıyorum.", 1100, False),
        ('zeynep_ux', "Mobil form akışlarını sadeleştiriyorum, bir de bununla ilgili makale yazdım.", 1000, False),
        ('can_yilmaz', "Flutter ile çevrimdışı çalışan bir not uygulaması.", 900, False),
    ],
    "PHP 8.5'te güvenli oturum yönetimi: adım adım rehber": [
        ('burak_t', "Çok net bir yazı olmuş. Oturum sürümü fikri özellikle işime yaradı.", 1300, False),
        ('elif_s', "\"Hatırla beni\" çerezi için de bir yazı gelir mi?", 1200, False),
        ('mert_dev', "@elif_s güzel fikir, sıradaki yazı o olsun 🙂", 1150, False),
    ],
    'MySQL FULLTEXT araması kısa kelimeleri bulmuyor': [
        ('burak_t', "InnoDB için `innodb_ft_min_token_size` varsayılan olarak 3. Değiştirince indeksi yeniden oluşturman gerekiyor. Alternatif olarak kısa sorgularda `LIKE` ile yedek arama yapabilirsin.", 2000, False),
    ],
}

out = ['-- Forum örnek içeriği (_gelistirme/ornek_uret.py ile üretildi). Kurulumda isteğe bağlı yüklenir.',
       '-- Örnek üyelerin parola özetleri geçersizdir; bu hesaplarla giriş yapılamaz.', 'SET NAMES utf8mb4;', '']
w = out.append

# Kategoriler
kat_id = {}
nid = 1
for i, (ad, s, ac, ik, renk, forumlar) in enumerate(bolumler, 1):
    kat_id[s] = nid
    w('INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira) VALUES (%d, NULL, %s, %s, %s, %s, %s, %d);' % (nid, q(ad), q(s), q(ac), q(ik), q(renk), i))
    ust = nid
    nid += 1
    for j, (fad, fs, fac, fik, frenk, ekip) in enumerate(forumlar, 1):
        kat_id[fs] = nid
        w('INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (%d, %d, %s, %s, %s, %s, %s, %d, %d);' % (nid, ust, q(fad), q(fs), q(fac), q(fik), q(frenk), j, ekip))
        nid += 1
w('')

# Üyeler (id 100'den başlar; kurulumda oluşturulan yönetici id 1 olur)
uye_id = {}
for i, (kadi, ad, rol, unvan, konum, bio, itibar) in enumerate(uyeler, 100):
    uye_id[kadi] = i
    w("INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES "
      "(%d, %s, %s, '!ornek-giris-yok', %s, %s, 'aktif', %s, %s, %s, %d, NOW(), %s, %s);" % (
          i, q(kadi), q(kadi + '@ornek.invalid'), q(ad), q(rol), q(unvan), q(bio), q(konum), itibar, once(60 * 24 * random.randint(90, 900)), once(random.randint(1, 600))))
w('')

# Etiketler
etiket_id = {}
for g in gonderiler:
    for e in g[5]:
        if e not in etiket_id:
            etiket_id[e] = len(etiket_id) + 1
            w('INSERT INTO etiketler (id, ad, slug) VALUES (%d, %s, %s);' % (etiket_id[e], q(e), q(slug(e))))
w('')

# Gönderiler, yanıtlar
yid = 1
cozumler = []
for gid, (tur, fs, yazar, baslik, icerik, etiketler, dk, sabit, one, kapak) in enumerate(gonderiler, 1):
    ozet = ' '.join(icerik.replace('#', '').replace('*', '').replace('`', '').split())[:200]
    w("INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES "
      "(%d, %s, %d, %d, %s, %s, %s, %s, '', %s, %d, %d, %d, %d, %s, %s);" % (
          gid, q(tur), kat_id[fs], uye_id[yazar], q(baslik), q(slug(baslik)), q(ozet), q(icerik), q(kapak), sabit, one,
          random.randint(40, 4200), max(1, round(len(icerik.split()) / 200)), once(dk), once(dk)))
    for e in etiketler:
        w('INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (%d, %d);' % (gid, etiket_id[e]))
    for (y, metin, ydk, cozum) in yanitlar.get(baslik, []):
        ydk = min(ydk, dk - 1)
        w("INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (%d, %d, %d, %s, '', %d, %s);" % (
            yid, gid, uye_id[y], q(metin), random.randint(0, 9), once(ydk)))
        if cozum:
            cozumler.append((gid, yid))
        yid += 1
    w('')

for gid, y in cozumler:
    w('UPDATE gonderiler SET cozum_yanit_id = %d WHERE id = %d;' % (y, gid))

# Beğeniler (rastgele, gönderilere)
uye_listesi = list(uye_id.values())
for gid in range(1, len(gonderiler) + 1):
    for u in random.sample(uye_listesi, random.randint(1, 7)):
        w("INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (%d, 'gonderi', %d);" % (u, gid))
w('')
w('-- Sayaçlar ve son etkinlik (içerik HTML\'i kurulumda PHP ile üretilir)')
w("UPDATE gonderiler g SET yanit_sayisi = (SELECT COUNT(*) FROM yanitlar y WHERE y.gonderi_id = g.id AND y.durum = 'yayinda'),"
  " son_yanit_id = (SELECT MAX(id) FROM yanitlar y WHERE y.gonderi_id = g.id AND y.durum = 'yayinda'),"
  " begeni_sayisi = (SELECT COUNT(*) FROM begeniler b WHERE b.hedef_tur = 'gonderi' AND b.hedef_id = g.id);")
w("UPDATE gonderiler g SET son_etkinlik = COALESCE((SELECT MAX(olusturma) FROM yanitlar y WHERE y.gonderi_id = g.id), g.olusturma);")
w("UPDATE kullanicilar u SET gonderi_sayisi = (SELECT COUNT(*) FROM gonderiler g WHERE g.kullanici_id = u.id AND g.durum = 'yayinda'),"
  " yanit_sayisi = (SELECT COUNT(*) FROM yanitlar y WHERE y.kullanici_id = u.id AND y.durum = 'yayinda'),"
  " cozum_sayisi = (SELECT COUNT(*) FROM gonderiler g JOIN yanitlar y ON y.id = g.cozum_yanit_id WHERE y.kullanici_id = u.id);")
w("UPDATE etiketler e SET kullanim = (SELECT COUNT(*) FROM gonderi_etiket ge WHERE ge.etiket_id = e.id);")
w("UPDATE kategoriler k SET gonderi_sayisi = (SELECT COUNT(*) FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda'),"
  " yanit_sayisi = (SELECT COALESCE(SUM(yanit_sayisi), 0) FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda'),"
  " son_gonderi_id = (SELECT id FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda' ORDER BY son_etkinlik DESC LIMIT 1);")
w("INSERT INTO takipler (kullanici_id, gonderi_id) SELECT kullanici_id, id FROM gonderiler;")

hedef = os.path.join(KOK, 'kurulum', 'ornek-icerik.sql')
open(hedef, 'w', encoding='utf-8', newline='\n').write('\n'.join(out) + '\n')
print('yazıldı:', hedef, len(gonderiler), 'gönderi,', yid - 1, 'yanıt')
