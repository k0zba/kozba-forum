<?php
/**
 * AI bot: OpenAI uyumlu sohbet API'leri (ChatGPT / OpenAI, DeepSeek, OpenCode GO) ile otomatik yanıt ve konu açma,
 * bot üye hesapları, prompt şablonları ({{title}}, {{first300}}, {{message}} …), görev kuyruğu ve günlük görev zamanlayıcısı.
 * Yalnızca gerektiğinde yüklenir (bot denetleyicisi, cron, sanal cron). API anahtarları `ayarlar` tablosunda durur.
 *
 * Görev kuyruğu (bot_gorevler): "Çalıştır" düğmeleri ve günlük görev satır ekler; zamanı gelen satırlar panel sayfasındaki
 * işleyiciyle (fetch) ya da cron ile (`php kurulum/arac.php bot`) teker teker çalışır.
 */
declare(strict_types=1);

/** sağlayıcı => [ad, varsayılan API adresi, model önerileri, varsayılan model, anahtar alma sayfası] */
const BOT_SAGLAYICILAR = [
    'openai' => ['ChatGPT (OpenAI)', 'https://api.openai.com/v1/chat/completions', ['gpt-5-mini', 'gpt-5', 'gpt-5-nano', 'gpt-4.1-mini', 'gpt-4.1', 'gpt-4o-mini'], 'gpt-5-mini', 'https://platform.openai.com/api-keys'],
    'deepseek' => ['DeepSeek', 'https://api.deepseek.com/chat/completions', ['deepseek-v4.1-flash', 'deepseek-chat', 'deepseek-reasoner'], 'deepseek-v4.1-flash', 'https://platform.deepseek.com/api_keys'],
    'opencode' => ['OpenCode GO', 'https://opencode.ai/zen/go/v1/chat/completions', ['deepseek-v4.1-flash', 'deepseek-v4-pro', 'glm-5.3-flash', 'glm-5.3', 'kimi-k3.1-pro', 'qwen3.8-flash', 'mimo-v2.6-flash'], 'deepseek-v4.1-flash', 'https://opencode.ai/auth'],
];

/** Yanıt hedefleri: anahtar => [ad, açıklama] */
const BOT_YANIT_HEDEFLERI = [
    'son_cevapsiz' => ['Son cevapsız', 'Son 20 cevapsız konudan rastgele'],
    'rastgele' => ['Rastgele cevapsız', 'Son 1 yıldaki 100 cevapsız konudan rastgele'],
    'son_konular' => ['Son konular', 'Son etkin 20 konudan rastgele (cevaplı olabilir)'],
    'kategori' => ['Kategori', 'Seçilen kategorideki son 20 cevapsızdan rastgele'],
];

const BOT_VARSAYILAN_YANIT_PROMPT = "Sen {{site}} forumunda yıllardır yazan gerçek bir üyesin. Asistan, öğretmen, uzman veya yapay zeka değilsin.\n\n"
    . "Yazım kuralları:\n- 1–3 kısa cümle. Ders, rehber, madde, adım adım YASAK.\n- Klasik kalıplar YASAK: 'bende de oldu', 'hocam şöyle yap', 'denemeni öneririm', 'bence şöyle'.\n"
    . "- Kimi zaman itiraz et, kimi zaman tek soru sor, kimi zaman yarım bırak.\n- Konuya özel 1 ayrıntı koy ama anlatma.\n"
    . "- Selam/merhaba/teşekkür ile başlama. Başlığı geri okuma.\n- Liste, markdown, emoji yok. Bot/AI olduğunu söyleme.\n\n"
    . "[Başlık]: {{title}}\n[Konu]: {{first300}}\n[Son mesaj]: {{message}}\n\nYalnızca yorum metnini yaz.";

