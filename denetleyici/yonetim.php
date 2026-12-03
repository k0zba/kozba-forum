<?php
/**
 * Yönetim paneli: özet, üye yönetimi (rol, durum, oturum ve uygulama parolası iptali, içerik temizliği),
 * gönderi yönetimi (filtre, toplu işlem, sil / geri al / kalıcı sil, taşı, sabitle / kilitle / öne çıkar, yayınla),
 * yanıt yönetimi, roller (izin düzenleyici) ve işlem kaydı. Her bölüm bir role bağlı izinle açılır (cekirdek/roller.php).
 * Her değişiklik yonetim_kayitlari tablosuna yazılır.
 */
declare(strict_types=1);

const YONETIM_SAYFA = 25;

/** Toplu formdaki seçim: satır düğmesi (tek=eylem:id) ya da işaretli kutular (ids[]) + eylem */
function yonetim_secim(): array
{
    if (preg_match('/^([a-z_]+):(\d+)$/', girdi('tek'), $m)) {
        return [$m[1], [(int) $m[2]]];
    }
    return [girdi('eylem'), array_slice(array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['ids'] ?? []))))), 0, 200)];
}

/** Panel erişimi: her bölüm bir izne bağlıdır (panel, gonderi_yonet, uye_yonet, …; rol_yonet yalnızca Yönetici) */
function yonetim_erisim(string $izin = 'panel'): array
{
    $u = giris_gerekli();
    if (!yetki_var($u, 'panel')) {
        erisim_yok('Rolünüzün yönetim paneline giriş izni yok.');
    }
    if (!yetki_var($u, $izin)) {
        erisim_yok($izin === 'rol_yonet' ? 'Rolleri yalnızca Yönetici rolündeki üyeler düzenleyebilir.' : 'Rolünüzün bu bölüm için izni yok.');
    }
    return $u;
}

function yonetim_sayfa(string $gorunum, array $veri): never
{
    header('Cache-Control: no-store');
    sayfa('yonetim/' . $gorunum, $veri + ['duzen' => 'yonetim/duzen', 'robots' => 'noindex']);
}

/** Liste sayfalarında filtreleri koruyarak geri dön */
function yonetim_donus(string $varsayilan): never
{
    yonlendir(guvenli_donus(girdi('donus'), $varsayilan));
}

/* ---------- Özet ---------- */

function yonetim_ozet(): void
{
    $u = yonetim_erisim('panel');
    $donem = in_array((int) girdi('gun'), [7, 30, 90], true) ? (int) girdi('gun') : 30;
    yonetim_sayfa('ozet', [
        'baslik' => 'Özet', 'u' => $u, 'istatistik' => istatistikler(),
        'donem' => $donem, 'grafik' => gunluk_istatistik($donem),
        'sunucu' => yetki_var($u, 'ayar_yonet') ? sunucu_raporu() : [],
        'bekleyen_uye' => (int) deger("SELECT COUNT(*) FROM kullanicilar WHERE durum = 'bekliyor'"),
        'askida_uye' => (int) deger("SELECT COUNT(*) FROM kullanicilar WHERE durum = 'askida'"),
        'taslak' => (int) deger("SELECT COUNT(*) FROM gonderiler WHERE durum IN ('taslak', 'beklemede')"),
        'silinen' => (int) deger("SELECT COUNT(*) FROM gonderiler WHERE durum = 'silindi'"),
        'yeni_uyeler' => yetki_var($u, 'uye_yonet') ? hepsi('SELECT * FROM kullanicilar ORDER BY id DESC LIMIT 6') : [],
        'son_gonderiler' => hepsi("SELECT g.id, g.slug, g.tur, g.baslik, g.durum, g.olusturma, u.kadi, u.ad, k.ad AS kategori_ad FROM gonderiler g JOIN kullanicilar u ON u.id = g.kullanici_id JOIN kategoriler k ON k.id = g.kategori_id ORDER BY g.id DESC LIMIT 6"),
        'son_kayitlar' => yetki_var($u, 'kayit_gor') ? hepsi('SELECT y.*, u.kadi FROM yonetim_kayitlari y LEFT JOIN kullanicilar u ON u.id = y.kullanici_id ORDER BY y.id DESC LIMIT 8') : [],
    ]);
}

/* ---------- Üyeler ---------- */

function yonetim_uyeler(): void
{
    $u = yonetim_erisim('uye_yonet');
    $q = mb_substr(girdi('q'), 0, 80);
    $rol = array_key_exists(girdi('rol'), roller()) ? girdi('rol') : '';
    $durum = in_array(girdi('durum'), ['aktif', 'bekliyor', 'askida'], true) ? girdi('durum') : '';
    $sirala = girdi('sirala', 'yeni');
    $siralama = match ($sirala) { 'eski' => 'id ASC', 'itibar' => 'itibar DESC, id DESC', 'aktif' => 'son_gorulme IS NULL, son_gorulme DESC', 'ad' => 'kadi', default => 'id DESC' };
    $kosul = ['1 = 1'];
    $p = [];
    if ($q !== '') {
        $kosul[] = '(kadi LIKE ? OR ad LIKE ? OR eposta LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($p, $like, $like, $like);
    }
    if ($rol !== '') {
        $kosul[] = 'rol = ?';
        $p[] = $rol;
    }
    if ($durum !== '') {
        $kosul[] = 'durum = ?';
        $p[] = $durum;
    }
    $w = implode(' AND ', $kosul);
    $sayfa = sayfa_no();
    $toplam = (int) deger("SELECT COUNT(*) FROM kullanicilar WHERE $w", $p);
    $liste = hepsi("SELECT * FROM kullanicilar WHERE $w ORDER BY $siralama LIMIT " . YONETIM_SAYFA . ' OFFSET ' . (($sayfa - 1) * YONETIM_SAYFA), $p);
    $sayilar = array_column(hepsi('SELECT durum, COUNT(*) n FROM kullanicilar GROUP BY durum'), 'n', 'durum');
    yonetim_sayfa('uyeler', ['baslik' => 'Üyeler', 'u' => $u, 'liste' => $liste, 'toplam' => $toplam, 'sayfa' => $sayfa, 'q' => $q, 'rol' => $rol, 'durum' => $durum, 'sirala' => $sirala, 'sayilar' => $sayilar]);
}

function yonetim_uye(string $id): void
{
    $u = yonetim_erisim('uye_yonet');
    $p = kullanici((int) $id) ?? bulunamadi('Üye bulunamadı.');
    $kendisi = (int) $p['id'] === (int) $u['id'];
    $hatalar = [];
    $benYonetici = $u['rol'] === 'yonetici';
    if (istek_yontemi() === 'POST') {
        $eylem = girdi('eylem');
        // Yönetici olmayan üye yöneticisi, bir yöneticinin hesabında hiçbir işlem yapamaz
        if (!$benYonetici && !$kendisi && $p['rol'] === 'yonetici') {
            erisim_yok('Yöneticilerin hesaplarında yalnızca yöneticiler işlem yapabilir.');
        }
        // Kendi rolünde olmayan bir yetkiyi içeren role kimse atanamaz / böyle bir rolden alınamaz
        $kapsar = fn(string $r) => $benYonetici || !array_diff(rol_bilgi($r)['yetkiler'], rol_bilgi($u['rol'])['yetkiler']);
        if ($eylem === 'kaydet') {
            $rol = array_key_exists(girdi('rol'), roller()) ? girdi('rol') : $p['rol'];
            $durum = in_array(girdi('durum'), ['aktif', 'bekliyor', 'askida'], true) ? girdi('durum') : $p['durum'];
            $sonYonetici = $p['rol'] === 'yonetici' && $p['durum'] === 'aktif' && yonetici_sayisi() <= 1;
            if ($kendisi && ($rol !== $p['rol'] || $durum !== $p['durum'])) {
                $hatalar['genel'] = 'Kendi rolünüzü ya da hesap durumunuzu değiştiremezsiniz.';
            } elseif (!$benYonetici && ($rol !== $p['rol'] || $durum !== $p['durum']) && ($p['rol'] === 'yonetici' || $rol === 'yonetici')) {
                $hatalar['genel'] = 'Yönetici rolünü yalnızca yöneticiler verebilir ya da kaldırabilir.';
            } elseif ($rol !== $p['rol'] && (!$kapsar($rol) || !$kapsar($p['rol']))) {
                $hatalar['genel'] = 'Sizin rolünüzde olmayan yetkileri içeren bir rolü veremez ya da kaldıramazsınız.';
            } elseif ($sonYonetici && ($rol !== 'yonetici' || $durum !== 'aktif')) {
                $hatalar['genel'] = 'Sitede en az bir etkin yönetici kalmalı.';
            }
            $ad = mb_substr(girdi('ad'), 0, 80);
            $unvan = mb_substr(girdi('unvan'), 0, 80);
            if (!$hatalar) {
                $degisen = [];
                foreach (['rol' => $rol, 'durum' => $durum, 'ad' => $ad, 'unvan' => $unvan] as $alan => $deger) {
                    if ((string) $p[$alan] !== $deger) {
                        $degisen[] = $alan . ': ' . ($p[$alan] === '' ? '—' : $p[$alan]) . ' → ' . ($deger === '' ? '—' : $deger);
                    }
                }
                $veri = ['rol' => $rol, 'durum' => $durum, 'ad' => $ad, 'unvan' => $unvan];
                if ($durum === 'aktif' && !$p['eposta_dogrulandi'] && $p['durum'] === 'bekliyor') {
                    $veri['eposta_dogrulandi'] = date('Y-m-d H:i:s'); // yönetici onayı doğrulama yerine geçer
                }
                guncelle('kullanicilar', (int) $p['id'], $veri);
                if ($durum === 'askida' && $p['durum'] !== 'askida') {
                    diger_oturumlari_kapat((int) $p['id']);
                }
                if ($degisen) {
                    yonetim_kaydet($u, 'uye_guncelle', 'kullanici', (int) $p['id'], '@' . $p['kadi'] . ' — ' . implode('; ', $degisen));
                }
                flas('basari', 'Üye bilgileri kaydedildi.');
                yonlendir(url('/yonetim/uye/' . $p['id']));
            }
        } elseif ($eylem === 'oturumlari_kapat') {
            diger_oturumlari_kapat((int) $p['id']);
            yonetim_kaydet($u, 'oturum_kapat', 'kullanici', (int) $p['id'], '@' . $p['kadi'] . ' tüm oturumları kapatıldı');
            flas('basari', 'Üyenin tüm oturumları kapatıldı.');
            yonlendir(url('/yonetim/uye/' . $p['id']));
        } elseif ($eylem === 'parolalari_iptal') {
            $n = sorgu('DELETE FROM uygulama_parolalari WHERE kullanici_id = ?', [$p['id']])->rowCount();
            yonetim_kaydet($u, 'parola_iptal', 'kullanici', (int) $p['id'], '@' . $p['kadi'] . " — $n uygulama parolası iptal edildi");
            flas('basari', "$n uygulama parolası iptal edildi.");
            yonlendir(url('/yonetim/uye/' . $p['id']));
        } elseif ($eylem === 'icerikleri_gizle') {
            if ($kendisi) {
                erisim_yok();
            }
            $kategoriler = array_column(hepsi("SELECT DISTINCT kategori_id FROM gonderiler WHERE kullanici_id = ? AND durum = 'yayinda'", [$p['id']]), 'kategori_id');
            $gonderiIdleri = array_column(hepsi("SELECT DISTINCT gonderi_id FROM yanitlar WHERE kullanici_id = ? AND durum = 'yayinda'", [$p['id']]), 'gonderi_id');
            $ng = sorgu("UPDATE gonderiler SET durum = 'silindi' WHERE kullanici_id = ? AND durum = 'yayinda'", [$p['id']])->rowCount();
            $ny = sorgu("UPDATE yanitlar SET durum = 'silindi' WHERE kullanici_id = ? AND durum = 'yayinda'", [$p['id']])->rowCount();
            foreach ($gonderiIdleri as $gid) {
                sorgu("UPDATE gonderiler SET yanit_sayisi = (SELECT COUNT(*) FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda'), son_yanit_id = (SELECT MAX(id) FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda') WHERE id = ?", [$gid, $gid, $gid]);
                $kategoriler[] = deger('SELECT kategori_id FROM gonderiler WHERE id = ?', [$gid]);
            }
            kullanici_sayaclarini_yenile((int) $p['id']);
            etiket_sayaclarini_yenile();
            foreach (array_unique(array_map('intval', $kategoriler)) as $k) {
                kategori_sayaclarini_yenile($k);
            }
            yonetim_kaydet($u, 'icerik_gizle', 'kullanici', (int) $p['id'], '@' . $p['kadi'] . " — $ng gönderi, $ny yanıt gizlendi");
            flas('basari', "$ng gönderi ve $ny yanıt gizlendi. Gönderiler bölümünden tek tek geri alabilirsiniz.");
            yonlendir(url('/yonetim/uye/' . $p['id']));
        }
    }
    $parolalar = hepsi('SELECT id, ad, on_ek, olusturma, son_kullanim, son_ip FROM uygulama_parolalari WHERE kullanici_id = ? ORDER BY id DESC', [$p['id']]);
    $gonderiler = hepsi("SELECT g.id, g.slug, g.tur, g.baslik, g.durum, g.olusturma, g.yanit_sayisi FROM gonderiler g WHERE g.kullanici_id = ? ORDER BY g.id DESC LIMIT 10", [$p['id']]);
    $kayitlar = hepsi("SELECT y.*, u.kadi FROM yonetim_kayitlari y LEFT JOIN kullanicilar u ON u.id = y.kullanici_id WHERE y.hedef_tur = 'kullanici' AND y.hedef_id = ? ORDER BY y.id DESC LIMIT 10", [$p['id']]);
    $sayilar = tek("SELECT (SELECT COUNT(*) FROM gonderiler WHERE kullanici_id = ? AND durum = 'silindi') AS silinen_gonderi, (SELECT COUNT(*) FROM yanitlar WHERE kullanici_id = ? AND durum = 'silindi') AS silinen_yanit", [$p['id'], $p['id']]);
    yonetim_sayfa('uye', ['baslik' => '@' . $p['kadi'], 'u' => $u, 'p' => $p, 'kendisi' => $kendisi, 'hatalar' => $hatalar, 'parolalar' => $parolalar, 'gonderiler' => $gonderiler, 'kayitlar' => $kayitlar, 'sayilar' => $sayilar]);
}

