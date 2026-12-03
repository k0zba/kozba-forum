<?php
/** Arama sonuçları: gönderiler (tür filtresi) ve eşleşen üyeler */
$tur = in_array(girdi('tur'), ['tartisma', 'makale'], true) ? girdi('tur') : '';
ob_start(); ?>
<form action="/ara" method="get" role="search" class="flex w-full max-w-2xl gap-2">
  <label for="ara-q" class="sr-only">Ara</label>
  <input id="ara-q" type="search" name="q" value="<?= h($q) ?>" minlength="2" required placeholder="Konu, blog yazısı ya da üye arayın…" class="h-12 min-w-0 flex-1 rounded-xl border-0 bg-white px-4 text-base text-slate-900 placeholder:text-slate-500 focus:outline-none focus:ring-4 focus:ring-white/30 sm:text-sm">
  <?php if ($tur) { ?><input type="hidden" name="tur" value="<?= h($tur) ?>"><?php } ?>
  <button type="submit" class="inline-flex h-12 items-center gap-2 rounded-xl bg-amber-300 px-5 text-sm font-bold text-slate-900 hover:bg-amber-200"><?= ikon('magnifying-glass') ?><span class="hidden sm:inline">Ara</span></button>
</form>
<?php $form = ob_get_clean();
bant($q !== '' ? 'Arama: ' . $q : 'Arama', [['Arama', null]], $q !== '' ? number_format($toplam, 0, ',', '.') . ' sonuç bulundu.' : '', '');
$GLOBALS['SAYFA_BANT'] = str_replace('</h1>', '</h1><div class="mt-5">' . $form . '</div>', $GLOBALS['SAYFA_BANT']);
?>
<div class="container-site relative z-10 -mt-8 space-y-6">
  <?php if ($q !== '') { ?>
  <div class="flex gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:inline-flex" role="group" aria-label="Tür">
    <?php foreach (['' => 'Her şey', 'tartisma' => 'Tartışmalar', 'makale' => 'Blog'] as $d => $ad) { ?><a href="<?= h(url('/ara', ['q' => $q, 'tur' => $d ?: null])) ?>" class="tab-btn inline-flex items-center" <?= $tur === $d ? 'aria-current="page"' : '' ?>><?= h($ad) ?></a><?php } ?>
  </div>
  <?php if ($uyeler) { ?>
  <section aria-labelledby="ara-uyeler"><h2 id="ara-uyeler" class="mb-3 font-bold">Üyeler</h2><ul class="flex gap-3 overflow-x-auto pb-1 no-scrollbar"><?php foreach ($uyeler as $p) { ?><li class="shrink-0"><a href="<?= h(uye_url($p)) ?>" class="flex items-center gap-3 rounded-xl border border-line bg-surface px-4 py-3 hover:border-brand-500"><img src="<?= h(avatar_url($p)) ?>" alt="<?= h(avatar_alt($p)) ?>" width="36" height="36" class="h-9 w-9 rounded-full object-cover"><span><b class="block text-sm"><?= h(gorunen_ad($p)) ?></b><span class="text-xs text-muted">@<?= h($p['kadi']) ?></span></span></a></li><?php } ?></ul></section>
  <?php } ?>
  <section aria-label="Sonuçlar" class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
    <?php if ($sonuc) { ?><ul class="divide-y divide-line"><?php foreach ($sonuc as $g) { parca('konu-satiri', ['g' => $g, 'baslik_etiketi' => 'h2']); } ?></ul><?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 20]); ?>
    <?php } else { parca('bos', ['ikon' => 'magnifying-glass', 'baslik' => 'Sonuç bulunamadı', 'metin' => 'Farklı kelimeler deneyin ya da sorunuzu yeni bir konu olarak sorun.', 'eylem' => '<a href="' . h(url('/yeni', ['baslik' => $q])) . '" class="btn btn-primary">' . ikon('plus') . 'Bu konuyu sor</a>']); } ?>
  </section>
  <?php } else { ?>
  <div class="rounded-2xl border border-line bg-surface"><?php parca('bos', ['ikon' => 'magnifying-glass', 'baslik' => 'Ne aramak istersiniz?', 'metin' => 'En az iki karakter yazın.']); ?></div>
  <?php } ?>
</div>
