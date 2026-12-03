<?php
/**
 * Sayfa önbelleği (yönetim paneli > Önbellek): giriş yapmamış "temiz" ziyaretçilerin GET isteklerindeki HTML sayfaları.
 *
 * Arka uçlar:
 *   dosya     — PHP, sayfayı onbellek/sayfa/ altında saklar ve veritabanına / oturuma dokunmadan sunar
 *   redis     — aynı, sayfa Redis'te saklanır (phpredis eklentisi ya da yerleşik basit istemci)
 *   nginx     — PHP sayfayı saklamaz; nginx proxy_cache / fastcgi_cache için X-Accel-Expires başlığı gönderir
 *   litespeed — PHP sayfayı saklamaz; LiteSpeed LSCache için X-LiteSpeed-Cache-Control / Tag / Purge başlıkları gönderir
 *
 * Güvenlik kuralı: önbelleğe yalnızca oturumu hiç açılmamış istekler girer (yanıtta çerez, CSRF jetonu ya da kişisel veri olmaz).
 * Giriş yapmış ya da kişisel durumu (liste tercihi, bildirim mesajı …) olan ziyaretçilerde "forum_ozel" çerezi bulunur;
 * hem PHP hem nginx / LiteSpeed bu çerez ya da "forum_hatirla" çerezi varken önbelleği atlar.
 * Ayarlar, veritabanına gidilmeden okunabilsin diye onbellek/ayar.php dosyasına da yazılır.
 */
declare(strict_types=1);

const ONBELLEK_CEREZ = 'forum_ozel';
const ONBELLEK_TURLERI = ['dosya' => 'Dosya (PHP)', 'redis' => 'Redis', 'nginx' => 'Nginx', 'litespeed' => 'LiteSpeed'];
const ONBELLEK_NONCE = '%%FORUM_NONCE%%';
/** Önbelleğe hiç girmeyen yollar (önek) */
const ONBELLEK_HARIC = ['/yonetim', '/hesap', '/api', '/parca', '/giris', '/kayit', '/cikis', '/sifremi-unuttum', '/sifre-sifirla', '/dogrula',
    '/dogrulama-gonder', '/eposta-onayla', '/yeni', '/bildirim', '/ara', '/liste', '/goruntule', '/kurulum', '/onizle', '/medya'];

function onbellek_klasor(): string
{
    return KOK . '/onbellek';
}

/** onbellek/ayar.php (panelden yazılır); yoksa önbellek kapalı */
function onbellek_ayar(): array
{
    $a = $GLOBALS['ONBELLEK_AYAR'] ?? null;
    if ($a === null) {
        $d = onbellek_klasor() . '/ayar.php';
        $a = is_file($d) ? (array) (include $d) : [];
        $a += ['acik' => false, 'tur' => 'dosya', 'sure' => 600, 'redis' => []];
        $a['redis'] = (array) $a['redis'] + ['sunucu' => '127.0.0.1', 'port' => 6379, 'sifre' => '', 'vt' => 0, 'onek' => 'forum:'];
        $a['sure'] = max(30, min(86400, (int) $a['sure']));
        if (!isset(ONBELLEK_TURLERI[$a['tur']])) {
            $a['acik'] = false;
        }
        $GLOBALS['ONBELLEK_AYAR'] = $a;
    }
    return $a;
}

function onbellek_acik(): bool
{
    return PHP_SAPI !== 'cli' && !empty(onbellek_ayar()['acik']);
}