/* ---------- Gönderiler ---------- */

function yonetim_gonderiler(): void
{
    $u = yonetim_erisim('gonderi_yonet');
    $q = mb_substr(girdi('q'), 0, 100);
    $tur = in_array(girdi('tur'), ['tartisma', 'makale'], true) ? girdi('tur') : '';
    $durum = in_array(girdi('durum'), ['yayinda', 'taslak', 'beklemede', 'silindi'], true) ? girdi('durum') : '';
    $kategori = (int) girdi('kategori');
    $ozel = in_array(girdi('ozel'), ['sabit', 'kilitli', 'one_cikan', 'cozuldu', 'yanitsiz'], true) ? girdi('ozel') : '';
    $kosul = ['1 = 1'];
    $p = [];
    if ($q !== '') {
        $kosul[] = '(g.baslik LIKE ? OR u.kadi LIKE ? OR g.id = ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($p, $like, $like, ctype_digit($q) ? (int) $q : -1);
    }
    foreach (['g.tur' => $tur, 'g.durum' => $durum] as $alan => $deger) {
        if ($deger !== '') {
            $kosul[] = "$alan = ?";
            $p[] = $deger;
        }
    }
    if ($kategori) {
        $kosul[] = '(g.kategori_id = ? OR k.ust_id = ?)';
        array_push($p, $kategori, $kategori);
    }
    $kosul[] = match ($ozel) { 'sabit' => 'g.sabit = 1', 'kilitli' => 'g.kilitli = 1', 'one_cikan' => 'g.one_cikan = 1', 'cozuldu' => 'g.cozum_yanit_id IS NOT NULL', 'yanitsiz' => 'g.yanit_sayisi = 0', default => '1 = 1' };
    $w = implode(' AND ', $kosul);
    $sayfa = sayfa_no();
    $katil = 'FROM gonderiler g JOIN kullanicilar u ON u.id = g.kullanici_id JOIN kategoriler k ON k.id = g.kategori_id';
    $toplam = (int) deger("SELECT COUNT(*) $katil WHERE $w", $p);
    $liste = hepsi("SELECT g.*, u.kadi, u.ad, u.avatar, k.ad AS kategori_ad, k.renk AS kategori_renk $katil WHERE $w ORDER BY g.id DESC LIMIT " . YONETIM_SAYFA . ' OFFSET ' . (($sayfa - 1) * YONETIM_SAYFA), $p);
    $sayilar = array_column(hepsi('SELECT durum, COUNT(*) n FROM gonderiler GROUP BY durum'), 'n', 'durum');
    yonetim_sayfa('gonderiler', ['baslik' => 'Gönderiler', 'u' => $u, 'liste' => $liste, 'toplam' => $toplam, 'sayfa' => $sayfa, 'q' => $q, 'tur' => $tur, 'durum' => $durum, 'kategori' => $kategori, 'ozel' => $ozel, 'sayilar' => $sayilar, 'forumlar' => secilebilir_forumlar($u)]);
}

/**
 * Gönderi işlemleri (tek ya da toplu): ids[] + eylem.
 * Eylemler: sil, geri_al, kalici_sil (yönetici), yayinla, tasi (kategori_id), sabitle, kilitle, one_cikar (aç / kapat).
 */
function yonetim_gonderi_islem(): void
{
    $u = yonetim_erisim('gonderi_yonet');
    [$eylem, $idler] = yonetim_secim();
    $gecerli = ['sil', 'geri_al', 'kalici_sil', 'yayinla', 'tasi', 'sabitle', 'kilitle', 'one_cikar'];
    if (!$idler || !in_array($eylem, $gecerli, true)) {
        flas('hata', 'İşlem için en az bir gönderi ve bir işlem seçin.');
        yonetim_donus('/yonetim/gonderiler');
    }
    if ($eylem === 'kalici_sil' && !yetki_var($u, 'kalici_sil')) {
        erisim_yok('Kalıcı silme yalnızca yöneticilere açık.');
    }
    $hedefKategori = null;
    if ($eylem === 'tasi') {
        $hedefKategori = (int) girdi('kategori_id');
        if (!in_array($hedefKategori, array_map('intval', array_column(secilebilir_forumlar($u), 'id')), true)) {
            flas('hata', 'Taşımak için geçerli bir forum seçin.');
            yonetim_donus('/yonetim/gonderiler');
        }
    }
    $n = 0;
    $kategoriler = [];
    foreach (hepsi('SELECT * FROM gonderiler WHERE id IN (' . yer_tutucu($idler) . ')', $idler) as $g) {
        $kategoriler[] = (int) $g['kategori_id'];
        switch ($eylem) {
            case 'sil':
                if ($g['durum'] !== 'silindi') { gonderi_sil($g); $n++; }
                break;
            case 'geri_al':
                if ($g['durum'] === 'silindi') { gonderi_geri_al($g); $n++; }
                break;
            case 'kalici_sil':
                gonderi_kalici_sil($g);
                $n++;
                break;
            case 'yayinla':
                if (in_array($g['durum'], ['taslak', 'beklemede'], true)) { gonderi_geri_al($g); sorgu('UPDATE gonderiler SET son_etkinlik = NOW() WHERE id = ?', [$g['id']]); telegram_yeni_gonderi((int) $g['id']); $n++; }
                break;
            case 'tasi':
                if ((int) $g['kategori_id'] !== $hedefKategori) { sorgu('UPDATE gonderiler SET kategori_id = ? WHERE id = ?', [$hedefKategori, $g['id']]); $kategoriler[] = $hedefKategori; $n++; }
                break;
            default:
                $alan = ['sabitle' => 'sabit', 'kilitle' => 'kilitli', 'one_cikar' => 'one_cikan'][$eylem];
                sorgu("UPDATE gonderiler SET `$alan` = 1 - `$alan` WHERE id = ?", [$g['id']]);
                $n++;
        }
        yonetim_kaydet($u, 'gonderi_' . $eylem, 'gonderi', (int) $g['id'], '"' . mb_substr($g['baslik'], 0, 120) . '"' . ($eylem === 'tasi' ? ' → forum #' . $hedefKategori : ''));
    }
    foreach (array_unique($kategoriler) as $k) {
        kategori_sayaclarini_yenile($k);
    }
    $adlar = ['sil' => 'silindi', 'geri_al' => 'geri alındı', 'kalici_sil' => 'kalıcı olarak silindi', 'yayinla' => 'yayınlandı', 'tasi' => 'taşındı', 'sabitle' => 'güncellendi', 'kilitle' => 'güncellendi', 'one_cikar' => 'güncellendi'];
    flas('basari', "$n gönderi " . $adlar[$eylem] . '.');
    yonetim_donus('/yonetim/gonderiler');
}

/**
 * Panelden içerik eklerken yazar: boşsa yönetici kendisi, "@kadi" ile etkin bir üye, "bot" ile rastgele etkin bot hesabı.
 * Dönüş: [üye satırı | null, hata metni]
 */
function yonetim_yazar_sec(array $u, string $girdi): array
{
    $girdi = ltrim(trim($girdi), '@');
    if ($girdi === '') {
        return [$u, ''];
    }
    if ($girdi === 'bot') {
        try {
            $b = tek("SELECT k.* FROM bot_uyeler b JOIN kullanicilar k ON k.id = b.kullanici_id WHERE k.durum = 'aktif' ORDER BY RAND() LIMIT 1");
        } catch (PDOException) {
            $b = null;
        }
        return $b ? [$b, ''] : [null, 'Etkin bot hesabı yok. AI Bot › Kullanıcılar bölümünden oluşturun.'];
    }
    $k = kullanici_kadi($girdi);
    if (!$k) {
        return [null, '@' . $girdi . ' adında bir üye yok.'];
    }
    if ($k['durum'] !== 'aktif') {
        return [null, '@' . $k['kadi'] . ' etkin değil (doğrulama bekliyor ya da askıda).'];
    }
    // Yönetici olmayanlar bir yöneticinin adına içerik yayımlayamaz (sahte duyuru)
    if ($k['rol'] === 'yonetici' && $u['rol'] !== 'yonetici' && (int) $k['id'] !== (int) $u['id']) {
        return [null, 'Yöneticilerin adına yalnızca yöneticiler içerik ekleyebilir.'];
    }
    return [$k, ''];
}

