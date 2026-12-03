<?php
/** Akış sayfaları: anasayfa (Forumly Home 5 düzeni), forumlar, tek forum, konu akışı, makaleler, etiketler ve arama. */
declare(strict_types=1);

const LISTE_SAYFA = 20;

/**
 * Liste tercihleri (sıralama / tür) adreste değil oturumda, sayfa yolu başına tutulur:
 * ?sirala= / ?tur= gibi kopya adresler oluşmaz. Sekmeler POST /liste formuyla değişir.
 */
function liste_tercihi(string $alan, string $varsayilan): string
{
    $yol = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return (string) ($_SESSION['liste'][$yol][$alan] ?? $varsayilan);
}

/** Eski ?sirala= / ?tur= adresleri: tercihi oturuma yazıp temiz adrese kalıcı yönlendirir. */
function liste_eski_adres(): void
{
    if (!isset($_GET['sirala']) && !isset($_GET['tur'])) {
        return;
    }
    $yol = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    foreach (['sirala', 'tur'] as $a) {
        if (isset($_GET[$a]) && is_string($_GET[$a])) {
            $_SESSION['liste'][$yol][$a] = mb_substr($_GET[$a], 0, 20);
        }
    }
    $kalan = $_GET;
    unset($kalan['sirala'], $kalan['tur'], $kalan['sayfa']);
    yonlendir($yol . ($kalan ? '?' . http_build_query($kalan) : ''), 301);
}

/** POST /liste: sekme seçimi (yol + sirala ve/veya tur) oturuma yazılır, aynı sayfaya dönülür. */
function liste_tercih_kaydet(): void
{
    $yol = (string) parse_url(guvenli_donus(girdi('yol'), '/'), PHP_URL_PATH);
    foreach (['sirala', 'tur'] as $a) {
        if (isset($_POST[$a]) && is_string($_POST[$a])) {
            $_SESSION['liste'][$yol][$a] = mb_substr($_POST[$a], 0, 20);
        }
    }
    if (count($_SESSION['liste'] ?? []) > 50) {
        array_shift($_SESSION['liste']);
    }
    yonlendir($yol);
}

/** Akış sekmeleri: etkinlik (son), populer, yanitsiz, cozulmus */
function akis_sekmesi(): string
{
    $s = liste_tercihi('sirala', 'etkinlik');
    return in_array($s, ['etkinlik', 'yeni', 'populer', 'yanitsiz', 'cozulmus'], true) ? $s : 'etkinlik';
}

function liste_turu(): string
{
    $t = liste_tercihi('tur', '');
    return in_array($t, ['tartisma', 'makale'], true) ? $t : '';
}

const ANASAYFA_SEKMELERI = ['etkinlik' => 'Son', 'populer' => 'Popüler', 'yanitsiz' => 'Yanıtsız', 'cozulmus' => 'Çözülen'];
const ANASAYFA_LISTE = 10;
const ANASAYFA_EN_COK_SAYFA = 10;

function anasayfa(): void
{
    // Sekmeler ve "daha fazla" AJAX ile yüklenir; eski ?sirala= / ?sayfa= adresleri tek anasayfaya kalıcı yönlenir.
    if (isset($_GET['sirala']) || isset($_GET['sayfa'])) {
        yonlendir('/', 301);
    }
    $sekme = 'etkinlik';
    $one = gonderiler(['one_cikan' => true, 'limit' => 1, 'sirala' => 'yeni'])[0] ?? gonderiler(['sirala' => 'populer', 'limit' => 1, 'gun' => 30])[0] ?? null;
    $sayfa = 1;
    $o = ['sirala' => $sekme, 'limit' => ANASAYFA_LISTE, 'sayfa' => $sayfa];
    sayfa('anasayfa', [
        'hero' => true,
        'one_cikan' => $one,
        'istatistik' => istatistikler(),
        'agac' => kategori_agaci(),
        'son_mesajlar' => forum_son_mesajlar(kategori_agaci()),
        'sekme' => $sekme,
        'konular' => gonderiler($o),
        'toplam' => gonderi_sayisi($o),
        'sayfa' => $sayfa,
        'trend' => gonderiler(['sirala' => 'populer', 'gun' => 7, 'limit' => 5, 'tur' => 'tartisma']),
        'onur' => onur_listesi(3),
        'bekleyen' => gonderiler(['sirala' => 'yanitsiz', 'limit' => 3, 'tur' => 'tartisma']),
        'etiketler' => populer_etiketler(14),
        'cozulenler' => son_cozulenler(4),
        'one_uye' => onur_listesi(1)[0] ?? null,
        'makaleler' => gonderiler(['tur' => 'makale', 'sirala' => 'yeni', 'limit' => 3]),
        'aciklama' => (string) ayar('site.aciklama'),
        'kanonik' => tam_url('/'),
        'sema' => sema_site(),
    ]);
}

