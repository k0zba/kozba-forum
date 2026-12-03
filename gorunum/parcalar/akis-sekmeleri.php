<?php
/** Akış sıralama sekmeleri: adreste ?sirala= oluşmasın diye POST /liste formu. Değişkenler: $sekme, $taban (yol) */
$sekmeler = ['etkinlik' => 'Son', 'populer' => 'Popüler', 'yanitsiz' => 'Yanıtsız', 'cozulmus' => 'Çözülen'];
?>
<form method="post" action="<?= h(url('/liste')) ?>" class="flex w-full gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:w-auto" role="group" aria-label="Sıralama">
  <?= csrf_alani() ?><input type="hidden" name="yol" value="<?= h($taban) ?>">
  <?php foreach ($sekmeler as $d => $ad) { ?><button type="submit" name="sirala" value="<?= h($d) ?>" class="tab-btn inline-flex items-center" aria-pressed="<?= $sekme === $d ? 'true' : 'false' ?>"><?= h($ad) ?></button><?php } ?>
</form>
