<?php
/** Genel yardımcılar: kaçış, adresler, Türkçe slug / tarih / sayı biçimleri, yönlendirme, flaş mesajlar. */
declare(strict_types=1);

function h(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ayar(string $yol, mixed $varsayilan = null): mixed
{
    $d = $GLOBALS['AYAR'];
    foreach (explode('.', $yol) as $k) {
        if (!is_array($d) || !array_key_exists($k, $d)) {
            return $varsayilan;
        }
        $d = $d[$k];
    }
    return $d;
}

/**
 * Yönetim panelinden düzenlenebilen ayarlar. "ayarlar" tablosundaki değerler (JSON) ayar.php'dekilerin üzerine yazılır;
 * veritabanı ve e-posta sunucusu bilgileri yalnızca ayar.php'de kalır.
 */
const PANEL_AYARLARI = ['site.ad', 'site.aciklama', 'duyuru.metin', 'duyuru.adres', 'duyuru.tur', 'uyelik.kayit_acik', 'bakim.acik', 'bakim.mesaj', 'kurallar.metin', 'eposta.gonderen_ad', 'etiket.acik', 'etiket.robots', 'menu.ust', 'menu.alt', 'api.acik'];
/** Bu öneklerle başlayan anahtarlar da panelden yönetilir: kayıt doğrulama, Telegram bildirimleri, AI bot */
const PANEL_AYAR_ONEKLERI = ['kayit.', 'telegram.', 'bot.', 'onbellek.', 'performans.'];

function panel_ayari_mi(string $anahtar): bool
{
    if (in_array($anahtar, PANEL_AYARLARI, true)) {
        return true;
    }
    foreach (PANEL_AYAR_ONEKLERI as $on) {
        if (str_starts_with($anahtar, $on)) {
            return true;
        }
    }
    return false;
}

function ayar_ata(string $yol, mixed $deger): void
{
    $d = &$GLOBALS['AYAR'];
    foreach (explode('.', $yol) as $k) {
        if (!is_array($d)) {
            $d = [];
        }
        $d = &$d[$k];
    }
    $d = $deger;
    unset($d);
}

function ayarlari_yukle(): void
{
    try {
        $satirlar = vt()->query('SELECT anahtar, deger FROM ayarlar')->fetchAll(PDO::FETCH_KEY_PAIR);
    } catch (PDOException) {
        return; // tablo henüz yoksa (kurulum / güncelleme öncesi) ayar.php geçerli
    }
    foreach ($satirlar as $anahtar => $deger) {
        if (panel_ayari_mi((string) $anahtar)) {
            ayar_ata((string) $anahtar, json_decode((string) $deger, true));
        }
    }
}

/** [anahtar => değer] kaydeder ve bu istekte de geçerli kılar */
function ayarlari_kaydet(array $degerler): void
{
    foreach ($degerler as $anahtar => $deger) {
        if (!panel_ayari_mi($anahtar)) {
            continue;
        }
        sorgu('INSERT INTO ayarlar (anahtar, deger) VALUES (?, ?) ON DUPLICATE KEY UPDATE deger = VALUES(deger)', [$anahtar, json_encode($deger, JSON_UNESCAPED_UNICODE)]);
        ayar_ata($anahtar, $deger);
    }
}

function kayit_acik(): bool
{
    return (bool) ayar('uyelik.kayit_acik', true);
}

/** Etiket sistemi (Site ayarları > Etiketler): kapalıyken etiket sayfaları 404, etiketler hiçbir yerde gösterilmez ve kaydedilmez. */
/** Geliştirici API'si (/api/v1) ve uygulama parolaları açık mı (Site ayarları > API) */
function api_acik(): bool
{
    return (bool) ayar('api.acik', true);
}

function etiket_acik(): bool
{
    return (bool) ayar('etiket.acik', true);
}

const ETIKET_ROBOTS_SECENEKLERI = ['index, follow' => 'Dizine eklensin (index, follow)', 'noindex, follow' => 'Dizine eklenmesin, bağlantılar izlensin (noindex, follow)', 'noindex, nofollow' => 'Dizine eklenmesin, bağlantılar izlenmesin (noindex, nofollow)'];

/** Etiket sayfalarının robots değeri */
function etiket_robots(): string
{
    $r = (string) ayar('etiket.robots', 'index, follow');
    return array_key_exists($r, ETIKET_ROBOTS_SECENEKLERI) ? $r : 'index, follow';
}

function bakim_acik(): bool
{
    return (bool) ayar('bakim.acik', false);
}

/** Site içi yol: url('/forum/genel') -> /forum/genel (sorgu dizgesi isteğe bağlı) */
function url(string $yol = '/', array $sorgu = []): string
{
    $yol = '/' . ltrim($yol, '/');
    $sorgu = array_filter($sorgu, fn($v) => $v !== null && $v !== '');
    return $yol . ($sorgu ? '?' . http_build_query($sorgu) : '');
}

/**
 * Site içi sayfa yolunun kanonik biçimi: sonda / olur (/konular -> /konular/, /konu/x-1?sayfa=2 -> /konu/x-1/?sayfa=2).
 * Dosyalar (son parçada nokta: /sitemap.xml), API, AJAX parçaları, varlıklar ve yüklemeler dokunulmadan kalır.
 */
function egik_yol(string $adres): string
{
    if (!str_starts_with($adres, '/') || str_starts_with($adres, '//')) {
        return $adres;
    }
    $kes = strcspn($adres, '?#');
    $yol = substr($adres, 0, $kes);
    $kalan = substr($adres, $kes);
    if ($yol === '' || str_ends_with($yol, '/') || preg_match('#^/(api|parca|assets|yuklemeler|kurulum)(/|$)#', $yol) || str_contains(basename($yol), '.')) {
        return $adres;
    }
    return $yol . '/' . $kalan;
}

/** Tam adres (e-posta, kanonik, API yanıtları için) */
function tam_url(string $yol = '/'): string
{
    return rtrim((string) ayar('site.url'), '/') . egik_yol('/' . ltrim($yol, '/'));
}

/** Statik dosya: önbellek kırıcı olarak dosya değişim zamanı eklenir. */
function varlik(string $yol): string
{
    $yol = ltrim($yol, '/');
    $z = @filemtime(KOK . '/' . $yol);
    return '/' . $yol . ($z ? '?v=' . base_convert((string) $z, 10, 36) : '');
}

/**
 * Sayfa başı yazı tipi yüklemesi (kritik istek zincirini kısaltır):
 * - Inter yalnızca panelde açıksa (Önbellek ve hız > Inter yazı tipi) yüklenir; kapalıyken sistem yazı tipi kullanılır.
 *   Inter her dosyası geldiğinde sayfanın tamamı yeniden yerleştirildiği için mobil Speed Index'i belirgin yükseltir.
 * - İkon CSS'i satır içi basılır (ayrı istek yok); ikon yazı tipi sürümlü adresle hem CSS'te hem ön yüklemede kullanılır,
 *   böylece ikon seti değişince uzun süreli önbellek eski dosyayı göstermez
 * - font-display: swap; ikon yazı tipi gelene kadar ikonlar saydam tutulur (yedek yazı tipinde kutucuk görünmez), en geç 3 sn
 */
const INTER_YUZLERI = "@font-face{font-family:'Inter';font-style:normal;font-weight:400 800;font-display:optional;src:url('/assets/fonts/inter-latin-400-800.woff2') format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD}@font-face{font-family:'Inter';font-style:normal;font-weight:400 800;font-display:optional;src:url('/assets/fonts/inter-tr-400-800.woff2') format('woff2');unicode-range:U+011E-011F,U+0130,U+015E-015F}@font-face{font-family:'Inter';font-style:normal;font-weight:400 800;font-display:optional;src:url('/assets/fonts/inter-latin-ext-400-800.woff2') format('woff2');unicode-range:U+0100-011D,U+0120-012F,U+0132-015D,U+0160-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF}";

function ikon_yazi_tipi_bas(string $nonce): string
{
    $ikonFont = varlik('assets/fonts/phosphor.woff2');
    $css = (string) @file_get_contents(KOK . '/assets/css/phosphor.css');
    $css = str_replace('url("../fonts/phosphor.woff2")', 'url("' . $ikonFont . '")', $css);
    $css = preg_replace(['#/\*.*?\*/#s', '/\s*([{};:,])\s*/', '/;}/'], ['', '$1', '}'], $css);
    $on = fn(string $yol) => '<link rel="preload" href="' . h($yol) . '" as="font" type="font/woff2" crossorigin>';
    // Inter önceden yüklenmez (Chrome önceden yüklenen yazı tiplerini ilk boyamada bekler); "optional": yetişmezse sistem yazı tipi kalır
    $inter = ayar('performans.inter', false) ? INTER_YUZLERI : '';
    return $on($ikonFont)
        . "\n  <style>" . $inter . $css . '.ikon-bekle .ph:before{color:transparent!important}</style>'
        . "\n  <script nonce=\"" . $nonce . "\">(function(){var r=document.documentElement,f=document.fonts;if(!f||!f.load||f.check('1em Phosphor','\ue900'))return;r.classList.add('ikon-bekle');var b=function(){r.classList.remove('ikon-bekle')};f.load('1em Phosphor').then(b,b);setTimeout(b,3000)})()</script>";
}

/**
 * Site stili: varsayılan olarak satır içi <style> (oluşturmayı engelleyen ayrı CSS isteği ve kritik istek zinciri olmaz;
 * sayfa önbelleğiyle birlikte en hızlı ilk boyama). Panelden kapatılırsa sürümlü <link> kullanılır.
 */
function site_stili(): string
{
    if (!ayar('performans.css_gom', true)) {
        return '<link rel="stylesheet" href="' . h(varlik('assets/css/style.css')) . '">';
    }
    $css = (string) @file_get_contents(KOK . '/assets/css/style.css');
    if ($css === '') {
        return '<link rel="stylesheet" href="' . h(varlik('assets/css/style.css')) . '">';
    }
    // Göreli adresler (../fonts, ../img) kök adrese çevrilir; </style> dizisi CSS'te geçemez
    $css = str_replace(['url(../', "url('../", 'url("../', '</style'], ['url(/assets/', "url('/assets/", 'url("/assets/', '<\/style'], $css);
    return '<style>' . $css . '</style>';
}

function istek_yolu(): string
{
    $y = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $y = '/' . trim(rawurldecode($y), '/');
    return $y;
}

function istek_yontemi(): string
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
}