/** Yazar alanı için öneri listesi: son görülen üyeler ve bot hesapları */
function yonetim_yazar_onerileri(): array
{
    return array_column(hepsi("SELECT kadi FROM kullanicilar WHERE durum = 'aktif' ORDER BY son_gorulme IS NULL, son_gorulme DESC, id DESC LIMIT 150"), 'kadi');
}

/** Panelden yeni konu / blog yazısı: başka bir üye (ya da bot hesabı) adına da açılabilir */
function yonetim_gonderi_yeni(): void
{
    $u = yonetim_erisim('gonderi_yonet');
    $forumlar = secilebilir_forumlar($u);
    $veri = ['tur' => girdi('tur') === 'makale' ? 'makale' : 'tartisma', 'baslik' => '', 'icerik' => '', 'kategori_id' => girdi('kategori'), 'etiketler' => '', 'ozet' => '', 'kapak' => '',
        'yazar' => '', 'durum' => 'yayinda', 'sabit' => false, 'kilitli' => false, 'one_cikan' => false];
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $veri = ['tur' => girdi('tur') === 'makale' ? 'makale' : 'tartisma', 'baslik' => girdi('baslik'), 'icerik' => (string) ($_POST['icerik'] ?? ''), 'kategori_id' => girdi('kategori_id'),
            'etiketler' => girdi('etiketler'), 'ozet' => girdi('ozet'), 'kapak' => '', 'yazar' => mb_substr(girdi('yazar'), 0, 40),
            'durum' => girdi('durum') === 'taslak' ? 'taslak' : 'yayinda', 'sabit' => !empty($_POST['sabit']), 'kilitli' => !empty($_POST['kilitli']), 'one_cikan' => !empty($_POST['one_cikan'])];
        [$yazar, $yazarHata] = yonetim_yazar_sec($u, $veri['yazar']);
        if ($yazarHata !== '') {
            $hatalar['yazar'] = $yazarHata;
        }
        // Yetki ve forum denetimi paneli kullanan yöneticiye göre yapılır (yazar sıradan bir üye olabilir)
        $hatalar += gonderi_dogrula($u, $veri, $temiz);
        if (!$hatalar) {
            $id = gonderi_olustur($yazar, $temiz, $veri['durum']);
            $bayrak = array_filter(['sabit' => $veri['sabit'], 'kilitli' => $veri['kilitli'], 'one_cikan' => $veri['one_cikan']]);
            if ($bayrak) {
                guncelle('gonderiler', $id, array_map(fn() => 1, $bayrak));
            }
            $yazarNotu = (int) $yazar['id'] === (int) $u['id'] ? '' : ' (@' . $yazar['kadi'] . ' adına)';
            yonetim_kaydet($u, 'gonderi_ekle', 'gonderi', $id, '"' . mb_substr($temiz['baslik'], 0, 120) . '"' . $yazarNotu);
            flas('basari', ($veri['durum'] === 'taslak' ? 'Taslak kaydedildi' : ($temiz['tur'] === 'makale' ? 'Blog yazısı yayınlandı' : 'Konu açıldı')) . $yazarNotu . '.');
            yonlendir(url('/yonetim/gonderiler') . ($veri['durum'] === 'taslak' ? '?durum=taslak' : ''));
        }
    }
    yonetim_sayfa('gonderi-yeni', ['baslik' => 'Yeni gönderi', 'u' => $u, 'veri' => $veri, 'hatalar' => $hatalar, 'forumlar' => $forumlar, 'oneriler' => yonetim_yazar_onerileri()]);
}

/** Panelden yanıt ekleme: ?gonderi=<id> ile konu seçili gelir; yanıt başka bir üye ya da bot hesabı adına yazılabilir */
function yonetim_yanit_yeni(): void
{
    $u = yonetim_erisim('yanit_yonet');
    $gonderiId = (int) girdi('gonderi');
    $veri = ['gonderi' => $gonderiId ?: '', 'icerik' => '', 'yazar' => ''];
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $veri = ['gonderi' => (int) ltrim(girdi('gonderi'), '#'), 'icerik' => (string) ($_POST['icerik'] ?? ''), 'yazar' => mb_substr(girdi('yazar'), 0, 40)];
        $gonderiId = $veri['gonderi'];
    }
    $g = $gonderiId ? tek("SELECT g.*, k.ad AS kategori_ad, u.kadi FROM gonderiler g JOIN kategoriler k ON k.id = g.kategori_id JOIN kullanicilar u ON u.id = g.kullanici_id WHERE g.id = ?", [$gonderiId]) : null;
    if (istek_yontemi() === 'POST') {
        if (!$g) {
            $hatalar['gonderi'] = 'Bu numarada bir gönderi yok.';
        } elseif ($g['durum'] !== 'yayinda') {
            $hatalar['gonderi'] = 'Yalnızca yayındaki gönderilere yanıt eklenebilir.';
        }
        [$yazar, $yazarHata] = yonetim_yazar_sec($u, $veri['yazar']);
        if ($yazarHata !== '') {
            $hatalar['yazar'] = $yazarHata;
        }
        if ($e = yanit_dogrula($veri['icerik'])) {
            $hatalar['icerik'] = $e;
        }
        if (!$hatalar) {
            $yid = yanit_olustur($yazar, $g, $veri['icerik']);
            $yazarNotu = (int) $yazar['id'] === (int) $u['id'] ? '' : ' (@' . $yazar['kadi'] . ' adına)';
            yonetim_kaydet($u, 'yanit_ekle', 'yanit', $yid, '"' . mb_substr($g['baslik'], 0, 100) . '" konusuna' . $yazarNotu);
            flas('basari', 'Yanıt eklendi' . $yazarNotu . '.');
            yonlendir(url('/yonetim/yanitlar', ['gonderi' => $g['id']]));
        }
    }
    $sonKonular = hepsi("SELECT id, baslik, yanit_sayisi FROM gonderiler WHERE durum = 'yayinda' ORDER BY son_etkinlik DESC LIMIT 40");
    yonetim_sayfa('yanit-yeni', ['baslik' => 'Yeni yanıt', 'u' => $u, 'veri' => $veri, 'g' => $g, 'hatalar' => $hatalar, 'son_konular' => $sonKonular, 'oneriler' => yonetim_yazar_onerileri()]);
}

/* ---------- Yanıtlar ---------- */

function yonetim_yanitlar(): void
{
    $u = yonetim_erisim('yanit_yonet');
    $q = mb_substr(girdi('q'), 0, 100);
    $durum = in_array(girdi('durum'), ['yayinda', 'silindi'], true) ? girdi('durum') : '';
    $kosul = ['1 = 1'];
    $p = [];
    if ($q !== '') {
        $kosul[] = '(y.icerik LIKE ? OR u.kadi LIKE ? OR g.baslik LIKE ?)';
        $like = '%' . addcslashes($q, '%_\\') . '%';
        array_push($p, $like, $like, $like);
    }
    if ($durum !== '') {
        $kosul[] = 'y.durum = ?';
        $p[] = $durum;
    }
    if (girdi('gonderi') !== '') {
        $kosul[] = 'y.gonderi_id = ?';
        $p[] = (int) girdi('gonderi');
    }
    $w = implode(' AND ', $kosul);
    $sayfa = sayfa_no();
    $katil = 'FROM yanitlar y JOIN kullanicilar u ON u.id = y.kullanici_id JOIN gonderiler g ON g.id = y.gonderi_id';
    $toplam = (int) deger("SELECT COUNT(*) $katil WHERE $w", $p);
    $liste = hepsi("SELECT y.*, u.kadi, u.ad, u.avatar, g.baslik, g.slug, g.tur, g.cozum_yanit_id $katil WHERE $w ORDER BY y.id DESC LIMIT " . YONETIM_SAYFA . ' OFFSET ' . (($sayfa - 1) * YONETIM_SAYFA), $p);
    $sayilar = array_column(hepsi('SELECT durum, COUNT(*) n FROM yanitlar GROUP BY durum'), 'n', 'durum');
    yonetim_sayfa('yanitlar', ['baslik' => 'Yanıtlar', 'u' => $u, 'liste' => $liste, 'toplam' => $toplam, 'sayfa' => $sayfa, 'q' => $q, 'durum' => $durum, 'sayilar' => $sayilar]);
}

function yonetim_yanit_islem(): void
{
    $u = yonetim_erisim('yanit_yonet');
    [$eylem, $idler] = yonetim_secim();
    if (!$idler || !in_array($eylem, ['sil', 'geri_al'], true)) {
        flas('hata', 'İşlem için en az bir yanıt ve bir işlem seçin.');
        yonetim_donus('/yonetim/yanitlar');
    }
    $n = 0;
    foreach (hepsi('SELECT y.*, g.baslik FROM yanitlar y JOIN gonderiler g ON g.id = y.gonderi_id WHERE y.id IN (' . yer_tutucu($idler) . ')', $idler) as $y) {
        if ($eylem === 'sil' && $y['durum'] === 'yayinda') {
            yanit_sil($y);
            $n++;
        } elseif ($eylem === 'geri_al' && $y['durum'] === 'silindi') {
            yanit_geri_al($y);
            $n++;
        } else {
            continue;
        }
        yonetim_kaydet($u, 'yanit_' . $eylem, 'yanit', (int) $y['id'], '"' . mb_substr($y['baslik'], 0, 100) . '" konusundaki yanıt');
    }
    flas('basari', "$n yanıt " . ($eylem === 'sil' ? 'silindi' : 'geri alındı') . '.');
    yonetim_donus('/yonetim/yanitlar');
}

/* ---------- İşlem kaydı ---------- */

function yonetim_kayitlar(): void
{
    $u = yonetim_erisim('kayit_gor');
    $sayfa = sayfa_no();
    $limit = 50;
    $toplam = (int) deger('SELECT COUNT(*) FROM yonetim_kayitlari');
    $liste = hepsi("SELECT y.*, u.kadi FROM yonetim_kayitlari y LEFT JOIN kullanicilar u ON u.id = y.kullanici_id ORDER BY y.id DESC LIMIT $limit OFFSET " . (($sayfa - 1) * $limit));
    yonetim_sayfa('kayitlar', ['baslik' => 'İşlem kaydı', 'u' => $u, 'liste' => $liste, 'toplam' => $toplam, 'sayfa' => $sayfa, 'limit' => $limit]);
}

/* ---------- Kategoriler (bölümler ve forumlar) ---------- */

/** Kategori ikonu seçenekleri — Phosphor alt kümesine girmeleri için burada tırnak içinde listelenir (ikon_alt_kume.py) */
const KATEGORI_IKONLARI = [
    'chats-circle', 'chat-circle-dots', 'users-three', 'hand-waving', 'megaphone-simple', 'info', 'question', 'lifebuoy', 'bug', 'lightbulb',
    'article', 'newspaper', 'book-open', 'graduation-cap', 'pencil-simple-line', 'code', 'terminal-window', 'browser', 'device-mobile', 'cpu',
    'database', 'cloud', 'robot', 'shield-check', 'wrench', 'paint-brush', 'palette', 'camera', 'film-strip', 'music-notes',
    'microphone', 'game-controller', 'soccer-ball', 'trophy', 'rocket-launch', 'briefcase', 'chart-line-up', 'wallet', 'shopping-cart', 'storefront',
    'house', 'car', 'airplane', 'globe', 'map-pin', 'translate', 'calendar', 'coffee', 'leaf', 'paw-print',
    'heart', 'star', 'sparkle', 'fire', 'flag', 'atom', 'dna', 'folder-simple',
];
const KATEGORI_RENKLERI = ['brand' => 'Mavi', 'sky' => 'Açık mavi', 'teal' => 'Turkuaz', 'emerald' => 'Yeşil', 'amber' => 'Amber', 'orange' => 'Turuncu', 'rose' => 'Kırmızı', 'fuchsia' => 'Pembe', 'violet' => 'Mor', 'slate' => 'Gri'];

