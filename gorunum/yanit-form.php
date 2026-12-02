<?php
/** Yanıt düzenleme. Değişkenler: $y, $g, $icerik, $hata */
bant('Yanıtı düzenle', [[$g['baslik'], gonderi_url($g)], ['Yanıtı düzenle', null]]);
?>
<div class="container-site relative z-10 -mt-8 max-w-3xl">
  <form method="post" class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7">
    <?= csrf_alani() ?>
    <?php parca('editor', ['ad' => 'icerik', 'id' => 'icerik', 'deger' => $icerik, 'etiket' => 'Yanıt', 'satir' => 10, 'hata' => $hata, 'zorunlu' => true]); ?>
    <div class="flex justify-end gap-3"><a href="<?= h(gonderi_url($g)) ?>#yanit-<?= (int) $y['id'] ?>" class="btn btn-outline">Vazgeç</a><button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Kaydet</button></div>
  </form>
</div>
