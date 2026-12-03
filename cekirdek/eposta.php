<?php
/**
 * E-posta: ayar.php > eposta.yontem ile SMTP (STARTTLS / SSL, AUTH LOGIN), PHP mail() ya da geliştirme için dosya
 * (yuklemeler/_posta/*.eml). Gövde gorunum/eposta/<sablon>.php'den üretilir; düz metin + HTML (multipart/alternative).
 */
declare(strict_types=1);

function eposta_gonder(string $alici, string $konu, string $sablon, array $veri = []): bool
{
    $html = gorunum_yakala('eposta/' . $sablon, $veri + ['konu' => $konu]);
    $duz = trim(html_entity_decode(strip_tags(preg_replace(['/<br\s*\/?>/i', '/<\/(p|h\d|li|tr)>/i', '/<a [^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/i'], ["\n", "\n\n", '$2 ($1)'], $html)), ENT_QUOTES, 'UTF-8'));
    $duz = preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+/', ' ', $duz));
    $gonderen = (string) ayar('eposta.gonderen', 'no-reply@localhost');
    $gonderenAd = trim((string) ayar('eposta.gonderen_ad', '')) ?: (string) ayar('site.ad', 'Forum');
    $sinir = 'b' . bin2hex(random_bytes(8));
    $basliklar = [
        'Date: ' . date('r'),
        'From: ' . md_baslik_kodla($gonderenAd) . ' <' . $gonderen . '>',
        'To: <' . $alici . '>',
        'Subject: ' . md_baslik_kodla($konu),
        'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (parse_url((string) ayar('site.url'), PHP_URL_HOST) ?: 'localhost') . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $sinir . '"',
    ];
    $govde = "--$sinir\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($duz))
        . "--$sinir\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html))
        . "--$sinir--\r\n";
    $yontem = (string) ayar('eposta.yontem', 'mail');
    try {
        if ($yontem === 'dosya') {
            $klasor = KOK . '/yuklemeler/_posta';
            @mkdir($klasor, 0775, true);
            file_put_contents($klasor . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.eml', implode("\r\n", $basliklar) . "\r\n\r\n" . $govde);
            return true;
        }
        if ($yontem === 'smtp') {
            return smtp_gonder($gonderen, $alici, implode("\r\n", $basliklar) . "\r\n\r\n" . $govde);
        }
        if (!function_exists('mail')) {
            throw new RuntimeException('PHP mail() fonksiyonu bu sunucuda kapalı; ayar.php içinde eposta.yontem değerini "smtp" yapıp SMTP bilgilerini girin.');
        }
        $ekler = array_values(array_filter($basliklar, fn($b) => !str_starts_with($b, 'To:') && !str_starts_with($b, 'Subject:')));
        return mail($alici, md_baslik_kodla($konu), $govde, implode("\r\n", $ekler), '-f' . $gonderen);
    } catch (Throwable $e) {
        error_log('[forum] e-posta gönderilemedi: ' . $e->getMessage());
        return false;
    }
}

function md_baslik_kodla(string $s): string
{
    return preg_match('/[^\x20-\x7e]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

function smtp_gonder(string $gonderen, string $alici, string $ileti): bool
{
    $host = (string) ayar('eposta.host', 'localhost');
    $port = (int) ayar('eposta.port', 587);
    $guvenlik = (string) ayar('eposta.guvenlik', 'tls');
    if (!function_exists('stream_socket_client')) {
        throw new RuntimeException('SMTP için gereken stream_socket_client fonksiyonu bu sunucuda kapalı. E-posta yöntemini "mail" yapın ya da hosting firmasından açmasını isteyin.');
    }
    $baglanti = stream_socket_client(($guvenlik === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port, $hataNo, $hata, 15, STREAM_CLIENT_CONNECT, stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]));
    if (!$baglanti) {
        throw new RuntimeException('SMTP bağlantısı kurulamadı: ' . $hata);
    }
    stream_set_timeout($baglanti, 20);
    $oku = function () use ($baglanti): string {
        $yanit = '';
        while (($satir = fgets($baglanti, 515)) !== false) {
            $yanit .= $satir;
            if (isset($satir[3]) && $satir[3] === ' ') {
                break;
            }
        }
        return $yanit;
    };
    $komut = function (string $k, array $beklenen) use ($baglanti, $oku): string {
        if ($k !== '') {
            fwrite($baglanti, $k . "\r\n");
        }
        $y = $oku();
        if (!in_array((int) substr($y, 0, 3), $beklenen, true)) {
            throw new RuntimeException('SMTP beklenmeyen yanıt: ' . trim($y));
        }
        return $y;
    };
    $ad = (function_exists('gethostname') ? gethostname() : '') ?: 'localhost';
    $komut('', [220]);
    $komut('EHLO ' . $ad, [250]);
    if ($guvenlik === 'tls') {
        $komut('STARTTLS', [220]);
        if (!stream_socket_enable_crypto($baglanti, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            throw new RuntimeException('STARTTLS başarısız');
        }
        $komut('EHLO ' . $ad, [250]);
    }
    $kullanici = (string) ayar('eposta.kullanici', '');
    if ($kullanici !== '') {
        $komut('AUTH LOGIN', [334]);
        $komut(base64_encode($kullanici), [334]);
        $komut(base64_encode((string) ayar('eposta.sifre', '')), [235]);
    }
    $komut('MAIL FROM:<' . $gonderen . '>', [250]);
    $komut('RCPT TO:<' . $alici . '>', [250, 251]);
    $komut('DATA', [354]);
    $ileti = preg_replace('/^\./m', '..', $ileti);
    $komut($ileti . "\r\n.", [250]);
    fwrite($baglanti, "QUIT\r\n");
    fclose($baglanti);
    return true;
}