/** Bu istek, önbellekten sunulabilir / önbelleğe alınabilir bir "temiz misafir" isteği mi? */
function onbellek_aday_mi(): bool
{
    static $s = null;
    if ($s !== null) {
        return $s;
    }
    if (!onbellek_acik() || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
        || !empty($_COOKIE[ONBELLEK_CEREZ]) || !empty($_COOKIE[HATIRLA_CEREZ])) {
        return $s = false;
    }
    $yol = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    foreach (ONBELLEK_HARIC as $h) {
        if ($yol === $h || str_starts_with($yol, $h . '/')) {
            return $s = false;
        }
    }
    // Sorgu dizgesi: yalnızca sayfa numarası (rastgele parametrelerle önbelleği şişirmek mümkün olmasın)
    foreach ($_GET as $k => $v) {
        if ($k !== 'sayfa' || !is_string($v) || !preg_match('/^[1-9]\d{0,3}$/', $v)) {
            return $s = false;
        }
    }
    return $s = true;
}

function onbellek_anahtar(): string
{
    $yol = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $h = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    return hash('sha256', $h . '|' . (https_mi() ? 's' : '') . '|' . $yol . '|' . (string) ($_GET['sayfa'] ?? ''));
}

/** Önbellek modunda (oturumsuz misafir) mıyız? */
function onbellek_modu(): bool
{
    return !empty($GLOBALS['ONBELLEK_MODU']);
}

/** Bu yanıt önbelleğe alınmasın (ör. sayfa CSRF jetonu gerektirdi, kişisel veri üretti) */
function onbellek_iptal(): void
{
    $GLOBALS['ONBELLEK_IPTAL'] = true;
}

/**
 * Önyüklemede (veritabanından ve oturumdan önce) çağrılır: aday istekse önbellekten sunar ya da sayfayı yakalamaya başlar.
 */
function onbellek_baslat(): void
{
    if (!onbellek_aday_mi()) {
        return;
    }
    $a = onbellek_ayar();
    if (in_array($a['tur'], ['dosya', 'redis'], true)) {
        $kayit = onbellek_oku(onbellek_anahtar());
        if ($kayit !== null) {
            onbellek_sun($kayit);
        }
    }
    $GLOBALS['ONBELLEK_MODU'] = true;
    $_SESSION = [];
    ob_start();
    register_shutdown_function('onbellek_bitir');
}

/** Önbellekteki sayfayı gönderir (her istekte yeni CSP nonce'u) */
function onbellek_sun(array $kayit): never
{
    $nonce = $GLOBALS['CSP_NONCE'];
    header('Content-Type: ' . ($kayit['ct'] ?? 'text/html; charset=utf-8'));
    header('Cache-Control: no-cache');
    header('X-Onbellek: HIT');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
        echo str_replace(ONBELLEK_NONCE, $nonce, (string) $kayit['govde']);
    }
    exit;
}

/** İstek sonunda: yanıt uygunsa saklar (dosya / redis) ya da sunucu önbelleği başlıklarını ekler (nginx / litespeed) */
function onbellek_bitir(): void
{
    if (!onbellek_modu()) {
        return;
    }
    $govde = ob_get_level() > 0 ? (string) ob_get_contents() : '';
    $ct = '';
    $cerez = false;
    foreach (headers_list() as $b) {
        if (stripos($b, 'content-type:') === 0) {
            $ct = trim(substr($b, 13));
        } elseif (stripos($b, 'set-cookie:') === 0) {
            $cerez = true;
        }
    }
    $uygun = !headers_sent() && empty($GLOBALS['ONBELLEK_IPTAL']) && !$cerez && http_response_code() === 200
        && ($ct === '' || stripos($ct, 'text/html') === 0) && $govde !== '' && session_status() !== PHP_SESSION_ACTIVE;
    if (!$uygun) {
        if (!headers_sent()) {
            header('Cache-Control: private, no-store');
        }
        return;
    }
    $a = onbellek_ayar();
    $sure = (int) $a['sure'];
    header('X-Onbellek: MISS');
    if ($a['tur'] === 'nginx') {
        header('X-Accel-Expires: ' . $sure);
        header('Cache-Control: no-cache');
        return;
    }
    if ($a['tur'] === 'litespeed') {
        header('X-LiteSpeed-Cache-Control: public,max-age=' . $sure);
        header('X-LiteSpeed-Tag: forum');
        header('X-LiteSpeed-Vary: cookie=' . ONBELLEK_CEREZ . ',cookie=forum_hatirla');
        header('Cache-Control: no-cache');
        return;
    }
    header('Cache-Control: no-cache');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        return;
    }
    $nonce = (string) $GLOBALS['CSP_NONCE'];
    onbellek_yaz(onbellek_anahtar(), ['ct' => $ct ?: 'text/html; charset=utf-8', 'govde' => $nonce !== '' ? str_replace($nonce, ONBELLEK_NONCE, $govde) : $govde], $sure);
}

