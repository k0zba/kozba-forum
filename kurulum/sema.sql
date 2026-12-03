-- Forum veritabanı şeması (MySQL 8 / MariaDB 10.6+, utf8mb4_turkish_ci)
SET NAMES utf8mb4 COLLATE utf8mb4_turkish_ci;

CREATE TABLE kullanicilar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kadi VARCHAR(30) NOT NULL,
  eposta VARCHAR(190) NOT NULL,
  sifre_ozet VARCHAR(255) NOT NULL,
  ad VARCHAR(80) NOT NULL DEFAULT '',
  rol VARCHAR(30) NOT NULL DEFAULT 'uye',
  durum ENUM('bekliyor','aktif','askida') NOT NULL DEFAULT 'bekliyor',
  avatar VARCHAR(190) NOT NULL DEFAULT '',
  kapak VARCHAR(190) NOT NULL DEFAULT '',
  unvan VARCHAR(80) NOT NULL DEFAULT '',
  biyografi VARCHAR(500) NOT NULL DEFAULT '',
  konum VARCHAR(80) NOT NULL DEFAULT '',
  web VARCHAR(190) NOT NULL DEFAULT '',
  itibar INT NOT NULL DEFAULT 0,
  gonderi_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  yanit_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  cozum_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  eposta_dogrulandi DATETIME NULL,
  oturum_surumu INT UNSIGNED NOT NULL DEFAULT 1,
  bildirim_eposta TINYINT(1) NOT NULL DEFAULT 1,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  son_giris DATETIME NULL,
  son_gorulme DATETIME NULL,
  UNIQUE KEY kadi (kadi),
  UNIQUE KEY eposta (eposta),
  KEY itibar (itibar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- E-posta doğrulama, şifre sıfırlama ve e-posta değişikliği jetonları (yalnızca özet saklanır)
CREATE TABLE jetonlar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kullanici_id INT UNSIGNED NOT NULL,
  tur ENUM('dogrulama','sifre','eposta') NOT NULL,
  ozet CHAR(64) NOT NULL,
  veri VARCHAR(190) NOT NULL DEFAULT '',
  bitis DATETIME NOT NULL,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY ozet (ozet),
  KEY kullanici (kullanici_id, tur),
  CONSTRAINT jeton_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE hatirlama (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kullanici_id INT UNSIGNED NOT NULL,
  secici CHAR(18) NOT NULL,
  dogrulayici_ozet CHAR(64) NOT NULL,
  bitis DATETIME NOT NULL,
  UNIQUE KEY secici (secici),
  CONSTRAINT hatirla_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Uygulama parolaları: REST API'ye HTTP Basic ile erişim (kullanıcı adı + uygulama parolası). Parola yalnızca bir kez gösterilir.
CREATE TABLE uygulama_parolalari (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kullanici_id INT UNSIGNED NOT NULL,
  ad VARCHAR(80) NOT NULL,
  ozet VARCHAR(255) NOT NULL,
  on_ek CHAR(4) NOT NULL,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  son_kullanim DATETIME NULL,
  son_ip VARCHAR(45) NOT NULL DEFAULT '',
  KEY kullanici (kullanici_id),
  CONSTRAINT uygulama_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kategoriler iki düzeylidir: üst kayıt (ust_id NULL) bölüm, alt kayıtlar forum
CREATE TABLE kategoriler (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ust_id INT UNSIGNED NULL,
  ad VARCHAR(80) NOT NULL,
  slug VARCHAR(90) NOT NULL,
  aciklama VARCHAR(255) NOT NULL DEFAULT '',
  ikon VARCHAR(40) NOT NULL DEFAULT 'chats-circle',
  renk VARCHAR(20) NOT NULL DEFAULT 'brand',
  sira INT NOT NULL DEFAULT 0,
  yalniz_ekip TINYINT(1) NOT NULL DEFAULT 0,
  gonderi_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  yanit_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  son_gonderi_id INT UNSIGNED NULL,
  UNIQUE KEY slug (slug),
  KEY ust (ust_id, sira)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Gönderiler: tartışma (forum konusu) ya da makale (blog yazısı); ikisi aynı kategorilerde ve akışta yer alır
CREATE TABLE gonderiler (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tur ENUM('tartisma','makale') NOT NULL DEFAULT 'tartisma',
  kategori_id INT UNSIGNED NOT NULL,
  kullanici_id INT UNSIGNED NOT NULL,
  baslik VARCHAR(200) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  ozet VARCHAR(300) NOT NULL DEFAULT '',
  icerik MEDIUMTEXT NOT NULL,
  icerik_html MEDIUMTEXT NOT NULL,
  kapak VARCHAR(190) NOT NULL DEFAULT '',
  durum ENUM('yayinda','taslak','beklemede','silindi') NOT NULL DEFAULT 'yayinda',
  sabit TINYINT(1) NOT NULL DEFAULT 0,
  kilitli TINYINT(1) NOT NULL DEFAULT 0,
  one_cikan TINYINT(1) NOT NULL DEFAULT 0,
  cozum_yanit_id INT UNSIGNED NULL,
  goruntulenme INT UNSIGNED NOT NULL DEFAULT 0,
  yanit_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  begeni_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  okuma_dk SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  son_yanit_id INT UNSIGNED NULL,
  son_etkinlik DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme DATETIME NULL,
  KEY akis (durum, son_etkinlik),
  KEY kategori (kategori_id, durum, sabit, son_etkinlik),
  KEY tur (tur, durum, olusturma),
  KEY kullanici (kullanici_id),
  FULLTEXT KEY arama (baslik, icerik),
  CONSTRAINT gonderi_kategori FOREIGN KEY (kategori_id) REFERENCES kategoriler (id),
  CONSTRAINT gonderi_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE yanitlar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  gonderi_id INT UNSIGNED NOT NULL,
  kullanici_id INT UNSIGNED NOT NULL,
  icerik MEDIUMTEXT NOT NULL,
  icerik_html MEDIUMTEXT NOT NULL,
  durum ENUM('yayinda','silindi') NOT NULL DEFAULT 'yayinda',
  begeni_sayisi INT UNSIGNED NOT NULL DEFAULT 0,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  guncelleme DATETIME NULL,
  duzenleyen_id INT UNSIGNED NULL,
  KEY gonderi (gonderi_id, durum, id),
  KEY kullanici (kullanici_id),
  FULLTEXT KEY arama (icerik),
  CONSTRAINT yanit_gonderi FOREIGN KEY (gonderi_id) REFERENCES gonderiler (id) ON DELETE CASCADE,
  CONSTRAINT yanit_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE etiketler (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ad VARCHAR(40) NOT NULL,
  slug VARCHAR(50) NOT NULL,
  kullanim INT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE gonderi_etiket (
  gonderi_id INT UNSIGNED NOT NULL,
  etiket_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (gonderi_id, etiket_id),
  KEY etiket (etiket_id),
  CONSTRAINT ge_gonderi FOREIGN KEY (gonderi_id) REFERENCES gonderiler (id) ON DELETE CASCADE,
  CONSTRAINT ge_etiket FOREIGN KEY (etiket_id) REFERENCES etiketler (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Beğeniler (gönderi ya da yanıt)
CREATE TABLE begeniler (
  kullanici_id INT UNSIGNED NOT NULL,
  hedef_tur ENUM('gonderi','yanit') NOT NULL,
  hedef_id INT UNSIGNED NOT NULL,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kullanici_id, hedef_tur, hedef_id),
  KEY hedef (hedef_tur, hedef_id),
  CONSTRAINT begeni_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Konu takibi (yanıt bildirimleri) ve yer imleri
CREATE TABLE takipler (
  kullanici_id INT UNSIGNED NOT NULL,
  gonderi_id INT UNSIGNED NOT NULL,
  yer_imi TINYINT(1) NOT NULL DEFAULT 0,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (kullanici_id, gonderi_id),
  KEY gonderi (gonderi_id),
  CONSTRAINT takip_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
  CONSTRAINT takip_gonderi FOREIGN KEY (gonderi_id) REFERENCES gonderiler (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE bildirimler (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kullanici_id INT UNSIGNED NOT NULL,
  tur ENUM('yanit','bahsetme','begeni','cozum','sistem') NOT NULL,
  aktor_id INT UNSIGNED NULL,
  gonderi_id INT UNSIGNED NULL,
  yanit_id INT UNSIGNED NULL,
  metin VARCHAR(255) NOT NULL DEFAULT '',
  okundu TINYINT(1) NOT NULL DEFAULT 0,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY kullanici (kullanici_id, okundu, id),
  CONSTRAINT bildirim_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Yüklenen görseller (editör ve API)
CREATE TABLE medya (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kullanici_id INT UNSIGNED NOT NULL,
  dosya VARCHAR(190) NOT NULL,
  genislik SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  yukseklik SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  boyut INT UNSIGNED NOT NULL DEFAULT 0,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY kullanici (kullanici_id),
  CONSTRAINT medya_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Hız sınırı sayaçları (giriş, kayıt, şifre sıfırlama, API)
CREATE TABLE sinirlar (
  anahtar CHAR(64) NOT NULL PRIMARY KEY,
  sayac INT UNSIGNED NOT NULL DEFAULT 0,
  bitis DATETIME NOT NULL,
  KEY bitis (bitis)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Site ayarları (yönetim panelinden düzenlenecek)
CREATE TABLE ayarlar (
  anahtar VARCHAR(80) NOT NULL PRIMARY KEY,
  deger TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Yönetim işlem kaydı (kim, neyi, ne zaman değiştirdi)
CREATE TABLE IF NOT EXISTS yonetim_kayitlari (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kullanici_id INT UNSIGNED NULL,
  eylem VARCHAR(40) NOT NULL,
  hedef_tur ENUM('kullanici','gonderi','yanit','kategori','rol','sistem') NOT NULL,
  hedef_id INT UNSIGNED NULL,
  ayrinti VARCHAR(255) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY hedef (hedef_tur, hedef_id),
  KEY zaman (olusturma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Günlük aktif üyeler (yönetim grafikleri): üye o gün siteyi en az bir kez açtıysa bir satır
CREATE TABLE IF NOT EXISTS gunluk_aktif (
  gun DATE NOT NULL,
  kullanici_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (gun, kullanici_id),
  KEY kullanici (kullanici_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Roller: yerleşik (sistem=1: uye, yazar, moderator, yonetici) ve panelden eklenen roller; yetkiler JSON izin listesi
CREATE TABLE IF NOT EXISTS roller (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  anahtar VARCHAR(30) NOT NULL,
  ad VARCHAR(60) NOT NULL,
  aciklama VARCHAR(255) NOT NULL DEFAULT '',
  renk VARCHAR(20) NOT NULL DEFAULT 'slate',
  yetkiler TEXT NOT NULL,
  sistem TINYINT(1) NOT NULL DEFAULT 0,
  sira SMALLINT NOT NULL DEFAULT 50,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY anahtar (anahtar)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- AI bot hesapları: normal üyelerdir; bu tabloda olmaları bot olduklarını gösterir (aktif=0: görevlerde kullanılmaz)
CREATE TABLE IF NOT EXISTS bot_uyeler (
  kullanici_id INT UNSIGNED NOT NULL PRIMARY KEY,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- AI bot ek promptları (kategoriye özel çalıştırıcılar; kategori_id doluysa o kategoride kendiliğinden kullanılır)
CREATE TABLE IF NOT EXISTS bot_promptlar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ad VARCHAR(80) NOT NULL,
  tur ENUM('yanit','konu') NOT NULL DEFAULT 'yanit',
  kategori_id INT UNSIGNED NULL,
  icerik TEXT NOT NULL,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY kategori (tur, kategori_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- AI bot görev kuyruğu ve geçmişi (hedef: son_cevapsiz | rastgele | son_konular | kategori)
CREATE TABLE IF NOT EXISTS bot_gorevler (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tur ENUM('yanit','konu') NOT NULL,
  hedef VARCHAR(20) NOT NULL DEFAULT 'son_cevapsiz',
  kategori_id INT UNSIGNED NULL,
  prompt_id INT UNSIGNED NULL,
  kaynak ENUM('elle','gorev') NOT NULL DEFAULT 'elle',
  zaman DATETIME NOT NULL,
  durum ENUM('bekliyor','calisiyor','tamam','hata') NOT NULL DEFAULT 'bekliyor',
  kullanici_id INT UNSIGNED NULL,
  gonderi_id INT UNSIGNED NULL,
  yanit_id INT UNSIGNED NULL,
  sonuc VARCHAR(255) NOT NULL DEFAULT '',
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  bitis DATETIME NULL,
  KEY sira (durum, zaman),
  KEY kullanici (kullanici_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Geliştirme notları (/gelistirme-notlari): yönetim panelinden eklenen sürüm / değişiklik notları (Markdown)
CREATE TABLE IF NOT EXISTS gelistirme_notlari (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tarih DATE NOT NULL,
  baslik VARCHAR(190) NOT NULL,
  icerik MEDIUMTEXT NOT NULL,
  icerik_html MEDIUMTEXT NOT NULL,
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY tarih (tarih)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