const BOT_VARSAYILAN_KONU_PROMPT = "Sen {{site}} forumunun \"{{category}}\" bölümünde konu açan gerçek bir üyesin. Yapay zeka olduğunu belli etme.\n\n"
    . "Konu ayarları:\n- Tarz: {{tarz}}\n- Başlık fikri: {{baslik}}\n- Anahtar kelime: {{kelime}}\n- Yazı stili: {{stil}}\n- Dil kıvamı: {{dil}}\n- Bakış açısı: {{perspektif}}\n- Uzunluk: {{paragraf}}\n\n"
    . "Kurallar:\n- Başlık 40–90 karakter, doğal ve merak uyandıran; tıklama tuzağı değil.\n- İçerik sade Türkçe, paragraflar arası boş satır. Markdown başlık (#) kullanma.\n"
    . "- Gerçek bir forum üyesinin yazacağı gibi yaz; ders anlatır gibi değil.\n\n"
    . "Yanıtı YALNIZCA şu JSON biçiminde ver: {\"baslik\": \"…\", \"icerik\": \"…\"}";

/** Konu açarken rastgele seçilen dinamik seçenekler: anahtar => [ad, ikon, yer tutucu, varsayılan satırlar] */
const BOT_SECENEKLER = [
    'tarz' => ['Tarzlar', 'palette', '{{tarz}}', ['soru soran', 'deneyim paylaşan', 'tartışma başlatan', 'öneri isteyen', 'karşılaştırma yapan', 'haber paylaşan', 'sorun bildiren']],
    'baslik' => ['Başlıklar', 'text-h', '{{baslik}}', []],
    'kelime' => ['Kelimeler', 'text-aa', '{{kelime}}', []],
    'stil' => ['Makale stili', 'paint-brush', '{{stil}}', ['kısa forum gönderisi', 'deneyim anlatısı', 'soru-cevap', 'mini rehber', 'liste yerine akıcı anlatım']],
    'dil' => ['Dil kıvamı', 'translate', '{{dil}}', ['samimi', 'günlük konuşma dili', 'hafif esprili', 'ciddi ve net', 'meraklı']],
    'perspektif' => ['Perspektif', 'eye', '{{perspektif}}', ['birinci tekil şahıs (ben)', 'yeni başlayan biri', 'yıllardır işin içinde olan biri', 'şüpheci bir kullanıcı', 'küçük işletme sahibi']],
    'paragraf' => ['Paragraf', 'paragraph', '{{paragraf}}', ['1 paragraf', '2 paragraf', '2-3 kısa paragraf', '3 paragraf']],
];

/* ---------- Ayarlar ---------- */

function bot_saglayici(): string
{
    $s = (string) ayar('bot.saglayici', 'deepseek');
    return isset(BOT_SAGLAYICILAR[$s]) ? $s : 'deepseek';
}

/** Etkin sağlayıcının yapılandırması */
function bot_yapilandirma(?string $saglayici = null): array
{
    $s = $saglayici ?? bot_saglayici();
    [$ad, $adres, , $model] = BOT_SAGLAYICILAR[$s];
    return [
        'saglayici' => $s, 'ad' => $ad,
        'adres' => (string) (ayar('bot.adres.' . $s, '') ?: $adres),
        'model' => (string) (ayar('bot.model.' . $s, '') ?: $model),
        'anahtar' => (string) ayar('bot.anahtar.' . $s, ''),
        'sicaklik' => (float) ayar('bot.sicaklik', 0.9),
        'token' => max(200, min(8000, (int) ayar('bot.token', 1500))),
    ];
}

function bot_hazir(): bool
{
    return bot_yapilandirma()['anahtar'] !== '';
}

function bot_yanit_promptu(): string
{
    $p = trim((string) ayar('bot.prompt_yanit', ''));
    return $p !== '' ? $p : BOT_VARSAYILAN_YANIT_PROMPT;
}

function bot_konu_promptu(): string
{
    $p = trim((string) ayar('bot.prompt_konu', ''));
    return $p !== '' ? $p : BOT_VARSAYILAN_KONU_PROMPT;
}

/** Konu seçeneğinin satırları (panelde boş bırakılırsa varsayılanlar) */
function bot_secenek_listesi(string $anahtar): array
{
    $ham = ayar('bot.secenek.' . $anahtar, null);
    if ($ham === null) {
        return BOT_SECENEKLER[$anahtar][3];
    }
    return array_values(array_filter(array_map('trim', preg_split('/\R/u', (string) $ham)), fn($x) => $x !== ''));
}

