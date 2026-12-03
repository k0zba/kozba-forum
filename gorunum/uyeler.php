<?php
/** Üye dizini: arama, sıralama ve kartlar */
bant('Üyeler', [['Üyeler', null]], number_format($toplam, 0, ',', '.') . ' aktif üye.');
?>
<div class="container-site relative z-10 -mt-8 space-y-5">
  <form method="post" action="<?= h(url('/liste')) ?>" class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:flex-row" role="search">
    <input type="hidden" name="yol" value="/uyeler">
    <label for="uye-q" class="sr-only">Üye ara</label>
    <input id="uye-q" type="search" name="q" value="<?= h($q) ?>" placeholder="Kullanıcı adı ya da isim…" class="h-11 min-w-0 flex-1 rounded-xl border border-line bg-surface-2 px-4 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm">
    <label for="uye-sirala" class="sr-only">Sıralama</label>
    <select id="uye-sirala" name="sirala" class="h-11 rounded-xl border border-line bg-surface-2 px-3 text-sm"><?php foreach (['itibar' => 'En yüksek itibar', 'aktif' => 'Son görülen', 'yeni' => 'En yeni', 'ad' => 'Ada göre'] as $d => $ad) { ?><option value="<?= $d ?>"<?= $sirala === $d ? ' selected' : '' ?>><?= h($ad) ?></option><?php } ?></select>
    <button type="submit" class="btn btn-primary !h-11"><?= ikon('magnifying-glass') ?>Ara</button>
  </form>
  <?php if ($uyeler) { ?>
  <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
    <?php foreach ($uyeler as $p) { ?>
    <li class="group relative flex flex-col items-center rounded-2xl border border-line bg-surface p-5 text-center shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
      <img src="<?= h(avatar_url($p)) ?>" alt="<?= h(avatar_alt($p)) ?>" width="72" height="72" loading="lazy" class="h-18 w-18 h-[72px] w-[72px] rounded-full object-cover">
      <h2 class="mt-3 font-bold"><a href="<?= h(uye_url($p)) ?>" class="after:absolute after:inset-0 group-hover:text-brand-600"><?= h(gorunen_ad($p)) ?></a></h2>
      <p class="text-xs text-muted">@<?= h($p['kadi']) ?></p>
      <?php if ($rolSinif = rol_rozet_sinifi($p['rol'])) { ?><span class="mt-2 rounded-md px-2 py-0.5 text-[11px] font-bold <?= $rolSinif ?>"><?= h(rol_adi($p['rol'])) ?></span><?php } ?>
      <dl class="mt-4 grid w-full grid-cols-3 gap-1 text-xs"><div class="rounded-lg bg-surface-2 py-1.5"><dt class="text-muted">Konu</dt><dd class="font-bold"><?= sayi_kisa($p['gonderi_sayisi']) ?></dd></div><div class="rounded-lg bg-surface-2 py-1.5"><dt class="text-muted">Yanıt</dt><dd class="font-bold"><?= sayi_kisa($p['yanit_sayisi']) ?></dd></div><div class="rounded-lg bg-surface-2 py-1.5"><dt class="text-muted">İtibar</dt><dd class="font-bold"><?= sayi_kisa($p['itibar']) ?></dd></div></dl>
    </li>
    <?php } ?>
  </ul>
  <div class="overflow-hidden rounded-2xl border border-line bg-surface"><?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => $limit]); ?></div>
  <?php } else { ?><div class="rounded-2xl border border-line bg-surface"><?php parca('bos', ['ikon' => 'users', 'baslik' => 'Üye bulunamadı']); ?></div><?php } ?>
</div>
