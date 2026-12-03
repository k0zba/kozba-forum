<?php
/**
 * Hesap: giriş / çıkış, kayıt + e-posta doğrulama, şifremi unuttum / sıfırlama, şifre ve e-posta değişikliği,
 * profil düzenleme, uygulama parolaları ve bildirimler.
 * Hesap varlığını sızdırmamak için "şifremi unuttum" ve "doğrulamayı yeniden gönder" her zaman aynı yanıtı verir.
 */
declare(strict_types=1);

function misafir_olmali(): void
{
    if (aktif_kullanici()) {
        yonlendir(url('/'));
    }
}

/** Tek kullanımlık jeton üretir (önceki aynı türdeki jetonlar silinir); e-postaya giden ham jetonu döndürür */
function jeton_olustur(int $kullaniciId, string $tur, int $saniye, string $veri = ''): string
{
    sorgu('DELETE FROM jetonlar WHERE kullanici_id = ? AND tur = ?', [$kullaniciId, $tur]);
    $jeton = rastgele_jeton(32);
    ekle('jetonlar', ['kullanici_id' => $kullaniciId, 'tur' => $tur, 'ozet' => jeton_ozet($jeton), 'veri' => $veri, 'bitis' => date('Y-m-d H:i:s', time() + $saniye)]);
    return $jeton;
}

function jeton_bul(string $jeton, string $tur): ?array
{
    sorgu('DELETE FROM jetonlar WHERE bitis < NOW()');
    return tek('SELECT * FROM jetonlar WHERE ozet = ? AND tur = ?', [jeton_ozet($jeton), $tur]);
}

function dogrulama_postasi(array $u): void
{
    $jeton = jeton_olustur((int) $u['id'], 'dogrulama', 48 * 3600);
    eposta_gonder($u['eposta'], ayar('site.ad') . ' hesabınızı doğrulayın', 'dogrulama', ['u' => $u, 'adres' => tam_url('/dogrula/' . $jeton)]);
}

/* ---------- Giriş / çıkış ---------- */

