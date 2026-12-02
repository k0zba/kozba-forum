<?php
/** Boş durum kutusu. Değişkenler: $ikon, $baslik, $metin, $eylem (HTML) */
?>
<div class="flex flex-col items-center px-6 py-14 text-center">
  <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><?= ikon($ikon ?? 'chats-circle', 'text-3xl') ?></span>
  <p class="mt-4 text-lg font-bold"><?= h($baslik ?? 'Henüz bir şey yok') ?></p>
  <?php if (!empty($metin)) { ?><p class="mt-1 max-w-md text-sm text-muted"><?= h($metin) ?></p><?php } ?>
  <?php if (!empty($eylem)) { ?><div class="mt-5"><?= $eylem ?></div><?php } ?>
</div>
