<div align="center">

# 💬 Kozba Forum

**Saf PHP ile yazılmış, framework'süz, hızlı ve modern forum + blog yazılımı.**

Soru-cevap, tartışma, blog, rol bazlı yetkilendirme, REST API ve modern bir yönetim paneli, hepsi tek bir pakette.

[![PHP](https://img.shields.io/badge/PHP-8.5+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mariadb.org/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-3.4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![License: MIT](https://img.shields.io/badge/Lisans-MIT-22c55e?style=for-the-badge)](LICENSE)

[**🌐 Canlı demo: forum.kozba.net**](https://forum.kozba.net)

<img src="docs/ekran/anasayfa.webp" alt="Kozba Forum anasayfa" width="100%">

</div>

---

## ✨ Özellikler

<table>
<tr>
<td width="50%" valign="top">

### 🗨️ Topluluk
- Bölüm ve forum yapısı (klasik forum listesi, son mesajlar)
- Tartışma ve **blog yazısı** olmak üzere iki gönderi türü
- Markdown düzenleyici, canlı önizleme, kod blokları
- Yanıtı **çözüm** olarak işaretleme
- Beğeni, takip, `@bahsetme` ve bildirimler
- Etiketler (açılıp kapatılabilir, index/noindex ayarı)
- Tam metin arama, üye profilleri, itibar ve onur listesi

</td>
<td width="50%" valign="top">

### 🛡️ Yönetim
- Grafikli özet paneli ve **sunucu ortam raporu**
- **Rol sistemi**: 27 ayrıntılı izin, özel rol oluşturma
- Üye, gönderi, yanıt ve kategori yönetimi
- Toplu işlemler, geri alma ve kalıcı silme
- Her yönetim işleminin **işlem kaydı**
- **Menü düzenleyici**: üst menü, mobil menü ve footer bağlantıları
- Panelden **yeni gönderi ve yanıt** ekleme (kendi adına, bir üye ya da bot adına)
- Bakım modu, site ayarları, SMTP test e-postası
- **Kayıt doğrulama**: Cloudflare Turnstile, soru–cevap, isteğe bağlı e-posta onayı
- **Telegram bildirimleri**: yeni gönderi ve yeni üye mesajları (bot token + sohbet kimliği)

### 🤖 AI Bot
- ChatGPT (OpenAI), DeepSeek ve OpenCode GO sağlayıcıları; model ve API anahtarı panelden seçilir
- Bot hesapları açma, konulara otomatik yorum, otomatik konu açma
- **Konu şablonları**: giriş, gelişme ve sonuç istemleri aynı anda gönderilip birleştirilir; `[BASLIK]`, `[ANAHTARKELIME]`, `[TARZ]` gibi değişkenler, varsayılan / kategoriye bağlı şablon, kopyalama
- Yorumlar için `{{title}}`, `{{first300}}`, `{{message}}` yer tutuculu ana prompt ve kategoriye özel ek promptlar
- Konu seçenekleri (tarz, başlık, kelime, makale stili, dil kıvamı, perspektif, paragraf)
- Günlük görev: günde N hesap / yorum / konu, işler 12 saate yayılır (cron ya da site trafiğiyle)

</td>
</tr>
<tr>
<td width="50%" valign="top">

### 🔍 SEO
- Dinamik **Schema.org** (`DiscussionForumPosting`, `BlogPosting`, `BreadcrumbList`, `WebSite`, `Organization`)
- Otomatik `sitemap.xml` ve `robots.txt`
- Temiz adresler (`/konu/...`, `/blog/...`), 301 yönlendirmeleri
- Canonical, Open Graph ve robots etiketleri

</td>
<td width="50%" valign="top">

### ⚡ Performans ve güvenlik
- Sıfır harici istek: yazı tipi, ikon, görsel hepsi yerel
- Yüklenen her görsel otomatik **WebP**'ye çevrilir
- AJAX ile yüklenen anasayfa sekmeleri
- CSRF koruması, hız sınırı, güvenli oturum çerezleri
- Uygulama parolalı **REST API** (`/api/v1`)
- Koyu / açık tema, erişilebilir (ARIA) arayüz, PWA manifest

</td>
</tr>
</table>

## 📸 Ekran görüntüleri

| Forum listesi | Blog yazısı |
|---|---|
| <img src="docs/ekran/forumlar.webp" alt="Forum listesi"> | <img src="docs/ekran/blog-yazisi.webp" alt="Blog yazısı"> |

<p align="center"><b>Yönetim paneli</b><br><img src="docs/ekran/yonetim.webp" alt="Yönetim paneli özet sayfası" width="100%"></p>

## 🧰 Gereksinimler

| Bileşen | Sürüm |
|---|---|
| PHP | 8.3+ (`pdo_mysql`, `gd` + WebP desteği, `mbstring`) |
| Veritabanı | MySQL 8 / MariaDB 10.6+ |
| Web sunucusu | nginx veya Apache (`mod_rewrite`) |

## 🚀 Kurulum

### Web sihirbazıyla (paylaşımlı hosting)

1. Hosting panelinizde boş bir MySQL / MariaDB veritabanı ve ona tam yetkili bir kullanıcı oluşturun.
2. Dosyaları sitenin kök klasörüne yükleyin (`index.php` doğrudan `public_html` içinde olmalı, alt klasörde değil).
3. Site adresini açın: kurulum sihirbazı (`/kurulum/`) kendiliğinden başlar. Sunucu gereksinimlerini denetler, veritabanı ve yönetici bilgilerini ister, tabloları (isteğe bağlı örnek içerikle) kurar ve `ayar.php` dosyasını yazar.
4. Kurulum bitince sihirbaz kapanır; yönetici hesabınızla giriş yapıp panelden e-posta (SMTP) ve diğer ayarları tamamlayın.

nginx kullanıyorsanız `nginx.conf.ornek` içindeki kuralları ekleyin (`/kurulum/` adresi bu kurallarla açılır).

### Komut satırıyla

```bash
# 1. Depoyu klonlayın
git clone https://github.com/k0zba/kozba-forum.git
cd kozba-forum

# 2. Yapılandırma dosyasını oluşturun ve veritabanı / e-posta bilgilerini girin
cp ayar.ornek.php ayar.php

# 3. Veritabanı şemasını kurun (--ornek: örnek içerikle birlikte)
php kurulum/arac.php sema --ornek

# 4. Yönetici hesabı açın (şifre standart girdiden okunur)
php kurulum/arac.php yonetici admin admin@example.com
```

`ayar.php` içindeki `gizli_anahtar` alanına uzun, rastgele bir değer yazın:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

### Web sunucusu

- **Apache:** Kök dizindeki `.htaccess` yeterlidir.
- **nginx / Plesk:** `nginx.conf.ornek` içeriğini sitenizin ek nginx yönergelerine ekleyin. Kod klasörleri dışarıya kapatılır ve yalnızca `yuklemeler/` altındaki görseller sunulur.

### Yerel geliştirme

```bash
php -S 127.0.0.1:8101 -t . _gelistirme/yerel-sunucu.php
```

### Güncelleme

Yeni sürüme geçtikten sonra eksik tabloları ve sütunları eklemek için:

```bash
php kurulum/arac.php guncelle
```

AI Bot'un günlük görevi için (isteğe bağlı) her 5 dakikada bir cron:

```bash
*/5 * * * * php /site/yolu/kurulum/arac.php bot
```

Cron yoksa site trafiği de sıradaki işleri dakikada en çok bir görev olarak ilerletir.

## 🎨 Tasarımı derleme

Stiller Tailwind CSS 3.4 ile `src/css/input.css` dosyasından derlenir:

```bash
npx tailwindcss@3.4.17 -c tailwind.config.js -i src/css/input.css -o assets/css/style.css --minify
```

Yeni bir ikon kullandığınızda Phosphor ikon alt kümesini yeniden üretin:

```bash
pip install fonttools brotli
python _gelistirme/ikon_alt_kume.py
```

## 🔌 REST API

Kullanıcılar **Hesap → Uygulama parolaları** bölümünden parola oluşturur, API'ye HTTP Basic ile bağlanır.

```bash
curl -u kullanici:uygulama-parolasi https://forum.example.com/api/v1/gonderiler
```

| Yöntem | Uç nokta | Açıklama |
|---|---|---|
| `GET` | `/api/v1/ben` | Oturumdaki kullanıcı ve izinleri |
| `GET` | `/api/v1/kategoriler` · `/api/v1/etiketler` | Forumlar ve etiketler |
| `GET` `POST` | `/api/v1/gonderiler` | Gönderileri listele / oluştur |
| `GET` `PATCH` `DELETE` | `/api/v1/gonderiler/{id}` | Gönderi getir / düzenle / sil |
| `GET` `POST` | `/api/v1/gonderiler/{id}/yanitlar` | Yanıtları listele / yanıt yaz |
| `POST` | `/api/v1/medya` | Görsel yükle (WebP'ye çevrilir) |

## 🗂️ Klasör yapısı

```
├── index.php            Ön denetleyici ve rota tablosu
├── cekirdek/            Çekirdek: veritabanı, oturum, roller, model, yükleme, Markdown
├── denetleyici/         Sayfa ve API denetleyicileri
├── gorunum/             PHP görünümleri (site, hesap, yönetim, e-posta)
├── assets/              Derlenmiş CSS, JS, yazı tipleri, ikonlar ve görseller
├── kurulum/             Şema, güncellemeler, örnek içerik ve komut satırı aracı
├── src/css/             Tailwind kaynak stili
├── yuklemeler/          Kullanıcı yüklemeleri (depoya dahil değildir)
└── _gelistirme/         Yerel sunucu, ikon alt kümesi ve dağıtım betikleri
```

## 📄 Lisans

[MIT](LICENSE) © 2026 [Doğukan KOZBA](https://github.com/k0zba)

Kullanılan açık kaynak bileşenler (Tailwind CSS, Phosphor Icons, Inter) kendi lisanslarıyla birlikte [`licenses/`](licenses/) klasöründedir.
