<?php
/**
 * Düzenlenebilir menüler: üst menü (masaüstü başlık + mobil çekmece) ve alt bilgi sütunları.
 * Yönetim > Menüler'den düzenlenir; değerler "ayarlar" tablosunda menu.ust / menu.alt anahtarlarıyla JSON olarak durur.
 * Kayıt yoksa aşağıdaki varsayılanlar kullanılır.
 */
declare(strict_types=1);

const MENU_UST_EN_COK = 7;
const MENU_UST_AD_EN_UZUN = 24;
const MENU_ALT_SUTUN_EN_COK = 4;
const MENU_ALT_BAGLANTI_EN_COK = 8;
const MENU_GORUNURLUK = ['herkes' => 'Herkes', 'uye' => 'Yalnız üyeler', 'misafir' => 'Yalnız ziyaretçiler'];

/** Menü ikonları — Phosphor alt kümesine girmeleri için tırnak içinde listelenir (ikon_alt_kume.py) */
const MENU_IKONLARI = [
    'house', 'squares-four', 'chats-circle', 'question', 'seal-check', 'fire', 'article', 'newspaper', 'users', 'hash',
    'scroll', 'info', 'lifebuoy', 'megaphone', 'book-open', 'graduation-cap', 'star', 'trophy', 'calendar', 'code',
    'globe', 'link-simple', 'envelope-simple', 'phone', 'map-pin', 'storefront', 'shopping-cart', 'heart', 'rocket-launch', 'lightbulb',
    'youtube-logo', 'x-logo', 'instagram-logo', 'github-logo', 'discord-logo', 'telegram-logo',
];

const VARSAYILAN_UST_MENU = [
    ['tur' => 'baglanti', 'ad' => 'Anasayfa', 'adres' => '/', 'ikon' => 'house'],
    ['tur' => 'forumlar', 'ad' => 'Forumlar', 'adres' => '/forumlar', 'ikon' => 'squares-four'],
    ['tur' => 'baglanti', 'ad' => 'Son konular', 'adres' => '/konular', 'ikon' => 'chats-circle'],
    ['tur' => 'baglanti', 'ad' => 'Blog', 'adres' => '/blog', 'ikon' => 'article'],
    ['tur' => 'baglanti', 'ad' => 'Üyeler', 'adres' => '/uyeler', 'ikon' => 'users'],
    ['tur' => 'baglanti', 'ad' => 'Etiketler', 'adres' => '/etiketler', 'ikon' => 'hash'],
];

const VARSAYILAN_ALT_MENU = [
    ['baslik' => 'Topluluk', 'baglantilar' => [
        ['ad' => 'Tüm forumlar', 'adres' => '/forumlar'], ['ad' => 'Son konular', 'adres' => '/konular'],
        ['ad' => 'Üyeler', 'adres' => '/uyeler'],
    ]],
    ['baslik' => 'Keşfet', 'baglantilar' => [
        ['ad' => 'Blog', 'adres' => '/blog'], ['ad' => 'Etiketler', 'adres' => '/etiketler'],
    ]],
    ['baslik' => 'Yardım', 'baglantilar' => [
        ['ad' => 'Topluluk kuralları', 'adres' => '/kurallar'], ['ad' => 'Geliştirme notları', 'adres' => '/gelistirme-notlari'],
        ['ad' => 'Hesap ayarları', 'adres' => '/hesap', 'gorunurluk' => 'uye'], ['ad' => 'Şifremi unuttum', 'adres' => '/sifremi-unuttum', 'gorunurluk' => 'misafir'],
    ]],
];

