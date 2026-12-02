<?php
/**
 * Ortak düzen (Forumly Home 5 başlığı): koyu mavi başlık bandı (anasayfada manşetle birlikte, iç sayfalarda sayfa başlığıyla),
 * menü, arama penceresi, mobil çekmece, mobil alt sekme çubuğu ve alt bilgi.
 * Değişkenler: $icerik, $baslik, $aciklama, $kanonik, $robots, $hero (anasayfa), $bant (iç sayfa başlık alanı HTML'i), $og_gorsel
 */
$u = aktif_kullanici();
$siteAd = (string) ayar('site.ad', 'Forum');
$tamBaslik = isset($baslik) && $baslik !== '' ? $baslik . ' · ' . $siteAd : $siteAd . ' · ' . ayar('site.aciklama');
$yol = istek_yolu();
$bildirimSayisi = $u ? okunmamis_bildirim((int) $u['id']) : 0;
$sonBildirimler = $u ? bildirimler((int) $u['id'], 6) : [];
$agac = kategori_agaci();
$aktif = fn(string $p): string => ($p === '/' ? $yol === '/' : str_starts_with($yol, $p)) ? ' aria-current="page"' : '';
$menu = [['/', 'Anasayfa'], ['/konular', 'Son konular'], ['/blog', 'Blog'], ['/uyeler', 'Üyeler']];
if (etiket_acik()) {
    $menu[] = ['/etiketler', 'Etiketler'];
}
$nonce = h($GLOBALS['CSP_NONCE']);
$yeniAdres = url('/yeni');
$kayitAcik = kayit_acik();
?><!doctype html>
<html lang="tr" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= h($tamBaslik) ?></title>
  <meta name="description" content="<?= h(kisalt((string) ($aciklama ?? ayar('site.aciklama')), 160)) ?>">
  <?php $robotsIcerik = trim((string) ($robots ?? '')) ?: 'index, follow'; if (!str_contains($robotsIcerik, 'follow')) { $robotsIcerik .= ', follow'; } ?><meta name="robots" content="<?= h($robotsIcerik) ?>">
  <?php if (!empty($kanonik)) { ?><link rel="canonical" href="<?= h($kanonik) ?>"><?php } ?>
  <?= sema_bas(array_merge($sema ?? [], [sema_breadcrumb(!empty($kanonik) ? $kanonik : null)]), $nonce) ?>
  <meta property="og:site_name" content="<?= h($siteAd) ?>">
  <meta property="og:title" content="<?= h($baslik ?? $siteAd) ?>">
  <meta property="og:description" content="<?= h(kisalt((string) ($aciklama ?? ayar('site.aciklama')), 200)) ?>">
  <?php if (!empty($og_gorsel)) { ?><meta property="og:image" content="<?= h($og_gorsel) ?>"><?php } ?>
  <script nonce="<?= $nonce ?>">try{var t=localStorage.getItem('forumly-theme');if(!t)t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
  <meta name="theme-color" content="#0067b2">
  <link rel="icon" href="<?= h(varlik('assets/img/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="icon" href="<?= h(varlik('assets/img/favicon-32.png')) ?>" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="<?= h(varlik('assets/img/apple-touch-icon.png')) ?>">
  <link rel="manifest" href="/manifest.webmanifest">
  <link rel="preload" href="<?= h(varlik('assets/fonts/inter-latin-wght-normal.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= h(varlik('assets/css/phosphor.css')) ?>">
  <link rel="stylesheet" href="<?= h(varlik('assets/css/style.css')) ?>">
  <script src="<?= h(varlik('assets/js/main.js')) ?>" defer></script>
  <script src="<?= h(varlik('assets/js/forum.js')) ?>" defer></script>
</head>
<body data-auth="<?= $u ? 'member' : 'guest' ?>" class="pb-[calc(64px+env(safe-area-inset-bottom))] lg:pb-0">
<a href="#main" class="sr-only z-[100] rounded-lg bg-brand-600 px-4 py-2 font-semibold text-white focus:not-sr-only focus:fixed focus:left-4 focus:top-4">İçeriğe atla</a>
<?php $flaslar = flaslar(); if ($flaslar) { ?>
<div role="status">
  <?php foreach ($flaslar as $fi => $f) { $renk = ['basari' => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100', 'hata' => 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-100'][$f['tur']] ?? 'border-sky-300 bg-sky-50 text-sky-900 dark:border-sky-800 dark:bg-sky-950 dark:text-sky-100'; ?>
  <div class="border-b <?= $renk ?>" id="flas-<?= $fi ?>"><div class="container-site flex items-center gap-3 py-2.5 text-sm font-medium"><?= ikon($f['tur'] === 'basari' ? 'check-circle' : ($f['tur'] === 'hata' ? 'warning-circle' : 'info'), 'text-lg shrink-0') ?><span class="flex-1"><?= h($f['mesaj']) ?></span><button type="button" class="shrink-0 opacity-70 hover:opacity-100" data-dismiss="#flas-<?= $fi ?>" aria-label="Kapat"><?= ikon('x') ?></button></div></div>
  <?php } ?>
</div>
<?php } ?>
<?php if (bakim_acik() && $u && yetki_var($u, 'bakimda_gir')) { ?><div class="bg-slate-900 text-white"><div class="container-site flex flex-wrap items-center gap-x-3 gap-y-1 py-2 text-sm"><?= ikon('wrench', 'text-lg text-amber-300') ?><p class="flex-1"><b>Bakım modu açık.</b> Siteyi yalnızca ekip görüyor; ziyaretçiler bakım sayfasını görüyor.</p><?php if (yetki_var($u, 'ayar_yonet')) { ?><a href="/yonetim/ayarlar#bakim" class="font-semibold text-amber-300 hover:underline">Ayarlar</a><?php } ?></div></div><?php } ?>
<?php if (($duyuruMetin = trim((string) ayar('duyuru.metin', ''))) !== '') { parca('duyuru', ['metin' => $duyuruMetin, 'adres' => (string) ayar('duyuru.adres', ''), 'tur' => (string) ayar('duyuru.tur', 'bilgi')]); } ?>
<section class="relative text-white">
<div class="pointer-events-none absolute inset-0 -z-10 overflow-hidden <?= !empty($hero) ? 'rounded-b-[40px]' : 'rounded-b-[32px]' ?> bg-gradient-to-br from-head via-head to-[#0a4f8f] dark:to-[#16264a]" aria-hidden="true"><div class="bg-dots absolute inset-0 opacity-30"></div><div class="absolute -left-24 top-1/3 h-96 w-96 rounded-full bg-white/10 blur-3xl"></div></div>
<header id="site-header" class="relative z-30">
  <div class="container-site flex h-[68px] items-center gap-3 lg:h-[88px]">
    <button type="button" class="hdr-circle lg:hidden" data-drawer-open="#drawer" aria-label="Menüyü aç" aria-expanded="false" aria-controls="drawer"><?= ikon('list', 'text-2xl') ?></button>
    <a href="/" class="flex shrink-0 items-center gap-2.5" aria-label="<?= h($siteAd) ?> anasayfa"><img src="<?= h(varlik('assets/img/logo-mark.svg')) ?>" alt="" width="40" height="40" class="h-10 w-10"><span class="hidden text-xl font-extrabold tracking-tight min-[400px]:inline"><?= h($siteAd) ?></span></a>
    <nav class="mx-auto hidden rounded-full bg-white/10 p-1 ring-1 ring-white/15 backdrop-blur lg:block" aria-label="Ana menü">
      <ul class="flex items-center gap-0.5">
        <?php foreach (array_slice($menu, 0, 1) as [$p, $ad]) { ?><li><a href="<?= h($p) ?>" class="flex h-10 items-center rounded-full px-4 text-sm font-semibold transition-colors <?= $aktif($p) ? 'bg-white text-[#0067b2]' : 'text-white hover:bg-white/15' ?>"<?= $aktif($p) ?>><?= h($ad) ?></a></li><?php } ?>
        <li class="relative" data-dropdown data-hover>
          <button type="button" class="flex h-10 items-center gap-1.5 rounded-full px-4 text-sm font-semibold transition-colors <?= str_starts_with($yol, '/forum') ? 'bg-white text-[#0067b2]' : 'text-white hover:bg-white/15' ?>" aria-haspopup="true" aria-expanded="false" aria-controls="dd-forumlar" data-dropdown-toggle>Forumlar <?= ikon('caret-down', 'text-sm') ?></button>
          <div id="dd-forumlar" class="dropdown-panel left-1/2 top-full mt-2 w-[min(92vw,560px)] -translate-x-1/2 p-3 text-ink" hidden>
            <div class="grid grid-cols-1 gap-1 sm:grid-cols-2">
              <?php foreach ($agac as $b) { foreach ($b['forumlar'] as $f) { ?>
              <a href="<?= h(kategori_url($f)) ?>" class="menu-item items-start"><span class="mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-lg <?= renk_sinifi($f['renk'], 'ikon') ?>"><?= ikon($f['ikon'], 'text-lg') ?></span><span class="min-w-0"><span class="block font-semibold"><?= h($f['ad']) ?></span><span class="block truncate text-xs text-muted"><?= h($f['aciklama']) ?></span></span></a>
              <?php } } ?>
            </div>
            <a href="/forumlar" class="mt-2 flex items-center justify-center gap-1.5 rounded-lg bg-surface-2 py-2 text-sm font-semibold text-brand-600">Tüm forumlar <?= ikon('arrow-right') ?></a>
          </div>
        </li>
        <?php foreach (array_slice($menu, 1) as [$p, $ad]) { ?><li><a href="<?= h($p) ?>" class="flex h-10 items-center rounded-full px-4 text-sm font-semibold transition-colors <?= $aktif($p) ? 'bg-white text-[#0067b2]' : 'text-white hover:bg-white/15' ?>"<?= $aktif($p) ?>><?= h($ad) ?></a></li><?php } ?>
      </ul>
    </nav>
    <div class="ml-auto flex items-center gap-2 lg:ml-0">
      <button type="button" class="hdr-circle" data-search-open aria-haspopup="dialog" aria-controls="search-modal" aria-label="Ara"><?= ikon('magnifying-glass', 'text-xl') ?></button>
      <button type="button" class="hdr-circle hidden sm:inline-flex" data-theme-toggle aria-label="Koyu temaya geç"><?= ikon('moon', 'dark:hidden') ?><?= ikon('sun', 'hidden dark:inline') ?></button>
      <?php if ($u) { ?>
      <div class="relative" data-dropdown>
        <button type="button" class="hdr-circle" aria-haspopup="true" aria-expanded="false" aria-controls="dd-bildirim" data-dropdown-toggle aria-label="Bildirimler<?= $bildirimSayisi ? ', ' . $bildirimSayisi . ' okunmamış' : '' ?>"><?= ikon('bell', 'text-xl') ?><?php if ($bildirimSayisi) { ?><span class="hdr-count" aria-hidden="true" data-bildirim-sayac><?= $bildirimSayisi > 99 ? '99+' : $bildirimSayisi ?></span><?php } ?></button>
        <div id="dd-bildirim" class="dropdown-panel top-full mt-2 text-ink max-sm:fixed max-sm:inset-x-4 max-sm:top-[4.75rem] max-sm:mt-0 max-sm:max-h-[calc(100dvh-10rem)] max-sm:overflow-y-auto sm:right-0 sm:w-96" hidden>
          <div class="flex items-center justify-between border-b border-line px-4 py-3"><p class="text-sm font-bold">Bildirimler</p><?php if ($bildirimSayisi) { ?><form method="post" action="/bildirimler/okundu" data-bildirim-okundu><?= csrf_alani() ?><button type="submit" class="text-xs font-semibold text-brand-600 hover:underline">Tümünü okundu say</button></form><?php } ?></div>
          <?php if ($sonBildirimler) { ?>
          <ul class="max-h-80 divide-y divide-line overflow-y-auto">
            <?php foreach ($sonBildirimler as $b) { ?><li><a href="/bildirim/<?= (int) $b['id'] ?>" class="flex gap-3 px-4 py-3 text-sm hover:bg-surface-2 <?= $b['okundu'] ? '' : 'bg-brand-50/60' ?>"><img src="<?= h(avatar_url(['id' => $b['aktor_id'], 'avatar' => $b['aktor_avatar']])) ?>" alt="" width="36" height="36" class="h-9 w-9 shrink-0 rounded-full object-cover"><span class="min-w-0"><span class="line-clamp-2"><?= bildirim_metni($b) ?></span><span class="mt-0.5 block text-xs text-muted"><?= h(zaman_once($b['olusturma'])) ?></span></span></a></li><?php } ?>
          </ul>
          <?php } else { ?><p class="px-4 py-8 text-center text-sm text-muted">Henüz bildiriminiz yok.</p><?php } ?>
          <a href="/bildirimler" class="block border-t border-line px-4 py-3 text-center text-sm font-semibold text-brand-600 hover:bg-surface-2">Tüm bildirimler</a>
        </div>
      </div>
      <div class="relative" data-dropdown>
        <button type="button" class="flex items-center rounded-full ring-2 ring-white/30 transition hover:ring-white/60" aria-haspopup="true" aria-expanded="false" aria-controls="dd-kullanici" data-dropdown-toggle aria-label="Hesap menüsü"><img src="<?= h(avatar_url($u)) ?>" alt="" width="46" height="46" class="h-10 w-10 rounded-full object-cover lg:h-[46px] lg:w-[46px]"></button>
        <div id="dd-kullanici" class="dropdown-panel right-0 top-full mt-2 w-64 p-1.5 text-ink" hidden>
          <div class="px-3 pb-2 pt-2"><p class="truncate text-sm font-bold"><?= h(gorunen_ad($u)) ?></p><p class="mt-0.5 flex items-center gap-1.5 text-xs text-ink/80">@<?= h($u['kadi']) ?> <span class="rounded-full bg-amber-300 px-2 py-0.5 text-[11px] font-bold text-slate-900"><?= h(rol_adi($u['rol'])) ?></span></p>
            <div class="mt-3 grid grid-cols-3 gap-1 text-center text-xs"><div class="rounded-lg bg-surface-2 py-1.5"><b class="block text-sm text-ink"><?= sayi_kisa($u['gonderi_sayisi']) ?></b><span class="text-ink/75">Konu</span></div><div class="rounded-lg bg-surface-2 py-1.5"><b class="block text-sm text-ink"><?= sayi_kisa($u['yanit_sayisi']) ?></b><span class="text-ink/75">Yanıt</span></div><div class="rounded-lg bg-surface-2 py-1.5"><b class="block text-sm text-ink"><?= sayi_kisa($u['itibar']) ?></b><span class="text-ink/75">İtibar</span></div></div>
          </div>
          <div class="my-1 h-px bg-line"></div>
          <a href="<?= h(uye_url($u)) ?>" class="menu-item"><?= ikon('user', 'text-base text-muted') ?>Profilim</a>
          <a href="/hesap" class="menu-item"><?= ikon('gear-six', 'text-base text-muted') ?>Hesap ayarları</a>
          <a href="/hesap/sifre" class="menu-item"><?= ikon('lock-key', 'text-base text-muted') ?>Şifre değiştir</a>
          <a href="/hesap/uygulama-parolalari" class="menu-item"><?= ikon('key', 'text-base text-muted') ?>Uygulama parolaları</a>
          <?php if (yetki_var($u, 'panel')) { ?><a href="/yonetim" class="menu-item"><?= ikon('shield-check', 'text-base text-muted') ?>Yönetim paneli</a><?php } ?>
          <div class="my-1 h-px bg-line"></div>
          <form method="post" action="/cikis"><?= csrf_alani() ?><button type="submit" class="menu-item text-rose-700 dark:text-rose-400"><?= ikon('sign-out', 'text-base') ?>Çıkış yap</button></form>
        </div>
      </div>
      <?php } else { ?>
      <div class="hidden items-center gap-2 sm:flex"><a href="<?= h(url('/giris', ['donus' => $yol !== '/giris' ? $_SERVER['REQUEST_URI'] ?? null : null])) ?>" class="<?= $kayitAcik ? 'px-3 text-sm font-semibold text-white hover:underline' : 'inline-flex h-11 items-center rounded-xl bg-white px-4 text-sm font-bold text-[#0067b2]' ?>">Giriş yap</a><?php if ($kayitAcik) { ?><a href="/kayit" class="inline-flex h-11 items-center rounded-xl bg-white px-4 text-sm font-bold text-[#0067b2]">Kayıt ol</a><?php } ?></div>
      <?php } ?>
      <a href="<?= h($yeniAdres) ?>" class="hidden h-10 items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-amber-300 px-3 text-sm font-bold text-slate-900 shadow-sm transition-colors hover:bg-amber-200 sm:inline-flex sm:h-[46px] sm:px-5"><?= ikon('plus', 'text-base') ?><span>Yeni konu</span></a>
    </div>
  </div>
</header>
<?= $GLOBALS['SAYFA_BANT'] ?? '' ?>
</section>


<main id="main"><?= $icerik ?></main>

<footer class="relative mt-24" id="footer">
  <?php if (!$u && $kayitAcik) { ?>
  <div class="container-site relative z-10 -mb-16"><div class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-r from-amber-300 to-amber-200 p-8 text-slate-900 shadow-xl sm:p-10"><div class="bg-dots pointer-events-none absolute inset-0 -z-10 opacity-30 [filter:invert(1)]"></div><div class="flex flex-col items-start justify-between gap-6 md:flex-row md:items-center"><div><p class="text-2xl font-extrabold tracking-tight sm:text-3xl">Sohbete katılmaya hazır mısınız?</p><p class="mt-1 text-slate-800/80">Ücretsiz hesabınızı bir dakikada açın; soru sorun, blog yazısı okuyun, deneyiminizi paylaşın.</p></div><div class="flex flex-wrap gap-3"><a href="/kayit" class="inline-flex h-12 items-center gap-2 rounded-xl bg-slate-900 px-5 text-sm font-bold text-white hover:bg-slate-800"><?= ikon('user-plus', 'text-lg') ?>Kayıt ol</a><a href="/giris" class="inline-flex h-12 items-center gap-2 rounded-xl border border-slate-900/20 px-5 text-sm font-bold hover:bg-white/40"><?= ikon('sign-in', 'text-lg') ?>Giriş yap</a></div></div></div></div>
  <?php } ?>
  <div class="rounded-t-[40px] bg-foot <?= $u || !$kayitAcik ? 'pt-16' : 'pt-28' ?> text-white">
    <div class="container-site grid grid-cols-1 gap-8 pb-12 text-center md:grid-cols-2 md:gap-10 md:pb-14 md:text-left lg:grid-cols-[1.6fr_1fr_1fr_1fr]">
      <div class="flex flex-col items-center md:items-start"><a href="/" class="inline-flex items-center gap-2.5" aria-label="<?= h($siteAd) ?> anasayfa"><img src="<?= h(varlik('assets/img/logo-mark.svg')) ?>" alt="" width="40" height="40" class="h-10 w-10"><span class="text-xl font-extrabold"><?= h($siteAd) ?></span></a><p class="mt-4 max-w-xs text-sm leading-relaxed text-white/65 md:mt-5"><?= h(ayar('site.aciklama')) ?></p></div>
      <div><p class="text-sm font-bold uppercase tracking-wider text-white">Topluluk</p><ul class="mt-3 flex flex-wrap justify-center gap-x-4 gap-y-2 text-sm md:mt-4 md:block md:space-y-3"><li><a href="/forumlar" class="text-white/65 transition-colors hover:text-white">Tüm forumlar</a></li><li><a href="/konular" class="text-white/65 transition-colors hover:text-white">Son konular</a></li><li><a href="/konular?sirala=yanitsiz" class="text-white/65 transition-colors hover:text-white">Yanıt bekleyenler</a></li><li><a href="/uyeler" class="text-white/65 transition-colors hover:text-white">Üyeler</a></li></ul></div>
      <div><p class="text-sm font-bold uppercase tracking-wider text-white">Keşfet</p><ul class="mt-3 flex flex-wrap justify-center gap-x-4 gap-y-2 text-sm md:mt-4 md:block md:space-y-3"><li><a href="/blog" class="text-white/65 transition-colors hover:text-white">Blog</a></li><?php if (etiket_acik()) { ?><li><a href="/etiketler" class="text-white/65 transition-colors hover:text-white">Etiketler</a></li><?php } ?><li><a href="/konular?sirala=cozulmus" class="text-white/65 transition-colors hover:text-white">Çözülen sorular</a></li><li><a href="/konular?sirala=populer" class="text-white/65 transition-colors hover:text-white">Popüler</a></li></ul></div>
      <div><p class="text-sm font-bold uppercase tracking-wider text-white">Yardım</p><ul class="mt-3 flex flex-wrap justify-center gap-x-4 gap-y-2 text-sm md:mt-4 md:block md:space-y-3"><li><a href="/kurallar" class="text-white/65 transition-colors hover:text-white">Topluluk kuralları</a></li><li><a href="/api/v1" class="text-white/65 transition-colors hover:text-white">Geliştirici API'si</a></li><?php if ($u) { ?><li><a href="/hesap" class="text-white/65 transition-colors hover:text-white">Hesap ayarları</a></li><?php } else { ?><li><a href="/sifremi-unuttum" class="text-white/65 transition-colors hover:text-white">Şifremi unuttum</a></li><?php } ?></ul></div>
    </div>
    <div class="border-t border-white/10"><div class="container-site flex flex-col items-center justify-between gap-2 py-5 text-center text-sm text-white/55 sm:flex-row sm:text-left"><p>© <?= date('Y') ?> <?= h($siteAd) ?>. Tüm hakları saklıdır.</p><p class="flex items-center justify-center gap-1.5"><a href="https://www.kozba.net/" class="font-bold text-white/80 transition-colors hover:text-white">KOZBA</a> tarafından <?= ikon('heart', 'text-base text-rose-400') ?> ile geliştirildi</p></div></div>
  </div>
</footer>

<!-- Mobil alt sekme çubuğu -->
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-6px_20px_-12px_rgb(0_0_0/0.3)] backdrop-blur lg:hidden" aria-label="Hızlı erişim">
  <ul class="mx-auto grid h-16 max-w-lg grid-cols-5 text-[11px] font-semibold text-muted">
    <li><a href="/" class="flex h-full flex-col items-center justify-center gap-0.5 <?= $yol === '/' ? 'text-brand-600' : '' ?>"<?= $aktif('/') ?>><?= ikon('house', 'text-[22px]') ?>Anasayfa</a></li>
    <li><a href="/forumlar" class="flex h-full flex-col items-center justify-center gap-0.5 <?= str_starts_with($yol, '/forum') ? 'text-brand-600' : '' ?>"><?= ikon('squares-four', 'text-[22px]') ?>Forumlar</a></li>
    <li class="flex items-center justify-center"><a href="<?= h($yeniAdres) ?>" class="-mt-6 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-600 text-white shadow-lg shadow-brand-600/30 ring-4 ring-page" aria-label="Yeni konu"><?= ikon('plus', 'text-2xl') ?></a></li>
    <?php if ($u) { ?>
    <li><a href="/bildirimler" class="relative flex h-full flex-col items-center justify-center gap-0.5 <?= str_starts_with($yol, '/bildirim') ? 'text-brand-600' : '' ?>"><span class="relative"><?= ikon('bell', 'text-[22px]') ?><?php if ($bildirimSayisi) { ?><span class="absolute -right-2 -top-1 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[10px] text-white"><?= $bildirimSayisi > 9 ? '9+' : $bildirimSayisi ?></span><?php } ?></span>Bildirimler</a></li>
    <li><a href="<?= h(uye_url($u)) ?>" class="flex h-full flex-col items-center justify-center gap-0.5 <?= str_starts_with($yol, '/uye/' . $u['kadi']) || str_starts_with($yol, '/hesap') ? 'text-brand-600' : '' ?>"><img src="<?= h(avatar_url($u)) ?>" alt="" width="24" height="24" class="h-6 w-6 rounded-full object-cover">Profil</a></li>
    <?php } else { ?>
    <li><a href="/blog" class="flex h-full flex-col items-center justify-center gap-0.5 <?= str_starts_with($yol, '/blog') ? 'text-brand-600' : '' ?>"><?= ikon('article', 'text-[22px]') ?>Blog</a></li>
    <li><a href="/giris" class="flex h-full flex-col items-center justify-center gap-0.5 <?= $yol === '/giris' ? 'text-brand-600' : '' ?>"><?= ikon('sign-in', 'text-[22px]') ?>Giriş</a></li>
    <?php } ?>
  </ul>
