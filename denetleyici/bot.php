<?php
/**
 * Yönetim › AI Bot: genel durum + günlük görev + çalıştırıcılar, bot hesapları, prompt yönetimi ve sağlayıcı ayarları.
 * İzin: bot_yonet. Çekirdek iş mantığı cekirdek/bot.php'de.
 */
declare(strict_types=1);

require_once KOK . '/denetleyici/yonetim.php';
require_once CEKIRDEK . '/bot.php';

/** Bot tabloları yoksa (sunucuda `arac.php guncelle` henüz çalışmadıysa) sema.sql'deki tanımlardan oluşturur */
function bot_tablolari_hazirla(): void
{
    try {
        deger('SELECT 1 FROM bot_gorevler LIMIT 1');
        deger('SELECT 1 FROM bot_promptlar LIMIT 1');
        deger('SELECT 1 FROM bot_uyeler LIMIT 1');
        return;
    } catch (PDOException) {
    }
    foreach (explode(";\n", (string) file_get_contents(KOK . '/kurulum/sema.sql')) as $s) {
        $s = trim((string) preg_replace('/^--.*$/m', '', $s));
        if (stripos($s, 'CREATE TABLE IF NOT EXISTS bot_') === 0) {
            vt()->exec($s);
        }
    }
}

function bot_sayfa(string $gorunum, array $veri): never
{
    yonetim_sayfa('bot-' . $gorunum, $veri);
}

/* ---------- Genel durum ---------- */

function bot_ozet(): void
{
    $u = yonetim_erisim('bot_yonet');
    bot_tablolari_hazirla();
    $botSayisi = tek('SELECT COUNT(*) toplam, COALESCE(SUM(b.aktif = 1 AND k.durum = \'aktif\'), 0) aktif FROM bot_uyeler b JOIN kullanicilar k ON k.id = b.kullanici_id');
    $istatistik = [
        'uye' => (int) $botSayisi['toplam'], 'uye_aktif' => (int) $botSayisi['aktif'],
        'forum' => count(secilebilir_forumlar(null)), 'kategori' => (int) deger('SELECT COUNT(*) FROM kategoriler WHERE ust_id IS NULL'),
        'yanit' => (int) deger("SELECT COUNT(*) FROM yanitlar y JOIN bot_uyeler b ON b.kullanici_id = y.kullanici_id WHERE y.durum = 'yayinda'"),
        'konu' => (int) deger("SELECT COUNT(*) FROM gonderiler g JOIN bot_uyeler b ON b.kullanici_id = g.kullanici_id WHERE g.durum = 'yayinda'"),
        'bugun' => (int) deger("SELECT COUNT(*) FROM bot_gorevler WHERE durum = 'tamam' AND bitis >= CURDATE()"),
        'hata_bugun' => (int) deger("SELECT COUNT(*) FROM bot_gorevler WHERE durum = 'hata' AND bitis >= CURDATE()"),
    ];
    bot_sayfa('ozet', [
        'baslik' => 'AI Bot', 'u' => $u, 'istatistik' => $istatistik, 'gorev' => bot_gorev(), 'yapi' => bot_yapilandirma(),
        'bekleyen' => bot_bekleyen_sayisi(), 'planli' => (int) deger("SELECT COUNT(*) FROM bot_gorevler WHERE durum = 'bekliyor' AND zaman > NOW()"),
        'sonraki' => deger("SELECT MIN(zaman) FROM bot_gorevler WHERE durum = 'bekliyor' AND zaman > NOW()"),
        'son_gorevler' => hepsi("SELECT g.*, u.kadi, gg.slug AS g_slug, gg.tur AS g_tur FROM bot_gorevler g LEFT JOIN kullanicilar u ON u.id = g.kullanici_id LEFT JOIN gonderiler gg ON gg.id = g.gonderi_id WHERE g.durum IN ('tamam', 'hata') ORDER BY g.bitis DESC, g.id DESC LIMIT 15"),
        'forumlar' => secilebilir_forumlar(null), 'agac' => kategori_agaci(),
        'promptlar' => hepsi('SELECT id, ad, tur, kategori_id FROM bot_promptlar ORDER BY tur, ad'),
        'cron_son' => (string) ayar('bot.cron_son', ''), 'isle' => girdi('isle') === '1',
    ]);
}

