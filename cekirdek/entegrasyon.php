<?php
/**
 * Dış servis entegrasyonları: JSON HTTP istemcisi, arka plan işleri (yanıt gönderildikten sonra çalışır),
 * İçerik Güvenliği Politikası (CSP) ekleri, Cloudflare Turnstile, kayıt sorusu (soru–cevap) ve Telegram bildirimleri.
 * Gizli değerler (Turnstile gizli anahtarı, Telegram bot jetonu, AI API anahtarları) yalnızca `ayarlar` tablosunda durur;
 * panelde geri gösterilmez, koda ya da depoya yazılmaz.
 */
declare(strict_types=1);

/* ---------- HTTP ---------- */

/**
 * JSON gövdeli POST (ya da $govde null ise GET). Dönüş: [durum kodu, çözülmüş JSON|null, ham gövde, hata metni].
 * $form true ise gövde application/x-www-form-urlencoded gönderilir.
 */
function http_istek(string $adres, ?array $govde = null, array $basliklar = [], int $zamanAsimi = 20, bool $form = false): array
{
    $ham = $govde === null ? null : ($form ? http_build_query($govde) : json_encode($govde, JSON_UNESCAPED_UNICODE));
    $basliklar[] = 'Accept: application/json';
    if ($ham !== null) {
        $basliklar[] = 'Content-Type: ' . ($form ? 'application/x-www-form-urlencoded' : 'application/json');
    }
    $basliklar[] = 'User-Agent: KozbaForum/' . SURUM;
    if (function_exists('curl_init')) {
        $c = curl_init($adres);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $basliklar, CURLOPT_TIMEOUT => $zamanAsimi, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        ]);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($c, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA); // yerel Windows kurulumlarında sistem sertifika deposu
        }
        if ($ham !== null) {
            curl_setopt($c, CURLOPT_POST, true);
            curl_setopt($c, CURLOPT_POSTFIELDS, $ham);
        }
        $yanit = curl_exec($c);
        $kod = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $hata = $yanit === false ? curl_error($c) : '';
        $yanit = $yanit === false ? '' : (string) $yanit;
    } else {
        $baglam = stream_context_create(['http' => ['method' => $ham === null ? 'GET' : 'POST', 'header' => implode("\r\n", $basliklar), 'content' => $ham ?? '', 'timeout' => $zamanAsimi, 'ignore_errors' => true]]);
        $yanit = @file_get_contents($adres, false, $baglam);
        $bas = function_exists('http_get_last_response_headers') ? (http_get_last_response_headers() ?? []) : [];
        $kod = isset($bas[0]) && preg_match('#\s(\d{3})\s#', $bas[0], $m) ? (int) $m[1] : 0;
        $hata = $yanit === false ? 'bağlantı kurulamadı' : '';
        $yanit = $yanit === false ? '' : $yanit;
    }
    $json = json_decode($yanit, true);
    return [$kod, is_array($json) ? $json : null, $yanit, $hata];
}

/**
 * Birden çok JSON POST isteğini aynı anda gönderir (curl_multi; yoksa sırayla). $istekler: [[adres, govde, basliklar], …].
 * Dönüş, aynı sırayla http_istek biçiminde sonuçlar.
 */
