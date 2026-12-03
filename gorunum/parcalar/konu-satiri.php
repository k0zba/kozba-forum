<?php
/**
 * Akış satırı (Forumly topic-row): avatar, rozetler (sabit / makale / çözüldü / kilitli / popüler), başlık, forum, yazar, zaman,
 * etiketler; sağda katılımcılar, yanıt ve görüntülenme. Değişkenler: $g (gonderiler() kaydı), $baslik_etiketi (h2|h3)
 */
$etiket = $baslik_etiketi ?? 'h3';
$populer = $g['yanit_sayisi'] >= 15 || $g['goruntulenme'] >= 2000;
?>
<li class="topic-row group relative flex items-start gap-3 px-4 py-4 transition-colors before:absolute before:inset-y-3 before:left-0 before:w-[3px] before:rounded-r-full before:bg-brand-600 before:opacity-0 before:transition-opacity hover:bg-brand-50/40 hover:before:opacity-100 sm:gap-4 sm:px-5">
  <a href="<?= h(uye_url($g['yazar'])) ?>" class="relative z-10 shrink-0" tabindex="-1" aria-hidden="true"><img src="<?= h(avatar_url($g['yazar'])) ?>" alt="<?= h(avatar_alt($g['yazar'])) ?>" width="44" height="44" loading="lazy" class="h-10 w-10 rounded-full object-cover shadow-sm ring-2 ring-surface sm:h-11 sm:w-11"></a>
  <div class="min-w-0 flex-1">
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
      <?php if ($g['sabit']) { ?><span class="inline-flex items-center gap-1 rounded-md bg-brand-50 px-1.5 py-0.5 text-[11px] font-bold text-brand-600"><?= ikon('push-pin', 'text-xs') ?>Sabit</span><?php } ?>
      <?php if ($g['tur'] === 'makale') { ?><span class="inline-flex items-center gap-1 rounded-md bg-violet-500/10 px-1.5 py-0.5 text-[11px] font-bold text-violet-700 dark:text-violet-400"><?= ikon('article', 'text-xs') ?>Blog yazısı</span><?php } ?>
      <?php if ($g['cozum_yanit_id']) { ?><span class="inline-flex items-center gap-1 rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('check-circle', 'text-xs') ?>Çözüldü</span><?php } ?>
      <?php if ($g['kilitli']) { ?><span class="inline-flex items-center gap-1 rounded-md bg-slate-500/10 px-1.5 py-0.5 text-[11px] font-bold text-slate-600 dark:text-slate-300"><?= ikon('lock-simple', 'text-xs') ?>Kapalı</span><?php } ?>
      <?php if ($populer && !$g['sabit']) { ?><span class="inline-flex items-center gap-1 rounded-md bg-orange-500/10 px-1.5 py-0.5 text-[11px] font-bold text-orange-700 dark:text-orange-400"><?= ikon('fire', 'text-xs') ?>Popüler</span><?php } ?>
      <?php if ($g['durum'] === 'taslak') { ?><span class="inline-flex items-center gap-1 rounded-md bg-amber-500/10 px-1.5 py-0.5 text-[11px] font-bold text-amber-700 dark:text-amber-400">Taslak</span><?php } ?>
      <<?= $etiket ?> class="min-w-0 text-[15px] font-bold leading-snug"><a href="<?= h($g['url']) ?>" class="after:absolute after:inset-0 hover:text-brand-600"><?= h($g['baslik']) ?></a></<?= $etiket ?>>
    </div>
    <p class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
      <a href="/forum/<?= h($g['kategori_slug']) ?>" class="relative z-10 rounded-md px-2 py-0.5 font-semibold <?= renk_sinifi($g['kategori_renk']) ?>"><?= h($g['kategori_ad']) ?></a>
      <span><a href="<?= h(uye_url($g['yazar'])) ?>" class="relative z-10 font-semibold text-ink hover:text-brand-600"><?= h(gorunen_ad($g['yazar'])) ?></a> · <time datetime="<?= h(iso_tarih($g['olusturma'])) ?>"><?= h(zaman_once($g['olusturma'])) ?></time></span>
      <?php foreach (array_slice($g['etiketler'], 0, 3) as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="relative z-10 hover:text-brand-600">#<?= h($e['ad']) ?></a><?php } ?>
      <span class="inline-flex items-center gap-1 sm:hidden"><?= ikon('chat-circle', 'text-sm') ?><?= sayi_kisa($g['yanit_sayisi']) ?></span>
      <?php if ($g['son_yanit']) { ?><span class="hidden lg:inline">son yanıt <a href="<?= h(uye_url($g['son_yanit'])) ?>" class="relative z-10 font-semibold text-ink hover:text-brand-600"><?= h(gorunen_ad($g['son_yanit'])) ?></a> · <?= h(zaman_once($g['son_yanit']['olusturma'])) ?></span><?php } ?>
    </p>
  </div>
  <div class="hidden shrink-0 self-center md:block md:w-24"><span class="flex -space-x-2"><?php foreach (array_slice($g['katilimcilar'], 0, 3) as $k) { ?><img src="<?= h(avatar_url($k)) ?>" alt="<?= h(avatar_alt($k)) ?>" width="28" height="28" loading="lazy" class="h-7 w-7 shrink-0 rounded-full object-cover ring-2 ring-surface" title="<?= h(gorunen_ad($k)) ?>"><?php } ?></span></div>
  <div class="hidden shrink-0 items-center gap-2 self-center text-[13px] text-muted sm:flex">
    <span class="inline-flex min-w-[3.75rem] items-center justify-center gap-1.5 rounded-full bg-surface-2 px-2.5 py-1 ring-1 ring-inset ring-line/60" title="Yanıt"><?= ikon('chat-circle', 'text-base') ?><b class="font-semibold text-ink"><?= sayi_kisa($g['yanit_sayisi']) ?></b><span class="sr-only">yanıt</span></span>
    <span class="hidden min-w-[4.5rem] items-center justify-center gap-1.5 rounded-full bg-surface-2 px-2.5 py-1 ring-1 ring-inset ring-line/60 lg:inline-flex" title="Görüntülenme"><?= ikon('eye', 'text-base') ?><b class="font-semibold text-ink"><?= sayi_kisa($g['goruntulenme']) ?></b><span class="sr-only">görüntülenme</span></span>
  </div>
</li>