/** Çalıştır düğmeleri: bot hesabı açar ya da yanıt / konu görevlerini kuyruğa ekler (sayfadaki işleyici hemen çalıştırır) */
function bot_calistir(): void
{
    $u = yonetim_erisim('bot_yonet');
    $eylem = girdi('eylem');
    $adet = max(1, min($eylem === 'uye' ? 50 : 20, (int) girdi('adet', '1')));
    $kategori = (int) girdi('kategori_id');
    $promptId = (int) girdi('prompt_id') ?: null;
    $donus = url('/yonetim/bot');
    if ($eylem === 'uye') {
        $adlar = bot_uye_olustur($adet);
        yonetim_kaydet($u, 'bot_uye', 'sistem', null, count($adlar) . ' bot hesabı açıldı');
        flas('basari', count($adlar) . ' bot hesabı açıldı: @' . implode(', @', array_slice($adlar, 0, 8)) . (count($adlar) > 8 ? '…' : ''));
        yonlendir(guvenli_donus(girdi('donus'), $donus));
    }
    $eylemler = ['yanit' => ['yanit', 'son_cevapsiz'], 'kategori_yanit' => ['yanit', 'kategori'], 'rastgele_yanit' => ['yanit', 'rastgele'], 'son_yanit' => ['yanit', 'son_konular'],
        'konu' => ['konu', ''], 'kategori_konu' => ['konu', '']];
    if (!isset($eylemler[$eylem])) {
        flas('hata', 'Geçersiz işlem.');
        yonlendir($donus);
    }
    if (!bot_hazir()) {
        flas('hata', 'Önce AI Bot › Ayarlar sekmesinden sağlayıcıyı ve API anahtarını kaydedin.');
        yonlendir(url('/yonetim/bot/ayarlar'));
    }
    if (in_array($eylem, ['kategori_yanit', 'kategori_konu'], true) && !$kategori) {
        flas('hata', 'Kategori seçin.');
        yonlendir($donus);
    }
    if (!(int) deger("SELECT COUNT(*) FROM bot_uyeler b JOIN kullanicilar k ON k.id = b.kullanici_id WHERE b.aktif = 1 AND k.durum = 'aktif'")) {
        flas('hata', 'Etkin bot hesabı yok. Önce "Kullanıcı oluştur" ile birkaç bot açın.');
        yonlendir($donus);
    }
    [$tur, $hedef] = $eylemler[$eylem];
    bot_kuyruga_ekle($tur, $adet, $hedef === '' ? 'son_cevapsiz' : $hedef, in_array($eylem, ['kategori_yanit', 'kategori_konu', 'konu'], true) ? $kategori : 0, $promptId);
    yonetim_kaydet($u, 'bot_calistir', 'sistem', null, $adet . ' ' . ($tur === 'konu' ? 'konu' : 'yanıt') . ' görevi (' . $eylem . ')');
    flas('bilgi', $adet . ' ' . ($tur === 'konu' ? 'konu açma' : 'yanıt') . ' görevi sıraya alındı; aşağıda çalışıyor.');
    yonlendir($donus . '?isle=1#isleyici');
}

/** Sayfadaki işleyici (fetch): zamanı gelen tek görevi çalıştırır */
function bot_isle(): void
{
    yonetim_erisim('bot_yonet');
    session_write_close(); // uzun AI çağrısı sırasında diğer sekmeler beklemesin
    $s = bot_hazir() ? bot_siradaki_isle() : null;
    $islenen = $s ? ['durum' => $s['durum'], 'metin' => ($s['tur'] === 'konu' ? 'Konu: ' : 'Yanıt: ') . $s['sonuc']] : null;
    json_cevap(['islenen' => $islenen, 'bekleyen' => $s ? bot_bekleyen_sayisi() : 0]);
}

