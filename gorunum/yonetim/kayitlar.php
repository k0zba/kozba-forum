<?php
/** Yönetim işlem kaydı: kim, ne zaman, hangi işlemi yaptı (en yeni üstte) */
require_once __DIR__ . '/_yardimci.php';
$hedefAdres = fn(array $k) => match ($k['hedef_tur']) { 'kullanici' => '/yonetim/uye/' . (int) $k['hedef_id'], 'gonderi' => '/yonetim/gonderiler?q=' . (int) $k['hedef_id'], 'yanit' => '/yonetim/yanitlar?q=', 'kategori' => '/yonetim/kategoriler#k-' . (int) $k['hedef_id'], 'sistem' => str_starts_with((string) $k['eylem'], 'menu_') ? '/yonetim/menuler' : '/yonetim/ayarlar', default => null };
?>
<div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
  <?php if ($liste) { ?>
  <ul class="divide-y divide-line">
    <?php foreach ($liste as $k) { [$ik, $ad] = y_kayit($k); $adres = $k['hedef_tur'] === 'yanit' ? null : $hedefAdres($k); ?>
    <li class="flex items-start gap-3 px-4 py-3.5 text-sm transition-colors hover:bg-surface-2/50 sm:px-5">
      <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-muted"><?= ikon($ik, 'text-lg') ?></span>
      <div class="min-w-0 flex-1">
        <p><b><?= h($ad) ?></b><?php if ($adres) { ?> <a href="<?= h($adres) ?>" class="text-xs font-semibold text-brand-600 hover:underline">#<?= (int) $k['hedef_id'] ?></a><?php } ?></p>
        <p class="break-words text-muted"><?= h($k['ayrinti']) ?></p>
        <p class="mt-0.5 text-xs text-muted">@<?= h($k['kadi'] ?? 'silinmiş') ?> · <time datetime="<?= h(iso_tarih($k['olusturma'])) ?>"><?= h(tarih_tr($k['olusturma'], true)) ?></time> · <?= h($k['ip']) ?></p>
      </div>
    </li>
    <?php } ?>
  </ul>
  <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => $limit]); ?>
  <?php } else { parca('bos', ['ikon' => 'clock-counter-clockwise', 'baslik' => 'Henüz yönetim işlemi yok', 'metin' => 'Panelde yapılan her değişiklik burada görünecek.']); } ?>
</div>