function istek_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/** POST / GET değeri (dizi gelirse boş dize) */
function girdi(string $ad, string $varsayilan = ''): string
{
    $v = $_POST[$ad] ?? $_GET[$ad] ?? $varsayilan;
    return is_string($v) ? trim($v) : $varsayilan;
}

function sayfa_no(): int
{
    return max(1, min(10000, (int) ($_GET['sayfa'] ?? 1)));
}

function yonlendir(string $adres, int $kod = 303): never
{
    $site = rtrim((string) ayar('site.url'), '/');
    if ($site !== '' && str_starts_with($adres, $site . '/')) {
        $adres = $site . egik_yol(substr($adres, strlen($site)));
    }
    header('Location: ' . egik_yol($adres), true, $kod);
    exit;
}

/** Güvenli dönüş adresi: yalnızca site içi yollar */
function guvenli_donus(?string $adres, string $varsayilan = '/'): string
{
    $adres = (string) $adres;
    // Kontrol karakterleri / boşluk reddedilir: tarayıcılar sekme ve satır sonlarını silip "/\t/evil.com"u "//evil.com" yapar
    if ($adres === '' || !str_starts_with($adres, '/') || str_starts_with($adres, '//') || str_contains($adres, '\\') || preg_match('/[\x00-\x20\x7f]/', $adres)) {
        return $varsayilan;
    }
    return $adres;
}

