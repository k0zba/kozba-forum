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
    $adres = url('/yonetim/bot/promptlar');
    $cokSatir = fn(string $a) => trim(str_replace(["\r\n", "\r"], "\n", (string) ($_POST[$a] ?? '')));
    $temizAd = fn(string $a, int $n) => trim(mb_substr((string) preg_replace('/\s+/u', ' ', girdi($a)), 0, $n));
    $sablonlar = bot_konu_sablonlari();
    $varsayilan = bot_varsayilan_konu_sablonu();
    $sablonBul = function (int $id) use ($sablonlar): ?array {
        foreach ($sablonlar as $s) {
            if ($s['id'] === $id) {
                return $s;
            }
        }
        return null;
    };

    // Düzenlenen konu şablonu: ?sablon=ID | yeni; verilmezse varsayılan (ya da ilk) şablon
    $sablonParam = (string) girdi('sablon');
    $sablon = $sablonParam === 'yeni' ? null : ($sablonBul((int) $sablonParam) ?? $sablonBul($varsayilan) ?? ($sablonlar[0] ?? null));
    $sablonVeri = $sablon ?? ['id' => 0, 'ad' => '', 'aciklama' => '', 'kategori_id' => null, 'giris' => '', 'gelisme' => '', 'sonuc' => '', 'ekbilgi' => ''];
    if ($sablonParam === 'yeni' && ($kaynak = $sablonBul($varsayilan) ?? ($sablonlar[0] ?? null))) {
        $sablonVeri = ['ad' => '', 'aciklama' => '', 'id' => 0, 'kategori_id' => null] + $kaynak; // yeni şablon varsayılanın istemleriyle başlar
    }

    $duzenle = (int) girdi('duzenle');
    $ek = $duzenle ? tek("SELECT * FROM bot_promptlar WHERE id = ? AND tur = 'yanit'", [$duzenle]) : null;
    $ekVeri = $ek ?? ['ad' => '', 'kategori_id' => null, 'icerik' => ''];

    if (istek_yontemi() === 'POST') {
        $islem = girdi('islem');
        if ($islem === 'ana') {
            $yanit = $cokSatir('prompt_yanit');
            if (mb_strlen($yanit) > 8000) {
                flas('hata', 'Prompt en fazla 8.000 karakter olabilir.');
            } else {
                // Varsayılanla aynıysa boş saklanır: sonraki sürümlerde varsayılan iyileşirse otomatik gelir
                ayarlari_kaydet(['bot.prompt_yanit' => $yanit === BOT_VARSAYILAN_YANIT_PROMPT ? '' : $yanit]);
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Ana yorum promptu');
                flas('basari', 'Ana yorum promptu kaydedildi.' . ($yanit === '' ? ' Boş bırakıldığı için varsayılan şablon kullanılacak.' : ''));
            }
            yonlendir($adres . '#ana');
        } elseif ($islem === 'secenekler') {
            $kayit = [];
            foreach (BOT_SECENEKLER as $a => $_) {
                $satirlar = array_slice(array_values(array_filter(array_map(fn($x) => mb_substr(trim($x), 0, 200), preg_split('/\R/u', $cokSatir('secenek_' . $a))), fn($x) => $x !== '')), 0, 300);
                $kayit['bot.secenek.' . $a] = implode("\n", $satirlar);
            }
            ayarlari_kaydet($kayit);
            yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Konu seçenekleri');
            flas('basari', 'Konu seçenekleri kaydedildi.');
            yonlendir($adres . '#secenekler');
        } elseif ($islem === 'sablon_kaydet') {
            $hedef = $sablonBul((int) girdi('id'));
            $sablonVeri = ['id' => $hedef['id'] ?? 0, 'ad' => $temizAd('ad', 80), 'aciklama' => $temizAd('aciklama', 200), 'kategori_id' => (int) girdi('kategori_id') ?: null,
                'giris' => $cokSatir('giris'), 'gelisme' => $cokSatir('gelisme'), 'sonuc' => $cokSatir('sonuc'), 'ekbilgi' => $cokSatir('ekbilgi')];
            $sablon = $hedef;
            if (mb_strlen($sablonVeri['ad']) < 2) {
                $hatalar['ad'] = 'Şablona hatırlatıcı bir ad verin.';
            }
            foreach (['giris' => 'Giriş', 'gelisme' => 'Gelişme', 'sonuc' => 'Sonuç', 'ekbilgi' => 'Ek bilgi'] as $a => $ad) {
                if (mb_strlen($sablonVeri[$a]) > 8000) {
                    $hatalar[$a] = $ad . ' en fazla 8.000 karakter olabilir.';
                }
            }
            if (mb_strlen($sablonVeri['giris'] . $sablonVeri['gelisme'] . $sablonVeri['sonuc']) < 20) {
                $hatalar['giris'] = 'En az bir istemi doldurun (boş istemler atlanır, hepsi boş olamaz).';
            }
            if ($sablonVeri['kategori_id'] && !deger('SELECT 1 FROM kategoriler WHERE id = ?', [$sablonVeri['kategori_id']])) {
                $hatalar['kategori_id'] = 'Geçerli bir kategori seçin.';
            }
            if (!$hatalar) {
                $kayit = ['ad' => $sablonVeri['ad'], 'tur' => 'konu', 'kategori_id' => $sablonVeri['kategori_id'],
                    'icerik' => json_encode(array_intersect_key($sablonVeri, array_flip(['aciklama', 'giris', 'gelisme', 'sonuc', 'ekbilgi'])), JSON_UNESCAPED_UNICODE)];
                if ($hedef) {
                    guncelle('bot_promptlar', $hedef['id'], $kayit);
                    $id = $hedef['id'];
                } else {
                    $id = (int) ekle('bot_promptlar', $kayit);
                }
                if (girdi('varsayilan') === '1' || !$varsayilan || !$sablonBul($varsayilan)) {
                    ayarlari_kaydet(['bot.konu_sablon' => $id]);
                }
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Konu şablonu "' . $sablonVeri['ad'] . '" ' . ($hedef ? 'güncellendi' : 'eklendi'));
                flas('basari', '"' . $sablonVeri['ad'] . '" şablonu kaydedildi.');
                yonlendir($adres . '?sablon=' . $id . '#sablonlar');
            }
        } elseif (in_array($islem, ['sablon_kopyala', 'sablon_sil', 'sablon_varsayilan'], true)) {
            $hedef = $sablonBul((int) girdi('id'));
            if (!$hedef) {
                flas('hata', 'Şablon bulunamadı.');
                yonlendir($adres . '#sablonlar');
            }
            if ($islem === 'sablon_kopyala') {
                $id = (int) ekle('bot_promptlar', ['ad' => mb_substr($hedef['ad'] . ' (kopya)', 0, 80), 'tur' => 'konu', 'kategori_id' => null,
                    'icerik' => json_encode(array_intersect_key($hedef, array_flip(['aciklama', 'giris', 'gelisme', 'sonuc', 'ekbilgi'])), JSON_UNESCAPED_UNICODE)]);
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Konu şablonu "' . $hedef['ad'] . '" kopyalandı');
                flas('basari', '"' . $hedef['ad'] . '" kopyalandı; kopyayı düzenleyebilirsiniz.');
                yonlendir($adres . '?sablon=' . $id . '#sablon-duzenle');
            }
            if ($islem === 'sablon_varsayilan') {
                ayarlari_kaydet(['bot.konu_sablon' => $hedef['id']]);
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Varsayılan konu şablonu: "' . $hedef['ad'] . '"');
                flas('basari', '"' . $hedef['ad'] . '" artık varsayılan konu şablonu.');
                yonlendir($adres . '?sablon=' . $hedef['id'] . '#sablonlar');
            }
            sorgu('DELETE FROM bot_promptlar WHERE id = ?', [$hedef['id']]);
            sorgu("UPDATE bot_gorevler SET prompt_id = NULL WHERE prompt_id = ? AND durum = 'bekliyor'", [$hedef['id']]);
            if ($hedef['id'] === $varsayilan) {
                $kalan = (int) deger("SELECT id FROM bot_promptlar WHERE tur = 'konu' ORDER BY id LIMIT 1");
                ayarlari_kaydet(['bot.konu_sablon' => $kalan]);
            }
            yonetim_kaydet($u, 'bot_prompt', 'sistem', null, 'Konu şablonu "' . $hedef['ad'] . '" silindi');
            flas('basari', '"' . $hedef['ad'] . '" şablonu silindi.');
            yonlendir($adres . '#sablonlar');
        } elseif ($islem === 'ek_kaydet') {
            $ekVeri = ['ad' => $temizAd('ad', 80), 'tur' => 'yanit', 'kategori_id' => (int) girdi('kategori_id') ?: null, 'icerik' => $cokSatir('icerik')];
            if (mb_strlen($ekVeri['ad']) < 2) {
                $hatalar['ek_ad'] = 'Hatırlatıcı bir ad yazın.';
            }
            if (mb_strlen($ekVeri['icerik']) < 20) {
                $hatalar['ek_icerik'] = 'Prompt en az 20 karakter olmalı.';
            } elseif (mb_strlen($ekVeri['icerik']) > 8000) {
                $hatalar['ek_icerik'] = 'Prompt en fazla 8.000 karakter olabilir.';
            }
            if ($ekVeri['kategori_id'] && !deger('SELECT 1 FROM kategoriler WHERE id = ?', [$ekVeri['kategori_id']])) {
                $hatalar['ek_icerik'] = 'Geçerli bir kategori seçin.';
            }
            if (!$hatalar) {
                if ($ek) {
                    guncelle('bot_promptlar', (int) $ek['id'], $ekVeri);
                } else {
                    ekle('bot_promptlar', $ekVeri);
                }
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, '"' . $ekVeri['ad'] . '" ' . ($ek ? 'güncellendi' : 'eklendi'));
                flas('basari', '"' . $ekVeri['ad'] . '" promptu kaydedildi.');
                yonlendir($adres . '#ek');
            }
        } elseif ($islem === 'ek_sil') {
            $p = tek("SELECT * FROM bot_promptlar WHERE id = ? AND tur = 'yanit'", [(int) girdi('id')]);
            if ($p) {
                sorgu('DELETE FROM bot_promptlar WHERE id = ?', [$p['id']]);
                yonetim_kaydet($u, 'bot_prompt', 'sistem', null, '"' . $p['ad'] . '" silindi');
                flas('basari', '"' . $p['ad'] . '" promptu silindi.');
            }
            yonlendir($adres . '#ek');
        }
    }
    $secenekler = [];
    foreach (BOT_SECENEKLER as $a => $_) {
        $secenekler[$a] = implode("\n", bot_secenek_listesi($a));
    }
    bot_sayfa('promptlar', ['baslik' => 'AI Bot · Promptlar', 'u' => $u, 'hatalar' => $hatalar, 'ek' => $ek, 'ek_veri' => $ekVeri,
        'prompt_yanit' => bot_yanit_promptu(), 'secenekler' => $secenekler, 'sablonlar' => $sablonlar, 'sablon' => $sablon, 'sablon_veri' => $sablonVeri,
        'varsayilan_sablon' => bot_varsayilan_konu_sablonu(),
        'ek_promptlar' => hepsi("SELECT p.*, k.ad AS kategori_ad FROM bot_promptlar p LEFT JOIN kategoriler k ON k.id = p.kategori_id WHERE p.tur = 'yanit' ORDER BY p.ad"),
        'agac' => kategori_agaci()]);
}

