<?php
/**
 * Panelden yeni gönderi: tür, forum, başlık, Markdown editörü, etiketler, yazar (kendisi / @üye / rastgele bot), durum ve
 * sabitle / kilitle / öne çıkar seçenekleri. Değişkenler: $veri, $hatalar, $forumlar, $oneriler
 */
require_once __DIR__ . '/_yardimci.php';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hata = fn(string $a) => isset($hatalar[$a]) ? '<p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$kutu = 'space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6';
?>
<form method="post" class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_320px]" data-gonderi-formu novalidate>
  <?= csrf_alani() ?>
  <div class="min-w-0 space-y-6">
    <?php if ($hatalar) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">Gönderi kaydedilmedi: işaretli alanları düzeltin.</p><?php } ?>
    <section class="<?= $kutu ?>" aria-label="Gönderi">
      <fieldset>
        <legend class="mb-2 text-sm font-semibold">Tür</legend>
        <div class="grid grid-cols-2 gap-2">
          <?php foreach (['tartisma' => ['chats-circle', 'Tartışma'], 'makale' => ['article', 'Blog yazısı']] as $d => [$ik, $ad]) { ?>
          <label class="cursor-pointer"><input type="radio" name="tur" value="<?= $d ?>" class="peer sr-only"<?= $veri['tur'] === $d ? ' checked' : '' ?> data-tur-secim><span class="flex items-center justify-center gap-2 rounded-xl border border-line p-2.5 text-sm font-semibold transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:bg-brand-50 peer-checked:text-brand-700 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500 dark:peer-checked:text-brand-300"><?= ikon($ik, 'text-lg') ?><?= h($ad) ?></span></label>
          <?php } ?>
        </div>
        <?= $hata('tur') ?>
      </fieldset>
      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <label for="kategori_id" class="mb-1.5 block text-sm font-semibold">Forum</label>
          <select id="kategori_id" name="kategori_id" required class="<?= $alan ?>"<?= isset($hatalar['kategori_id']) ? ' aria-invalid="true"' : '' ?>>
            <option value="">Forum seçin…</option>
            <?php $bolum = null; foreach ($forumlar as $f) { if ($bolum !== $f['bolum_ad']) { if ($bolum !== null) { echo '</optgroup>'; } $bolum = $f['bolum_ad']; echo '<optgroup label="' . h($bolum) . '">'; } ?><option value="<?= (int) $f['id'] ?>"<?= (string) $veri['kategori_id'] === (string) $f['id'] ? ' selected' : '' ?>><?= h($f['ad']) ?></option><?php } if ($bolum !== null) { echo '</optgroup>'; } ?>
          </select>
          <?= $hata('kategori_id') ?>
        </div>
        <div>
          <label for="yazar" class="mb-1.5 block text-sm font-semibold">Yazar</label>
          <input id="yazar" name="yazar" value="<?= h($veri['yazar']) ?>" maxlength="40" list="yazar-onerileri" autocomplete="off" spellcheck="false" placeholder="@<?= h($u['kadi']) ?> (siz)" class="<?= $alan ?>"<?= isset($hatalar['yazar']) ? ' aria-invalid="true"' : '' ?>>
          <datalist id="yazar-onerileri"><option value="bot">Rastgele bot hesabı</option><?php foreach ($oneriler as $k) { ?><option value="@<?= h($k) ?>"><?php } ?></datalist>
          <?= $hata('yazar') ?>
          <p class="mt-1.5 text-xs text-muted">Boş: sizin adınıza. <code>@kullaniciadi</code>: o üye adına. <code>bot</code>: rastgele bir bot hesabı.</p>
        </div>
      </div>
      <div>
        <label for="baslik" class="mb-1.5 block text-sm font-semibold">Başlık</label>
        <input id="baslik" name="baslik" required minlength="8" maxlength="160" value="<?= h($veri['baslik']) ?>" placeholder="Konuyu tek cümlede özetleyin" class="<?= $alan ?>"<?= isset($hatalar['baslik']) ? ' aria-invalid="true"' : '' ?>>
        <?= $hata('baslik') ?>
      </div>
      <?php parca('editor', ['ad' => 'icerik', 'id' => 'icerik', 'deger' => $veri['icerik'], 'etiket' => 'İçerik', 'satir' => 14, 'yer' => 'Gönderi metni (Markdown).', 'hata' => $hatalar['icerik'] ?? null, 'zorunlu' => true]); ?>
      <div class="<?= $veri['tur'] === 'makale' ? '' : 'hidden' ?>" data-makale-alanlari>
        <label for="ozet" class="mb-1.5 block text-sm font-semibold">Özet <span class="font-normal text-muted">(isteğe bağlı)</span></label>
        <textarea id="ozet" name="ozet" rows="2" maxlength="300" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm" placeholder="Kartlarda ve arama sonuçlarında görünen kısa açıklama"><?= h($veri['ozet']) ?></textarea>
      </div>
      <?php if (etiket_acik()) { ?>
      <div>
        <label for="etiketler" class="mb-1.5 block text-sm font-semibold">Etiketler <span class="font-normal text-muted">(en çok 5, virgülle ayırın)</span></label>
        <input id="etiketler" name="etiketler" value="<?= h($veri['etiketler']) ?>" placeholder="örnek: php, güvenlik" class="<?= $alan ?>" autocomplete="off">
      </div>
      <?php } ?>
    </section>
  </div>
  <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
    <section class="<?= $kutu ?>" aria-labelledby="gy-yayin">
      <h2 id="gy-yayin" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('paper-plane-tilt') ?></span>Yayın</h2>
      <fieldset class="grid grid-cols-2 gap-2">
        <legend class="sr-only">Durum</legend>
        <?php foreach (['yayinda' => 'Hemen yayınla', 'taslak' => 'Taslak'] as $d => $ad) { ?>
        <label class="cursor-pointer"><input type="radio" name="durum" value="<?= $d ?>" class="peer sr-only"<?= $veri['durum'] === $d ? ' checked' : '' ?>><span class="flex h-10 items-center justify-center rounded-xl border border-line text-sm font-semibold transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:ring-1 peer-checked:ring-brand-500 peer-focus-visible:ring-2"><?= h($ad) ?></span></label>
        <?php } ?>
      </fieldset>
      <div class="space-y-2.5 text-sm">
        <?php foreach (['sabit' => ['push-pin', 'Forumun en üstüne sabitle'], 'one_cikan' => ['star', 'Anasayfada öne çıkar'], 'kilitli' => ['lock-simple', 'Yanıtlara kapalı (kilitli)']] as $a => [$ik, $ad]) { ?>
        <label class="flex cursor-pointer items-center gap-2.5"><input type="checkbox" name="<?= $a ?>" value="1" class="h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-500"<?= $veri[$a] ? ' checked' : '' ?>><?= ikon($ik, 'text-base text-muted') ?><?= h($ad) ?></label>
        <?php } ?>
      </div>
      <button type="submit" class="btn btn-primary w-full justify-center"><?= ikon('check') ?>Kaydet</button>
      <a href="/yonetim/gonderiler" class="btn btn-outline w-full justify-center text-sm">Vazgeç</a>
    </section>
    <p class="px-1 text-xs text-muted">Gönderi yazarın profiline işlenir, takipçilere ve Telegram'a (açıksa) bildirilir. İşlem kaydına sizin adınızla yazılır.</p>
  </div>
</form>
