<?php
/** Ön denetleyici: tüm istekler buradan geçer (statik dosyalar ve yuklemeler/ doğrudan sunulur). */
declare(strict_types=1);

require __DIR__ . '/cekirdek/baslat.php';

// API ön kontrol (CORS) istekleri
if (istek_yontemi() === 'OPTIONS' && str_starts_with(istek_yolu(), '/api/')) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS');
    header('Access-Control-Max-Age: 86400');
    http_response_code(204);
    exit;
}

// İçerik değiştiren istekler (giriş yapmış kullanıcı ya da API) bitince sayfa önbelleği temizlenir
if (!in_array(istek_yontemi(), ['GET', 'HEAD', 'OPTIONS'], true) && onbellek_acik()) {
    ob_start(); // LiteSpeed temizleme başlığı yanıt gövdesinden önce eklenebilsin
    register_shutdown_function(function (): void {
        $kod = (int) http_response_code();
        if ($kod > 0 && $kod < 400 && (str_starts_with(istek_yolu(), '/api/') || (session_status() === PHP_SESSION_ACTIVE && aktif_kullanici()))) {
            onbellek_temizle();
        }
    });
}

$r = new Yonlendirici();

// Anasayfa ve akış
$r->ekle('GET', '/', 'akis@anasayfa');
$r->ekle('GET', '/parca/anasayfa/{sekme:[a-z]+}/{sayfa:[0-9]+}', 'akis@anasayfa_parca');
$r->ekle('GET', '/forumlar', 'akis@forumlar');
$r->ekle('GET', '/forum/{slug:[a-z0-9-]+}', 'akis@forum');
$r->ekle('GET', '/konular', 'akis@konular');
$r->ekle('GET', '/blog', 'akis@makaleler');
$r->ekle('GET', '/makaleler', 'akis@makaleler_yonlendir');
$r->ekle('GET', '/etiketler', 'akis@etiketler');
$r->ekle('GET', '/etiket/{slug:[a-z0-9-]+}', 'akis@etiket');
$r->ekle('GET', '/ara', 'akis@ara');

// Gönderi (tartışma / makale), yanıtlar ve moderasyon
$r->ekle('GET', '/{tur:konu|blog|makale}/{slug:[a-z0-9-]+}-{id:\d+}', 'gonderi@goster');
$r->ekle('GET', '/blog/{kategori:[a-z0-9-]+}', 'akis@makaleler');
$r->ekle('GET|POST', '/yeni', 'gonderi@yeni');
$r->ekle('GET|POST', '/gonderi/{id:\d+}/duzenle', 'gonderi@duzenle');
$r->ekle('POST', '/gonderi/{id:\d+}/sil', 'gonderi@sil');
$r->ekle('POST', '/gonderi/{id:\d+}/islem', 'gonderi@moderasyon');
$r->ekle('POST', '/gonderi/{id:\d+}/yanit', 'gonderi@yanitla');
$r->ekle('GET|POST', '/yanit/{id:\d+}/duzenle', 'gonderi@yanit_duzenle');
$r->ekle('POST', '/yanit/{id:\d+}/sil', 'gonderi@yanit_kaldir');
$r->ekle('POST', '/yanit/{id:\d+}/cozum', 'gonderi@cozum');
$r->ekle('POST', '/begen', 'gonderi@begen');
$r->ekle('POST', '/takip/{id:\d+}', 'gonderi@takip');
$r->ekle('POST', '/onizle', 'gonderi@onizle');
$r->ekle('POST', '/medya', 'gonderi@medya');

// Üyeler
$r->ekle('GET', '/uyeler', 'uye@liste');
$r->ekle('GET', '/uye/{kadi:[A-Za-z0-9_]+}', 'uye@profil');

