<?php
/**
 * AI Bot › Ayarlar: seçili sağlayıcının model / API anahtarı / adres alanları. Sayfada yalnızca etkin (seçili) sağlayıcı
 * basılır; başka bir sağlayıcı seçilince bu parça /yonetim/bot/ayarlar/saglayici/{s} adresinden AJAX ile yeniden alınır.
 * Böylece tarayıcının parola doldurması ya da yanlış kutuya yazılan anahtar başka sağlayıcıya kaydedilemez.
 * Değişkenler: $s (sağlayıcı kodu), $y (bot_saglayici_yapisi), $hatalar
 */
require_once __DIR__ . '/_yardimci.php';
[$ad, $varsayilanAdres, $modeller, $varsayilanModel, $anahtarSayfasi] = BOT_SAGLAYICILAR[$s];
$kayitli = $y['anahtar'] !== '';
$hatalar ??= [];
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hata = fn(string $a) => isset($hatalar[$a]) ? '<p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true"' : '';
?>
<section id="s-<?= $s ?>" class="scroll-mt-24 space-y-4 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-6" aria-labelledby="s-<?= $s ?>-b" data-saglayici="<?= $s ?>">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <h2 id="s-<?= $s ?>-b" class="kutu-baslik"><span class="kutu-ikon bg-slate-500/10 text-slate-600 dark:text-slate-300"><?= ikon('plugs-connected') ?></span><?= h($ad) ?></h2>
    <a href="<?= h($anahtarSayfasi) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:underline"><?= ikon('key', 'text-base') ?>Anahtar al</a>
  </div>
  <div class="grid gap-4 md:grid-cols-2">
    <div>
      <label for="m-<?= $s ?>" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('cpu', 'text-base text-brand-600') ?>Model</label>
      <input id="m-<?= $s ?>" name="model_<?= $s ?>" value="<?= h($y['model_ham']) ?>" list="ml-<?= $s ?>" maxlength="80" spellcheck="false" autocomplete="off" placeholder="<?= h($varsayilanModel) ?>" class="<?= $alan ?> font-mono"<?= $aria('model_' . $s) ?>>
      <datalist id="ml-<?= $s ?>"><?php foreach ($modeller as $m) { ?><option value="<?= h($m) ?>"><?php } ?></datalist>
      <?= $hata('model_' . $s) ?>
      <p class="mt-1.5 text-xs text-muted">Listeden seçin ya da sağlayıcının model adını yazın. Boş: <code><?= h($varsayilanModel) ?></code></p>
    </div>
    <div>
      <div class="mb-1.5 flex items-center justify-between gap-2"><label for="k-<?= $s ?>" class="flex items-center gap-1.5 text-sm font-semibold"><?= ikon('key', 'text-base text-brand-600') ?><?= h($ad) ?> API anahtarı</label><?php if ($kayitli) { ?><span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('lock-simple', 'text-xs') ?>Kayıtlı</span><?php } ?></div>
      <input id="k-<?= $s ?>" name="anahtar_<?= $s ?>" type="password" autocomplete="new-password" data-lpignore="true" data-1p-ignore spellcheck="false" placeholder="<?= $kayitli ? '•••••••• (değiştirmek için yenisini yazın)' : 'sk-…' ?>" class="<?= $alan ?> font-mono"<?= $aria('anahtar_' . $s) ?>>
      <?= $hata('anahtar_' . $s) ?>
      <?php if ($kayitli) { ?><label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-rose-700 dark:text-rose-400"><input type="checkbox" name="anahtar_<?= $s ?>_sil" value="1" class="h-4 w-4 rounded border-line">Kayıtlı anahtarı sil</label><?php } ?>
    </div>
  </div>
  <details class="group rounded-xl border border-line">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold text-muted [&::-webkit-details-marker]:hidden"><span class="flex items-center gap-1.5"><?= ikon('link', 'text-base text-brand-600') ?>Gelişmiş: API adresi</span><?= ikon('caret-down', 'text-base transition-transform group-open:rotate-180') ?></summary>
    <div class="border-t border-line p-3">
      <label for="a-<?= $s ?>" class="sr-only">API adresi</label>
      <input id="a-<?= $s ?>" name="adres_<?= $s ?>" value="<?= h($y['adres_ham']) ?>" maxlength="255" spellcheck="false" placeholder="<?= h($varsayilanAdres) ?>" class="<?= $alan ?> font-mono"<?= $aria('adres_' . $s) ?>>
      <?= $hata('adres_' . $s) ?>
      <p class="mt-1.5 text-xs text-muted">OpenAI uyumlu <code>/chat/completions</code> uç noktası. Boş bırakırsanız varsayılan kullanılır.</p>
    </div>
  </details>
  <p class="flex items-start gap-1 text-xs text-muted"><?= ikon('info', 'text-sm') ?><span>Diğer sağlayıcıların ayarları burada gösterilmez ve bu kayıtta değişmez. Yukarıdan seçince alanları yüklenir.</span></p>
</section>