function giris(): void
{
    misafir_olmali();
    // Eski /giris?donus=… adresleri: dönüş oturuma yazılır, temiz /giris adresine kalıcı yönlenir
    if (isset($_GET['donus'])) {
        $_SESSION['giris_donus'] = guvenli_donus(girdi('donus'), '/');
        yonlendir(url('/giris'), 301);
    }
    // Giriş bağlantısına tıklanan site içi sayfa (Referer) dönüş adresi olur
    if (istek_yontemi() === 'GET' && ($ref = (string) ($_SERVER['HTTP_REFERER'] ?? '')) !== '' && parse_url($ref, PHP_URL_HOST) === parse_url('//' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST)) {
        $refYol = (string) parse_url($ref, PHP_URL_PATH) . (($q = parse_url($ref, PHP_URL_QUERY)) ? '?' . $q : '');
        if (!preg_match('#^/(giris|kayit|cikis|sifremi-unuttum|sifre-sifirla|dogrula|eposta-onayla)(/|\?|$)#', $refYol)) {
            $_SESSION['giris_donus'] = guvenli_donus($refYol, '/');
        }
    }
    $donus = guvenli_donus($_SESSION['giris_donus'] ?? '/', '/');
    $hata = null;
    $turnstile = turnstile_giris_acik();
    if ($turnstile) {
        csp_gonder(['script' => [TURNSTILE_KAYNAK], 'frame' => [TURNSTILE_KAYNAK], 'connect' => [TURNSTILE_KAYNAK]]);
    }
    // İnsan doğrulaması şifreden önce: başarısızsa şifre denenmez, deneme sayacı da artmaz
    if (istek_yontemi() === 'POST' && $turnstile && !turnstile_dogrula()) {
        $hata = 'Güvenlik doğrulaması tamamlanamadı. Kutucuğu işaretleyip tekrar deneyin.';
    } elseif (istek_yontemi() === 'POST') {
        $kimlik = mb_substr(girdi('kimlik'), 0, 190);
        $sifre = (string) ($_POST['sifre'] ?? '');
        $ipAnahtar = 'giris-ip:' . istek_ip();
        $u = tek('SELECT * FROM kullanicilar WHERE kadi = ? OR eposta = ?', [$kimlik, tr_kucuk($kimlik)]);
        // Hesap sayacı bulunan hesabın kimliğine bağlı: "ádmin", "àdmin" gibi harmanlama eşdeğerleri ayrı sayaç açamaz
        $hesapAnahtar = $u ? 'giris-hesap:#' . $u['id'] : 'giris-hesap:' . tr_kucuk($kimlik);
        if (!sinir_kontrol($ipAnahtar, 20, 900, false) || !sinir_kontrol($hesapAnahtar, 6, 900, false)) {
            $hata = 'Çok fazla başarısız deneme. 15 dakika sonra tekrar deneyin ya da şifrenizi sıfırlayın.';
        } else {
            // Hesap yoksa da sabit bir özet doğrulanır (zamanlama farkıyla hesap tespiti yapılmasın)
            $dogru = password_verify($sifre, $u['sifre_ozet'] ?? password_hash('sahte-' . random_int(0, PHP_INT_MAX), PASSWORD_DEFAULT));
            if (!$u || !$dogru) {
                sinir_kontrol($ipAnahtar, 20, 900);
                sinir_kontrol($hesapAnahtar, 6, 900);
                $hata = 'Kullanıcı adı / e-posta ya da şifre hatalı.';
            } elseif ($u['durum'] === 'bekliyor') {
                $_SESSION['dogrulama_eposta'] = $u['eposta'];
                $hata = 'E-posta adresiniz henüz doğrulanmadı. Gelen kutunuzdaki bağlantıya tıklayın ya da yeni bağlantı isteyin.';
            } elseif ($u['durum'] === 'askida') {
                $hata = 'Hesabınız askıya alınmış. Yönetimle iletişime geçin.';
            } else {
                sinir_sifirla($hesapAnahtar);
                if (password_needs_rehash($u['sifre_ozet'], PASSWORD_DEFAULT)) {
                    sorgu('UPDATE kullanicilar SET sifre_ozet = ? WHERE id = ?', [password_hash($sifre, PASSWORD_DEFAULT), $u['id']]);
                }
                unset($_SESSION['giris_donus']);
                giris_yap($u, !empty($_POST['hatirla']));
                flas('basari', 'Hoş geldiniz, ' . gorunen_ad($u) . '!');
                yonlendir($donus);
            }
        }
    }
    sayfa('hesap/giris', ['baslik' => 'Giriş yap', 'hata' => $hata, 'kimlik' => girdi('kimlik'), 'dogrulama_iste' => !empty($_SESSION['dogrulama_eposta']), 'robots' => 'noindex',
        'turnstile_site' => $turnstile ? (string) ayar('kayit.turnstile_site') : '']);
}

function cikis(): void
{
    cikis_yap();
    flas('bilgi', 'Oturumunuz kapatıldı.');
    yonlendir(url('/'));
}

/* ---------- Kayıt ve doğrulama ---------- */