/* ---------- Arka uçlar ---------- */

function onbellek_oku(string $anahtar): ?array
{
    try {
        $a = onbellek_ayar();
        if ($a['tur'] === 'redis') {
            $r = onbellek_redis();
            $ham = $r ? $r->al(onbellek_redis_anahtar($r, $anahtar)) : null;
        } else {
            $d = onbellek_dosya_yolu($anahtar);
            $ham = is_file($d) ? (string) @file_get_contents($d) : null;
            if ($ham !== null) {
                $ham = substr($ham, strpos($ham, "\n") + 1); // ilk satır: PHP çıkış koruması
            }
        }
        if (!$ham) {
            return null;
        }
        $kayit = json_decode($ham, true);
        if (!is_array($kayit) || ($kayit['bitis'] ?? 0) < time()) {
            return null;
        }
        return $kayit;
    } catch (Throwable) {
        return null;
    }
}

function onbellek_yaz(string $anahtar, array $kayit, int $sure): void
{
    try {
        $kayit['bitis'] = time() + $sure;
        $ham = json_encode($kayit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if (onbellek_ayar()['tur'] === 'redis') {
            $r = onbellek_redis();
            $r?->koy(onbellek_redis_anahtar($r, $anahtar), $ham, $sure);
            return;
        }
        $d = onbellek_dosya_yolu($anahtar);
        if (!is_dir(dirname($d)) && !@mkdir(dirname($d), 0755, true) && !is_dir(dirname($d))) {
            return;
        }
        onbellek_klasoru_koru();
        $gecici = $d . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($gecici, "<?php exit; ?>\n" . $ham) !== false) {
            @rename($gecici, $d);
        }
    } catch (Throwable) {
        // önbellek yazılamazsa sayfa yine normal sunulur
    }
}

/** Tüm sayfa önbelleğini geçersiz kılar (sürüm artırılır; eski kayıtlar süresi dolunca / sonraki temizlikte gider) */
function onbellek_temizle(): void
{
    $a = onbellek_ayar();
    try {
        if ($a['tur'] === 'redis') {
            onbellek_redis()?->artir($a['redis']['onek'] . 'surum');
        } elseif ($a['tur'] === 'dosya') {
            $eski = onbellek_dosya_surumu();
            @file_put_contents(onbellek_klasor() . '/surum.txt', (string) ($eski + 1), LOCK_EX);
            onbellek_klasor_sil(onbellek_klasor() . '/sayfa/' . $eski);
        }
    } catch (Throwable) {
    }
    if ($a['tur'] === 'litespeed' && !headers_sent() && PHP_SAPI !== 'cli') {
        header('X-LiteSpeed-Purge: *');
    }
    $GLOBALS['ONBELLEK_TEMIZLENDI'] = true;
}

/** Dosya önbelleğindeki sayfa sayısı ve boyutu (panel için) */
function onbellek_dosya_istatistik(): array
{
    $k = onbellek_klasor() . '/sayfa/' . onbellek_dosya_surumu();
    $n = 0;
    $b = 0;
    if (is_dir($k)) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($k, FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->isFile() && str_ends_with($f->getFilename(), '.php')) {
                $n++;
                $b += $f->getSize();
            }
        }
    }
    return ['sayfa' => $n, 'boyut' => $b];
}

