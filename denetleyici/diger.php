<?php
/** Diğer: web uygulaması bildirimi (PWA), site haritası, robots.txt ve topluluk kuralları. */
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

function robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /hesap\nDisallow: /yonetim\nDisallow: /api/\nDisallow: /parca/\nDisallow: /ara\nDisallow: /yeni\nDisallow: /bildirim\n\nSitemap: " . tam_url('/sitemap.xml') . "\n";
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