function kayit(): void
{
    misafir_olmali();
    if (!kayit_acik()) {
        sayfa('hesap/kayit-kapali', ['baslik' => 'Kayıtlar kapalı', 'robots' => 'noindex']);
    }
    $hatalar = [];
    $turnstile = turnstile_acik();
    $soruAcik = kayit_soru_acik();
    if ($turnstile) {
        csp_gonder(['script' => [TURNSTILE_KAYNAK], 'frame' => [TURNSTILE_KAYNAK], 'connect' => [TURNSTILE_KAYNAK]]);
    }
    if (istek_yontemi() === 'POST') {
        $kadi = girdi('kadi');
        $eposta = tr_kucuk(girdi('eposta'));
        $sifre = (string) ($_POST['sifre'] ?? '');
        if (bot_mu()) {
            $hatalar['genel'] = 'Kayıt tamamlanamadı. Lütfen tekrar deneyin.';
        } elseif (!sinir_kontrol('kayit-ip:' . istek_ip(), 5, 3600)) {
            $hatalar['genel'] = 'Bu ağdan çok fazla kayıt denemesi yapıldı. Bir saat sonra tekrar deneyin.';
        } elseif ($turnstile && !turnstile_dogrula()) {
            $hatalar['turnstile'] = 'Güvenlik doğrulaması tamamlanamadı. Kutucuğu işaretleyip tekrar deneyin.';
        }
        if ($soruAcik && !kayit_cevabi_dogru(girdi('kayit_cevap'))) {
            $hatalar['kayit_cevap'] = 'Cevap doğru değil. Soruyu okuyup tekrar deneyin.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $kadi)) {
            $hatalar['kadi'] = 'Kullanıcı adı 3–30 karakter olmalı; yalnızca harf (Türkçe karakter olmadan), rakam ve alt çizgi kullanılabilir.';
        } elseif (in_array(strtolower($kadi), ['admin', 'yonetim', 'yonetici', 'moderator', 'api', 'destek', 'sistem', 'root'], true) || deger('SELECT 1 FROM kullanicilar WHERE kadi = ?', [$kadi])) {
            $hatalar['kadi'] = 'Bu kullanıcı adı alınmış.';
        }
        if (!filter_var($eposta, FILTER_VALIDATE_EMAIL) || mb_strlen($eposta) > 190) {
            $hatalar['eposta'] = 'Geçerli bir e-posta adresi girin.';
        }
        if ($e = parola_hatasi($sifre, $kadi, $eposta)) {
            $hatalar['sifre'] = $e;
        } elseif ($sifre !== (string) ($_POST['sifre2'] ?? '')) {
            $hatalar['sifre2'] = 'Şifreler eşleşmiyor.';
        }
        if (empty($_POST['kurallar'])) {
            $hatalar['kurallar'] = 'Devam etmek için topluluk kurallarını kabul edin.';
        }
        if (!$hatalar && !kayit_eposta_onayi()) {
            // E-posta onayı kapalı: hesap hemen açılır ve oturum başlar
            if (deger('SELECT 1 FROM kullanicilar WHERE eposta = ?', [$eposta])) {
                $hatalar['eposta'] = 'Bu e-posta adresiyle zaten bir hesap var. Giriş yapın ya da şifrenizi sıfırlayın.';
            } else {
                $id = ekle('kullanicilar', ['kadi' => $kadi, 'eposta' => $eposta, 'sifre_ozet' => password_hash($sifre, PASSWORD_DEFAULT), 'ad' => mb_substr(girdi('ad'), 0, 80), 'durum' => 'aktif', 'eposta_dogrulandi' => date('Y-m-d H:i:s')]);
                $yeni = kullanici($id);
                unset($_SESSION['kayit_soru']);
                eski_temizle();
                telegram_yeni_uye($yeni);
                giris_yap($yeni);
                flas('basari', 'Hoş geldiniz, ' . gorunen_ad($yeni) . '! Hesabınız açıldı.');
                yonlendir(url('/'));
            }
        }
        if (!$hatalar) {
            $mevcut = tek('SELECT * FROM kullanicilar WHERE eposta = ?', [$eposta]);
            if ($mevcut) {
                // Hesap varlığını sızdırmamak için aynı sonuç sayfası gösterilir; sahibine bilgi postası gider
                eposta_gonder($eposta, ayar('site.ad') . ' — bu adresle zaten bir hesap var', 'hesap-var', ['u' => $mevcut, 'giris' => tam_url('/giris'), 'sifirla' => tam_url('/sifremi-unuttum')]);
            } else {
                $id = ekle('kullanicilar', ['kadi' => $kadi, 'eposta' => $eposta, 'sifre_ozet' => password_hash($sifre, PASSWORD_DEFAULT), 'ad' => mb_substr(girdi('ad'), 0, 80), 'durum' => 'bekliyor']);
                $yeni = kullanici($id);
                dogrulama_postasi($yeni);
                telegram_yeni_uye($yeni);
            }
            unset($_SESSION['kayit_soru']);
            eski_temizle();
            $_SESSION['dogrulama_eposta'] = $eposta;
            sayfa('hesap/posta-gonderildi', ['baslik' => 'E-postanızı kontrol edin', 'eposta' => $eposta, 'tur' => 'kayit', 'robots' => 'noindex']);
        }
        eski_girdi_sakla(['kadi', 'eposta', 'ad']);
    }
    sayfa('hesap/kayit', ['baslik' => 'Kayıt ol', 'hatalar' => $hatalar, 'robots' => 'noindex', 'eposta_onayi' => kayit_eposta_onayi(),
        'turnstile_site' => $turnstile ? (string) ayar('kayit.turnstile_site') : '', 'kayit_sorusu' => $soruAcik ? kayit_sorusu()[1] : '']);
}

