<?php
/** Diğer: web uygulaması bildirimi (PWA), site haritası, robots.txt, llms.txt, topluluk kuralları ve geliştirme notları. */
declare(strict_types=1);

function manifest(): void
{
    header('Content-Type: application/manifest+json; charset=utf-8');
    header('Cache-Control: public, max-age=86400');
    echo json_encode([
        'name' => ayar('site.ad'), 'short_name' => mb_substr((string) ayar('site.ad'), 0, 12), 'description' => ayar('site.aciklama'),
        'lang' => 'tr', 'start_url' => '/?kaynak=uygulama', 'scope' => '/', 'display' => 'standalone',
        'background_color' => '#0b1220', 'theme_color' => '#0067b2',
        'icons' => [
            ['src' => '/assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => '/assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
            ['src' => '/assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
        'shortcuts' => [
            ['name' => 'Yeni tartışma', 'url' => '/yeni'],
            ['name' => 'Bildirimler', 'url' => '/bildirimler'],
        ],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function site_haritasi(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    $ekle = function (string $yol, ?string $tarih = null) use (&$x) {
        $x .= '<url><loc>' . h(tam_url($yol)) . '</loc>' . ($tarih ? '<lastmod>' . date('Y-m-d', strtotime($tarih)) . '</lastmod>' : '') . "</url>\n";
    };
    $etiketDizinde = etiket_acik() && str_starts_with(etiket_robots(), 'index');
    foreach (array_merge(['/', '/forumlar', '/konular', '/blog', '/uyeler', '/gelistirme-notlari'], $etiketDizinde ? ['/etiketler'] : []) as $y) {
        $ekle($y);
    }
    foreach (hepsi('SELECT slug FROM kategoriler ORDER BY sira') as $k) {
        $ekle('/forum/' . $k['slug']);
    }
    // Blog yazısı olan forumların blog listeleri: /blog/{forum}
    foreach (hepsi("SELECT DISTINCT k.slug FROM kategoriler k JOIN gonderiler g ON g.kategori_id = k.id AND g.tur = 'makale' AND g.durum = 'yayinda'") as $k) {
        $ekle('/blog/' . $k['slug']);
    }
    foreach (hepsi("SELECT id, slug, tur, son_etkinlik FROM gonderiler WHERE durum = 'yayinda' ORDER BY son_etkinlik DESC LIMIT 45000") as $g) {
        $ekle(gonderi_url($g), $g['son_etkinlik']);
    }
    echo $x . '</urlset>';
    exit;
}

/** robots.txt: her istekte üretilir (site adresi ve ayarlara göre). Üye / yönetim / işlem adresleri taranmaz. */
function robots(): void
{
    $kapali = ['/hesap/', '/yonetim/', '/api/', '/parca/', '/ara/', '/yeni/', '/bildirim', '/giris/', '/kayit/', '/cikis/', '/sifremi-unuttum/',
        '/sifre-sifirla/', '/dogrula/', '/dogrulama-gonder/', '/eposta-onayla/', '/liste/', '/gonderi/', '/yanit/', '/takip/', '/begen/', '/onizle/', '/medya/'];
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    echo "User-agent: *\n" . implode('', array_map(fn($y) => 'Disallow: ' . $y . "\n", $kapali))
        . "\nSitemap: " . tam_url('/sitemap.xml') . "\n";
    exit;
}

/** Tek satırlık, Markdown bağlantı metnine uygun açıklama */
function llms_satir(string $metin, int $uzunluk = 160): string
{
    return kisalt(trim((string) preg_replace('/\s+/u', ' ', strip_tags($metin))), $uzunluk);
}

/**
 * llms.txt (llmstxt.org biçimi): yapay zekâ araçları için sitenin özeti; her istekte veritabanından üretilir.
 * Bölümler: ana sayfalar, forumlar, son blog yazıları, popüler konular, (API açıksa) geliştirici API'si.
 */
function llms_txt(): void
{
    $ad = (string) ayar('site.ad', 'Forum');
    $ac = llms_satir((string) ayar('site.aciklama', ''), 300);
    $b = fn(string $baslik, string $yol, string $aciklama = '') => '- [' . str_replace(['[', ']'], ['(', ')'], $baslik) . '](' . tam_url($yol) . ')' . ($aciklama !== '' ? ': ' . $aciklama : '') . "\n";
    $x = '# ' . $ad . "\n\n" . ($ac !== '' ? '> ' . $ac . "\n\n" : '');
    $x .= $ad . ' Türkçe bir topluluk forumudur: üyeler soru sorar, tartışma açar ve blog yazısı paylaşır. Aşağıdaki bağlantılar sitenin herkese açık bölümleridir; tüm sayfalar için site haritasına bakın.' . "\n\n";

    $x .= "## Ana sayfalar\n\n";
    $x .= $b('Anasayfa', '/', 'son konular, forum özeti ve öne çıkanlar');
    $x .= $b('Forumlar', '/forumlar', 'tüm bölümler ve forumlar');
    $x .= $b('Son konular', '/konular', 'en son etkinlik olan tartışmalar');
    $x .= $b('Blog', '/blog', 'rehberler, incelemeler ve uzun yazılar');
    $x .= $b('Üyeler', '/uyeler', 'üye dizini');
    if (etiket_acik() && !str_contains(etiket_robots(), 'noindex')) {
        $x .= $b('Etiketler', '/etiketler', 'konuların etiketleri');
    }
    $x .= $b('Topluluk kuralları', '/kurallar');
    $x .= $b('Geliştirme notları', '/gelistirme-notlari', 'forum yazılımına eklenen özellikler ve düzeltmeler');

    $agac = kategori_agaci();
    if ($agac) {
        $x .= "\n## Forumlar\n";
        foreach ($agac as $bolum) {
            $x .= "\n### " . llms_satir($bolum['bolum']['ad'], 120) . "\n\n";
            foreach ($bolum['forumlar'] as $f) {
                $x .= $b($f['ad'], kategori_url($f), llms_satir((string) $f['aciklama']));
            }
        }
    }
    $makaleler = gonderiler(['tur' => 'makale', 'sirala' => 'yeni', 'limit' => 15]);
    if ($makaleler) {
        $x .= "\n## Son blog yazıları\n\n";
        foreach ($makaleler as $g) {
            $x .= $b($g['baslik'], gonderi_url($g), llms_satir((string) ($g['ozet'] ?? '')));
        }
    }
    $konular = gonderiler(['tur' => 'tartisma', 'sirala' => 'populer', 'limit' => 15]);
    if ($konular) {
        $x .= "\n## Popüler konular\n\n";
        foreach ($konular as $g) {
            $x .= $b($g['baslik'], gonderi_url($g), llms_satir((string) ($g['ozet'] ?? '')));
        }
    }
    $x .= "\n## Optional\n\n";
    $x .= $b('Site haritası', '/sitemap.xml', 'herkese açık tüm sayfaların listesi');
    if (api_acik()) {
        $x .= $b('Geliştirici API\'si', '/api/v1/', 'JSON REST API; okuma herkese açık, yazmak için uygulama parolası gerekir');
    }
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex');
    echo $x;
    exit;
}

/** POST /goruntule/{id}: önbellekten sunulan gönderi sayfalarının görüntülenme sayacı (IP başına 30 dakikada bir) */
function goruntule(string $id): void
{
    $id = (int) $id;
    if ($id > 0 && deger("SELECT 1 FROM gonderiler WHERE id = ? AND durum = 'yayinda'", [$id]) && sinir_kontrol('goruntule:' . istek_ip() . ':' . $id, 1, 1800)) {
        sorgu('UPDATE gonderiler SET goruntulenme = goruntulenme + 1 WHERE id = ?', [$id]);
    }
    http_response_code(204);
    header('Cache-Control: no-store');
    exit;
}

function kurallar(): void
{
    sayfa('kurallar', ['baslik' => 'Topluluk kuralları', 'aciklama' => 'Topluluğumuzda nasıl davrandığımız ve neleri paylaşmadığımız.', 'kanonik' => tam_url('/kurallar')]);
}

/**
 * Bakım modu: siteyi yalnızca moderatör ve yöneticiler görür; diğer herkese 503 bakım sayfası (API'de JSON).
 * Giriş / çıkış açık kalır ki ekip oturum açabilsin. API'de yalnızca ekibin uygulama parolaları çalışır.
 */
function bakim_denetle(): void
{
    $yol = istek_yolu();
    if (in_array($yol, ['/giris', '/cikis', '/robots.txt', '/manifest.webmanifest'], true)) {
        return;
    }
    header('Retry-After: 3600');
    if (str_starts_with($yol, '/api/')) {
        require_once KOK . '/denetleyici/api.php';
        $au = api_kullanici(false);
        if ($au && yetki_var($au, 'bakimda_gir')) {
            header_remove('Retry-After');
            return;
        }
        api_hata('bakim', 'Site bakımda. Lütfen daha sonra tekrar deneyin.', 503);
    }
    $u = aktif_kullanici();
    if ($u && yetki_var($u, 'bakimda_gir')) {
        header_remove('Retry-After');
        return;
    }
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    echo gorunum_yakala('bakim', ['u' => $u]);
    exit;
}

/** /gelistirme-notlari: yazılıma eklenen özellik ve düzeltmeler, tarihe göre (yeniden eskiye) */
function gelistirme_notlari(): void
{
    try {
        $notlar = hepsi('SELECT id, tarih, baslik, icerik_html FROM gelistirme_notlari ORDER BY tarih DESC, id ASC');
    } catch (PDOException) {
        $notlar = [];
    }
    sayfa('gelistirme-notlari', ['baslik' => 'Geliştirme notları', 'aciklama' => 'Forum yazılımına eklenen özellikler, düzeltmeler ve iyileştirmeler.',
        'notlar' => $notlar, 'kanonik' => tam_url('/gelistirme-notlari')]);
}
