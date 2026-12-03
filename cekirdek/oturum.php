<?php
/**
 * Oturum ve yetki: güvenli oturum çerezi, giriş / çıkış, "beni hatırla" (seçici + doğrulayıcı jeton),
 * içerik izinleri (roller ve izin kataloğu: cekirdek/roller.php).
 */
declare(strict_types=1);

const HATIRLA_CEREZ = 'forum_hatirla';

function https_mi(): bool
{
    return (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function oturum_baslat(): void
{
    if (session_status() === PHP_SESSION_ACTIVE || PHP_SAPI === 'cli') {
        return;
    }
    if (function_exists('ini_set')) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
    }
    session_name('forum_oturum');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => https_mi(), 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
    header_register_callback('onbellek_cerezi_ayarla');
    // Çıktı tamponlanırsa başlıklar oturum kapandıktan sonra gider; çerez kararı kapanışta da verilir
    register_shutdown_function(function (): void {
        if (!headers_sent()) {
            onbellek_cerezi_ayarla();
        }
    });
    // Oturum kimliğini ara sıra yenile (oturum sabitleme riskini azaltır)
    if (empty($_SESSION['_yenilendi']) || $_SESSION['_yenilendi'] < time() - 900) {
        session_regenerate_id(true);
        $_SESSION['_yenilendi'] = time();
    }
}

/**
 * "forum_ozel" çerezi: oturumda sayfaları kişiselleştiren bir durum (giriş, liste tercihi, bildirim mesajı, form verisi) varken konur.
 * Sayfa önbelleği (PHP, nginx, LiteSpeed) bu çerez varken atlanır; durum bitince çerez silinir. Başlıklar gönderilmeden hemen önce çalışır.
 */
function onbellek_cerezi_ayarla(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE || !empty($GLOBALS['ONBELLEK_CEREZ_YAZILDI'])) {
        return;
    }
    $GLOBALS['ONBELLEK_CEREZ_YAZILDI'] = true;
    $ozel = !empty($_SESSION['kullanici_id']) || !empty($_SESSION['liste']) || !empty($_SESSION['flas']) || !empty($_SESSION['eski']) || !empty($_SESSION['taslak_yanit']);
    $var = !empty($_COOKIE[ONBELLEK_CEREZ]);
    if ($ozel !== $var) {
        setcookie(ONBELLEK_CEREZ, $ozel ? '1' : '', ['expires' => $ozel ? 0 : time() - 3600, 'path' => '/', 'secure' => https_mi(), 'httponly' => true, 'samesite' => 'Lax']);
    }
}

/** Giriş yapmış kullanıcı (yoksa null). Hatırla çerezi varsa oturumu sessizce yeniden kurar. */
function aktif_kullanici(): ?array
{
    static $k = false;
    if ($k !== false) {
        return $k;
    }
    $k = null;
    $id = (int) ($_SESSION['kullanici_id'] ?? 0);
    if ($id === 0 && !empty($_COOKIE[HATIRLA_CEREZ])) {
        $id = hatirla_cerezini_dogrula();
        if ($id) {
            $_SESSION['kullanici_id'] = $id;
            session_regenerate_id(true);
        }
    }
    if ($id) {
        $u = tek("SELECT * FROM kullanicilar WHERE id = ? AND durum = 'aktif'", [$id]);
        if ($u && (int) $u['oturum_surumu'] === (int) ($_SESSION['oturum_surumu'] ?? $u['oturum_surumu'])) {
            $k = $u;
            $_SESSION['oturum_surumu'] = (int) $u['oturum_surumu'];
            if (strtotime((string) $u['son_gorulme']) < time() - 300) {
                sorgu('UPDATE kullanicilar SET son_gorulme = NOW() WHERE id = ?', [$id]);
            }
            if (($_SESSION['aktif_gun'] ?? '') !== date('Y-m-d')) {
                try {
                    sorgu('INSERT IGNORE INTO gunluk_aktif (gun, kullanici_id) VALUES (CURDATE(), ?)', [$id]);
                    $_SESSION['aktif_gun'] = date('Y-m-d');
                } catch (PDOException) {
                    // tablo henüz yoksa (güncelleme öncesi) sessizce geç
                }
            }
        } else {
            unset($_SESSION['kullanici_id']);
        }
    }
    return $k;
}

function giris_yap(array $u, bool $hatirla = false): void
{
    session_regenerate_id(true);
    $_SESSION['kullanici_id'] = (int) $u['id'];
    $_SESSION['oturum_surumu'] = (int) $u['oturum_surumu'];
    $_SESSION['_yenilendi'] = time();
    sorgu('UPDATE kullanicilar SET son_giris = NOW(), son_gorulme = NOW() WHERE id = ?', [$u['id']]);
    if ($hatirla) {
        hatirla_cerezi_olustur((int) $u['id']);
    }
}