// Hesap: giriş, kayıt, doğrulama, şifre işlemleri, profil, uygulama parolaları
$r->ekle('POST', '/liste', 'akis@liste_tercih_kaydet');
$r->ekle('GET|POST', '/giris', 'hesap@giris');
$r->ekle('POST', '/cikis', 'hesap@cikis');
$r->ekle('GET|POST', '/kayit', 'hesap@kayit');
$r->ekle('GET', '/dogrula/{jeton:[A-Za-z0-9_-]+}', 'hesap@dogrula');
$r->ekle('GET|POST', '/dogrulama-gonder', 'hesap@dogrulama_gonder');
$r->ekle('GET|POST', '/sifremi-unuttum', 'hesap@sifremi_unuttum');
$r->ekle('GET|POST', '/sifre-sifirla/{jeton:[A-Za-z0-9_-]+}', 'hesap@sifre_sifirla');
$r->ekle('GET|POST', '/hesap', 'hesap@profil_duzenle');
$r->ekle('GET|POST', '/hesap/sifre', 'hesap@sifre_degistir');
$r->ekle('GET|POST', '/hesap/eposta', 'hesap@eposta_degistir');
$r->ekle('GET', '/eposta-onayla/{jeton:[A-Za-z0-9_-]+}', 'hesap@eposta_onayla');
$r->ekle('GET|POST', '/hesap/uygulama-parolalari', 'hesap@uygulama_parolalari');
$r->ekle('POST', '/hesap/uygulama-parolalari/{id:\d+}/sil', 'hesap@uygulama_parolasi_sil');
$r->ekle('GET', '/bildirimler', 'hesap@bildirim_listesi');
$r->ekle('POST', '/bildirimler/okundu', 'hesap@bildirimler_okundu');
$r->ekle('GET', '/bildirim/{id:\d+}', 'hesap@bildirim_ac');

// Yönetim paneli (yönetici: tamamı; moderatör: gönderi ve yanıt yönetimi)
$r->ekle('GET', '/yonetim', 'yonetim@yonetim_ozet');
$r->ekle('GET', '/yonetim/uyeler', 'yonetim@yonetim_uyeler');
$r->ekle('GET|POST', '/yonetim/uye/{id:\d+}', 'yonetim@yonetim_uye');
$r->ekle('GET', '/yonetim/roller', 'yonetim@yonetim_roller');
$r->ekle('GET|POST', '/yonetim/rol/yeni', 'yonetim@yonetim_rol');
$r->ekle('GET|POST', '/yonetim/rol/{id:\d+}', 'yonetim@yonetim_rol');
$r->ekle('GET|POST', '/yonetim/rol/{id:\d+}/sil', 'yonetim@yonetim_rol_sil');
$r->ekle('GET', '/yonetim/gonderiler', 'yonetim@yonetim_gonderiler');
$r->ekle('POST', '/yonetim/gonderiler/islem', 'yonetim@yonetim_gonderi_islem');
$r->ekle('GET', '/yonetim/yanitlar', 'yonetim@yonetim_yanitlar');
$r->ekle('POST', '/yonetim/yanitlar/islem', 'yonetim@yonetim_yanit_islem');
$r->ekle('GET', '/yonetim/kayitlar', 'yonetim@yonetim_kayitlar');
$r->ekle('GET', '/yonetim/kategoriler', 'yonetim@yonetim_kategoriler');
$r->ekle('POST', '/yonetim/kategoriler/sira', 'yonetim@yonetim_kategori_sira');
$r->ekle('GET|POST', '/yonetim/kategori/yeni', 'yonetim@yonetim_kategori');
$r->ekle('GET|POST', '/yonetim/kategori/{id:\d+}', 'yonetim@yonetim_kategori');
$r->ekle('GET|POST', '/yonetim/kategori/{id:\d+}/sil', 'yonetim@yonetim_kategori_sil');
$r->ekle('GET|POST', '/yonetim/ayarlar', 'yonetim@yonetim_ayarlar');
$r->ekle('GET|POST', '/yonetim/menuler', 'yonetim@yonetim_menuler');
$r->ekle('GET|POST', '/yonetim/gelistirme-notlari', 'yonetim@yonetim_notlar');
$r->ekle('GET|POST', '/yonetim/onbellek', 'yonetim@yonetim_onbellek');
$r->ekle('POST', '/yonetim/ayarlar/test-posta', 'yonetim@yonetim_test_posta');
$r->ekle('POST', '/yonetim/ayarlar/test-telegram', 'yonetim@yonetim_test_telegram');
$r->ekle('GET|POST', '/yonetim/gonderi/yeni', 'yonetim@yonetim_gonderi_yeni');
$r->ekle('GET|POST', '/yonetim/yanit/yeni', 'yonetim@yonetim_yanit_yeni');
$r->ekle('GET', '/yonetim/bot', 'bot@bot_ozet');
$r->ekle('POST', '/yonetim/bot/calistir', 'bot@bot_calistir');
$r->ekle('POST', '/yonetim/bot/gorev', 'bot@bot_gorev_ayarla');
$r->ekle('POST', '/yonetim/bot/isle', 'bot@bot_isle');
$r->ekle('GET|POST', '/yonetim/bot/kullanicilar', 'bot@bot_kullanicilar');
$r->ekle('GET|POST', '/yonetim/bot/promptlar', 'bot@bot_promptlar');
$r->ekle('GET|POST', '/yonetim/bot/ayarlar', 'bot@bot_ayarlar');
$r->ekle('GET', '/yonetim/bot/ayarlar/saglayici/{s:[a-z]+}', 'bot@bot_ayarlar_saglayici');

