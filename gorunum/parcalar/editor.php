<?php
/**
 * Markdown editörü: biçim araç çubuğu, Yaz / Önizle sekmeleri ve görsel yükleme (forum.js). JS kapalıyken düz textarea çalışır.
 * Değişkenler: $ad (alan adı), $id, $deger, $etiket, $satir, $yer (placeholder), $hata, $zorunlu
 */
$id = $id ?? 'icerik';
$araclar = [['kalin', 'text-b', 'Kalın'], ['italik', 'text-italic', 'İtalik'], ['baslik', 'text-h', 'Başlık'], ['baglanti', 'link-simple', 'Bağlantı'], ['alinti', 'quotes', 'Alıntı'], ['kod', 'code', 'Kod'], ['liste', 'list-bullets', 'Madde listesi'], ['sirali', 'list-numbers', 'Numaralı liste']];
?>
<div data-editor>
  <div class="mb-1.5 flex items-center justify-between gap-3"><label for="<?= h($id) ?>" class="block text-sm font-semibold"><?= h($etiket ?? 'İçerik') ?></label><span class="text-xs text-muted">Markdown desteklenir</span></div>
  <div class="overflow-hidden rounded-xl border <?= !empty($hata) ? 'border-rose-400' : 'border-line' ?> bg-surface focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/20">
    <div class="flex items-center gap-0.5 overflow-x-auto border-b border-line bg-surface-2/60 px-2 py-1.5 no-scrollbar" role="toolbar" aria-label="Biçimlendirme" aria-controls="<?= h($id) ?>">
      <?php foreach ($araclar as [$islem, $ik, $aracAd]) { ?><button type="button" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-muted transition-colors hover:bg-surface hover:text-ink" data-md="<?= h($islem) ?>" aria-label="<?= h($aracAd) ?>" title="<?= h($aracAd) ?>"><?= ikon($ik, 'text-lg') ?></button><?php } ?>
      <label class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-lg text-muted transition-colors hover:bg-surface hover:text-ink" title="Görsel ekle"><?= ikon('image', 'text-lg') ?><span class="sr-only">Görsel ekle</span><input type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" data-md-gorsel></label>
      <span class="ml-auto flex shrink-0 gap-1 pl-2" role="tablist" aria-label="Editör görünümü">
        <button type="button" role="tab" aria-selected="true" class="tab-btn !h-8 !px-3" data-editor-sekme="yaz">Yaz</button>
        <button type="button" role="tab" aria-selected="false" class="tab-btn !h-8 !px-3" data-editor-sekme="onizle">Önizle</button>
      </span>
    </div>
    <textarea id="<?= h($id) ?>" name="<?= h($ad ?? 'icerik') ?>" rows="<?= (int) ($satir ?? 10) ?>" <?= !empty($zorunlu) ? 'required' : '' ?> placeholder="<?= h($yer ?? '') ?>" class="block min-h-[180px] w-full resize-y bg-transparent px-4 py-3 text-base leading-relaxed text-ink placeholder:text-muted focus:outline-none sm:text-[15px]"<?= !empty($hata) ? ' aria-invalid="true" aria-describedby="' . h($id) . '-hata"' : '' ?>><?= h($deger ?? '') ?></textarea>
    <div class="icerik min-h-[180px] px-4 py-3" data-editor-onizleme hidden></div>
  </div>
  <p class="mt-1.5 text-xs text-muted" data-editor-durum>**kalın**, *italik*, `kod`, [bağlantı](https://…), @kullanıcıadı ile bahsetme. Görselleri sürükleyip bırakabilirsiniz.</p>
  <?php if (!empty($hata)) { ?><p id="<?= h($id) ?>-hata" class="mt-1 text-sm font-medium text-rose-600 dark:text-rose-400"><?= h($hata) ?></p><?php } ?>
</div>
