<?php
/**
 * Gönderi (tartışma / makale): görüntüleme, oluşturma, düzenleme, silme, moderasyon (sabitle / kilitle / öne çıkar),
 * yanıt yazma / düzenleme / silme, çözüm seçme, beğeni, takip, Markdown önizleme ve editör görsel yükleme.
 */
declare(strict_types=1);

const YANIT_SAYFA = 20;

function gonderi_bul_veya_404(int $id): array
{
    $g = gonderi($id);
    if (!$g) {
        bulunamadi('Aradığınız gönderi kaldırılmış ya da hiç var olmamış olabilir.');
    }
    return $g;
}

/** Yayımlanmamış (taslak / beklemede) gönderiye yalnızca düzenleyebilenler erişir. */
function gonderi_gorunur_veya_404(int $id, ?array $u): array
{
    $g = gonderi_bul_veya_404($id);
    if ($g['durum'] !== 'yayinda' && !yetkili($u, 'duzenle', $g)) {
        bulunamadi();
    }
    return $g;
}

function goster(string $tur, string $slug, string $id): void
{
    $g = gonderi_bul_veya_404((int) $id);
    $u = aktif_kullanici();
    if ($g['durum'] !== 'yayinda' && !yetkili($u, 'duzenle', $g)) {
        bulunamadi();
    }
    // Kanonik adres (tür ya da slug değiştiyse yönlendir)
    if ($tur !== ($g['tur'] === 'makale' ? 'blog' : 'konu') || $slug !== $g['slug']) {
        yonlendir(gonderi_url($g) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 301);
    }
    goruntulenme_say((int) $g['id']);
    $sayfa = sayfa_no();
    $toplamSayfa = max(1, (int) ceil($g['yanit_sayisi'] / YANIT_SAYFA));
    $yanitlar = yanitlar((int) $g['id'], min($sayfa, $toplamSayfa), YANIT_SAYFA);
    $cozum = $g['cozum_yanit_id'] ? tek('SELECT y.*, u.kadi, u.ad, u.avatar, u.rol, u.unvan FROM yanitlar y JOIN kullanicilar u ON u.id = y.kullanici_id WHERE y.id = ? AND y.durum = \'yayinda\'', [$g['cozum_yanit_id']]) : null;
    $begendiklerim = ['gonderi' => begenilenler($u, 'gonderi', [$g['id']]), 'yanit' => begenilenler($u, 'yanit', array_column($yanitlar, 'id'))];
    $takipte = $u ? (bool) deger('SELECT 1 FROM takipler WHERE kullanici_id = ? AND gonderi_id = ?', [$u['id'], $g['id']]) : false;
    $benzerler = gonderiler(['kategori' => $g['kategori_id'], 'haric' => $g['id'], 'limit' => 5, 'sirala' => 'populer']);
    $kanonik = tam_url(gonderi_url($g) . ($sayfa > 1 ? '?sayfa=' . $sayfa : ''));
    sayfa('gonderi', [
        'sema' => $g['durum'] === 'yayinda' ? sema_gonderi($g, $yanitlar, $cozum, tam_url(gonderi_url($g))) : [],
        'baslik' => $g['baslik'], 'aciklama' => $g['ozet'], 'kanonik' => tam_url(gonderi_url($g) . ($sayfa > 1 ? '?sayfa=' . $sayfa : '')),
        'og_gorsel' => $g['kapak'] ? tam_url($g['kapak']) : '', 'g' => $g, 'yanitlar' => $yanitlar, 'cozum' => $cozum, 'sayfa' => $sayfa,
        'toplam_sayfa' => $toplamSayfa, 'begendiklerim' => $begendiklerim, 'takipte' => $takipte, 'benzerler' => $benzerler, 'u' => $u,
        'robots' => $g['durum'] === 'yayinda' ? '' : 'noindex',
    ]);
}

