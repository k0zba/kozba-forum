<?php
/**
 * REST API v1 — uygulama parolası ile HTTP Basic kimlik doğrulama:
 *   Authorization: Basic base64("kullanici_adi:uygulama parolası")   (parola boşluklu ya da boşluksuz yazılabilir)
 * Oturum çerezi API'de kimlik sayılmaz (CSRF riski yok). Gövde JSON (application/json) ya da form verisi olabilir.
 * Okuma uçları (GET) kimliksiz de çalışır; yazma uçları kimlik ister.
 */
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');

function api_hata(string $kod, string $mesaj, int $durum, array $ek = []): never
{
    json_cevap(['hata' => $kod, 'mesaj' => $mesaj] + $ek, $durum);
}

/** Basic başlığından kullanıcıyı doğrular. $zorunlu ise kimlik yoksa 401. */
function api_kullanici(bool $zorunlu = true): ?array
{
    static $u = false;
    if ($u !== false) {
        return $u;
    }
    $u = null;
    $baslik = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    $kadi = $_SERVER['PHP_AUTH_USER'] ?? null;
    $parola = $_SERVER['PHP_AUTH_PW'] ?? null;
    if ($kadi === null && stripos($baslik, 'basic ') === 0) {
        [$kadi, $parola] = array_pad(explode(':', (string) base64_decode(substr($baslik, 6), true), 2), 2, null);
    }
    if ($kadi === null || $kadi === '') {
        if ($zorunlu) {
            // WWW-Authenticate gönderilmez: tarayıcı kimlik sorup saklamasın (saklanan kimlikle siteler arası API isteği yapılamasın)
            api_hata('kimlik_gerekli', 'Bu işlem için kullanıcı adı ve uygulama parolası gerekli.', 401);
        }
        return null;
    }
    if (!sinir_kontrol('api-ip:' . istek_ip(), 30, 900, false)) {
        api_hata('cok_fazla_deneme', 'Çok fazla başarısız kimlik denemesi. 15 dakika sonra tekrar deneyin.', 429);
    }
    $sade = str_replace(' ', '', (string) $parola);
    $aday = tek("SELECT * FROM kullanicilar WHERE (kadi = ? OR eposta = ?) AND durum = 'aktif'", [$kadi, tr_kucuk((string) $kadi)]);
    if ($aday && strlen($sade) === 24) {
        foreach (hepsi('SELECT * FROM uygulama_parolalari WHERE kullanici_id = ? AND on_ek = ?', [$aday['id'], substr($sade, 0, 4)]) as $p) {
            if (password_verify($sade, $p['ozet'])) {
                sorgu('UPDATE uygulama_parolalari SET son_kullanim = NOW(), son_ip = ? WHERE id = ?', [istek_ip(), $p['id']]);
                return $u = $aday;
            }
        }
    }
    sinir_kontrol('api-ip:' . istek_ip(), 30, 900);
    // WWW-Authenticate gönderilmez: tarayıcı kimlik sorup saklamasın (saklanan kimlikle siteler arası API isteği yapılamasın)
    api_hata('gecersiz_kimlik', 'Kullanıcı adı ya da uygulama parolası hatalı. (Hesap şifresi API\'de çalışmaz; Hesap > Uygulama parolaları bölümünden parola oluşturun.)', 401);
}

/** JSON ya da form gövdesi */
function api_govde(): array
{
    static $g = null;
    if ($g !== null) {
        return $g;
    }
    $tip = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
    if (str_contains($tip, 'application/json')) {
        $ham = (string) file_get_contents('php://input', false, null, 0, 2_000_000);
        $g = json_decode($ham, true);
        if (!is_array($g)) {
            api_hata('gecersiz_json', 'İstek gövdesi geçerli bir JSON nesnesi değil.', 400);
        }
        return $g;
    }
    if (in_array(istek_yontemi(), ['PATCH', 'PUT'], true)) {
        parse_str((string) file_get_contents('php://input'), $g);
        return $g;
    }
    return $g = $_POST;
}

