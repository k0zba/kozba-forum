<?php
/** Sayfa bulunamadı */
bant('Sayfa bulunamadı', [['404', null]]);
?>
<div class="container-site relative z-10 -mt-8 max-w-2xl">
  <div class="rounded-2xl border border-line bg-surface p-8 text-center shadow-sm sm:p-12">
    <p class="text-7xl font-extrabold tracking-tight text-brand-600" aria-hidden="true">404</p>
    <h2 class="mt-4 text-xl font-bold">Aradığınız sayfa burada değil</h2>
    <p class="mt-2 text-muted"><?= h(($mesaj ?? '') !== '' ? $mesaj : 'Bağlantı eskimiş ya da sayfa taşınmış olabilir.') ?></p>
    <form action="/ara" method="get" role="search" class="mx-auto mt-6 flex max-w-md gap-2"><label for="h-ara" class="sr-only">Ara</label><input id="h-ara" type="search" name="q" minlength="2" required placeholder="Forumda arayın…" class="h-11 min-w-0 flex-1 rounded-xl border border-line bg-surface-2 px-4 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm"><button type="submit" class="btn btn-primary !h-11"><?= ikon('magnifying-glass') ?><span class="sr-only">Ara</span></button></form>
    <a href="/" class="link-arrow mt-6 text-sm">Anasayfaya dönün <?= ikon('arrow-right') ?></a>
  </div>
</div>
