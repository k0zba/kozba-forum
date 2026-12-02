<?php
/**
 * Roller ve izinler. Roller `roller` tablosunda durur: yerleşik dört rol (uye, yazar, moderator, yonetici) silinemez,
 * yönetim panelinden yeni roller eklenebilir. Her rolün izinleri JSON listesi olarak saklanır ve Roller sayfasından düzenlenir.
 * - Yönetici rolü her zaman bütün izinlere sahiptir (kilitlenme olmasın diye değiştirilemez).
 * - Roller sayfası (rol_yonet) yalnızca Yönetici rolüne açıktır: izin dağıtma yetkisi devredilemez.
 * - Yönetim izinleri (gonderi_yonet, uye_yonet…) ancak "panel" izniyle birlikte geçerlidir.
 * Tablo henüz yoksa (güncelleme komutu çalışmadan önce) yerleşik varsayılanlarla çalışır.
 */
declare(strict_types=1);

/** grup => [ad, ikon, [izin => [ad, açıklama, ikon]]] */
const YETKI_GRUPLARI = [
    'icerik' => ['İçerik', 'pencil-simple-line', [
        'tartisma_ac' => ['Konu açma', 'Forumlarda yeni tartışma başlatabilir.', 'chat-circle-dots'],
        'yanitla' => ['Yanıt ve yorum yazma', 'Konulara yanıt, blog yazılarına yorum yazabilir.', 'arrow-bend-up-left'],
        'blog_yaz' => ['Blog yazısı yazma', 'Blog bölümünde yazı yayımlayabilir.', 'article'],
        'gorsel_yukle' => ['Görsel yükleme', 'Düzenleyiciye ve kapak alanına görsel yükleyebilir (WebP’ye çevrilir).', 'image-square'],
        'begen' => ['Beğenme', 'Konuları, blog yazılarını ve yanıtları beğenebilir.', 'heart'],
        'kendi_duzenle' => ['Kendi içeriğini düzenleme', 'Kendi konusunu, yazısını ve yanıtlarını düzenleyebilir.', 'pencil-simple'],
        'kendi_sil' => ['Kendi içeriğini silme', 'Yanıt almamış kendi konusunu ve kendi yanıtlarını silebilir.', 'trash-simple'],
        'yuksek_sinir' => ['Yüksek gönderi sınırı', 'Saatte 8 yerine 30 gönderi (API’de 20 yerine 120).', 'speedometer'],
    ]],
    'moderasyon' => ['Moderasyon', 'shield-check', [
        'ekip_forumu' => ['Yalnız ekip forumlarına yazma', '“Yalnız ekip” işaretli forumlarda (ör. Duyurular) konu açabilir.', 'megaphone'],
        'kilitli_yanitla' => ['Kilitli konulara yanıt', 'Yanıtlara kapatılmış konulara yine de yazabilir.', 'lock-key-open'],
        'baskasini_duzenle' => ['Başkalarının içeriğini düzenleme', 'Tüm konu, yazı ve yanıtları düzenleyebilir.', 'note-pencil'],
        'baskasini_sil' => ['Başkalarının içeriğini silme', 'Tüm konu, yazı ve yanıtları silebilir (geri alınabilir).', 'trash'],
        'cozum_sec' => ['Her konuda çözüm seçme', 'Konu sahibi olmasa da bir yanıtı çözüm olarak işaretleyebilir.', 'check-circle'],
        'sabitle' => ['Konu sabitleme', 'Konuları forumun en üstüne sabitleyebilir.', 'push-pin'],
        'kilitle' => ['Konuyu yanıtlara kapatma', 'Konuları kilitleyip yeniden açabilir.', 'lock-simple'],
        'one_cikar' => ['Anasayfada öne çıkarma', 'Konu ve yazıları anasayfada öne çıkarabilir.', 'star'],
        'bakimda_gir' => ['Bakım modunda siteye girme', 'Site bakımdayken de forumu kullanabilir.', 'wrench'],
    ]],
    'yonetim' => ['Yönetim paneli', 'gauge', [
        'panel' => ['Yönetim paneline giriş', 'Özet sayfasını ve istatistikleri görür. Bu gruptaki diğer izinler için gereklidir.', 'gauge'],
        'gonderi_yonet' => ['Gönderileri yönetme', 'Gönderiler bölümü: toplu silme, geri alma, taşıma, yayınlama.', 'chats-circle'],
        'yanit_yonet' => ['Yanıtları yönetme', 'Yanıtlar bölümü: silme ve geri alma.', 'chat-centered-text'],
        'kalici_sil' => ['Kalıcı silme', 'Silinmiş gönderileri geri dönüşsüz kaldırabilir.', 'x-circle'],
        'uye_yonet' => ['Üyeleri yönetme', 'Rol (Yönetici hariç) ve durum değiştirme, oturum kapatma, içerik gizleme.', 'users'],
        'kategori_yonet' => ['Kategorileri yönetme', 'Bölüm ve forum ekleme, düzenleme, sıralama, silme.', 'folder-simple'],
        'kayit_gor' => ['İşlem kaydını görme', 'Tüm yönetim işlemlerinin geçmişini görür.', 'clock-counter-clockwise'],
        'menu_yonet' => ['Menüleri yönetme', 'Üst menü, mobil menü ve alt bilgi bağlantılarını düzenleme.', 'list'],
        'bot_yonet' => ['AI botu yönetme', 'AI Bot bölümü: bot hesapları, otomatik konu / yanıt, promptlar ve API anahtarları.', 'robot'],
        'ayar_yonet' => ['Site ayarları', 'Site ayarları, bakım modu, etiketler ve sunucu ortam raporu.', 'gear-six'],
    ]],
];