/** Bir menü bağlantısını eksiksiz biçime getirir */
function menu_ogesi(array $o): array
{
    $tur = ($o['tur'] ?? 'baglanti') === 'forumlar' ? 'forumlar' : 'baglanti';
    $ikon = (string) ($o['ikon'] ?? '');
    $gor = (string) ($o['gorunurluk'] ?? 'herkes');
    return [
        'tur' => $tur,
        'ad' => (string) ($o['ad'] ?? ''),
        'adres' => $tur === 'forumlar' ? '/forumlar' : (string) ($o['adres'] ?? ''),
        'ikon' => in_array($ikon, MENU_IKONLARI, true) ? $ikon : 'link-simple',
        'gorunurluk' => isset(MENU_GORUNURLUK[$gor]) ? $gor : 'herkes',
        'yeni_sekme' => !empty($o['yeni_sekme']),
    ];
}

function ust_menu(): array
{
    $m = ayar('menu.ust');
    return array_values(array_filter(array_map('menu_ogesi', is_array($m) && $m ? $m : VARSAYILAN_UST_MENU), fn($o) => !menu_liste_parametresi($o['adres'])));
}

function alt_menu(): array
{
    $m = ayar('menu.alt');
    $m = is_array($m) ? $m : VARSAYILAN_ALT_MENU;
    return array_map(fn($s) => ['baslik' => (string) ($s['baslik'] ?? ''), 'baglantilar' => array_values(array_filter(array_map('menu_ogesi', (array) ($s['baglantilar'] ?? [])), fn($o) => !menu_liste_parametresi($o['adres'])))], $m);
}

/** Menüler panelden değiştirilmiş mi (yoksa varsayılanlar geçerli) */
function menu_ozel_mi(): bool
{
    return is_array(ayar('menu.ust')) || is_array(ayar('menu.alt'));
}

/** Görünürlük kuralı + kapalı özelliklere giden bağlantılar (etiket sistemi kapalı, kayıt kapalı) gizlenir */
function menu_gorunur(array $o, ?array $u): bool
{
    if (($o['gorunurluk'] === 'uye' && !$u) || ($o['gorunurluk'] === 'misafir' && $u)) {
        return false;
    }
    $yol = (string) parse_url($o['adres'], PHP_URL_PATH);
    if (!menu_dis_adres($o['adres']) && ((!api_acik() && preg_match('#^/api(/|$)#', $yol)) || (!etiket_acik() && preg_match('#^/etiket(ler)?(/|$)#', $yol)) || (!kayit_acik() && $yol === '/kayit'))) {
        return false;
    }
    return true;
}

function menu_dis_adres(string $adres): bool
{
    return (bool) preg_match('#^https?://#i', $adres);
}

/** Site içi adreste liste / giriş parametresi var mı (?sirala=, ?tur=, ?donus=): bu kopya adresler menüde kullanılmaz */
function menu_liste_parametresi(string $adres): bool
{
    return str_starts_with($adres, '/') && (bool) preg_match('/[?&](sirala|tur|donus)=/i', $adres);
}

/** Site içi yol (/…) ya da http(s) adresi */
function menu_adres_gecerli(string $adres): bool
{
    if (menu_liste_parametresi($adres)) {
        return false;
    }
    if (preg_match('#^/(?!/)[^\s<>"]*$#', $adres)) {
        return true;
    }
    return menu_dis_adres($adres) && filter_var($adres, FILTER_VALIDATE_URL) !== false;
}

/** Bağlantı bu sayfayı mı gösteriyor (sorgu dizesi olan bağlantılar yalnızca birebir eşleşince) */
function menu_aktif(array $o, string $yol): bool
{
    $a = $o['adres'];
    if (menu_dis_adres($a)) {
        return false;
    }
    if (str_contains($a, '?')) {
        return $a === ($_SERVER['REQUEST_URI'] ?? '');
    }
    if ($o['tur'] === 'forumlar') {
        return str_starts_with($yol, '/forum');
    }
    return $a === '/' ? $yol === '/' : ($yol === $a || str_starts_with($yol, rtrim($a, '/') . '/'));
}

/** <a> için ek öznitelikler: yeni sekme / dış bağlantı */
function menu_oznitelik(array $o): string
{
    if ($o['yeni_sekme']) {
        return ' target="_blank" rel="noopener' . (menu_dis_adres($o['adres']) ? ' noreferrer' : '') . '"';
    }
    return '';
}
