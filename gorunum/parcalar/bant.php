<?php
/** İç sayfa başlık bandı. Değişkenler: $baslik (H1), $yol ([[ad, adres], …]), $aciklama, $eylemler (HTML), $ust (H1 üstü küçük yazı) */
?>
<div class="container-site pb-14 pt-2 lg:pb-16 lg:pt-4">
  <?php if ($yol) { ?>
  <nav aria-label="Bulunduğunuz yer" class="mb-4 max-w-full">
    <ol class="yol">
      <li class="yol-parca"><a href="/" title="Anasayfa"><?= ikon('house', 'text-base') ?><span class="max-sm:sr-only">Anasayfa</span></a></li>
      <?php foreach ($yol as [$ad, $adres]) { if ($adres) { ?><li class="yol-parca"><a href="<?= h($adres) ?>" title="<?= h($ad) ?>"><span><?= h($ad) ?></span></a></li><?php } else { ?><li class="yol-son"><span aria-current="page"><?= h($ad) ?></span></li><?php } } ?>
    </ol>
  </nav>
  <?php } ?>
  <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
    <div class="min-w-0">
      <?php if ($ust !== '') { ?><div class="mb-2 flex flex-wrap items-center gap-2"><?= $ust ?></div><?php } ?>
      <h1 class="text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl lg:text-4xl"><?= h($baslik) ?></h1>
      <?php if ($aciklama !== '') { ?><p class="mt-2 max-w-2xl text-white/80"><?= h($aciklama) ?></p><?php } ?>
    </div>
    <?php if ($eylemler !== '') { ?><div class="flex shrink-0 flex-wrap gap-2"><?= $eylemler ?></div><?php } ?>
  </div>
</div>
