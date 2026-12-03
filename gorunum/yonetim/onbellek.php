<?php
/**
 * Önbellek ve hız: tam sayfa önbelleği (Dosya / Redis / Nginx / LiteSpeed), süre, Redis bağlantısı, satır içi CSS.
 * Değerler veritabanına ve onbellek/ayar.php'ye yazılır (önbellek veritabanına bağlanmadan okuyabilsin diye).
 */
require_once __DIR__ . '/_yardimci.php';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$kimlik = fn(string $a) => 'o-' . str_replace('_', '-', $a);
$hataAlan = fn(string $a) => isset($hatalar[$a]) ? '<p id="' . $kimlik($a) . '-hata" class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true" aria-describedby="' . $kimlik($a) . '-hata"' : '';
$etiketler = ['acik' => 'Önbellek', 'sure' => 'Süre', 'redis_sunucu' => 'Redis sunucusu', 'redis_port' => 'Redis portu', 'redis_vt' => 'Redis veritabanı', 'redis_onek' => 'Anahtar öneki', 'redis_sifre' => 'Redis şifresi'];
$kutu = 'scroll-mt-24 space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6';
$anahtar = fn(string $ad, string $baslik, string $aciklama, bool $acik) => '<label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 transition-colors hover:bg-surface-2/60 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60"><input type="checkbox" name="' . $ad . '" value="1" class="mt-0.5 h-5 w-5 shrink-0 rounded border-line text-brand-600 focus:ring-brand-500"' . ($acik ? ' checked' : '') . '><span><span class="block text-sm font-semibold">' . h($baslik) . '</span><span class="mt-0.5 block text-xs text-muted">' . $aciklama . '</span></span></label>';
$rozet = fn(string $metin, string $renk) => '<span class="rounded-md px-1.5 py-0.5 text-[11px] font-bold ' . ['yesil' => 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400', 'kirmizi' => 'bg-rose-500/10 text-rose-700 dark:text-rose-400', 'gri' => 'bg-surface-2 text-muted', 'mavi' => 'bg-sky-500/10 text-sky-700 dark:text-sky-400'][$renk] . '">' . h($metin) . '</span>';
$turAciklama = [
    'dosya' => 'Sayfalar sunucu diskinde saklanır. Her sunucuda çalışır, ek kurulum gerekmez.',
    'redis' => 'Sayfalar Redis belleğinde saklanır; en hızlı PHP tarafı seçenek. Sunucuda Redis çalışıyor olmalı.',
    'nginx' => 'Sayfaları Nginx saklar, PHP hiç çalışmaz. Nginx yapılandırmasına aşağıdaki satırlar eklenmeli.',
    'litespeed' => 'LiteSpeed / OpenLiteSpeed sunucunun kendi önbelleği kullanılır. Sunucuda LSCache açık olmalı.',
];
$turIkon = ['dosya' => 'hard-drives', 'redis' => 'database', 'nginx' => 'globe-simple', 'litespeed' => 'lightning'];
$boyut = fn(?int $b) => $b === null ? '—' : ($b >= 1048576 ? number_format($b / 1048576, 1, ',', '.') . ' MB' : number_format($b / 1024, 1, ',', '.') . ' KB');
$sifreKayitli = $mevcut['redis_sifre'] !== '';
$kod = 'block overflow-x-auto whitespace-pre rounded-xl bg-surface-2 p-4 font-mono text-xs leading-relaxed text-ink';
?>
<div class="space-y-5">
  <?php if ($hatalar) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">Kaydedilmedi: işaretli <?= count($hatalar) ?> alanı düzeltin:
    <?= implode(', ', array_map(fn($a) => '<a href="#' . $kimlik($a) . '" class="font-bold underline">' . h($etiketler[$a] ?? $a) . '</a>', array_keys($hatalar))) ?>.
    <?php if (trim((string) ($_POST['redis_sifre'] ?? '')) !== '') { ?><span class="block pt-1 text-xs">Güvenlik için yazdığınız Redis şifresi forma geri yazılmaz; kaydetmeden önce yeniden girin.</span><?php } ?></p><?php } ?>

  <form method="post" class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_300px]" novalidate>
    <?= csrf_alani() ?>
    <div class="space-y-6">
      <section id="sayfa-onbellegi" class="<?= $kutu ?>" aria-labelledby="sayfa-onbellegi-b">
        <div><h2 id="sayfa-onbellegi-b" class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('lightning') ?></span>Sayfa önbelleği</h2>
          <p class="mt-1 text-sm text-muted">Giriş yapmamış ziyaretçilere ve arama motorlarına sayfalar hazır kopyadan sunulur; veritabanı sorgusu çalışmaz. Üyeler, yönetim paneli, formlar ve arama her zaman canlıdır. Yeni gönderi, yanıt, düzenleme ve ayar kaydında önbellek kendiliğinden temizlenir.</p></div>
        <div id="<?= $kimlik('acik') ?>"><?= $anahtar('onbellek_acik', 'Sayfa önbelleğini aç', 'Kapalıyken her istek PHP ve veritabanıyla yeniden üretilir.', $veri['acik']) ?><?= $hataAlan('acik') ?></div>
        <fieldset>
          <legend class="mb-1.5 text-sm font-semibold">Önbellek türü</legend>
          <div class="grid gap-2 md:grid-cols-2">
            <?php foreach (ONBELLEK_TURLERI as $tKod => $tAd) { ?>
            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 transition-colors hover:bg-surface-2/60 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60">
              <input type="radio" name="onbellek_tur" value="<?= $tKod ?>" class="mt-0.5 h-5 w-5 shrink-0 border-line text-brand-600 focus:ring-brand-500"<?= $veri['tur'] === $tKod ? ' checked' : '' ?>>
              <span><span class="flex items-center gap-1.5 text-sm font-semibold"><?= ikon($turIkon[$tKod], 'text-base text-muted') ?><?= h($tAd) ?></span><span class="mt-0.5 block text-xs text-muted"><?= h($turAciklama[$tKod]) ?></span></span>
            </label>
            <?php } ?>
          </div>
        </fieldset>
        <div class="max-w-xs">
          <label for="<?= $kimlik('sure') ?>" class="mb-1.5 block text-sm font-semibold">Önbellek süresi (saniye)</label>
          <input id="<?= $kimlik('sure') ?>" name="onbellek_sure" type="number" min="30" max="86400" step="1" inputmode="numeric" value="<?= (int) $veri['sure'] ?>" class="<?= $alan ?>"<?= $aria('sure') ?>>
          <?= $hataAlan('sure') ?>
          <p class="mt-1.5 text-xs text-muted">Bir sayfa en çok bu kadar eski kalır. 600 (10 dk) önerilir; içerik değişince zaten temizlenir.</p>
        </div>
      </section>

      <section id="redis" class="<?= $kutu ?>" aria-labelledby="redis-b">
        <div><h2 id="redis-b" class="kutu-baslik"><span class="kutu-ikon bg-rose-500/10 text-rose-600 dark:text-rose-400"><?= ikon('database') ?></span>Redis bağlantısı</h2>
          <p class="mt-1 text-sm text-muted">Yalnızca tür Redis seçiliyken kullanılır. Kaydederken bağlantı sınanır; bağlanamazsa ayar kaydedilmez. <?= $phpredis ? 'Sunucuda phpredis eklentisi var.' : 'phpredis eklentisi yok; dahili istemci kullanılır.' ?></p></div>
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_140px]">
          <div><label for="<?= $kimlik('redis_sunucu') ?>" class="mb-1.5 block text-sm font-semibold">Sunucu</label>
            <input id="<?= $kimlik('redis_sunucu') ?>" name="redis_sunucu" type="text" value="<?= h($veri['redis_sunucu']) ?>" placeholder="127.0.0.1" spellcheck="false" autocomplete="off" class="<?= $alan ?> font-mono"<?= $aria('redis_sunucu') ?>><?= $hataAlan('redis_sunucu') ?>
            <p class="mt-1.5 text-xs text-muted">IP, sunucu adı ya da Unix soket yolu.</p></div>
          <div><label for="<?= $kimlik('redis_port') ?>" class="mb-1.5 block text-sm font-semibold">Port</label>
            <input id="<?= $kimlik('redis_port') ?>" name="redis_port" type="number" min="1" max="65535" inputmode="numeric" value="<?= (int) $veri['redis_port'] ?>" class="<?= $alan ?> font-mono"<?= $aria('redis_port') ?>><?= $hataAlan('redis_port') ?></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-[140px_minmax(0,1fr)]">
          <div><label for="<?= $kimlik('redis_vt') ?>" class="mb-1.5 block text-sm font-semibold">Veritabanı</label>
            <input id="<?= $kimlik('redis_vt') ?>" name="redis_vt" type="number" min="0" max="15" inputmode="numeric" value="<?= (int) $veri['redis_vt'] ?>" class="<?= $alan ?> font-mono"<?= $aria('redis_vt') ?>><?= $hataAlan('redis_vt') ?></div>
          <div><label for="<?= $kimlik('redis_onek') ?>" class="mb-1.5 block text-sm font-semibold">Anahtar öneki</label>
            <input id="<?= $kimlik('redis_onek') ?>" name="redis_onek" type="text" value="<?= h($veri['redis_onek']) ?>" placeholder="forum:" spellcheck="false" autocomplete="off" class="<?= $alan ?> font-mono"<?= $aria('redis_onek') ?>><?= $hataAlan('redis_onek') ?>
            <p class="mt-1.5 text-xs text-muted">Aynı Redis'i başka siteler de kullanıyorsa her siteye ayrı önek verin.</p></div>
        </div>
        <div><div class="mb-1.5 flex items-center justify-between gap-2"><label for="<?= $kimlik('redis_sifre') ?>" class="text-sm font-semibold">Şifre (isteğe bağlı)</label>
            <?php if ($sifreKayitli) { ?><span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('lock-simple', 'text-xs') ?>Kayıtlı</span><?php } ?></div>
          <input id="<?= $kimlik('redis_sifre') ?>" name="redis_sifre" type="password" autocomplete="new-password" data-lpignore="true" data-1p-ignore data-bwignore spellcheck="false" placeholder="<?= h($sifreKayitli ? '•••••••• (değiştirmek için yenisini yazın)' : 'Redis requirepass') ?>" class="<?= $alan ?> font-mono"<?= $aria('redis_sifre') ?>>
          <?= $hataAlan('redis_sifre') ?>
          <p class="mt-1.5 text-xs text-muted">Kaydedilen şifre bir daha gösterilmez; boş bırakırsanız eskisi korunur.</p>
          <?php if ($sifreKayitli) { ?><label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-rose-700 dark:text-rose-400"><input type="checkbox" name="redis_sifre_sil" value="1" class="h-4 w-4 rounded border-line">Kayıtlı şifreyi sil</label><?php } ?>
        </div>
        <div class="flex flex-col items-start gap-2 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
          <p class="text-sm text-muted">Sınama <b class="text-ink">kayıtlı</b> bağlantı bilgileriyle yapılır; önce kaydedin.</p>
          <button type="submit" form="onbellek-sina" class="btn btn-outline !h-10 text-sm"><?= ikon('plugs-connected', 'text-base') ?>Bağlantıyı sına</button>
        </div>
      </section>

      <section id="sayfa-hizi" class="<?= $kutu ?>" aria-labelledby="sayfa-hizi-b">
        <div><h2 id="sayfa-hizi-b" class="kutu-baslik"><span class="kutu-ikon bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><?= ikon('gauge') ?></span>Sayfa hızı</h2>
          <p class="mt-1 text-sm text-muted">Mobil PageSpeed (ilk boyama, Speed Index) için.</p></div>
        <?= $anahtar('css_gom', 'Stil dosyasını sayfaya göm', 'Site CSS\'i ayrı dosya yerine sayfanın içinde gelir; ilk boyama bir ağ isteği beklemez. Kapatırsanız tarayıcı önbelleğine alınan ayrı dosya kullanılır.', $veri['css_gom']) ?>
        <?= $anahtar('inter', 'Inter yazı tipini kullan', 'Kapalıyken cihazın kendi yazı tipi kullanılır (Android: Roboto, iPhone: San Francisco, Windows: Segoe UI); indirme olmaz. Açıkken yaklaşık 40 KB iner ve geldiğinde sayfa yeniden yerleştirilir, mobil Speed Index yükselir.', $veri['inter']) ?>
      </section>

      <section id="sunucu-ayari" class="<?= $kutu ?>" aria-labelledby="sunucu-ayari-b">
        <div><h2 id="sunucu-ayari-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('code') ?></span>Sunucu yapılandırması</h2>
          <p class="mt-1 text-sm text-muted">Nginx ve LiteSpeed türlerinde sayfaları web sunucusu saklar. Forum, hangi yanıtın ne kadar saklanacağını başlıklarla bildirir; sunucuda önbelleğin açılması gerekir. Üyelerin tarayıcısında <code class="font-mono text-xs"><?= ONBELLEK_CEREZ ?></code> ya da <code class="font-mono text-xs"><?= HATIRLA_CEREZ ?></code> çerezi varsa önbellek atlanmalıdır.</p></div>
        <details class="group rounded-xl border border-line" <?= $veri['tur'] === 'nginx' ? 'open' : '' ?>>
          <summary class="flex cursor-pointer items-center justify-between gap-2 p-4 text-sm font-semibold"><span class="flex items-center gap-2"><?= ikon('globe-simple', 'text-base text-muted') ?>Nginx</span><?= ikon('caret-down', 'text-base text-muted transition-transform group-open:rotate-180') ?></summary>
          <div class="space-y-3 border-t border-line p-4 text-sm">
            <p><b>Plesk:</b> Alan adı → <i>Apache ve nginx ayarları</i> → <i>nginx önbelleğini etkinleştir</i> kutusunu işaretleyin, <i>Önbelleği atlamak için çerezler</i> alanına <code class="font-mono text-xs"><?= ONBELLEK_CEREZ ?> <?= HATIRLA_CEREZ ?></code> yazın.</p>
            <p><b>Elle yapılandırma</b> (Nginx → Apache ya da PHP-FPM arkasında; FPM'de <code class="font-mono text-xs">proxy_</code> yerine <code class="font-mono text-xs">fastcgi_</code> kullanın):</p>
            <code class="<?= $kod ?>"># http { } bloğuna
proxy_cache_path /var/cache/nginx/forum levels=1:2 keys_zone=forum:20m max_size=512m inactive=60m use_temp_path=off;

# server { } içindeki PHP'ye giden location bloğuna
proxy_cache forum;
proxy_cache_key $scheme$host$request_uri;
proxy_cache_methods GET HEAD;
proxy_cache_bypass $cookie_<?= ONBELLEK_CEREZ ?> $cookie_<?= HATIRLA_CEREZ ?>;
proxy_no_cache $cookie_<?= ONBELLEK_CEREZ ?> $cookie_<?= HATIRLA_CEREZ ?>;
proxy_cache_use_stale error timeout updating;
proxy_cache_lock on;
add_header X-Nginx-Onbellek $upstream_cache_status;</code>
            <p class="text-xs text-muted">Süre <code class="font-mono">X-Accel-Expires</code> başlığıyla bildirilir. Nginx'in ücretsiz sürümü önbelleği uzaktan silemez; "Temizle" düğmesinden sonra Nginx'teki sayfalar süreleri dolunca yenilenir. Bu yüzden Nginx türünde süreyi kısa tutun (ör. 120 – 300 sn).</p>
          </div>
        </details>
        <details class="group rounded-xl border border-line" <?= $veri['tur'] === 'litespeed' ? 'open' : '' ?>>
          <summary class="flex cursor-pointer items-center justify-between gap-2 p-4 text-sm font-semibold"><span class="flex items-center gap-2"><?= ikon('lightning', 'text-base text-muted') ?>LiteSpeed / OpenLiteSpeed</span><?= ikon('caret-down', 'text-base text-muted transition-transform group-open:rotate-180') ?></summary>
          <div class="space-y-3 border-t border-line p-4 text-sm">
            <p>Sunucu düzeyinde LSCache modülü açık olmalı (cPanel / DirectAdmin'de genelde açıktır). Forumun <code class="font-mono text-xs">.htaccess</code> dosyasında şu satırlar hazır gelir:</p>
            <code class="<?= $kod ?>">&lt;IfModule LiteSpeed&gt;
CacheLookup on
&lt;/IfModule&gt;</code>
            <p class="text-xs text-muted">Forum <code class="font-mono">X-LiteSpeed-Cache-Control</code>, <code class="font-mono">X-LiteSpeed-Vary</code> ve içerik değişince <code class="font-mono">X-LiteSpeed-Purge</code> başlıklarını gönderir; temizleme anında olur.</p>
          </div>
        </details>
        <p class="text-xs text-muted">Yanıt başlığındaki <code class="font-mono">X-Onbellek: HIT</code> / <code class="font-mono">MISS</code> değeri (Dosya ve Redis türleri) sayfanın önbellekten gelip gelmediğini gösterir.</p>
      </section>

      <div class="sticky bottom-0 z-10 -mx-4 border-t border-line bg-surface/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 xl:hidden">
        <button type="submit" class="btn btn-primary w-full justify-center"><?= ikon('floppy-disk') ?>Ayarları kaydet</button>
      </div>
    </div>

    <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
      <section class="hidden rounded-2xl border border-line bg-surface p-5 shadow-sm xl:block" aria-labelledby="o-kaydet">
        <h2 id="o-kaydet" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('floppy-disk') ?></span>Kaydet</h2>
        <p class="mt-1 text-sm text-muted">Kaydedince önbellek temizlenir ve yeni ayar hemen geçerli olur.</p>
        <button type="submit" class="btn btn-primary mt-4 w-full justify-center"><?= ikon('floppy-disk') ?>Ayarları kaydet</button>
      </section>
      <section class="space-y-3 rounded-2xl border border-line bg-surface p-5 text-sm shadow-sm" aria-labelledby="o-durum">
        <h2 id="o-durum" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('info') ?></span>Durum</h2>
        <ul class="space-y-2">
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Sayfa önbelleği</span><?= $mevcut['acik'] ? $rozet('Açık · ' . ONBELLEK_TURLERI[$mevcut['tur']], 'yesil') : $rozet('Kapalı', 'gri') ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Süre</span><span class="font-mono text-xs font-semibold"><?= (int) $mevcut['sure'] ?> sn</span></li>
          <?php if ($mevcut['tur'] === 'dosya' || $mevcut['tur'] === 'redis') { ?>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Saklanan sayfa</span><span class="font-mono text-xs font-semibold"><?= $durum['sayfa'] === null ? '—' : number_format((int) $durum['sayfa'], 0, ',', '.') ?></span></li>
          <?php } ?>
          <?php if ($mevcut['tur'] === 'dosya') { ?>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Disk kullanımı</span><span class="font-mono text-xs font-semibold"><?= $boyut($durum['boyut']) ?></span></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Klasör yazılabilir</span><?= $dosyaYazilir ? $rozet('Evet', 'yesil') : $rozet('Hayır', 'kirmizi') ?></li>
          <?php } ?>
          <?php if ($mevcut['tur'] === 'redis') { ?>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Redis</span><?= $durum['redis'] ? $rozet('Bağlı', 'yesil') : $rozet('Bağlanamadı', 'kirmizi') ?></li>
          <?php } ?>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">phpredis</span><?= $phpredis ? $rozet('Var', 'yesil') : $rozet('Yok', 'gri') ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Yazı tipi</span><?= $mevcut['inter'] ? $rozet('Inter', 'mavi') : $rozet('Sistem', 'gri') ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">CSS</span><?= $mevcut['css_gom'] ? $rozet('Sayfaya gömülü', 'mavi') : $rozet('Ayrı dosya', 'gri') ?></li>
        </ul>
        <div class="border-t border-line pt-3">
          <button type="submit" form="onbellek-temizle" class="btn btn-outline w-full justify-center !h-10 text-sm"><?= ikon('broom', 'text-base') ?>Önbelleği temizle</button>
        </div>
      </section>
    </div>
  </form>
  <form id="onbellek-temizle" method="post" hidden><?= csrf_alani() ?><input type="hidden" name="islem" value="temizle"></form>
  <form id="onbellek-sina" method="post" hidden><?= csrf_alani() ?><input type="hidden" name="islem" value="sina"></form>
</div>
