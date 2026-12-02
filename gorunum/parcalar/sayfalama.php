<?php
/** Sayfalama. Değişkenler: $sayfa, $toplam (kayıt), $limit */
$toplamSayfa = (int) ceil($toplam / max(1, $limit));
if ($toplamSayfa <= 1) {
    return;
}
?>
<nav class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3 text-sm sm:px-5" aria-label="Sayfalar">
  <p class="text-muted">Sayfa <b class="text-ink"><?= $sayfa ?></b> / <?= $toplamSayfa ?></p>
  <ul class="flex items-center gap-1">
    <li><?php if ($sayfa > 1) { ?><a href="<?= h(sayfa_adresi($sayfa - 1)) ?>" rel="prev" class="icon-btn h-9 w-9" aria-label="Önceki sayfa"><?= ikon('caret-left') ?></a><?php } ?></li>
    <?php foreach (sayfa_listesi($sayfa, $toplamSayfa) as $n) { ?>
    <li><?php if ($n === '…') { ?><span class="px-1 text-muted">…</span><?php } else { ?><a href="<?= h(sayfa_adresi($n)) ?>" class="inline-flex h-9 min-w-9 items-center justify-center rounded-lg px-2 font-semibold <?= $n === $sayfa ? 'bg-brand-600 text-white dark:text-page' : 'text-ink hover:bg-surface-2' ?>"<?= $n === $sayfa ? ' aria-current="page"' : '' ?>><?= $n ?></a><?php } ?></li>
    <?php } ?>
    <li><?php if ($sayfa < $toplamSayfa) { ?><a href="<?= h(sayfa_adresi($sayfa + 1)) ?>" rel="next" class="icon-btn h-9 w-9" aria-label="Sonraki sayfa"><?= ikon('caret-right') ?></a><?php } ?></li>
  </ul>
</nav>