</nav>

<!-- Mobil çekmece -->
<div id="drawer" class="fixed inset-0 z-50 lg:hidden" hidden>
  <div class="absolute inset-0 bg-slate-950/50 backdrop-blur-sm" data-drawer-close></div>
  <div class="absolute inset-y-0 left-0 flex w-[88%] max-w-sm -translate-x-full flex-col bg-surface shadow-pop transition-transform duration-200 data-[open=true]:translate-x-0" role="dialog" aria-modal="true" aria-label="Menü" data-drawer-panel>
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-line px-4">
      <a href="/" class="flex items-center gap-2"><img src="<?= h(varlik('assets/img/logo-mark.svg')) ?>" alt="" width="36" height="36" class="h-9 w-9"><span class="text-lg font-extrabold"><?= h($siteAd) ?></span></a>
      <button type="button" class="icon-btn" data-drawer-close aria-label="Menüyü kapat"><?= ikon('x', 'text-2xl') ?></button>
    </div>
    <div class="flex-1 overflow-y-auto px-3 py-4">
      <?php if ($u) { ?>
      <a href="<?= h(uye_url($u)) ?>" class="mb-4 flex items-center gap-3 rounded-xl bg-surface-2 p-3"><img class="h-11 w-11 rounded-full object-cover" alt="" width="44" height="44" src="<?= h(avatar_url($u)) ?>"><span class="min-w-0 flex-1"><span class="block truncate text-sm font-bold"><?= h(gorunen_ad($u)) ?></span><span class="block text-xs text-muted"><?= h(rol_adi($u['rol'])) ?> · <?= sayi_kisa($u['itibar']) ?> itibar</span></span></a>
      <?php } else { ?>
      <div class="mb-4 grid <?= $kayitAcik ? 'grid-cols-2' : 'grid-cols-1' ?> gap-2"><a href="/giris" class="btn <?= $kayitAcik ? 'btn-outline' : 'btn-primary' ?>">Giriş yap</a><?php if ($kayitAcik) { ?><a href="/kayit" class="btn btn-primary">Kayıt ol</a><?php } ?></div>
      <?php } ?>
      <nav aria-label="Mobil menü">
        <ul class="space-y-0.5">
          <li><a href="/" class="menu-item font-medium"<?= $aktif('/') ?>><?= ikon('house', 'text-lg text-muted') ?>Anasayfa</a></li>
          <li><button type="button" class="menu-item justify-between font-medium" aria-expanded="false" aria-controls="m-forumlar" data-accordion-toggle><span class="flex items-center gap-3"><?= ikon('squares-four', 'text-lg text-muted') ?>Forumlar</span><?= ikon('caret-down', 'text-base transition-transform') ?></button>
            <ul id="m-forumlar" class="ml-3 space-y-0.5 border-l border-line pl-3" hidden>
              <li><a href="/forumlar" class="menu-item">Tüm forumlar</a></li>
              <?php foreach ($agac as $b) { foreach ($b['forumlar'] as $f) { ?><li><a href="<?= h(kategori_url($f)) ?>" class="menu-item"><?= h($f['ad']) ?></a></li><?php } } ?>
            </ul>
          </li>
          <li><a href="/konular" class="menu-item font-medium"<?= $aktif('/konular') ?>><?= ikon('chats-circle', 'text-lg text-muted') ?>Son konular</a></li>
          <li><a href="/konular?sirala=yanitsiz" class="menu-item font-medium"><?= ikon('question', 'text-lg text-muted') ?>Yanıt bekleyenler</a></li>
          <li><a href="/blog" class="menu-item font-medium"<?= $aktif('/blog') ?>><?= ikon('article', 'text-lg text-muted') ?>Blog</a></li>
          <li><a href="/uyeler" class="menu-item font-medium"<?= $aktif('/uyeler') ?>><?= ikon('users', 'text-lg text-muted') ?>Üyeler</a></li>
          <?php if (etiket_acik()) { ?><li><a href="/etiketler" class="menu-item font-medium"<?= $aktif('/etiketler') ?>><?= ikon('hash', 'text-lg text-muted') ?>Etiketler</a></li><?php } ?>
        </ul>
      </nav>
      <?php if ($u) { ?>
      <div class="mt-4 border-t border-line pt-4"><ul class="space-y-0.5">
        <li><a href="/hesap" class="menu-item"><?= ikon('gear-six', 'text-lg text-muted') ?>Hesap ayarları</a></li>
        <li><a href="/hesap/sifre" class="menu-item"><?= ikon('lock-key', 'text-lg text-muted') ?>Şifre değiştir</a></li>
        <li><a href="/hesap/uygulama-parolalari" class="menu-item"><?= ikon('key', 'text-lg text-muted') ?>Uygulama parolaları</a></li>
        <?php if (yetki_var($u, 'panel')) { ?><li><a href="/yonetim" class="menu-item"><?= ikon('shield-check', 'text-lg text-muted') ?>Yönetim paneli</a></li><?php } ?>
      </ul></div>
      <?php } ?>
    </div>
    <div class="shrink-0 space-y-3 border-t border-line p-4">
      <button type="button" class="btn btn-outline w-full" data-theme-toggle aria-label="Temayı değiştir"><?= ikon('moon', 'text-base dark:hidden') ?><?= ikon('sun', 'hidden text-base dark:block') ?><span class="dark:hidden">Koyu tema</span><span class="hidden dark:inline">Açık tema</span></button>
      <?php if ($u) { ?><form method="post" action="/cikis"><?= csrf_alani() ?><button type="submit" class="btn btn-ghost w-full text-rose-700 dark:text-rose-400"><?= ikon('sign-out', 'text-base') ?>Çıkış yap</button></form><?php } ?>
    </div>
  </div>
