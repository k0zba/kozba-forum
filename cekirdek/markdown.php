<?php
/**
 * Güvenli Markdown: kullanıcı metni önce tümüyle HTML kaçışından geçer, ardından yalnızca izin verilen biçimler üretilir
 * (başlık, kalın, italik, üstü çizili, satır içi kod, kod bloğu, alıntı, listeler, yatay çizgi, bağlantı, görsel, @bahsetme).
 * Ham HTML hiçbir zaman çıktıya geçmez. Başlıklar h2 / h3 olur (sayfanın H1'i konu başlığıdır).
 */
declare(strict_types=1);

function markdown(string $metin): string
{
    $metin = str_replace(["\r\n", "\r"], "\n", $metin);
    $satirlar = explode("\n", $metin);
    $html = [];
    $paragraf = [];
    $i = 0;
    $n = count($satirlar);
    $paragrafBitir = function () use (&$paragraf, &$html): void {
        if ($paragraf) {
            $html[] = '<p>' . implode("<br>\n", array_map('md_satir_ici', $paragraf)) . '</p>';
            $paragraf = [];
        }
    };
    while ($i < $n) {
        $s = $satirlar[$i];
        // Kod bloğu
        if (preg_match('/^\s*```\s*([\w+-]{0,20})\s*$/', $s, $m)) {
            $paragrafBitir();
            $kod = [];
            $i++;
            while ($i < $n && !preg_match('/^\s*```\s*$/', $satirlar[$i])) {
                $kod[] = $satirlar[$i];
                $i++;
            }
            $i++;
            $dil = $m[1] !== '' ? ' class="dil-' . h(strtolower($m[1])) . '"' : '';
            $html[] = '<pre><code' . $dil . '>' . h(implode("\n", $kod)) . '</code></pre>';
            continue;
        }
        if (trim($s) === '') {
            $paragrafBitir();
            $i++;
            continue;
        }
        // Başlık
        if (preg_match('/^(#{1,6})\s+(.+?)\s*#*\s*$/', $s, $m)) {
            $paragrafBitir();
            $d = strlen($m[1]) <= 2 ? 2 : 3;
            $html[] = '<h' . $d . '>' . md_satir_ici($m[2]) . '</h' . $d . '>';
            $i++;
            continue;
        }
        // Yatay çizgi
        if (preg_match('/^\s*([-*_])(\s*\1){2,}\s*$/', $s)) {
            $paragrafBitir();
            $html[] = '<hr>';
            $i++;
            continue;
        }
        // Alıntı
        if (preg_match('/^\s*>\s?(.*)$/', $s)) {
            $paragrafBitir();
            $ic = [];
            while ($i < $n && preg_match('/^\s*>\s?(.*)$/', $satirlar[$i], $m)) {
                $ic[] = $m[1];
                $i++;
            }
            $html[] = '<blockquote>' . markdown(implode("\n", $ic)) . '</blockquote>';
            continue;
        }
        // Liste
        if (preg_match('/^\s*([-*+]|\d{1,3}[.)])\s+/', $s, $m)) {
            $paragrafBitir();
            $sirali = ctype_digit($m[1][0]);
            $ogeler = [];
            while ($i < $n && preg_match('/^\s*([-*+]|\d{1,3}[.)])\s+(.*)$/', $satirlar[$i], $m) && ctype_digit($m[1][0]) === $sirali) {
                $ogeler[] = '<li>' . md_satir_ici($m[2]) . '</li>';
                $i++;
            }
            $html[] = ($sirali ? '<ol>' : '<ul>') . implode('', $ogeler) . ($sirali ? '</ol>' : '</ul>');
            continue;
        }
        $paragraf[] = $s;
        $i++;
    }
    $paragrafBitir();
    return implode("\n", $html);
}

function md_guvenli_adres(string $adres): ?string
{
    $adres = html_entity_decode(trim($adres), ENT_QUOTES, 'UTF-8');
    if (preg_match('~^(https?://|mailto:|/(?!/))~i', $adres) && !preg_match('/[\s"<>]/', $adres)) {
        return $adres;
    }
    return null;
}