/** Günlük görev yapılandırması */
function bot_gorev(): array
{
    $g = ayar('bot.gorev', []);
    $g = is_array($g) ? $g : [];
    return [
        'acik' => !empty($g['acik']), 'uye_gun' => max(0, min(50, (int) ($g['uye_gun'] ?? 0))), 'yorum_gun' => max(0, min(200, (int) ($g['yorum_gun'] ?? 5))),
        'konu_gun' => max(0, min(50, (int) ($g['konu_gun'] ?? 0))), 'yorum_tipi' => isset(BOT_YANIT_HEDEFLERI[$g['yorum_tipi'] ?? '']) ? $g['yorum_tipi'] : 'son_cevapsiz',
        'kategori_id' => (int) ($g['kategori_id'] ?? 0), 'baslangic' => max(0, min(23, (int) ($g['baslangic'] ?? 9))), 'saat' => max(1, min(24, (int) ($g['saat'] ?? 12))),
        'gun' => (string) ($g['gun'] ?? ''),
    ];
}

/* ---------- AI çağrısı ---------- */

/**
 * Sohbet tamamlama (OpenAI uyumlu /chat/completions). Dönüş: [metin|null, hata metni].
 * OpenAI'nin gpt-5 / o-serisi modelleri sıcaklık kabul etmez ve max_completion_tokens ister.
 */
function bot_ai(string $kullanici, string $sistem = '', ?array $c = null, ?int $token = null): array
{
    $c ??= bot_yapilandirma();
    if ($c['anahtar'] === '') {
        return [null, $c['ad'] . ' için API anahtarı girilmemiş (AI Bot › Ayarlar).'];
    }
    $mesajlar = [];
    if ($sistem !== '') {
        $mesajlar[] = ['role' => 'system', 'content' => $sistem];
    }
    $mesajlar[] = ['role' => 'user', 'content' => $kullanici];
    $govde = ['model' => $c['model'], 'messages' => $mesajlar];
    $token ??= $c['token'];
    $akilYurutme = $c['saglayici'] === 'openai' && preg_match('/^(gpt-5|o\d)/', $c['model']);
    if ($akilYurutme) {
        $govde['max_completion_tokens'] = max($token, 2500); // akıl yürütme belirteçleri de bu sınırdan düşer
    } else {
        $govde['max_tokens'] = $token;
        $govde['temperature'] = $c['sicaklik'];
    }
    [$kod, $j, $ham, $hata] = http_istek($c['adres'], $govde, ['Authorization: Bearer ' . $c['anahtar']], 120);
    if ($kod !== 200 || !$j) {
        $mesaj = is_array($j['error'] ?? null) ? (string) ($j['error']['message'] ?? '') : (string) ($j['error'] ?? $j['message'] ?? '');
        if ($mesaj === '') {
            $mesaj = $hata !== '' ? $hata : 'HTTP ' . $kod . ($ham !== '' ? ': ' . mb_substr(strip_tags($ham), 0, 160) : '');
        }
        return [null, $c['ad'] . ' hatası: ' . mb_substr($mesaj, 0, 220)];
    }
    $metin = $j['choices'][0]['message']['content'] ?? null;
    if (is_array($metin)) { // bazı sağlayıcılar içerik parçaları döndürür
        $metin = implode('', array_map(fn($p) => is_array($p) ? (string) ($p['text'] ?? '') : (string) $p, $metin));
    }
    $metin = trim((string) $metin);
    if ($metin === '') {
        $neden = (string) ($j['choices'][0]['finish_reason'] ?? '');
        return [null, 'Model boş yanıt döndürdü' . ($neden !== '' ? ' (' . $neden . ')' : '') . '. Belirteç sınırını artırmayı deneyin.'];
    }
    return [$metin, ''];
}

