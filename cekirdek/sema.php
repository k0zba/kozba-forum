<?php
/**
 * Yapılandırılmış veri (schema.org JSON-LD), dinamik olarak üretilir:
 * - Her sayfa: BreadcrumbList (bant() ile verilen sayfa yolundan), anasayfada WebSite (+ arama) ve Organization.
 * - Tartışma: DiscussionForumPosting (yanıtlar Comment, çözüm yanıtı işaretli), etkileşim sayaçları.
 * - Blog yazısı: BlogPosting (Article alt türü), yayıncı, kapak görseli, kategori, etiketler, yorumlar.
 */
declare(strict_types=1);

/** Sayfa yolu: bant() çağrısında kaydedilir; düzen BreadcrumbList üretir. */
function sema_yol_kaydet(array $yol, string $sonAd): void
{
    $GLOBALS['SAYFA_YOL'] = ['yol' => $yol, 'son' => $sonAd];
}

function sema_metin(?string $html, int $sinir = 0): string
{
    $m = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    return $sinir > 0 && mb_strlen($m) > $sinir ? rtrim(mb_substr($m, 0, $sinir - 1)) . '…' : $m;
}

function sema_tarih(?string $t): ?string
{
    return $t ? date(DATE_ATOM, (int) strtotime($t)) : null;
}

function sema_kisi(array $k): array
{
    return array_filter(['@type' => 'Person', 'name' => gorunen_ad($k), 'url' => tam_url(uye_url($k))]);
}

function sema_yayinci(): array
{
    return ['@type' => 'Organization', '@id' => tam_url('/') . '#kurulus', 'name' => (string) ayar('site.ad', 'Forum'), 'url' => tam_url('/'),
        'logo' => ['@type' => 'ImageObject', 'url' => tam_url('/assets/img/apple-touch-icon.png'), 'width' => 180, 'height' => 180]];
}

function sema_sayac(string $eylem, int $adet): array
{
    return ['@type' => 'InteractionCounter', 'interactionType' => 'https://schema.org/' . $eylem, 'userInteractionCount' => $adet];
}

function sema_breadcrumb(?string $kanonik): ?array
{
    $v = $GLOBALS['SAYFA_YOL'] ?? null;
    if (!$v || !$v['yol']) {
        return null;
    }
    $ogeler = [['Anasayfa', '/']];
    foreach ($v['yol'] as [$ad, $adres]) {
        $ogeler[] = [$ad, $adres];
    }
    $liste = [];
    foreach ($ogeler as $i => [$ad, $adres]) {
        $son = $i === count($ogeler) - 1;
        $oge = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => (string) $ad];
        $url = $adres ? tam_url((string) $adres) : ($son ? $kanonik : null);
        if ($url) {
            $oge['item'] = $url;
        }
        $liste[] = $oge;
    }
    return ['@type' => 'BreadcrumbList', '@id' => ($kanonik ?: tam_url('/')) . '#yol', 'itemListElement' => $liste];
}

function sema_site(): array
{
    return [
        ['@type' => 'WebSite', '@id' => tam_url('/') . '#site', 'url' => tam_url('/'), 'name' => (string) ayar('site.ad', 'Forum'),
            'description' => (string) ayar('site.aciklama', ''), 'inLanguage' => 'tr-TR', 'publisher' => ['@id' => tam_url('/') . '#kurulus'],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => tam_url('/ara') . '?q={search_term_string}'], 'query-input' => 'required name=search_term_string']],
        sema_yayinci(),
    ];
}

