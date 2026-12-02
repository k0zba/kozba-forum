<?php
/** Erişim yok (403) */
bant('Erişim yok', [['Erişim yok', null]]);
?>
<div class="container-site relative z-10 -mt-8 max-w-2xl">
  <div class="rounded-2xl border border-line bg-surface p-8 text-center shadow-sm sm:p-12">
    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-amber-500/10 text-amber-600"><?= ikon('lock-key', 'text-3xl') ?></span>
    <h2 class="mt-4 text-xl font-bold">Bu işlem için yetkiniz yok</h2>
    <p class="mt-2 text-muted"><?= h($mesaj) ?></p>
    <a href="/" class="link-arrow mt-6 text-sm">Anasayfaya dönün <?= ikon('arrow-right') ?></a>
  </div>
</div>