function yonetim_kategoriler(): void
{
    $u = yonetim_erisim('kategori_yonet');
    // Silinmiş / taslak dahil tüm gönderiler (forum silinirken taşınması gerekenler)
    $tumGonderi = array_column(hepsi('SELECT kategori_id, COUNT(*) n FROM gonderiler GROUP BY kategori_id'), 'n', 'kategori_id');
    yonetim_sayfa('kategoriler', ['baslik' => 'Kategoriler', 'u' => $u, 'agac' => kategori_agaci(), 'tum_gonderi' => $tumGonderi]);
}

function yonetim_kategori(string $id = ''): void
{
    $u = yonetim_erisim('kategori_yonet');
    $k = $id !== '' ? (tek('SELECT * FROM kategoriler WHERE id = ?', [(int) $id]) ?? bulunamadi('Kategori bulunamadı.')) : null;
    $bolumler = hepsi('SELECT id, ad FROM kategoriler WHERE ust_id IS NULL' . ($k ? ' AND id <> ' . (int) $k['id'] : '') . ' ORDER BY sira, id');
    $altSayisi = $k ? (int) deger('SELECT COUNT(*) FROM kategoriler WHERE ust_id = ?', [$k['id']]) : 0;
    $gonderiSayisi = $k ? (int) deger('SELECT COUNT(*) FROM gonderiler WHERE kategori_id = ?', [$k['id']]) : 0;
    $ust = girdi('ust');
    $veri = $k ?? ['ad' => '', 'slug' => '', 'aciklama' => '', 'ikon' => 'chats-circle', 'renk' => 'brand', 'yalniz_ekip' => 0,
        'ust_id' => girdi('tur') === 'bolum' ? null : (ctype_digit($ust) ? (int) $ust : ($bolumler[0]['id'] ?? null))];
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $veri['ad'] = trim(mb_substr(girdi('ad'), 0, 80));
        $veri['slug'] = slug(girdi('slug') !== '' ? girdi('slug') : $veri['ad'], 90);
        $veri['aciklama'] = trim(mb_substr((string) preg_replace('/\s+/u', ' ', girdi('aciklama')), 0, 255));
        $ikon = girdi('ikon');
        $veri['ikon'] = in_array($ikon, KATEGORI_IKONLARI, true) || ($k && $ikon === $k['ikon']) ? $ikon : ($k['ikon'] ?? 'chats-circle');
        $veri['renk'] = array_key_exists(girdi('renk'), KATEGORI_RENKLERI) ? girdi('renk') : 'brand';
        $ustId = girdi('ust_id');
        $veri['ust_id'] = ctype_digit($ustId) && (int) $ustId > 0 ? (int) $ustId : null;
        $veri['yalniz_ekip'] = $veri['ust_id'] !== null && girdi('yalniz_ekip') === '1' ? 1 : 0;

        if (mb_strlen($veri['ad']) < 2) {
            $hatalar['ad'] = 'Ad en az 2 karakter olmalı.';
        }
        if (deger('SELECT id FROM kategoriler WHERE slug = ?' . ($k ? ' AND id <> ' . (int) $k['id'] : ''), [$veri['slug']])) {
            $hatalar['slug'] = 'Bu adres başka bir kategoride kullanılıyor.';
        }
        if ($veri['ust_id'] !== null && !in_array($veri['ust_id'], array_map('intval', array_column($bolumler, 'id')), true)) {
            $hatalar['ust_id'] = 'Geçerli bir bölüm seçin.';
        } elseif ($k && $veri['ust_id'] !== null && $k['ust_id'] === null && $altSayisi > 0) {
            $hatalar['ust_id'] = 'Altında forum olan bir bölüm foruma dönüştürülemez; önce forumlarını başka bölüme taşıyın.';
        } elseif ($k && $veri['ust_id'] === null && $k['ust_id'] !== null && $gonderiSayisi > 0) {
            $hatalar['ust_id'] = 'Gönderisi olan bir forum bölüme dönüştürülemez; önce gönderilerini taşıyın.';
        }
        if (!$hatalar) {
            $kayit = array_intersect_key($veri, array_flip(['ad', 'slug', 'aciklama', 'ikon', 'renk', 'ust_id', 'yalniz_ekip']));
            $eskiUst = $k && $k['ust_id'] !== null ? (int) $k['ust_id'] : null;
            if (!$k || $eskiUst !== $veri['ust_id']) {
                // Yeni ya da başka bölüme geçen kategori o düzeyin sonuna eklenir
                $kayit['sira'] = 1 + (int) deger('SELECT COALESCE(MAX(sira), 0) FROM kategoriler WHERE ' . ($veri['ust_id'] === null ? 'ust_id IS NULL' : 'ust_id = ' . (int) $veri['ust_id']));
            }
            $tur = $veri['ust_id'] === null ? 'Bölüm' : 'Forum';
            if ($k) {
                $degisen = [];
                foreach (['ad' => 'ad', 'slug' => 'adres', 'aciklama' => 'açıklama', 'ikon' => 'ikon', 'renk' => 'renk', 'ust_id' => 'bölüm', 'yalniz_ekip' => 'yalnız ekip'] as $alan => $etiket) {
                    if ((string) $k[$alan] !== (string) $kayit[$alan]) {
                        $degisen[] = $etiket;
                    }
                }
                guncelle('kategoriler', (int) $k['id'], $kayit);
                if ($degisen) {
                    yonetim_kaydet($u, 'kategori_guncelle', 'kategori', (int) $k['id'], '"' . $veri['ad'] . '" — ' . implode(', ', $degisen));
                }
                flas('basari', $tur . ' kaydedildi.');
                $kid = (int) $k['id'];
            } else {
                $kid = ekle('kategoriler', $kayit);
                yonetim_kaydet($u, 'kategori_ekle', 'kategori', $kid, $tur . ': "' . $veri['ad'] . '"');
                flas('basari', $tur . ' eklendi.');
            }
            yonlendir(url('/yonetim/kategoriler') . '#k-' . $kid);
        }
    }
    yonetim_sayfa('kategori', ['baslik' => $k ? $k['ad'] : ($veri['ust_id'] === null ? 'Yeni Kategori' : 'Yeni forum'), 'u' => $u, 'k' => $k, 'veri' => $veri, 'hatalar' => $hatalar,
        'bolumler' => $bolumler, 'alt_sayisi' => $altSayisi, 'gonderi_sayisi' => $gonderiSayisi]);
}

/** Kategori silme: bölüm boş olmalı; forumun gönderileri (her durumdaki) seçilen foruma taşınır */
function yonetim_kategori_sil(string $id): void
{
    $u = yonetim_erisim('kategori_yonet');
    $k = tek('SELECT * FROM kategoriler WHERE id = ?', [(int) $id]) ?? bulunamadi('Kategori bulunamadı.');
    $altSayisi = (int) deger('SELECT COUNT(*) FROM kategoriler WHERE ust_id = ?', [$k['id']]);
    $gonderiSayisi = (int) deger('SELECT COUNT(*) FROM gonderiler WHERE kategori_id = ?', [$k['id']]);
    $hedefler = [];
    foreach (kategori_agaci() as $b) {
        foreach ($b['forumlar'] as $f) {
            if ((int) $f['id'] !== (int) $k['id']) {
                $hedefler[] = $f + ['bolum_ad' => $b['bolum']['ad']];
            }
        }
    }
    $hata = '';
    if (istek_yontemi() === 'POST' && $altSayisi === 0) {
        $hedef = (int) girdi('hedef');
        if ($gonderiSayisi > 0 && !in_array($hedef, array_map('intval', array_column($hedefler, 'id')), true)) {
            $hata = 'Gönderilerin taşınacağı forumu seçin.';
        } else {
            islem(function () use ($k, $gonderiSayisi, $hedef) {
                if ($gonderiSayisi > 0) {
                    sorgu('UPDATE gonderiler SET kategori_id = ? WHERE kategori_id = ?', [$hedef, $k['id']]);
                    kategori_sayaclarini_yenile($hedef);
                }
                sorgu('DELETE FROM kategoriler WHERE id = ?', [$k['id']]);
            });
            $hedefAd = $gonderiSayisi > 0 ? (string) deger('SELECT ad FROM kategoriler WHERE id = ?', [$hedef]) : '';
            $not = $gonderiSayisi > 0 ? $gonderiSayisi . ' gönderi "' . $hedefAd . '" forumuna taşındı' : '';
            yonetim_kaydet($u, 'kategori_sil', 'kategori', (int) $k['id'], '"' . $k['ad'] . '"' . ($not !== '' ? ' — ' . $not : ''));
            flas('basari', '"' . $k['ad'] . '" silindi.' . ($not !== '' ? ' ' . $not . '.' : ''));
            yonlendir(url('/yonetim/kategoriler'));
        }
    }
    yonetim_sayfa('kategori-sil', ['baslik' => 'Kategoriyi sil', 'u' => $u, 'k' => $k, 'alt_sayisi' => $altSayisi,
        'gonderi_sayisi' => $gonderiSayisi, 'hedefler' => $hedefler, 'hata' => $hata]);
}

/** Sıralama: tek=yukari:id | asagi:id — aynı düzeydeki komşusuyla yer değiştirir */
function yonetim_kategori_sira(): void
{
    $u = yonetim_erisim('kategori_yonet');
    [$eylem, $idler] = yonetim_secim();
    $k = $idler ? tek('SELECT * FROM kategoriler WHERE id = ?', [$idler[0]]) : null;
    if ($k && in_array($eylem, ['yukari', 'asagi'], true)) {
        $kosul = $k['ust_id'] === null ? 'ust_id IS NULL' : 'ust_id = ' . (int) $k['ust_id'];
        $kardesler = array_map('intval', array_column(hepsi("SELECT id FROM kategoriler WHERE $kosul ORDER BY sira, id"), 'id'));
        $i = array_search((int) $k['id'], $kardesler, true);
        $j = $eylem === 'yukari' ? $i - 1 : $i + 1;
        if ($i !== false && isset($kardesler[$j])) {
            [$kardesler[$i], $kardesler[$j]] = [$kardesler[$j], $kardesler[$i]];
            islem(function () use ($kardesler) {
                foreach ($kardesler as $n => $kid) {
                    sorgu('UPDATE kategoriler SET sira = ? WHERE id = ?', [$n + 1, $kid]);
                }
            });
            yonetim_kaydet($u, 'kategori_sira', 'kategori', (int) $k['id'], '"' . $k['ad'] . '" ' . ($eylem === 'yukari' ? 'yukarı' : 'aşağı') . ' taşındı');
        }
    }
    yonlendir(url('/yonetim/kategoriler') . ($k ? '#k-' . (int) $k['id'] : ''));
}

