<?php
/** Üye listesi: durum sekmeleri, arama, rol filtresi, sıralama; masaüstünde tablo düzeni, mobilde kart. */
require_once __DIR__ . '/_yardimci.php';
$tumu = array_sum($sayilar);
?>
<div class="space-y-4">
  <div class="flex gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:inline-flex" role="group" aria-label="Duruma göre">
    <?= y_sekme('Tümü', ['durum' => null], $durum === '', $tumu) ?><?= y_sekme('Aktif', ['durum' => 'aktif'], $durum === 'aktif', (int) ($sayilar['aktif'] ?? 0)) ?><?= y_sekme('Doğrulama bekleyen', ['durum' => 'bekliyor'], $durum === 'bekliyor', (int) ($sayilar['bekliyor'] ?? 0)) ?><?= y_sekme('Askıda', ['durum' => 'askida'], $durum === 'askida', (int) ($sayilar['askida'] ?? 0)) ?>
  </div>
  <form method="get" class="grid grid-cols-1 gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:grid-cols-[minmax(0,1fr)_auto_auto_auto]" role="search">
    <?php if ($durum) { ?><input type="hidden" name="durum" value="<?= h($durum) ?>"><?php } ?>
    <label class="sr-only" for="y-q">Ara</label><input id="y-q" type="search" name="q" value="<?= h($q) ?>" placeholder="Kullanıcı adı, isim ya da e-posta…" class="h-11 min-w-0 rounded-xl border border-line bg-surface-2 px-4 text-base focus:border-brand-500 focus:outline-none sm:text-sm">
    <label class="sr-only" for="y-rol">Rol</label><select id="y-rol" name="rol" class="h-11 rounded-xl border border-line bg-surface-2 px-3 text-sm"><option value="">Tüm roller</option><?php foreach (roller() as $d => $r) { ?><option value="<?= h($d) ?>"<?= $rol === $d ? ' selected' : '' ?>><?= h($r['ad']) ?></option><?php } ?></select>
    <label class="sr-only" for="y-sirala">Sıralama</label><select id="y-sirala" name="sirala" class="h-11 rounded-xl border border-line bg-surface-2 px-3 text-sm"><?php foreach (['yeni' => 'En yeni', 'eski' => 'En eski', 'aktif' => 'Son görülen', 'itibar' => 'İtibar', 'ad' => 'Kullanıcı adı'] as $d => $ad) { ?><option value="<?= $d ?>"<?= $sirala === $d ? ' selected' : '' ?>><?= h($ad) ?></option><?php } ?></select>
    <button type="submit" class="btn btn-primary !h-11"><?= ikon('funnel') ?>Filtrele</button>
  </form>
  <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
    <?php if ($liste) { ?>
    <div class="hidden grid-cols-[minmax(0,2fr)_110px_150px_120px_120px] gap-4 border-b border-line bg-surface-2/60 px-5 py-3 text-[11px] font-bold uppercase tracking-[.12em] text-muted lg:grid" aria-hidden="true"><span>Üye</span><span>Rol</span><span>Durum</span><span>Katkı</span><span>Son görülme</span></div>
    <ul class="divide-y divide-line">
      <?php foreach ($liste as $p) { ?>
      <li class="relative grid grid-cols-1 gap-2 px-4 py-3.5 hover:bg-surface-2/50 sm:px-5 lg:grid-cols-[minmax(0,2fr)_110px_150px_120px_120px] lg:items-center lg:gap-4">
        <div class="flex min-w-0 items-center gap-3"><img src="<?= h(avatar_url($p)) ?>" alt="<?= h(avatar_alt($p)) ?>" width="40" height="40" loading="lazy" class="h-10 w-10 shrink-0 rounded-full object-cover"><div class="min-w-0"><a href="/yonetim/uye/<?= (int) $p['id'] ?>" class="block truncate font-semibold after:absolute after:inset-0 hover:text-brand-600"><?= h(gorunen_ad($p)) ?> <span class="font-normal text-muted">@<?= h($p['kadi']) ?></span></a><span class="block truncate text-xs text-muted"><?= h($p['eposta']) ?> · <?= h(tarih_tr($p['olusturma'])) ?></span></div></div>
        <div class="flex flex-wrap items-center gap-2 pl-[52px] text-xs text-muted lg:contents lg:pl-0">
          <span><?= y_rol($p['rol']) ?></span>
          <span><?= y_rozet($p['durum']) ?></span>
          <span><?= sayi_kisa($p['gonderi_sayisi']) ?> konu · <?= sayi_kisa($p['yanit_sayisi']) ?> yanıt</span>
          <span><?= $p['son_gorulme'] ? h(zaman_once($p['son_gorulme'])) : 'hiç' ?></span>
        </div>
      </li>
      <?php } ?>
    </ul>
    <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 25]); ?>
    <?php } else { parca('bos', ['ikon' => 'users', 'baslik' => 'Bu filtreye uyan üye yok']); } ?>
  </div>
</div>