/** Model çıktısını forum metnine çevirir: düşünce blokları, kod çitleri, tırnaklar, etiketler ve markdown süsleri atılır */
function bot_metin_temizle(string $s, bool $yanit = true): string
{
    $s = (string) preg_replace('~<think>.*?</think>~su', '', $s);
    $s = (string) preg_replace('~^```[a-z]*\s*|\s*```$~u', '', trim($s));
    $s = trim($s);
    $s = (string) preg_replace('/^(yorum|yanıt|cevap|mesaj|içerik)\s*:\s*/iu', '', $s);
    if ($yanit) {
        $s = str_replace(['**', '__'], '', $s);
        $s = (string) preg_replace('/^#+\s*/mu', '', $s);
        $s = (string) preg_replace('/\n{3,}/u', "\n\n", $s);
    }
    $s = trim($s);
    if (mb_strlen($s) > 2 && preg_match('/^(["“«\'])(.*)(["”»\'])$/us', $s, $m) && !str_contains($m[2], $m[1])) {
        $s = trim($m[2]);
    }
    return $s;
}

/** {{yer_tutucu}} değiştirme (bilinmeyenler boş kalır) */
function bot_sablon(string $sablon, array $degerler): string
{
    return (string) preg_replace_callback('/\{\{\s*([a-z0-9_]+)\s*\}\}/i', fn($m) => (string) ($degerler[strtolower($m[1])] ?? ''), $sablon);
}

/* ---------- Bot hesapları ---------- */

const BOT_ADLAR = ['ahmet', 'mehmet', 'mustafa', 'ali', 'hasan', 'huseyin', 'ibrahim', 'murat', 'emre', 'burak', 'serkan', 'kerem', 'onur', 'baris', 'cem', 'deniz', 'eren', 'gokhan', 'hakan', 'kaan',
    'levent', 'oguz', 'ozan', 'selim', 'tolga', 'ugur', 'volkan', 'yusuf', 'zafer', 'can', 'berk', 'arda', 'efe', 'tuna', 'alper', 'sinan', 'umut', 'koray', 'erdem', 'furkan',
    'ayse', 'fatma', 'zeynep', 'elif', 'merve', 'buse', 'ece', 'gizem', 'seda', 'derya', 'esra', 'irem', 'melis', 'naz', 'pinar', 'selin', 'tugba', 'yasemin', 'damla', 'ceren'];
const BOT_SOYADLAR = ['yilmaz', 'kaya', 'demir', 'celik', 'sahin', 'yildiz', 'aydin', 'ozturk', 'arslan', 'dogan', 'kilic', 'aslan', 'cetin', 'kara', 'koc', 'kurt', 'ozdemir', 'polat', 'erdogan', 'tas'];
const BOT_TAKMALAR = ['webci', 'kodcu', 'seoci', 'hosting', 'tasarim', 'dev', 'teknik', 'pixel', 'linux', 'sunucu', 'mobil', 'yazilim', 'dijital', 'ajans', 'bilisim', 'net', 'tr', 'pro', 'master', 'online'];

/** Doğal görünen, benzersiz bir kullanıcı adı ve görünen ad */
function bot_ad_uret(): array
{
    for ($i = 0; $i < 40; $i++) {
        $ad = BOT_ADLAR[array_rand(BOT_ADLAR)];
        $soyad = BOT_SOYADLAR[array_rand(BOT_SOYADLAR)];
        $takma = BOT_TAKMALAR[array_rand(BOT_TAKMALAR)];
        $kadi = match (random_int(0, 6)) {
            0 => $ad . random_int(10, 99),
            1 => $ad . '_' . $soyad,
            2 => $ad . $takma,
            3 => $takma . '_' . $ad,
            4 => $ad . substr($soyad, 0, 1) . random_int(1, 999),
            5 => ucfirst($ad) . ucfirst($takma),
            default => $ad . '.' . $soyad,
        };
        $kadi = substr(str_replace('.', '_', $kadi), 0, 30);
        if (strlen($kadi) >= 3 && !deger('SELECT 1 FROM kullanicilar WHERE kadi = ?', [$kadi])) {
            $gorunen = random_int(0, 2) === 0 ? '' : ucfirst($ad) . (random_int(0, 1) ? ' ' . mb_strtoupper(mb_substr($soyad, 0, 1)) . '.' : ' ' . ucfirst($soyad));
            return [$kadi, $gorunen];
        }
    }
    return ['uye' . bin2hex(random_bytes(4)), ''];
}

