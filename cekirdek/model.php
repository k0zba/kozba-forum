<?php
/**
 * Veri katmanı: kullanıcılar, kategoriler, gönderiler (tartışma / makale), yanıtlar, etiketler, beğeniler, takipler,
 * bildirimler ve anasayfa istatistikleri. Sayaçlar (kategori, kullanıcı, gönderi) burada tutarlı tutulur.
 */
declare(strict_types=1);

const TURLER = ['tartisma' => 'Tartışma', 'makale' => 'Blog'];
const ITIBAR = ['begeni' => 2, 'cozum' => 15, 'gonderi' => 1];
/** Yönetim panelinde kural metni girilmediğinde /kurallar sayfasında gösterilen kurallar: [ikon, başlık, açıklama] */
const VARSAYILAN_KURALLAR = [
    ['hand-heart', 'Saygılı olun', 'Fikirleri eleştirin, kişileri değil. Hakaret, aşağılama ve ayrımcılık içeren gönderiler kaldırılır.'],
    ['magnifying-glass', 'Önce arayın', 'Sorunuz daha önce yanıtlanmış olabilir. Benzer bir konu varsa yenisini açmak yerine oraya yazın.'],
    ['text-aa', 'Açık başlık yazın', 'Başlık sorunu özetlemeli. "Yardım!" yerine "PHP 8.5\'te oturum çerezi kaydedilmiyor" gibi başlıklar daha hızlı yanıt alır.'],
    ['check-circle', 'Çözümü işaretleyin', 'Sorununuz çözüldüyse işe yarayan yanıtı çözüm olarak işaretleyin; başkaları da faydalansın.'],
    ['prohibit', 'Reklam ve spam yok', 'İzinsiz tanıtım, tekrar eden gönderiler ve alakasız bağlantılar silinir; hesap askıya alınabilir.'],
    ['shield-check', 'Kişisel bilgileri paylaşmayın', 'Şifre, API anahtarı ve başkalarına ait kişisel bilgileri gönderilerinize eklemeyin.'],
];

/* ---------- Kullanıcılar ---------- */

function kullanici(int $id): ?array
{
    return tek('SELECT * FROM kullanicilar WHERE id = ?', [$id]);
}

/** Kullanıcı adıyla üye (büyük/küçük harf duyarsız). Sütun Türkçe sıralamalı (I ≠ i); kullanıcı adları yalnızca ASCII olduğundan
 *  dizinle eşleşmezse I/i farkı için genel sıralamayla bir kez daha bakılır. */
function kullanici_kadi(string $kadi): ?array
{
    return tek('SELECT * FROM kullanicilar WHERE kadi = ? ORDER BY id LIMIT 1', [$kadi])
        ?? tek('SELECT * FROM kullanicilar WHERE kadi COLLATE utf8mb4_general_ci = ? ORDER BY id LIMIT 1', [$kadi]);
}

/** Kullanıcı adı alınmış mı (Ali / ali / ALI aynı sayılır) */
function kadi_alinmis_mi(string $kadi): bool
{
    return (bool) deger('SELECT 1 FROM kullanicilar WHERE kadi COLLATE utf8mb4_general_ci = ? LIMIT 1', [$kadi]);
}

/** Avatar görselinin alt metni: "Ad Soyad profil fotoğrafı" (ad yoksa kullanıcı adı) */
function avatar_alt(?array $u): string
{
    $ad = trim((string) ($u['ad'] ?? '')) ?: (string) ($u['kadi'] ?? '');
    return $ad !== '' ? $ad . ' profil fotoğrafı' : 'Üye profil fotoğrafı';
}

/** Avatar: yüklenmişse dosya, değilse kimliğe göre şablonun hazır avatarlarından biri */
function avatar_url(?array $u): string
{
    if ($u && !empty($u['avatar'])) {
        return '/yuklemeler/avatar/' . rawurlencode($u['avatar']);
    }
    $n = $u ? ((int) ($u['id'] ?? $u['kullanici_id'] ?? 0) % 24) + 1 : 1;
    return '/assets/img/avatars/a' . str_pad((string) $n, 2, '0', STR_PAD_LEFT) . '.svg';
}

function gorunen_ad(?array $u): string
{
    if (!$u) {
        return 'Silinmiş üye';
    }
    return ($u['ad'] ?? '') !== '' ? $u['ad'] : (string) $u['kadi'];
}

/** Forum bazlı blog listesi: /blog/{forum-slug} */
function blog_kategori_url(array $k): string
{
    return url('/blog/' . $k['slug']);
}

function uye_url(array $u): string
{
    return url('/uye/' . rawurlencode(strtolower((string) $u['kadi']))); // adresler küçük harf (kullanıcı adı ASCII)
}

/* ---------- Kategoriler ---------- */

/** Bölümler ve altındaki forumlar: [['bolum' => ..., 'forumlar' => [...]], …] */
function kategori_agaci(): array
{
    static $agac = null;
    if ($agac !== null) {
        return $agac;
    }
    $hepsi = hepsi('SELECT * FROM kategoriler ORDER BY sira, id');
    $agac = [];
    foreach ($hepsi as $k) {
        if ($k['ust_id'] === null) {
            $agac[$k['id']] = ['bolum' => $k, 'forumlar' => []];
        }
    }
    foreach ($hepsi as $k) {
        if ($k['ust_id'] !== null && isset($agac[$k['ust_id']])) {
            $agac[$k['ust_id']]['forumlar'][] = $k;
        }
    }
    return array_values($agac);
}

/**
 * Forum listesi için her forumun son mesajı: forumdaki en son hareketli konu ve o konuya son yazan üye
 * (son yanıtı yazan; yanıt yoksa konuyu açan). kategoriler.son_gonderi_id önbelleğine güvenmez, doğrudan hesaplar.
 * Dönüş: forum (kategori) id => satır.
 */
