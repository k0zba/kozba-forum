<?php
/**
 * Kurulum sihirbazı görünümü (kurulum/sihirbaz.php basar). ayar.php henüz yokken çalıştığı için ayar(), ikon yazı tipi
 * ve parca() gibi siteye bağlı yardımcılar kullanılmaz; yalnızca derlenmiş style.css ve h().
 * Değişkenler: $tamam, $veri, $hatalar, $genelHata, $gereksinim, $eksik, $jeton
 */
$hatalar ??= [];
$genelHata ??= null;
$alan = function (string $ad, string $etiket, string $tur = 'text', string $yardim = '', string $oto = 'off', string $ek = '') use ($veri, $hatalar): void {
    $hata = $hatalar[$ad] ?? '';
    $deger = $tur === 'password' ? '' : (string) ($veri[$ad] ?? '');
    $acik = trim(($yardim !== '' ? $ad . '-yardim ' : '') . ($hata !== '' ? $ad . '-hata' : '')); ?>
  <div>
    <label for="<?= h($ad) ?>" class="mb-1.5 block text-sm font-semibold"><?= h($etiket) ?></label>
    <input id="<?= h($ad) ?>" name="<?= h($ad) ?>" type="<?= h($tur) ?>" value="<?= h($deger) ?>" autocomplete="<?= h($oto) ?>"<?= $acik !== '' ? ' aria-describedby="' . h($acik) . '"' : '' ?><?= $hata !== '' ? ' aria-invalid="true"' : '' ?> <?= $ek ?>
      class="h-12 w-full rounded-xl border <?= $hata !== '' ? 'border-rose-400' : 'border-line' ?> bg-surface px-4 text-base transition-colors placeholder:text-muted focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm">
    <?php if ($yardim !== '') { ?><p id="<?= h($ad) ?>-yardim" class="mt-1.5 text-xs text-muted"><?= h($yardim) ?></p><?php } ?>
    <?php if ($hata !== '') { ?><p id="<?= h($ad) ?>-hata" class="mt-1.5 text-sm font-medium text-rose-600"><?= h($hata) ?></p><?php } ?>
  </div>
<?php };
?>
<!doctype html>
<html lang="tr" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= $tamam ? 'Kurulum tamamlandı' : 'Forum kurulumu' ?></title>
  <link rel="stylesheet" href="<?= h(varlik('assets/css/style.css')) ?>">
  <link rel="icon" href="<?= h(varlik('assets/img/favicon.svg')) ?>" type="image/svg+xml">
</head>
<body class="min-h-screen bg-page text-ink antialiased">
<main class="mx-auto w-full max-w-2xl px-4 py-10 sm:py-14">
  <p class="eyebrow">Kurulum sihirbazı</p>
