<?php
/** Geliştirme notları: tarihe göre gruplanmış sürüm notları (yönetim panelinden eklenir). Değişken: $notlar */
bant('Geliştirme notları', [['Geliştirme notları', null]], 'Forum yazılımına eklenen özellikler, düzeltmeler ve iyileştirmeler.');
$gunler = [];
foreach ($notlar as $n) {
    $gunler[$n['tarih']][] = $n;
}
?>
<div class="container-site relative z-10 -mt-8 max-w-3xl">
  <?php if (!$gunler) { ?>
  <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm"><?php parca('bos', ['ikon' => 'notebook', 'baslik' => 'Henüz geliştirme notu yok', 'metin' => 'Yeni özellikler ve düzeltmeler burada duyurulacak.']); ?></div>
  <?php } else { ?>
  <ol class="space-y-8">
    <?php foreach ($gunler as $tarih => $liste) { ?>
    <li>
      <h2 class="mb-3 inline-flex items-center gap-2 rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-bold uppercase tracking-wide text-muted shadow-sm"><?= ikon('calendar-blank', 'text-base') ?><time datetime="<?= h($tarih) ?>"><?= h(tarih_tr($tarih)) ?></time></h2>
      <div class="space-y-4">
        <?php foreach ($liste as $n) { ?>
        <article id="not-<?= (int) $n['id'] ?>" class="scroll-mt-24 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
          <h3 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('notebook') ?></span><?= h($n['baslik']) ?></h3>
          <div class="icerik mt-3"><?= $n['icerik_html'] ?></div>
        </article>
        <?php } ?>
      </div>
    </li>
    <?php } ?>
  </ol>
  <?php } ?>
</div>