/** Anasayfa konu listesi parçası (AJAX): /parca/anasayfa/{sekme}/{sayfa}. Yalnızca liste HTML'i döner, dizine eklenmez. */
function anasayfa_parca(string $sekme, string $sayfa): void
{
    if (!isset(ANASAYFA_SEKMELERI[$sekme])) {
        bulunamadi();
    }
    $sayfa = max(1, min(ANASAYFA_EN_COK_SAYFA, (int) $sayfa));
    $o = ['sirala' => $sekme, 'limit' => ANASAYFA_LISTE, 'sayfa' => $sayfa];
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: private, no-store');
    echo gorunum_yakala('parcalar/anasayfa-konular', ['konular' => gonderiler($o), 'toplam' => gonderi_sayisi($o), 'sekme' => $sekme, 'sayfa' => $sayfa]);
    exit;
}

function forumlar(): void
{
    sayfa('forumlar', ['baslik' => 'Forumlar', 'agac' => kategori_agaci(), 'istatistik' => istatistikler(), 'etiketler' => populer_etiketler(16), 'aciklama' => 'Tüm forumlar ve bölümler.', 'kanonik' => tam_url('/forumlar')]);
}

function forum(string $slug): void
{
    liste_eski_adres();
    $k = kategori_slug($slug) ?? bulunamadi('Bu forum bulunamadı.');
    $sayfa = sayfa_no();
    $sekme = akis_sekmesi();
    $tur = liste_turu();
    if ($k['ust_id'] === null) {
        // Bölüm sayfası: alt forumların tamamındaki gönderiler
        $altlar = hepsi('SELECT * FROM kategoriler WHERE ust_id = ? ORDER BY sira, id', [$k['id']]);
        $o = ['kategoriler' => array_column($altlar, 'id') ?: [-1], 'sirala' => $sekme, 'tur' => $tur, 'limit' => LISTE_SAYFA, 'sayfa' => $sayfa, 'sabitler_once' => $sekme === 'etkinlik'];
    } else {
        $altlar = [];
        $o = ['kategori' => $k['id'], 'sirala' => $sekme, 'tur' => $tur, 'limit' => LISTE_SAYFA, 'sayfa' => $sayfa, 'sabitler_once' => $sekme === 'etkinlik'];
    }
    $ust = $k['ust_id'] ? tek('SELECT * FROM kategoriler WHERE id = ?', [$k['ust_id']]) : null;
    sayfa('forum', ['baslik' => $k['ad'], 'aciklama' => $k['aciklama'], 'k' => $k, 'ust' => $ust, 'altlar' => $altlar, 'konular' => gonderiler($o), 'toplam' => gonderi_sayisi($o),
        'sayfa' => $sayfa, 'sekme' => $sekme, 'tur' => $tur, 'kanonik' => tam_url(kategori_url($k) . ($sayfa > 1 ? '?sayfa=' . $sayfa : ''))]);
}

function konular(): void
{
    liste_eski_adres();
    $sayfa = sayfa_no();
    $sekme = akis_sekmesi();
    $o = ['sirala' => $sekme, 'tur' => liste_turu(), 'limit' => LISTE_SAYFA, 'sayfa' => $sayfa];
    $basliklar = ['etkinlik' => 'Son etkinlik', 'yeni' => 'En yeni', 'populer' => 'Popüler', 'yanitsiz' => 'Yanıt bekleyenler', 'cozulmus' => 'Çözülenler'];
    sayfa('konular', ['baslik' => $basliklar[$sekme], 'konular' => gonderiler($o), 'toplam' => gonderi_sayisi($o), 'sayfa' => $sayfa, 'sekme' => $sekme,
        'trend' => gonderiler(['sirala' => 'populer', 'gun' => 7, 'limit' => 5]), 'etiketler' => populer_etiketler(14), 'kanonik' => tam_url('/konular')]);
}

