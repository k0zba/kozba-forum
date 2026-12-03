<?php
/**
 * Yönetim paneli düzeni (siteden ayrı): masaüstünde sabit koyu kenar menü, mobilde açılır çekmece; üst çubukta sayfa başlığı,
 * siteye dönüş ve hesap. Değişkenler: $icerik, $baslik, $u
 */
$u = aktif_kullanici();
$yol = istek_yolu();
$siteAd = (string) ayar('site.ad', 'Forum');
$nonce = h($GLOBALS['CSP_NONCE']);
$yonetici = yetki_var($u, 'ayar_yonet');
$bekleyen = yetki_var($u, 'uye_yonet') ? (int) deger("SELECT COUNT(*) FROM kullanicilar WHERE durum = 'bekliyor'") : 0;
$menu = [
    'Genel' => [
        ['/yonetim', 'gauge', 'Özet', true, 0],
    ],
    'Topluluk' => [
        ['/yonetim/uyeler', 'users', 'Üyeler', yetki_var($u, 'uye_yonet'), $bekleyen],
        ['/yonetim/roller', 'identification-badge', 'Roller', yetki_var($u, 'rol_yonet'), 0],
    ],
    'İçerik' => [
        ['/yonetim/gonderiler', 'chats-circle', 'Gönderiler', yetki_var($u, 'gonderi_yonet'), 0],
        ['/yonetim/yanitlar', 'arrow-bend-up-left', 'Yanıtlar', yetki_var($u, 'yanit_yonet'), 0],
        ['/yonetim/kategoriler', 'folder-simple', 'Kategoriler', yetki_var($u, 'kategori_yonet'), 0],
        ['/yonetim/bot', 'robot', 'AI Bot', yetki_var($u, 'bot_yonet'), 0],
    ],
    'Sistem' => [
        ['/yonetim/kayitlar', 'clock-counter-clockwise', 'İşlem kaydı', yetki_var($u, 'kayit_gor'), 0],
        ['/yonetim/menuler', 'list', 'Menüler', yetki_var($u, 'menu_yonet'), 0],
        ['/yonetim/onbellek', 'lightning', 'Önbellek ve hız', yetki_var($u, 'ayar_yonet'), 0],
        ['/yonetim/gelistirme-notlari', 'notebook', 'Geliştirme notları', yetki_var($u, 'ayar_yonet'), 0],
        ['/yonetim/ayarlar', 'gear-six', 'Site ayarları', $yonetici, 0],
    ],
];
$aktifMi = fn(string $p) => $p === '/yonetim' ? $yol === '/yonetim' : str_starts_with($yol, $p) || ($p === '/yonetim/uyeler' && str_starts_with($yol, '/yonetim/uye/')) || ($p === '/yonetim/roller' && str_starts_with($yol, '/yonetim/rol/')) || ($p === '/yonetim/kategoriler' && str_starts_with($yol, '/yonetim/kategori/')) || ($p === '/yonetim/gonderiler' && $yol === '/yonetim/gonderi/yeni') || ($p === '/yonetim/yanitlar' && $yol === '/yonetim/yanit/yeni');
ob_start(); ?>
<div class="pointer-events-none absolute -left-20 -top-24 h-72 w-72 rounded-full bg-brand-500/25 blur-3xl" aria-hidden="true"></div>
<div class="relative flex h-[72px] shrink-0 items-center gap-3 px-5">
  <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/15"><img src="<?= h(varlik('assets/img/logo-mark.svg')) ?>" alt="<?= h($siteAd ?? (string) ayar('site.ad', 'Forum')) ?> logosu" width="28" height="28" class="h-7 w-7"></span>
  <span class="min-w-0"><span class="block truncate text-[15px] font-extrabold text-white"><?= h($siteAd) ?></span><span class="block text-[11px] font-semibold uppercase tracking-[.16em] text-white/45">Yönetim paneli</span></span>