function api_gonderi(array $g, bool $tam = false): array
{
    $v = [
        'id' => (int) $g['id'], 'tur' => $g['tur'], 'baslik' => $g['baslik'], 'slug' => $g['slug'], 'url' => tam_url(gonderi_url($g)),
        'durum' => $g['durum'], 'ozet' => $g['ozet'], 'kapak' => $g['kapak'] ? tam_url($g['kapak']) : null,
        'kategori' => ['id' => (int) $g['kategori_id'], 'ad' => $g['kategori_ad'], 'slug' => $g['kategori_slug']],
        'yazar' => ['id' => (int) $g['kullanici_id'], 'kadi' => $g['kadi'], 'ad' => gorunen_ad($g['yazar'])],
        'etiketler' => array_column($g['etiketler'] ?? [], 'ad'),
        'sabit' => (bool) $g['sabit'], 'kilitli' => (bool) $g['kilitli'], 'one_cikan' => (bool) $g['one_cikan'], 'cozuldu' => $g['cozum_yanit_id'] !== null,
        'yanit_sayisi' => (int) $g['yanit_sayisi'], 'begeni_sayisi' => (int) $g['begeni_sayisi'], 'goruntulenme' => (int) $g['goruntulenme'],
        'olusturma' => iso_tarih($g['olusturma']), 'guncelleme' => $g['guncelleme'] ? iso_tarih($g['guncelleme']) : null, 'son_etkinlik' => iso_tarih($g['son_etkinlik']),
    ];
    if ($tam) {
        $v['icerik'] = $g['icerik'];
        $v['icerik_html'] = $g['icerik_html'];
    }
    return $v;
}

function api_kok(): void
{
    json_cevap([
        'ad' => ayar('site.ad') . ' API', 'surum' => 'v1', 'belge' => tam_url('/api/v1'),
        'kimlik' => 'HTTP Basic: kullanıcı adı + uygulama parolası (Hesap > Uygulama parolaları)',
        'uclar' => [
            'GET /api/v1/ben', 'GET /api/v1/kategoriler', 'GET /api/v1/etiketler',
            'GET /api/v1/gonderiler?tur=&kategori=&etiket=&kullanici=&ara=&sirala=etkinlik|yeni|populer|yanitsiz|cozulmus&sayfa=&adet=',
            'POST /api/v1/gonderiler {tur, kategori_id|kategori, baslik, icerik (Markdown), etiketler[], ozet, kapak, durum: yayinda|taslak}',
            'GET|PATCH|DELETE /api/v1/gonderiler/{id}', 'GET|POST /api/v1/gonderiler/{id}/yanitlar {icerik}', 'POST /api/v1/medya (multipart: dosya)',
        ],
    ]);
}

function api_ben(): void
{
    $u = api_kullanici();
    json_cevap(['id' => (int) $u['id'], 'kadi' => $u['kadi'], 'ad' => gorunen_ad($u), 'eposta' => $u['eposta'], 'rol' => $u['rol'],
        'yetkiler' => ['tartisma_ac' => true, 'makale_yaz' => yetkili($u, 'makale_yaz'), 'moderasyon' => yetki_var($u, 'panel'), 'izinler' => rol_bilgi($u['rol'])['yetkiler']],
        'avatar' => tam_url(avatar_url($u)), 'profil' => tam_url(uye_url($u))]);
}

function api_kategoriler(): void
{
    $u = api_kullanici(false);
    $l = [];
    foreach (kategori_agaci() as $b) {
        $l[] = ['id' => (int) $b['bolum']['id'], 'ad' => $b['bolum']['ad'], 'slug' => $b['bolum']['slug'], 'forumlar' => array_map(fn($f) => [
            'id' => (int) $f['id'], 'ad' => $f['ad'], 'slug' => $f['slug'], 'aciklama' => $f['aciklama'], 'gonderi_sayisi' => (int) $f['gonderi_sayisi'],
            'yazilabilir' => !$f['yalniz_ekip'] || yetki_var($u, 'ekip_forumu'),
        ], $b['forumlar'])];
    }
    json_cevap(['bolumler' => $l]);
}

function api_etiketler(): void
{
    etiket_acik() || api_hata('bulunamadi', 'Etiket sistemi kapalı.', 404);
    json_cevap(['etiketler' => array_map(fn($e) => ['ad' => $e['ad'], 'slug' => $e['slug'], 'kullanim' => (int) $e['kullanim']], populer_etiketler(100))]);
}