function http_istek_coklu(array $istekler, int $zamanAsimi = 120): array
{
    if (!function_exists('curl_multi_init') || count($istekler) < 2) {
        return array_map(fn($i) => http_istek($i[0], $i[1], $i[2] ?? [], $zamanAsimi), $istekler);
    }
    $coklu = curl_multi_init();
    $tutamaclar = [];
    foreach ($istekler as $n => [$adres, $govde, $basliklar]) {
        $basliklar = array_merge($basliklar ?? [], ['Accept: application/json', 'Content-Type: application/json', 'User-Agent: KozbaForum/' . SURUM]);
        $c = curl_init($adres);
        curl_setopt_array($c, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => $basliklar, CURLOPT_TIMEOUT => $zamanAsimi, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($govde, JSON_UNESCAPED_UNICODE),
        ]);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            curl_setopt($c, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        curl_multi_add_handle($coklu, $c);
        $tutamaclar[$n] = $c;
    }
    do {
        $durum = curl_multi_exec($coklu, $calisan);
        if ($calisan) {
            curl_multi_select($coklu, 1.0);
        }
    } while ($calisan && $durum === CURLM_OK);
    $sonuclar = [];
    foreach ($tutamaclar as $n => $c) {
        $yanit = (string) curl_multi_getcontent($c);
        $kod = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
        $hata = $kod === 0 ? (curl_error($c) ?: 'bağlantı kurulamadı') : '';
        $json = json_decode($yanit, true);
        $sonuclar[$n] = [$kod, is_array($json) ? $json : null, $yanit, $hata];
        curl_multi_remove_handle($coklu, $c);
    }
    curl_multi_close($coklu);
    return $sonuclar;
}

/* ---------- Arka plan işleri ---------- */

/**
 * İşi yanıt tarayıcıya gönderildikten sonra çalıştırır (PHP-FPM: fastcgi_finish_request). Telegram bildirimi ve bot
 * zamanlayıcısı gibi yavaş dış çağrılar kullanıcıyı bekletmesin diye. CLI'da hemen çalışır.
 */
function arka_plan(callable $is): void
{
    if (PHP_SAPI === 'cli') {
        try {
            $is();
        } catch (Throwable $e) {
            error_log('[forum] arka plan: ' . $e->getMessage());
        }
        return;
    }
    if (!isset($GLOBALS['ARKA_PLAN'])) {
        $GLOBALS['ARKA_PLAN'] = [];
        register_shutdown_function(function (): void {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close(); // sonraki istek oturum kilidinde beklemesin
            }
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }
            if (function_exists('ignore_user_abort')) {
                ignore_user_abort(true);
            }
            if (function_exists('set_time_limit')) {
                @set_time_limit(180);
            }
            foreach ($GLOBALS['ARKA_PLAN'] as $is) {
                try {
                    $is();
                } catch (Throwable $e) {
                    error_log('[forum] arka plan: ' . $e->getMessage());
                }
            }
        });
    }
    $GLOBALS['ARKA_PLAN'][] = $is;
}

/* ---------- İçerik Güvenliği Politikası ---------- */