<?php if ($tamam) { ?>
  <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Forum kuruldu</h1>
  <div class="mt-6 rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
    <p class="rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-700" role="status">
      Tablolar oluşturuldu, yönetici hesabı açıldı ve ayar.php yazıldı. Sihirbaz artık kapalı.
    </p>
    <ul class="mt-5 list-disc space-y-2 pl-5 text-sm text-muted">
      <li><strong class="text-ink"><?= h($veri['kadi']) ?></strong> kullanıcı adı ve belirlediğiniz şifreyle giriş yapın.</li>
      <li>Yönetim panelinden site adını, logoyu, e-posta (SMTP) ve güvenlik ayarlarını tamamlayın.</li>
      <li>Güvenlik için sunucudaki <code>kurulum/</code> klasöründe yalnızca komut satırı aracı kalır; web'den erişilemez.</li>
    </ul>
    <div class="mt-6 flex flex-wrap gap-3">
      <a href="/giris/" class="btn btn-primary !h-12 px-6">Giriş yap</a>
      <a href="/" class="btn btn-outline !h-12 px-6">Siteyi aç</a>
    </div>
  </div>
<?php } else { ?>
  <h1 class="mt-2 text-3xl font-extrabold tracking-tight">Forumu kurun</h1>
  <p class="mt-2 text-sm text-muted">Hosting panelinizde boş bir MySQL / MariaDB veritabanı ve ona tam yetkili bir kullanıcı oluşturun, sonra bilgileri aşağıya girin.</p>

  <section class="mt-6 rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8" aria-labelledby="gereksinim-baslik">
    <h2 id="gereksinim-baslik" class="text-lg font-bold">Sunucu gereksinimleri</h2>
    <ul class="mt-4 divide-y divide-line text-sm">
      <?php foreach ($gereksinim as [$ad, $tamamMi, $not]) { ?>
      <li class="flex items-start justify-between gap-4 py-2.5">
        <span><span class="font-semibold"><?= h($ad) ?></span><span class="block text-xs text-muted"><?= h($not) ?></span></span>
        <span class="shrink-0 rounded-lg px-2 py-0.5 text-xs font-bold <?= $tamamMi ? 'bg-emerald-500/10 text-emerald-700' : 'bg-rose-500/10 text-rose-700' ?>"><?= $tamamMi ? 'Uygun' : 'Eksik' ?></span>
      </li>
      <?php } ?>
    </ul>
    <?php if ($eksik) { ?><p class="mt-4 rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700" role="alert">Eksik gereksinimleri hosting panelinizden (PHP sürümü / eklentiler, klasör izinleri) giderip sayfayı yenileyin.</p><?php } ?>
  </section>

  <?php if ($genelHata) { ?><div class="mt-6 rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700" role="alert"><?= h($genelHata) ?></div><?php } ?>

  <form method="post" action="/kurulum/" class="mt-6 space-y-6" novalidate>
    <input type="hidden" name="_jeton" value="<?= h($jeton) ?>">

    <fieldset class="space-y-5 rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
      <legend class="px-1 text-lg font-bold">Site</legend>
      <?php $alan('site_ad', 'Site adı', 'text', 'Sonradan yönetim panelinden değiştirilebilir.', 'organization', 'required maxlength="80"'); ?>
      <?php $alan('site_url', 'Site adresi', 'url', 'Sonda / olmadan, ör. https://forum.alanadi.com', 'url', 'required'); ?>
    </fieldset>

    <fieldset class="space-y-5 rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
      <legend class="px-1 text-lg font-bold">Veritabanı</legend>
      <div class="grid gap-5 sm:grid-cols-[1fr_8rem]">
        <?php $alan('vt_host', 'Sunucu', 'text', 'Çoğu hostingde localhost', 'off', 'required spellcheck="false"'); ?>
        <?php $alan('vt_port', 'Port', 'text', '', 'off', 'required inputmode="numeric"'); ?>
      </div>
      <?php $alan('vt_ad', 'Veritabanı adı', 'text', 'Boş olmalı; var olan bir forumun üzerine kurulum yapılmaz.', 'off', 'required spellcheck="false"'); ?>
      <?php $alan('vt_kullanici', 'Veritabanı kullanıcısı', 'text', '', 'off', 'required spellcheck="false" autocapitalize="none"'); ?>
      <?php $alan('vt_sifre', 'Veritabanı şifresi', 'password', '', 'new-password'); ?>
      <label class="flex cursor-pointer items-start gap-3 text-sm">
        <input type="checkbox" name="ornek" value="1"<?= !empty($veri['ornek']) ? ' checked' : '' ?> class="mt-0.5 h-4 w-4 shrink-0 rounded border-line accent-[rgb(var(--brand-600))]">
        <span><span class="font-medium">Örnek içerik yükle</span><span class="block text-xs text-muted">Kategoriler, örnek konular ve makaleler. Örnek üyelerle giriş yapılamaz; içerikleri panelden silebilirsiniz.</span></span>
      </label>
    </fieldset>

    <fieldset class="space-y-5 rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
      <legend class="px-1 text-lg font-bold">Yönetici hesabı</legend>
      <?php $alan('kadi', 'Kullanıcı adı', 'text', '3–30 karakter: harf, rakam, alt çizgi.', 'username', 'required spellcheck="false" autocapitalize="none" maxlength="30"'); ?>
      <?php $alan('eposta', 'E-posta', 'email', '', 'email', 'required spellcheck="false"'); ?>
      <?php $alan('sifre', 'Şifre', 'password', 'En az 8 karakter; harf ve rakam içermeli.', 'new-password', 'required minlength="8"'); ?>
      <?php $alan('sifre2', 'Şifre (tekrar)', 'password', '', 'new-password', 'required minlength="8"'); ?>
    </fieldset>

    <button type="submit" class="btn btn-primary !h-12 w-full"<?= $eksik ? ' disabled' : '' ?>>Kurulumu başlat</button>
  </form>
<?php } ?>
</main>
</body>
</html>
