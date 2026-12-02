<?php
/**
 * Panelden yanıt ekleme: konu (numara ya da son etkin konulardan seçim), yazar (kendisi / @üye / rastgele bot) ve Markdown editörü.
 * Değişkenler: $veri, $g (seçili konu|null), $hatalar, $son_konular, $oneriler
 */
require_once __DIR__ . '/_yardimci.php';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hata = fn(string $a) => isset($hatalar[$a]) ? '<p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$kutu = 'space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6';
?>
<form method="post" class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_320px]" novalidate>
  <?= csrf_alani() ?>
  <div class="min-w-0 space-y-6">
    <?php if ($hatalar) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">Yanıt eklenmedi: işaretli alanları düzeltin.</p><?php } ?>
    <section class="<?= $kutu ?>" aria-label="Yanıt">
      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <label for="gonderi" class="mb-1.5 block text-sm font-semibold">Konu</label>
          <select id="gonderi" name="gonderi" required class="<?= $alan ?>"<?= isset($hatalar['gonderi']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">Konu seçin…</option>
            <?php $listede = false; foreach ($son_konular as $k) { $sec = (int) $veri['gonderi'] === (int) $k['id']; $listede = $listede || $sec; ?><option value="<?= (int) $k['id'] ?>"<?= $sec ? ' selected' : '' ?>>#<?= (int) $k['id'] ?> · <?= h(kisalt($k['baslik'], 70)) ?> (<?= (int) $k['yanit_sayisi'] ?> yanıt)</option><?php } ?>
            <?php if ($g && !$listede) { ?><option value="<?= (int) $g['id'] ?>" selected>#<?= (int) $g['id'] ?> · <?= h(kisalt($g['baslik'], 70)) ?></option><?php } ?>
          </select>
          <?= $hata('gonderi') ?>
          <p class="mt-1.5 text-xs text-muted">Son etkin 40 konu listelenir. Başka bir konu için Gönderiler listesindeki “Yanıt ekle” düğmesini kullanın.</p>
        </div>
        <div>
          <label for="yazar" class="mb-1.5 block text-sm font-semibold">Yazar</label>
          <input id="yazar" name="yazar" value="<?= h($veri['yazar']) ?>" maxlength="40" list="yazar-onerileri" autocomplete="off" spellcheck="false" placeholder="@<?= h($u['kadi']) ?> (siz)" class="<?= $alan ?>"<?= isset($hatalar['yazar']) ? ' aria-invalid="true"' : '' ?>>
          <datalist id="yazar-onerileri"><option value="bot">Rastgele bot hesabı</option><?php foreach ($oneriler as $k) { ?><option value="@<?= h($k) ?>"><?php } ?></datalist>
          <?= $hata('yazar') ?>
          <p class="mt-1.5 text-xs text-muted">Boş: sizin adınıza. <code>@kullaniciadi</code>: o üye adına. <code>bot</code>: rastgele bir bot hesabı.</p>
        </div>
      </div>
      <?php parca('editor', ['ad' => 'icerik', 'id' => 'icerik', 'deger' => $veri['icerik'], 'etiket' => 'Yanıt', 'satir' => 10, 'yer' => 'Yanıt metni (Markdown).', 'hata' => $hatalar['icerik'] ?? null, 'zorunlu' => true]); ?>
    </section>
  </div>
  <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
    <?php if ($g) { ?>
    <section class="space-y-3 rounded-2xl border border-line bg-surface p-5 text-sm shadow-sm" aria-labelledby="yy-konu">
      <h2 id="yy-konu" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('chats-circle') ?></span>Konu</h2>
      <p class="font-semibold"><a href="<?= h(gonderi_url($g)) ?>" target="_blank" rel="noopener" class="hover:text-brand-600"><?= h($g['baslik']) ?></a></p>
      <p class="flex flex-wrap gap-x-3 gap-y-1 text-xs text-muted"><span>@<?= h($g['kadi']) ?></span><span><?= h($g['kategori_ad']) ?></span><span><?= (int) $g['yanit_sayisi'] ?> yanıt</span><?= y_rozet($g['durum']) ?></p>
      <p class="line-clamp-6 text-muted"><?= h(kisalt($g['icerik'], 420)) ?></p>
    </section>
    <?php } ?>
    <section class="<?= $kutu ?>">
      <button type="submit" class="btn btn-primary w-full justify-center"><?= ikon('arrow-bend-up-left') ?>Yanıtı ekle</button>
      <a href="/yonetim/yanitlar" class="btn btn-outline w-full justify-center text-sm">Vazgeç</a>
    </section>
  </div>
</form>