function cikis_yap(): void
{
    if (!empty($_COOKIE[HATIRLA_CEREZ]) && str_contains($_COOKIE[HATIRLA_CEREZ], ':')) {
        sorgu('DELETE FROM hatirlama WHERE secici = ?', [strtok($_COOKIE[HATIRLA_CEREZ], ':')]);
    }
    setcookie(HATIRLA_CEREZ, '', ['expires' => time() - 3600, 'path' => '/', 'secure' => https_mi(), 'httponly' => true, 'samesite' => 'Lax']);
    $_SESSION = [];
    session_regenerate_id(true);
}

function hatirla_cerezi_olustur(int $kullaniciId): void
{
    $secici = bin2hex(random_bytes(9));
    $dogrulayici = rastgele_jeton(32);
    sorgu('INSERT INTO hatirlama (kullanici_id, secici, dogrulayici_ozet, bitis) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))', [$kullaniciId, $secici, jeton_ozet($dogrulayici)]);
    setcookie(HATIRLA_CEREZ, $secici . ':' . $dogrulayici, ['expires' => time() + 30 * 86400, 'path' => '/', 'secure' => https_mi(), 'httponly' => true, 'samesite' => 'Lax']);
}

function hatirla_cerezini_dogrula(): int
{
    [$secici, $dogrulayici] = array_pad(explode(':', (string) $_COOKIE[HATIRLA_CEREZ], 2), 2, '');
    $kayit = $secici !== '' ? tek('SELECT * FROM hatirlama WHERE secici = ? AND bitis > NOW()', [$secici]) : null;
    if (!$kayit || !hash_equals($kayit['dogrulayici_ozet'], jeton_ozet($dogrulayici))) {
        setcookie(HATIRLA_CEREZ, '', ['expires' => time() - 3600, 'path' => '/']);
        return 0;
    }
    // Tek kullanımlık: her doğrulamada jeton yenilenir
    sorgu('DELETE FROM hatirlama WHERE id = ?', [$kayit['id']]);
    hatirla_cerezi_olustur((int) $kayit['kullanici_id']);
    return (int) $kayit['kullanici_id'];
}

/** Şifre değişince diğer tüm oturumları ve hatırla jetonlarını geçersiz kılar. */
function diger_oturumlari_kapat(int $kullaniciId): void
{
    sorgu('UPDATE kullanicilar SET oturum_surumu = oturum_surumu + 1 WHERE id = ?', [$kullaniciId]);
    sorgu('DELETE FROM hatirlama WHERE kullanici_id = ?', [$kullaniciId]);
    // İşlemi yapan kişi kendisiyse bu oturum açık kalsın (yönetici başka bir üyeyi kapatırken kendi oturumuna dokunulmaz)
    if ((int) ($_SESSION['kullanici_id'] ?? 0) === $kullaniciId) {
        $_SESSION['oturum_surumu'] = (int) deger('SELECT oturum_surumu FROM kullanicilar WHERE id = ?', [$kullaniciId]);
    }
}

function giris_gerekli(): array
{
    $u = aktif_kullanici();
    if (!$u) {
        flas('bilgi', 'Devam etmek için giriş yapın.');
        // Dönüş adresi URL'de değil oturumda tutulur (/giris?donus=… adresleri oluşmaz)
        if (istek_yontemi() === 'GET') {
            $_SESSION['giris_donus'] = guvenli_donus($_SERVER['REQUEST_URI'] ?? '/', '/');
        }
        yonlendir(url('/giris'));
    }
    return $u;
}

/* ---------- İçerik izinleri ---------- */

/**
 * İçeriğe bağlı izin denetimi (rol izinleri + sahiplik). Eylemler: tartisma_ac, makale_yaz, yanitla, duzenle, sil,
 * kilitle, sabitle, one_cikar, cozum_sec, yonet. $hedef: gönderi ya da yanıt kaydı (kullanici_id alanıyla).
 */
function yetkili(?array $u, string $eylem, ?array $hedef = null): bool
{
    if (!$u || $u['durum'] !== 'aktif') {
        return false;
    }
    $sahip = $hedef && (int) ($hedef['kullanici_id'] ?? 0) === (int) $u['id'];
    return match ($eylem) {
        'tartisma_ac', 'yanitla' => yetki_var($u, $eylem),
        'makale_yaz' => yetki_var($u, 'blog_yaz'),
        'duzenle' => ($sahip && yetki_var($u, 'kendi_duzenle')) || yetki_var($u, 'baskasini_duzenle'),
        'sil' => ($sahip && (int) ($hedef['yanit_sayisi'] ?? 0) === 0 && yetki_var($u, 'kendi_sil')) || yetki_var($u, 'baskasini_sil'),
        'cozum_sec' => $sahip || yetki_var($u, 'cozum_sec'),
        'kilitle', 'sabitle', 'one_cikar' => yetki_var($u, $eylem),
        'yonet' => yetki_var($u, 'panel'),
        default => false,
    };
}