function onbellek_dosya_surumu(): int
{
    static $s = null;
    if ($s === null || !empty($GLOBALS['ONBELLEK_TEMIZLENDI'])) {
        $s = max(1, (int) @file_get_contents(onbellek_klasor() . '/surum.txt'));
    }
    return $s;
}

function onbellek_dosya_yolu(string $anahtar): string
{
    return onbellek_klasor() . '/sayfa/' . onbellek_dosya_surumu() . '/' . substr($anahtar, 0, 2) . '/' . $anahtar . '.php';
}

/** onbellek/ klasörü web'den okunamasın (Apache); dosyalar ayrıca "<?php exit; ?>" ile başlar */
function onbellek_klasoru_koru(): void
{
    $k = onbellek_klasor();
    if (!is_file($k . '/.htaccess')) {
        @file_put_contents($k . '/.htaccess', "Require all denied\nDeny from all\n");
    }
}

function onbellek_klasor_sil(string $k): void
{
    if (!is_dir($k) || !str_starts_with(realpath($k) ?: '', realpath(onbellek_klasor()) ?: "\0")) {
        return;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($k, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    }
    @rmdir($k);
}

/** Panel kaydında onbellek/ayar.php yazılır (önbellek veritabanına gitmeden okusun diye) */
function onbellek_ayar_dosyasi_yaz(array $a): bool
{
    $k = onbellek_klasor();
    if (!is_dir($k) && !@mkdir($k, 0755, true) && !is_dir($k)) {
        return false;
    }
    onbellek_klasoru_koru();
    $icerik = "<?php\n// Yönetim panelinden üretilir (Önbellek). Elle düzenlemeyin.\nreturn " . var_export($a, true) . ";\n";
    $gecici = $k . '/ayar.php.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($gecici, $icerik) === false || !@rename($gecici, $k . '/ayar.php')) {
        return false;
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($k . '/ayar.php', true);
    }
    unset($GLOBALS['ONBELLEK_AYAR'], $GLOBALS['ONBELLEK_REDIS']);
    return true;
}

/* ---------- Redis ---------- */

function onbellek_redis_anahtar(OnbellekRedis $r, string $anahtar): string
{
    $on = onbellek_ayar()['redis']['onek'];
    return $on . 'sayfa:' . $r->surum($on . 'surum') . ':' . $anahtar;
}

function onbellek_redis(?array $ayar = null): ?OnbellekRedis
{
    if ($ayar !== null) {
        return new OnbellekRedis($ayar);
    }
    if (!array_key_exists('ONBELLEK_REDIS', $GLOBALS)) {
        try {
            $GLOBALS['ONBELLEK_REDIS'] = new OnbellekRedis(onbellek_ayar()['redis']);
        } catch (Throwable) {
            $GLOBALS['ONBELLEK_REDIS'] = null;
        }
    }
    return $GLOBALS['ONBELLEK_REDIS'];
}

/** Küçük Redis istemcisi: phpredis varsa onu, yoksa RESP protokolünü doğrudan kullanır */
final class OnbellekRedis
{
    private mixed $baglanti = null;
    private ?Redis $phpredis = null;
    private ?int $surum = null;

