<?php
/** Tek etiket: etiketli gönderiler */
bant('#' . $e['ad'], [['Etiketler', '/etiketler'], ['#' . $e['ad'], null]], sayi_kisa($e['kullanim']) . ' gönderi bu etiketi kullanıyor.');
?>
<div class="container-site relative z-10 -mt-8">
  <div class="mb-4 flex justify-end"><?php parca('akis-sekmeleri', ['sekme' => $sekme, 'taban' => '/etiket/' . $e['slug']]); ?></div>
  <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
    <?php if ($konular) { ?><ul class="divide-y divide-line"><?php foreach ($konular as $g) { parca('konu-satiri', ['g' => $g, 'baslik_etiketi' => 'h2']); } ?></ul><?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 20]); ?>
    <?php } else { parca('bos', ['ikon' => 'hash', 'baslik' => 'Bu sıralamada gönderi yok']); } ?>
  </div>
</div>
