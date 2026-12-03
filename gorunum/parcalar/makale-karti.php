<?php
/** Makale kartı (Forumly blog kartı): kapak (yoksa şablonun soyut kapaklarından biri), forum, başlık, özet, yazar ve okuma süresi. Değişkenler: $g, $baslik_etiketi */
$etiket = $baslik_etiketi ?? 'h3';
$kapak = $g['kapak'] ?: '/assets/img/covers/c' . str_pad((string) (((int) $g['id'] % 12) + 1), 2, '0', STR_PAD_LEFT) . '.svg';
?>
<article class="group relative flex h-full flex-col overflow-hidden rounded-2xl border border-line bg-surface shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md">
  <div class="relative aspect-[16/10] overflow-hidden bg-surface-2"><img src="<?= h($kapak) ?>"<?= gorsel_duyarli($kapak, '(min-width: 1024px) 480px, (min-width: 640px) 50vw, calc(100vw - 32px)') ?> alt="<?= h($g['baslik']) ?>" width="640" height="400" loading="lazy" class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"><span class="absolute left-3 top-3 rounded-full bg-white/90 px-2.5 py-1 text-[11px] font-bold text-slate-900 shadow-sm ring-1 ring-black/5"><?= h($g['kategori_ad']) ?></span></div>
  <div class="flex flex-1 flex-col p-5">
    <<?= $etiket ?> class="text-lg font-bold leading-snug"><a href="<?= h($g['url']) ?>" class="after:absolute after:inset-0 group-hover:text-brand-600"><?= h($g['baslik']) ?></a></<?= $etiket ?>>
    <p class="mb-4 mt-2 line-clamp-3 text-sm text-muted"><?= h($g['ozet']) ?></p>
    <p class="mt-auto flex items-center gap-2 border-t border-line pt-4 text-xs text-muted"><img src="<?= h(avatar_url($g['yazar'])) ?>" alt="<?= h(avatar_alt($g['yazar'])) ?>" width="24" height="24" loading="lazy" class="h-6 w-6 rounded-full object-cover"><span class="font-semibold text-ink"><?= h(gorunen_ad($g['yazar'])) ?></span><span>·</span><span><?= (int) $g['okuma_dk'] ?> dk okuma</span><span class="ml-auto inline-flex items-center gap-1"><?= ikon('chat-circle', 'text-sm') ?><?= sayi_kisa($g['yanit_sayisi']) ?></span></p>
  </div>
</article>
