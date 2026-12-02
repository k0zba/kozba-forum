<?php
/** Etiket dizini */
bant('Etiketler', [['Etiketler', null]], 'Konuları ve blog yazılarını etiketlere göre keşfedin.');
?>
<div class="container-site relative z-10 -mt-8">
  <div class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
    <?php if ($liste) { ?>
    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"><?php foreach ($liste as $e) { ?><li><a href="/etiket/<?= h($e['slug']) ?>" class="flex items-center justify-between gap-3 rounded-xl border border-line px-4 py-3 transition-colors hover:border-brand-500 hover:bg-brand-50"><span class="font-semibold">#<?= h($e['ad']) ?></span><span class="rounded-full bg-surface-2 px-2 py-0.5 text-xs font-semibold text-muted"><?= sayi_kisa($e['kullanim']) ?></span></a></li><?php } ?></ul>
    <?php } else { parca('bos', ['ikon' => 'hash', 'baslik' => 'Henüz etiket yok']); } ?>
  </div>
</div>
