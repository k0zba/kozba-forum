<?php
/** Tek forum ya da bölüm: alt forumlar, tür filtresi (tümü / tartışma / makale), sıralama sekmeleri ve konu listesi. */
$yol = [['Forumlar', '/forumlar']];
if ($ust) {
    $yol[] = [$ust['ad'], kategori_url($ust)];
}
$yol[] = [$k['ad'], null];
$yeni = $k['ust_id'] !== null ? url('/yeni', ['forum' => $k['slug']]) : '/yeni';
bant($k['ad'], $yol, $k['aciklama'], aktif_kullanici() ? '<a href="' . h($yeni) . '" class="inline-flex h-11 items-center gap-2 rounded-xl bg-amber-300 px-5 text-sm font-bold text-slate-900 hover:bg-amber-200">' . ikon('plus') . 'Bu forumda yeni konu</a>' : '', '<span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15">' . ikon($k['ikon'], 'text-2xl') . '</span><span class="text-sm text-white/75">' . sayi_kisa($k['gonderi_sayisi']) . ' konu · ' . sayi_kisa($k['yanit_sayisi']) . ' yanıt</span>');
?>
<div class="container-site relative z-10 -mt-8 space-y-6">
  <?php if ($altlar) { ?>
  <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($altlar as $f) { ?><li class="group relative flex items-center gap-4 rounded-2xl border border-line bg-surface p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md"><span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl <?= renk_sinifi($f['renk'], 'ikon') ?>"><?= ikon($f['ikon'], 'text-2xl') ?></span><div class="min-w-0"><h2 class="font-bold"><a href="<?= h(kategori_url($f)) ?>" class="after:absolute after:inset-0 group-hover:text-brand-600"><?= h($f['ad']) ?></a></h2><p class="text-xs text-muted"><?= sayi_kisa($f['gonderi_sayisi']) ?> konu · <?= sayi_kisa($f['yanit_sayisi']) ?> yanıt</p></div></li><?php } ?>
  </ul>
  <?php } ?>
  <section aria-label="Konular">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <form method="post" action="<?= h(url('/liste')) ?>" class="flex gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar" role="group" aria-label="Tür">
        <?= csrf_alani() ?><input type="hidden" name="yol" value="<?= h(kategori_url($k)) ?>">
        <?php foreach (['' => 'Tümü', 'tartisma' => 'Tartışmalar', 'makale' => 'Blog'] as $d => $ad) { ?><button type="submit" name="tur" value="<?= h($d) ?>" class="tab-btn inline-flex items-center" aria-pressed="<?= $tur === $d ? 'true' : 'false' ?>"><?= h($ad) ?></button><?php } ?>
      </form>
      <?php parca('akis-sekmeleri', ['sekme' => $sekme, 'taban' => kategori_url($k)]); ?>
    </div>
    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
      <?php if ($konular) { ?>
      <ul class="divide-y divide-line"><?php foreach ($konular as $g) { parca('konu-satiri', ['g' => $g, 'baslik_etiketi' => 'h2']); } ?></ul>
      <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 20]); ?>
      <?php } else { parca('bos', ['ikon' => 'chat-circle-dots', 'baslik' => 'Bu forumda henüz konu yok', 'metin' => 'İlk tartışmayı başlatıp topluluğu harekete geçirin.', 'eylem' => aktif_kullanici() ? '<a href="' . h($yeni) . '" class="btn btn-primary">' . ikon('plus') . 'Yeni konu aç</a>' : '']); } ?>
    </div>
  </section>
</div>
