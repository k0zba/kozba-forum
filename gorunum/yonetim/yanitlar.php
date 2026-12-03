<?php
/** Yanıt yönetimi: durum sekmeleri, arama, toplu / tek sil ve geri al. Yanıt metni kısaltılmış önizlemeyle gösterilir. */
require_once __DIR__ . '/_yardimci.php';
$tumu = array_sum($sayilar);
$donus = $_SERVER['REQUEST_URI'] ?? '/yonetim/yanitlar';
$kucuk = 'inline-flex h-8 items-center gap-1 rounded-lg px-2.5 text-xs font-semibold transition-colors';
?>
<div class="space-y-4">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:inline-flex" role="group" aria-label="Duruma göre">
      <?= y_sekme('Tümü', ['durum' => null], $durum === '', $tumu) ?><?= y_sekme('Yayında', ['durum' => 'yayinda'], $durum === 'yayinda', (int) ($sayilar['yayinda'] ?? 0)) ?><?= y_sekme('Silinen', ['durum' => 'silindi'], $durum === 'silindi', (int) ($sayilar['silindi'] ?? 0)) ?>
    </div>
    <a href="/yonetim/yanit/yeni<?= girdi('gonderi') !== '' ? '?gonderi=' . (int) girdi('gonderi') : '' ?>" class="btn btn-primary shrink-0 justify-center"><?= ikon('plus') ?>Yeni yanıt</a>
  </div>
  <form method="get" class="flex flex-col gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:flex-row" role="search">
    <?php foreach (['durum' => $durum, 'gonderi' => girdi('gonderi')] as $a => $d) { if ($d !== '') { ?><input type="hidden" name="<?= $a ?>" value="<?= h($d) ?>"><?php } } ?>
    <label class="sr-only" for="y-q">Ara</label><input id="y-q" type="search" name="q" value="<?= h($q) ?>" placeholder="Yanıt metni, kullanıcı adı ya da konu başlığı…" class="h-11 min-w-0 flex-1 rounded-xl border border-line bg-surface-2 px-4 text-base focus:border-brand-500 focus:outline-none sm:text-sm">
    <button type="submit" class="btn btn-primary !h-11"><?= ikon('magnifying-glass') ?>Ara</button>
  </form>
  <?php if (girdi('gonderi') !== '') { ?><p class="text-sm text-muted">Yalnızca #<?= (int) girdi('gonderi') ?> numaralı gönderinin yanıtları. <a href="<?= h(y_filtre(['gonderi' => null])) ?>" class="font-semibold text-brand-600 hover:underline">Filtreyi kaldır</a></p><?php } ?>
  <form method="post" action="/yonetim/yanitlar/islem" class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" data-toplu>
    <?= csrf_alani() ?><input type="hidden" name="donus" value="<?= h($donus) ?>">
    <?php if ($liste) { ?>
    <div class="flex flex-wrap items-center gap-2 border-b border-line bg-surface-2/60 px-4 py-3 sm:px-5" data-toplu-cubuk>
      <label class="mr-1 flex items-center gap-2 text-sm font-semibold"><input type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand-600))]" data-tumunu-sec aria-label="Sayfadaki tüm yanıtları seç"><span><span data-secim-sayisi>0</span> seçili</span></label>
      <label class="sr-only" for="toplu-eylem">Toplu işlem</label><select id="toplu-eylem" name="eylem" class="h-9 rounded-lg border border-line bg-surface px-2 text-sm"><option value="sil">Sil</option><option value="geri_al">Geri al</option></select>
      <button type="submit" class="btn btn-primary !h-9"><?= ikon('check') ?>Uygula</button>
      <span class="ml-auto text-xs text-muted"><?= number_format($toplam, 0, ',', '.') ?> sonuç</span>
    </div>
    <ul class="divide-y divide-line">
      <?php foreach ($liste as $y) { $silindi = $y['durum'] === 'silindi'; ?>
      <li class="flex gap-3 px-4 py-3.5 transition-colors hover:bg-surface-2/50 sm:px-5 <?= $silindi ? 'bg-rose-500/[.03]' : '' ?>">
        <input type="checkbox" name="ids[]" value="<?= (int) $y['id'] ?>" class="mt-1 h-4 w-4 shrink-0 accent-[rgb(var(--brand-600))]" aria-label="#<?= (int) $y['id'] ?> yanıtını seç">
        <img src="<?= h(avatar_url($y)) ?>" alt="<?= h(avatar_alt($y)) ?>" width="36" height="36" loading="lazy" class="hidden h-9 w-9 shrink-0 rounded-full object-cover sm:block">
        <div class="min-w-0 flex-1">
          <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted"><?= y_rozet($y['durum']) ?><a href="/yonetim/yanitlar?q=<?= rawurlencode($y['kadi']) ?>" class="font-semibold text-ink hover:text-brand-600">@<?= h($y['kadi']) ?></a><span><?= h(zaman_once($y['olusturma'])) ?></span><?php if ((int) $y['cozum_yanit_id'] === (int) $y['id']) { ?><span class="font-bold text-emerald-600">Çözüm</span><?php } ?><span class="min-w-0 truncate">› <a href="<?= h(gonderi_url($y)) ?>#yanit-<?= (int) $y['id'] ?>" class="hover:text-brand-600"><?= h($y['baslik']) ?></a></span></p>
          <p class="mt-1 line-clamp-2 text-sm <?= $silindi ? 'text-muted line-through decoration-1' : '' ?>"><?= h(kisalt($y['icerik'], 260)) ?></p>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <?php if ($silindi) { ?><button type="submit" name="tek" value="geri_al:<?= (int) $y['id'] ?>" class="<?= $kucuk ?> bg-emerald-500/10 text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-400"><?= ikon('arrow-counter-clockwise') ?>Geri al</button>
            <?php } else { ?><a href="/yanit/<?= (int) $y['id'] ?>/duzenle" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600"><?= ikon('pencil-simple') ?>Düzenle</a><button type="submit" name="tek" value="sil:<?= (int) $y['id'] ?>" class="<?= $kucuk ?> bg-rose-500/10 text-rose-700 hover:bg-rose-500/20 dark:text-rose-400"><?= ikon('trash') ?>Sil</button><?php } ?>
          </div>
        </div>
      </li>
      <?php } ?>
    </ul>
    <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 25]); ?>
    <?php } else { parca('bos', ['ikon' => 'arrow-bend-up-left', 'baslik' => 'Bu filtreye uyan yanıt yok']); } ?>
  </form>
</div>