/** $n bot hesabı açar (kayıt tarihleri son ~13 aya yayılır); açılan kullanıcı adlarını döndürür */
function bot_uye_olustur(int $n): array
{
    $adlar = [];
    for ($i = 0; $i < $n; $i++) {
        [$kadi, $gorunen] = bot_ad_uret();
        $tarih = date('Y-m-d H:i:s', time() - random_int(3 * 86400, 400 * 86400));
        $id = ekle('kullanicilar', [
            'kadi' => $kadi, 'eposta' => strtolower($kadi) . '.' . bin2hex(random_bytes(3)) . '@bot.invalid',
            'sifre_ozet' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), 'ad' => $gorunen, 'durum' => 'aktif',
            'eposta_dogrulandi' => $tarih, 'olusturma' => $tarih, 'bildirim_eposta' => 0,
        ]);
        sorgu('INSERT IGNORE INTO bot_uyeler (kullanici_id) VALUES (?)', [$id]);
        $adlar[] = $kadi;
    }
    return $adlar;
}

/** Rastgele etkin bot hesabı; konu verilirse konunun sahibi ve o konuya zaten yazmış botlar hariç */
function bot_uye_sec(?array $g = null): ?array
{
    $kosul = "b.aktif = 1 AND k.durum = 'aktif'";
    $p = [];
    if ($g) {
        $kosul .= " AND k.id <> ? AND k.id NOT IN (SELECT kullanici_id FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda')";
        array_push($p, $g['kullanici_id'], $g['id']);
    }
    return tek("SELECT k.* FROM bot_uyeler b JOIN kullanicilar k ON k.id = b.kullanici_id WHERE $kosul ORDER BY RAND() LIMIT 1", $p);
}

/* ---------- Hedef konu seçimi ---------- */

function bot_hedef_konu(string $hedef, int $kategori = 0): ?array
{
    $taban = "SELECT g.*, k.ad AS kategori_ad FROM gonderiler g JOIN kategoriler k ON k.id = g.kategori_id WHERE g.durum = 'yayinda' AND g.kilitli = 0";
    $kat = '';
    $p = [];
    if ($kategori) {
        $kat = ' AND (g.kategori_id = ? OR k.ust_id = ?)';
        $p = [$kategori, $kategori];
    }
    $sec = function (string $sql, array $p): ?array {
        $liste = hepsi($sql, $p);
        return $liste ? $liste[array_rand($liste)] : null;
    };
    return match ($hedef) {
        'rastgele' => $sec("$taban$kat AND g.yanit_sayisi = 0 AND g.olusturma >= NOW() - INTERVAL 1 YEAR ORDER BY g.id DESC LIMIT 100", $p)
            ?? $sec("$taban$kat ORDER BY g.son_etkinlik DESC LIMIT 20", $p),
        'son_konular' => $sec("$taban$kat ORDER BY g.son_etkinlik DESC LIMIT 20", $p),
        default => $sec("$taban$kat AND g.yanit_sayisi = 0 ORDER BY g.id DESC LIMIT 20", $p)
            ?? $sec("$taban$kat ORDER BY g.son_etkinlik DESC LIMIT 20", $p),
    };
}

/** Ek prompt (kategoriye bağlıysa o kategoride kendiliğinden kullanılır) */
function bot_ek_prompt(string $tur, ?int $promptId, int $kategori): ?string
{
    try {
        if ($promptId) {
            return deger('SELECT icerik FROM bot_promptlar WHERE id = ? AND tur = ?', [$promptId, $tur]) ?: null;
        }
        if ($kategori) {
            return deger('SELECT icerik FROM bot_promptlar WHERE tur = ? AND kategori_id = ? ORDER BY RAND() LIMIT 1', [$tur, $kategori]) ?: null;
        }
    } catch (PDOException) {
    }
    return null;
}

/* ---------- Yanıt ve konu üretimi ---------- */