function api_gonderi_listesi(): void
{
    $o = ['sirala' => girdi('sirala', 'etkinlik'), 'sayfa' => sayfa_no(), 'limit' => max(1, min(50, (int) girdi('adet', '20')))];
    if (in_array(girdi('tur'), ['tartisma', 'makale'], true)) {
        $o['tur'] = girdi('tur');
    }
    if (girdi('kategori') !== '') {
        $k = ctype_digit(girdi('kategori')) ? tek('SELECT * FROM kategoriler WHERE id = ?', [(int) girdi('kategori')]) : kategori_slug(girdi('kategori'));
        $o['kategori'] = $k['id'] ?? -1;
    }
    if (girdi('etiket') !== '') {
        $o['etiket'] = (int) (deger('SELECT id FROM etiketler WHERE slug = ?', [slug(girdi('etiket'), 40)]) ?? -1);
    }
    if (girdi('kullanici') !== '') {
        $o['kullanici'] = (int) (deger('SELECT id FROM kullanicilar WHERE kadi = ?', [girdi('kullanici')]) ?? -1);
    }
    if (mb_strlen(girdi('ara')) >= 2) {
        $o['arama'] = mb_substr(girdi('ara'), 0, 100);
    }
    $toplam = gonderi_sayisi($o);
    json_cevap(['toplam' => $toplam, 'sayfa' => $o['sayfa'], 'adet' => $o['limit'], 'sayfa_sayisi' => (int) ceil($toplam / $o['limit']),
        'gonderiler' => array_map('api_gonderi', gonderiler($o))]);
}

function api_gonderi_bul(int $id, ?array $u): array
{
    $g = gonderi($id);
    if (!$g || ($g['durum'] !== 'yayinda' && !yetkili($u, 'duzenle', $g))) {
        api_hata('bulunamadi', 'Gönderi bulunamadı.', 404);
    }
    return $g;
}

function api_gonderi_getir(string $id): void
{
    json_cevap(api_gonderi(api_gonderi_bul((int) $id, api_kullanici(false)), true));
}

/** "kategori" alanı slug da olabilir */
function api_kategori_coz(array $veri): array
{
    if (empty($veri['kategori_id']) && !empty($veri['kategori'])) {
        $veri['kategori_id'] = ctype_digit((string) $veri['kategori']) ? (int) $veri['kategori'] : (int) (kategori_slug((string) $veri['kategori'])['id'] ?? 0);
    }
    return $veri;
}

function api_gonderi_olustur(): void
{
    $u = api_kullanici();
    if (!sinir_kontrol('api-gonderi:' . $u['id'], yetki_var($u, 'yuksek_sinir') ? 120 : 20, 3600)) {
        api_hata('cok_fazla', 'Saatlik gönderi sınırına ulaştınız.', 429);
    }
    $veri = api_kategori_coz(api_govde());
    $hatalar = gonderi_dogrula($u, $veri, $temiz);
    if ($hatalar) {
        api_hata('dogrulama', 'Gönderi doğrulanamadı.', 422, ['alanlar' => $hatalar]);
    }
    $durum = ($veri['durum'] ?? 'yayinda') === 'taslak' ? 'taslak' : 'yayinda';
    $id = gonderi_olustur($u, $temiz, $durum);
    header('Location: ' . tam_url('/api/v1/gonderiler/' . $id));
    json_cevap(api_gonderi(gonderi($id), true), 201);
}