/** Yeni gönderi formu ve kaydı. ?tur=makale, ?forum=<slug>, ?baslik=… ile ön doldurulur. */
function yeni(): void
{
    $u = giris_gerekli();
    if (!yetkili($u, 'tartisma_ac') && !yetkili($u, 'makale_yaz')) {
        erisim_yok('Rolünüzün konu ya da blog yazısı açma izni yok.');
    }
    $hatalar = [];
    $veri = ['tur' => yetkili($u, 'tartisma_ac') ? girdi('tur', 'tartisma') : 'makale', 'baslik' => girdi('baslik'), 'icerik' => '', 'kategori_id' => '', 'etiketler' => '', 'ozet' => '', 'kapak' => ''];
    if (($f = kategori_slug(girdi('forum'))) !== null) {
        $veri['kategori_id'] = (string) $f['id'];
    }
    if (istek_yontemi() === 'POST') {
        $veri = ['tur' => girdi('tur'), 'baslik' => girdi('baslik'), 'icerik' => (string) ($_POST['icerik'] ?? ''), 'kategori_id' => girdi('kategori_id'), 'etiketler' => girdi('etiketler'), 'ozet' => girdi('ozet'), 'kapak' => girdi('kapak')];
        if (!sinir_kontrol('gonderi:' . $u['id'], yetki_var($u, 'yuksek_sinir') ? 30 : 8, 3600)) {
            $hatalar['genel'] = 'Kısa sürede çok fazla gönderi açtınız. Biraz sonra tekrar deneyin.';
        } else {
            $hatalar = gonderi_dogrula($u, $veri, $temiz);
            if (!empty($_FILES['kapak_dosya']['name']) && !$hatalar) {
                $s = gorsel_yukle($_FILES['kapak_dosya'], 'kapak');
                if (isset($s['hata'])) {
                    $hatalar['kapak'] = $s['hata'];
                } else {
                    medya_kaydet($u, $s);
                    $temiz['kapak'] = $s['dosya'];
                }
            }
        }
        if (!$hatalar) {
            $durum = girdi('kaydet') === 'taslak' ? 'taslak' : 'yayinda';
            $id = gonderi_olustur($u, $temiz, $durum);
            flas('basari', $durum === 'taslak' ? 'Taslak kaydedildi.' : ($temiz['tur'] === 'makale' ? 'Makaleniz yayınlandı.' : 'Tartışmanız açıldı.'));
            yonlendir(gonderi_url(['id' => $id, 'slug' => slug($temiz['baslik']), 'tur' => $temiz['tur']]));
        }
    }
    sayfa('gonderi-form', ['baslik' => $veri['tur'] === 'makale' ? 'Yeni makale' : 'Yeni tartışma', 'veri' => $veri, 'hatalar' => $hatalar, 'u' => $u, 'forumlar' => secilebilir_forumlar($u), 'g' => null, 'robots' => 'noindex']);
}

function duzenle(string $id): void
{
    $u = giris_gerekli();
    $g = gonderi_bul_veya_404((int) $id);
    if (!yetkili($u, 'duzenle', $g)) {
        erisim_yok('Bu gönderiyi düzenleme izniniz yok.');
    }
    $hatalar = [];
    $veri = ['tur' => $g['tur'], 'baslik' => $g['baslik'], 'icerik' => $g['icerik'], 'kategori_id' => (string) $g['kategori_id'], 'etiketler' => implode(', ', array_column($g['etiketler'], 'ad')), 'ozet' => $g['ozet'], 'kapak' => $g['kapak']];
    if (istek_yontemi() === 'POST') {
        $veri = ['tur' => girdi('tur', $g['tur']), 'baslik' => girdi('baslik'), 'icerik' => (string) ($_POST['icerik'] ?? ''), 'kategori_id' => girdi('kategori_id'), 'etiketler' => girdi('etiketler'), 'ozet' => girdi('ozet'), 'kapak' => girdi('kapak')];
        $hatalar = gonderi_dogrula($u, $veri, $temiz, $g);
        if (!empty($_FILES['kapak_dosya']['name']) && !$hatalar) {
            $s = gorsel_yukle($_FILES['kapak_dosya'], 'kapak');
            if (isset($s['hata'])) {
                $hatalar['kapak'] = $s['hata'];
            } else {
                medya_kaydet($u, $s);
                $temiz['kapak'] = $s['dosya'];
            }
        }
        if (!$hatalar) {
            gonderi_guncelle($u, $g, $temiz);
            if ($g['durum'] === 'taslak' && girdi('kaydet') === 'yayinla') {
                sorgu("UPDATE gonderiler SET durum = 'yayinda', olusturma = NOW(), son_etkinlik = NOW() WHERE id = ?", [$g['id']]);
                sorgu('UPDATE kullanicilar SET gonderi_sayisi = gonderi_sayisi + 1 WHERE id = ?', [$g['kullanici_id']]);
                kategori_sayaclarini_yenile((int) $temiz['kategori_id']);
                telegram_yeni_gonderi((int) $g['id']);
            }
            flas('basari', 'Değişiklikler kaydedildi.');
            yonlendir(gonderi_url(['id' => $g['id'], 'slug' => slug($temiz['baslik']), 'tur' => $temiz['tur']]));
        }
    }
    sayfa('gonderi-form', ['baslik' => 'Gönderiyi düzenle', 'veri' => $veri, 'hatalar' => $hatalar, 'u' => $u, 'forumlar' => secilebilir_forumlar($u), 'g' => $g, 'robots' => 'noindex']);
}

