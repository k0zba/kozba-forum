<?php
/** Topluluk kuralları: yönetim panelinde metin girildiyse o (Markdown), yoksa varsayılan kurallar */
bant('Topluluk kuralları', [['Kurallar', null]], 'Herkesin rahatça soru sorabildiği, bilgi paylaşabildiği bir ortam için.');
$ozel = trim((string) ayar('kurallar.metin', ''));
?>
<div class="container-site relative z-10 -mt-8 max-w-3xl">
  <?php if ($ozel !== '') { ?>
  <div class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-8"><div class="icerik"><?= markdown($ozel) ?></div></div>
  <?php } else { ?>
  <ol class="space-y-4">
    <?php foreach (VARSAYILAN_KURALLAR as $i => [$ik, $b, $m]) { ?><li class="flex gap-4 rounded-2xl border border-line bg-surface p-5 shadow-sm"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-600"><?= ikon($ik, 'text-2xl') ?></span><div><h2 class="font-bold"><?= $i + 1 ?>. <?= h($b) ?></h2><p class="mt-1 text-sm text-muted"><?= h($m) ?></p></div></li><?php } ?>
  </ol>
  <?php } ?>
</div>