/** Eski /makaleler adresi kalıcı olarak /blog'a yönlenir (sorgu korunur). */
function makaleler_yonlendir(): void
{
    yonlendir('/blog' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
}

function makaleler(): void
{
    $sayfa = sayfa_no();
    $o = ['tur' => 'makale', 'sirala' => 'yeni', 'limit' => 12, 'sayfa' => $sayfa];
    $k = girdi('kategori') !== '' ? kategori_slug(girdi('kategori')) : null;
    if ($k) {
        $o['kategori'] = $k['id'];
    }
    sayfa('makaleler', ['baslik' => 'Blog', 'aciklama' => 'Rehberler, incelemeler ve topluluktan yazılar.', 'liste' => gonderiler($o), 'toplam' => gonderi_sayisi($o), 'sayfa' => $sayfa,
        'one' => $sayfa === 1 && !$k ? (gonderiler(['tur' => 'makale', 'one_cikan' => true, 'limit' => 1])[0] ?? null) : null, 'k' => $k,
        'populer' => gonderiler(['tur' => 'makale', 'sirala' => 'populer', 'limit' => 5]), 'kanonik' => tam_url('/blog')]);
}

function etiketler(): void
{
    etiket_acik() || bulunamadi();
    sayfa('etiketler', ['robots' => etiket_robots(), 'baslik' => 'Etiketler', 'liste' => hepsi('SELECT * FROM etiketler WHERE kullanim > 0 ORDER BY kullanim DESC, ad LIMIT 300'), 'kanonik' => tam_url('/etiketler')]);
}

function etiket(string $slug): void
{
    etiket_acik() || bulunamadi();
    liste_eski_adres();
    $e = tek('SELECT * FROM etiketler WHERE slug = ?', [$slug]) ?? bulunamadi('Bu etiket bulunamadı.');
    $sayfa = sayfa_no();
    $o = ['etiket' => $e['id'], 'sirala' => akis_sekmesi(), 'limit' => LISTE_SAYFA, 'sayfa' => $sayfa];
    sayfa('etiket', ['robots' => etiket_robots(), 'baslik' => '#' . $e['ad'], 'aciklama' => '"' . $e['ad'] . '" etiketli tartışmalar ve blog yazıları.', 'e' => $e, 'konular' => gonderiler($o), 'toplam' => gonderi_sayisi($o),
        'sayfa' => $sayfa, 'sekme' => akis_sekmesi(), 'kanonik' => tam_url('/etiket/' . $e['slug'])]);
}

function ara(): void
{
    $q = mb_substr(girdi('q'), 0, 100);
    $sayfa = sayfa_no();
    $sonuc = [];
    $toplam = 0;
    $uyeler = [];
    if (mb_strlen($q) >= 2) {
        $o = ['arama' => $q, 'sirala' => girdi('sirala') === 'yeni' ? 'yeni' : 'etkinlik', 'limit' => LISTE_SAYFA, 'sayfa' => $sayfa];
        if (in_array(girdi('tur'), ['tartisma', 'makale'], true)) {
            $o['tur'] = girdi('tur');
        }
        $sonuc = gonderiler($o);
        $toplam = gonderi_sayisi($o);
        if ($sayfa === 1) {
            $uyeler = hepsi("SELECT * FROM kullanicilar WHERE durum = 'aktif' AND (kadi LIKE ? OR ad LIKE ?) ORDER BY itibar DESC LIMIT 6", ['%' . addcslashes($q, '%_\\') . '%', '%' . addcslashes($q, '%_\\') . '%']);
        }
    }
    sayfa('arama', ['baslik' => $q !== '' ? '"' . $q . '" araması' : 'Arama', 'q' => $q, 'sonuc' => $sonuc, 'toplam' => $toplam, 'uyeler' => $uyeler, 'sayfa' => $sayfa, 'robots' => 'noindex']);
}