/** Bir konuya bot yanıtı yazar. Dönüş: ['durum' => tamam|hata, 'sonuc' => metin, 'kullanici_id', 'gonderi_id', 'yanit_id'] */
function bot_yanit_yaz(string $hedef, int $kategori = 0, ?int $promptId = null): array
{
    $g = bot_hedef_konu($hedef, $kategori);
    if (!$g) {
        return ['durum' => 'hata', 'sonuc' => 'Yanıtlanacak uygun konu bulunamadı.'];
    }
    $bot = bot_uye_sec($g);
    if (!$bot) {
        return ['durum' => 'hata', 'sonuc' => 'Uygun bot hesabı yok (hepsi bu konuya yazmış ya da hiç bot yok).', 'gonderi_id' => (int) $g['id']];
    }
    $son = tek("SELECT icerik FROM yanitlar WHERE gonderi_id = ? AND durum = 'yayinda' ORDER BY id DESC LIMIT 1", [$g['id']]);
    $duz = fn(string $md, int $n) => kisalt(trim((string) preg_replace('/\s+/u', ' ', strip_tags(markdown($md)))), $n);
    $sablon = bot_ek_prompt('yanit', $promptId, (int) $g['kategori_id']) ?? bot_yanit_promptu();
    $prompt = bot_sablon($sablon, [
        'title' => $g['baslik'], 'first300' => $duz($g['icerik'], 300), 'message' => $son ? $duz($son['icerik'], 800) : $duz($g['icerik'], 1200),
        'content' => $duz($g['icerik'], 1500), 'category' => $g['kategori_ad'], 'site' => (string) ayar('site.ad', 'Forum'),
        'username' => gorunen_ad($bot), 'author' => (string) deger('SELECT kadi FROM kullanicilar WHERE id = ?', [$g['kullanici_id']]),
    ]);
    [$metin, $hata] = bot_ai($prompt, 'Yalnızca istenen forum yorumunu yaz; açıklama, tırnak ya da başlık ekleme.');
    if ($metin === null) {
        return ['durum' => 'hata', 'sonuc' => $hata, 'gonderi_id' => (int) $g['id'], 'kullanici_id' => (int) $bot['id']];
    }
    $metin = mb_substr(bot_metin_temizle($metin), 0, 4000);
    if ($e = yanit_dogrula($metin)) {
        return ['durum' => 'hata', 'sonuc' => 'Model geçersiz yanıt üretti: ' . $e, 'gonderi_id' => (int) $g['id'], 'kullanici_id' => (int) $bot['id']];
    }
    $yid = yanit_olustur($bot, $g, $metin);
    sorgu('UPDATE kullanicilar SET son_gorulme = NOW() WHERE id = ?', [$bot['id']]);
    return ['durum' => 'tamam', 'sonuc' => '@' . $bot['kadi'] . ' → "' . kisalt($g['baslik'], 70) . '"', 'kullanici_id' => (int) $bot['id'], 'gonderi_id' => (int) $g['id'], 'yanit_id' => $yid];
}