</div>
<nav class="relative flex-1 overflow-y-auto px-3 pb-4" aria-label="Yönetim menüsü">
  <?php foreach ($menu as $grup => $ogeler) { $ogeler = array_filter($ogeler, fn($o) => $o[3]); if (!$ogeler) { continue; } ?>
  <p class="px-3 pb-1.5 pt-5 text-[11px] font-bold uppercase tracking-[.14em] text-white/35"><?= h($grup) ?></p>
  <ul class="space-y-1">
    <?php foreach ($ogeler as [$p, $ik, $ad, $gorunur, $rozet]) { $aktif = $aktifMi($p); ?>
    <li><a href="<?= h($p) ?>" class="group relative flex items-center gap-3 rounded-xl px-2 py-1.5 text-sm font-semibold transition-colors <?= $aktif ? 'bg-white/[.09] text-white shadow-[inset_0_0_0_1px_rgb(255_255_255/0.08)]' : 'text-white/65 hover:bg-white/5 hover:text-white' ?>"<?= $aktif ? ' aria-current="page"' : '' ?>><?php if ($aktif) { ?><span class="absolute -left-3 top-1/2 h-6 w-1 -translate-y-1/2 rounded-r-full bg-brand-500" aria-hidden="true"></span><?php } ?><span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition-colors <?= $aktif ? 'bg-brand-600 text-white shadow-[0_6px_16px_-6px_rgb(var(--brand-600)/0.9)]' : 'bg-white/5 group-hover:bg-white/10' ?>"><?= ikon($ik, 'text-[17px]') ?></span><span class="flex-1"><?= h($ad) ?></span><?php if ($rozet) { ?><span class="rounded-full bg-amber-400 px-2 py-0.5 text-[11px] font-bold text-slate-900" title="Doğrulama bekleyen üye"><?= $rozet ?></span><?php } ?></a></li>
    <?php } ?>
  </ul>
  <?php } ?>
</nav>
<div class="relative border-t border-white/10 p-3">
  <div class="flex items-center gap-3 rounded-xl bg-white/5 p-2.5 ring-1 ring-inset ring-white/10">
    <img src="<?= h(avatar_url($u)) ?>" alt="<?= h(avatar_alt($u)) ?>" width="36" height="36" class="h-9 w-9 shrink-0 rounded-full object-cover ring-2 ring-white/15">
    <span class="min-w-0 flex-1"><span class="block truncate text-sm font-bold text-white"><?= h(gorunen_ad($u)) ?></span><span class="block truncate text-xs text-white/50"><?= h(rol_adi($u['rol'])) ?></span></span>
    <a href="/" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-white/60 transition-colors hover:bg-white/10 hover:text-white" title="Siteye dön" aria-label="Siteye dön"><?= ikon('arrow-square-out', 'text-lg') ?></a>
  </div>
