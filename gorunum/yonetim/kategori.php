<?php
/**
 * Kategori ekle / düzenle: yeri (bölüm ya da bir bölümün altında forum), ad, adres, açıklama, ikon ve renk seçimi,
 * "yalnız ekip" (forumda yalnızca moderatör ve yöneticiler konu açar). Sağda canlı önizleme ve bilgi kartı.
 */
require_once __DIR__ . '/_yardimci.php';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hataAlan = fn(string $a) => isset($hatalar[$a]) ? '<p id="' . $a . '-hata" class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true" aria-describedby="' . $a . '-hata"' : '';
$ikonlar = KATEGORI_IKONLARI;
if (!in_array($veri['ikon'], $ikonlar, true)) {
    array_unshift($ikonlar, $veri['ikon']); // listede olmayan mevcut ikon korunur
}
$bolum = $veri['ust_id'] === null;
?>
<div class="space-y-5">
  <a href="/yonetim/kategoriler<?= $k ? '#k-' . (int) $k['id'] : '' ?>" class="link-arrow text-sm"><?= ikon('arrow-left') ?>Kategoriler</a>
  <form method="post" class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_340px]" data-kategori-form novalidate>
    <?= csrf_alani() ?>
    <div class="space-y-6">
      <section class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6" aria-labelledby="k-genel">
        <h2 id="k-genel" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('sliders-horizontal') ?></span>Genel</h2>
        <div>
          <label for="k-ust" class="mb-1.5 block text-sm font-semibold">Yeri</label>
          <select id="k-ust" name="ust_id" class="<?= $alan ?>"<?= $aria('ust_id') ?> data-kategori-yer>
            <option value="0"<?= $bolum ? ' selected' : '' ?>>Bölüm (anasayfada başlık olarak görünür)</option>
            <?php if ($bolumler) { ?><optgroup label="Şu bölümün altında forum:"><?php foreach ($bolumler as $b) { ?><option value="<?= (int) $b['id'] ?>"<?= (int) $veri['ust_id'] === (int) $b['id'] ? ' selected' : '' ?>><?= h($b['ad']) ?></option><?php } ?></optgroup><?php } ?>
          </select>
          <?= $hataAlan('ust_id') ?>
          <p class="mt-1.5 text-xs text-muted">Konular ve blog yazıları yalnızca forumlarda açılır; bölümler forumları gruplar.</p>
        </div>
        <div>
          <label for="k-ad" class="mb-1.5 block text-sm font-semibold">Ad</label>
          <input id="k-ad" name="ad" value="<?= h($veri['ad']) ?>" maxlength="80" required class="<?= $alan ?>"<?= $aria('ad') ?> data-kategori-ad>
          <?= $hataAlan('ad') ?>
        </div>
        <div>
          <label for="k-slug" class="mb-1.5 block text-sm font-semibold">Adres</label>
          <div class="flex items-center overflow-hidden rounded-xl border border-line bg-surface focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/20">
            <span class="shrink-0 border-r border-line bg-surface-2 px-3 py-3 font-mono text-xs text-muted">/forum/</span>
            <input id="k-slug" name="slug" value="<?= h($k ? $veri['slug'] : (girdi('slug') !== '' ? $veri['slug'] : '')) ?>" maxlength="90" placeholder="addan otomatik" class="h-11 min-w-0 flex-1 bg-transparent px-3 font-mono text-base focus:outline-none sm:text-sm"<?= $aria('slug') ?>>
          </div>
          <?= $hataAlan('slug') ?>
          <p class="mt-1.5 text-xs text-muted"><?= $k ? 'Adresi değiştirirseniz eski bağlantılar çalışmaz.' : 'Boş bırakırsanız addan üretilir (Türkçe harfler sadeleştirilir).' ?></p>
        </div>
        <div>
          <label for="k-aciklama" class="mb-1.5 block text-sm font-semibold">Açıklama</label>
          <textarea id="k-aciklama" name="aciklama" rows="2" maxlength="255" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm" placeholder="Bir cümleyle bu alanda ne konuşulur?" data-kategori-aciklama><?= h($veri['aciklama']) ?></textarea>
        </div>
        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4<?= $bolum ? ' opacity-50' : '' ?>" data-kategori-ekip>
          <input type="checkbox" name="yalniz_ekip" value="1" class="mt-0.5 h-5 w-5 shrink-0 rounded border-line text-brand-600 focus:ring-brand-500"<?= $veri['yalniz_ekip'] ? ' checked' : '' ?><?= $bolum ? ' disabled' : '' ?>>
          <span><span class="block text-sm font-semibold">Yalnız ekip konu açabilir</span><span class="block text-xs text-muted">Üyeler okuyup yanıt yazabilir, yeni konu ve blog yazısını yalnızca moderatör ve yöneticiler açar (ör. Duyurular). Yalnızca forumlarda geçerli.</span></span>
        </label>
      </section>

      <fieldset class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
        <legend class="sr-only">İkon</legend>
        <h2 class="font-bold" aria-hidden="true">İkon</h2>
        <div class="mt-4 grid grid-cols-6 gap-2 sm:grid-cols-10">
          <?php foreach ($ikonlar as $ik) { ?>
          <label class="cursor-pointer" title="<?= h($ik) ?>"><input type="radio" name="ikon" value="<?= h($ik) ?>" class="peer sr-only"<?= $veri['ikon'] === $ik ? ' checked' : '' ?>><span class="flex aspect-square items-center justify-center rounded-xl border border-line text-muted transition-colors hover:bg-surface-2 hover:text-ink peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-600 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><?= ikon($ik, 'text-xl') ?><span class="sr-only"><?= h($ik) ?></span></span></label>
          <?php } ?>
        </div>
      </fieldset>

      <fieldset class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
        <legend class="sr-only">Renk</legend>
        <h2 class="font-bold" aria-hidden="true">Renk</h2>
        <div class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-5">
          <?php foreach (KATEGORI_RENKLERI as $r => $rAd) { ?>
          <label class="cursor-pointer"><input type="radio" name="renk" value="<?= $r ?>" class="peer sr-only"<?= $veri['renk'] === $r ? ' checked' : '' ?> data-sinif="<?= h(renk_sinifi($r, 'ikon')) ?>"><span class="flex items-center gap-2 rounded-xl border border-line p-2 text-sm font-semibold transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:ring-1 peer-checked:ring-brand-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg <?= renk_sinifi($r, 'ikon') ?>"><?= ikon('circle', 'text-base') ?></span><?= h($rAd) ?></span></label>
          <?php } ?>
        </div>
      </fieldset>
    </div>

    <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
      <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm" aria-labelledby="k-onizleme">
        <h2 id="k-onizleme" class="text-sm font-bold text-muted">Önizleme</h2>
        <div class="mt-3 flex items-center gap-3 rounded-xl bg-surface-2/60 p-3">
          <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl <?= renk_sinifi($veri['renk'], 'ikon') ?>" data-onizleme-kutu><i class="ph ph-<?= h($veri['ikon']) ?> text-2xl" aria-hidden="true" data-onizleme-ikon></i></span>
          <span class="min-w-0"><b class="block truncate" data-onizleme-ad><?= h($veri['ad'] !== '' ? $veri['ad'] : 'Kategori adı') ?></b><span class="line-clamp-2 text-xs text-muted" data-onizleme-aciklama><?= h($veri['aciklama'] !== '' ? $veri['aciklama'] : 'Açıklama') ?></span></span>
        </div>
        <button type="submit" class="btn btn-primary mt-5 w-full justify-center"><?= ikon('floppy-disk') ?><?= $k ? 'Değişiklikleri kaydet' : 'Oluştur' ?></button>
      </section>
      <?php if ($k) { ?>
      <section class="space-y-3 rounded-2xl border border-line bg-surface p-5 text-sm shadow-sm" aria-labelledby="k-bilgi">
        <h2 id="k-bilgi" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('info') ?></span>Bilgi</h2>
        <dl class="grid grid-cols-2 gap-3 text-center">
          <?php if ($k['ust_id'] === null) { ?><div class="col-span-2 rounded-xl bg-surface-2 py-3"><dt class="text-xs text-muted">Forum</dt><dd class="text-lg font-extrabold"><?= $alt_sayisi ?></dd></div>
          <?php } else { ?><div class="rounded-xl bg-surface-2 py-3"><dt class="text-xs text-muted">Yayında</dt><dd class="text-lg font-extrabold"><?= number_format((int) $k['gonderi_sayisi'], 0, ',', '.') ?></dd></div><div class="rounded-xl bg-surface-2 py-3"><dt class="text-xs text-muted">Tüm gönderi</dt><dd class="text-lg font-extrabold"><?= number_format($gonderi_sayisi, 0, ',', '.') ?></dd></div><?php } ?>
        </dl>
        <a href="<?= h(kategori_url($k)) ?>" class="link-arrow"><?= ikon('arrow-square-out') ?>Sitede görüntüle</a>
        <a href="/yonetim/kategori/<?= (int) $k['id'] ?>/sil" class="flex items-center gap-1.5 font-semibold text-rose-700 hover:underline dark:text-rose-400"><?= ikon('trash') ?>Bu <?= $k['ust_id'] === null ? 'bölümü' : 'forumu' ?> sil</a>
      </section>
      <?php } ?>
    </div>
  </form>
</div>
