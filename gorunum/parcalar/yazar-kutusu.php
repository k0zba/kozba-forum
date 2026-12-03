<?php
/**
 * Gönderi / yanıt kartının sol yazar sütunu (mobilde üst satır). Değişkenler: $y (kadi, ad, avatar, rol, unvan, itibar, katki, uye_olusturma),
 * $konu_sahibi (bool)
 */
$cevrimici = !empty($y['son_gorulme']) && strtotime((string) $y['son_gorulme']) > time() - 600;
?>
<div class="flex items-center gap-3 border-b border-line bg-surface-2/50 px-4 py-3 sm:px-5 md:flex-col md:items-center md:gap-4 md:border-b-0 md:border-r md:p-5 md:text-center">
  <a href="<?= h(uye_url($y)) ?>" class="relative shrink-0" aria-hidden="true" tabindex="-1"><img src="<?= h(avatar_url($y)) ?>" alt="<?= h(avatar_alt($y)) ?>" width="80" height="80" loading="lazy" class="h-11 w-11 rounded-full object-cover md:h-20 md:w-20"><?php if ($cevrimici) { ?><span class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-emerald-500 ring-2 ring-surface md:h-3.5 md:w-3.5"></span><?php } ?></a>
  <div class="min-w-0 flex-1 md:flex-none">
    <a href="<?= h(uye_url($y)) ?>" class="block truncate font-bold hover:text-brand-600"><?= h(gorunen_ad($y)) ?></a>
    <div class="mt-1 flex flex-wrap gap-1 md:mt-1.5 md:justify-center">
      <?php if ($rolSinif = rol_rozet_sinifi($y['rol'] ?? '')) { ?><span class="inline-flex items-center rounded-md px-2 py-0.5 text-[11px] font-bold <?= $rolSinif ?>"><?= h(rol_adi($y['rol'])) ?></span><?php } ?>
      <?php if (!empty($konu_sahibi)) { ?><span class="inline-flex items-center rounded-md bg-amber-500/10 px-2 py-0.5 text-[11px] font-bold text-amber-800 dark:text-amber-400">Konu sahibi</span><?php } ?>
      <?php if (!empty($y['unvan'])) { ?><span class="inline-flex items-center rounded-md bg-surface-2 px-2 py-0.5 text-[11px] font-semibold text-muted"><?= h($y['unvan']) ?></span><?php } ?>
    </div>
    <?php if (isset($y['itibar'])) { ?>
    <dl class="mt-3 hidden space-y-1 text-xs text-muted md:block">
      <?php if (isset($y['katki'])) { ?><div class="flex justify-between gap-4"><dt>Gönderi</dt><dd class="font-semibold text-ink"><?= sayi_kisa($y['katki']) ?></dd></div><?php } ?>
      <?php if (!empty($y['uye_olusturma'])) { ?><div class="flex justify-between gap-4"><dt>Katılım</dt><dd class="font-semibold text-ink"><?= h(AYLAR_KISA[(int) date('n', strtotime($y['uye_olusturma']))] . ' ' . date('Y', strtotime($y['uye_olusturma']))) ?></dd></div><?php } ?>
      <div class="flex justify-between gap-4"><dt>İtibar</dt><dd class="font-semibold text-ink"><?= number_format((int) $y['itibar'], 0, ',', '.') ?></dd></div>
    </dl>
    <?php } ?>
  </div>
</div>