function dogrula(string $jeton): void
{
    $j = jeton_bul($jeton, 'dogrulama');
    if (!$j) {
        flas('hata', 'Doğrulama bağlantısı geçersiz ya da süresi dolmuş. Yeni bağlantı isteyebilirsiniz.');
        yonlendir(url('/dogrulama-gonder'));
    }
    sorgu("UPDATE kullanicilar SET durum = IF(durum = 'bekliyor', 'aktif', durum), eposta_dogrulandi = NOW() WHERE id = ?", [$j['kullanici_id']]);
    sorgu('DELETE FROM jetonlar WHERE id = ?', [$j['id']]);
    $u = kullanici((int) $j['kullanici_id']);
    unset($_SESSION['dogrulama_eposta']);
    if ($u && $u['durum'] === 'aktif') {
        giris_yap($u);
        flas('basari', 'E-postanız doğrulandı. Topluluğa hoş geldiniz!');
    }
    yonlendir(url('/'));
}

function dogrulama_gonder(): void
{
    misafir_olmali();
    if (istek_yontemi() === 'POST') {
        $eposta = tr_kucuk(girdi('eposta'));
        if (filter_var($eposta, FILTER_VALIDATE_EMAIL) && sinir_kontrol('dogrulama:' . istek_ip(), 5, 3600)) {
            $u = tek("SELECT * FROM kullanicilar WHERE eposta = ? AND durum = 'bekliyor'", [$eposta]);
            if ($u) {
                dogrulama_postasi($u);
            }
        }
        sayfa('hesap/posta-gonderildi', ['baslik' => 'E-postanızı kontrol edin', 'eposta' => $eposta, 'tur' => 'dogrulama', 'robots' => 'noindex']);
    }
    sayfa('hesap/dogrulama-gonder', ['baslik' => 'Doğrulama bağlantısı', 'eposta' => (string) ($_SESSION['dogrulama_eposta'] ?? ''), 'robots' => 'noindex']);
}

/* ---------- Şifremi unuttum / sıfırlama ---------- */

function sifremi_unuttum(): void
{
    misafir_olmali();
    if (istek_yontemi() === 'POST') {
        $eposta = tr_kucuk(girdi('eposta'));
        if (filter_var($eposta, FILTER_VALIDATE_EMAIL) && sinir_kontrol('sifre-ip:' . istek_ip(), 8, 3600) && sinir_kontrol('sifre-eposta:' . $eposta, 3, 3600)) {
            $u = tek("SELECT * FROM kullanicilar WHERE eposta = ? AND durum <> 'askida'", [$eposta]);
            if ($u) {
                $jeton = jeton_olustur((int) $u['id'], 'sifre', 3600);
                eposta_gonder($u['eposta'], ayar('site.ad') . ' şifre sıfırlama', 'sifre-sifirla', ['u' => $u, 'adres' => tam_url('/sifre-sifirla/' . $jeton), 'ip' => istek_ip()]);
            }
        }
        sayfa('hesap/posta-gonderildi', ['baslik' => 'E-postanızı kontrol edin', 'eposta' => $eposta, 'tur' => 'sifre', 'robots' => 'noindex']);
    }
    sayfa('hesap/sifremi-unuttum', ['baslik' => 'Şifremi unuttum', 'robots' => 'noindex']);
}