/* ---------- Sağlayıcı ayarları ---------- */

/** API adresi localhost / özel / ayrılmış bir IP'ye mi gidiyor? (iç ağ taraması ve anahtar sızıntısına karşı) */
function bot_adres_yerel_mi(string $adres): bool
{
    $host = strtolower(trim((string) parse_url($adres, PHP_URL_HOST), '[]'));
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
        return true;
    }
    $ipler = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
    foreach ($ipler as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return true;
        }
    }
    return false;
}

function bot_saglayici_yapisi(string $s): array
{
    return bot_yapilandirma($s) + ['model_ham' => (string) ayar('bot.model.' . $s, ''), 'adres_ham' => (string) ayar('bot.adres.' . $s, '')];
}

/** Seçilen sağlayıcının alanları (AJAX parçası): /yonetim/bot/ayarlar/saglayici/{s} */
function bot_ayarlar_saglayici(string $s): void
{
    yonetim_erisim('bot_yonet');
    if (!isset(BOT_SAGLAYICILAR[$s])) {
        bulunamadi();
    }
    header('Content-Type: text/html; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: private, no-store');
    echo gorunum_yakala('yonetim/bot-saglayici', ['s' => $s, 'y' => bot_saglayici_yapisi($s), 'hatalar' => []]);
    exit;
}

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
        // Yalnızca seçili sağlayıcının alanları işlenir; diğerlerinin model / adres / anahtarı olduğu gibi kalır
        foreach ([$saglayici => BOT_SAGLAYICILAR[$saglayici]] as $s => [$ad, $varsayilanAdres]) {
            if (!array_key_exists('model_' . $s, $_POST)) {
                break; // alanları sayfada yoktu (ör. JS kapalıyken sağlayıcı değişti): yalnızca etkin sağlayıcı değişir
            }
            $model = trim(girdi('model_' . $s));
            if ($model !== '' && !preg_match('/^[A-Za-z0-9._:\/-]{2,80}$/', $model)) {
                $hatalar['model_' . $s] = 'Model adı yalnızca harf, rakam ve . _ : / - içerebilir.';
            }
            $kayit['bot.model.' . $s] = $model;
            $adres = trim(girdi('adres_' . $s));
            if ($adres !== '' && (!filter_var($adres, FILTER_VALIDATE_URL) || !str_starts_with($adres, 'https://'))) {
                $hatalar['adres_' . $s] = 'https:// ile başlayan tam bir adres girin (boş bırakırsanız varsayılan kullanılır).';
            } elseif ($adres !== '' && bot_adres_yerel_mi($adres)) {
                $hatalar['adres_' . $s] = 'Yerel ya da iç ağ adresleri kullanılamaz.';
            }
            $kayit['bot.adres.' . $s] = $adres === $varsayilanAdres ? '' : $adres;
            // Adres değişirse kayıtlı anahtar yeni adrese gitmesin: anahtar yeniden girilmeli
            $eskiAdres = (string) ayar('bot.adres.' . $s, '');
            if ($kayit['bot.adres.' . $s] !== $eskiAdres && (string) ayar('bot.anahtar.' . $s, '') !== ''
                && trim((string) ($_POST['anahtar_' . $s] ?? '')) === '' && empty($_POST['anahtar_' . $s . '_sil'])) {
                $hatalar['anahtar_' . $s] = 'API adresini değiştirdiğiniz için anahtarı yeniden girin.';
            }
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
        $yapilar[$s] = bot_saglayici_yapisi($s);
    }
    $secili = $hatalar && isset(BOT_SAGLAYICILAR[girdi('saglayici')]) ? girdi('saglayici') : bot_saglayici();
    bot_sayfa('ayarlar', ['baslik' => 'AI Bot · Ayarlar', 'u' => $u, 'hatalar' => $hatalar, 'saglayici' => $secili, 'yapilar' => $yapilar,
        'sicaklik' => (float) ayar('bot.sicaklik', 0.9), 'token' => (int) ayar('bot.token', 1500), 'cron_son' => (string) ayar('bot.cron_son', '')]);
}