/** CSP başlığını (yeniden) gönderir; $ek: ['script' => [...], 'frame' => [...], 'connect' => [...]] */
function csp_gonder(array $ek = []): void
{
    if (headers_sent()) {
        return;
    }
    $GLOBALS['CSP_EK'] = array_merge_recursive($GLOBALS['CSP_EK'] ?? [], $ek);
    $e = $GLOBALS['CSP_EK'];
    $liste = fn(string $tur) => isset($e[$tur]) ? ' ' . implode(' ', array_unique($e[$tur])) : '';
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-" . $GLOBALS['CSP_NONCE'] . "'" . $liste('script')
        . "; frame-src 'self'" . $liste('frame') . "; connect-src 'self'" . $liste('connect') . "; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

/* ---------- Kayıt doğrulama: Cloudflare Turnstile ---------- */

const TURNSTILE_KAYNAK = 'https://challenges.cloudflare.com';

function turnstile_anahtarlari_var(): bool
{
    return (string) ayar('kayit.turnstile_site', '') !== '' && (string) ayar('kayit.turnstile_gizli', '') !== '';
}

/** Kayıt formunda Turnstile */
function turnstile_acik(): bool
{
    return (bool) ayar('kayit.turnstile', false) && turnstile_anahtarlari_var();
}

/** Giriş formunda Turnstile */
function turnstile_giris_acik(): bool
{
    return (bool) ayar('kayit.turnstile_giris', false) && turnstile_anahtarlari_var();
}

/** Formdaki cf-turnstile-response jetonunu Cloudflare'de doğrular */
function turnstile_dogrula(): bool
{
    $jeton = (string) ($_POST['cf-turnstile-response'] ?? '');
    if ($jeton === '' || strlen($jeton) > 2048) {
        return false;
    }
    [$kod, $j] = http_istek(TURNSTILE_KAYNAK . '/turnstile/v0/siteverify', ['secret' => (string) ayar('kayit.turnstile_gizli'), 'response' => $jeton, 'remoteip' => istek_ip()], [], 10, true);
    return $kod === 200 && !empty($j['success']);
}

/* ---------- Kayıt doğrulama: soru – cevap ---------- */

/** "Soru = cevap1 | cevap2" satırlarını [[soru, [cevaplar]], …] olarak çözer */
function kayit_sorulari(?string $metin = null): array
{
    $liste = [];
    foreach (preg_split('/\R/u', $metin ?? (string) ayar('kayit.sorular', '')) as $satir) {
        $p = explode('=', $satir, 2);
        if (count($p) !== 2) {
            continue;
        }
        $soru = trim($p[0]);
        $cevaplar = array_values(array_filter(array_map('kayit_cevap_duzelt', explode('|', $p[1])), fn($c) => $c !== ''));
        if ($soru !== '' && $cevaplar) {
            $liste[] = [$soru, $cevaplar];
        }
    }
    return $liste;
}

function kayit_cevap_duzelt(string $c): string
{
    return trim((string) preg_replace('/\s+/u', ' ', tr_kucuk(trim($c))));
}

function kayit_soru_acik(): bool
{
    return (bool) ayar('kayit.soru', false) && kayit_sorulari() !== [];
}

/** Oturumda tutulan soru (yoksa rastgele seçer): [sıra, soru metni] */
function kayit_sorusu(bool $yeni = false): array
{
    $sorular = kayit_sorulari();
    $i = $_SESSION['kayit_soru'] ?? null;
    if ($yeni || !is_int($i) || !isset($sorular[$i])) {
        $i = array_rand($sorular);
        $_SESSION['kayit_soru'] = $i;
    }
    return [$i, $sorular[$i][0]];
}

function kayit_cevabi_dogru(string $cevap): bool
{
    $sorular = kayit_sorulari();
    $i = $_SESSION['kayit_soru'] ?? null;
    return is_int($i) && isset($sorular[$i]) && in_array(kayit_cevap_duzelt($cevap), $sorular[$i][1], true);
}

/** Kayıtta e-posta onayı istenir mi (varsayılan: evet) */
function kayit_eposta_onayi(): bool
{
    return (bool) ayar('kayit.eposta_onay', true);
}

/* ---------- Telegram ---------- */

function telegram_hazir(): bool
{
    return (bool) ayar('telegram.acik', false) && (string) ayar('telegram.token', '') !== '' && (string) ayar('telegram.sohbet', '') !== '';
}

/** Mesajı hemen gönderir; [başarılı mı, hata açıklaması] */
function telegram_gonder(string $html, ?string $token = null, ?string $sohbet = null): array
{
    $token ??= (string) ayar('telegram.token', '');
    $sohbet ??= (string) ayar('telegram.sohbet', '');
    if (!preg_match('/^\d{5,15}:[A-Za-z0-9_-]{20,80}$/', $token)) {
        return [false, 'Bot jetonu geçersiz görünüyor.'];
    }
    [$kod, $j, , $hata] = http_istek('https://api.telegram.org/bot' . $token . '/sendMessage', [
        'chat_id' => $sohbet, 'text' => mb_substr($html, 0, 4000), 'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
    ], [], 10);
    if ($kod === 200 && !empty($j['ok'])) {
        return [true, ''];
    }
    $aciklama = (string) ($j['description'] ?? ($hata !== '' ? $hata : 'HTTP ' . $kod));
    error_log('[forum] telegram: ' . $aciklama);
    return [false, $aciklama];
}

/** Olay bildirimi: ayar açıksa yanıt gönderildikten sonra Telegram'a yollar. $olay: gonderi | uye */
function telegram_olay(string $olay, string $html, bool $bot = false): void
{
    if (!telegram_hazir() || !ayar('telegram.' . $olay, true) || ($bot && !ayar('telegram.bot_icerik', false))) {
        return;
    }
    arka_plan(fn() => telegram_gonder($html));
}

function telegram_kacis(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Yayınlanan yeni gönderi bildirimi */
function telegram_yeni_gonderi(int $gonderiId): void
{
    if (!telegram_hazir()) {
        return;
    }
    $g = tek("SELECT g.id, g.slug, g.tur, g.baslik, g.ozet, g.kullanici_id, u.kadi, k.ad AS kategori_ad FROM gonderiler g JOIN kullanicilar u ON u.id = g.kullanici_id JOIN kategoriler k ON k.id = g.kategori_id WHERE g.id = ? AND g.durum = 'yayinda'", [$gonderiId]);
    if (!$g) {
        return;
    }
    $bot = bot_uyesi_mi((int) $g['kullanici_id']);
    $metin = ($g['tur'] === 'makale' ? '📝 <b>Yeni blog yazısı</b>' : '💬 <b>Yeni konu</b>') . "\n\n<b>" . telegram_kacis($g['baslik']) . "</b>\n"
        . telegram_kacis(kisalt((string) $g['ozet'], 220)) . "\n\n📂 " . telegram_kacis($g['kategori_ad']) . ' · 👤 @' . telegram_kacis($g['kadi'])
        . "\n🔗 " . telegram_kacis(tam_url(gonderi_url($g)));
    telegram_olay('gonderi', $metin, $bot);
}

function telegram_yeni_uye(array $u): void
{
    $metin = "🎉 <b>Yeni üye kaydı</b>\n\n👤 @" . telegram_kacis($u['kadi']) . ($u['ad'] !== '' ? ' (' . telegram_kacis($u['ad']) . ')' : '')
        . "\n📌 Durum: " . ($u['durum'] === 'aktif' ? 'aktif' : 'e-posta onayı bekliyor') . "\n🔗 " . telegram_kacis(tam_url('/yonetim/uye/' . $u['id']));
    telegram_olay('uye', $metin);
}

/** Bot hesabı mı (bot_uyeler tablosu yoksa hayır) */
function bot_uyesi_mi(int $kullaniciId): bool
{
    static $onbellek = [];
    if (!array_key_exists($kullaniciId, $onbellek)) {
        try {
            $onbellek[$kullaniciId] = (bool) deger('SELECT 1 FROM bot_uyeler WHERE kullanici_id = ?', [$kullaniciId]);
        } catch (PDOException) {
            $onbellek[$kullaniciId] = false;
        }
    }
    return $onbellek[$kullaniciId];
}

/* ---------- Bot zamanlayıcısı (sanal cron) ---------- */

/**
 * Sunucuda cron kurulmamış olsa da günlük bot görevi ilerlesin diye: PHP-FPM altında en fazla dakikada bir,
 * yanıt gönderildikten sonra zamanı gelmiş bir bot görevini çalıştırır. Dosya zaman damgasıyla kısıtlanır (veritabanına gitmez).
 */
function bot_sanal_cron(): void
{
    if (PHP_SAPI === 'cli' || !function_exists('fastcgi_finish_request')) {
        return;
    }
    $dosya = sys_get_temp_dir() . '/forum_bot_' . substr(md5(KOK), 0, 12);
    $son = @filemtime($dosya);
    if ($son !== false && time() - $son < 60) {
        return;
    }
    @touch($dosya);
    arka_plan(function (): void {
        require_once CEKIRDEK . '/bot.php';
        bot_cron(1);
    });
}