/** POST /liste ile oturuma yazılabilen liste tercihleri */
const LISTE_ALANLARI = ['sirala', 'tur', 'q', 'rol', 'sekme'];

/**
 * Liste tercihleri (sıralama / tür) adreste değil oturumda, sayfa yolu başına tutulur:
 * ?sirala= / ?tur= gibi kopya adresler oluşmaz. Sekmeler POST /liste formuyla değişir.
 */
function liste_tercihi(string $alan, string $varsayilan): string
{
    $yol = istek_yolu();
    return (string) ($_SESSION['liste'][$yol][$alan] ?? $varsayilan);
}

/** Eski ?sirala= / ?tur= / ?q= … adresleri: tercihi oturuma yazıp temiz adrese kalıcı yönlendirir. */
function liste_eski_adres(array $alanlar = ['sirala', 'tur']): void
{
    if (!array_intersect($alanlar, array_keys($_GET))) {
        return;
    }
    $yol = istek_yolu();
    foreach ($alanlar as $a) {
        if (isset($_GET[$a]) && is_string($_GET[$a])) {
            $_SESSION['liste'][$yol][$a] = mb_substr(trim($_GET[$a]), 0, $a === 'q' ? 40 : 20);
        }
    }
    $kalan = array_diff_key($_GET, array_flip([...$alanlar, 'sayfa']));
    yonlendir($yol . ($kalan ? '?' . http_build_query($kalan) : ''), 301);
}

/**
 * Belirli bir sıralamayla liste sayfasına giden bağlantı görünümlü düğme (POST /liste).
 * Adreste ?sirala= oluşmaz; arama motorları kopya liste adresleri görmez.
 */