</div>
<?php $menuHtml = ob_get_clean(); ?><!doctype html>
<html lang="tr" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= h(($baslik ?? 'Yönetim') . ' · Yönetim · ' . $siteAd) ?></title>
  <meta name="robots" content="noindex, nofollow">
  <script nonce="<?= $nonce ?>">try{var t=localStorage.getItem('forumly-theme');if(!t)t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
  <meta name="theme-color" content="#09182c">
  <link rel="icon" href="<?= h(varlik('assets/img/favicon.svg')) ?>" type="image/svg+xml">
  <?= ikon_yazi_tipi_bas($nonce) ?>
  <link rel="stylesheet" href="<?= h(varlik('assets/css/style.css')) ?>">
  <script src="<?= h(varlik('assets/js/main.js')) ?>" defer></script>
  <script src="<?= h(varlik('assets/js/forum.js')) ?>" defer></script>
  <script src="<?= h(varlik('assets/js/yonetim.js')) ?>" defer></script>
</head>
<body data-auth="member" class="bg-page">
<a href="#main" class="sr-only z-[100] rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">İçeriğe atla</a>
<aside class="fixed inset-y-0 left-0 z-40 hidden w-[17rem] flex-col overflow-hidden bg-foot lg:flex"><?= $menuHtml ?></aside>

<div id="drawer" class="fixed inset-0 z-50 lg:hidden" hidden>
  <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" data-drawer-close></div>
  <div class="absolute inset-y-0 left-0 flex w-[82%] max-w-xs -translate-x-full flex-col overflow-hidden bg-foot shadow-pop transition-transform duration-200 data-[open=true]:translate-x-0" role="dialog" aria-modal="true" aria-label="Yönetim menüsü" data-drawer-panel>
    <button type="button" class="absolute right-3 top-3 flex h-10 w-10 items-center justify-center rounded-lg text-white/70 hover:bg-white/10 hover:text-white" data-drawer-close aria-label="Menüyü kapat"><?= ikon('x', 'text-xl') ?></button>
    <?= $menuHtml ?>
  </div>
</div>

<div class="lg:pl-[17rem]">
  <header class="sticky top-0 z-30 border-b border-line/70 bg-page/80 backdrop-blur-xl">
    <div class="flex h-[72px] items-center gap-3 px-4 sm:px-6 lg:px-8">
      <button type="button" class="icon-btn lg:hidden" data-drawer-open="#drawer" aria-label="Menüyü aç" aria-expanded="false" aria-controls="drawer"><?= ikon('list', 'text-2xl') ?></button>
      <div class="min-w-0 flex-1"><p class="hidden text-[11px] font-bold uppercase tracking-[.14em] text-muted sm:block">Yönetim paneli</p><h1 class="truncate text-lg font-extrabold tracking-tight sm:text-xl"><?= h($baslik ?? 'Yönetim') ?></h1></div>
      <a href="/" class="btn btn-outline hidden !h-10 md:inline-flex"><?= ikon('arrow-square-out') ?>Siteyi görüntüle</a>
      <button type="button" class="icon-btn rounded-xl border border-line bg-surface" data-theme-toggle aria-label="Temayı değiştir"><?= ikon('moon', 'text-xl dark:hidden') ?><?= ikon('sun', 'hidden text-xl dark:inline') ?></button>
      <div class="relative" data-dropdown>
        <button type="button" class="flex items-center gap-2 rounded-full border border-line bg-surface p-0.5 pr-2.5 transition-colors hover:bg-surface-2" aria-haspopup="true" aria-expanded="false" aria-controls="dd-yonetici" data-dropdown-toggle><img src="<?= h(avatar_url($u)) ?>" alt="<?= h(avatar_alt($u)) ?>" width="36" height="36" class="h-9 w-9 rounded-full object-cover"><span class="hidden text-sm font-semibold sm:inline"><?= h(gorunen_ad($u)) ?></span><?= ikon('caret-down', 'hidden text-sm text-muted sm:inline') ?></button>
        <div id="dd-yonetici" class="dropdown-panel right-0 top-full mt-2 w-56 p-1.5 text-ink" hidden>
          <p class="px-3 py-2 text-xs text-muted">@<?= h($u['kadi']) ?> · <?= h(rol_adi($u['rol'])) ?></p>
          <a href="<?= h(uye_url($u)) ?>" class="menu-item"><?= ikon('user', 'text-base text-muted') ?>Profilim</a>
          <a href="/" class="menu-item"><?= ikon('arrow-square-out', 'text-base text-muted') ?>Siteye dön</a>
          <form method="post" action="/cikis"><?= csrf_alani() ?><button type="submit" class="menu-item text-rose-700 dark:text-rose-400"><?= ikon('sign-out', 'text-base') ?>Çıkış yap</button></form>
        </div>
      </div>
    </div>
  </header>
  <?php if (bakim_acik()) { ?><div class="flex flex-wrap items-center gap-x-3 gap-y-1 bg-slate-900 px-4 py-2 text-sm text-white sm:px-6 lg:px-8"><?= ikon('wrench', 'text-lg text-amber-300') ?><p class="flex-1"><b>Bakım modu açık.</b> Ziyaretçiler ve üyeler bakım sayfasını görüyor.</p><?php if ($yonetici) { ?><a href="/yonetim/ayarlar#bakim" class="font-semibold text-amber-300 hover:underline">Kapat</a><?php } ?></div><?php } ?>
  <?php $flaslar = flaslar(); if ($flaslar) { ?>
  <div class="space-y-2 px-4 pt-5 sm:px-6 lg:px-8" role="status">
    <?php foreach ($flaslar as $fi => $f) { $renk = ['basari' => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100', 'hata' => 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-100'][$f['tur']] ?? 'border-sky-300 bg-sky-50 text-sky-900 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-100'; ?>
    <div class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm font-medium <?= $renk ?>" id="flas-<?= $fi ?>"><?= ikon($f['tur'] === 'basari' ? 'check-circle' : ($f['tur'] === 'hata' ? 'warning-circle' : 'info'), 'mt-0.5 shrink-0 text-lg') ?><span class="flex-1"><?= h($f['mesaj']) ?></span><button type="button" class="opacity-70 hover:opacity-100" data-dismiss="#flas-<?= $fi ?>" aria-label="Kapat"><?= ikon('x') ?></button></div>
    <?php } ?>
  </div>
  <?php } ?>
  <main id="main" class="mx-auto max-w-[1400px] px-4 py-6 pb-16 sm:px-6 lg:px-8 lg:py-8"><?= $icerik ?></main>
</div>
</body>
</html>
