<?php
/**
 * Önyükleme: yapılandırma, hata yönetimi, güvenlik başlıkları, oturum ve çekirdek dosyalar.
 * Her istek index.php üzerinden buraya gelir.
 */
declare(strict_types=1);

define('KOK', dirname(__DIR__));
define('CEKIRDEK', __DIR__);
define('SURUM', '1.0.0');

if (!is_file(KOK . '/ayar.php')) {
    // Kurulmamış site: /kurulum/ web sihirbazını açar, diğer adresler oraya yönlenir. ayar.php yazılınca sihirbaz kapanır.
    if (is_file(KOK . '/kurulum/sihirbaz.php')) {
        if (preg_match('#^/kurulum/?(\?|$)#', (string) ($_SERVER['REQUEST_URI'] ?? ''))) {
            require KOK . '/kurulum/sihirbaz.php';
            exit;
        }
        header('Location: /kurulum/');
        exit;
    }
    http_response_code(503);
    exit('Yapılandırma dosyası (ayar.php) bulunamadı.');
}
$GLOBALS['AYAR'] = require KOK . '/ayar.php';

date_default_timezone_set($GLOBALS['AYAR']['site']['saat_dilimi'] ?? 'Europe/Istanbul');
mb_internal_encoding('UTF-8');

$hataAyiklama = !empty($GLOBALS['AYAR']['hata_ayiklama']);
error_reporting(E_ALL);
if (function_exists('ini_set')) { // bazı hostinglerde kapalı
    ini_set('display_errors', $hataAyiklama ? '1' : '0');
    ini_set('log_errors', '1');
}

require CEKIRDEK . '/yardimci.php';
require CEKIRDEK . '/vt.php';
require CEKIRDEK . '/guvenlik.php';
require CEKIRDEK . '/oturum.php';
require CEKIRDEK . '/roller.php';
require CEKIRDEK . '/markdown.php';
require CEKIRDEK . '/eposta.php';
require CEKIRDEK . '/model.php';
require CEKIRDEK . '/yukleme.php';
require CEKIRDEK . '/gorunum.php';
require CEKIRDEK . '/sema.php';
require CEKIRDEK . '/menu.php';
require CEKIRDEK . '/entegrasyon.php';
require CEKIRDEK . '/onbellek.php';
require CEKIRDEK . '/yonlendirici.php';

set_exception_handler(function (Throwable $e) use ($hataAyiklama): void {
    error_log('[forum] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (str_starts_with(istek_yolu(), '/api/')) {
        json_cevap(['hata' => 'sunucu_hatasi', 'mesaj' => 'Beklenmeyen bir hata oluştu.'], 500);
    }
    if ($hataAyiklama) {
        echo '<pre>' . h((string) $e) . '</pre>';
        return;
    }
    $yonetici = false;
    try {
        $yonetici = function_exists('aktif_kullanici') && (aktif_kullanici()['rol'] ?? '') === 'yonetici';
    } catch (Throwable) {
    }
    $ayrinti = $yonetici
        ? '<p style="font-family:sans-serif;padding:0 2rem">Yalnızca yöneticilere gösterilen ayrıntı:</p><pre style="white-space:pre-wrap;margin:0 2rem;padding:1rem;background:#f3f4f6;border-radius:8px">'
            . h($e::class . ': ' . $e->getMessage() . "\n(" . basename(dirname($e->getFile())) . '/' . basename($e->getFile()) . ':' . $e->getLine() . ')') . '</pre>'
        : '';
    echo '<!doctype html><meta charset="utf-8"><title>Hata</title><p style="font-family:sans-serif;padding:2rem">Beklenmeyen bir hata oluştu. Lütfen biraz sonra tekrar deneyin.</p>' . $ayrinti;
});

// Güvenlik başlıkları (CSP: yalnızca kendi kaynaklarımız; satır içi tema betiği nonce ile)
$GLOBALS['CSP_NONCE'] = base64_encode(random_bytes(16));
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (https_mi()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains'); // tarayıcı bu siteye 1 yıl yalnızca HTTPS ile gelir
    }
}
csp_gonder();

// Sayfa önbelleği: temiz misafir isteği önbellekteyse burada (veritabanı ve oturum açılmadan) sunulur ve biter
onbellek_baslat();

ayarlari_yukle();
// Önbellek modundaki misafir isteğinde ve görüntülenme sayacında oturum açılmaz (yanıtta çerez olmasın)
if (!onbellek_modu() && !str_starts_with(istek_yolu() . '/', '/goruntule/')) {
    oturum_baslat();
}
bot_sanal_cron();