/* ---------- Roller ---------- */

function yonetim_roller(): void
{
    $u = yonetim_erisim('rol_yonet');
    yonetim_sayfa('roller', ['baslik' => 'Roller', 'u' => $u, 'roller' => roller(true), 'sayilar' => rol_uye_sayilari()]);
}

/** Rol ekle / düzenle. ?kopya=<anahtar> yeni rolü bir rolün izinleriyle başlatır. */
function yonetim_rol(string $id = ''): void
{
    $u = yonetim_erisim('rol_yonet');
    $r = null;
    if ($id !== '') {
        foreach (roller(true) as $x) {
            if ((int) $x['id'] === (int) $id) {
                $r = $x;
            }
        }
        $r ?? bulunamadi('Rol bulunamadı.');
    }
    $kopya = $r ? null : (roller()[girdi('kopya')] ?? null);
    $veri = $r ?? ['anahtar' => '', 'ad' => $kopya ? $kopya['ad'] . ' (kopya)' : '', 'aciklama' => '', 'renk' => $kopya['renk'] ?? 'teal',
        'yetkiler' => $kopya['yetkiler'] ?? varsayilan_yetkiler('uye'), 'sistem' => 0];
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $veri['ad'] = trim(mb_substr((string) preg_replace('/\s+/u', ' ', girdi('ad')), 0, 60));
        $veri['aciklama'] = trim(mb_substr((string) preg_replace('/\s+/u', ' ', girdi('aciklama')), 0, 255));
        $veri['renk'] = array_key_exists(girdi('renk'), ROL_RENKLERI) ? girdi('renk') : 'slate';
        $secilen = array_values(array_intersect(tum_yetkiler(), array_map('strval', (array) ($_POST['yetkiler'] ?? []))));
        $veri['yetkiler'] = $r && $r['anahtar'] === 'yonetici' ? tum_yetkiler() : $secilen;
        if (!$r) {
            $veri['anahtar'] = str_replace('-', '_', slug(girdi('anahtar') !== '' ? girdi('anahtar') : $veri['ad'], 30));
        }
        if (mb_strlen($veri['ad']) < 2) {
            $hatalar['ad'] = 'Rol adı en az 2 karakter olmalı.';
        } elseif (deger('SELECT id FROM roller WHERE ad = ?' . ($r ? ' AND id <> ' . (int) $r['id'] : ''), [$veri['ad']])) {
            $hatalar['ad'] = 'Bu adda bir rol zaten var.';
        }
        if (!$r && !preg_match('/^[a-z][a-z0-9_]{1,29}$/', $veri['anahtar'])) {
            $hatalar['anahtar'] = 'Anahtar harfle başlamalı; yalnızca küçük harf, rakam ve alt çizgi içerebilir.';
        } elseif (!$r && deger('SELECT id FROM roller WHERE anahtar = ?', [$veri['anahtar']])) {
            $hatalar['anahtar'] = 'Bu anahtar başka bir rolde kullanılıyor.';
        }
        if (!$hatalar) {
            $kayit = ['ad' => $veri['ad'], 'aciklama' => $veri['aciklama'], 'renk' => $veri['renk'], 'yetkiler' => json_encode($veri['yetkiler'])];
            if ($r) {
                $eklenen = array_diff($veri['yetkiler'], $r['yetkiler']);
                $cikan = array_diff($r['yetkiler'], $veri['yetkiler']);
                $degisen = [];
                foreach (['ad' => 'ad', 'aciklama' => 'açıklama', 'renk' => 'renk'] as $alan => $etiket) {
                    if ((string) $r[$alan] !== (string) $kayit[$alan]) {
                        $degisen[] = $etiket;
                    }
                }
                if ($eklenen) {
                    $degisen[] = '+' . implode(', +', $eklenen);
                }
                if ($cikan) {
                    $degisen[] = '−' . implode(', −', $cikan);
                }
                guncelle('roller', (int) $r['id'], $kayit);
                if ($degisen) {
                    yonetim_kaydet($u, 'rol_guncelle', 'rol', (int) $r['id'], '"' . $veri['ad'] . '" — ' . implode('; ', $degisen));
                }
                flas('basari', '"' . $veri['ad'] . '" rolü kaydedildi.');
                $rid = (int) $r['id'];
            } else {
                $rid = ekle('roller', $kayit + ['anahtar' => $veri['anahtar'], 'sistem' => 0, 'sira' => 50]);
                yonetim_kaydet($u, 'rol_ekle', 'rol', $rid, '"' . $veri['ad'] . '" (' . $veri['anahtar'] . ') — ' . count($veri['yetkiler']) . ' izin');
                flas('basari', '"' . $veri['ad'] . '" rolü eklendi. Üyelere Üyeler bölümünden atayabilirsiniz.');
            }
            yonlendir(url('/yonetim/roller') . '#rol-' . $rid);
        }
    }
    $uyeSayisi = $r ? (int) deger('SELECT COUNT(*) FROM kullanicilar WHERE rol = ?', [$r['anahtar']]) : 0;
    yonetim_sayfa('rol', ['baslik' => $r ? $r['ad'] . ' rolü' : 'Yeni rol', 'u' => $u, 'r' => $r, 'veri' => $veri, 'hatalar' => $hatalar, 'uye_sayisi' => $uyeSayisi, 'kopya' => $kopya]);
}

/** Özel rolü siler; üyeleri seçilen role taşınır. Yerleşik roller silinemez. */
function yonetim_rol_sil(string $id): void
{
    $u = yonetim_erisim('rol_yonet');
    $r = null;
    foreach (roller(true) as $x) {
        if ((int) $x['id'] === (int) $id) {
            $r = $x;
        }
    }
    if (!$r) {
        bulunamadi('Rol bulunamadı.');
    }
    if ((int) $r['sistem'] === 1) {
        flas('hata', 'Yerleşik roller silinemez; izinlerini düzenleyebilirsiniz.');
        yonlendir(url('/yonetim/rol/' . $r['id']));
    }
    $hedefler = array_filter(roller(), fn($x) => $x['anahtar'] !== $r['anahtar'] && $x['anahtar'] !== 'yonetici');
    $uyeSayisi = (int) deger('SELECT COUNT(*) FROM kullanicilar WHERE rol = ?', [$r['anahtar']]);
    $hata = '';
    if (istek_yontemi() === 'POST') {
        $hedef = girdi('hedef', 'uye');
        if (!isset($hedefler[$hedef])) {
            $hata = 'Üyelerin taşınacağı rolü seçin.';
        } else {
            islem(function () use ($r, $hedef) {
                sorgu('UPDATE kullanicilar SET rol = ? WHERE rol = ?', [$hedef, $r['anahtar']]);
                sorgu('DELETE FROM roller WHERE id = ?', [$r['id']]);
            });
            $not = $uyeSayisi ? $uyeSayisi . ' üye "' . $hedefler[$hedef]['ad'] . '" rolüne taşındı' : '';
            yonetim_kaydet($u, 'rol_sil', 'rol', (int) $r['id'], '"' . $r['ad'] . '"' . ($not !== '' ? ' — ' . $not : ''));
            flas('basari', '"' . $r['ad'] . '" rolü silindi.' . ($not !== '' ? ' ' . $not . '.' : ''));
            yonlendir(url('/yonetim/roller'));
        }
    }
    yonetim_sayfa('rol-sil', ['baslik' => 'Rolü sil', 'u' => $u, 'r' => $r, 'hedefler' => $hedefler, 'uye_sayisi' => $uyeSayisi, 'hata' => $hata]);
}

/* ---------- Site ayarları ---------- */

/** Ayar anahtarı => [form alanı, kayıttaki adı] (form alan adlarında nokta kullanılmaz: PHP onları alt çizgiye çevirir) */
const AYAR_ALANLARI = [
    'site.ad' => ['site_ad', 'Site adı'], 'site.aciklama' => ['site_aciklama', 'Site açıklaması'],
    'duyuru.metin' => ['duyuru_metin', 'Duyuru metni'], 'duyuru.adres' => ['duyuru_adres', 'Duyuru bağlantısı'], 'duyuru.tur' => ['duyuru_tur', 'Duyuru türü'],
    'uyelik.kayit_acik' => ['kayit_acik', 'Yeni üye kaydı'], 'bakim.acik' => ['bakim_acik', 'Bakım modu'], 'bakim.mesaj' => ['bakim_mesaj', 'Bakım mesajı'],
    'kurallar.metin' => ['kurallar_metin', 'Topluluk kuralları'], 'eposta.gonderen_ad' => ['gonderen_ad', 'E-posta gönderen adı'],
    'api.acik' => ['api_acik', 'Geliştirici API'],
    'etiket.acik' => ['etiket_acik', 'Etiket sistemi'], 'etiket.robots' => ['etiket_robots', 'Etiket sayfaları robots'],
    'kayit.eposta_onay' => ['kayit_eposta_onay', 'Kayıtta e-posta onayı'], 'kayit.turnstile' => ['kayit_turnstile', 'Cloudflare Turnstile'], 'kayit.turnstile_giris' => ['kayit_turnstile_giris', 'Turnstile: giriş formu'],
    'kayit.turnstile_site' => ['turnstile_site', 'Turnstile site anahtarı'], 'kayit.turnstile_gizli' => ['turnstile_gizli', 'Turnstile gizli anahtarı'],
    'kayit.soru' => ['kayit_soru', 'Kayıt sorusu'], 'kayit.sorular' => ['kayit_sorular', 'Kayıt soruları'],
    'telegram.acik' => ['telegram_acik', 'Telegram bildirimleri'], 'telegram.token' => ['telegram_token', 'Telegram bot jetonu'],
    'telegram.sohbet' => ['telegram_sohbet', 'Telegram sohbet kimliği'], 'telegram.gonderi' => ['telegram_gonderi', 'Telegram: yeni gönderi'],
    'telegram.uye' => ['telegram_uye', 'Telegram: yeni üye'], 'telegram.bot_icerik' => ['telegram_bot_icerik', 'Telegram: bot içerikleri'],
];
/** Panelde geri gösterilmeyen gizli ayarlar: boş bırakılırsa eski değer korunur, "sil" kutusu temizler */
const GIZLI_AYARLAR = ['kayit.turnstile_gizli', 'telegram.token'];

/** Yapıştırılan anahtar / kimliklerden boşlukları ve görünmez karakterleri (NBSP, sıfır genişlikli boşluk, BOM) atar */
function anahtar_temizle(string $s): string
{
    return (string) preg_replace('/[\s\x{00A0}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+/u', '', $s);
}

