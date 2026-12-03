<?php
/** Forumlar dizini: bölümler ve forumları (konu / yanıt sayıları, son gönderi). */
$sonlar = forum_son_mesajlar($agac);
bant('Forumlar', [['Forumlar', null]], 'Sorularınızı ve tartışmalarınızı doğru forumda açın; blog yazıları de aynı başlıklar altında yayınlanır.', (aktif_kullanici() ? '<a href="/yeni" class="inline-flex h-11 items-center gap-2 rounded-xl bg-amber-300 px-5 text-sm font-bold text-slate-900 hover:bg-amber-200">' . ikon('plus') . 'Yeni konu</a>' : ''));
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
  <div class="min-w-0 space-y-6">
    <?php foreach ($agac as $b) { if (!$b['forumlar']) { continue; } ?>
    <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="bolum-<?= (int) $b['bolum']['id'] ?>">
      <header class="flex items-center gap-3 border-b border-line bg-surface-2/60 px-4 py-4 sm:px-5">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl <?= renk_sinifi($b['bolum']['renk'], 'ikon') ?>"><?= ikon($b['bolum']['ikon'], 'text-xl') ?></span>
        <div class="min-w-0"><h2 id="bolum-<?= (int) $b['bolum']['id'] ?>" class="font-bold leading-tight"><a href="<?= h(kategori_url($b['bolum'])) ?>" class="hover:text-brand-600"><?= h($b['bolum']['ad']) ?></a></h2><p class="truncate text-xs text-muted"><?= h($b['bolum']['aciklama']) ?></p></div>
      </header>
      <ul class="divide-y divide-line">
        <?php foreach ($b['forumlar'] as $f) { $s = $sonlar[(int) $f['id']] ?? null; ?>
        <li class="group relative flex items-center gap-4 px-4 py-4 transition-colors hover:bg-surface-2/50 sm:px-5">
          <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl <?= renk_sinifi($f['renk'], 'ikon') ?>"><?= ikon($f['ikon'], 'text-2xl') ?></span>
          <div class="min-w-0 flex-1">
            <h3 class="font-bold"><a href="<?= h(kategori_url($f)) ?>" class="after:absolute after:inset-0 hover:text-brand-600"><?= h($f['ad']) ?></a><?php if ($f['yalniz_ekip']) { ?> <span class="ml-1 align-middle text-[11px] font-semibold text-muted"><?= ikon('lock-simple') ?> Ekip</span><?php } ?></h3>
            <p class="mt-0.5 text-sm text-muted"><?= h($f['aciklama']) ?></p>
            <p class="mt-1.5 text-xs text-muted md:hidden"><b class="text-ink"><?= sayi_kisa($f['gonderi_sayisi']) ?></b> konu · <b class="text-ink"><?= sayi_kisa($f['yanit_sayisi']) ?></b> yanıt</p>
          </div>
          <dl class="hidden w-28 shrink-0 grid-cols-2 gap-2 text-center text-xs text-muted md:grid"><div><dt>Konu</dt><dd class="text-base font-bold text-ink"><?= sayi_kisa($f['gonderi_sayisi']) ?></dd></div><div><dt>Yanıt</dt><dd class="text-base font-bold text-ink"><?= sayi_kisa($f['yanit_sayisi']) ?></dd></div></dl>
          <div class="relative z-10 hidden w-60 shrink-0 xl:block">
            <?php if ($s) { ?><a href="<?= h(gonderi_url($s)) ?>" class="flex items-center gap-2.5 rounded-lg p-1 hover:bg-surface-2"><img src="<?= h(avatar_url($s)) ?>" alt="<?= h(avatar_alt($s)) ?>" width="32" height="32" loading="lazy" class="h-8 w-8 shrink-0 rounded-full object-cover"><span class="min-w-0"><span class="block truncate text-sm font-semibold"><?= h($s['baslik']) ?></span><span class="block text-xs text-muted"><?= h(gorunen_ad($s)) ?> · <?= h(zaman_once($s['son_etkinlik'])) ?></span></span></a><?php } else { ?><span class="text-xs text-muted">Henüz konu yok</span><?php } ?>
          </div>
        </li>
        <?php } ?>
      </ul>
    </section>
    <?php } ?>
  </div>
  <aside class="space-y-6" aria-label="Kenar çubuğu">
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('users-three') ?></span>Topluluk</h2>
      <dl class="mt-4 grid grid-cols-2 gap-3 text-center"><?php foreach ([['Üye', $istatistik['uye'] ?? 0], ['Konu', $istatistik['gonderi'] ?? 0], ['Yanıt', $istatistik['yanit'] ?? 0], ['Çözülen', $istatistik['cozulen'] ?? 0]] as [$ad, $d]) { ?><div class="rounded-xl bg-surface-2 py-3"><dt class="text-xs text-muted"><?= h($ad) ?></dt><dd class="text-lg font-extrabold"><?= sayi_kisa($d) ?></dd></div><?php } ?></dl>
    </section>
    <?php if ($etiketler) { ?><section class="rounded-2xl border border-line bg-surface p-5 shadow-sm"><h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('hash') ?></span>Popüler etiketler</h2><p class="mt-4 flex flex-wrap gap-2"><?php foreach ($etiketler as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="etiket-cip">#<?= h($e['ad']) ?></a><?php } ?></p></section><?php } ?>
  </aside>
</div>