function liste_dugmesi(string $yol, string $sirala, string $icerik, string $sinif = 'link-arrow'): string
{
    return '<form method="post" action="' . h(url('/liste')) . '" style="display:contents">'
        . '<input type="hidden" name="yol" value="' . h($yol) . '"><button type="submit" name="sirala" value="' . h($sirala) . '" class="' . h($sinif) . '">' . $icerik . '</button></form>';
}

function json_cevap(array $veri, int $kod = 200): never
{
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------- Flaş mesajlar ve eski form girdisi ---------- */

function flas(string $tur, string $mesaj): void
{
    $_SESSION['flas'][] = ['tur' => $tur, 'mesaj' => $mesaj];
}

function flaslar(): array
{
    $l = $_SESSION['flas'] ?? [];
    unset($_SESSION['flas']);
    return $l;
}

function eski_girdi_sakla(array $alanlar): void
{
    $_SESSION['eski'] = array_intersect_key($_POST, array_flip($alanlar));
}

function eski(string $ad, string $varsayilan = ''): string
{
    $v = $_SESSION['eski'][$ad] ?? $varsayilan;
    return is_string($v) ? $v : $varsayilan;
}

function eski_temizle(): void
{
    unset($_SESSION['eski']);
}

/* ---------- Türkçe metin biçimleri ---------- */

function slug(string $metin, int $uzunluk = 80): string
{
    $metin = strtr($metin, ['ı' => 'i', 'İ' => 'i', 'ğ' => 'g', 'Ğ' => 'g', 'ü' => 'u', 'Ü' => 'u', 'ş' => 's', 'Ş' => 's', 'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c', 'â' => 'a', 'î' => 'i', 'û' => 'u']);
    $metin = mb_strtolower($metin);
    if (function_exists('iconv')) {
        $metin = (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $metin);
    }
    $metin = preg_replace('/[^a-z0-9]+/', '-', $metin);
    $metin = trim((string) $metin, '-');
    $metin = rtrim(substr($metin, 0, $uzunluk), '-');
    return $metin !== '' ? $metin : 'konu';
}

function tr_kucuk(string $s): string
{
    return mb_strtolower(strtr($s, ['I' => 'ı', 'İ' => 'i']));
}

function kisalt(string $metin, int $uzunluk = 160): string
{
    $metin = trim(preg_replace('/\s+/u', ' ', strip_tags($metin)));
    if (mb_strlen($metin) <= $uzunluk) {
        return $metin;
    }
    $kes = mb_substr($metin, 0, $uzunluk);
    $bosluk = mb_strrpos($kes, ' ');
    return rtrim($bosluk > $uzunluk * .6 ? mb_substr($kes, 0, $bosluk) : $kes, " ,.;:-") . '…';
}

const AYLAR = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
const AYLAR_KISA = ['', 'Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

function tarih_tr(string|int|null $t, bool $saat = false): string
{
    $z = is_int($t) ? $t : (strtotime((string) $t) ?: time());
    return (int) date('j', $z) . ' ' . AYLAR[(int) date('n', $z)] . ' ' . date('Y', $z) . ($saat ? ', ' . date('H:i', $z) : '');
}

/** "3 dk önce", "dün", "12 Mar" */
function zaman_once(string|int|null $t): string
{
    $z = is_int($t) ? $t : (strtotime((string) $t) ?: time());
    $fark = time() - $z;
    if ($fark < 60) {
        return 'az önce';
    }
    if ($fark < 3600) {
        return floor($fark / 60) . ' dk önce';
    }
    if ($fark < 86400) {
        return floor($fark / 3600) . ' sa önce';
    }
    if ($fark < 172800) {
        return 'dün';
    }
    if ($fark < 604800) {
        return floor($fark / 86400) . ' gün önce';
    }
    return (int) date('j', $z) . ' ' . AYLAR_KISA[(int) date('n', $z)] . (date('Y', $z) !== date('Y') ? ' ' . date('Y', $z) : '');
}

/** 48200 -> "48,2B", 1400000 -> "1,4Mn" */
function sayi_kisa(int|float|null $n): string
{
    $n = (float) $n;
    if ($n >= 1_000_000) {
        return rtrim(rtrim(number_format($n / 1_000_000, 1, ',', '.'), '0'), ',') . ' Mn';
    }
    if ($n >= 10_000) {
        return rtrim(rtrim(number_format($n / 1000, 1, ',', '.'), '0'), ',') . 'B';
    }
    return number_format($n, 0, ',', '.');
}

function iso_tarih(string|null $t): string
{
    return date('c', strtotime((string) $t) ?: time());
}