// REST API (uygulama parolası ile HTTP Basic)
$r->ekle('GET', '/api/v1', 'api@api_kok');
$r->ekle('GET', '/api/v1/ben', 'api@api_ben');
$r->ekle('GET', '/api/v1/kategoriler', 'api@api_kategoriler');
$r->ekle('GET', '/api/v1/etiketler', 'api@api_etiketler');
$r->ekle('GET', '/api/v1/gonderiler', 'api@api_gonderi_listesi');
$r->ekle('POST', '/api/v1/gonderiler', 'api@api_gonderi_olustur');
$r->ekle('GET', '/api/v1/gonderiler/{id:\d+}', 'api@api_gonderi_getir');
$r->ekle('PATCH|PUT|POST', '/api/v1/gonderiler/{id:\d+}', 'api@api_gonderi_duzenle');
$r->ekle('DELETE', '/api/v1/gonderiler/{id:\d+}', 'api@api_gonderi_sil');
$r->ekle('GET', '/api/v1/gonderiler/{id:\d+}/yanitlar', 'api@api_yanit_listesi');
$r->ekle('POST', '/api/v1/gonderiler/{id:\d+}/yanitlar', 'api@api_yanit_olustur');
$r->ekle('POST', '/api/v1/medya', 'api@api_medya');

// Diğer
$r->ekle('GET', '/manifest.webmanifest', 'diger@manifest');
$r->ekle('GET', '/sitemap.xml', 'diger@site_haritasi');
$r->ekle('GET', '/robots.txt', 'diger@robots');
$r->ekle('GET', '/llms.txt', 'diger@llms_txt');
$r->ekle('GET', '/kurallar', 'diger@kurallar');
$r->ekle('POST', '/goruntule/{id:\d+}', 'diger@goruntule');
$r->ekle('GET', '/gelistirme-notlari', 'diger@gelistirme_notlari');

// Bakım modu: yalnızca ekip siteyi görür (giriş sayfası açık kalır)
if (bakim_acik()) {
    require_once KOK . '/denetleyici/diger.php';
    bakim_denetle();
}

// Geliştirici API'si kapalıysa tüm /api/ adresleri 404
if (str_starts_with(istek_yolu() . '/', '/api/') && !api_acik()) {
    json_cevap(['hata' => 'bulunamadi', 'mesaj' => 'API bu sitede kapalı.'], 404);
}
// Kanonik adres sonda / ile biter: /konular -> /konular/ (dosyalar, API ve AJAX parçaları hariç; bkz. egik_yol)
if (in_array(istek_yontemi(), ['GET', 'HEAD'], true)) {
    $hamYol = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    // Eski parametreli adresler (?sirala=, ?kategori=, ?donus= …) denetleyicide tek adımda temiz adrese yönlenir
    $eskiParametre = array_intersect(array_keys($_GET), [...LISTE_ALANLARI, 'kategori', 'donus']);
    if (egik_yol($hamYol) !== $hamYol && !$eskiParametre) {
        $sorgu = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_QUERY);
        $hedef = str_starts_with($hamYol, '/uye/') ? strtolower(egik_yol($hamYol)) : egik_yol($hamYol); // profil: tek adımda küçük harf
        yonlendir($hedef . ($sorgu !== '' ? '?' . $sorgu : ''), 301);
    }
}
$r->calistir(istek_yontemi(), istek_yolu());
