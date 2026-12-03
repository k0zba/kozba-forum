<?php
/** Üyeler: dizin (arama + sıralama) ve profil sayfası (gönderiler, yanıtlar, makaleler). */
declare(strict_types=1);

function liste(): void
{
    liste_eski_adres(['q', 'sirala', 'rol']);
    $q = mb_substr(liste_tercihi('q', ''), 0, 40);
    $sirala = liste_tercihi('sirala', 'itibar');
    $sirala = in_array($sirala, ['itibar', 'aktif', 'yeni', 'ad'], true) ? $sirala : 'itibar';
    $rol = liste_tercihi('rol', '');
    $siralama = match ($sirala) { 'yeni' => 'olusturma DESC', 'ad' => 'kadi', 'aktif' => 'son_gorulme DESC', default => 'itibar DESC, id' };
    $kosul = "durum = 'aktif'";
    $p = [];
    if ($q !== '') {
        $kosul .= ' AND (kadi LIKE ? OR ad LIKE ?)';
        $p = ['%' . addcslashes($q, '%_\\') . '%', '%' . addcslashes($q, '%_\\') . '%'];
    }
    if ($rol !== '' && array_key_exists($rol, roller())) {
        $kosul .= ' AND rol = ?';
        $p[] = $rol;
    }
    $sayfa = sayfa_no();
    $limit = 24;
    $toplam = (int) deger("SELECT COUNT(*) FROM kullanicilar WHERE $kosul", $p);
    $uyeler = hepsi("SELECT * FROM kullanicilar WHERE $kosul ORDER BY $siralama LIMIT $limit OFFSET " . (($sayfa - 1) * $limit), $p);
    sayfa('uyeler', ['baslik' => 'Üyeler', 'uyeler' => $uyeler, 'toplam' => $toplam, 'sayfa' => $sayfa, 'limit' => $limit, 'q' => $q, 'sirala' => $sirala, 'kanonik' => tam_url('/uyeler')]);
}

function profil(string $kadi): void
{
    $p = kullanici_kadi($kadi);
    if (!$p || $p['durum'] !== 'aktif') {
        bulunamadi('Bu üye bulunamadı.');
    }
    if (strtolower($p['kadi']) !== $kadi) { // /uye/EsraWebci -> /uye/esrawebci (tek kanonik adres)
        yonlendir(uye_url($p), 301);
    }
    liste_eski_adres(['sekme']);
    $sekme = liste_tercihi('sekme', 'konular');
    $sekme = in_array($sekme, ['konular', 'makaleler', 'yanitlar'], true) ? $sekme : 'konular';
    $sayfa = sayfa_no();
    $liste = [];
    $toplam = 0;
    if ($sekme === 'yanitlar') {
        $toplam = (int) deger("SELECT COUNT(*) FROM yanitlar y JOIN gonderiler g ON g.id = y.gonderi_id WHERE y.kullanici_id = ? AND y.durum = 'yayinda' AND g.durum = 'yayinda'", [$p['id']]);
        $liste = hepsi("SELECT y.id, y.icerik_html, y.olusturma, y.begeni_sayisi, g.id AS gonderi_id, g.baslik, g.slug, g.tur, g.cozum_yanit_id
            FROM yanitlar y JOIN gonderiler g ON g.id = y.gonderi_id WHERE y.kullanici_id = ? AND y.durum = 'yayinda' AND g.durum = 'yayinda'
            ORDER BY y.id DESC LIMIT 20 OFFSET " . (($sayfa - 1) * 20), [$p['id']]);
    } else {
        $o = ['kullanici' => $p['id'], 'tur' => $sekme === 'makaleler' ? 'makale' : 'tartisma', 'sirala' => 'yeni', 'limit' => 20, 'sayfa' => $sayfa];
        $liste = gonderiler($o);
        $toplam = gonderi_sayisi($o);
    }
    $begeni = (int) deger("SELECT (SELECT COALESCE(SUM(begeni_sayisi), 0) FROM gonderiler WHERE kullanici_id = ? AND durum = 'yayinda') + (SELECT COALESCE(SUM(begeni_sayisi), 0) FROM yanitlar WHERE kullanici_id = ? AND durum = 'yayinda')", [$p['id'], $p['id']]);
    sayfa('profil', ['baslik' => gorunen_ad($p) . ' (@' . $p['kadi'] . ')', 'aciklama' => $p['biyografi'] ?: gorunen_ad($p) . ' adlı üyenin profili.', 'p' => $p, 'sekme' => $sekme,
        'liste' => $liste, 'toplam' => $toplam, 'sayfa' => $sayfa, 'begeni' => $begeni, 'kanonik' => tam_url(uye_url($p)), 'u' => aktif_kullanici()]);
}