/** Gönderi (tartışma / blog yazısı) şeması. $yanitlar: bu sayfadaki yanıtlar, $cozum: çözüm yanıtı (varsa). */
function sema_gonderi(array $g, array $yanitlar, ?array $cozum, string $kanonik): array
{
    $makale = $g['tur'] === 'makale';
    $yazar = sema_kisi(['kadi' => $g['kadi'], 'ad' => $g['yazar_ad'] ?? '']);
    $yorumlar = [];
    foreach ($yanitlar as $y) {
        $metin = sema_metin($y['icerik_html'] ?? '', 4000);
        if ($metin === '') {
            continue;
        }
        $yorumlar[] = array_filter([
            '@type' => 'Comment', '@id' => $kanonik . '#yanit-' . (int) $y['id'], 'url' => $kanonik . '#yanit-' . (int) $y['id'],
            'text' => $metin, 'author' => sema_kisi($y), 'datePublished' => sema_tarih($y['olusturma'] ?? null),
            'dateModified' => !empty($y['guncelleme']) ? sema_tarih($y['guncelleme']) : null,
            'interactionStatistic' => sema_sayac('LikeAction', (int) ($y['begeni_sayisi'] ?? 0)),
        ], fn($v) => $v !== null);
    }
    $ortak = [
        '@id' => $kanonik . '#gonderi',
        'url' => $kanonik,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $kanonik],
        'headline' => mb_substr((string) $g['baslik'], 0, 110),
        'author' => $yazar,
        'datePublished' => sema_tarih($g['olusturma']),
        'dateModified' => sema_tarih($g['guncelleme'] ?: $g['olusturma']),
        'inLanguage' => 'tr-TR',
        'articleSection' => (string) ($g['kategori_ad'] ?? ''),
        'interactionStatistic' => [
            sema_sayac('CommentAction', (int) $g['yanit_sayisi']),
            sema_sayac('LikeAction', (int) $g['begeni_sayisi']),
            sema_sayac('ViewAction', (int) $g['goruntulenme']),
        ],
    ];
    $ortak['image'] = !empty($g['kapak']) && !str_ends_with((string) $g['kapak'], '.svg') ? tam_url((string) $g['kapak']) : tam_url('/assets/img/apple-touch-icon.png');
    if (!empty($g['etiketler'])) {
        $ortak['keywords'] = implode(', ', array_column($g['etiketler'], 'ad'));
    }
    if ($makale) {
        $govde = sema_metin($g['icerik_html'] ?? '');
        $sema = ['@type' => 'BlogPosting'] + $ortak + [
            'description' => $g['ozet'] !== '' ? (string) $g['ozet'] : sema_metin($g['icerik_html'] ?? '', 160),
            'articleBody' => mb_substr($govde, 0, 20000),
            'wordCount' => count(preg_split('/\s+/u', $govde, -1, PREG_SPLIT_NO_EMPTY)),
            'publisher' => ['@id' => tam_url('/') . '#kurulus'],
            'isPartOf' => ['@type' => 'Blog', '@id' => tam_url('/blog') . '#blog', 'name' => (string) ayar('site.ad', 'Forum') . ' Blog', 'url' => tam_url('/blog')],
            'commentCount' => (int) $g['yanit_sayisi'],
        ];
        if ($yorumlar) {
            $sema['comment'] = $yorumlar;
        }
        return [$sema, sema_yayinci()];
    }
    $sema = ['@type' => 'DiscussionForumPosting'] + $ortak + [
        'text' => mb_substr(sema_metin($g['icerik_html'] ?? ''), 0, 20000),
        'isPartOf' => ['@type' => 'WebPage', 'name' => (string) ($g['kategori_ad'] ?? ''), 'url' => tam_url('/forum/' . $g['kategori_slug'])],
    ];
    if ((int) $g['kilitli'] === 1) {
        $sema['commentCount'] = (int) $g['yanit_sayisi'];
    }
    if ($cozum && !array_filter($yorumlar, fn($c) => $c['@id'] === $kanonik . '#yanit-' . (int) $cozum['id'])) {
        // Çözüm başka sayfadaysa da bilgisi kaybolmasın
        $yorumlar[] = array_filter(['@type' => 'Comment', '@id' => $kanonik . '#yanit-' . (int) $cozum['id'], 'url' => tam_url(gonderi_url($g)) . '#yanit-' . (int) $cozum['id'],
            'text' => sema_metin($cozum['icerik_html'] ?? '', 4000), 'author' => sema_kisi($cozum), 'datePublished' => sema_tarih($cozum['olusturma'] ?? null)]);
    }
    if ($yorumlar) {
        $sema['comment'] = $yorumlar;
    }
    return [$sema];
}

/** Düzen <head> içinde basar */
function sema_bas(array $ogeler, string $nonce): string
{
    $ogeler = array_values(array_filter($ogeler));
    if (!$ogeler) {
        return '';
    }
    $json = json_encode(['@context' => 'https://schema.org', '@graph' => $ogeler], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
    return '<script type="application/ld+json" nonce="' . $nonce . '">' . $json . '</script>';
}
