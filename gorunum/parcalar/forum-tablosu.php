<?php
/**
 * Klasik forum listesi: sütun başlıkları, açılır/kapanır bölüm şeritleri, forum satırları
 * (ikon, ad, açıklama | konu / mesaj sayıları | son mesaj). Dar ekranda sütunlar alt alta dizilir.
 * Değişkenler: $agac (kategori_agaci()), $sonlar (forum_son_mesajlar(): forum id => satır)
 */
$satirIzgara = 'grid grid-cols-1 gap-x-5 gap-y-3 md:grid-cols-[minmax(0,1fr)_136px] xl:grid-cols-[minmax(0,1fr)_136px_264px]';
?>
<div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
  <div class="hidden border-b border-line bg-surface-2 px-4 py-3 text-xs font-bold uppercase tracking-wider text-muted md:block sm:px-5" aria-hidden="true">
    <div class="<?= $satirIzgara ?>">
      <span class="pl-16">Forum</span>
      <span class="text-center">Konu / Mesaj</span>
      <span class="hidden xl:block">Son mesaj</span>
    </div>
  </div>
  <?php foreach ($agac as $b) { if (!$b['forumlar']) { continue; } $bid = (int) $b['bolum']['id']; ?>
  <details class="group/bolum border-b border-line last:border-b-0" open>
    <summary class="flex cursor-pointer list-none items-center gap-3 bg-brand-50/70 px-4 py-2.5 transition-colors hover:bg-brand-50 dark:bg-brand-500/10 dark:hover:bg-brand-500/15 sm:px-5 [&::-webkit-details-marker]:hidden">
      <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-brand-700 transition-transform group-open/bolum:rotate-0 -rotate-90 dark:text-brand-300"><?= ikon('caret-down', 'text-base') ?></span>
      <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg <?= renk_sinifi($b['bolum']['renk'], 'ikon') ?>"><?= ikon($b['bolum']['ikon'], 'text-base') ?></span>
      <h3 id="bolum-<?= $bid ?>" class="min-w-0 shrink truncate text-[15px] font-bold text-brand-700 dark:text-brand-300"><?= h($b['bolum']['ad']) ?></h3>
      <span class="hidden min-w-0 flex-1 truncate text-xs text-muted sm:block"><?= h($b['bolum']['aciklama']) ?></span>
      <span class="flex-1 sm:hidden"></span>
      <a href="<?= h(kategori_url($b['bolum'])) ?>" class="hidden shrink-0 rounded-lg px-2 py-1 text-xs font-semibold text-muted hover:bg-surface hover:text-brand-600 sm:inline-flex">Bölüme git</a>
    </summary>
    <ul class="divide-y divide-line" aria-labelledby="bolum-<?= $bid ?>">
      <?php foreach ($b['forumlar'] as $f) {
          $s = $sonlar[(int) $f['id']] ?? null;
          $mesaj = (int) $f['gonderi_sayisi'] + (int) $f['yanit_sayisi']; ?>
      <li class="group relative px-4 py-4 transition-colors hover:bg-surface-2/50 sm:px-5">
        <div class="<?= $satirIzgara ?> items-center">
          <div class="flex min-w-0 items-start gap-4">
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl transition-transform group-hover:scale-105 <?= renk_sinifi($f['renk'], 'ikon') ?>"><?= ikon($f['ikon'], 'text-2xl') ?></span>
            <div class="min-w-0">
              <h4 class="font-bold leading-snug"><a href="<?= h(kategori_url($f)) ?>" class="after:absolute after:inset-0 hover:text-brand-600"><?= h($f['ad']) ?></a><?php if ($f['yalniz_ekip']) { ?> <span class="ml-1 inline-flex items-center gap-0.5 align-middle text-[11px] font-semibold text-muted"><?= ikon('lock-simple') ?>Ekip</span><?php } ?></h4>
              <p class="mt-0.5 line-clamp-2 text-sm text-muted"><?= h($f['aciklama']) ?></p>
              <p class="mt-1.5 text-xs text-muted md:hidden"><b class="text-ink"><?= sayi_kisa($f['gonderi_sayisi']) ?></b> konu · <b class="text-ink"><?= sayi_kisa($mesaj) ?></b> mesaj</p>
            </div>
          </div>
          <dl class="hidden grid-cols-2 text-center md:grid xl:border-l xl:border-line">
            <div><dt class="text-[11px] font-semibold text-muted">Konu</dt><dd class="text-lg font-extrabold leading-tight"><?= sayi_kisa($f['gonderi_sayisi']) ?></dd></div>
            <div><dt class="text-[11px] font-semibold text-muted">Mesaj</dt><dd class="text-lg font-extrabold leading-tight"><?= sayi_kisa($mesaj) ?></dd></div>
          </dl>
          <div class="relative z-10 min-w-0 pl-16 md:col-start-1 xl:col-start-auto xl:border-l xl:border-line xl:pl-4">
            <?php if ($s) { ?>
            <a href="<?= h(gonderi_url($s)) ?>" class="flex items-center gap-3 rounded-xl p-1 -m-1 hover:bg-surface-2">
              <img src="<?= h(avatar_url(['id' => $s['kullanici_id'], 'avatar' => $s['avatar']])) ?>" alt="<?= h(avatar_alt($s)) ?>" width="40" height="40" loading="lazy" class="h-10 w-10 shrink-0 rounded-xl object-cover">
              <span class="min-w-0">
                <span class="block truncate text-sm font-semibold"><?= h($s['baslik']) ?></span>
                <span class="block truncate text-xs text-muted"><time datetime="<?= h(iso_tarih($s['son_etkinlik'])) ?>"><?= h(zaman_once($s['son_etkinlik'])) ?></time> · <?= h(gorunen_ad($s)) ?></span>
              </span>
            </a>
            <?php } else { ?><span class="text-xs text-muted">Henüz mesaj yok</span><?php } ?>
          </div>
        </div>
      </li>
      <?php } ?>
    </ul>
  </details>
  <?php } ?>
</div>