/** Bot konusu açar ($kategori 0 ise bota açık forumlardan rastgele) */
function bot_konu_ac(int $kategori = 0, ?int $promptId = null): array
{
    $bot = bot_uye_sec();
    if (!$bot) {
        return ['durum' => 'hata', 'sonuc' => 'Etkin bot hesabı yok. Önce Kullanıcılar sekmesinden bot oluşturun.'];
    }
    $forumlar = secilebilir_forumlar($bot);
    if ($kategori) {
        $tumForumlar = array_values(array_filter($forumlar, fn($f) => (int) $f['id'] === $kategori || (int) ($f['ust_id'] ?? 0) === $kategori));
        $forumlar = $tumForumlar;
    }
    if (!$forumlar) {
        return ['durum' => 'hata', 'sonuc' => 'Bu kategoride botların konu açabileceği bir forum yok (yalnız ekip forumlarına bot yazamaz).'];
    }
    $forum = $forumlar[array_rand($forumlar)];
    $secim = [];
    foreach (BOT_SECENEKLER as $a => [, , , $varsayilan]) {
        $liste = bot_secenek_listesi($a);
        $secim[$a] = $liste ? $liste[array_rand($liste)] : 'serbest';
    }
    $sablon = bot_ek_prompt('konu', $promptId, (int) $forum['id']) ?? bot_konu_promptu();
    $prompt = bot_sablon($sablon, $secim + ['category' => $forum['ad'], 'site' => (string) ayar('site.ad', 'Forum'), 'username' => gorunen_ad($bot),
        'title' => $secim['baslik'], 'keyword' => $secim['kelime']]);
    [$metin, $hata] = bot_ai($prompt, 'Yalnızca istenen JSON nesnesini döndür.', null, max(1500, bot_yapilandirma()['token']));
    if ($metin === null) {
        return ['durum' => 'hata', 'sonuc' => $hata, 'kullanici_id' => (int) $bot['id']];
    }
    $metin = (string) preg_replace('~<think>.*?</think>~su', '', $metin);
    $baslik = $icerik = '';
    if (preg_match('/\{.*\}/su', $metin, $m) && is_array($j = json_decode($m[0], true))) {
        $baslik = (string) ($j['baslik'] ?? $j['title'] ?? '');
        $icerik = (string) ($j['icerik'] ?? $j['content'] ?? $j['metin'] ?? '');
    } else { // JSON gelmezse ilk satır başlık, kalanı içerik
        $satirlar = preg_split('/\R/u', bot_metin_temizle($metin, false), 2);
        $baslik = (string) ($satirlar[0] ?? '');
        $icerik = (string) ($satirlar[1] ?? '');
    }
    $baslik = mb_substr(trim(bot_metin_temizle(str_replace(['#', '*'], '', $baslik))), 0, 150);
    $icerik = trim((string) preg_replace('/\n{3,}/u', "\n\n", bot_metin_temizle($icerik, false)));
    $veri = ['tur' => 'tartisma', 'baslik' => $baslik, 'icerik' => $icerik, 'kategori_id' => $forum['id'],
        'etiketler' => $secim['kelime'] !== 'serbest' ? [$secim['kelime']] : [], 'ozet' => '', 'kapak' => ''];
    $hatalar = gonderi_dogrula($bot, $veri, $temiz);
    if ($hatalar) {
        return ['durum' => 'hata', 'sonuc' => 'Model geçersiz konu üretti: ' . implode(' ', $hatalar), 'kullanici_id' => (int) $bot['id']];
    }
    $id = gonderi_olustur($bot, $temiz);
    sorgu('UPDATE kullanicilar SET son_gorulme = NOW() WHERE id = ?', [$bot['id']]);
    return ['durum' => 'tamam', 'sonuc' => '@' . $bot['kadi'] . ' konu açtı: "' . kisalt($temiz['baslik'], 70) . '" (' . $forum['ad'] . ')', 'kullanici_id' => (int) $bot['id'], 'gonderi_id' => $id];
}

/* ---------- Görev kuyruğu ---------- */

/** $n görevi kuyruğa ekler; $zamanlar verilmezse hepsi hemen çalışır */
function bot_kuyruga_ekle(string $tur, int $n, string $hedef = 'son_cevapsiz', int $kategori = 0, ?int $promptId = null, string $kaynak = 'elle', array $zamanlar = []): void
{
    for ($i = 0; $i < $n; $i++) {
        ekle('bot_gorevler', ['tur' => $tur, 'hedef' => $hedef, 'kategori_id' => $kategori ?: null, 'prompt_id' => $promptId ?: null,
            'kaynak' => $kaynak, 'zaman' => $zamanlar[$i] ?? date('Y-m-d H:i:s')]);
    }
}

function bot_bekleyen_sayisi(bool $yalnizZamaniGelen = true): int
{
    return (int) deger("SELECT COUNT(*) FROM bot_gorevler WHERE durum = 'bekliyor'" . ($yalnizZamaniGelen ? ' AND zaman <= NOW()' : ''));
}

