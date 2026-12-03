<?php
/** Yönetim görünümlerinin ortak yardımcıları: durum / rol rozetleri, işlem kaydı metinleri, filtre bağlantıları. */
if (function_exists('y_rozet')) {
    return;
}

function y_rozet(string $durum): string
{
    [$ad, $renk] = [
        'aktif' => ['Aktif', 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'],
        'bekliyor' => ['Doğrulama bekliyor', 'bg-amber-500/10 text-amber-800 dark:text-amber-400'],
        'askida' => ['Askıda', 'bg-rose-500/10 text-rose-700 dark:text-rose-400'],
        'yayinda' => ['Yayında', 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400'],
        'taslak' => ['Taslak', 'bg-amber-500/10 text-amber-800 dark:text-amber-400'],
        'beklemede' => ['Onay bekliyor', 'bg-sky-500/10 text-sky-700 dark:text-sky-400'],
        'silindi' => ['Silindi', 'bg-rose-500/10 text-rose-700 dark:text-rose-400'],
    ][$durum] ?? [$durum, 'bg-surface-2 text-muted'];
    return '<span class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-bold ' . $renk . '"><span class="h-1.5 w-1.5 rounded-full bg-current" aria-hidden="true"></span>' . h($ad) . '</span>';
}

function y_rol(string $rol): string
{
    $renk = rol_rozet_sinifi($rol) ?: 'bg-surface-2 text-muted';
    return '<span class="inline-flex shrink-0 items-center whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-bold ' . $renk . '">' . h(rol_adi($rol)) . '</span>';
}

/** İşlem kaydı satırı: [ikon, açıklama] */
function y_kayit(array $k): array
{
    $adlar = [
        'uye_guncelle' => ['user-gear', 'Üye güncellendi'], 'oturum_kapat' => ['sign-out', 'Oturumlar kapatıldı'], 'parola_iptal' => ['key', 'Uygulama parolaları iptal edildi'],
        'icerik_gizle' => ['eye-slash', 'Üyenin içerikleri gizlendi'], 'gonderi_sil' => ['trash', 'Gönderi silindi'], 'gonderi_geri_al' => ['arrow-counter-clockwise', 'Gönderi geri alındı'],
        'gonderi_kalici_sil' => ['trash', 'Gönderi kalıcı silindi'], 'gonderi_yayinla' => ['paper-plane-tilt', 'Gönderi yayınlandı'], 'gonderi_tasi' => ['arrows-left-right', 'Gönderi taşındı'],
        'gonderi_sabitle' => ['push-pin', 'Sabitleme değişti'], 'gonderi_kilitle' => ['lock-simple', 'Kilit değişti'], 'gonderi_one_cikar' => ['star', 'Öne çıkarma değişti'],
        'yanit_sil' => ['trash', 'Yanıt silindi'], 'yanit_geri_al' => ['arrow-counter-clockwise', 'Yanıt geri alındı'],
        'kategori_ekle' => ['folder-simple-plus', 'Kategori eklendi'], 'kategori_guncelle' => ['folder-simple', 'Kategori güncellendi'],
        'kategori_sil' => ['trash', 'Kategori silindi'], 'kategori_sira' => ['arrows-down-up', 'Kategori sırası değişti'],
        'ayar_guncelle' => ['gear-six', 'Site ayarları güncellendi'], 'menu_guncelle' => ['list', 'Menüler güncellendi'], 'menu_sifirla' => ['list', 'Menüler varsayılana döndürüldü'], 'bakim_ac' => ['wrench', 'Bakım modu açıldı'], 'bakim_kapat' => ['wrench', 'Bakım modu kapatıldı'],
        'test_posta' => ['envelope-simple', 'Test e-postası gönderildi'], 'test_telegram' => ['telegram-logo', 'Telegram deneme mesajı'],
        'gonderi_ekle' => ['plus-circle', 'Panelden gönderi eklendi'], 'yanit_ekle' => ['arrow-bend-up-left', 'Panelden yanıt eklendi'],
        'bot_ayar' => ['robot', 'Bot ayarları güncellendi'], 'bot_prompt' => ['robot', 'Bot promptları güncellendi'], 'bot_gorev' => ['robot', 'Bot günlük görevi değişti'],
        'bot_calistir' => ['robot', 'Bot görevi başlatıldı'], 'bot_uye' => ['robot', 'Bot hesapları değişti'],
        'not_ekle' => ['notebook', 'Geliştirme notu eklendi'], 'not_guncelle' => ['notebook', 'Geliştirme notu güncellendi'], 'not_sil' => ['trash', 'Geliştirme notu silindi'], 'onbellek_temizle' => ['lightning', 'Sayfa önbelleği temizlendi'],
        'rol_ekle' => ['identification-badge', 'Rol eklendi'], 'rol_guncelle' => ['identification-badge', 'Rol güncellendi'], 'rol_sil' => ['trash', 'Rol silindi'],
    ];
    return $adlar[$k['eylem']] ?? ['info', $k['eylem']];
}

/** Mevcut filtreleri koruyarak bir parametreyi değiştirir */
function y_filtre(array $degis): string
{
    $q = array_merge($_GET, $degis);
    unset($q['sayfa']);
    $q = array_filter($q, fn($v) => $v !== null && $v !== '');
    return istek_yolu() . ($q ? '?' . http_build_query($q) : '');
}

/** Liste sekmesi (filtre bağlantısı) */
function y_sekme(string $etiket, array $degis, bool $aktif, ?int $sayi = null): string
{
    return '<a href="' . h(y_filtre($degis)) . '" class="tab-btn inline-flex items-center gap-1.5 whitespace-nowrap"' . ($aktif ? ' aria-current="page"' : '') . '>' . h($etiket)
        . ($sayi !== null ? '<span class="rounded-full bg-surface-2 px-1.5 text-[11px] text-muted">' . number_format($sayi, 0, ',', '.') . '</span>' : '') . '</a>';
}

function y_gun_adi(string $gun, bool $kisa = false): string
{
    $t = strtotime($gun);
    $ay = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'][(int) date('n', $t)];
    return (int) date('j', $t) . ' ' . ($kisa ? mb_substr($ay, 0, 3) : $ay) . ($kisa ? '' : ' ' . date('Y', $t));
}

/** "Güzel" eksen üst sınırı ve adımı (1-2-5 dizisi) */
function y_eksen(int $enCok, int $adimSayisi = 4): array
{
    $enCok = max(4, $enCok);
    $kaba = $enCok / $adimSayisi;
    $us = 10 ** floor(log10($kaba));
    foreach ([1, 2, 2.5, 5, 10] as $k) {
        if ($k * $us >= $kaba) {
            $adim = $k * $us;
            break;
        }
    }
    $adim = max(1, (int) ceil($adim));
    return [$adim * (int) ceil($enCok / $adim), $adim];
}

/**
 * Çizgi + alan grafiği (inline SVG, bağımlılıksız). $seriler: [[ad, renk (hex), değerler[]], …]
 * Fareyle / dokunarak gezinme ipucu yonetim.js'te ([data-grafik]). Ekran okuyucular için alttaki tablo okunur.
 */
function y_grafik(string $id, string $baslik, array $gunler, array $seriler): string
{
    $G = 640; $Y = 240; $sol = 36; $sag = 12; $ust = 12; $alt = 28;
    $cg = $G - $sol - $sag; $cy = $Y - $ust - $alt;
    $n = count($gunler);
    [$tavan, $adim] = y_eksen(max(array_map(fn($s) => max($s[2] ?: [0]), $seriler)));
    $x = fn(int $i) => round($sol + ($n > 1 ? $i * $cg / ($n - 1) : $cg / 2), 2);
    $y = fn(int $v) => round($ust + $cy - ($v / $tavan) * $cy, 2);
    $svg = '<svg viewBox="0 0 ' . $G . ' ' . $Y . '" class="h-auto w-full overflow-visible" role="img" aria-labelledby="' . $id . '-b" data-grafik-svg><title id="' . $id . '-b">' . h($baslik) . '</title>';
    $svg .= '<defs>';
    foreach ($seriler as $i => [$ad, $renk]) {
        $svg .= '<linearGradient id="' . $id . '-g' . $i . '" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="' . $renk . '" stop-opacity=".28"/><stop offset="1" stop-color="' . $renk . '" stop-opacity="0"/></linearGradient>';
    }
    $svg .= '</defs><g class="text-muted" fill="currentColor" font-size="11">';
    for ($v = 0; $v <= $tavan; $v += $adim) {
        $svg .= '<line x1="' . $sol . '" x2="' . ($G - $sag) . '" y1="' . $y($v) . '" y2="' . $y($v) . '" stroke="currentColor" stroke-opacity=".18" stroke-dasharray="' . ($v ? '3 4' : '0') . '"/>';
        $svg .= '<text x="' . ($sol - 8) . '" y="' . ($y($v) + 4) . '" text-anchor="end">' . number_format($v, 0, ',', '.') . '</text>';
    }
    $etiketSayisi = min(6, $n);
    $son = -1;
    for ($k = 0; $k < $etiketSayisi; $k++) {
        $i = (int) round($k * ($n - 1) / max(1, $etiketSayisi - 1));
        if ($i === $son) {
            continue;
        }
        $son = $i;
        $anchor = $k === 0 ? 'start' : ($k === $etiketSayisi - 1 ? 'end' : 'middle');
        $svg .= '<text x="' . $x($i) . '" y="' . ($Y - 8) . '" text-anchor="' . $anchor . '">' . h(y_gun_adi($gunler[$i], true)) . '</text>';
    }
    $svg .= '</g>';
    foreach ($seriler as $i => [$ad, $renk, $degerler]) {
        $noktalar = [];
        foreach ($degerler as $j => $v) {
            $noktalar[] = $x($j) . ',' . $y((int) $v);
        }
        $cizgi = 'M' . implode(' L', $noktalar);
        $svg .= '<path d="' . $cizgi . ' L' . $x($n - 1) . ',' . $y(0) . ' L' . $x(0) . ',' . $y(0) . ' Z" fill="url(#' . $id . '-g' . $i . ')"/>';
        $svg .= '<path d="' . $cizgi . '" fill="none" stroke="' . $renk . '" stroke-width="2.25" stroke-linejoin="round" stroke-linecap="round"/>';
    }
    $svg .= '<line data-grafik-cizgi x1="0" x2="0" y1="' . $ust . '" y2="' . ($ust + $cy) . '" class="text-ink" stroke="currentColor" stroke-opacity=".35" visibility="hidden"/>';
    foreach ($seriler as $i => [, $renk]) {
        $svg .= '<circle data-grafik-nokta="' . $i . '" r="4.5" fill="' . $renk . '" stroke="white" stroke-width="2" visibility="hidden"/>';
    }
    $svg .= '</svg>';
    $veri = ['x' => array_map($x, array_keys($gunler)), 'g' => $G, 'gunler' => array_map(fn($g) => y_gun_adi($g), $gunler),
        'seriler' => array_map(fn($s) => ['ad' => $s[0], 'renk' => $s[1], 'y' => array_map($y, array_map('intval', $s[2])), 'v' => array_map('intval', $s[2])], $seriler)];
    $tablo = '<div class="sr-only"><table><caption>' . h($baslik) . '</caption><thead><tr><th scope="col">Gün</th>';
    foreach ($seriler as [$ad]) {
        $tablo .= '<th scope="col">' . h($ad) . '</th>';
    }
    $tablo .= '</tr></thead><tbody>';
    foreach ($gunler as $j => $g) {
        $tablo .= '<tr><th scope="row">' . h(y_gun_adi($g)) . '</th>';
        foreach ($seriler as $s) {
            $tablo .= '<td>' . (int) $s[2][$j] . '</td>';
        }
        $tablo .= '</tr>';
    }
    $tablo .= '</tbody></table></div>';
    return '<div class="relative" data-grafik="' . h(json_encode($veri, JSON_UNESCAPED_UNICODE)) . '">' . $svg
        . '<div data-grafik-ipucu class="pointer-events-none absolute left-0 top-0 z-10 hidden min-w-[150px] rounded-xl border border-line bg-surface px-3 py-2 text-xs shadow-lg" aria-hidden="true"></div></div>' . $tablo;
}

/** AI Bot bölüm sekmeleri */
function y_bot_sekmeler(string $aktif): string
{
    $s = '<nav aria-label="AI Bot bölümleri" class="-mx-4 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0"><ul class="flex gap-1 rounded-xl bg-surface-2 p-1 sm:inline-flex">';
    foreach (['' => ['gauge', 'Genel durum'], '/kullanicilar' => ['users-three', 'Kullanıcılar'], '/promptlar' => ['pencil-simple-line', 'Promptlar'], '/ayarlar' => ['gear-six', 'Ayarlar']] as $yol => [$ik, $ad]) {
        $a = $aktif === $yol;
        $s .= '<li><a href="/yonetim/bot' . $yol . '" class="tab-btn inline-flex items-center gap-1.5 whitespace-nowrap"' . ($a ? ' aria-current="page"' : '') . '>' . ikon($ik, 'text-base') . h($ad) . '</a></li>';
    }
    return $s . '</ul></nav>';
}

/** Adet seçici (− sayı +); yonetim.js [data-adet] */
function y_adet(string $ad = 'adet', int $deger = 1, int $enCok = 20, string $etiket = 'Adet'): string
{
    $d = 'flex h-full w-9 items-center justify-center text-lg font-bold text-muted transition-colors hover:bg-surface-2 hover:text-ink';
    return '<div class="inline-flex h-10 shrink-0 items-stretch overflow-hidden rounded-xl border border-line bg-surface" data-adet>'
        . '<button type="button" class="' . $d . '" data-adim="-1" aria-label="Azalt">−</button>'
        . '<input type="number" name="' . h($ad) . '" value="' . $deger . '" min="1" max="' . $enCok . '" inputmode="numeric" aria-label="' . h($etiket) . '" class="w-12 border-x border-line bg-transparent text-center text-sm font-bold [appearance:textfield] focus:outline-none [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">'
        . '<button type="button" class="' . $d . '" data-adim="1" aria-label="Artır">+</button></div>';
}

/** Kategori seçici: bölümler ("Tüm …") ve forumlar */
function y_kategori_secici(array $agac, string $ad, int $secili = 0, string $bos = 'Kategori seç', string $sinif = ''): string
{
    $s = '<select name="' . h($ad) . '" class="h-10 rounded-xl border border-line bg-surface px-3 text-sm ' . $sinif . '"><option value="">' . h($bos) . '</option>';
    foreach ($agac as $b) {
        $s .= '<optgroup label="' . h($b['bolum']['ad']) . '"><option value="' . (int) $b['bolum']['id'] . '"' . ($secili === (int) $b['bolum']['id'] ? ' selected' : '') . '>Tüm ' . h($b['bolum']['ad']) . '</option>';
        foreach ($b['forumlar'] as $f) {
            $s .= '<option value="' . (int) $f['id'] . '"' . ($secili === (int) $f['id'] ? ' selected' : '') . '>' . h($f['ad']) . ($f['yalniz_ekip'] ? ' (yalnız ekip)' : '') . '</option>';
        }
        $s .= '</optgroup>';
    }
    return $s . '</select>';
}
