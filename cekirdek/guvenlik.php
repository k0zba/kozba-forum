<?php
/** Güvenlik: CSRF, hız sınırı, rastgele jetonlar ve parola kuralları. */
declare(strict_types=1);

function csrf_jeton(): string
{
    if (onbellek_modu() && session_status() !== PHP_SESSION_ACTIVE) {
        onbellek_iptal();
        $once = $_SESSION ?? [];
        oturum_baslat();
        $_SESSION = array_merge($_SESSION, $once);
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_alani(): string
{
    return '<input type="hidden" name="_jeton" value="' . h(csrf_jeton()) . '">';
}

/** POST isteklerinde formdaki ya da X-CSRF-Token başlığındaki jetonu doğrular; uymazsa 419 */
function csrf_dogrula(): void
{
    // Jetonsuz POST'lar: liste sıralama tercihi (yalnızca oturumdaki görünüm tercihi) ve görüntülenme sayacı
    $yol = istek_yolu();
    if ($yol === '/liste' || str_starts_with($yol, '/goruntule/')) {
        return;
    }
    $gelen = (string) ($_POST['_jeton'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($gelen === '' || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $gelen)) {
        if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
            json_cevap(['hata' => 'gecersiz_jeton', 'mesaj' => 'Oturum süresi doldu, sayfayı yenileyin.'], 419);
        }
        http_response_code(419);
        flas('hata', 'Form süresi doldu. Lütfen tekrar deneyin.');
        yonlendir(guvenli_donus((string) ($_SERVER['HTTP_REFERER'] ?? '') !== '' ? (string) parse_url((string) $_SERVER['HTTP_REFERER'], PHP_URL_PATH) : '/'));
    }
}

function rastgele_jeton(int $bayt = 32): string
{
    return rtrim(strtr(base64_encode(random_bytes($bayt)), '+/', '-_'), '=');
}

/** Veritabanında saklanacak jeton özeti (jetonun kendisi saklanmaz) */
function jeton_ozet(string $jeton): string
{
    return hash_hmac('sha256', $jeton, (string) ayar('gizli_anahtar', 'forum'));
}

/**
 * Hız sınırı: $anahtar için $sure saniyede en çok $limit deneme. Sınır aşıldıysa false.
 * $say = false ise yalnızca kontrol eder (başarılı girişte sayaç artmasın diye).
 */
function sinir_kontrol(string $anahtar, int $limit, int $sure, bool $say = true): bool
{
    $ozet = hash('sha256', $anahtar);
    sorgu('DELETE FROM sinirlar WHERE bitis < NOW()');
    $kayit = tek('SELECT sayac FROM sinirlar WHERE anahtar = ?', [$ozet]);
    if ($kayit && (int) $kayit['sayac'] >= $limit) {
        return false;
    }
    if ($say) {
        sorgu('INSERT INTO sinirlar (anahtar, sayac, bitis) VALUES (?, 1, DATE_ADD(NOW(), INTERVAL ? SECOND)) ON DUPLICATE KEY UPDATE sayac = sayac + 1', [$ozet, $sure]);
    }
    return true;
}

function sinir_sifirla(string $anahtar): void
{
    sorgu('DELETE FROM sinirlar WHERE anahtar = ?', [hash('sha256', $anahtar)]);
}

/** Parola kuralı: en az 8 karakter, harf ve rakam içersin. Hata mesajı ya da null. */
function parola_hatasi(string $parola, string $kadi = '', string $eposta = ''): ?string
{
    if (mb_strlen($parola) < 8) {
        return 'Şifre en az 8 karakter olmalı.';
    }
    if (mb_strlen($parola) > 200) {
        return 'Şifre en fazla 200 karakter olabilir.';
    }
    if (!preg_match('/\pL/u', $parola) || !preg_match('/\d/', $parola)) {
        return 'Şifre en az bir harf ve bir rakam içermeli.';
    }
    $k = tr_kucuk($parola);
    if (($kadi !== '' && str_contains($k, tr_kucuk($kadi))) || ($eposta !== '' && str_contains($k, tr_kucuk(strtok($eposta, '@'))))) {
        return 'Şifre kullanıcı adınızı ya da e-posta adresinizi içermemeli.';
    }
    return null;
}

/** Bot tuzağı: görünmez "web_sitesi" alanı dolu ya da form 3 saniyeden kısa sürede gönderildiyse true */
function bot_mu(): bool
{
    if (($_POST['web_sitesi'] ?? '') !== '') {
        return true;
    }
    $t = (int) ($_POST['_t'] ?? 0);
    return $t > 0 && time() - $t < 3;
}

function bot_alanlari(): string
{
    return '<div class="hidden" aria-hidden="true"><label>Web sitesi<input type="text" name="web_sitesi" tabindex="-1" autocomplete="off"></label></div><input type="hidden" name="_t" value="' . time() . '">';
}
