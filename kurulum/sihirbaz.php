<?php
/**
 * Web kurulum sihirbazı (/kurulum/). Yalnızca ayar.php YOKKEN çalışır: baslat.php bu dosyayı ayar.php bulunamadığında yükler.
 * Kurulum bitince ayar.php yazılır ve sihirbaz kendiliğinden kapanır (aynı adres artık siteye yönlenir).
 *
 * Adımlar: gereksinim denetimi → veritabanı bağlantısı → tablolar (+ isteğe bağlı örnek içerik) → yönetici hesabı → ayar.php
 * ayar.php en son yazılır; arada bir hata olursa site kurulmamış sayılır ve sihirbaz yeniden açılabilir.
 */
declare(strict_types=1);

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Istanbul');
error_reporting(E_ALL);
ini_set('display_errors', '0');

foreach (['yardimci', 'vt', 'guvenlik', 'oturum', 'roller', 'markdown', 'eposta', 'model', 'yukleme', 'gorunum', 'sema', 'menu', 'entegrasyon', 'onbellek'] as $d) {
    require_once CEKIRDEK . '/' . $d . '.php';
}

/** Sunucu gereksinimleri: [ad, sağlanıyor mu, açıklama] */
function kurulum_gereksinimler(): array
{
    $gd = function_exists('gd_info') ? gd_info() : [];
    return [
        ['PHP 8.3 veya üstü', version_compare(PHP_VERSION, '8.3.0', '>='), 'Sunucudaki sürüm: ' . PHP_VERSION],
        ['pdo_mysql eklentisi', extension_loaded('pdo_mysql'), 'MySQL / MariaDB bağlantısı için'],
        ['mbstring eklentisi', extension_loaded('mbstring'), 'Türkçe karakter işlemleri için'],
        ['GD eklentisi (WebP)', !empty($gd['WebP Support']), 'Yüklenen görselleri WebP\'ye çevirmek için'],
        ['Site klasörü yazılabilir', is_writable(KOK), 'ayar.php dosyası buraya yazılır'],
        ['yuklemeler/ yazılabilir', is_dir(KOK . '/yuklemeler') ? is_writable(KOK . '/yuklemeler') : is_writable(KOK), 'Avatar ve görsel yüklemeleri için'],
    ];
}

/** SQL dosyasını ifade ifade çalıştırır (arac.php ile aynı bölme kuralı) */
function kurulum_sql(PDO $pdo, string $dosya): void
{
    foreach (explode(";\n", str_replace("\r\n", "\n", (string) file_get_contents(KOK . '/kurulum/' . $dosya))) as $s) {
        $s = trim((string) preg_replace('/^--.*$/m', '', $s));
        // Yarıda kalmış bir denemeden kalan boş tablolar kurulumu durdurmasın
        $s = (string) preg_replace('/^CREATE TABLE (?!IF NOT EXISTS)/i', 'CREATE TABLE IF NOT EXISTS ', $s);
        if ($s !== '') {
            $pdo->exec($s);
        }
    }
}

function kurulum_sayfa(array $v): never
{
    extract($v, EXTR_SKIP);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Robots-Tag: noindex, nofollow');
    header('X-Frame-Options: DENY');
    require KOK . '/gorunum/kurulum.php';
    exit;
}

session_name('forum_kurulum');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => https_mi(), 'httponly' => true, 'samesite' => 'Strict']);
session_start();
$_SESSION['jeton'] ??= bin2hex(random_bytes(32));