function forum_son_mesajlar(array $agac): array
{
    $idler = [];
    foreach ($agac as $b) {
        foreach ($b['forumlar'] as $f) {
            $idler[] = (int) $f['id'];
        }
    }
    if (!$idler) {
        return [];
    }
    $l = [];
    foreach (hepsi('SELECT k.id AS forum_id, g.id, g.slug, g.tur, g.baslik, g.son_etkinlik, g.yanit_sayisi,
            COALESCE(yu.id, u.id) AS kullanici_id, COALESCE(yu.kadi, u.kadi) AS kadi, COALESCE(yu.ad, u.ad) AS ad, COALESCE(yu.avatar, u.avatar) AS avatar
        FROM kategoriler k
        JOIN gonderiler g ON g.id = (SELECT g2.id FROM gonderiler g2 WHERE g2.kategori_id = k.id AND g2.durum = \'yayinda\' ORDER BY g2.son_etkinlik DESC, g2.id DESC LIMIT 1)
        JOIN kullanicilar u ON u.id = g.kullanici_id
        LEFT JOIN yanitlar y ON y.id = g.son_yanit_id AND y.durum = \'yayinda\'
        LEFT JOIN kullanicilar yu ON yu.id = y.kullanici_id
        WHERE k.id IN (' . yer_tutucu($idler) . ')', $idler) as $s) {
        $l[(int) $s['forum_id']] = $s;
    }
    return $l;
}

/** Gönderi açılabilen forumlar (alt kategoriler) — kullanıcı rolüne göre */
function secilebilir_forumlar(?array $u): array
{
    $l = [];
    foreach (kategori_agaci() as $b) {
        foreach ($b['forumlar'] as $f) {
            if (!$f['yalniz_ekip'] || yetki_var($u, 'ekip_forumu')) {
                $l[] = $f + ['bolum_ad' => $b['bolum']['ad']];
            }
        }
    }
    return $l;
}

function kategori_slug(string $slug): ?array
{
    return tek('SELECT * FROM kategoriler WHERE slug = ?', [$slug]);
}

function kategori_url(array $k): string
{
    return url('/forum/' . $k['slug']);
}

function kategori_sayaclarini_yenile(int $kategoriId): void
{
    sorgu("UPDATE kategoriler k SET
        gonderi_sayisi = (SELECT COUNT(*) FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda'),
        yanit_sayisi = (SELECT COALESCE(SUM(yanit_sayisi), 0) FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda'),
        son_gonderi_id = (SELECT id FROM gonderiler WHERE kategori_id = k.id AND durum = 'yayinda' ORDER BY son_etkinlik DESC LIMIT 1)
        WHERE k.id = ?", [$kategoriId]);
}

/* ---------- Gönderiler ---------- */

function gonderi_url(array $g, string $ek = ''): string
{
    return url('/' . ($g['tur'] === 'makale' ? 'blog' : 'konu') . '/' . $g['slug'] . '-' . $g['id'] . $ek);
}

const GONDERI_SEC = "g.*, u.kadi, u.ad AS yazar_ad, u.avatar AS yazar_avatar, u.rol AS yazar_rol, u.unvan AS yazar_unvan, u.itibar AS yazar_itibar, u.son_gorulme AS yazar_son_gorulme, u.olusturma AS yazar_olusturma, u.gonderi_sayisi + u.yanit_sayisi AS yazar_katki,
    k.ad AS kategori_ad, k.slug AS kategori_slug, k.ikon AS kategori_ikon, k.renk AS kategori_renk";
const GONDERI_KATIL = 'FROM gonderiler g JOIN kullanicilar u ON u.id = g.kullanici_id JOIN kategoriler k ON k.id = g.kategori_id';

/**
 * Gönderi listesi. Seçenekler: tur, kategori (id), kategoriler (id dizisi), kullanici, etiket (id), sirala
 * (etkinlik | yeni | populer | yanitsiz | cozulmus | begeni), one_cikan, haric (id), limit, sayfa, sabitler_once.
 */
function gonderiler(array $o = []): array
{
    [$kosul, $p] = gonderi_kosullari($o);
    $siralama = match ($o['sirala'] ?? 'etkinlik') {
        'yeni' => 'g.olusturma DESC',
        'populer' => '(g.yanit_sayisi * 3 + g.begeni_sayisi * 2 + g.goruntulenme / 50) DESC, g.son_etkinlik DESC',
        'begeni' => 'g.begeni_sayisi DESC, g.olusturma DESC',
        default => 'g.son_etkinlik DESC',
    };
    if (!empty($o['sabitler_once'])) {
        $siralama = 'g.sabit DESC, ' . $siralama;
    }
    $limit = max(1, min(100, (int) ($o['limit'] ?? 20)));
    $atla = (max(1, (int) ($o['sayfa'] ?? 1)) - 1) * $limit;
    $liste = hepsi('SELECT ' . GONDERI_SEC . ' ' . GONDERI_KATIL . ' WHERE ' . implode(' AND ', $kosul) . " ORDER BY $siralama LIMIT $limit OFFSET $atla", $p);
    return gonderi_ekleri($liste);
}

function gonderi_sayisi(array $o = []): int
{
    [$kosul, $p] = gonderi_kosullari($o);
    return (int) deger('SELECT COUNT(*) ' . GONDERI_KATIL . ' WHERE ' . implode(' AND ', $kosul), $p);
}

function gonderi_kosullari(array $o): array
{
    $kosul = ["g.durum = 'yayinda'"];
    $p = [];
    if (!empty($o['tur'])) {
        $kosul[] = 'g.tur = ?';
        $p[] = $o['tur'];
    }
    if (!empty($o['kategori'])) {
        $kosul[] = 'g.kategori_id = ?';
        $p[] = (int) $o['kategori'];
    }
    if (!empty($o['kategoriler'])) {
        $kosul[] = 'g.kategori_id IN (' . yer_tutucu($o['kategoriler']) . ')';
        array_push($p, ...array_map('intval', $o['kategoriler']));
    }
    if (!empty($o['kullanici'])) {
        $kosul[] = 'g.kullanici_id = ?';
        $p[] = (int) $o['kullanici'];
    }
    if (!empty($o['etiket'])) {
        $kosul[] = 'g.id IN (SELECT gonderi_id FROM gonderi_etiket WHERE etiket_id = ?)';
        $p[] = (int) $o['etiket'];
    }
    if (!empty($o['one_cikan'])) {
        $kosul[] = 'g.one_cikan = 1';
    }
    if (!empty($o['haric'])) {
        $kosul[] = 'g.id <> ?';
        $p[] = (int) $o['haric'];
    }
    if (!empty($o['gun'])) {
        $kosul[] = 'g.olusturma >= DATE_SUB(NOW(), INTERVAL ? DAY)';
        $p[] = (int) $o['gun'];
    }
    match ($o['sirala'] ?? '') {
        'yanitsiz' => $kosul[] = "g.yanit_sayisi = 0 AND g.tur = 'tartisma' AND g.kilitli = 0",
        'cozulmus' => $kosul[] = 'g.cozum_yanit_id IS NOT NULL',
        default => null,
    };
    if (!empty($o['arama'])) {
        $kosul[] = '(MATCH(g.baslik, g.icerik) AGAINST (? IN BOOLEAN MODE) OR g.baslik LIKE ?)';
        $p[] = arama_ifadesi((string) $o['arama']);
        $p[] = '%' . addcslashes((string) $o['arama'], '%_\\') . '%';
    }
    return [$kosul, $p];
}

/** FULLTEXT boolean ifadesi: her kelime zorunlu ve önek eşleşmeli */
function arama_ifadesi(string $q): string
{
    $kelimeler = preg_split('/[^\pL\pN]+/u', $q, -1, PREG_SPLIT_NO_EMPTY);
    return implode(' ', array_map(fn($k) => '+' . $k . '*', array_slice($kelimeler, 0, 8)));
}

/** Listeye etiketleri ve son yanıtlayan bilgisini toplu ekler */
function gonderi_ekleri(array $liste): array
{
    if (!$liste) {
        return [];
    }
    $idler = array_column($liste, 'id');
    $etiketler = [];
    foreach (hepsi('SELECT ge.gonderi_id, e.ad, e.slug FROM gonderi_etiket ge JOIN etiketler e ON e.id = ge.etiket_id WHERE ge.gonderi_id IN (' . yer_tutucu($idler) . ') ORDER BY e.ad', $idler) as $e) {
        $etiketler[$e['gonderi_id']][] = $e;
    }
    $sonIdler = array_values(array_filter(array_column($liste, 'son_yanit_id')));
    $sonlar = [];
    if ($sonIdler) {
        foreach (hepsi('SELECT y.id, y.olusturma, u.id AS kullanici_id, u.kadi, u.ad, u.avatar FROM yanitlar y JOIN kullanicilar u ON u.id = y.kullanici_id WHERE y.id IN (' . yer_tutucu($sonIdler) . ')', $sonIdler) as $s) {
            $sonlar[$s['id']] = $s;
        }
    }
    // Katılımcılar (en çok 4 avatar)
    $katilim = [];
    foreach (hepsi('SELECT x.gonderi_id, u.id, u.kadi, u.ad, u.avatar FROM (SELECT gonderi_id, kullanici_id, MAX(id) AS son FROM yanitlar WHERE gonderi_id IN (' . yer_tutucu($idler) . ") AND durum = 'yayinda' GROUP BY gonderi_id, kullanici_id) x JOIN kullanicilar u ON u.id = x.kullanici_id ORDER BY x.son DESC", $idler) as $k) {
        if (count($katilim[$k['gonderi_id']] ?? []) < 4) {
            $katilim[$k['gonderi_id']][] = $k;
        }
    }
    foreach ($liste as &$g) {
        $g['etiketler'] = etiket_acik() ? ($etiketler[$g['id']] ?? []) : [];
        $g['son_yanit'] = $sonlar[$g['son_yanit_id'] ?? 0] ?? null;
        $g['katilimcilar'] = $katilim[$g['id']] ?? [];
        $g['url'] = gonderi_url($g);
        $g['yazar'] = ['id' => $g['kullanici_id'], 'kadi' => $g['kadi'], 'ad' => $g['yazar_ad'], 'avatar' => $g['yazar_avatar'], 'rol' => $g['yazar_rol'], 'unvan' => $g['yazar_unvan'], 'itibar' => $g['yazar_itibar'], 'son_gorulme' => $g['yazar_son_gorulme'], 'uye_olusturma' => $g['yazar_olusturma'], 'katki' => $g['yazar_katki']];
    }
    return $liste;
}

function gonderi(int $id, bool $silinmisDahil = false): ?array
{
    $g = tek('SELECT ' . GONDERI_SEC . ' ' . GONDERI_KATIL . ' WHERE g.id = ?' . ($silinmisDahil ? '' : " AND g.durum <> 'silindi'"), [$id]);
    return $g ? gonderi_ekleri([$g])[0] : null;
}

function okuma_suresi(string $metin): int
{
    return max(1, (int) round(count(preg_split('/\s+/u', trim($metin), -1, PREG_SPLIT_NO_EMPTY)) / 200));
}

/**
 * Gönderi doğrulama (web formu ve API ortak). Hata dizisi döndürür; geçerli verileri $temiz'e yazar.
 * $veri: tur, kategori_id, baslik, icerik, etiketler (dizi ya da virgüllü dize), ozet, kapak
 */
function gonderi_dogrula(?array $u, array $veri, ?array &$temiz, ?array $mevcut = null): array
{
    $h = [];
    $tur = ($veri['tur'] ?? ($mevcut['tur'] ?? 'tartisma')) === 'makale' ? 'makale' : 'tartisma';
    if ($tur === 'makale' && !yetkili($u, 'makale_yaz') && !($mevcut && $mevcut['tur'] === 'makale')) {
        $h['tur'] = 'Blog yazısı yazma izniniz yok. Tartışma olarak açabilirsiniz.';
    } elseif ($tur === 'tartisma' && !$mevcut && !yetkili($u, 'tartisma_ac')) {
        $h['tur'] = 'Rolünüzün konu açma izni yok.';
    }
    $baslik = trim(preg_replace('/\s+/u', ' ', (string) ($veri['baslik'] ?? $mevcut['baslik'] ?? '')));
    if (mb_strlen($baslik) < 8 || mb_strlen($baslik) > 160) {
        $h['baslik'] = 'Başlık 8 ile 160 karakter arasında olmalı.';
    }
    $icerik = trim((string) ($veri['icerik'] ?? $mevcut['icerik'] ?? ''));
    if (mb_strlen($icerik) < 20) {
        $h['icerik'] = 'İçerik en az 20 karakter olmalı.';
    } elseif (mb_strlen($icerik) > 60000) {
        $h['icerik'] = 'İçerik en fazla 60.000 karakter olabilir.';
    }
    $kategoriId = (int) ($veri['kategori_id'] ?? $mevcut['kategori_id'] ?? 0);
    $izinli = array_column(secilebilir_forumlar($u), 'id');
    if (!in_array($kategoriId, array_map('intval', $izinli), true)) {
        $h['kategori_id'] = 'Geçerli bir forum seçin.';
    }
    $etiketler = etiket_acik() ? ($veri['etiketler'] ?? null) : null; // kapalıyken mevcut etiketlere dokunulmaz
    if (is_string($etiketler)) {
        $etiketler = explode(',', $etiketler);
    }
    $etiketler = is_array($etiketler) ? array_slice(array_values(array_unique(array_filter(array_map(fn($e) => trim(mb_substr(preg_replace('/[^\pL\pN\s.+#-]/u', '', (string) $e), 0, 30)), $etiketler)))), 0, 5) : null;
    $ozet = trim((string) ($veri['ozet'] ?? $mevcut['ozet'] ?? ''));
    $kapak = trim((string) ($veri['kapak'] ?? $mevcut['kapak'] ?? ''));
    if ($kapak !== '' && !preg_match('~^/yuklemeler/medya/[\w./-]+\.(webp|jpe?g|png)$~', $kapak)) {
        $h['kapak'] = 'Kapak görseli yalnızca bu sitede yüklenmiş bir görsel olabilir.';
    }
    $temiz = ['tur' => $tur, 'baslik' => $baslik, 'icerik' => $icerik, 'kategori_id' => $kategoriId, 'etiketler' => $etiketler, 'ozet' => mb_substr($ozet, 0, 300), 'kapak' => $kapak];
    return $h;
}

function gonderi_olustur(array $u, array $t, string $durum = 'yayinda'): int
{
    $id = islem(function () use ($u, $t, $durum) {
        $id = ekle('gonderiler', [
            'tur' => $t['tur'], 'kategori_id' => $t['kategori_id'], 'kullanici_id' => $u['id'],
            'baslik' => $t['baslik'], 'slug' => slug($t['baslik']), 'ozet' => $t['ozet'] !== '' ? $t['ozet'] : kisalt(strip_tags(markdown($t['icerik'])), 220),
            'icerik' => $t['icerik'], 'icerik_html' => markdown($t['icerik']), 'kapak' => $t['kapak'], 'durum' => $durum,
            'okuma_dk' => okuma_suresi($t['icerik']),
        ]);
        etiketleri_ayarla($id, $t['etiketler'] ?? []);
        sorgu('INSERT IGNORE INTO takipler (kullanici_id, gonderi_id) VALUES (?, ?)', [$u['id'], $id]);
        if ($durum === 'yayinda') {
            sorgu('UPDATE kullanicilar SET gonderi_sayisi = gonderi_sayisi + 1, itibar = itibar + ? WHERE id = ?', [ITIBAR['gonderi'], $u['id']]);
        }
        return $id;
    });
    kategori_sayaclarini_yenile((int) $t['kategori_id']);
    if ($durum === 'yayinda') {
        bahsetme_bildirimleri($u, $t['icerik'], $id, null);
        telegram_yeni_gonderi($id);
    }
    return $id;
}

function gonderi_guncelle(array $u, array $g, array $t): void
{
    islem(function () use ($u, $g, $t) {
        guncelle('gonderiler', (int) $g['id'], [
            'tur' => $t['tur'], 'kategori_id' => $t['kategori_id'], 'baslik' => $t['baslik'], 'slug' => slug($t['baslik']),
            'ozet' => $t['ozet'] !== '' ? $t['ozet'] : kisalt(strip_tags(markdown($t['icerik'])), 220),
            'icerik' => $t['icerik'], 'icerik_html' => markdown($t['icerik']), 'kapak' => $t['kapak'],
            'okuma_dk' => okuma_suresi($t['icerik']), 'guncelleme' => date('Y-m-d H:i:s'),
        ]);
        if ($t['etiketler'] !== null) {
            etiketleri_ayarla((int) $g['id'], $t['etiketler']);
        }
    });
    kategori_sayaclarini_yenile((int) $t['kategori_id']);
    if ((int) $t['kategori_id'] !== (int) $g['kategori_id']) {
        kategori_sayaclarini_yenile((int) $g['kategori_id']);
    }
}

function gonderi_sil(array $g): void
{
    sorgu("UPDATE gonderiler SET durum = 'silindi' WHERE id = ?", [$g['id']]);
    sorgu('UPDATE kullanicilar SET gonderi_sayisi = GREATEST(gonderi_sayisi - 1, 0) WHERE id = ?', [$g['kullanici_id']]);
    sorgu('UPDATE etiketler e SET kullanim = (SELECT COUNT(*) FROM gonderi_etiket ge JOIN gonderiler g ON g.id = ge.gonderi_id WHERE ge.etiket_id = e.id AND g.durum = \'yayinda\')');
    kategori_sayaclarini_yenile((int) $g['kategori_id']);
}

/** Görüntülenme: aynı oturumda bir gönderi bir kez sayılır */
function goruntulenme_say(int $id): void
{
    if (onbellek_modu()) {
        $GLOBALS['GORUNTULE_ID'] = $id; // önbelleğe girecek sayfa: sayım tarayıcıdan POST /goruntule/{id} ile
        return;
    }
    if (empty($_SESSION['goruldu'][$id])) {
        $_SESSION['goruldu'][$id] = 1;
        sorgu('UPDATE gonderiler SET goruntulenme = goruntulenme + 1 WHERE id = ?', [$id]);
    }
}

/* ---------- Etiketler ---------- */

function etiketleri_ayarla(int $gonderiId, array $adlar): void
{
    $eski = array_column(hepsi('SELECT etiket_id FROM gonderi_etiket WHERE gonderi_id = ?', [$gonderiId]), 'etiket_id');
    sorgu('DELETE FROM gonderi_etiket WHERE gonderi_id = ?', [$gonderiId]);
    $yeni = [];
    foreach ($adlar as $ad) {
        $s = slug($ad, 40);
        $e = tek('SELECT id FROM etiketler WHERE slug = ?', [$s]);
        $eid = $e ? (int) $e['id'] : ekle('etiketler', ['ad' => tr_kucuk($ad), 'slug' => $s]);
        sorgu('INSERT IGNORE INTO gonderi_etiket (gonderi_id, etiket_id) VALUES (?, ?)', [$gonderiId, $eid]);
        $yeni[] = $eid;
    }
    $degisen = array_unique(array_merge($eski, $yeni));
    if ($degisen) {
        sorgu("UPDATE etiketler e SET kullanim = (SELECT COUNT(*) FROM gonderi_etiket ge JOIN gonderiler g ON g.id = ge.gonderi_id WHERE ge.etiket_id = e.id AND g.durum = 'yayinda') WHERE e.id IN (" . yer_tutucu($degisen) . ')', array_values($degisen));
    }
}

function populer_etiketler(int $limit = 20): array
{
    if (!etiket_acik()) {
        return [];
    }
    return hepsi('SELECT * FROM etiketler WHERE kullanim > 0 ORDER BY kullanim DESC, ad LIMIT ' . (int) $limit);
}

/* ---------- Yanıtlar ---------- */

function yanitlar(int $gonderiId, int $sayfa = 1, int $limit = 20): array
{
    $atla = ($sayfa - 1) * $limit;
    return hepsi("SELECT y.*, u.kadi, u.ad, u.avatar, u.rol, u.unvan, u.itibar, u.gonderi_sayisi + u.yanit_sayisi AS katki, u.olusturma AS uye_olusturma, u.son_gorulme
        FROM yanitlar y JOIN kullanicilar u ON u.id = y.kullanici_id
        WHERE y.gonderi_id = ? AND y.durum = 'yayinda' ORDER BY y.id LIMIT $limit OFFSET $atla", [$gonderiId]);
}

function yanit(int $id): ?array
{
    return tek("SELECT y.*, u.kadi, u.ad, u.avatar, u.rol FROM yanitlar y JOIN kullanicilar u ON u.id = y.kullanici_id WHERE y.id = ? AND y.durum = 'yayinda'", [$id]);
}

function yanit_dogrula(string $icerik): ?string
{
    $icerik = trim($icerik);
    if (mb_strlen($icerik) < 2) {
        return 'Yanıt boş olamaz.';
    }
    if (mb_strlen($icerik) > 30000) {
        return 'Yanıt en fazla 30.000 karakter olabilir.';
    }
    return null;
}

function yanit_olustur(array $u, array $g, string $icerik): int
{
    $icerik = trim($icerik);
    $id = islem(function () use ($u, $g, $icerik) {
        $id = ekle('yanitlar', ['gonderi_id' => $g['id'], 'kullanici_id' => $u['id'], 'icerik' => $icerik, 'icerik_html' => markdown($icerik)]);
        sorgu('UPDATE gonderiler SET yanit_sayisi = yanit_sayisi + 1, son_yanit_id = ?, son_etkinlik = NOW() WHERE id = ?', [$id, $g['id']]);
        sorgu('UPDATE kullanicilar SET yanit_sayisi = yanit_sayisi + 1 WHERE id = ?', [$u['id']]);
        sorgu('INSERT IGNORE INTO takipler (kullanici_id, gonderi_id) VALUES (?, ?)', [$u['id'], $g['id']]);
        return $id;
    });
    kategori_sayaclarini_yenile((int) $g['kategori_id']);
    // Takipçilere bildirim (yanıtlayan hariç)
    foreach (hepsi('SELECT kullanici_id FROM takipler WHERE gonderi_id = ? AND kullanici_id <> ?', [$g['id'], $u['id']]) as $t) {
        bildirim_ekle((int) $t['kullanici_id'], 'yanit', (int) $u['id'], (int) $g['id'], $id, $g['baslik']);
    }
    bahsetme_bildirimleri($u, $icerik, (int) $g['id'], $id);
    return $id;
}

function yanit_guncelle(array $u, array $y, string $icerik): void
{
    guncelle('yanitlar', (int) $y['id'], ['icerik' => trim($icerik), 'icerik_html' => markdown(trim($icerik)), 'guncelleme' => date('Y-m-d H:i:s'), 'duzenleyen_id' => $u['id']]);
}

function yanit_sil(array $y): void
{
    sorgu("UPDATE yanitlar SET durum = 'silindi' WHERE id = ?", [$y['id']]);
    $g = tek('SELECT * FROM gonderiler WHERE id = ?', [$y['gonderi_id']]);
    sorgu("UPDATE gonderiler SET yanit_sayisi = (SELECT COUNT(*) FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda'),
        son_yanit_id = (SELECT MAX(id) FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda'),
        cozum_yanit_id = IF(cozum_yanit_id = ?, NULL, cozum_yanit_id) WHERE id = ?", [$y['gonderi_id'], $y['gonderi_id'], $y['id'], $y['gonderi_id']]);
    sorgu('UPDATE kullanicilar SET yanit_sayisi = GREATEST(yanit_sayisi - 1, 0) WHERE id = ?', [$y['kullanici_id']]);
    if ($g) {
        kategori_sayaclarini_yenile((int) $g['kategori_id']);
    }
}

/** Yanıtın konudaki sayfa numarası (bağlantılar için) */
function yanit_sayfasi(int $gonderiId, int $yanitId, int $limit = 20): int
{
    $sira = (int) deger("SELECT COUNT(*) FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda' AND id <= ?", [$gonderiId, $yanitId]);
    return max(1, (int) ceil($sira / $limit));
}

function cozum_isaretle(array $g, ?array $y): void
{
    $eski = $g['cozum_yanit_id'] ? tek('SELECT kullanici_id FROM yanitlar WHERE id = ?', [$g['cozum_yanit_id']]) : null;
    if ($eski) {
        sorgu('UPDATE kullanicilar SET cozum_sayisi = GREATEST(cozum_sayisi - 1, 0), itibar = itibar - ? WHERE id = ?', [ITIBAR['cozum'], $eski['kullanici_id']]);
    }
    sorgu('UPDATE gonderiler SET cozum_yanit_id = ? WHERE id = ?', [$y['id'] ?? null, $g['id']]);
    if ($y) {
        sorgu('UPDATE kullanicilar SET cozum_sayisi = cozum_sayisi + 1, itibar = itibar + ? WHERE id = ?', [ITIBAR['cozum'], $y['kullanici_id']]);
        if ((int) $y['kullanici_id'] !== (int) $g['kullanici_id']) {
            bildirim_ekle((int) $y['kullanici_id'], 'cozum', (int) $g['kullanici_id'], (int) $g['id'], (int) $y['id'], $g['baslik']);
        }
    }
}

/* ---------- Beğeni ve takip ---------- */

/** Beğeniyi açar / kapatır; [beğenildi mi, yeni sayı] döndürür */
function begeni_degistir(array $u, string $tur, int $id): array
{
    $tablo = $tur === 'yanit' ? 'yanitlar' : 'gonderiler';
    $hedef = tek("SELECT id, kullanici_id, " . ($tur === 'yanit' ? 'gonderi_id' : 'id AS gonderi_id, baslik') . " FROM $tablo WHERE id = ? AND durum = 'yayinda'", [$id]);
    if (!$hedef) {
        return [false, 0];
    }
    $var = deger('SELECT 1 FROM begeniler WHERE kullanici_id = ? AND hedef_tur = ? AND hedef_id = ?', [$u['id'], $tur, $id]);
    if ($var) {
        sorgu('DELETE FROM begeniler WHERE kullanici_id = ? AND hedef_tur = ? AND hedef_id = ?', [$u['id'], $tur, $id]);
        sorgu("UPDATE $tablo SET begeni_sayisi = GREATEST(begeni_sayisi - 1, 0) WHERE id = ?", [$id]);
        if ((int) $hedef['kullanici_id'] !== (int) $u['id']) {
            sorgu('UPDATE kullanicilar SET itibar = itibar - ? WHERE id = ?', [ITIBAR['begeni'], $hedef['kullanici_id']]);
        }
    } else {
        sorgu('INSERT INTO begeniler (kullanici_id, hedef_tur, hedef_id) VALUES (?, ?, ?)', [$u['id'], $tur, $id]);
        sorgu("UPDATE $tablo SET begeni_sayisi = begeni_sayisi + 1 WHERE id = ?", [$id]);
        if ((int) $hedef['kullanici_id'] !== (int) $u['id']) {
            sorgu('UPDATE kullanicilar SET itibar = itibar + ? WHERE id = ?', [ITIBAR['begeni'], $hedef['kullanici_id']]);
            $baslik = (string) ($hedef['baslik'] ?? deger('SELECT baslik FROM gonderiler WHERE id = ?', [$hedef['gonderi_id']]));
            bildirim_ekle((int) $hedef['kullanici_id'], 'begeni', (int) $u['id'], (int) $hedef['gonderi_id'], $tur === 'yanit' ? $id : null, $baslik);
        }
    }
    return [!$var, (int) deger("SELECT begeni_sayisi FROM $tablo WHERE id = ?", [$id])];
}

/** Kullanıcının beğendiği hedefler: ['gonderi' => [id => true], 'yanit' => [...]] */
function begenilenler(?array $u, string $tur, array $idler): array
{
    if (!$u || !$idler) {
        return [];
    }
    $l = hepsi('SELECT hedef_id FROM begeniler WHERE kullanici_id = ? AND hedef_tur = ? AND hedef_id IN (' . yer_tutucu($idler) . ')', [$u['id'], $tur, ...$idler]);
    return array_fill_keys(array_column($l, 'hedef_id'), true);
}

/* ---------- Bildirimler ---------- */

function bildirim_ekle(int $kime, string $tur, ?int $aktor, ?int $gonderiId, ?int $yanitId, string $metin = ''): void
{
    // Aynı olay için okunmamış bildirim varsa çoğaltma
    if (deger('SELECT 1 FROM bildirimler WHERE kullanici_id = ? AND tur = ? AND aktor_id <=> ? AND gonderi_id <=> ? AND yanit_id <=> ? AND okundu = 0', [$kime, $tur, $aktor, $gonderiId, $yanitId])) {
        return;
    }
    ekle('bildirimler', ['kullanici_id' => $kime, 'tur' => $tur, 'aktor_id' => $aktor, 'gonderi_id' => $gonderiId, 'yanit_id' => $yanitId, 'metin' => mb_substr($metin, 0, 255)]);
}

function bahsetme_bildirimleri(array $u, string $icerik, int $gonderiId, ?int $yanitId): void
{
    $adlar = array_slice(md_bahsetmeler($icerik), 0, 10);
    if (!$adlar) {
        return;
    }
    $baslik = (string) deger('SELECT baslik FROM gonderiler WHERE id = ?', [$gonderiId]);
    foreach (hepsi("SELECT id FROM kullanicilar WHERE kadi IN (" . yer_tutucu($adlar) . ") AND durum = 'aktif' AND id <> ?", [...$adlar, $u['id']]) as $k) {
        bildirim_ekle((int) $k['id'], 'bahsetme', (int) $u['id'], $gonderiId, $yanitId, $baslik);
    }
}

function okunmamis_bildirim(int $kullaniciId): int
{
    return (int) deger('SELECT COUNT(*) FROM bildirimler WHERE kullanici_id = ? AND okundu = 0', [$kullaniciId]);
}

function bildirimler(int $kullaniciId, int $limit = 30, int $sayfa = 1): array
{
    $atla = ($sayfa - 1) * $limit;
    return hepsi("SELECT b.*, a.kadi AS aktor_kadi, a.ad AS aktor_ad, a.avatar AS aktor_avatar, g.slug, g.tur AS gonderi_tur
        FROM bildirimler b LEFT JOIN kullanicilar a ON a.id = b.aktor_id LEFT JOIN gonderiler g ON g.id = b.gonderi_id
        WHERE b.kullanici_id = ? ORDER BY b.id DESC LIMIT $limit OFFSET $atla", [$kullaniciId]);
}

function bildirim_metni(array $b): string
{
    $aktor = '<b>' . h($b['aktor_ad'] ?: $b['aktor_kadi'] ?: 'Biri') . '</b>';
    $konu = '<b>' . h($b['metin']) . '</b>';
    return match ($b['tur']) {
        'yanit' => "$aktor $konu konusuna yanıt yazdı",
        'bahsetme' => "$aktor $konu içinde sizden bahsetti",
        'begeni' => "$aktor $konu içindeki gönderinizi beğendi",
        'cozum' => "$aktor $konu konusunda yanıtınızı çözüm olarak işaretledi",
        default => h($b['metin']),
    };
}

function bildirim_url(array $b): string
{
    if (!$b['gonderi_id'] || !$b['slug']) {
        return url('/bildirimler');
    }
    $g = ['id' => $b['gonderi_id'], 'slug' => $b['slug'], 'tur' => $b['gonderi_tur']];
    if ($b['yanit_id']) {
        $s = yanit_sayfasi((int) $b['gonderi_id'], (int) $b['yanit_id']);
        return gonderi_url($g) . ($s > 1 ? '?sayfa=' . $s : '') . '#yanit-' . $b['yanit_id'];
    }
    return gonderi_url($g);
}

/* ---------- Anasayfa ve kenar çubuğu verileri ---------- */

function istatistikler(): array
{
    static $s = null;
    return $s ??= tek("SELECT
        (SELECT COUNT(*) FROM kullanicilar WHERE durum = 'aktif') AS uye,
        (SELECT COUNT(*) FROM kullanicilar WHERE durum = 'aktif' AND olusturma >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS uye_hafta,
        (SELECT COUNT(*) FROM gonderiler WHERE durum = 'yayinda') AS gonderi,
        (SELECT COUNT(*) FROM gonderiler WHERE durum = 'yayinda' AND olusturma >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS gonderi_hafta,
        (SELECT COUNT(*) FROM yanitlar WHERE durum = 'yayinda') AS yanit,
        (SELECT COUNT(*) FROM yanitlar WHERE durum = 'yayinda' AND olusturma >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS yanit_hafta,
        (SELECT COUNT(*) FROM gonderiler WHERE durum = 'yayinda' AND tur = 'tartisma') AS tartisma,
        (SELECT COUNT(*) FROM gonderiler WHERE durum = 'yayinda' AND tur = 'tartisma' AND cozum_yanit_id IS NOT NULL) AS cozulen") ?? [];
}

function onur_listesi(int $limit = 3, int $gun = 30): array
{
    return hepsi("SELECT u.*, (SELECT COUNT(*) FROM yanitlar y WHERE y.kullanici_id = u.id AND y.durum = 'yayinda' AND y.olusturma >= DATE_SUB(NOW(), INTERVAL ? DAY)) AS donem_yanit
        FROM kullanicilar u WHERE u.durum = 'aktif' ORDER BY u.itibar DESC, u.id LIMIT " . (int) $limit, [$gun]);
}

function son_cozulenler(int $limit = 4): array
{
    return hepsi("SELECT g.id, g.slug, g.tur, g.baslik, g.yanit_sayisi, g.son_etkinlik, u.id AS kullanici_id, u.kadi, u.ad, u.avatar
        FROM gonderiler g JOIN yanitlar y ON y.id = g.cozum_yanit_id JOIN kullanicilar u ON u.id = y.kullanici_id
        WHERE g.durum = 'yayinda' ORDER BY y.olusturma DESC LIMIT " . (int) $limit);
}

/* ---------- Yönetim: işlem kaydı, geri alma, kalıcı silme, üye durumu ---------- */

function yonetim_kaydet(?array $u, string $eylem, string $hedefTur, ?int $hedefId, string $ayrinti = ''): void
{
    ekle('yonetim_kayitlari', ['kullanici_id' => $u['id'] ?? null, 'eylem' => $eylem, 'hedef_tur' => $hedefTur, 'hedef_id' => $hedefId, 'ayrinti' => mb_substr($ayrinti, 0, 255), 'ip' => istek_ip()]);
}

/** Etiket kullanım sayılarını yalnızca yayındaki gönderilere göre yeniden hesaplar */
function etiket_sayaclarini_yenile(): void
{
    sorgu("UPDATE etiketler e SET kullanim = (SELECT COUNT(*) FROM gonderi_etiket ge JOIN gonderiler g ON g.id = ge.gonderi_id WHERE ge.etiket_id = e.id AND g.durum = 'yayinda')");
}

function kullanici_sayaclarini_yenile(int $kullaniciId): void
{
    sorgu("UPDATE kullanicilar u SET
        gonderi_sayisi = (SELECT COUNT(*) FROM gonderiler g WHERE g.kullanici_id = u.id AND g.durum = 'yayinda'),
        yanit_sayisi = (SELECT COUNT(*) FROM yanitlar y WHERE y.kullanici_id = u.id AND y.durum = 'yayinda')
        WHERE u.id = ?", [$kullaniciId]);
}

function gonderi_geri_al(array $g): void
{
    sorgu("UPDATE gonderiler SET durum = 'yayinda' WHERE id = ?", [$g['id']]);
    kullanici_sayaclarini_yenile((int) $g['kullanici_id']);
    etiket_sayaclarini_yenile();
    kategori_sayaclarini_yenile((int) $g['kategori_id']);
}

/** Gönderiyi ve bağlı her şeyi (yanıtlar, etiket bağları, takipler, beğeniler, bildirimler) kalıcı olarak siler */
function gonderi_kalici_sil(array $g): void
{
    $yanitIdleri = array_column(hepsi('SELECT id FROM yanitlar WHERE gonderi_id = ?', [$g['id']]), 'id');
    $yazarlar = array_unique(array_merge([(int) $g['kullanici_id']], array_map('intval', array_column(hepsi('SELECT DISTINCT kullanici_id FROM yanitlar WHERE gonderi_id = ?', [$g['id']]), 'kullanici_id'))));
    islem(function () use ($g, $yanitIdleri) {
        if ($yanitIdleri) {
            sorgu("DELETE FROM begeniler WHERE hedef_tur = 'yanit' AND hedef_id IN (" . yer_tutucu($yanitIdleri) . ')', $yanitIdleri);
        }
        sorgu("DELETE FROM begeniler WHERE hedef_tur = 'gonderi' AND hedef_id = ?", [$g['id']]);
        sorgu('DELETE FROM bildirimler WHERE gonderi_id = ?', [$g['id']]);
        sorgu('UPDATE kategoriler SET son_gonderi_id = NULL WHERE son_gonderi_id = ?', [$g['id']]);
        sorgu('DELETE FROM gonderiler WHERE id = ?', [$g['id']]); // yanıtlar, etiket bağları ve takipler ON DELETE CASCADE ile gider
    });
    foreach ($yazarlar as $k) {
        kullanici_sayaclarini_yenile($k);
    }
    etiket_sayaclarini_yenile();
    kategori_sayaclarini_yenile((int) $g['kategori_id']);
}

function yanit_geri_al(array $y): void
{
    sorgu("UPDATE yanitlar SET durum = 'yayinda' WHERE id = ?", [$y['id']]);
    sorgu("UPDATE gonderiler SET yanit_sayisi = (SELECT COUNT(*) FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda'),
        son_yanit_id = (SELECT MAX(id) FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda') WHERE id = ?", [$y['gonderi_id'], $y['gonderi_id'], $y['gonderi_id']]);
    kullanici_sayaclarini_yenile((int) $y['kullanici_id']);
    kategori_sayaclarini_yenile((int) deger('SELECT kategori_id FROM gonderiler WHERE id = ?', [$y['gonderi_id']]));
}

/** Etkin yönetici sayısı (son yöneticinin yetkisi alınmasın / askıya alınmasın diye) */
function yonetici_sayisi(): int
{
    return (int) deger("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'yonetici' AND durum = 'aktif'");
}

/* ---------- Yönetim istatistikleri ---------- */

/**
 * Son $gun günün günlük sayıları: konular, mesajlar (yanıtlar), üye kayıtları, aktif üyeler.
 * Aktif üye = o gün siteyi açan (gunluk_aktif) ya da konu / yanıt yazan ya da beğeni yapan farklı üye sayısı.
 */
function gunluk_istatistik(int $gun): array
{
    $bas = date('Y-m-d', strtotime('-' . ($gun - 1) . ' days'));
    $gunler = [];
    for ($i = 0; $i < $gun; $i++) {
        $gunler[] = date('Y-m-d', strtotime($bas . ' +' . $i . ' days'));
    }
    $say = function (string $sql, array $p) use ($gunler): array {
        $satir = [];
        foreach (hepsi($sql, $p) as $r) {
            $satir[(string) $r['gun']] = (int) $r['adet'];
        }
        return array_map(fn($g) => $satir[$g] ?? 0, $gunler);
    };
    $basZaman = $bas . ' 00:00:00';
    $konular = $say("SELECT DATE(olusturma) AS gun, COUNT(*) AS adet FROM gonderiler WHERE durum = 'yayinda' AND olusturma >= ? GROUP BY DATE(olusturma)", [$basZaman]);
    $mesajlar = $say("SELECT DATE(olusturma) AS gun, COUNT(*) AS adet FROM yanitlar WHERE durum = 'yayinda' AND olusturma >= ? GROUP BY DATE(olusturma)", [$basZaman]);
    $kayitlar = $say('SELECT DATE(olusturma) AS gun, COUNT(*) AS adet FROM kullanicilar WHERE olusturma >= ? GROUP BY DATE(olusturma)', [$basZaman]);
    $etkinlik = "SELECT DATE(olusturma) AS gun, kullanici_id FROM yanitlar WHERE olusturma >= ?
        UNION SELECT DATE(olusturma), kullanici_id FROM gonderiler WHERE olusturma >= ?
        UNION SELECT DATE(olusturma), kullanici_id FROM begeniler WHERE olusturma >= ?";
    try {
        $aktif = $say("SELECT gun, COUNT(DISTINCT kullanici_id) AS adet FROM ($etkinlik UNION SELECT gun, kullanici_id FROM gunluk_aktif WHERE gun >= ?) t GROUP BY gun", [$basZaman, $basZaman, $basZaman, $bas]);
    } catch (PDOException) {
        $aktif = $say("SELECT gun, COUNT(DISTINCT kullanici_id) AS adet FROM ($etkinlik) t GROUP BY gun", [$basZaman, $basZaman, $basZaman]);
    }
    return ['gunler' => $gunler, 'konular' => $konular, 'mesajlar' => $mesajlar, 'kayitlar' => $kayitlar, 'aktif' => $aktif];
}

function bayt_okunur(int|float $b): string
{
    foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $b2) {
        if ($b < 1024 || $i === 4) {
            return number_format($b, $i ? 1 : 0, ',', '.') . ' ' . $b2;
        }
        $b /= 1024;
    }
    return (string) $b;
}

/** Sunucu ortam raporu: [[ad, değer, durum (iyi|uyari|kotu|null), ipucu]] */
function sunucu_raporu(): array
{
    $evet = fn(bool $v, bool $gerekli = false) => [$v ? 'Evet' : 'Hayır', $v ? 'iyi' : ($gerekli ? 'kotu' : 'uyari')];
    $ini = fn(string $a) => function_exists('ini_get') ? (string) ini_get($a) : '';
    $vtSurum = (string) (deger('SELECT VERSION()') ?? '');
    $curl = function_exists('curl_version') ? curl_version() : null;
    $gd = function_exists('gd_info') ? gd_info() : [];
    $opcache = function_exists('opcache_get_status') ? (@opcache_get_status(false) ?: []) : [];
    $yukleme = KOK . '/yuklemeler';
    // Hostingde kapatılmış olabilir (disable_functions): kapalıysa "Bilinmiyor"
    $bos = function_exists('disk_free_space') ? @disk_free_space(KOK) : false;
    $toplam = function_exists('disk_total_space') ? @disk_total_space(KOK) : false;
    $bellek = $ini('memory_limit');
    $bellekMb = $bellek === '-1' ? PHP_INT_MAX : (int) $bellek * (str_ends_with(strtoupper($bellek), 'G') ? 1024 : 1);
    $satirlar = [
        ['PHP sürümü', PHP_VERSION, version_compare(PHP_VERSION, '8.5.0', '>=') ? 'iyi' : 'uyari', 'Önerilen: 8.5 ve üzeri'],
        ['Veritabanı sürümü', $vtSurum . (stripos($vtSurum, 'mariadb') !== false ? '' : ' (MySQL)'), null, ''],
        ['Sunucu yazılımı', (string) ($_SERVER['SERVER_SOFTWARE'] ?? PHP_SAPI), null, ''],
        ['İşletim sistemi', function_exists('php_uname') ? php_uname('s') . ' ' . php_uname('r') : PHP_OS_FAMILY, null, ''],
        ['PHP çalışma biçimi', PHP_SAPI, null, ''],
        ['PHP memory_limit', $bellek, $bellekMb >= 128 ? 'iyi' : 'uyari', 'En az 128M önerilir'],
        ['PHP post_max_size', $ini('post_max_size'), null, ''],
        ['PHP upload_max_filesize', $ini('upload_max_filesize'), (int) $ini('upload_max_filesize') >= 5 || str_ends_with(strtoupper($ini('upload_max_filesize')), 'G') ? 'iyi' : 'uyari', 'Görseller 5 MB’a kadar kabul edilir'],
        ['PHP max_input_vars', $ini('max_input_vars'), null, ''],
        ['PHP max_execution_time', $ini('max_execution_time') . ' sn', null, ''],
        ['Saat dilimi', date_default_timezone_get() . ' · ' . date('d.m.Y H:i'), null, ''],
        ['cURL sürümü', $curl['version'] ?? 'Yok', $curl ? 'iyi' : 'uyari', ''],
        ['cURL SSL sürümü', $curl['ssl_version'] ?? '-', null, ''],
        ['OpenSSL sürümü', defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'Yok', defined('OPENSSL_VERSION_TEXT') ? 'iyi' : 'kotu', ''],
        ['PDO MySQL', ...$evet(extension_loaded('pdo_mysql'), true), ''],
        ['GD (görsel işleme)', ...$evet(extension_loaded('gd'), true), 'Yüklenen görseller GD ile işlenir'],
        ['WebP desteği', ...$evet(!empty($gd['WebP Support']) && function_exists('imagewebp'), true), 'Her yükleme WebP’ye çevrilir'],
        ['Imagick desteği', ...$evet(extension_loaded('imagick')), 'Gerekli değil'],
        ['EXIF desteği', ...$evet(function_exists('exif_read_data')), 'Telefon fotoğraflarının yönü için'],
        ['GZip (zlib) desteği', ...$evet(extension_loaded('zlib')), ''],
        ['mbstring desteği', ...$evet(extension_loaded('mbstring'), true), ''],
        ['intl desteği', ...$evet(extension_loaded('intl')), ''],
        ['gmp desteği', ...$evet(extension_loaded('gmp')), 'Gerekli değil'],
        ['sodium desteği', ...$evet(extension_loaded('sodium')), ''],
        ['fileinfo desteği', ...$evet(extension_loaded('fileinfo')), ''],
        ['ZipArchive desteği', ...$evet(class_exists('ZipArchive')), 'Gerekli değil'],
        ['OPcache', ...$evet(!empty($opcache['opcache_enabled'])), 'Açık olması sayfaları hızlandırır'],
        ['Yükleme klasörü yazılabilir', ...$evet(is_dir($yukleme) && is_writable($yukleme), true), '/yuklemeler'],
        ['Boş disk alanı', $bos !== false && $toplam ? bayt_okunur($bos) . ' / ' . bayt_okunur($toplam) : 'Bilinmiyor', $bos !== false && $bos < 1024 ** 3 ? 'uyari' : null, ''],
    ];
    return $satirlar;
}