function sifre_sifirla(string $jeton): void
{
    $j = jeton_bul($jeton, 'sifre');
    if (!$j) {
        flas('hata', 'Sıfırlama bağlantısı geçersiz ya da süresi dolmuş. Yeni bağlantı isteyin.');
        yonlendir(url('/sifremi-unuttum'));
    }
    $u = kullanici((int) $j['kullanici_id']);
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $sifre = (string) ($_POST['sifre'] ?? '');
        if ($e = parola_hatasi($sifre, $u['kadi'], $u['eposta'])) {
            $hatalar['sifre'] = $e;
        } elseif ($sifre !== (string) ($_POST['sifre2'] ?? '')) {
            $hatalar['sifre2'] = 'Şifreler eşleşmiyor.';
        }
        if (!$hatalar) {
            // Bağlantı e-postaya gittiği için e-posta adresi de doğrulanmış sayılır
            sorgu("UPDATE kullanicilar SET sifre_ozet = ?, durum = IF(durum = 'bekliyor', 'aktif', durum), eposta_dogrulandi = COALESCE(eposta_dogrulandi, NOW()) WHERE id = ?", [password_hash($sifre, PASSWORD_DEFAULT), $u['id']]);
            sorgu("DELETE FROM jetonlar WHERE kullanici_id = ? AND tur = 'sifre'", [$u['id']]);
            diger_oturumlari_kapat((int) $u['id']);
            sinir_sifirla('giris-hesap:#' . $u['id']);
            sorgu('DELETE FROM uygulama_parolalari WHERE kullanici_id = ?', [$u['id']]); // ele geçirilmiş hesapta kalıcı API erişimi kalmasın
            eposta_gonder($u['eposta'], ayar('site.ad') . ' şifreniz değiştirildi', 'sifre-degisti', ['u' => $u, 'ip' => istek_ip()]);
            flas('basari', 'Şifreniz değiştirildi. Yeni şifrenizle giriş yapabilirsiniz.');
            yonlendir(url('/giris'));
        }
    }
    sayfa('hesap/sifre-sifirla', ['baslik' => 'Yeni şifre belirleyin', 'hatalar' => $hatalar, 'u' => $u, 'robots' => 'noindex']);
}

/* ---------- Giriş yapmış kullanıcı: profil, şifre, e-posta ---------- */

function profil_duzenle(): void
{
    $u = giris_gerekli();
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $veri = [
            'ad' => mb_substr(girdi('ad'), 0, 80),
            'unvan' => mb_substr(girdi('unvan'), 0, 80),
            'konum' => mb_substr(girdi('konum'), 0, 80),
            'biyografi' => mb_substr(girdi('biyografi'), 0, 500),
            'web' => mb_substr(girdi('web'), 0, 190),
            'bildirim_eposta' => empty($_POST['bildirim_eposta']) ? 0 : 1,
        ];
        if ($veri['web'] !== '' && !preg_match('~^https?://[^\s"<>]+$~i', $veri['web'])) {
            $hatalar['web'] = 'Web adresi http:// ya da https:// ile başlamalı.';
        }
        if (!empty($_FILES['avatar']['name'])) {
            $s = gorsel_yukle($_FILES['avatar'], 'avatar');
            if (isset($s['hata'])) {
                $hatalar['avatar'] = $s['hata'];
            } else {
                if ($u['avatar'] && is_file(KOK . '/yuklemeler/avatar/' . $u['avatar'])) {
                    @unlink(KOK . '/yuklemeler/avatar/' . $u['avatar']);
                }
                $veri['avatar'] = $s['ad'];
            }
        } elseif (!empty($_POST['avatar_kaldir']) && $u['avatar']) {
            @unlink(KOK . '/yuklemeler/avatar/' . $u['avatar']);
            $veri['avatar'] = '';
        }
        if (!$hatalar) {
            guncelle('kullanicilar', (int) $u['id'], $veri);
            flas('basari', 'Profiliniz güncellendi.');
            yonlendir(url('/hesap'));
        }
    }
    sayfa('hesap/profil', ['baslik' => 'Profil ayarları', 'u' => $u, 'hatalar' => $hatalar, 'sekme' => 'profil', 'robots' => 'noindex']);
}

