<?php
/**
 * Form alanı (Forumly giriş formu stili): etiket, isteğe bağlı ikon, input, yardım ve hata metni.
 * Değişkenler: $ad, $id, $etiket, $tur (text|email|password|url…), $deger, $ikon, $hata, $yardim, $zorunlu, $oto (autocomplete), $ek (ek nitelikler), $sag (etiket yanı HTML)
 */
$id = $id ?? $ad;
$tur = $tur ?? 'text';
$aciklamalar = trim((!empty($yardim) ? $id . '-yardim ' : '') . (!empty($hata) ? $id . '-hata' : ''));
?>
<div>
  <div class="mb-1.5 flex items-center justify-between gap-3"><label for="<?= h($id) ?>" class="text-sm font-semibold"><?= h($etiket) ?><?php if (!empty($zorunlu)) { ?> <span class="text-rose-500" aria-hidden="true">*</span><?php } ?></label><?= $sag ?? '' ?></div>
  <div class="relative">
    <?php if (!empty($ikon)) { ?><span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-muted"><?= ikon($ikon, 'text-lg') ?></span><?php } ?>
    <input id="<?= h($id) ?>" name="<?= h($ad) ?>" type="<?= h($tur) ?>" value="<?= h($deger ?? '') ?>"<?= !empty($zorunlu) ? ' required' : '' ?><?= !empty($oto) ? ' autocomplete="' . h($oto) . '"' : '' ?><?= $aciklamalar !== '' ? ' aria-describedby="' . h($aciklamalar) . '"' : '' ?><?= !empty($hata) ? ' aria-invalid="true"' : '' ?> <?= $ek ?? '' ?>
      class="h-12 w-full rounded-xl border <?= !empty($hata) ? 'border-rose-400' : 'border-line' ?> bg-surface px-4 text-base transition-colors placeholder:text-muted focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm <?= !empty($ikon) ? 'pl-11' : '' ?> <?= $tur === 'password' ? 'pr-12' : '' ?>">
    <?php if ($tur === 'password') { ?><button type="button" class="absolute right-2 top-1/2 flex h-9 w-9 -translate-y-1/2 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-ink" data-sifre-goster="<?= h($id) ?>" aria-label="Şifreyi göster" aria-pressed="false"><?= ikon('eye', 'text-lg') ?></button><?php } ?>
  </div>
  <?php if (!empty($yardim)) { ?><p id="<?= h($id) ?>-yardim" class="mt-1.5 text-xs text-muted"><?= h($yardim) ?></p><?php } ?>
  <?php if (!empty($hata)) { ?><p id="<?= h($id) ?>-hata" class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400"><?= h($hata) ?></p><?php } ?>
</div>