$host = preg_replace('/[^A-Za-z0-9.:\-\[\]]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$varsayilan = [
    'site_ad' => 'Forum', 'site_url' => (https_mi() ? 'https://' : 'http://') . $host,
    'vt_host' => 'localhost', 'vt_port' => '3306', 'vt_ad' => '', 'vt_kullanici' => '',
    'kadi' => 'admin', 'eposta' => '', 'ornek' => '1',
];
$gereksinim = kurulum_gereksinimler();
$eksik = array_filter($gereksinim, fn($g) => !$g[1]);
$veri = $varsayilan;
$hatalar = [];
$genelHata = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $al = fn(string $a) => trim((string) ($_POST[$a] ?? ''));
    $veri = [
        'site_ad' => $al('site_ad'), 'site_url' => rtrim($al('site_url'), '/'),
        'vt_host' => $al('vt_host'), 'vt_port' => $al('vt_port'), 'vt_ad' => $al('vt_ad'), 'vt_kullanici' => $al('vt_kullanici'),
        'kadi' => $al('kadi'), 'eposta' => strtolower($al('eposta')), 'ornek' => empty($_POST['ornek']) ? '' : '1',
    ];
    $vtSifre = (string) ($_POST['vt_sifre'] ?? '');
    $sifre = (string) ($_POST['sifre'] ?? '');

    if (!hash_equals($_SESSION['jeton'], (string) ($_POST['_jeton'] ?? ''))) {
        $genelHata = 'Oturum süresi doldu. Sayfayı yenileyip yeniden deneyin.';
    } elseif ($eksik) {
        $genelHata = 'Sunucu gereksinimleri karşılanmadan kurulum yapılamaz.';
    } else {
        if ($veri['site_ad'] === '' || mb_strlen($veri['site_ad']) > 80) {
            $hatalar['site_ad'] = 'Site adı 1–80 karakter olmalı.';
        }
        if (!preg_match('#^https?://[^/\s]+$#', $veri['site_url'])) {
            $hatalar['site_url'] = 'Adres https://alanadi.com biçiminde olmalı (sonda / ve alt klasör olmadan).';
        }
        if ($veri['vt_host'] === '' || !preg_match('#^[A-Za-z0-9.\-:/_\[\]]+$#', $veri['vt_host'])) {
            $hatalar['vt_host'] = 'Sunucu adını girin (çoğu hostingde localhost).';
        }
        if (!ctype_digit($veri['vt_port']) || (int) $veri['vt_port'] < 1 || (int) $veri['vt_port'] > 65535) {
            $hatalar['vt_port'] = 'Port 1–65535 arasında olmalı (genelde 3306).';
        }
        if (!preg_match('/^[A-Za-z0-9_$]{1,64}$/', $veri['vt_ad'])) {
            $hatalar['vt_ad'] = 'Veritabanı adını girin (ör. kullanici_forum).';
        }
        if ($veri['vt_kullanici'] === '' || mb_strlen($veri['vt_kullanici']) > 80) {
            $hatalar['vt_kullanici'] = 'Veritabanı kullanıcı adını girin.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $veri['kadi'])) {
            $hatalar['kadi'] = '3–30 karakter; yalnızca harf, rakam ve alt çizgi.';
        }
        if (!filter_var($veri['eposta'], FILTER_VALIDATE_EMAIL)) {
            $hatalar['eposta'] = 'Geçerli bir e-posta adresi girin.';
        }
        if ($e = parola_hatasi($sifre, $veri['kadi'], $veri['eposta'])) {
            $hatalar['sifre'] = $e;
        } elseif (!hash_equals($sifre, (string) ($_POST['sifre2'] ?? ''))) {
            $hatalar['sifre2'] = 'Şifreler eşleşmiyor.';
        }
    }

    $pdo = null;
    if (!$genelHata && !$hatalar) {
        try {
            $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $veri['vt_host'], (int) $veri['vt_port'], $veri['vt_ad']), $veri['vt_kullanici'], $vtSifre,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 5]);
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_turkish_ci");
        } catch (Throwable $e) {
            $kod = (int) ($e->errorInfo[1] ?? 0);
            $genelHata = match ($kod) {
                1045 => 'Veritabanı kullanıcı adı ya da şifresi hatalı.',
                1044 => 'Bu kullanıcının veritabanına erişim yetkisi yok. Hosting panelinde kullanıcıyı veritabanına ekleyip "tüm yetkiler"i verin.',
                1049 => 'Böyle bir veritabanı yok. Önce hosting panelinden veritabanını oluşturun.',
                2002, 2005 => 'Veritabanı sunucusuna bağlanılamadı. Sunucu adını ve portu kontrol edin (çoğu hostingde localhost / 3306).',
                default => 'Veritabanına bağlanılamadı: ' . mb_substr($e->getMessage(), 0, 160),
            };
        }
    }
    if ($pdo && !$genelHata) {
        // Şemadaki tablolardan biri bile veri içeriyorsa dur: var olan verinin üzerine yazılmaz
        preg_match_all('/^CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)/mi', (string) file_get_contents(KOK . '/kurulum/sema.sql'), $m);
        $varolan = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        $dolu = false;
        foreach (array_intersect($m[1], $varolan) as $tablo) {
            if ($pdo->query("SELECT 1 FROM `$tablo` LIMIT 1")->fetchColumn()) {
                $dolu = true;
                break;
            }
        }
        if ($dolu) {
            $genelHata = 'Bu veritabanında zaten kurulu bir forum var. Var olan verinin üzerine yazılmaz; boş bir veritabanı seçin.';
        }
    }
    if ($pdo && !$genelHata && is_file(KOK . '/ayar.php')) {
        $genelHata = 'ayar.php zaten var; site kurulmuş görünüyor.';
    }
    if ($pdo && !$genelHata) {
        $ayar = [
            'site' => ['ad' => $veri['site_ad'], 'aciklama' => 'Sorular, tartışmalar ve makaleler: topluluğun bilgi paylaştığı yer.', 'url' => $veri['site_url'], 'dil' => 'tr', 'saat_dilimi' => 'Europe/Istanbul'],
            'vt' => ['host' => $veri['vt_host'], 'port' => (int) $veri['vt_port'], 'ad' => $veri['vt_ad'], 'kullanici' => $veri['vt_kullanici'], 'sifre' => $vtSifre],
            'eposta' => ['yontem' => 'mail', 'host' => 'localhost', 'port' => 587, 'guvenlik' => 'tls', 'kullanici' => '', 'sifre' => '',
                'gonderen' => 'no-reply@' . preg_replace('/^www\./', '', (string) parse_url($veri['site_url'], PHP_URL_HOST)), 'gonderen_ad' => $veri['site_ad']],
            'gizli_anahtar' => bin2hex(random_bytes(32)),
            'hata_ayiklama' => false,
        ];
        $adim = 'tablolar';
        try {
            kurulum_sql($pdo, 'sema.sql');
            kurulum_sql($pdo, 'guncellemeler.sql');
            if ($veri['ornek']) {
                $adim = 'örnek içerik';
                kurulum_sql($pdo, 'ornek-icerik.sql');
            }
            $adim = 'yönetici hesabı';
            $GLOBALS['AYAR'] = $ayar; // çekirdek yardımcıları (vt(), markdown()…) artık bu ayarla çalışır
            $ozet = password_hash($sifre, PASSWORD_DEFAULT);
            if ($id = deger('SELECT id FROM kullanicilar WHERE kadi COLLATE utf8mb4_general_ci = ? OR eposta = ?', [$veri['kadi'], $veri['eposta']])) {
                sorgu("UPDATE kullanicilar SET rol = 'yonetici', durum = 'aktif', sifre_ozet = ?, eposta_dogrulandi = NOW() WHERE id = ?", [$ozet, $id]);
            } else {
                ekle('kullanicilar', ['kadi' => $veri['kadi'], 'eposta' => $veri['eposta'], 'sifre_ozet' => $ozet, 'ad' => $veri['kadi'], 'rol' => 'yonetici', 'durum' => 'aktif', 'eposta_dogrulandi' => date('Y-m-d H:i:s')]);
            }
            if ($veri['ornek']) {
                $adim = 'örnek içeriğin HTML\'i';
                foreach (['gonderiler', 'yanitlar'] as $t) {
                    foreach (hepsi("SELECT id, icerik FROM $t") as $r) {
                        sorgu("UPDATE $t SET icerik_html = ? WHERE id = ?", [markdown($r['icerik']), $r['id']]);
                    }
                }
            }
            $adim = 'ayar.php';
            $icerik = "<?php\n// Kurulum sihirbazı üretti (" . date('Y-m-d H:i') . "). Bu dosyayı paylaşmayın: veritabanı şifresi içerir.\nreturn " . var_export($ayar, true) . ";\n";
            $gecici = KOK . '/ayar.php.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($gecici, $icerik, LOCK_EX) === false || !@rename($gecici, KOK . '/ayar.php')) {
                @unlink($gecici);
                throw new RuntimeException('ayar.php yazılamadı (klasör izinleri).');
            }
            @chmod(KOK . '/ayar.php', 0640);
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate(KOK . '/ayar.php', true);
            }
            $_SESSION = [];
            session_destroy();
            kurulum_sayfa(['tamam' => true, 'veri' => $veri]);
        } catch (Throwable $e) {
            error_log('[forum kurulum] ' . $adim . ': ' . $e->getMessage());
            $genelHata = 'Kurulum "' . $adim . '" adımında durdu: ' . mb_substr($e->getMessage(), 0, 200)
                . ' Sorunu giderip boş bir veritabanıyla yeniden deneyin.';
        }
    }
}

kurulum_sayfa(['tamam' => false, 'veri' => $veri, 'hatalar' => $hatalar, 'genelHata' => $genelHata, 'gereksinim' => $gereksinim, 'eksik' => (bool) $eksik, 'jeton' => $_SESSION['jeton']]);
