<?php
/** Görünüm: gorunum/<ad>.php şablonlarını değişkenlerle çalıştırır; sayfalar ortak düzen (duzen.php) içinde basılır. */
declare(strict_types=1);

function gorunum_yakala(string $__gorunum, array $__veri = []): string
{
    // İç değişkenler __ önekli: görünüme gelen $ad, $dosya gibi değişkenlerle çakışmasın (extract bunları atlardı)
    $__dosya = KOK . '/gorunum/' . $__gorunum . '.php';
    if (!is_file($__dosya)) {
        throw new RuntimeException('Görünüm bulunamadı: ' . $__gorunum);
    }
    unset($__veri['__gorunum'], $__veri['__dosya'], $__veri['__veri']);
    extract($__veri, EXTR_SKIP);
    unset($__veri);
    ob_start();
    try {
        require $__dosya;
    } catch (Throwable $e) {
        ob_end_clean();
        throw $e;
    }
    return egik_baglantilar((string) ob_get_clean());
}

/** HTML'deki site içi href / action yollarını sondaki / ile biten kanonik biçime getirir (bkz. egik_yol). */
function egik_baglantilar(string $html): string
{
    return (string) preg_replace_callback('/\b(href|action)="(\/(?!\/)[^"]*)"/', fn($m) => $m[1] . '="' . egik_yol($m[2]) . '"', $html);
}

/** Parça bas: parca('konu-satiri', ['g' => $g]) */
function parca(string $ad, array $veri = []): void
{
    echo gorunum_yakala('parcalar/' . $ad, $veri);
}

/**
 * Sayfayı düzenle birlikte basar. $veri['baslik'] (<title>), 'aciklama' (meta), 'kanonik', 'govde_sinif',
 * 'hero' (true: anasayfanın koyu başlık alanı), 'robots', 'duzen' (varsayılan 'duzen'; yönetim paneli 'yonetim/duzen').
 */
function sayfa(string $ad, array $veri = [], int $kod = 200): never
{
    http_response_code($kod);
    $icerik = gorunum_yakala($ad, $veri);
    header('Content-Type: text/html; charset=utf-8');
    echo gorunum_yakala($veri['duzen'] ?? 'duzen', $veri + ['icerik' => $icerik]);
    exit;
}

function bulunamadi(string $mesaj = ''): never
{
    sayfa('404', ['baslik' => 'Sayfa bulunamadı', 'mesaj' => $mesaj, 'robots' => 'noindex'], 404);
}

function erisim_yok(string $mesaj = 'Bu sayfayı görüntüleme izniniz yok.'): never
{
    sayfa('erisim-yok', ['baslik' => 'Erişim yok', 'mesaj' => $mesaj, 'robots' => 'noindex'], 403);
}

/** Sayfalama bağlantıları için sayı listesi (… ile kısaltılmış) */
function sayfa_listesi(int $sayfa, int $toplamSayfa): array
{
    if ($toplamSayfa <= 7) {
        return range(1, max(1, $toplamSayfa));
    }
    $l = [1];
    for ($i = max(2, $sayfa - 1); $i <= min($toplamSayfa - 1, $sayfa + 1); $i++) {
        $l[] = $i;
    }
    $l[] = $toplamSayfa;
    $sonuc = [];
    $onceki = 0;
    foreach ($l as $n) {
        if ($onceki && $n - $onceki > 1) {
            $sonuc[] = '…';
        }
        $sonuc[] = $n;
        $onceki = $n;
    }
    return $sonuc;
}

function sayfa_adresi(int $n): string
{
    $q = $_GET;
    unset($q['sayfa']);
    if ($n > 1) {
        $q['sayfa'] = $n;
    }
    return istek_yolu() . ($q ? '?' . http_build_query($q) : '');
}

/** Kategori renk adı -> Tailwind sınıfları (rozet, ikon kutusu) */
function renk_sinifi(string $renk, string $tur = 'rozet'): string
{
    $r = in_array($renk, ['brand', 'sky', 'emerald', 'amber', 'rose', 'violet', 'orange', 'teal', 'fuchsia', 'slate'], true) ? $renk : 'brand';
    $tablo = [
        'rozet' => ['brand' => 'bg-brand-50 text-brand-600', 'sky' => 'bg-sky-500/10 text-sky-700 dark:text-sky-400', 'emerald' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400', 'amber' => 'bg-amber-500/10 text-amber-700 dark:text-amber-400', 'rose' => 'bg-rose-500/10 text-rose-700 dark:text-rose-400', 'violet' => 'bg-violet-500/10 text-violet-700 dark:text-violet-400', 'orange' => 'bg-orange-500/10 text-orange-700 dark:text-orange-400', 'teal' => 'bg-teal-500/10 text-teal-700 dark:text-teal-400', 'fuchsia' => 'bg-fuchsia-500/10 text-fuchsia-700 dark:text-fuchsia-400', 'slate' => 'bg-slate-500/10 text-slate-700 dark:text-slate-400'],
        'ikon' => ['brand' => 'bg-brand-50 text-brand-600', 'sky' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400', 'emerald' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400', 'amber' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400', 'rose' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400', 'violet' => 'bg-violet-500/10 text-violet-600 dark:text-violet-400', 'orange' => 'bg-orange-500/10 text-orange-600 dark:text-orange-400', 'teal' => 'bg-teal-500/10 text-teal-600 dark:text-teal-400', 'fuchsia' => 'bg-fuchsia-500/10 text-fuchsia-600 dark:text-fuchsia-400', 'slate' => 'bg-slate-500/10 text-slate-600 dark:text-slate-400'],
    ];
    return $tablo[$tur][$r];
}

/** Duyuru bandı türleri: [ad, ikon, sınıflar] */
const DUYURU_STILLERI = [
    'bilgi' => ['Bilgi', 'megaphone-simple', 'bg-sky-100 text-sky-950'],
    'uyari' => ['Uyarı', 'warning', 'bg-amber-300 text-slate-900'],
    'yenilik' => ['Yenilik', 'sparkle', 'bg-emerald-600 text-white'],
];

function ikon(string $ad, string $sinif = ''): string
{
    return '<i class="ph ph-' . h(preg_replace('/[^a-z0-9-]/', '', $ad)) . ($sinif !== '' ? ' ' . h($sinif) : '') . '" aria-hidden="true"></i>';
}

/**
 * İç sayfa başlık bandı (koyu mavi başlık alanının altında): ekmek kırıntısı, H1, açıklama ve isteğe bağlı eylemler.
 * Görünümün içinden çağrılır; düzen (duzen.php) başlık alanına basar.
 */
function bant(string $baslik, array $yol = [], string $aciklama = '', string $eylemler = '', string $ust = ''): void
{
    sema_yol_kaydet($yol, $baslik);
    $GLOBALS['SAYFA_BANT'] = gorunum_yakala('parcalar/bant', compact('baslik', 'yol', 'aciklama', 'eylemler', 'ust'));
}