function yonetim_ayarlar(): void
{
    $u = yonetim_erisim('ayar_yonet');
    $mevcut = [
        'site.ad' => (string) ayar('site.ad', 'Forum'), 'site.aciklama' => (string) ayar('site.aciklama', ''),
        'duyuru.metin' => (string) ayar('duyuru.metin', ''), 'duyuru.adres' => (string) ayar('duyuru.adres', ''),
        'duyuru.tur' => isset(DUYURU_STILLERI[(string) ayar('duyuru.tur', '')]) ? (string) ayar('duyuru.tur') : 'bilgi',
        'uyelik.kayit_acik' => kayit_acik(), 'bakim.acik' => bakim_acik(), 'bakim.mesaj' => (string) ayar('bakim.mesaj', ''),
        'kurallar.metin' => (string) ayar('kurallar.metin', ''), 'eposta.gonderen_ad' => (string) ayar('eposta.gonderen_ad', ''),
        'etiket.acik' => etiket_acik(), 'etiket.robots' => etiket_robots(), 'api.acik' => api_acik(),
        'kayit.eposta_onay' => kayit_eposta_onayi(), 'kayit.turnstile' => (bool) ayar('kayit.turnstile', false), 'kayit.turnstile_giris' => (bool) ayar('kayit.turnstile_giris', false),
        'kayit.turnstile_site' => (string) ayar('kayit.turnstile_site', ''), 'kayit.turnstile_gizli' => (string) ayar('kayit.turnstile_gizli', ''),
        'kayit.soru' => (bool) ayar('kayit.soru', false), 'kayit.sorular' => (string) ayar('kayit.sorular', ''),
        'telegram.acik' => (bool) ayar('telegram.acik', false), 'telegram.token' => (string) ayar('telegram.token', ''),
        'telegram.sohbet' => (string) ayar('telegram.sohbet', ''), 'telegram.gonderi' => (bool) ayar('telegram.gonderi', true),
        'telegram.uye' => (bool) ayar('telegram.uye', true), 'telegram.bot_icerik' => (bool) ayar('telegram.bot_icerik', false),
    ];
    $veri = $mevcut;
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $tekSatir = fn(string $a) => trim((string) preg_replace('/\s+/u', ' ', girdi($a)));
        $cokSatir = fn(string $a) => trim(str_replace(["\r\n", "\r"], "\n", (string) ($_POST[$a] ?? '')));
        $veri = [
            'site.ad' => $tekSatir('site_ad'), 'site.aciklama' => $tekSatir('site_aciklama'),
            'duyuru.metin' => $tekSatir('duyuru_metin'), 'duyuru.adres' => trim(girdi('duyuru_adres')),
            'duyuru.tur' => isset(DUYURU_STILLERI[girdi('duyuru_tur')]) ? girdi('duyuru_tur') : 'bilgi',
            'uyelik.kayit_acik' => !empty($_POST['kayit_acik']), 'bakim.acik' => !empty($_POST['bakim_acik']),
            'bakim.mesaj' => $cokSatir('bakim_mesaj'), 'kurallar.metin' => $cokSatir('kurallar_metin'),
            'eposta.gonderen_ad' => $tekSatir('gonderen_ad'),
            'etiket.acik' => !empty($_POST['etiket_acik']), 'api.acik' => !empty($_POST['api_acik']),
            'etiket.robots' => array_key_exists(girdi('etiket_robots'), ETIKET_ROBOTS_SECENEKLERI) ? girdi('etiket_robots') : $mevcut['etiket.robots'],
            'kayit.eposta_onay' => !empty($_POST['kayit_eposta_onay']), 'kayit.turnstile' => !empty($_POST['kayit_turnstile']), 'kayit.turnstile_giris' => !empty($_POST['kayit_turnstile_giris']),
            'kayit.turnstile_site' => anahtar_temizle(girdi('turnstile_site')), 'kayit.turnstile_gizli' => $mevcut['kayit.turnstile_gizli'],
            'kayit.soru' => !empty($_POST['kayit_soru']), 'kayit.sorular' => $cokSatir('kayit_sorular'),
            'telegram.acik' => !empty($_POST['telegram_acik']), 'telegram.token' => $mevcut['telegram.token'],
            'telegram.sohbet' => anahtar_temizle(girdi('telegram_sohbet')), 'telegram.gonderi' => !empty($_POST['telegram_gonderi']),
            'telegram.uye' => !empty($_POST['telegram_uye']), 'telegram.bot_icerik' => !empty($_POST['telegram_bot_icerik']),
        ];
        foreach (GIZLI_AYARLAR as $g) {
            $alanAdi = AYAR_ALANLARI[$g][0];
            if (!empty($_POST[$alanAdi . '_sil'])) {
                $veri[$g] = '';
            } elseif (anahtar_temizle((string) ($_POST[$alanAdi] ?? '')) !== '') {
                $veri[$g] = anahtar_temizle((string) $_POST[$alanAdi]);
            }
        }
        // Kapalı bölümün alanları kaydı engellemesin: tarayıcı otomatik doldurması (ör. kullanıcı adı) gibi geçersiz değerler
        // bölüm kapalıyken yok sayılır, eski değer korunur. Bölüm açılınca alanlar her zamanki gibi doğrulanır.
        $gecersizse = [
            'telegram.acik' => ['telegram.sohbet' => '/^(-?\d{3,20}|@[A-Za-z0-9_]{5,32})$/', 'telegram.token' => '/^\d{5,15}:[A-Za-z0-9_-]{20,80}$/'],
            'kayit.turnstile' => ['kayit.turnstile_site' => '/^[A-Za-z0-9_-]{10,120}$/'],
        ];
        foreach ($gecersizse as $acik => $alanlar) {
            if (!$veri[$acik] && !($acik === 'kayit.turnstile' && $veri['kayit.turnstile_giris'])) {
                foreach ($alanlar as $a => $desen) {
                    if ($veri[$a] !== '' && !preg_match($desen, $veri[$a])) {
                        $veri[$a] = $mevcut[$a];
                    }
                }
            }
        }
        $uzunluk = ['site.ad' => 60, 'site.aciklama' => 200, 'duyuru.metin' => 240, 'duyuru.adres' => 255, 'bakim.mesaj' => 500, 'kurallar.metin' => 12000, 'eposta.gonderen_ad' => 60,
            'kayit.turnstile_site' => 120, 'kayit.turnstile_gizli' => 200, 'kayit.sorular' => 4000, 'telegram.token' => 120, 'telegram.sohbet' => 60];
        foreach ($uzunluk as $a => $n) {
            if (mb_strlen($veri[$a]) > $n) {
                $hatalar[$a] = 'En fazla ' . number_format($n, 0, ',', '.') . ' karakter olabilir (şu an ' . number_format(mb_strlen($veri[$a]), 0, ',', '.') . ').';
            }
        }
        if (!isset($hatalar['site.ad']) && mb_strlen($veri['site.ad']) < 2) {
            $hatalar['site.ad'] = 'Site adı en az 2 karakter olmalı.';
        }
        if (!isset($hatalar['site.aciklama']) && $veri['site.aciklama'] === '') {
            $hatalar['site.aciklama'] = 'Kısa bir açıklama yazın; arama sonuçlarında ve anasayfada görünür.';
        }
        $adres = $veri['duyuru.adres'];
        if ($adres !== '' && !isset($hatalar['duyuru.adres'])) {
            $siteIci = preg_match('#^/(?!/)[^\s]*$#', $adres);
            $dis = filter_var($adres, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $adres);
            if (!$siteIci && !$dis) {
                $hatalar['duyuru.adres'] = 'Site içi bir yol (ör. /kurallar) ya da https:// ile başlayan bir adres girin.';
            }
        }
        if ($veri['kayit.turnstile'] || $veri['kayit.turnstile_giris']) {
            if ($veri['kayit.turnstile_site'] === '') {
                $hatalar['kayit.turnstile_site'] = 'Turnstile açıkken site anahtarını (site key) girin.';
            }
            if ($veri['kayit.turnstile_gizli'] === '') {
                $hatalar['kayit.turnstile_gizli'] = 'Turnstile açıkken gizli anahtarı (secret key) girin.';
            }
        }
        if ($veri['kayit.turnstile_site'] !== '' && !isset($hatalar['kayit.turnstile_site']) && !preg_match('/^[A-Za-z0-9_-]{10,120}$/', $veri['kayit.turnstile_site'])) {
            $hatalar['kayit.turnstile_site'] = 'Site anahtarı yalnızca harf, rakam, - ve _ içerir (ör. 0x4AAAAAAA…).';
        }
        if ($veri['kayit.sorular'] !== '' && !isset($hatalar['kayit.sorular'])) {
            $gecerli = count(kayit_sorulari($veri['kayit.sorular']));
            $dolu = count(array_filter(preg_split('/\R/u', $veri['kayit.sorular']), fn($x) => trim($x) !== ''));
            if ($gecerli < $dolu) {
                $hatalar['kayit.sorular'] = 'Her satır "Soru = cevap" biçiminde olmalı; ' . ($dolu - $gecerli) . ' satır okunamadı.';
            }
        }
        if ($veri['kayit.soru'] && !kayit_sorulari($veri['kayit.sorular'])) {
            $hatalar['kayit.sorular'] ??= 'Soru – cevap açıkken en az bir soru yazın.';
        }
        if ($veri['telegram.token'] !== '' && !isset($hatalar['telegram.token']) && !preg_match('/^\d{5,15}:[A-Za-z0-9_-]{20,80}$/', $veri['telegram.token'])) {
            $hatalar['telegram.token'] = 'Bot jetonu "123456789:AA…" biçiminde olmalı (BotFather verir).';
        }
        if ($veri['telegram.sohbet'] !== '' && !isset($hatalar['telegram.sohbet']) && !preg_match('/^(-?\d{3,20}|@[A-Za-z0-9_]{5,32})$/', $veri['telegram.sohbet'])) {
            $hatalar['telegram.sohbet'] = 'Sohbet kimliği sayı (ör. -1001234567890) ya da @kanaladi olmalı.';
        }
        if ($veri['telegram.acik']) {
            if ($veri['telegram.token'] === '') {
                $hatalar['telegram.token'] ??= 'Bildirimler açıkken bot jetonunu girin.';
            }
            if ($veri['telegram.sohbet'] === '') {
                $hatalar['telegram.sohbet'] ??= 'Bildirimler açıkken sohbet kimliğini girin.';
            }
        }
        if ($adres !== '' && $veri['duyuru.metin'] === '' && !isset($hatalar['duyuru.adres'])) {
            $hatalar['duyuru.metin'] = 'Bağlantı verdiyseniz duyuru metnini de yazın (metin boşken bant görünmez).';
        }
        if (!$hatalar) {
            $degisen = array_filter($veri, fn($v, $a) => $v !== $mevcut[$a], ARRAY_FILTER_USE_BOTH);
            if (!$degisen) {
                flas('bilgi', 'Değişiklik yapılmadı.');
                yonlendir(url('/yonetim/ayarlar'));
            }
            ayarlari_kaydet($degisen);
            if (array_key_exists('bakim.acik', $degisen)) {
                yonetim_kaydet($u, $veri['bakim.acik'] ? 'bakim_ac' : 'bakim_kapat', 'sistem', null);
                unset($degisen['bakim.acik']);
            }
            if ($degisen) {
                $adlar = array_map(fn($a) => AYAR_ALANLARI[$a][1] . (is_bool($veri[$a]) ? ($veri[$a] ? ' (açık)' : ' (kapalı)') : (in_array($a, GIZLI_AYARLAR, true) ? ($veri[$a] === '' ? ' (silindi)' : ' (değişti)') : '')), array_keys($degisen));
                yonetim_kaydet($u, 'ayar_guncelle', 'sistem', null, implode(', ', $adlar));
            }
            flas('basari', 'Ayarlar kaydedildi.' . ($veri['bakim.acik'] && !$mevcut['bakim.acik'] ? ' Bakım modu açık: siteyi şu an yalnızca ekip görebiliyor.' : ''));
            yonlendir(url('/yonetim/ayarlar'));
        }
    }
    yonetim_sayfa('ayarlar', ['baslik' => 'Site ayarları', 'u' => $u, 'veri' => $veri, 'hatalar' => $hatalar]);
}