/** Rozet renkleri (tam sınıf adları: Tailwind tarayabilsin) */
const ROL_RENKLERI = [
    'rose' => ['Kırmızı', 'bg-rose-500/10 text-rose-700 dark:text-rose-400', 'bg-rose-500'],
    'violet' => ['Mor', 'bg-violet-500/10 text-violet-700 dark:text-violet-400', 'bg-violet-500'],
    'sky' => ['Mavi', 'bg-sky-500/10 text-sky-700 dark:text-sky-400', 'bg-sky-500'],
    'teal' => ['Turkuaz', 'bg-teal-500/10 text-teal-700 dark:text-teal-400', 'bg-teal-500'],
    'emerald' => ['Yeşil', 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400', 'bg-emerald-500'],
    'amber' => ['Amber', 'bg-amber-500/10 text-amber-800 dark:text-amber-400', 'bg-amber-500'],
    'orange' => ['Turuncu', 'bg-orange-500/10 text-orange-700 dark:text-orange-400', 'bg-orange-500'],
    'fuchsia' => ['Pembe', 'bg-fuchsia-500/10 text-fuchsia-700 dark:text-fuchsia-400', 'bg-fuchsia-500'],
    'slate' => ['Gri', 'bg-slate-500/10 text-slate-700 dark:text-slate-300', 'bg-slate-500'],
];

const YERLESIK_ROLLER = [
    'yonetici' => ['Yönetici', 'Sitenin tamamını yönetir; tüm izinlere sahiptir.', 'rose', 1],
    'moderator' => ['Moderatör', 'Topluluğu yönetir: içerik düzenler, siler, sabitler ve kilitler.', 'violet', 2],
    'yazar' => ['Yazar', 'Blog yazısı yayımlar; daha yüksek gönderi sınırı vardır.', 'sky', 3],
    'uye' => ['Üye', 'Kayıt olan herkesin varsayılan rolü.', 'slate', 99],
];

function tum_yetkiler(): array
{
    $l = [];
    foreach (YETKI_GRUPLARI as [, , $izinler]) {
        array_push($l, ...array_keys($izinler));
    }
    return $l;
}

/** Yerleşik rollerin başlangıç izinleri */
function varsayilan_yetkiler(string $rol): array
{
    $uye = ['tartisma_ac', 'yanitla', 'gorsel_yukle', 'begen', 'kendi_duzenle', 'kendi_sil'];
    $yazar = [...$uye, 'blog_yaz', 'yuksek_sinir'];
    return match ($rol) {
        'yonetici' => tum_yetkiler(),
        'moderator' => [...$yazar, ...array_keys(YETKI_GRUPLARI['moderasyon'][2]), 'panel', 'gonderi_yonet', 'yanit_yonet'],
        'yazar' => $yazar,
        default => $uye,
    };
}

/** Eksik yerleşik rolleri ekler (ilk çalışmada tablo boşken) */
function roller_tohumla(): void
{
    foreach (YERLESIK_ROLLER as $anahtar => [$ad, $aciklama, $renk, $sira]) {
        sorgu('INSERT IGNORE INTO roller (anahtar, ad, aciklama, renk, yetkiler, sistem, sira) VALUES (?, ?, ?, ?, ?, 1, ?)',
            [$anahtar, $ad, $aciklama, $renk, json_encode(varsayilan_yetkiler($anahtar)), $sira]);
    }
}

/** Tüm roller: anahtar => satır ('yetkiler' çözülmüş dizi). İstek başına bir kez okunur. */
function roller(bool $yenile = false): array
{
    static $r = null;
    if ($r !== null && !$yenile) {
        return $r;
    }
    try {
        $satirlar = hepsi('SELECT * FROM roller ORDER BY sira, id');
        if (count(array_intersect(array_column($satirlar, 'anahtar'), array_keys(YERLESIK_ROLLER))) < count(YERLESIK_ROLLER)) {
            roller_tohumla();
            $satirlar = hepsi('SELECT * FROM roller ORDER BY sira, id');
        }
    } catch (PDOException) {
        $satirlar = [];
        foreach (YERLESIK_ROLLER as $anahtar => [$ad, $aciklama, $renk, $sira]) {
            $satirlar[] = ['id' => 0, 'anahtar' => $anahtar, 'ad' => $ad, 'aciklama' => $aciklama, 'renk' => $renk, 'sistem' => 1, 'sira' => $sira, 'yetkiler' => json_encode(varsayilan_yetkiler($anahtar))];
        }
    }
    $tum = tum_yetkiler();
    $r = [];
    foreach ($satirlar as $s) {
        $s['yetkiler'] = $s['anahtar'] === 'yonetici' ? $tum : array_values(array_intersect($tum, (array) (json_decode((string) $s['yetkiler'], true) ?: [])));
        $r[$s['anahtar']] = $s;
    }
    return $r;
}

function rol_bilgi(?string $anahtar): array
{
    $r = roller();
    return $r[(string) $anahtar] ?? $r['uye'];
}

function rol_adi(?string $anahtar): string
{
    return (string) rol_bilgi($anahtar)['ad'];
}

/** Rozet sınıfları; Üye rolü için rozet gösterilmez ('') */
function rol_rozet_sinifi(?string $anahtar): string
{
    if ((string) $anahtar === 'uye' || !isset(roller()[(string) $anahtar])) {
        return '';
    }
    return ROL_RENKLERI[rol_bilgi($anahtar)['renk']][1] ?? ROL_RENKLERI['slate'][1];
}

/** Kullanıcının rolünde bu izin var mı? */
function yetki_var(?array $u, string $izin): bool
{
    if (!$u || ($u['durum'] ?? '') !== 'aktif') {
        return false;
    }
    if ($u['rol'] === 'yonetici') {
        return true;
    }
    $izinler = rol_bilgi($u['rol'])['yetkiler'];
    if ($izin !== 'panel' && isset(YETKI_GRUPLARI['yonetim'][2][$izin]) && !in_array('panel', $izinler, true)) {
        return false;
    }
    return in_array($izin, $izinler, true);
}

function rol_uye_sayilari(): array
{
    return array_map('intval', array_column(hepsi('SELECT rol, COUNT(*) n FROM kullanicilar GROUP BY rol'), 'n', 'rol'));
}