</div>

<!-- Arama penceresi -->
<div id="search-modal" class="fixed inset-0 z-[60]" hidden>
  <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" data-search-close></div>
  <div class="relative mx-auto mt-[8vh] w-[calc(100%-2rem)] max-w-2xl overflow-hidden rounded-2xl border border-line bg-surface shadow-pop animate-pop-in" role="dialog" aria-modal="true" aria-label="Arama">
    <form action="/ara" method="get" role="search" class="border-b border-line">
      <div class="flex items-center gap-3 px-4">
        <?= ikon('magnifying-glass', 'shrink-0 text-xl text-muted') ?>
        <label for="search-input" class="sr-only">Forumda ara</label>
        <input id="search-input" type="search" name="q" autocomplete="off" minlength="2" required placeholder="Konu, blog yazısı ya da üye arayın…" class="h-14 min-w-0 flex-1 bg-transparent text-base text-ink placeholder:text-muted focus:outline-none">
        <button type="button" class="rounded-md border border-line px-2 py-1 text-[11px] font-semibold text-muted hover:bg-surface-2" data-search-close>Esc</button>
      </div>
      <div class="flex gap-2 overflow-x-auto px-4 pb-3 text-xs" role="radiogroup" aria-label="Arama kapsamı">
        <?php foreach (['' => 'Her şey', 'tartisma' => 'Tartışmalar', 'makale' => 'Blog'] as $d => $ad) { ?><label class="cursor-pointer"><input type="radio" name="tur" value="<?= h($d) ?>" class="peer sr-only"<?= $d === '' ? ' checked' : '' ?>><span class="inline-flex rounded-full border border-line px-3 py-1.5 font-medium text-muted transition-colors peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600"><?= h($ad) ?></span></label><?php } ?>
      </div>
    </form>
    <div class="max-h-[50vh] overflow-y-auto p-3">
      <?php if ($aramaEtiketleri = populer_etiketler(10)) { ?>
      <div class="px-2 pb-2 pt-1"><p class="text-[11px] font-bold uppercase tracking-wider text-muted">Popüler etiketler</p>
        <div class="mt-2 flex flex-wrap gap-2 text-xs"><?php foreach ($aramaEtiketleri as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="rounded-full bg-surface-2 px-3 py-1 font-medium hover:bg-brand-50 hover:text-brand-600">#<?= h($e['ad']) ?></a><?php } ?></div>
      </div>
      <?php } ?>
    </div>
  </div>
</div>
</body>
</html>