function api_gonderi_duzenle(string $id): void
{
    $u = api_kullanici();
    $g = api_gonderi_bul((int) $id, $u);
    if (!yetkili($u, 'duzenle', $g)) {
        api_hata('yetki_yok', 'Bu gönderiyi düzenleme izniniz yok.', 403);
    }
    $veri = api_kategori_coz(api_govde());
    $hatalar = gonderi_dogrula($u, $veri, $temiz, $g);
    if ($hatalar) {
        api_hata('dogrulama', 'Gönderi doğrulanamadı.', 422, ['alanlar' => $hatalar]);
    }
    gonderi_guncelle($u, $g, $temiz);
    if ($g['durum'] === 'taslak' && ($veri['durum'] ?? '') === 'yayinda') {
        sorgu("UPDATE gonderiler SET durum = 'yayinda', olusturma = NOW(), son_etkinlik = NOW() WHERE id = ?", [$g['id']]);
        kategori_sayaclarini_yenile((int) $temiz['kategori_id']);
        telegram_yeni_gonderi((int) $g['id']);
    }
    foreach (['sabit' => 'sabitle', 'kilitli' => 'kilitle', 'one_cikan' => 'one_cikar'] as $alan => $eylem) {
        if (array_key_exists($alan, $veri) && yetkili($u, $eylem, $g)) {
            sorgu("UPDATE gonderiler SET `$alan` = ? WHERE id = ?", [filter_var($veri[$alan], FILTER_VALIDATE_BOOLEAN) ? 1 : 0, $g['id']]);
        }
    }
    json_cevap(api_gonderi(gonderi((int) $g['id']), true));
}

function api_gonderi_sil(string $id): void
{
    $u = api_kullanici();
    $g = api_gonderi_bul((int) $id, $u);
    if (!yetkili($u, 'sil', $g)) {
        api_hata('yetki_yok', 'Bu gönderiyi silme izniniz yok.', 403);
    }
    gonderi_sil($g);
    json_cevap(['silindi' => true, 'id' => (int) $g['id']]);
}

function api_yanit(array $y): array
{
    return ['id' => (int) $y['id'], 'gonderi_id' => (int) $y['gonderi_id'], 'yazar' => ['id' => (int) $y['kullanici_id'], 'kadi' => $y['kadi'], 'ad' => gorunen_ad($y)],
        'icerik' => $y['icerik'], 'icerik_html' => $y['icerik_html'], 'begeni_sayisi' => (int) $y['begeni_sayisi'],
        'olusturma' => iso_tarih($y['olusturma']), 'guncelleme' => $y['guncelleme'] ? iso_tarih($y['guncelleme']) : null];
}

function api_yanit_listesi(string $id): void
{
    $g = api_gonderi_bul((int) $id, api_kullanici(false));
    $sayfa = sayfa_no();
    json_cevap(['toplam' => (int) $g['yanit_sayisi'], 'sayfa' => $sayfa, 'yanitlar' => array_map('api_yanit', yanitlar((int) $g['id'], $sayfa, 50))]);
}

function api_yanit_olustur(string $id): void
{
    $u = api_kullanici();
    $g = api_gonderi_bul((int) $id, $u);
    if (!yetkili($u, 'yanitla')) {
        api_hata('yetki_yok', 'Rolünüzün yanıt yazma izni yok.', 403);
    }
    if ($g['kilitli'] && !yetki_var($u, 'kilitli_yanitla')) {
        api_hata('kilitli', 'Bu konu yanıtlara kapalı.', 403);
    }
    $icerik = (string) (api_govde()['icerik'] ?? '');
    if ($e = yanit_dogrula($icerik)) {
        api_hata('dogrulama', $e, 422, ['alanlar' => ['icerik' => $e]]);
    }
    if (!sinir_kontrol('yanit:' . $u['id'], 60, 600)) {
        api_hata('cok_fazla', 'Çok hızlı yanıt gönderiyorsunuz.', 429);
    }
    $yid = yanit_olustur($u, $g, $icerik);
    json_cevap(api_yanit(tek('SELECT y.*, u.kadi, u.ad FROM yanitlar y JOIN kullanicilar u ON u.id = y.kullanici_id WHERE y.id = ?', [$yid])), 201);
}

function api_medya(): void
{
    $u = api_kullanici();
    if (!yetki_var($u, 'gorsel_yukle')) {
        api_hata('yetki_yok', 'Rolünüzün görsel yükleme izni yok.', 403);
    }
    if (!sinir_kontrol('medya:' . $u['id'], 60, 3600)) {
        api_hata('cok_fazla', 'Saatlik görsel yükleme sınırına ulaştınız.', 429);
    }
    $s = gorsel_yukle($_FILES['dosya'] ?? [], 'medya');
    if (isset($s['hata'])) {
        api_hata('gecersiz_dosya', $s['hata'], 422);
    }
    json_cevap(medya_kaydet($u, $s), 201);
}