function sifre_degistir(): void
{
    $u = giris_gerekli();
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $mevcut = (string) ($_POST['mevcut'] ?? '');
        $sifre = (string) ($_POST['sifre'] ?? '');
        if (!sinir_kontrol('sifre-degis:' . $u['id'], 8, 900)) {
            $hatalar['mevcut'] = 'Çok fazla deneme yapıldı. Biraz sonra tekrar deneyin.';
        } elseif (!password_verify($mevcut, $u['sifre_ozet'])) {
            $hatalar['mevcut'] = 'Mevcut şifreniz hatalı.';
        }
        if ($e = parola_hatasi($sifre, $u['kadi'], $u['eposta'])) {
            $hatalar['sifre'] = $e;
        } elseif ($sifre !== (string) ($_POST['sifre2'] ?? '')) {
            $hatalar['sifre2'] = 'Şifreler eşleşmiyor.';
        } elseif ($sifre === $mevcut) {
            $hatalar['sifre'] = 'Yeni şifre mevcut şifreden farklı olmalı.';
        }
        if (!$hatalar) {
            sorgu('UPDATE kullanicilar SET sifre_ozet = ? WHERE id = ?', [password_hash($sifre, PASSWORD_DEFAULT), $u['id']]);
            diger_oturumlari_kapat((int) $u['id']);
            if (!empty($_POST['hatirla_yenile'])) {
                hatirla_cerezi_olustur((int) $u['id']);
            }
            eposta_gonder($u['eposta'], ayar('site.ad') . ' şifreniz değiştirildi', 'sifre-degisti', ['u' => $u, 'ip' => istek_ip()]);
            flas('basari', 'Şifreniz değiştirildi. Diğer cihazlardaki oturumlar kapatıldı.');
            yonlendir(url('/hesap/sifre'));
        }
    }
    sayfa('hesap/sifre', ['baslik' => 'Şifre değiştir', 'u' => $u, 'hatalar' => $hatalar, 'sekme' => 'sifre', 'robots' => 'noindex']);
}

/** Hesap şifresini deneme sınırıyla doğrular (15 dakikada 8 hatalı deneme). */
function sifre_dogrula_sinirli(array $u, string $sifre, ?string &$hata, string $hataMetni = 'Şifreniz hatalı.'): bool
{
    $anahtar = 'sifre-dogrula:' . $u['id'];
    if (!sinir_kontrol($anahtar, 8, 900, false)) {
        $hata = 'Çok fazla hatalı deneme yapıldı. 15 dakika sonra tekrar deneyin.';
        return false;
    }
    if (!password_verify($sifre, $u['sifre_ozet'])) {
        sinir_kontrol($anahtar, 8, 900);
        $hata = $hataMetni;
        return false;
    }
    return true;
}

function eposta_degistir(): void
{
    $u = giris_gerekli();
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $yeni = tr_kucuk(girdi('eposta'));
        if (!sifre_dogrula_sinirli($u, (string) ($_POST['sifre'] ?? ''), $hata)) {
            $hatalar['sifre'] = $hata;
        }
        if (!filter_var($yeni, FILTER_VALIDATE_EMAIL) || $yeni === $u['eposta']) {
            $hatalar['eposta'] = 'Mevcut adresinizden farklı, geçerli bir e-posta girin.';
        }
        if (!$hatalar && sinir_kontrol('eposta-degis:' . $u['id'], 5, 3600)) {
            if (!deger('SELECT 1 FROM kullanicilar WHERE eposta = ?', [$yeni])) {
                $jeton = jeton_olustur((int) $u['id'], 'eposta', 24 * 3600, $yeni);
                eposta_gonder($yeni, ayar('site.ad') . ' yeni e-posta adresinizi onaylayın', 'eposta-onayla', ['u' => $u, 'adres' => tam_url('/eposta-onayla/' . $jeton), 'yeni' => $yeni]);
            }
            eposta_gonder($u['eposta'], ayar('site.ad') . ' e-posta değişikliği istendi', 'eposta-degisiyor', ['u' => $u, 'yeni' => $yeni]);
            flas('basari', 'Onay bağlantısı ' . $yeni . ' adresine gönderildi. Bağlantıya tıklayınca adresiniz değişecek.');
            yonlendir(url('/hesap/eposta'));
        }
    }
    sayfa('hesap/eposta', ['baslik' => 'E-posta adresi', 'u' => $u, 'hatalar' => $hatalar, 'sekme' => 'eposta', 'robots' => 'noindex']);
}

function eposta_onayla(string $jeton): void
{
    $j = jeton_bul($jeton, 'eposta');
    if (!$j || deger('SELECT 1 FROM kullanicilar WHERE eposta = ?', [$j['veri']])) {
        flas('hata', 'Onay bağlantısı geçersiz ya da süresi dolmuş.');
        yonlendir(url('/hesap/eposta'));
    }
    sorgu('UPDATE kullanicilar SET eposta = ?, eposta_dogrulandi = NOW() WHERE id = ?', [$j['veri'], $j['kullanici_id']]);
    sorgu('DELETE FROM jetonlar WHERE id = ?', [$j['id']]);
    flas('basari', 'E-posta adresiniz güncellendi.');
    yonlendir(url(aktif_kullanici() ? '/hesap/eposta' : '/giris'));
}