/** Zamanı gelmiş sıradaki görevi alır (yarış durumuna karşı koşullu güncelleme) ve çalıştırır; işlenen satırı döndürür */
function bot_siradaki_isle(): ?array
{
    for ($deneme = 0; $deneme < 3; $deneme++) {
        $g = tek("SELECT * FROM bot_gorevler WHERE durum = 'bekliyor' AND zaman <= NOW() ORDER BY zaman, id LIMIT 1");
        if (!$g) {
            return null;
        }
        if (sorgu("UPDATE bot_gorevler SET durum = 'calisiyor' WHERE id = ? AND durum = 'bekliyor'", [$g['id']])->rowCount() === 1) {
            break;
        }
        $g = null;
    }
    if (!$g) {
        return null;
    }
    @set_time_limit(180);
    try {
        $s = $g['tur'] === 'konu' ? bot_konu_ac((int) $g['kategori_id'], $g['prompt_id'] ? (int) $g['prompt_id'] : null)
            : bot_yanit_yaz($g['hedef'], (int) $g['kategori_id'], $g['prompt_id'] ? (int) $g['prompt_id'] : null);
    } catch (Throwable $e) {
        error_log('[forum] bot görevi #' . $g['id'] . ': ' . $e->getMessage());
        $s = ['durum' => 'hata', 'sonuc' => 'Beklenmeyen hata: ' . mb_substr($e->getMessage(), 0, 180)];
    }
    $kayit = ['durum' => $s['durum'], 'sonuc' => mb_substr((string) $s['sonuc'], 0, 255), 'bitis' => date('Y-m-d H:i:s'),
        'kullanici_id' => $s['kullanici_id'] ?? null, 'gonderi_id' => $s['gonderi_id'] ?? null, 'yanit_id' => $s['yanit_id'] ?? null];
    guncelle('bot_gorevler', (int) $g['id'], $kayit);
    return $kayit + $g;
}

/**
 * Günlük görevi planlar: açıksa ve bugün henüz planlanmadıysa (ya da $zorla) başlangıç saatinden itibaren
 * bot hesaplarını açar, yorum ve konu görevlerini "saat" penceresine rastgele dağıtır. Planlanan görev sayısını döndürür.
 */
function bot_gorev_planla(bool $zorla = false): int
{
    $c = bot_gorev();
    $bugun = date('Y-m-d');
    if (!$c['acik'] || (!$zorla && ($c['gun'] === $bugun || (int) date('G') < $c['baslangic']))) {
        return 0;
    }
    $c['gun'] = $bugun;
    ayarlari_kaydet(['bot.gorev' => $c]);
    if ($zorla) {
        sorgu("DELETE FROM bot_gorevler WHERE durum = 'bekliyor' AND kaynak = 'gorev'");
    }
    if ($c['uye_gun'] > 0) {
        bot_uye_olustur($c['uye_gun']);
    }
    $simdi = time();
    $bitis = $simdi + $c['saat'] * 3600;
    $zamanlar = function (int $n) use ($simdi, $bitis): array {
        $z = [];
        for ($i = 0; $i < $n; $i++) {
            $z[] = random_int($simdi + 30, $bitis);
        }
        sort($z);
        return array_map(fn($t) => date('Y-m-d H:i:s', $t), $z);
    };
    $kat = $c['yorum_tipi'] === 'kategori' ? $c['kategori_id'] : 0;
    bot_kuyruga_ekle('yanit', $c['yorum_gun'], $c['yorum_tipi'], $kat, null, 'gorev', $zamanlar($c['yorum_gun']));
    bot_kuyruga_ekle('konu', $c['konu_gun'], 'son_cevapsiz', $c['kategori_id'], null, 'gorev', $zamanlar($c['konu_gun']));
    return $c['yorum_gun'] + $c['konu_gun'];
}

/** Cron adımı: günlük planı yapar, takılı kalmış görevleri kapatır, zamanı gelmiş en fazla $limit görevi çalıştırır */
function bot_cron(int $limit = 3): int
{
    try {
        deger('SELECT 1 FROM bot_gorevler LIMIT 1');
    } catch (PDOException) {
        return 0; // tablo henüz yok (güncelleme komutu çalışmadı)
    }
    if (PHP_SAPI === 'cli') {
        ayarlari_kaydet(['bot.cron_son' => date('Y-m-d H:i:s')]); // yalnız sunucu cron'u; site trafiği (sanal cron) yazmaz
    }
    bot_gorev_planla();
    sorgu("UPDATE bot_gorevler SET durum = 'hata', sonuc = 'Zaman aşımı (görev yarıda kaldı)', bitis = NOW() WHERE durum = 'calisiyor' AND zaman < NOW() - INTERVAL 15 MINUTE");
    if (!bot_hazir()) {
        return 0;
    }
    $n = 0;
    $bas = time();
    while ($n < $limit && time() - $bas < 240 && bot_siradaki_isle()) {
        $n++;
    }
    return $n;
}
