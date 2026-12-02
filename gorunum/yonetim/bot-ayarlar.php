<?php
/**
 * AI Bot › Ayarlar: etkin sağlayıcı (ChatGPT / DeepSeek / OpenCode GO), sağlayıcı başına model, API anahtarı (gizli; geri
 * gösterilmez) ve isteğe bağlı API adresi; sıcaklık, belirteç sınırı, bağlantı testi ve cron bilgisi.
 * Değişkenler: $saglayici, $yapilar, $sicaklik, $token, $hatalar, $cron_son
 */
require_once __DIR__ . '/_yardimci.php';
$kutu = 'rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-6';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hata = fn(string $a) => isset($hatalar[$a]) ? '<p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true"' : '';
$kokYol = KOK;
?>
<div class="space-y-6">
  <?= y_bot_sekmeler('/ayarlar') ?>
  <?php if ($hatalar) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">Kaydedilmedi: işaretli alanları düzeltin.</p><?php } ?>

  <form method="post" class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_320px]" novalidate>
    <?= csrf_alani() ?><input type="hidden" name="islem" value="kaydet">
    <div class="min-w-0 space-y-6">
      <fieldset class="<?= $kutu ?> space-y-3">
        <legend class="sr-only">Etkin sağlayıcı</legend>
        <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('robot') ?></span>Etkin sağlayıcı</h2>
        <p class="text-sm text-muted">Yorum ve konu üretiminde kullanılacak API. Her sağlayıcının model ve anahtarı ayrı saklanır; aralarında geçiş yapabilirsiniz.</p>
        <div class="grid gap-2 md:grid-cols-3">
          <?php foreach (BOT_SAGLAYICILAR as $s => [$ad]) { $y = $yapilar[$s]; ?>
          <label class="cursor-pointer"><input type="radio" name="saglayici" value="<?= $s ?>" class="peer sr-only"<?= $saglayici === $s ? ' checked' : '' ?>><span class="flex h-full flex-col gap-1 rounded-xl border border-line p-3 transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:ring-1 peer-checked:ring-brand-500 peer-focus-visible:ring-2"><span class="font-bold"><?= h($ad) ?></span><span class="truncate font-mono text-xs text-muted"><?= h($y['model']) ?></span><span class="text-[11px] font-bold <?= $y['anahtar'] !== '' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400' ?>"><?= $y['anahtar'] !== '' ? 'Anahtar kayıtlı' : 'Anahtar yok' ?></span></span></label>
          <?php } ?>
        </div>
      </fieldset>

      <?php foreach (BOT_SAGLAYICILAR as $s => [$ad, $varsayilanAdres, $modeller, $varsayilanModel, $anahtarSayfasi]) { $y = $yapilar[$s]; $kayitli = $y['anahtar'] !== ''; ?>
      <section id="s-<?= $s ?>" class="<?= $kutu ?> scroll-mt-24 space-y-4" aria-labelledby="s-<?= $s ?>-b">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <h2 id="s-<?= $s ?>-b" class="kutu-baslik"><span class="kutu-ikon bg-slate-500/10 text-slate-600 dark:text-slate-300"><?= ikon('plugs-connected') ?></span><?= h($ad) ?></h2>
          <a href="<?= h($anahtarSayfasi) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-600 hover:underline"><?= ikon('key', 'text-base') ?>Anahtar al</a>
        </div>
        <div class="grid gap-4 md:grid-cols-2">
          <div>
            <label for="m-<?= $s ?>" class="mb-1.5 block text-sm font-semibold">Model</label>
            <input id="m-<?= $s ?>" name="model_<?= $s ?>" value="<?= h($y['model_ham']) ?>" list="ml-<?= $s ?>" maxlength="80" spellcheck="false" autocomplete="off" placeholder="<?= h($varsayilanModel) ?>" class="<?= $alan ?> font-mono"<?= $aria('model_' . $s) ?>>
            <datalist id="ml-<?= $s ?>"><?php foreach ($modeller as $m) { ?><option value="<?= h($m) ?>"><?php } ?></datalist>
            <?= $hata('model_' . $s) ?>
            <p class="mt-1.5 text-xs text-muted">Listeden seçin ya da sağlayıcının model adını yazın. Boş: <code><?= h($varsayilanModel) ?></code></p>
          </div>
          <div>
            <div class="mb-1.5 flex items-center justify-between gap-2"><label for="k-<?= $s ?>" class="text-sm font-semibold">API anahtarı</label><?php if ($kayitli) { ?><span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('lock-simple', 'text-xs') ?>Kayıtlı</span><?php } ?></div>
            <input id="k-<?= $s ?>" name="anahtar_<?= $s ?>" type="password" autocomplete="off" spellcheck="false" placeholder="<?= $kayitli ? '•••••••• (değiştirmek için yenisini yazın)' : 'sk-…' ?>" class="<?= $alan ?> font-mono"<?= $aria('anahtar_' . $s) ?>>
            <?= $hata('anahtar_' . $s) ?>
            <?php if ($kayitli) { ?><label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-rose-700 dark:text-rose-400"><input type="checkbox" name="anahtar_<?= $s ?>_sil" value="1" class="h-4 w-4 rounded border-line">Kayıtlı anahtarı sil</label><?php } ?>
          </div>
        </div>
        <details class="group rounded-xl border border-line">
          <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold text-muted [&::-webkit-details-marker]:hidden">Gelişmiş: API adresi<?= ikon('caret-down', 'text-base transition-transform group-open:rotate-180') ?></summary>
          <div class="border-t border-line p-3">
            <label for="a-<?= $s ?>" class="sr-only">API adresi</label>
            <input id="a-<?= $s ?>" name="adres_<?= $s ?>" value="<?= h($y['adres_ham']) ?>" maxlength="255" spellcheck="false" placeholder="<?= h($varsayilanAdres) ?>" class="<?= $alan ?> font-mono"<?= $aria('adres_' . $s) ?>>
            <?= $hata('adres_' . $s) ?>
            <p class="mt-1.5 text-xs text-muted">OpenAI uyumlu <code>/chat/completions</code> uç noktası. Boş bırakırsanız varsayılan kullanılır.</p>
          </div>
        </details>
      </section>
      <?php } ?>
    </div>

    <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
      <section class="<?= $kutu ?> space-y-4" aria-labelledby="ba-uretim">
        <h2 id="ba-uretim" class="kutu-baslik"><span class="kutu-ikon bg-violet-500/10 text-violet-600 dark:text-violet-400"><?= ikon('sliders-horizontal') ?></span>Üretim</h2>
        <label class="block"><span class="mb-1.5 flex justify-between text-sm font-semibold">Sıcaklık <span class="font-mono text-muted"><?= h(number_format($sicaklik, 1, '.', '')) ?></span></span><input type="number" name="sicaklik" min="0" max="1.5" step="0.1" value="<?= h(number_format($sicaklik, 1, '.', '')) ?>" class="<?= $alan ?>"><span class="mt-1 block text-xs text-muted">0 tutarlı, 1+ yaratıcı. OpenAI gpt-5 modelleri yok sayar.</span></label>
        <label class="block"><span class="mb-1.5 block text-sm font-semibold">En fazla belirteç</span><input type="number" name="token" min="200" max="8000" step="100" value="<?= (int) $token ?>" class="<?= $alan ?>"><span class="mt-1 block text-xs text-muted">Yanıt uzunluğu sınırı. Konu açarken en az 1500 kullanılır.</span></label>
        <button type="submit" class="btn btn-primary w-full justify-center"><?= ikon('floppy-disk') ?>Ayarları kaydet</button>
        <button type="submit" form="bot-test" class="btn btn-outline w-full justify-center text-sm"><?= ikon('plugs-connected', 'text-base') ?>Bağlantıyı test et</button>
        <p class="text-xs text-muted">Test, <b>kayıtlı</b> etkin sağlayıcıyla kısa bir istek gönderir.</p>
      </section>
      <section class="<?= $kutu ?> space-y-2 text-sm" aria-labelledby="ba-cron">
        <h2 id="ba-cron" class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('clock') ?></span>Arka plan cron</h2>
        <p class="text-muted">Son çalışma: <b class="text-ink"><?= $cron_son !== '' ? h(tarih_tr($cron_son, true)) : 'hiç' ?></b></p>
        <p class="text-muted">Günlük görev ve sıradaki işler için sunucuda her 5 dakikada bir şu komutu çalıştırın:</p>
        <code class="block break-all rounded-lg bg-surface-2 p-2 font-mono text-xs">php <?= h($kokYol) ?>/kurulum/arac.php bot</code>
        <p class="text-xs text-muted">Cron yoksa site trafiği de (dakikada en çok bir görev) işleri ilerletir.</p>
      </section>
    </div>
  </form>
  <form id="bot-test" method="post" hidden><?= csrf_alani() ?><input type="hidden" name="islem" value="test"></form>
</div>
