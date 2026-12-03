<?php
/**
 * Komut satırı aracı (web'den çalışmaz):
 *   php kurulum/arac.php sema               şema + (isteğe bağlı) örnek içerik:  php kurulum/arac.php sema --ornek
 *   php kurulum/arac.php guncelle           mevcut kurulumda eksik tabloları ekler
 *   php kurulum/arac.php html               tüm gönderi / yanıt HTML'ini Markdown'dan yeniden üretir
 *   php kurulum/arac.php yonetici KADI EPOSTA   yönetici hesabı açar; şifre standart girdiden okunur
 *   php kurulum/arac.php bot [ADET]         AI bot zamanlayıcısı: günlük görevi planlar, zamanı gelen en çok ADET (3) görevi çalıştırır.
 *                                           Cron ile her 1–5 dakikada bir çalıştırın (sitenin sistem kullanıcısıyla).
 *   php kurulum/arac.php turnstile-kapat    giriş ve kayıt formlarındaki Turnstile doğrulamasını kapatır
 *                                           (anahtarlar hatalıysa ve panele girilemiyorsa kurtarma için)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$_SERVER['REQUEST_URI'] = '/';
require dirname(__DIR__) . '/cekirdek/baslat.php';

$komut = $argv[1] ?? '';
if ($komut === 'sema') {
    foreach (explode(";\n", (string) file_get_contents(__DIR__ . '/sema.sql')) as $s) {
        $s = trim(preg_replace('/^--.*$/m', '', $s));
        if ($s !== '') {
            vt()->exec($s);
        }
    }
    echo "şema oluşturuldu\n";
    if (in_array('--ornek', $argv, true)) {
        foreach (explode(";\n", (string) file_get_contents(__DIR__ . '/ornek-icerik.sql')) as $s) {
            $s = trim(preg_replace('/^--.*$/m', '', $s));
            if ($s !== '') {
                vt()->exec($s);
            }
        }
        echo "örnek içerik yüklendi\n";
        $komut = 'html';
    }
}
if ($komut === 'guncelle') {
    // Var olan kurulumda eksik tabloları ekler (yalnızca CREATE TABLE IF NOT EXISTS ifadeleri çalışır; veriye dokunmaz)
    $n = 0;
    foreach (explode(";\n", (string) file_get_contents(__DIR__ . '/sema.sql')) as $s) {
        $s = trim(preg_replace('/^--.*$/m', '', $s));
        if (stripos($s, 'CREATE TABLE IF NOT EXISTS') === 0) {
            vt()->exec($s);
            $n++;
        }
    }
    echo "$n tablo denetlendi\n";
    // Sonra tekrar çalıştırılabilir şema değişiklikleri (ALTER … MODIFY vb.)
    $d = 0;
    foreach (explode(";\n", (string) file_get_contents(__DIR__ . '/guncellemeler.sql')) as $s) {
        $s = trim(preg_replace('/^--.*$/m', '', $s));
        if ($s !== '') {
            vt()->exec($s);
            $d++;
        }
    }
    echo "$d şema değişikliği uygulandı\n";
    exit(0);
}
if ($komut === 'turnstile-kapat') {
    ayarlari_kaydet(['kayit.turnstile' => false, 'kayit.turnstile_giris' => false]);
    echo "Turnstile giriş ve kayıt formlarında kapatıldı
";
    exit(0);
}
if ($komut === 'bot') {
    require_once CEKIRDEK . '/bot.php';
    $n = bot_cron(max(1, min(20, (int) ($argv[2] ?? 3))));
    echo date('Y-m-d H:i:s') . " bot: $n görev çalıştı, " . bot_bekleyen_sayisi(false) . " görev sırada" . PHP_EOL;
    exit(0);
}
if ($komut === 'html') {
    $n = 0;
    foreach (hepsi('SELECT id, icerik FROM gonderiler') as $g) {
        sorgu('UPDATE gonderiler SET icerik_html = ? WHERE id = ?', [markdown($g['icerik']), $g['id']]);
        $n++;
    }
    foreach (hepsi('SELECT id, icerik FROM yanitlar') as $y) {
        sorgu('UPDATE yanitlar SET icerik_html = ? WHERE id = ?', [markdown($y['icerik']), $y['id']]);
        $n++;
    }
    echo "$n içerik yeniden işlendi\n";
    exit(0);
}
if ($komut === 'yonetici') {
    [$kadi, $eposta] = [$argv[2] ?? '', strtolower($argv[3] ?? '')];
    $sifre = trim((string) fgets(STDIN));
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $kadi) || !filter_var($eposta, FILTER_VALIDATE_EMAIL) || ($e = parola_hatasi($sifre, $kadi, $eposta))) {
        fwrite(STDERR, 'geçersiz giriş' . (isset($e) ? ': ' . $e : '') . "\n");
        exit(1);
    }
    if (deger('SELECT 1 FROM kullanicilar WHERE kadi = ? OR eposta = ?', [$kadi, $eposta])) {
        sorgu("UPDATE kullanicilar SET rol = 'yonetici', durum = 'aktif', sifre_ozet = ?, eposta_dogrulandi = COALESCE(eposta_dogrulandi, NOW()) WHERE kadi = ? OR eposta = ?", [password_hash($sifre, PASSWORD_DEFAULT), $kadi, $eposta]);
        echo "mevcut hesap yönetici yapıldı\n";
    } else {
        ekle('kullanicilar', ['kadi' => $kadi, 'eposta' => $eposta, 'sifre_ozet' => password_hash($sifre, PASSWORD_DEFAULT), 'ad' => $kadi, 'rol' => 'yonetici', 'durum' => 'aktif', 'eposta_dogrulandi' => date('Y-m-d H:i:s')]);
        echo "yönetici oluşturuldu\n";
    }
    exit(0);
}
if ($komut !== 'sema') {
    fwrite(STDERR, "kullanım: php kurulum/arac.php sema [--ornek] | guncelle | html | bot [ADET] | turnstile-kapat | yonetici KADI EPOSTA (şifre stdin)\n");
    exit(1);
}
