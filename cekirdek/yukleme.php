<?php
/**
 * Görsel yükleme: yalnızca JPEG / PNG / WebP / GIF kabul edilir, GD ile yeniden kodlanıp WebP olarak kaydedilir
 * (dosyadaki gömülü veri ve olası zararlı içerik atılır). Avatarlar kare kırpılır.
 */
declare(strict_types=1);

const YUKLEME_AZAMI = 5 * 1024 * 1024;

/**
 * $dosya: $_FILES öğesi. $tur: 'medya' (en çok 1600 px genişlik) | 'avatar' (256x256 kare) | 'kapak' (1200x750, 16:10 ortadan kırpılır).
 * Başarıda ['dosya' => site yolu, 'ad' => dosya adı, 'genislik', 'yukseklik', 'boyut'], hatada ['hata' => mesaj].
 */
function gorsel_yukle(array $dosya, string $tur = 'medya'): array
{
    if (($dosya['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($dosya['tmp_name'] ?? ''))) {
        return ['hata' => ($dosya['error'] ?? 0) === UPLOAD_ERR_INI_SIZE ? 'Dosya çok büyük.' : 'Dosya yüklenemedi.'];
    }
    return gorsel_isle((string) $dosya['tmp_name'], (int) $dosya['size'], $tur, pathinfo((string) ($dosya['name'] ?? ''), PATHINFO_FILENAME));
}

/**
 * Kayıt adı: yüklenen dosyanın adından SEO uyumlu kısa ad + çakışmasın diye 4 rakam (ör. php-guvenli-oturum-4821.webp).
 * Avatarlarda ve adı anlamsız dosyalarda rastgele ad kullanılır.
 */
function gorsel_dosya_adi(string $klasorYolu, string $ozgunAd, string $tur): string
{
    $taban = $tur === 'avatar' ? '' : trim(slug($ozgunAd, 60), '-');
    if ($taban === '' || ($taban === 'konu' && !str_contains(strtolower($ozgunAd), 'konu'))) {
        $taban = $tur === 'avatar' ? '' : 'gorsel';
    }
    for ($i = 0; $i < 20; $i++) {
        $ad = $taban === '' ? bin2hex(random_bytes(10)) . '.webp' : $taban . '-' . random_int(1000, 9999) . '.webp';
        if (!file_exists($klasorYolu . '/' . $ad)) {
            return $ad;
        }
    }
    return ($taban === '' ? '' : $taban . '-') . bin2hex(random_bytes(6)) . '.webp';
}

function gorsel_isle(string $yol, int $boyut, string $tur = 'medya', string $ozgunAd = ''): array
{
    if ($boyut <= 0 || $boyut > YUKLEME_AZAMI) {
        return ['hata' => 'Görsel en fazla 5 MB olabilir.'];
    }
    if (!function_exists('imagecreatefromstring')) {
        return ['hata' => 'Sunucuda görsel işleme (GD) etkin değil.'];
    }
    $bilgi = @getimagesize($yol);
    if (!$bilgi || !in_array($bilgi[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
        return ['hata' => 'Yalnızca JPG, PNG, WebP ya da GIF görsel yükleyebilirsiniz.'];
    }
    if ($bilgi[0] * $bilgi[1] > 40_000_000) {
        return ['hata' => 'Görselin çözünürlüğü çok yüksek.'];
    }
    $kaynak = @imagecreatefromstring((string) file_get_contents($yol));
    if (!$kaynak) {
        return ['hata' => 'Görsel okunamadı.'];
    }
    if ($bilgi[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $yon = (int) (@exif_read_data($yol)['Orientation'] ?? 1);
        $kaynak = match ($yon) { 3 => imagerotate($kaynak, 180, 0), 6 => imagerotate($kaynak, -90, 0), 8 => imagerotate($kaynak, 90, 0), default => $kaynak };
    }
    $g = imagesx($kaynak);
    $y = imagesy($kaynak);
    [$hg, $hy, $kx, $ky, $kg, $ky2] = match ($tur) {
        'avatar' => (function () use ($g, $y) { $k = min($g, $y); return [256, 256, intdiv($g - $k, 2), intdiv($y - $k, 2), $k, $k]; })(),
        'kapak' => (function () use ($g, $y) { $oran = 1200 / 750; $kg = min($g, (int) round($y * $oran)); $ky = (int) round($kg / $oran); $hg = min(1200, $kg); return [$hg, (int) round($hg / $oran), intdiv($g - $kg, 2), intdiv($y - $ky, 2), $kg, $ky]; })(),
        default => (function () use ($g, $y) { $hg = min(1600, $g); return [$hg, (int) round($y * $hg / $g), 0, 0, $g, $y]; })(),
    };
    $hedef = imagecreatetruecolor($hg, $hy);
    imagealphablending($hedef, false);
    imagesavealpha($hedef, true);
    imagecopyresampled($hedef, $kaynak, 0, 0, $kx, $ky, $hg, $hy, $kg, $ky2);
    $klasor = $tur === 'avatar' ? 'avatar' : 'medya/' . date('Y/m');
    $tam = KOK . '/yuklemeler/' . $klasor;
    if (!is_dir($tam) && !mkdir($tam, 0775, true) && !is_dir($tam)) {
        return ['hata' => 'Yükleme klasörü oluşturulamadı.'];
    }
    $ad = gorsel_dosya_adi($tam, $ozgunAd, $tur);
    if (!imagewebp($hedef, $tam . '/' . $ad, 82)) {
        return ['hata' => 'Görsel kaydedilemedi.'];
    }
    return ['dosya' => '/yuklemeler/' . $klasor . '/' . $ad, 'ad' => $ad, 'genislik' => $hg, 'yukseklik' => $hy, 'boyut' => (int) filesize($tam . '/' . $ad)];
}

/** Medya kaydı oluşturur (editör ve API yüklemeleri) */
function medya_kaydet(array $u, array $sonuc): array
{
    $id = ekle('medya', ['kullanici_id' => $u['id'], 'dosya' => $sonuc['dosya'], 'genislik' => $sonuc['genislik'], 'yukseklik' => $sonuc['yukseklik'], 'boyut' => $sonuc['boyut']]);
    return ['id' => $id, 'url' => tam_url($sonuc['dosya']), 'yol' => $sonuc['dosya'], 'genislik' => $sonuc['genislik'], 'yukseklik' => $sonuc['yukseklik'], 'markdown' => '![](' . $sonuc['dosya'] . ')'];
}

/* ---------- Duyarlı görseller: küçük kopyalar + srcset ---------- */

/** Kapak ve içerik görselleri için üretilen küçük kopya genişlikleri (px); asıl dosya en büyük seçenektir */
const GORSEL_GENISLIKLER = [480, 720, 960];

/**
 * Yüklenmiş bir WebP görselin srcset metni ("…-w480.webp 480w, …, asıl.webp 1200w"); yoksa ''.
 * Küçük kopyalar (ad-w480.webp) ilk istendiğinde bir kez üretilir ve diskte kalır.
 */
function gorsel_srcset(string $yol): string
{
    static $onbellek = [];
    if (isset($onbellek[$yol])) {
        return $onbellek[$yol];
    }
    if (!preg_match('~^/yuklemeler/medya/[\w/.-]+\.webp$~', $yol) || str_contains($yol, '..') || preg_match('/-w\d+\.webp$/', $yol)) {
        return $onbellek[$yol] = '';
    }
    $bilgi = @getimagesize(KOK . $yol);
    if (!$bilgi) {
        return $onbellek[$yol] = '';
    }
    $parcalar = [];
    foreach (GORSEL_GENISLIKLER as $w) {
        if ($w >= $bilgi[0] - 80) {
            break;
        }
        $kucuk = substr($yol, 0, -5) . '-w' . $w . '.webp';
        if (is_file(KOK . $kucuk) || gorsel_kucuk_kopya(KOK . $yol, KOK . $kucuk, $w)) {
            $parcalar[] = $kucuk . ' ' . $w . 'w';
        }
    }
    return $onbellek[$yol] = $parcalar ? implode(', ', $parcalar) . ', ' . $yol . ' ' . $bilgi[0] . 'w' : '';
}

/** Görselin $genislik px'lik WebP kopyasını üretir (yarım dosya kalmasın diye önce geçici adla yazılır) */
function gorsel_kucuk_kopya(string $kaynak, string $hedef, int $genislik): bool
{
    if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp')) {
        return false;
    }
    $resim = @imagecreatefromwebp($kaynak);
    if (!$resim) {
        return false;
    }
    $kucuk = imagescale($resim, $genislik, -1, IMG_BICUBIC);
    if (!$kucuk) {
        return false;
    }
    imagealphablending($kucuk, false);
    imagesavealpha($kucuk, true);
    $gecici = $hedef . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (!@imagewebp($kucuk, $gecici, 78)) {
        @unlink($gecici);
        return false;
    }
    return @rename($gecici, $hedef);
}

/** <img> için srcset + sizes öznitelikleri (küçük kopya yoksa boş) */
function gorsel_duyarli(string $yol, string $sizes): string
{
    $srcset = gorsel_srcset($yol);
    return $srcset === '' ? '' : ' srcset="' . h($srcset) . '" sizes="' . h($sizes) . '"';
}