/** Günlük görev: kaydet | baslat (bugün hemen planla) | durdur */
function bot_gorev_ayarla(): void
{
    $u = yonetim_erisim('bot_yonet');
    $c = bot_gorev();
    $islem = girdi('islem');
    if ($islem === 'durdur') {
        $c['acik'] = false;
        ayarlari_kaydet(['bot.gorev' => $c]);
        $n = sorgu("DELETE FROM bot_gorevler WHERE durum = 'bekliyor' AND kaynak = 'gorev'")->rowCount();
        yonetim_kaydet($u, 'bot_gorev', 'sistem', null, 'Durduruldu; ' . $n . ' planlı görev silindi');
        flas('basari', 'Günlük görev durduruldu. ' . $n . ' planlı görev iptal edildi.');
        yonlendir(url('/yonetim/bot'));
    }
    $c['uye_gun'] = max(0, min(50, (int) girdi('uye_gun')));
    $c['yorum_gun'] = max(0, min(200, (int) girdi('yorum_gun')));
    $c['konu_gun'] = max(0, min(50, (int) girdi('konu_gun')));
    $c['yorum_tipi'] = isset(BOT_YANIT_HEDEFLERI[girdi('yorum_tipi')]) ? girdi('yorum_tipi') : 'son_cevapsiz';
    $c['kategori_id'] = (int) girdi('kategori_id');
    $c['baslangic'] = max(0, min(23, (int) girdi('baslangic', '9')));
    $c['saat'] = max(1, min(24, (int) girdi('saat', '12')));
    if ($c['yorum_tipi'] === 'kategori' && !$c['kategori_id']) {
        flas('hata', '"Kategori" yorum tipi için bir kategori seçin.');
        yonlendir(url('/yonetim/bot') . '#gorev');
    }
    if ($islem === 'baslat') {
        if (!bot_hazir()) {
            flas('hata', 'Önce AI Bot › Ayarlar sekmesinden API anahtarını kaydedin.');
            yonlendir(url('/yonetim/bot/ayarlar'));
        }
        $c['acik'] = true;
        ayarlari_kaydet(['bot.gorev' => $c]);
        $n = bot_gorev_planla(true);
        yonetim_kaydet($u, 'bot_gorev', 'sistem', null, 'Başlatıldı: ' . $c['uye_gun'] . ' üye, ' . $c['yorum_gun'] . ' yorum, ' . $c['konu_gun'] . ' konu / gün');
        flas('basari', 'Günlük görev başladı. ' . ($c['uye_gun'] ? $c['uye_gun'] . ' bot hesabı açıldı, ' : '') . $n . ' görev önümüzdeki ' . $c['saat'] . ' saate yayıldı. Durdurulana kadar her gün saat ' . sprintf('%02d:00', $c['baslangic']) . '’dan itibaren tekrarlar.');
    } else {
        ayarlari_kaydet(['bot.gorev' => $c]);
        yonetim_kaydet($u, 'bot_gorev', 'sistem', null, 'Ayarlar kaydedildi');
        flas('basari', 'Günlük görev ayarları kaydedildi.' . ($c['acik'] ? ' Yeni değerler yarınki planda geçerli olur; hemen uygulamak için "Bugün çalıştır".' : ''));
    }
    yonlendir(url('/yonetim/bot') . '#gorev');
}

/* ---------- Bot hesapları ---------- */