/** Satır içi biçimler (girdi kaçışsız ham metindir; burada kaçışlanır). */
function md_satir_ici(string $s): string
{
    // Üretilen HTML etiketleri yer tutucuda saklanır; sonraki adımlar (çıplak adres, vurgu, @bahsetme)
    // nitelik değerlerinin içine dokunamaz. Kullanıcının yazdığı \x01 karakterleri önce silinir.
    $kodlar = [];
    $sakla = function (string $html) use (&$kodlar): string {
        $kodlar[] = $html;
        return "\x01" . (count($kodlar) - 1) . "\x01";
    };
    $s = str_replace("\x01", '', $s);
    // Satır içi kodları ayır (içleri biçimlenmesin)
    $s = preg_replace_callback('/`([^`\n]+)`/', fn($m) => $sakla('<code>' . h($m[1]) . '</code>'), $s);
    $s = h($s);
    // Görsel ![alt](adres)
    $s = preg_replace_callback('/!\[([^\]]{0,200})\]\(([^)\s]+)\)/', function ($m) use ($sakla) {
        $adres = md_guvenli_adres($m[2]);
        return $adres ? $sakla('<img src="' . h($adres) . '" alt="' . $m[1] . '" loading="lazy" decoding="async">') : $m[0];
    }, $s);
    // Bağlantı [metin](adres)
    $s = preg_replace_callback('/\[([^\]]{1,300})\]\(([^)\s]+)\)/', function ($m) use ($sakla) {
        $adres = md_guvenli_adres($m[2]);
        if (!$adres) {
            return $m[0];
        }
        $dis = preg_match('~^https?://~i', $adres) && !str_starts_with($adres, tam_url(''));
        return $sakla('<a href="' . h($adres) . '"' . ($dis ? ' rel="nofollow ugc noopener" target="_blank"' : '') . '>') . $m[1] . $sakla('</a>');
    }, $s);
    // Çıplak adresler (bağlantı metninin başındaki adres tekrar bağlantılanmasın: yer tutucudan sonra gelmez)
    $s = preg_replace_callback('~(?<!["=>/\x01])\bhttps?://[^\s<\x01]+[^\s<.,;:!?)\]\x01]~i', function ($m) use ($sakla) {
        return $sakla('<a href="' . $m[0] . '" rel="nofollow ugc noopener" target="_blank">' . $m[0] . '</a>');
    }, $s);
    $s = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $s);
    $s = preg_replace('/(?<![*\w])\*(?=\S)(.+?)(?<=\S)\*(?![*\w])/u', '<em>$1</em>', $s);
    $s = preg_replace('/(?<![\w])_(?=\S)(.+?)(?<=\S)_(?![\w])/u', '<em>$1</em>', $s);
    $s = preg_replace('/~~(?=\S)(.+?)(?<=\S)~~/u', '<del>$1</del>', $s);
    // @bahsetme
    // @kullanici yalnızca öyle bir üye varsa bağlantı olur (yoksa düz metin kalır; kırık /uye/... bağlantısı üretilmez)
    $s = preg_replace_callback('/(^|[\s(])@([a-zA-Z0-9_]{3,30})\b/', function ($m) {
        $p = function_exists('kullanici_kadi') && isset($GLOBALS['AYAR']['vt']) ? kullanici_kadi($m[2]) : null;
        return $p && ($p['durum'] ?? '') === 'aktif' ? $m[1] . '<a href="' . h(egik_yol(uye_url($p))) . '" class="bahsetme">@' . $m[2] . '</a>' : $m[0];
    }, $s);
    // Yer tutucular iç içe olabilir (ör. görsel alt metnindeki kod): birkaç turda açılır
    for ($i = 0; $i < 3 && str_contains($s, "\x01"); $i++) {
        $s = preg_replace_callback("/\x01(\d+)\x01/", fn($m) => $kodlar[(int) $m[1]] ?? '', $s);
    }
    return str_replace("\x01", '', $s);
}

/** Metindeki @kullanıcı adları (bildirim için) */
function md_bahsetmeler(string $metin): array
{
    preg_match_all('/(?:^|[\s(])@([a-zA-Z0-9_]{3,30})\b/', $metin, $m);
    return array_values(array_unique(array_map('strtolower', $m[1])));
}
