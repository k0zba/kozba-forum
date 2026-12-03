<?php
/** Bakım modu sayfası (503). Kendi başına tam bir HTML belgesi; site menüsü ve içerik gösterilmez. Değişken: $u */
$siteAd = (string) ayar('site.ad', 'Forum');
$mesaj = trim((string) ayar('bakim.mesaj', '')) ?: 'Sitede kısa bir bakım çalışması yapıyoruz. Birazdan yeniden buradayız; anlayışınız için teşekkürler.';
$nonce = h($GLOBALS['CSP_NONCE']);
?><!doctype html>
<html lang="tr" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Bakımdayız · <?= h($siteAd) ?></title>
  <meta name="robots" content="noindex">
  <script nonce="<?= $nonce ?>">try{var t=localStorage.getItem('forumly-theme');if(!t)t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
  <meta name="theme-color" content="#0067b2">
  <link rel="icon" href="<?= h(varlik('assets/img/favicon.svg')) ?>" type="image/svg+xml">
  <?= ikon_yazi_tipi_bas($nonce) ?>
  <link rel="stylesheet" href="<?= h(varlik('assets/css/style.css')) ?>">
</head>
<body class="flex min-h-screen flex-col bg-page">
<main class="relative isolate flex flex-1 items-center justify-center overflow-hidden bg-gradient-to-br from-head via-head to-[#0a4f8f] px-4 py-16 text-white dark:to-[#16264a]">
  <div class="bg-dots pointer-events-none absolute inset-0 -z-10 opacity-30"></div>
  <div class="w-full max-w-lg text-center">
    <a href="/" class="inline-flex items-center gap-2.5"><img src="<?= h(varlik('assets/img/logo-mark.svg')) ?>" alt="<?= h($siteAd ?? (string) ayar('site.ad', 'Forum')) ?> logosu" width="40" height="40" class="h-10 w-10"><span class="text-xl font-extrabold tracking-tight"><?= h($siteAd) ?></span></a>
    <div class="mt-10 rounded-3xl bg-surface p-8 text-ink shadow-pop sm:p-10">
      <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-500/10 text-amber-600"><?= ikon('wrench', 'text-4xl') ?></span>
      <h1 class="mt-5 text-2xl font-extrabold tracking-tight">Kısa bir bakım arası</h1>
      <p class="mt-3 text-muted"><?= nl2br(h($mesaj)) ?></p>
      <?php if ($u) { ?>
      <form method="post" action="/cikis" class="mt-6"><?= csrf_alani() ?><button type="submit" class="btn btn-outline"><?= ikon('sign-out', 'text-base') ?>Çıkış yap</button></form>
      <?php } ?>
    </div>
    <p class="mt-6 text-sm text-white/60"><?php if (!$u) { ?>Ekipten misiniz? <a href="/giris" class="font-semibold text-white hover:underline">Giriş yapın</a><?php } else { ?>@<?= h($u['kadi']) ?> olarak giriş yaptınız; bakım sırasında site yalnızca ekibe açık.<?php } ?></p>
  </div>
</main>
</body>
</html>