function bot_kullanicilar(): void
{
    $u = yonetim_erisim('bot_yonet');
    bot_tablolari_hazirla();
    if (istek_yontemi() === 'POST') {
        $islem = girdi('islem');
        $id = (int) girdi('id');
        if ($islem === 'olustur') {
            $adlar = bot_uye_olustur(max(1, min(50, (int) girdi('adet', '1'))));
            yonetim_kaydet($u, 'bot_uye', 'sistem', null, count($adlar) . ' bot hesabı açıldı');
            flas('basari', count($adlar) . ' bot hesabı açıldı.');
        } elseif ($islem === 'ekle') {
            $k = kullanici_kadi(ltrim(trim(girdi('kadi')), '@'));
            if (!$k) {
                flas('hata', 'Bu kullanıcı adında bir üye yok.');
            } elseif (yetki_var($k, 'panel')) {
                flas('hata', 'Yönetim ekibindeki hesaplar bot yapılamaz.');
            } else {
                sorgu('INSERT IGNORE INTO bot_uyeler (kullanici_id) VALUES (?)', [$k['id']]);
                yonetim_kaydet($u, 'bot_uye', 'kullanici', (int) $k['id'], '@' . $k['kadi'] . ' bot listesine eklendi');
                flas('basari', '@' . $k['kadi'] . ' artık bot görevlerinde kullanılabilir.');
            }
        } elseif ($islem === 'degistir' && $id) {
            sorgu('UPDATE bot_uyeler SET aktif = 1 - aktif WHERE kullanici_id = ?', [$id]);
            flas('basari', 'Bot durumu değişti.');
        } elseif ($islem === 'cikar' && $id) {
            $k = kullanici($id);
            $icerik = $k ? (int) deger('SELECT (SELECT COUNT(*) FROM gonderiler WHERE kullanici_id = ?) + (SELECT COUNT(*) FROM yanitlar WHERE kullanici_id = ?)', [$id, $id]) : 0;
            sorgu('DELETE FROM bot_uyeler WHERE kullanici_id = ?', [$id]);
            if ($k && $icerik === 0 && str_ends_with((string) $k['eposta'], '@bot.invalid')) {
                sorgu('DELETE FROM kullanicilar WHERE id = ?', [$id]); // içeriği olmayan, bot için açılmış hesap tamamen silinir
                $not = 'hesap silindi';
            } else {
                $not = 'bot listesinden çıkarıldı (içerikleri olduğu için hesap durur)';
            }
            yonetim_kaydet($u, 'bot_uye', 'kullanici', $id, '@' . ($k['kadi'] ?? $id) . ' ' . $not);
            flas('basari', '@' . ($k['kadi'] ?? $id) . ' ' . $not . '.');
        }
        yonlendir(url('/yonetim/bot/kullanicilar'));
    }
    $sayfa = sayfa_no();
    $toplam = (int) deger('SELECT COUNT(*) FROM bot_uyeler');
    $liste = hepsi('SELECT k.*, b.aktif AS bot_aktif, (SELECT MAX(bitis) FROM bot_gorevler g WHERE g.kullanici_id = k.id AND g.durum = \'tamam\') AS son_bot FROM bot_uyeler b JOIN kullanicilar k ON k.id = b.kullanici_id ORDER BY b.olusturma DESC, k.id DESC LIMIT 50 OFFSET ' . (($sayfa - 1) * 50));
    bot_sayfa('kullanicilar', ['baslik' => 'AI Bot · Kullanıcılar', 'u' => $u, 'liste' => $liste, 'toplam' => $toplam, 'sayfa' => $sayfa]);
}

/* ---------- Promptlar ---------- */