/* ---------- Uygulama parolaları ---------- */

/** 24 karakterlik, 4'lü gruplar hâlinde okunabilir parola (benzer harfler yok) */
function uygulama_parolasi_uret(): string
{
    $abc = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $p = '';
    for ($i = 0; $i < 24; $i++) {
        $p .= $abc[random_int(0, strlen($abc) - 1)];
    }
    return implode(' ', str_split($p, 4));
}

function uygulama_parolalari(): void
{
    api_acik() || bulunamadi();
    $u = giris_gerekli();
    $yeni = null;
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        $ad = mb_substr(girdi('ad'), 0, 80);
        if (mb_strlen($ad) < 2) {
            $hatalar['ad'] = 'Parolaya tanıyabileceğiniz bir ad verin (ör. "Otomasyon betiği").';
        } elseif ((int) deger('SELECT COUNT(*) FROM uygulama_parolalari WHERE kullanici_id = ?', [$u['id']]) >= 20) {
            $hatalar['ad'] = 'En fazla 20 uygulama parolası oluşturabilirsiniz. Kullanmadıklarınızı silin.';
        } elseif (!sifre_dogrula_sinirli($u, (string) ($_POST['sifre'] ?? ''), $hata, 'Hesap şifreniz hatalı.')) {
            $hatalar['sifre'] = $hata;
        } else {
            $parola = uygulama_parolasi_uret();
            $sade = str_replace(' ', '', $parola);
            ekle('uygulama_parolalari', ['kullanici_id' => $u['id'], 'ad' => $ad, 'ozet' => password_hash($sade, PASSWORD_DEFAULT), 'on_ek' => substr($sade, 0, 4)]);
            $yeni = ['ad' => $ad, 'parola' => $parola];
        }
    }
    $liste = hepsi('SELECT * FROM uygulama_parolalari WHERE kullanici_id = ? ORDER BY id DESC', [$u['id']]);
    header('Cache-Control: no-store');
    sayfa('hesap/uygulama-parolalari', ['baslik' => 'Uygulama parolaları', 'u' => $u, 'liste' => $liste, 'yeni' => $yeni, 'hatalar' => $hatalar, 'sekme' => 'uygulama', 'robots' => 'noindex']);
}

function uygulama_parolasi_sil(string $id): void
{
    $u = giris_gerekli();
    sorgu('DELETE FROM uygulama_parolalari WHERE id = ? AND kullanici_id = ?', [(int) $id, $u['id']]);
    flas('basari', 'Uygulama parolası iptal edildi; onu kullanan uygulamalar artık erişemez.');
    yonlendir(url('/hesap/uygulama-parolalari'));
}

/* ---------- Bildirimler ---------- */

function bildirim_listesi(): void
{
    $u = giris_gerekli();
    $liste = bildirimler($u['id'], 30, sayfa_no());
    sayfa('bildirimler', ['baslik' => 'Bildirimler', 'u' => $u, 'liste' => $liste, 'robots' => 'noindex']);
}

function bildirimler_okundu(): void
{
    $u = giris_gerekli();
    sorgu('UPDATE bildirimler SET okundu = 1 WHERE kullanici_id = ?', [$u['id']]);
    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        json_cevap(['tamam' => true]);
    }
    yonlendir(url('/bildirimler'));
}

function bildirim_ac(string $id): void
{
    $u = giris_gerekli();
    $b = tek('SELECT b.*, g.slug, g.tur AS gonderi_tur FROM bildirimler b LEFT JOIN gonderiler g ON g.id = b.gonderi_id WHERE b.id = ? AND b.kullanici_id = ?', [(int) $id, $u['id']]);
    if (!$b) {
        bulunamadi();
    }
    sorgu('UPDATE bildirimler SET okundu = 1 WHERE id = ?', [$b['id']]);
    yonlendir(bildirim_url($b));
}