    public function __construct(array $a)
    {
        $sunucu = (string) ($a['sunucu'] ?? '127.0.0.1');
        $port = (int) ($a['port'] ?? 6379);
        if (class_exists('Redis')) {
            $this->phpredis = new Redis();
            $soket = str_starts_with($sunucu, '/');
            if (!@$this->phpredis->connect($soket ? 'unix://' . $sunucu : $sunucu, $soket ? 0 : $port, 0.5)) {
                throw new RuntimeException('Redis bağlantısı kurulamadı.');
            }
            if (($a['sifre'] ?? '') !== '') {
                $this->phpredis->auth((string) $a['sifre']);
            }
            $this->phpredis->select((int) ($a['vt'] ?? 0));
            return;
        }
        $hedef = str_starts_with($sunucu, '/') ? 'unix://' . $sunucu : 'tcp://' . $sunucu . ':' . $port;
        $b = @stream_socket_client($hedef, $no, $hata, 0.5);
        if (!$b) {
            throw new RuntimeException('Redis bağlantısı kurulamadı: ' . $hata);
        }
        stream_set_timeout($b, 1);
        $this->baglanti = $b;
        if (($a['sifre'] ?? '') !== '') {
            $this->komut(['AUTH', (string) $a['sifre']]);
        }
        $this->komut(['SELECT', (string) (int) ($a['vt'] ?? 0)]);
    }

    public function al(string $k): ?string
    {
        $v = $this->phpredis ? $this->phpredis->get($k) : $this->komut(['GET', $k]);
        return is_string($v) ? $v : null;
    }

    public function koy(string $k, string $v, int $sure): void
    {
        $this->phpredis ? $this->phpredis->setex($k, $sure, $v) : $this->komut(['SETEX', $k, (string) $sure, $v]);
    }

    public function artir(string $k): int
    {
        $this->surum = null;
        return (int) ($this->phpredis ? $this->phpredis->incr($k) : $this->komut(['INCR', $k]));
    }

    public function surum(string $k): int
    {
        return $this->surum ??= (int) ($this->al($k) ?? 0);
    }

    public function ping(): bool
    {
        $v = $this->phpredis ? $this->phpredis->ping() : $this->komut(['PING']);
        return $v === true || $v === 'PONG' || $v === '+PONG';
    }

    /** Bu önekteki güncel sürüme ait sayfa sayısı (panel için; SCAN ile, en çok 10.000) */
    public function sayfa_sayisi(string $onek): int
    {
        $desen = $onek . 'sayfa:' . $this->surum($onek . 'surum') . ':*';
        $n = 0;
        if ($this->phpredis) {
            $it = null;
            while (($l = $this->phpredis->scan($it, $desen, 500)) !== false && $n < 10000) {
                $n += count($l);
                if (!$it) {
                    break;
                }
            }
            return $n;
        }
        $imlec = '0';
        do {
            $c = $this->komut(['SCAN', $imlec, 'MATCH', $desen, 'COUNT', '500']);
            $imlec = (string) ($c[0] ?? '0');
            $n += count((array) ($c[1] ?? []));
        } while ($imlec !== '0' && $n < 10000);
        return $n;
    }

    private function komut(array $parcalar): mixed
    {
        $c = '*' . count($parcalar) . "\r\n";
        foreach ($parcalar as $p) {
            $c .= '$' . strlen((string) $p) . "\r\n" . $p . "\r\n";
        }
        fwrite($this->baglanti, $c);
        return $this->yanit();
    }

    private function yanit(): mixed
    {
        $satir = fgets($this->baglanti);
        if ($satir === false) {
            throw new RuntimeException('Redis yanıt vermedi.');
        }
        $tur = $satir[0];
        $ic = substr($satir, 1, -2);
        return match ($tur) {
            '+' => $ic,
            '-' => throw new RuntimeException('Redis: ' . $ic),
            ':' => (int) $ic,
            '$' => $ic === '-1' ? null : $this->oku_bayt((int) $ic),
            '*' => (int) $ic < 0 ? null : ((int) $ic === 0 ? [] : array_map(fn() => $this->yanit(), range(1, (int) $ic))),
            default => throw new RuntimeException('Redis: beklenmeyen yanıt'),
        };
    }

    private function oku_bayt(int $n): string
    {
        $v = '';
        while (strlen($v) < $n + 2) {
            $p = fread($this->baglanti, $n + 2 - strlen($v));
            if ($p === false || $p === '') {
                break;
            }
            $v .= $p;
        }
        return substr($v, 0, $n);
    }
}