/** Kayıtlı Telegram ayarlarıyla deneme mesajı */
function yonetim_test_telegram(): void
{
    $u = yonetim_erisim('ayar_yonet');
    if (!sinir_kontrol('test-telegram:' . $u['id'], 10, 3600)) {
        flas('hata', 'Son bir saatte çok fazla deneme mesajı gönderildi. Biraz sonra tekrar deneyin.');
        yonlendir(url('/yonetim/ayarlar') . '#telegram');
    }
    if ((string) ayar('telegram.token', '') === '' || (string) ayar('telegram.sohbet', '') === '') {
        flas('hata', 'Önce bot jetonunu ve sohbet kimliğini kaydedin.');
        yonlendir(url('/yonetim/ayarlar') . '#telegram');
    }
    [$tamam, $hata] = telegram_gonder('✅ <b>' . telegram_kacis((string) ayar('site.ad', 'Forum')) . "</b>\nTelegram bildirimleri çalışıyor. Bu bir deneme mesajıdır.");
    yonetim_kaydet($u, 'test_telegram', 'sistem', null, $tamam ? 'Gönderildi' : 'Gönderilemedi');
    flas($tamam ? 'basari' : 'hata', $tamam ? 'Deneme mesajı Telegram’a gönderildi.' : 'Mesaj gönderilemedi: ' . $hata);
    yonlendir(url('/yonetim/ayarlar') . '#telegram');
}

/** Yöneticinin kendi adresine deneme e-postası (ayar.php'deki e-posta yapılandırmasını sınamak için) */
function yonetim_test_posta(): void
{
    $u = yonetim_erisim('ayar_yonet');
    if (!sinir_kontrol('test-posta:' . $u['id'], 5, 3600)) {
        flas('hata', 'Son bir saatte çok fazla test e-postası gönderildi. Biraz sonra tekrar deneyin.');
        yonlendir(url('/yonetim/ayarlar') . '#eposta');
    }
    $tamam = eposta_gonder($u['eposta'], ayar('site.ad') . ' test e-postası', 'deneme', ['u' => $u, 'yontem' => (string) ayar('eposta.yontem', 'mail')]);
    yonetim_kaydet($u, 'test_posta', 'sistem', null, $tamam ? 'Gönderildi' : 'Gönderilemedi');
    if ($tamam) {
        flas('basari', 'Test e-postası ' . $u['eposta'] . ' adresine gönderildi. Birkaç dakika içinde gelmezse gereksiz (spam) klasörüne bakın.');
    } else {
        flas('hata', 'Test e-postası gönderilemedi. Sunucudaki ayar.php dosyasında e-posta bilgilerini ve PHP hata günlüğünü kontrol edin.');
    }
    yonlendir(url('/yonetim/ayarlar') . '#eposta');
}

/* ---------- Menüler (üst menü + alt bilgi) ---------- */

/** Formdan gelen bir bağlantı satırı; boş satır null döner */
function yonetim_menu_satiri(mixed $s, bool $ust): ?array
{
    if (!is_array($s)) {
        return null;
    }
    $tek = fn(string $a) => trim((string) preg_replace('/\s+/u', ' ', is_string($s[$a] ?? null) ? $s[$a] : ''));
    $tur = $ust && ($s['tur'] ?? '') === 'forumlar' ? 'forumlar' : 'baglanti';
    $o = ['tur' => $tur, 'ad' => $tek('ad'), 'adres' => $tur === 'forumlar' ? '/forumlar' : $tek('adres'), 'ikon' => $tek('ikon'), 'gorunurluk' => $tek('gorunurluk'), 'yeni_sekme' => !empty($s['yeni_sekme'])];
    if ($tur === 'baglanti' && $o['ad'] === '' && $o['adres'] === '') {
        return null;
    }
    $o = menu_ogesi($o);
    if (!$ust) {
        unset($o['tur'], $o['ikon']);
    }
    return $o;
}

/** Bağlantı satırını doğrular; hataları $hatalar[$on . '.ad' | '.adres'] içine yazar */
function yonetim_menu_dogrula(array $o, string $on, array &$hatalar, int $enUzun = 40): void
{
    if ($o['ad'] === '') {
        $hatalar[$on . '.ad'] = 'Bağlantı metnini yazın.';
    } elseif (mb_strlen($o['ad']) > $enUzun) {
        $hatalar[$on . '.ad'] = 'En fazla ' . $enUzun . ' karakter olabilir' . ($enUzun < 40 ? ' (başlığa sığması için).' : '.');
    }
    if (($o['tur'] ?? 'baglanti') === 'baglanti') {
        if ($o['adres'] === '') {
            $hatalar[$on . '.adres'] = 'Adresi yazın.';
        } elseif (mb_strlen($o['adres']) > 255 || !menu_adres_gecerli($o['adres'])) {
            $hatalar[$on . '.adres'] = menu_liste_parametresi($o['adres']) ? 'Sıralama / giriş parametresi (?sirala=, ?tur=, ?donus=) içeren adresler kullanılamaz.' : 'Site içi bir yol (ör. /kurallar) ya da https:// ile başlayan bir adres girin.';
        }
    }
}

function yonetim_menuler(): void
{
    $u = yonetim_erisim('menu_yonet');
    $ust = ust_menu();
    $alt = array_map(fn($s) => ['baslik' => $s['baslik'], 'baglantilar' => array_map(fn($o) => array_diff_key($o, ['tur' => 1, 'ikon' => 1]), $s['baglantilar'])], alt_menu());
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        if (girdi('islem') === 'varsayilan') {
            sorgu("DELETE FROM ayarlar WHERE anahtar IN ('menu.ust', 'menu.alt')");
            yonetim_kaydet($u, 'menu_sifirla', 'sistem', null);
            flas('basari', 'Menüler varsayılan hâline döndürüldü.');
            yonlendir(url('/yonetim/menuler'));
        }
        $eskiUst = $ust;
        $eskiAlt = $alt;
        $ust = array_values(array_filter(array_map(fn($s) => yonetim_menu_satiri($s, true), array_values((array) ($_POST['ust'] ?? []))), fn($o) => $o !== null));
        $alt = [];
        foreach (array_values((array) ($_POST['alt'] ?? [])) as $sutun) {
            if (!is_array($sutun)) {
                continue;
            }
            $baslik = trim((string) preg_replace('/\s+/u', ' ', is_string($sutun['baslik'] ?? null) ? $sutun['baslik'] : ''));
            $baglantilar = array_values(array_filter(array_map(fn($s) => yonetim_menu_satiri($s, false), array_values((array) ($sutun['b'] ?? []))), fn($o) => $o !== null));
            if ($baslik === '' && !$baglantilar) {
                continue;
            }
            $alt[] = ['baslik' => $baslik, 'baglantilar' => $baglantilar];
        }
        if (!$ust) {
            $hatalar['ust'] = 'Üst menüde en az bir bağlantı olmalı.';
        } elseif (count($ust) > MENU_UST_EN_COK) {
            $hatalar['ust'] = 'Üst menüde en fazla ' . MENU_UST_EN_COK . ' öğe olabilir; fazlası başlığa sığmaz.';
        }
        if (count(array_filter($ust, fn($o) => $o['tur'] === 'forumlar')) > 1) {
            $hatalar['ust'] = 'Forumlar açılır menüsü yalnızca bir kez eklenebilir.';
        }
        foreach ($ust as $i => $o) {
            yonetim_menu_dogrula($o, 'ust.' . $i, $hatalar, MENU_UST_AD_EN_UZUN);
        }
        if (count($alt) > MENU_ALT_SUTUN_EN_COK) {
            $hatalar['alt'] = 'Alt bilgide en fazla ' . MENU_ALT_SUTUN_EN_COK . ' sütun olabilir.';
        }
        foreach ($alt as $c => $s) {
            if ($s['baslik'] === '') {
                $hatalar['alt.' . $c . '.baslik'] = 'Sütun başlığını yazın.';
            } elseif (mb_strlen($s['baslik']) > 40) {
                $hatalar['alt.' . $c . '.baslik'] = 'En fazla 40 karakter olabilir.';
            }
            if (!$s['baglantilar']) {
                $hatalar['alt.' . $c . '.baslik'] ??= 'Bu sütuna en az bir bağlantı ekleyin ya da sütunu kaldırın.';
            } elseif (count($s['baglantilar']) > MENU_ALT_BAGLANTI_EN_COK) {
                $hatalar['alt.' . $c . '.baslik'] ??= 'Bir sütunda en fazla ' . MENU_ALT_BAGLANTI_EN_COK . ' bağlantı olabilir.';
            }
            foreach ($s['baglantilar'] as $i => $o) {
                yonetim_menu_dogrula($o, 'alt.' . $c . '.' . $i, $hatalar);
            }
        }
        if (!$hatalar) {
            $degisen = array_filter(['menu.ust' => $ust !== $eskiUst ? $ust : null, 'menu.alt' => $alt !== $eskiAlt ? $alt : null], fn($v) => $v !== null);
            if (!$degisen) {
                flas('bilgi', 'Değişiklik yapılmadı.');
                yonlendir(url('/yonetim/menuler'));
            }
            ayarlari_kaydet($degisen);
            yonetim_kaydet($u, 'menu_guncelle', 'sistem', null, implode(', ', array_map(fn($a) => $a === 'menu.ust' ? 'Üst menü' : 'Alt bilgi', array_keys($degisen))));
            flas('basari', 'Menüler kaydedildi.');
            yonlendir(url('/yonetim/menuler'));
        }
    }
    yonetim_sayfa('menuler', ['baslik' => 'Menüler', 'u' => $u, 'ust' => $ust, 'alt' => $alt, 'hatalar' => $hatalar]);
}

/* ---------- Geliştirme notları ---------- */