function bot_promptlar(): void
{
    $u = yonetim_erisim('bot_yonet');
    bot_tablolari_hazirla();
    $hatalar = [];
    $duzenle = (int) girdi('duzenle');
    $ek = $duzenle ? tek('SELECT * FROM bot_promptlar WHERE id = ?', [$duzenle]) : null;
    $ekVeri = $ek ?? ['ad' => '', 'tur' => 'yanit', 'kategori_id' => null, 'icerik' => ''];
    if (istek_yontemi() === 'POST') {
        $islem = girdi('islem');
        $cokSatir = fn(string $a) => trim(str_replace(["\r\n", "\r"], "\n", (string) ($_POST[$a] ?? '')));
        if ($islem === 'ana') {
            $yanit = $cokSatir('prompt_yanit');
            $konu = $cokSatir('prompt_konu');
            if (mb_strlen($yanit) > 8000 || mb_strlen($konu) > 8000) {
                flas('hata', 'Promptlar en fazla 8.000 karakter olabilir.');
            } else {
                // Varsayılanla aynıysa boş saklanır: sonraki sürümlerde varsayılan iyileşirse otomatik gelir
                ayarlari_kaydet(['bot.prompt_yanit' => $yanit === BOT_VARSAYILAN_YANIT_PROMPT ? '' : $yanit, 'bot.prompt_konu' => $konu === BOT_VARSAYILAN_KONU_PROMPT ? '' : $konu]);
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Ana promptlar');
                flas('basari', 'Ana promptlar kaydedildi.' . ($yanit === '' || $konu === '' ? ' Boş bırakılan alan varsayılan şablonu kullanır.' : ''));
            }
            yonlendir(url('/yonetim/bot/promptlar') . '#ana');
        } elseif ($islem === 'secenekler') {
            $kayit = [];
            foreach (BOT_SECENEKLER as $a => $_) {
                $satirlar = array_slice(array_values(array_filter(array_map(fn($x) => mb_substr(trim($x), 0, 200), preg_split('/\R/u', $cokSatir('secenek_' . $a))), fn($x) => $x !== '')), 0, 300);
                $kayit['bot.secenek.' . $a] = implode("\n", $satirlar);
            }
            ayarlari_kaydet($kayit);
            yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Konu seçenekleri');
            flas('basari', 'Konu seçenekleri kaydedildi.');
            yonlendir(url('/yonetim/bot/promptlar') . '#secenekler');
        } elseif ($islem === 'ek_kaydet') {
            $ekVeri = ['ad' => trim(mb_substr((string) preg_replace('/\s+/u', ' ', girdi('ad')), 0, 80)), 'tur' => girdi('tur') === 'konu' ? 'konu' : 'yanit',
                'kategori_id' => (int) girdi('kategori_id') ?: null, 'icerik' => $cokSatir('icerik')];
            if (mb_strlen($ekVeri['ad']) < 2) {
                $hatalar['ad'] = 'Hatırlatıcı bir ad yazın.';
            }
            if (mb_strlen($ekVeri['icerik']) < 20) {
                $hatalar['icerik'] = 'Prompt en az 20 karakter olmalı.';
            } elseif (mb_strlen($ekVeri['icerik']) > 8000) {
                $hatalar['icerik'] = 'Prompt en fazla 8.000 karakter olabilir.';
            }
            if ($ekVeri['kategori_id'] && !deger('SELECT 1 FROM kategoriler WHERE id = ?', [$ekVeri['kategori_id']])) {
                $hatalar['kategori_id'] = 'Geçerli bir kategori seçin.';
            }
            if (!$hatalar) {
                if ($ek) {
                    guncelle('bot_promptlar', (int) $ek['id'], $ekVeri);
                } else {
                    ekle('bot_promptlar', $ekVeri);
                }
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, '"' . $ekVeri['ad'] . '" ' . ($ek ? 'güncellendi' : 'eklendi'));
                flas('basari', '"' . $ekVeri['ad'] . '" promptu kaydedildi.');
                yonlendir(url('/yonetim/bot/promptlar') . '#ek');
            }
        } elseif ($islem === 'ek_sil') {
            $p = tek('SELECT * FROM bot_promptlar WHERE id = ?', [(int) girdi('id')]);
            if ($p) {
                sorgu('DELETE FROM bot_promptlar WHERE id = ?', [$p['id']]);
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, '"' . $p['ad'] . '" silindi');
                flas('basari', '"' . $p['ad'] . '" promptu silindi.');
            }
            yonlendir(url('/yonetim/bot/promptlar') . '#ek');
        }
    }
    $secenekler = [];
    foreach (BOT_SECENEKLER as $a => $_) {
        $secenekler[$a] = implode("\n", bot_secenek_listesi($a));
    }
    bot_sayfa('promptlar', ['baslik' => 'AI Bot · Promptlar', 'u' => $u, 'hatalar' => $hatalar, 'ek' => $ek, 'ek_veri' => $ekVeri,
        'prompt_yanit' => bot_yanit_promptu(), 'prompt_konu' => bot_konu_promptu(), 'secenekler' => $secenekler,
        'ek_promptlar' => hepsi('SELECT p.*, k.ad AS kategori_ad FROM bot_promptlar p LEFT JOIN kategoriler k ON k.id = p.kategori_id ORDER BY p.tur, p.ad'),
        'agac' => kategori_agaci()]);
}

/* ---------- Sağlayıcı ayarları ---------- */