function sil(string $id): void
{
    $u = giris_gerekli();
    $g = gonderi_bul_veya_404((int) $id);
    if (!yetkili($u, 'sil', $g)) {
        erisim_yok('Yanıt almış bir gönderiyi yalnızca moderatörler silebilir.');
    }
    gonderi_sil($g);
    flas('basari', 'Gönderi silindi.');
    yonlendir(url('/forum/' . $g['kategori_slug']));
}

/** Moderasyon: sabitle, kilitle, one_cikar (aç / kapat) */
function moderasyon(string $id): void
{
    $u = giris_gerekli();
    $g = gonderi_bul_veya_404((int) $id);
    $eylem = girdi('eylem');
    $alan = ['sabitle' => 'sabit', 'kilitle' => 'kilitli', 'one_cikar' => 'one_cikan'][$eylem] ?? null;
    if (!$alan || !yetkili($u, $eylem, $g)) {
        erisim_yok();
    }
    sorgu("UPDATE gonderiler SET `$alan` = 1 - `$alan` WHERE id = ?", [$g['id']]);
    flas('basari', 'Gönderi güncellendi.');
    yonlendir(gonderi_url($g));
}

function yanitla(string $id): void
{
    $u = giris_gerekli();
    $g = gonderi_gorunur_veya_404((int) $id, $u);
    $icerik = (string) ($_POST['icerik'] ?? '');
    if (!yetkili($u, 'yanitla')) {
        flas('hata', 'Rolünüzün yanıt yazma izni yok.');
        yonlendir(gonderi_url($g));
    }
    if ($g['kilitli'] && !yetki_var($u, 'kilitli_yanitla')) {
        flas('hata', 'Bu konu yanıtlara kapatıldı.');
        yonlendir(gonderi_url($g));
    }
    if ($e = yanit_dogrula($icerik)) {
        flas('hata', $e);
        $_SESSION['taslak_yanit'][$g['id']] = $icerik;
        yonlendir(gonderi_url($g) . '#yanit-yaz');
    }
    if (!sinir_kontrol('yanit:' . $u['id'], 30, 600)) {
        flas('hata', 'Çok hızlı yanıt yazıyorsunuz. Biraz bekleyip tekrar deneyin.');
        $_SESSION['taslak_yanit'][$g['id']] = $icerik;
        yonlendir(gonderi_url($g) . '#yanit-yaz');
    }
    unset($_SESSION['taslak_yanit'][$g['id']]);
    $yid = yanit_olustur($u, $g, $icerik);
    $s = yanit_sayfasi((int) $g['id'], $yid, YANIT_SAYFA);
    yonlendir(gonderi_url($g) . ($s > 1 ? '?sayfa=' . $s : '') . '#yanit-' . $yid);
}

function yanit_duzenle(string $id): void
{
    $u = giris_gerekli();
    $y = yanit((int) $id) ?? bulunamadi();
    $g = gonderi_gorunur_veya_404((int) $y['gonderi_id'], $u);
    if (!yetkili($u, 'duzenle', $y)) {
        erisim_yok('Bu yanıtı düzenleme izniniz yok.');
    }
    $hata = null;
    $icerik = $y['icerik'];
    if (istek_yontemi() === 'POST') {
        $icerik = (string) ($_POST['icerik'] ?? '');
        $hata = yanit_dogrula($icerik);
        if (!$hata) {
            yanit_guncelle($u, $y, $icerik);
            flas('basari', 'Yanıt güncellendi.');
            $s = yanit_sayfasi((int) $g['id'], (int) $y['id'], YANIT_SAYFA);
            yonlendir(gonderi_url($g) . ($s > 1 ? '?sayfa=' . $s : '') . '#yanit-' . $y['id']);
        }
    }
    sayfa('yanit-form', ['baslik' => 'Yanıtı düzenle', 'y' => $y, 'g' => $g, 'icerik' => $icerik, 'hata' => $hata, 'robots' => 'noindex']);
}

