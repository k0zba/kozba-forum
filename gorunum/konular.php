<?php
/** Konu akışı: tüm forumlardaki gönderiler (son / popüler / yanıtsız / çözülen), kenarda gündem ve etiketler. */
bant($baslik, [['Konular', null]], 'Tüm forumlardaki tartışmalar ve blog yazıları.', (aktif_kullanici() ? '<a href="/yeni" class="inline-flex h-11 items-center gap-2 rounded-xl bg-amber-300 px-5 text-sm font-bold text-slate-900 hover:bg-amber-200">' . ikon('plus') . 'Yeni konu</a>' : ''));
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
  <section class="min-w-0" aria-label="Konular">
    <div class="mb-4 flex justify-end"><?php parca('akis-sekmeleri', ['sekme' => $sekme, 'taban' => '/konular']); ?></div>
    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
      <?php if ($konular) { ?>
      <ul class="divide-y divide-line"><?php foreach ($konular as $g) { parca('konu-satiri', ['g' => $g, 'baslik_etiketi' => 'h2']); } ?></ul>
      <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 20]); ?>
      <?php } else { parca('bos', ['ikon' => $sekme === 'yanitsiz' ? 'confetti' : 'chat-circle-dots', 'baslik' => $sekme === 'yanitsiz' ? 'Yanıt bekleyen konu kalmadı' : 'Henüz konu yok', 'metin' => $sekme === 'yanitsiz' ? 'Topluluk tüm sorulara yanıt vermiş görünüyor.' : '']); } ?>
    </div>
  </section>
  <aside class="space-y-6" aria-label="Kenar çubuğu">
    <?php if ($trend) { ?><section class="rounded-2xl border border-line bg-surface p-5 shadow-sm"><h2 class="kutu-baslik"><span class="kutu-ikon bg-rose-500/10 text-rose-600 dark:text-rose-400"><?= ikon('trend-up') ?></span>Haftanın gündemi</h2><ol class="mt-4 space-y-4"><?php foreach ($trend as $i => $g) { ?><li class="flex gap-3"><span class="w-5 shrink-0 text-lg font-extrabold leading-tight text-brand-600"><?= $i + 1 ?></span><div class="min-w-0"><a href="<?= h($g['url']) ?>" class="block text-sm font-semibold leading-snug hover:text-brand-600"><?= h($g['baslik']) ?></a><span class="text-xs text-muted"><?= sayi_kisa($g['yanit_sayisi']) ?> yanıt</span></div></li><?php } ?></ol></section><?php } ?>
    <?php if ($etiketler) { ?><section class="rounded-2xl border border-line bg-surface p-5 shadow-sm"><h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('hash') ?></span>Popüler etiketler</h2><p class="mt-4 flex flex-wrap gap-2"><?php foreach ($etiketler as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="etiket-cip">#<?= h($e['ad']) ?></a><?php } ?></p></section><?php } ?>
  </aside>
</div>