function bot_ayarlar(): void
{
    $u = yonetim_erisim('bot_yonet');
    bot_tablolari_hazirla();
    $hatalar = [];
    if (istek_yontemi() === 'POST') {
        if (girdi('islem') === 'test') {
            if (!sinir_kontrol('bot-test:' . $u['id'], 20, 3600)) {
                flas('hata', 'Çok fazla deneme yapıldı; biraz sonra tekrar deneyin.');
                yonlendir(url('/yonetim/bot/ayarlar'));
            }
            session_write_close();
            $c = bot_yapilandirma();
            $bas = microtime(true);
            [$metin, $hata] = bot_ai('Yalnızca "Bağlantı tamam" yaz.', '', $c, 300);
            $sure = number_format(microtime(true) - $bas, 1, ',', '');
            session_start();
            flas($metin !== null ? 'basari' : 'hata', $metin !== null ? $c['ad'] . ' / ' . $c['model'] . ' çalışıyor (' . $sure . ' sn). Model yanıtı: "' . kisalt(bot_metin_temizle($metin), 120) . '"' : $hata);
            yonlendir(url('/yonetim/bot/ayarlar'));
        }
        $kayit = [];
        $saglayici = isset(BOT_SAGLAYICILAR[girdi('saglayici')]) ? girdi('saglayici') : bot_saglayici();
        $kayit['bot.saglayici'] = $saglayici;
        foreach (BOT_SAGLAYICILAR as $s => [$ad, $varsayilanAdres]) {
            $model = trim(girdi('model_' . $s));
            if ($model !== '' && !preg_match('/^[A-Za-z0-9._:\/-]{2,80}$/', $model)) {
                $hatalar['model_' . $s] = 'Model adı yalnızca harf, rakam ve . _ : / - içerebilir.';
            }
            $kayit['bot.model.' . $s] = $model;
            $adres = trim(girdi('adres_' . $s));
            if ($adres !== '' && (!filter_var($adres, FILTER_VALIDATE_URL) || !str_starts_with($adres, 'https://'))) {
                $hatalar['adres_' . $s] = 'https:// ile başlayan tam bir adres girin (boş bırakırsanız varsayılan kullanılır).';
            }
            $kayit['bot.adres.' . $s] = $adres === $varsayilanAdres ? '' : $adres;
            if (!empty($_POST['anahtar_' . $s . '_sil'])) {
                $kayit['bot.anahtar.' . $s] = '';
            } elseif (($a = trim((string) ($_POST['anahtar_' . $s] ?? ''))) !== '') {
                if (strlen($a) > 300 || preg_match('/\s/', $a)) {
                    $hatalar['anahtar_' . $s] = 'API anahtarı boşluk içermemeli.';
                }
                $kayit['bot.anahtar.' . $s] = $a;
            }
        }
        $kayit['bot.sicaklik'] = max(0.0, min(1.5, (float) str_replace(',', '.', girdi('sicaklik', '0.9'))));
        $kayit['bot.token'] = max(200, min(8000, (int) girdi('token', '1500')));
        if (!$hatalar) {
            ayarlari_kaydet($kayit);
            yonetim_kaydet($u, 'bot_ayar', 'sistem', null, BOT_SAGLAYICILAR[$saglayici][0] . ' / ' . bot_yapilandirma($saglayici)['model']);
            flas('basari', 'Bot ayarları kaydedildi. Etkin sağlayıcı: ' . BOT_SAGLAYICILAR[$saglayici][0] . '.');
            yonlendir(url('/yonetim/bot/ayarlar'));
        }
    }
    $yapilar = [];
    foreach (BOT_SAGLAYICILAR as $s => $_) {
        $yapilar[$s] = bot_yapilandirma($s) + ['model_ham' => (string) ayar('bot.model.' . $s, ''), 'adres_ham' => (string) ayar('bot.adres.' . $s, '')];
    }
    bot_sayfa('ayarlar', ['baslik' => 'AI Bot · Ayarlar', 'u' => $u, 'hatalar' => $hatalar, 'saglayici' => bot_saglayici(), 'yapilar' => $yapilar,
        'sicaklik' => (float) ayar('bot.sicaklik', 0.9), 'token' => (int) ayar('bot.token', 1500), 'cron_son' => (string) ayar('bot.cron_son', '')]);
}
