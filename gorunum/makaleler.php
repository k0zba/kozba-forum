<?php
/** Makaleler (blog): öne çıkan makale, kart ızgarası, forum filtresi ve popüler makaleler. */
bant($k ? $k['ad'] . ' blog yazıları' : 'Blog', $k ? [['Blog', '/blog'], [$k['ad'], null]] : [['Blog', null]], 'Rehberler, incelemeler ve topluluktan uzun yazılar.', yetkili(aktif_kullanici(), 'makale_yaz') ? '<a href="/yeni?tur=makale" class="inline-flex h-11 items-center gap-2 rounded-xl bg-amber-300 px-5 text-sm font-bold text-slate-900 hover:bg-amber-200">' . ikon('pencil-simple-line') . 'Makale yaz</a>' : '');
?>
<div class="container-site relative z-10 -mt-8 space-y-10">
  <?php if ($one) { $kapak = $one['kapak'] ?: '/assets/img/covers/c03.svg'; ?>
  <article class="group relative grid grid-cols-1 overflow-hidden rounded-3xl border border-line bg-surface shadow-sm lg:grid-cols-12">
    <div class="aspect-[16/10] overflow-hidden bg-surface-2 lg:col-span-7"><img src="<?= h($kapak) ?>"<?= gorsel_duyarli($kapak, '(min-width: 1440px) 785px, (min-width: 1024px) 55vw, calc(100vw - 32px)') ?> alt="<?= h($one['baslik']) ?>" width="1200" height="750" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.03]"></div>
    <div class="flex flex-col p-6 sm:p-8 lg:col-span-5 lg:p-10">
      <span class="inline-flex w-fit items-center gap-1.5 rounded-full bg-amber-300 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-slate-900"><?= ikon('star', 'text-sm') ?>Öne çıkan</span>
      <h2 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl"><a href="<?= h($one['url']) ?>" class="after:absolute after:inset-0 group-hover:text-brand-600"><?= h($one['baslik']) ?></a></h2>
      <?php if ($one['ozet']) { ?><p class="mt-3 line-clamp-3 text-muted"><?= h($one['ozet']) ?></p><?php } ?>
      <p class="mt-auto flex items-center gap-3 pt-6 text-sm text-muted"><img src="<?= h(avatar_url($one['yazar'])) ?>" alt="<?= h(avatar_alt($one['yazar'])) ?>" width="36" height="36" class="h-9 w-9 rounded-full object-cover"><span><b class="block text-ink"><?= h(gorunen_ad($one['yazar'])) ?></b><?= (int) $one['okuma_dk'] ?> dk okuma</span></p>
    </div>
  </article>
  <?php } ?>
  <div class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
    <section class="min-w-0" aria-label="Makaleler">
      <?php if ($liste) { ?>
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2"><?php foreach ($liste as $g) { parca('makale-karti', ['g' => $g, 'baslik_etiketi' => 'h2']); } ?></div>
      <?php if ($toplam > 12) { ?><div class="mt-6 overflow-hidden rounded-2xl border border-line bg-surface"><?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 12]); ?></div><?php } ?>
      <?php } else { ?><div class="rounded-2xl border border-line bg-surface"><?php parca('bos', ['ikon' => 'article', 'baslik' => 'Henüz blog yazısı yok', 'metin' => 'Yazar rolündeki üyeler blog yazısı yayınlayabilir.']); ?></div><?php } ?>
    </section>
    <aside class="space-y-6" aria-label="Kenar çubuğu">
      <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm"><h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('folders') ?></span>Forumlara göre</h2><ul class="mt-3 space-y-0.5"><?php foreach (kategori_agaci() as $b) { foreach ($b['forumlar'] as $f) { ?><li><a href="<?= h(blog_kategori_url($f)) ?>" class="menu-item <?= $k && (int) $k['id'] === (int) $f['id'] ? 'bg-brand-50 font-semibold text-brand-600' : '' ?>"><?= ikon($f['ikon'], 'text-base text-muted') ?><?= h($f['ad']) ?></a></li><?php } } ?></ul></section>
      <?php if ($populer) { ?><section class="rounded-2xl border border-line bg-surface p-5 shadow-sm"><h2 class="kutu-baslik"><span class="kutu-ikon bg-rose-500/10 text-rose-600 dark:text-rose-400"><?= ikon('fire') ?></span>En çok okunanlar</h2><ol class="mt-4 space-y-4"><?php foreach ($populer as $i => $g) { ?><li class="flex gap-3"><span class="w-5 shrink-0 text-lg font-extrabold leading-tight text-brand-600"><?= $i + 1 ?></span><a href="<?= h($g['url']) ?>" class="text-sm font-semibold leading-snug hover:text-brand-600"><?= h($g['baslik']) ?></a></li><?php } ?></ol></section><?php } ?>
    </aside>
  </div>
</div>
