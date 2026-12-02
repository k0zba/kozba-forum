-- Forum örnek içeriği (_gelistirme/ornek_uret.py ile üretildi). Kurulumda isteğe bağlı yüklenir.
-- Örnek üyelerin parola özetleri geçersizdir; bu hesaplarla giriş yapılamaz.
SET NAMES utf8mb4;

INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira) VALUES (1, NULL, 'Topluluk', 'topluluk', 'Tanışın, duyuruları takip edin, her şey hakkında sohbet edin.', 'users-three', 'brand', 1);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (2, 1, 'Duyurular', 'duyurular', 'Yönetim ekibinden haberler ve güncellemeler.', 'megaphone-simple', 'brand', 1, 1);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (3, 1, 'Genel Sohbet', 'genel-sohbet', 'Teknoloji, araçlar, hayat: aklınıza gelen her konu.', 'chat-circle-dots', 'emerald', 2, 0);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (4, 1, 'Tanışma', 'tanisma', 'Yeni misiniz? Merhaba deyin, kendinizden bahsedin.', 'hand-waving', 'amber', 3, 0);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira) VALUES (5, NULL, 'Yardım ve Destek', 'yardim-ve-destek', 'Sorunuzu sorun, topluluktan yanıt alın.', 'lifebuoy', 'amber', 2);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (6, 5, 'Soru & Cevap', 'soru-cevap', 'Takıldığınız her konuda soru sorun.', 'question', 'sky', 1, 0);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (7, 5, 'Hata Bildirimleri', 'hata-bildirimleri', 'Bir sorun mu buldunuz? Ayrıntılarıyla bildirin.', 'bug', 'rose', 2, 0);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (8, 5, 'Öneriler', 'oneriler', 'Yeni özellik fikirlerinizi paylaşın, oylayın.', 'lightbulb', 'violet', 3, 0);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira) VALUES (9, NULL, 'Geliştirme', 'gelistirme', 'Kod, tasarım ve ürün geliştirme üzerine her şey.', 'code', 'violet', 3);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (10, 9, 'Web Geliştirme', 'web-gelistirme', 'PHP, JavaScript, CSS ve sunucu tarafı.', 'browser', 'sky', 1, 0);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (11, 9, 'Mobil', 'mobil', 'iOS, Android ve mobil uyumlu web.', 'device-mobile', 'teal', 2, 0);
INSERT INTO kategoriler (id, ust_id, ad, slug, aciklama, ikon, renk, sira, yalniz_ekip) VALUES (12, 9, 'Tasarım & UX', 'tasarim-ux', 'Arayüz, kullanılabilirlik ve erişilebilirlik.', 'paint-brush', 'fuchsia', 3, 0);

INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (100, 'ayse_k', 'ayse_k@ornek.invalid', '!ornek-giris-yok', 'Ayşe Kaya', 'moderator', 'aktif', 'Topluluk moderatörü', 'Arka uç geliştirici. Soruların net, yanıtların sabırlı olduğu forumları severim.', 'İstanbul', 1480, NOW(), DATE_SUB(NOW(), INTERVAL 1071360 MINUTE), DATE_SUB(NOW(), INTERVAL 115 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (101, 'mert_dev', 'mert_dev@ornek.invalid', '!ornek-giris-yok', 'Mert Demir', 'yazar', 'aktif', 'Full-stack geliştirici', 'PHP ve JavaScript ile ürün geliştiriyorum. Rehber yazmayı seviyorum.', 'Ankara', 1215, NOW(), DATE_SUB(NOW(), INTERVAL 165600 MINUTE), DATE_SUB(NOW(), INTERVAL 282 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (102, 'zeynep_ux', 'zeynep_ux@ornek.invalid', '!ornek-giris-yok', 'Zeynep Arslan', 'yazar', 'aktif', 'UX tasarımcısı', 'Erişilebilir ve sade arayüzler tasarlıyorum.', 'İzmir', 960, NOW(), DATE_SUB(NOW(), INTERVAL 489600 MINUTE), DATE_SUB(NOW(), INTERVAL 229 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (103, 'can_yilmaz', 'can_yilmaz@ornek.invalid', '!ornek-giris-yok', 'Can Yılmaz', 'uye', 'aktif', 'Mobil geliştirici', 'Flutter ve Kotlin. Kahvesiz kod yazmam.', 'Bursa', 640, NOW(), DATE_SUB(NOW(), INTERVAL 334080 MINUTE), DATE_SUB(NOW(), INTERVAL 105 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (104, 'elif_s', 'elif_s@ornek.invalid', '!ornek-giris-yok', 'Elif Şahin', 'uye', 'aktif', '', 'Bilgisayar mühendisliği öğrencisi, öğrenmeye açığım.', 'Eskişehir', 310, NOW(), DATE_SUB(NOW(), INTERVAL 1126080 MINUTE), DATE_SUB(NOW(), INTERVAL 559 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (105, 'burak_t', 'burak_t@ornek.invalid', '!ornek-giris-yok', 'Burak Tekin', 'uye', 'aktif', 'DevOps', 'Sunucular, konteynerler ve otomasyon.', 'Antalya', 455, NOW(), DATE_SUB(NOW(), INTERVAL 257760 MINUTE), DATE_SUB(NOW(), INTERVAL 433 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (106, 'selin_a', 'selin_a@ornek.invalid', '!ornek-giris-yok', 'Selin Aydın', 'uye', 'aktif', 'Ön yüz geliştirici', 'CSS ile resim yaparım.', 'İstanbul', 380, NOW(), DATE_SUB(NOW(), INTERVAL 175680 MINUTE), DATE_SUB(NOW(), INTERVAL 31 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (107, 'emre_k', 'emre_k@ornek.invalid', '!ornek-giris-yok', 'Emre Koç', 'uye', 'aktif', '', 'Hobi olarak oyun geliştiriyorum.', 'Konya', 120, NOW(), DATE_SUB(NOW(), INTERVAL 266400 MINUTE), DATE_SUB(NOW(), INTERVAL 224 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (108, 'deniz_o', 'deniz_o@ornek.invalid', '!ornek-giris-yok', 'Deniz Öztürk', 'uye', 'aktif', 'Ürün yöneticisi', 'Kullanıcıyı dinleyen ürünler yapmayı seviyorum.', 'Ankara', 205, NOW(), DATE_SUB(NOW(), INTERVAL 472320 MINUTE), DATE_SUB(NOW(), INTERVAL 518 MINUTE));
INSERT INTO kullanicilar (id, kadi, eposta, sifre_ozet, ad, rol, durum, unvan, biyografi, konum, itibar, eposta_dogrulandi, olusturma, son_gorulme) VALUES (109, 'kaan_e', 'kaan_e@ornek.invalid', '!ornek-giris-yok', 'Kaan Erdem', 'uye', 'aktif', '', 'Yeni başladım, sorularım çok olacak.', 'Trabzon', 45, NOW(), DATE_SUB(NOW(), INTERVAL 1016640 MINUTE), DATE_SUB(NOW(), INTERVAL 28 MINUTE));

INSERT INTO etiketler (id, ad, slug) VALUES (1, 'duyuru', 'duyuru');
INSERT INTO etiketler (id, ad, slug) VALUES (2, 'başlangıç', 'baslangic');
INSERT INTO etiketler (id, ad, slug) VALUES (3, 'php', 'php');
INSERT INTO etiketler (id, ad, slug) VALUES (4, 'güvenlik', 'guvenlik');
INSERT INTO etiketler (id, ad, slug) VALUES (5, 'oturum', 'oturum');
INSERT INTO etiketler (id, ad, slug) VALUES (6, 'javascript', 'javascript');
INSERT INTO etiketler (id, ad, slug) VALUES (7, 'mobil', 'mobil');
INSERT INTO etiketler (id, ad, slug) VALUES (8, 'css', 'css');
INSERT INTO etiketler (id, ad, slug) VALUES (9, 'tailwind', 'tailwind');
INSERT INTO etiketler (id, ad, slug) VALUES (10, 'tasarım', 'tasarim');
INSERT INTO etiketler (id, ad, slug) VALUES (11, 'ux', 'ux');
INSERT INTO etiketler (id, ad, slug) VALUES (12, 'formlar', 'formlar');
INSERT INTO etiketler (id, ad, slug) VALUES (13, 'erişilebilirlik', 'erisilebilirlik');
INSERT INTO etiketler (id, ad, slug) VALUES (14, 'flutter', 'flutter');
INSERT INTO etiketler (id, ad, slug) VALUES (15, 'kotlin', 'kotlin');
INSERT INTO etiketler (id, ad, slug) VALUES (16, 'arama', 'arama');
INSERT INTO etiketler (id, ad, slug) VALUES (17, 'mysql', 'mysql');
INSERT INTO etiketler (id, ad, slug) VALUES (18, 'türkçe', 'turkce');
INSERT INTO etiketler (id, ad, slug) VALUES (19, 'öneri', 'oneri');
INSERT INTO etiketler (id, ad, slug) VALUES (20, 'anket', 'anket');
INSERT INTO etiketler (id, ad, slug) VALUES (21, 'tanışma', 'tanisma');
INSERT INTO etiketler (id, ad, slug) VALUES (22, 'api', 'api');
INSERT INTO etiketler (id, ad, slug) VALUES (23, 'rest', 'rest');
INSERT INTO etiketler (id, ad, slug) VALUES (24, 'docker', 'docker');
INSERT INTO etiketler (id, ad, slug) VALUES (25, 'saat-dilimi', 'saat-dilimi');
INSERT INTO etiketler (id, ad, slug) VALUES (26, 'haftalık', 'haftalik');
INSERT INTO etiketler (id, ad, slug) VALUES (27, 'kontrol-listesi', 'kontrol-listesi');
INSERT INTO etiketler (id, ad, slug) VALUES (28, 'koyu-tema', 'koyu-tema');

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (1, 'tartisma', 2, 100, 'Topluluğa hoş geldiniz: başlamadan önce okuyun', 'topluluga-hos-geldiniz-baslamadan-once-okuyun', 'Merhaba ve hoş geldiniz! 👋 Bu forum; soru sormak, deneyim paylaşmak ve makale yayınlamak için kuruldu. Birkaç ipucu: - Soru sormadan önce aramayı kullanın, sorunuz daha önce yanıtlanmış olabilir. - Ba', 'Merhaba ve hoş geldiniz! 👋\n\nBu forum; soru sormak, deneyim paylaşmak ve **makale** yayınlamak için kuruldu. Birkaç ipucu:\n\n- Soru sormadan önce aramayı kullanın, sorunuz daha önce yanıtlanmış olabilir.\n- Başlıkta sorunu açıkça yazın.\n- Sorunuz çözülünce işe yarayan yanıtı **çözüm** olarak işaretleyin.\n\nKuralların tamamı için [topluluk kurallarına](/kurallar) göz atın. İyi sohbetler!', '', '', 1, 0, 1668, 1, DATE_SUB(NOW(), INTERVAL 28800 MINUTE), DATE_SUB(NOW(), INTERVAL 28800 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (1, 1);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (1, 2);

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (2, 'makale', 10, 101, 'PHP 8.5''te güvenli oturum yönetimi: adım adım rehber', 'php-8-5-te-guvenli-oturum-yonetimi-adim-adim-rehber', 'Oturum yönetimi, web uygulamalarında en sık hata yapılan konulardan biri. Bu yazıda PHP 8.5 ile güvenli bir oturum altyapısını adım adım kuruyoruz. Çerez ayarları Oturum çerezini her zaman HttpOnly, S', 'Oturum yönetimi, web uygulamalarında en sık hata yapılan konulardan biri. Bu yazıda PHP 8.5 ile güvenli bir oturum altyapısını adım adım kuruyoruz.\n\n## Çerez ayarları\n\nOturum çerezini her zaman `HttpOnly`, `Secure` ve `SameSite=Lax` ile başlatın:\n\n```php\nsession_set_cookie_params([\n    ''httponly'' => true,\n    ''secure'' => true,\n    ''samesite'' => ''Lax'',\n]);\nsession_start();\n```\n\n## Oturum sabitlemeye karşı\n\nGiriş yapıldığı anda `session_regenerate_id(true)` çağırın. Böylece saldırganın önceden bildiği bir oturum kimliği geçersiz olur.\n\n## Şifre değişince\n\nKullanıcı şifresini değiştirdiğinde diğer cihazlardaki oturumları da kapatın. Bunun için kullanıcı tablosunda bir *oturum sürümü* tutup her istekte karşılaştırmak yeterli.\n\n> Güvenlik bir özellik değil, bir süreçtir.\n\nSorularınızı yorumlara yazabilirsiniz.', '', '', 0, 1, 3476, 1, DATE_SUB(NOW(), INTERVAL 1560 MINUTE), DATE_SUB(NOW(), INTERVAL 1560 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (2, 3);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (2, 4);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (2, 5);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (1, 2, 105, 'Çok net bir yazı olmuş. Oturum sürümü fikri özellikle işime yaradı.', '', 3, DATE_SUB(NOW(), INTERVAL 1300 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (2, 2, 104, '"Hatırla beni" çerezi için de bir yazı gelir mi?', '', 7, DATE_SUB(NOW(), INTERVAL 1200 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (3, 2, 101, '@elif_s güzel fikir, sıradaki yazı o olsun 🙂', '', 9, DATE_SUB(NOW(), INTERVAL 1150 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (3, 'tartisma', 6, 104, 'Mobil menü bir bağlantıya tıklayınca kapanmıyor', 'mobil-menu-bir-baglantiya-tiklayinca-kapanmiyor', 'Merhaba, sitemdeki mobil menü açılıyor ama bir bağlantıya tıkladığımda sayfa değişiyor, menü açık kalıyor (tek sayfalık bir uygulama). Şu an şöyle yapıyorum: js menuBtn.addEventListener(''click'', () =>', 'Merhaba, sitemdeki mobil menü açılıyor ama bir bağlantıya tıkladığımda sayfa değişiyor, menü açık kalıyor (tek sayfalık bir uygulama).\n\nŞu an şöyle yapıyorum:\n\n```js\nmenuBtn.addEventListener(''click'', () => menu.classList.toggle(''acik''));\n```\n\nNe eklemem gerekiyor?', '', '', 0, 0, 2318, 1, DATE_SUB(NOW(), INTERVAL 95 MINUTE), DATE_SUB(NOW(), INTERVAL 95 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (3, 6);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (3, 7);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (4, 3, 106, 'Menüdeki bağlantılara da bir dinleyici ekleyip menüyü kapatman yeterli:\n\n```js\nmenu.querySelectorAll(''a'').forEach(a =>\n  a.addEventListener(''click'', () => menu.classList.remove(''acik''))\n);\n```\n\nAyrıca `aria-expanded` değerini de güncellemeyi unutma.', '', 0, DATE_SUB(NOW(), INTERVAL 80 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (5, 3, 104, 'Çok teşekkürler @selin_a, işe yaradı! 🙏', '', 2, DATE_SUB(NOW(), INTERVAL 70 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (4, 'tartisma', 10, 106, 'Tailwind ile koyu tema: class mı, media query mi?', 'tailwind-ile-koyu-tema-class-mi-media-query-mi', 'Yeni projede koyu temayı nasıl yöneteceğime karar veremedim. prefers-color-scheme ile otomatik mi gitmeli, yoksa kullanıcıya düğme verip data-theme ile mi? Sizin tercihiniz ve gerekçeniz nedir?', 'Yeni projede koyu temayı nasıl yöneteceğime karar veremedim. `prefers-color-scheme` ile otomatik mi gitmeli, yoksa kullanıcıya düğme verip `data-theme` ile mi?\n\nSizin tercihiniz ve gerekçeniz nedir?', '', '', 0, 0, 3502, 1, DATE_SUB(NOW(), INTERVAL 300 MINUTE), DATE_SUB(NOW(), INTERVAL 300 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (4, 8);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (4, 9);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (4, 10);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (6, 4, 102, 'İkisini birleştiriyorum: varsayılan olarak sistem tercihini okuyup kullanıcı seçimini `localStorage`''a yazıyorum. Böylece hem otomatik hem de kontrol kullanıcıda.', '', 5, DATE_SUB(NOW(), INTERVAL 250 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (7, 4, 101, 'Ben de aynı yöntemi kullanıyorum. Sayfa yüklenmeden önce `<head>` içinde küçük bir betikle temayı uygularsan beyaz yanıp sönme de olmuyor.', '', 4, DATE_SUB(NOW(), INTERVAL 200 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (8, 4, 100, 'Bir not: kullanıcı seçimini saklarken CSP kullanıyorsan satır içi betiğe nonce vermen gerekecek.', '', 2, DATE_SUB(NOW(), INTERVAL 150 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (5, 'makale', 12, 102, 'Mobilde form tasarımı: dokunmatik ekran için 9 kural', 'mobilde-form-tasarimi-dokunmatik-ekran-icin-9-kural', 'Mobil kullanıcıların çoğu formu yarıda bırakır. Çoğu zaman sorun içerik değil, dokunmatik ekrana uygun olmayan tasarımdır. 1. Dokunma alanı en az 44 piksel Düğme ve bağlantıların dokunma alanı en az 4', 'Mobil kullanıcıların çoğu formu yarıda bırakır. Çoğu zaman sorun içerik değil, dokunmatik ekrana uygun olmayan tasarımdır.\n\n## 1. Dokunma alanı en az 44 piksel\n\nDüğme ve bağlantıların dokunma alanı en az 44×44 px olmalı.\n\n## 2. Doğru klavyeyi açın\n\nE-posta alanında `type="email"`, telefon alanında `type="tel"` kullanın. Doğru klavye yazmayı hızlandırır.\n\n## 3. Yazı boyutu 16 px\n\niOS, 16 pikselden küçük yazılı alanlara odaklanınca sayfayı yakınlaştırır.\n\n## 4. Etiketleri gizlemeyin\n\nYer tutucu metin etiketin yerini tutmaz; yazmaya başlayınca kaybolur.\n\n## 5. Hataları alanın hemen altında gösterin\n\n…ve kalan dört kural için yorumlarda tartışalım!', '', '', 0, 0, 1803, 1, DATE_SUB(NOW(), INTERVAL 3000 MINUTE), DATE_SUB(NOW(), INTERVAL 3000 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (5, 7);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (5, 11);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (5, 12);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (5, 13);

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (6, 'tartisma', 11, 103, 'Flutter mı, yerel geliştirme mi? 2026 itibarıyla deneyimleriniz', 'flutter-mi-yerel-gelistirme-mi-2026-itibariyla-deneyimleriniz', 'Küçük bir ekip olarak yeni bir uygulamaya başlıyoruz. Flutter ile tek kod tabanı mı, yoksa Kotlin + Swift ile yerel geliştirme mi? Performans, ekip yetkinliği ve bakım maliyeti açısından deneyimlerini', 'Küçük bir ekip olarak yeni bir uygulamaya başlıyoruz. Flutter ile tek kod tabanı mı, yoksa Kotlin + Swift ile yerel geliştirme mi?\n\nPerformans, ekip yetkinliği ve bakım maliyeti açısından deneyimlerinizi merak ediyorum.', '', '', 0, 0, 2797, 1, DATE_SUB(NOW(), INTERVAL 540 MINUTE), DATE_SUB(NOW(), INTERVAL 540 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (6, 14);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (6, 7);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (6, 15);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (9, 6, 105, 'Küçük ekip ve hızlı teslim önemliyse Flutter. Platforma özgü yoğun donanım işi varsa yerel.', '', 1, DATE_SUB(NOW(), INTERVAL 400 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (10, 6, 101, 'Ekibinizde zaten Kotlin bilen varsa Kotlin Multiplatform''a da bakın; iş mantığını paylaşıp arayüzü yerel yazabilirsiniz.', '', 1, DATE_SUB(NOW(), INTERVAL 380 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (7, 'tartisma', 7, 105, 'Arama sonuçlarında Türkçe karakterli kelimeler eksik çıkıyor', 'arama-sonuclarinda-turkce-karakterli-kelimeler-eksik-cikiyor', '"şifre" diye arattığımda sonuç çıkmıyor ama "sifre" yazınca çıkıyor. Veritabanı karşılaştırma ayarıyla (collation) ilgili olabilir mi?', '"şifre" diye arattığımda sonuç çıkmıyor ama "sifre" yazınca çıkıyor. Veritabanı karşılaştırma ayarıyla (collation) ilgili olabilir mi?', '', '', 0, 0, 3152, 1, DATE_SUB(NOW(), INTERVAL 1800 MINUTE), DATE_SUB(NOW(), INTERVAL 1800 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (7, 16);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (7, 17);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (7, 18);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (11, 7, 100, 'Evet, tablo `utf8mb4_turkish_ci` karşılaştırmasıyla oluşturulmuş olmalı. Bunu düzelttik, tekrar dener misin?', '', 1, DATE_SUB(NOW(), INTERVAL 1500 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (12, 7, 105, 'Şimdi düzgün çalışıyor, teşekkürler!', '', 5, DATE_SUB(NOW(), INTERVAL 1400 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (8, 'tartisma', 8, 108, 'Öneri: konulara anket ekleyebilelim', 'oneri-konulara-anket-ekleyebilelim', 'Bazı tartışmalar aslında bir oylamaya dönüşüyor. Konu açarken isteğe bağlı bir anket eklenebilse güzel olur. Siz ne dersiniz?', 'Bazı tartışmalar aslında bir oylamaya dönüşüyor. Konu açarken isteğe bağlı bir anket eklenebilse güzel olur. Siz ne dersiniz?', '', '', 0, 0, 2857, 1, DATE_SUB(NOW(), INTERVAL 4200 MINUTE), DATE_SUB(NOW(), INTERVAL 4200 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (8, 19);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (8, 20);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (13, 8, 103, '+1, özellikle Öneriler forumunda çok işe yarar.', '', 9, DATE_SUB(NOW(), INTERVAL 4000 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (14, 8, 104, 'Ben de destekliyorum. Sonuçlar oy verince görünse daha tarafsız olur.', '', 4, DATE_SUB(NOW(), INTERVAL 3800 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (9, 'tartisma', 4, 109, 'Merhaba, ben Kaan — yazılıma yeni başladım', 'merhaba-ben-kaan-yazilima-yeni-basladim', 'Herkese merhaba! Trabzon''dan yazıyorum, birkaç aydır Python öğreniyorum. Burada çok şey öğreneceğimi düşünüyorum. Başlangıç için önerileriniz var mı?', 'Herkese merhaba! Trabzon''dan yazıyorum, birkaç aydır Python öğreniyorum. Burada çok şey öğreneceğimi düşünüyorum. Başlangıç için önerileriniz var mı?', '', '', 0, 0, 395, 1, DATE_SUB(NOW(), INTERVAL 180 MINUTE), DATE_SUB(NOW(), INTERVAL 180 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (9, 21);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (9, 2);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (15, 9, 100, 'Hoş geldin Kaan! Soru & Cevap forumu tam sana göre. Takıldığın yerde çekinmeden sor.', '', 7, DATE_SUB(NOW(), INTERVAL 150 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (16, 9, 104, 'Hoş geldin! Ben de öğrenciyim, Python için küçük projeler yapmanı öneririm.', '', 8, DATE_SUB(NOW(), INTERVAL 120 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (10, 'makale', 10, 101, 'REST API tasarlarken yapılan 7 yaygın hata', 'rest-api-tasarlarken-yapilan-7-yaygin-hata', 'İyi bir API, onu kullanan geliştiricinin zamanına saygı duyar. İşte en sık gördüğüm hatalar: 1. Tutarsız adlandırma (/getUsers, /user-list…) 2. Her hatada 200 döndürmek 3. Sayfalama olmadan liste dönd', 'İyi bir API, onu kullanan geliştiricinin zamanına saygı duyar. İşte en sık gördüğüm hatalar:\n\n1. Tutarsız adlandırma (`/getUsers`, `/user-list`…)\n2. Her hatada `200` döndürmek\n3. Sayfalama olmadan liste döndürmek\n4. Kimlik doğrulama için oturum çerezine güvenmek\n5. Hata mesajlarında iç ayrıntıları sızdırmak\n6. Sürümlendirme yapmamak\n7. Hız sınırı koymamak\n\n## Uygulama parolaları\n\nBetiklerin ve otomasyon araçlarının API''ye erişimi için kullanıcının asıl şifresi yerine **uygulama parolası** kullanmak hem güvenli hem pratik: her parola ayrı ayrı iptal edilebilir.\n\n```bash\ncurl -u "kullanici:abcd efgh ijkl mnop qrst uvwx" https://ornek.com/api/v1/ben\n```', '', '', 0, 0, 1062, 1, DATE_SUB(NOW(), INTERVAL 5760 MINUTE), DATE_SUB(NOW(), INTERVAL 5760 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (10, 22);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (10, 23);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (10, 4);

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (11, 'tartisma', 6, 107, 'Docker konteynerinde saat dilimi yanlış görünüyor', 'docker-konteynerinde-saat-dilimi-yanlis-gorunuyor', 'Konteyner içinde date komutu UTC gösteriyor, uygulama da kayıtları 3 saat geri yazıyor. Saat dilimini nasıl ayarlarım?', 'Konteyner içinde `date` komutu UTC gösteriyor, uygulama da kayıtları 3 saat geri yazıyor. Saat dilimini nasıl ayarlarım?', '', '', 0, 0, 3140, 1, DATE_SUB(NOW(), INTERVAL 840 MINUTE), DATE_SUB(NOW(), INTERVAL 840 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (11, 24);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (11, 25);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (17, 11, 105, '`TZ` ortam değişkenini ver ve `tzdata` paketinin kurulu olduğundan emin ol:\n\n```yaml\nenvironment:\n  - TZ=Europe/Istanbul\n```\n\nPHP için ayrıca `date.timezone` ayarını yap.', '', 1, DATE_SUB(NOW(), INTERVAL 700 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (12, 'tartisma', 3, 100, 'Haftalık konu: bu hafta ne üzerinde çalışıyorsunuz?', 'haftalik-konu-bu-hafta-ne-uzerinde-calisiyorsunuz', 'Her hafta olduğu gibi: üzerinde çalıştığınız projeyi, öğrendiğiniz yeni bir şeyi ya da takıldığınız bir konuyu paylaşın. 🚀', 'Her hafta olduğu gibi: üzerinde çalıştığınız projeyi, öğrendiğiniz yeni bir şeyi ya da takıldığınız bir konuyu paylaşın. 🚀', '', '', 1, 0, 2441, 1, DATE_SUB(NOW(), INTERVAL 1200 MINUTE), DATE_SUB(NOW(), INTERVAL 1200 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (12, 26);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (18, 12, 101, 'Uygulama parolalarıyla çalışan küçük bir REST API yazıyorum.', '', 9, DATE_SUB(NOW(), INTERVAL 1100 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (19, 12, 102, 'Mobil form akışlarını sadeleştiriyorum, bir de bununla ilgili makale yazdım.', '', 5, DATE_SUB(NOW(), INTERVAL 1000 MINUTE));
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (20, 12, 103, 'Flutter ile çevrimdışı çalışan bir not uygulaması.', '', 9, DATE_SUB(NOW(), INTERVAL 900 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (13, 'makale', 12, 102, 'Erişilebilirlik kontrol listesi: yayına almadan önce 10 madde', 'erisilebilirlik-kontrol-listesi-yayina-almadan-once-10-madde', 'Erişilebilirlik sonradan eklenen bir özellik değil; baştan tasarımın parçası olmalı. Yayına almadan önce şu listeyi kontrol edin: - Her sayfada tek bir h1 var mı? - Görsellerde anlamlı alt metni var m', 'Erişilebilirlik sonradan eklenen bir özellik değil; baştan tasarımın parçası olmalı. Yayına almadan önce şu listeyi kontrol edin:\n\n- Her sayfada tek bir `h1` var mı?\n- Görsellerde anlamlı `alt` metni var mı?\n- Klavyeyle tüm etkileşimlere ulaşılabiliyor mu?\n- Odak göstergesi görünür mü?\n- Renk kontrastı en az 4.5:1 mi?\n- Form alanlarının etiketleri var mı?\n- Hata mesajları alanla ilişkilendirilmiş mi?\n- Hareket azaltma tercihine uyuluyor mu?\n- Sayfa 200% yakınlaştırmada bozulmuyor mu?\n- Ekran okuyucuyla en az bir kez test edildi mi?', '', '', 0, 0, 1615, 1, DATE_SUB(NOW(), INTERVAL 11520 MINUTE), DATE_SUB(NOW(), INTERVAL 11520 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (13, 13);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (13, 11);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (13, 27);

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (14, 'tartisma', 10, 103, 'MySQL FULLTEXT araması kısa kelimeleri bulmuyor', 'mysql-fulltext-aramasi-kisa-kelimeleri-bulmuyor', '3 harfli kelimeler (ör. "php", "api") aramada çıkmıyor. innodb_ft_min_token_size değerini düşürmek dışında bir yol var mı?', '3 harfli kelimeler (ör. "php", "api") aramada çıkmıyor. `innodb_ft_min_token_size` değerini düşürmek dışında bir yol var mı?', '', '', 0, 0, 609, 1, DATE_SUB(NOW(), INTERVAL 2400 MINUTE), DATE_SUB(NOW(), INTERVAL 2400 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (14, 17);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (14, 16);
INSERT INTO yanitlar (id, gonderi_id, kullanici_id, icerik, icerik_html, begeni_sayisi, olusturma) VALUES (21, 14, 105, 'InnoDB için `innodb_ft_min_token_size` varsayılan olarak 3. Değiştirince indeksi yeniden oluşturman gerekiyor. Alternatif olarak kısa sorgularda `LIKE` ile yedek arama yapabilirsin.', '', 0, DATE_SUB(NOW(), INTERVAL 2000 MINUTE));

INSERT INTO gonderiler (id, tur, kategori_id, kullanici_id, baslik, slug, ozet, icerik, icerik_html, kapak, sabit, one_cikan, goruntulenme, okuma_dk, olusturma, son_etkinlik) VALUES (15, 'tartisma', 8, 106, 'Koyu temada kod bloklarının rengi daha okunaklı olabilir', 'koyu-temada-kod-bloklarinin-rengi-daha-okunakli-olabilir', 'Koyu temada satır içi kod parçaları zeminle fazla karışıyor. Biraz daha kontrastlı bir zemin önerebilir miyim?', 'Koyu temada satır içi kod parçaları zeminle fazla karışıyor. Biraz daha kontrastlı bir zemin önerebilir miyim?', '', '', 0, 0, 1906, 1, DATE_SUB(NOW(), INTERVAL 2880 MINUTE), DATE_SUB(NOW(), INTERVAL 2880 MINUTE));
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (15, 10);
INSERT INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (15, 28);

UPDATE gonderiler SET cozum_yanit_id = 4 WHERE id = 3;
UPDATE gonderiler SET cozum_yanit_id = 11 WHERE id = 7;
UPDATE gonderiler SET cozum_yanit_id = 17 WHERE id = 11;
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 1);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 1);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (103, 'gonderi', 1);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 1);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (100, 'gonderi', 1);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (107, 'gonderi', 1);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 1);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (105, 'gonderi', 2);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 2);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (109, 'gonderi', 2);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (108, 'gonderi', 2);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 3);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 3);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 4);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (108, 'gonderi', 4);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (103, 'gonderi', 4);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 4);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (107, 'gonderi', 4);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 5);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (108, 'gonderi', 5);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (103, 'gonderi', 5);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (105, 'gonderi', 5);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (100, 'gonderi', 6);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (103, 'gonderi', 6);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (109, 'gonderi', 6);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (105, 'gonderi', 7);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 7);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 7);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (100, 'gonderi', 7);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 7);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (107, 'gonderi', 7);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 7);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (107, 'gonderi', 8);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 8);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (107, 'gonderi', 9);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 9);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 9);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 9);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 9);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (109, 'gonderi', 9);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 10);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 10);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (108, 'gonderi', 10);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 10);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 10);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (108, 'gonderi', 11);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (107, 'gonderi', 11);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (100, 'gonderi', 12);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 13);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 13);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (108, 'gonderi', 13);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 13);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (105, 'gonderi', 13);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (103, 'gonderi', 13);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (100, 'gonderi', 13);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 14);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (107, 'gonderi', 14);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 14);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (108, 'gonderi', 14);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (100, 'gonderi', 15);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (101, 'gonderi', 15);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (104, 'gonderi', 15);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (106, 'gonderi', 15);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (105, 'gonderi', 15);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (102, 'gonderi', 15);
INSERT IGNORE INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (109, 'gonderi', 15);

-- Sayaçlar ve son etkinlik (içerik HTML'i kurulumda PHP ile üretilir)
UPDATE gonderiler g SET yanit_sayisi = (SELECT COUNT(*) FROM yanitlar y WHERE y.gonderi_id = g.id AND y.durum = 'yayinda'), son_yanit_id = (SELECT MAX(id) FROM yanitlar y WHERE y.gonderi_id = g.id AND y.durum = 'yayinda'), begeni_sayisi = (SELECT COUNT(*) FROM begeniler b WHERE b.hedef_tur = 'gonderi' AND b.hedef_id = g.id);
UPDATE gonderiler g SET son_etkinlik = COALESCE((SELECT MAX(olusturma) FROM yanitlar y WHERE y.gonderi_id = g.id), g.olusturma);
UPDATE kullanicilar u SET gonderi_sayisi = (SELECT COUNT(*) FROM gonderiler g WHERE g.kullanici_id = u.id AND g.durum = 'yayinda'), yanit_sayisi = (SELECT COUNT(*) FROM yanitlar y WHERE y.kullanici_id = u.id AND y.durum = 'yayinda'), cozum_sayisi = (SELECT COUNT(*) FROM gonderiler g JOIN yanitlar y ON y.id = g.cozum_yanit_id WHERE y.kullanici_id = u.id);
UPDATE etiketler e SET kullanim = (SELECT COUNT(*) FROM gonderi_etiket ge WHERE ge.etiket_id = e.id);
UPDATE kategoriler k SET gonderi_sayisi = (SELECT COUNT(*) FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda'), yanit_sayisi = (SELECT COALESCE(SUM(yanit_sayisi), 0) FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda'), son_gonderi_id = (SELECT id FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda' ORDER BY son_etkinlik DESC LIMIT 1);
INSERT INTO takipler (kullanici_id, gonderi_id) SELECT kullanici_id, id FROM gonderiler;