function yanit_kaldir(string $id): void
{
    $u = giris_gerekli();
    $y = yanit((int) $id) ?? bulunamadi();
    $g = gonderi_bul_veya_404((int) $y['gonderi_id']);
    if (!yetkili($u, 'sil', $y + ['yanit_sayisi' => 0])) {
        erisim_yok();
    }
    yanit_sil($y);
    flas('basari', 'Yanıt silindi.');
    yonlendir(gonderi_url($g));
}

function cozum(string $id): void
{
    $u = giris_gerekli();
    $y = yanit((int) $id) ?? bulunamadi();
    $g = gonderi_bul_veya_404((int) $y['gonderi_id']);
    if ($g['tur'] !== 'tartisma' || !yetkili($u, 'cozum_sec', $g)) {
        erisim_yok('Çözümü yalnızca konuyu açan kişi ya da moderatörler seçebilir.');
    }
    $kaldir = (int) $g['cozum_yanit_id'] === (int) $y['id'];
    cozum_isaretle($g, $kaldir ? null : $y);
    flas('basari', $kaldir ? 'Çözüm işareti kaldırıldı.' : 'Yanıt çözüm olarak işaretlendi.');
    yonlendir(gonderi_url($g) . '#yanit-' . $y['id']);
}

/** Beğeni (JSON). Gövde: tur=gonderi|yanit, id */
function begen(): void
{
    $u = aktif_kullanici();
    if (!$u) {
        json_cevap(['hata' => 'giris_gerekli', 'mesaj' => 'Beğenmek için giriş yapın.', 'giris' => url('/giris')], 401);
    }
    if (!yetki_var($u, 'begen')) {
        json_cevap(['hata' => 'yetki_yok', 'mesaj' => 'Rolünüzün beğeni izni yok.'], 403);
    }
    if (!sinir_kontrol('begeni:' . $u['id'], 120, 600)) {
        json_cevap(['hata' => 'cok_fazla', 'mesaj' => 'Biraz yavaşlayın.'], 429);
    }
    $tur = girdi('tur') === 'yanit' ? 'yanit' : 'gonderi';
    [$begendi, $sayi] = begeni_degistir($u, $tur, (int) girdi('id'));
    json_cevap(['begendi' => $begendi, 'sayi' => $sayi]);
}

function takip(string $id): void
{
    $u = giris_gerekli();
    $g = gonderi_gorunur_veya_404((int) $id, $u);
    $var = deger('SELECT 1 FROM takipler WHERE kullanici_id = ? AND gonderi_id = ?', [$u['id'], $g['id']]);
    if ($var) {
        sorgu('DELETE FROM takipler WHERE kullanici_id = ? AND gonderi_id = ?', [$u['id'], $g['id']]);
    } else {
        sorgu('INSERT INTO takipler (kullanici_id, gonderi_id) VALUES (?, ?)', [$u['id'], $g['id']]);
    }
    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        json_cevap(['takipte' => !$var]);
    }
    flas('basari', $var ? 'Konuyu takip etmeyi bıraktınız.' : 'Konuyu takip ediyorsunuz; yeni yanıtlar bildirim olarak gelecek.');
    yonlendir(gonderi_url($g));
}

/** Markdown önizleme (JSON) */
function onizle(): void
{
    if (!aktif_kullanici()) {
        json_cevap(['hata' => 'giris_gerekli'], 401);
    }
    json_cevap(['html' => markdown(mb_substr((string) ($_POST['icerik'] ?? ''), 0, 60000))]);
}

/** Editörden görsel yükleme (JSON) */
function medya(): void
{
    $u = aktif_kullanici();
    if (!$u) {
        json_cevap(['hata' => 'giris_gerekli'], 401);
    }
    if (!yetki_var($u, 'gorsel_yukle')) {
        json_cevap(['hata' => 'yetki_yok', 'mesaj' => 'Rolünüzün görsel yükleme izni yok.'], 403);
    }
    if (!sinir_kontrol('medya:' . $u['id'], 40, 3600)) {
        json_cevap(['hata' => 'cok_fazla', 'mesaj' => 'Saatlik görsel yükleme sınırına ulaştınız.'], 429);
    }
    $s = gorsel_yukle($_FILES['dosya'] ?? [], 'medya');
    if (isset($s['hata'])) {
        json_cevap(['hata' => 'gecersiz_dosya', 'mesaj' => $s['hata']], 422);
    }
    json_cevap(medya_kaydet($u, $s));
}