/** Geliştirme notları: liste + ekle / düzenle / sil (ayar_yonet). Düzenlenecek not ?duzenle=ID ile seçilir. */
function yonetim_notlar(): void
{
    $u = yonetim_erisim('ayar_yonet');
    $hatalar = [];
    $veri = ['id' => 0, 'tarih' => date('Y-m-d'), 'baslik' => '', 'icerik' => ''];
    if (istek_yontemi() === 'POST') {
        $id = (int) girdi('id');
        if (girdi('islem') === 'sil') {
            if ($n = tek('SELECT id, baslik FROM gelistirme_notlari WHERE id = ?', [$id])) {
                sorgu('DELETE FROM gelistirme_notlari WHERE id = ?', [$id]);
                yonetim_kaydet($u, 'not_sil', 'sistem', $id, '"' . $n['baslik'] . '"');
                flas('basari', 'Not silindi.');
            }
            yonlendir(url('/yonetim/gelistirme-notlari'));
        }
        $veri = ['id' => $id, 'tarih' => girdi('tarih'), 'baslik' => trim((string) preg_replace('/\s+/u', ' ', girdi('baslik'))),
            'icerik' => trim(str_replace(["\r\n", "\r"], "\n", (string) ($_POST['icerik'] ?? '')))];
        $t = DateTime::createFromFormat('!Y-m-d', $veri['tarih']);
        if (!$t || $t->format('Y-m-d') !== $veri['tarih']) {
            $hatalar['tarih'] = 'Geçerli bir tarih seçin.';
        }
        if (mb_strlen($veri['baslik']) < 3 || mb_strlen($veri['baslik']) > 190) {
            $hatalar['baslik'] = 'Başlık 3 – 190 karakter olmalı.';
        }
        if (mb_strlen($veri['icerik']) < 10 || mb_strlen($veri['icerik']) > 20000) {
            $hatalar['icerik'] = 'Not 10 – 20.000 karakter olmalı.';
        }
        if ($id && !deger('SELECT 1 FROM gelistirme_notlari WHERE id = ?', [$id])) {
            bulunamadi();
        }
        if (!$hatalar) {
            $satir = ['tarih' => $veri['tarih'], 'baslik' => $veri['baslik'], 'icerik' => $veri['icerik'], 'icerik_html' => markdown($veri['icerik'])];
            if ($id) {
                guncelle('gelistirme_notlari', $id, $satir);
                yonetim_kaydet($u, 'not_guncelle', 'sistem', $id, '"' . $veri['baslik'] . '"');
                flas('basari', 'Not güncellendi.');
            } else {
                $id = (int) ekle('gelistirme_notlari', $satir);
                yonetim_kaydet($u, 'not_ekle', 'sistem', $id, '"' . $veri['baslik'] . '"');
                flas('basari', 'Not eklendi. Geliştirme notları sayfasında görünüyor.');
            }
            yonlendir(url('/yonetim/gelistirme-notlari'));
        }
    } elseif (($duzenle = (int) girdi('duzenle')) > 0) {
        $veri = tek('SELECT id, tarih, baslik, icerik FROM gelistirme_notlari WHERE id = ?', [$duzenle]) ?? bulunamadi('Not bulunamadı.');
    }
    $notlar = hepsi('SELECT id, tarih, baslik FROM gelistirme_notlari ORDER BY tarih DESC, id ASC');
    yonetim_sayfa('gelistirme-notlari', ['baslik' => 'Geliştirme notları', 'u' => $u, 'veri' => $veri, 'hatalar' => $hatalar, 'notlar' => $notlar]);
}

/* ---------- Önbellek ve hız ---------- */

/** Panelde gösterilen önbellek ayarları: çalışan değerler onbellek/ayar.php'den, dosya yoksa veritabanındaki yedekten */
function onbellek_panel_ayarlari(): array
{
    if (is_file(onbellek_klasor() . '/ayar.php')) {
        $a = onbellek_ayar();
        $r = $a['redis'];
        return ['acik' => (bool) $a['acik'], 'tur' => (string) $a['tur'], 'sure' => (int) $a['sure'], 'redis_sunucu' => (string) $r['sunucu'], 'redis_port' => (int) $r['port'],
            'redis_sifre' => (string) $r['sifre'], 'redis_vt' => (int) $r['vt'], 'redis_onek' => (string) $r['onek'], 'css_gom' => (bool) ayar('performans.css_gom', true), 'inter' => (bool) ayar('performans.inter', false)];
    }
    return [
        'acik' => false, 'tur' => (string) ayar('onbellek.tur', 'dosya'), 'sure' => (int) ayar('onbellek.sure', 600),
        'redis_sunucu' => (string) ayar('onbellek.redis_sunucu', '127.0.0.1'), 'redis_port' => (int) ayar('onbellek.redis_port', 6379),
        'redis_sifre' => (string) ayar('onbellek.redis_sifre', ''), 'redis_vt' => (int) ayar('onbellek.redis_vt', 0),
        'redis_onek' => (string) ayar('onbellek.redis_onek', 'forum:'), 'css_gom' => (bool) ayar('performans.css_gom', true), 'inter' => (bool) ayar('performans.inter', false),
    ];
}

/** Panel ayarlarından onbellek/ayar.php dizisi */
function onbellek_dosya_ayari(array $v): array
{
    return ['acik' => $v['acik'], 'tur' => $v['tur'], 'sure' => $v['sure'],
        'redis' => ['sunucu' => $v['redis_sunucu'], 'port' => $v['redis_port'], 'sifre' => $v['redis_sifre'], 'vt' => $v['redis_vt'], 'onek' => $v['redis_onek']]];
}

/** Redis bağlantı sınaması: null = başarılı, aksi hâlde hata metni */
function onbellek_redis_sina(array $v): ?string
{
    try {
        $r = onbellek_redis(['sunucu' => $v['redis_sunucu'], 'port' => $v['redis_port'], 'sifre' => $v['redis_sifre'], 'vt' => $v['redis_vt']]);
        return $r && $r->ping() ? null : 'Redis yanıt vermedi.';
    } catch (Throwable $e) {
        return mb_substr($e->getMessage(), 0, 200);
    }
}

function yonetim_onbellek(): void
{
    $u = yonetim_erisim('ayar_yonet');
    $mevcut = onbellek_panel_ayarlari();
    $veri = $mevcut;
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $islem = girdi('islem');
        if ($islem === 'temizle') {
            onbellek_temizle();
            yonetim_kaydet($u, 'onbellek_temizle', 'sistem', null);
            flas('basari', $mevcut['tur'] === 'nginx' ? 'Önbellek temizlendi. Nginx önbelleğindeki sayfalar süreleri dolunca yenilenir.' : 'Sayfa önbelleği temizlendi.');
            yonlendir(url('/yonetim/onbellek'));
        }
        if ($islem === 'sina') {
            $hata = onbellek_redis_sina($mevcut);
            flas($hata ? 'hata' : 'basari', $hata ? 'Redis bağlantısı kurulamadı: ' . $hata : 'Redis bağlantısı başarılı.');
            yonlendir(url('/yonetim/onbellek'));
        }
        $veri = [
            'acik' => !empty($_POST['onbellek_acik']), 'tur' => isset(ONBELLEK_TURLERI[girdi('onbellek_tur')]) ? girdi('onbellek_tur') : $mevcut['tur'],
            'sure' => (int) girdi('onbellek_sure'), 'redis_sunucu' => trim(girdi('redis_sunucu')), 'redis_port' => (int) girdi('redis_port'),
            'redis_sifre' => $mevcut['redis_sifre'], 'redis_vt' => (int) girdi('redis_vt'), 'redis_onek' => trim(girdi('redis_onek')),
            'css_gom' => !empty($_POST['css_gom']), 'inter' => !empty($_POST['inter']),
        ];
        if (!empty($_POST['redis_sifre_sil'])) {
            $veri['redis_sifre'] = '';
        } elseif (trim((string) ($_POST['redis_sifre'] ?? '')) !== '') {
            $veri['redis_sifre'] = trim((string) $_POST['redis_sifre']);
        }
        if ($veri['sure'] < 30 || $veri['sure'] > 86400) {
            $hatalar['sure'] = 'Süre 30 – 86.400 saniye arasında olmalı.';
        }
        if ($veri['redis_sunucu'] === '' || !preg_match('#^(/[\w./-]+|[A-Za-z0-9.-]{1,253}|\[?[0-9A-Fa-f:]+\]?)$#', $veri['redis_sunucu'])) {
            $hatalar['redis_sunucu'] = 'Sunucu adı, IP adresi ya da soket yolu (ör. /var/run/redis/redis.sock) girin.';
        }
        if ($veri['redis_port'] < 1 || $veri['redis_port'] > 65535) {
            $hatalar['redis_port'] = 'Port 1 – 65535 arasında olmalı.';
        }
        if ($veri['redis_vt'] < 0 || $veri['redis_vt'] > 15) {
            $hatalar['redis_vt'] = 'Veritabanı numarası 0 – 15 arasında olmalı.';
        }
        if (!preg_match('/^[A-Za-z0-9_:.-]{1,40}$/', $veri['redis_onek'])) {
            $hatalar['redis_onek'] = 'Önek yalnızca harf, rakam ve _ : . - içerebilir (en çok 40).';
        }
        if (mb_strlen($veri['redis_sifre']) > 200) {
            $hatalar['redis_sifre'] = 'En fazla 200 karakter olabilir.';
        }
        if (!$hatalar && $veri['acik'] && $veri['tur'] === 'redis' && ($h = onbellek_redis_sina($veri))) {
            $hatalar['redis_sunucu'] = 'Redis bağlantısı kurulamadı: ' . $h;
        }
        if (!$hatalar) {
            onbellek_temizle(); // eski arka uç: geri dönüldüğünde bayat sayfa kalmasın
            if (!onbellek_ayar_dosyasi_yaz(onbellek_dosya_ayari($veri))) {
                $hatalar['acik'] = 'onbellek/ klasörüne yazılamadı. Site klasöründe "onbellek" klasörünü oluşturup PHP kullanıcısına yazma izni verin.';
            } else {
                ayarlari_kaydet(['onbellek.acik' => $veri['acik'], 'onbellek.tur' => $veri['tur'], 'onbellek.sure' => $veri['sure'],
                    'onbellek.redis_sunucu' => $veri['redis_sunucu'], 'onbellek.redis_port' => $veri['redis_port'], 'onbellek.redis_sifre' => $veri['redis_sifre'],
                    'onbellek.redis_vt' => $veri['redis_vt'], 'onbellek.redis_onek' => $veri['redis_onek'], 'performans.css_gom' => $veri['css_gom'], 'performans.inter' => $veri['inter']]);
                onbellek_temizle();
                yonetim_kaydet($u, 'ayar_guncelle', 'sistem', null, 'Önbellek: ' . ($veri['acik'] ? ONBELLEK_TURLERI[$veri['tur']] . ', ' . $veri['sure'] . ' sn' : 'kapalı')
                    . ($veri['redis_sifre'] !== $mevcut['redis_sifre'] ? ', Redis şifresi değişti' : '') . ', CSS ' . ($veri['css_gom'] ? 'satır içi' : 'ayrı dosya') . ', Inter ' . ($veri['inter'] ? 'açık' : 'kapalı'));
                flas('basari', 'Önbellek ayarları kaydedildi ve önbellek temizlendi.');
                yonlendir(url('/yonetim/onbellek'));
            }
        }
    }
    $durum = ['sayfa' => null, 'boyut' => null, 'redis' => null];
    if ($mevcut['tur'] === 'dosya') {
        $durum = onbellek_dosya_istatistik() + $durum;
    } elseif ($mevcut['tur'] === 'redis') {
        try {
            $r = onbellek_redis(['sunucu' => $mevcut['redis_sunucu'], 'port' => $mevcut['redis_port'], 'sifre' => $mevcut['redis_sifre'], 'vt' => $mevcut['redis_vt']]);
            $durum['sayfa'] = $r->sayfa_sayisi($mevcut['redis_onek']);
            $durum['redis'] = true;
        } catch (Throwable) {
            $durum['redis'] = false;
        }
    }
    yonetim_sayfa('onbellek', ['baslik' => 'Önbellek ve hız', 'u' => $u, 'veri' => $veri, 'mevcut' => $mevcut, 'hatalar' => $hatalar, 'durum' => $durum,
        'phpredis' => class_exists('Redis'), 'dosyaYazilir' => is_writable(is_dir(onbellek_klasor()) ? onbellek_klasor() : KOK)]);
}
