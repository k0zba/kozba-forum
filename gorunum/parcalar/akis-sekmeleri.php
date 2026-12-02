<?php
/** Akış sıralama sekmeleri (bağlantı). Değişkenler: $sekme, $taban (yol), $ek (korunacak sorgu parametreleri) */
$ek = $ek ?? [];
$sekmeler = ['etkinlik' => 'Son', 'populer' => 'Popüler', 'yanitsiz' => 'Yanıtsız', 'cozulmus' => 'Çözülen'];
?>
<div class="flex w-full gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:w-auto" role="group" aria-label="Sıralama">
  <?php foreach ($sekmeler as $d => $ad) { ?><a href="<?= h(url($taban, $ek + ['sirala' => $d === 'etkinlik' ? null : $d])) ?>" class="tab-btn inline-flex items-center" <?= $sekme === $d ? 'aria-current="page"' : '' ?>><?= h($ad) ?></a><?php } ?>
</div>
