<?php
/**
 * AI Bot › Ayarlar: etkin sağlayıcı (ChatGPT / DeepSeek / OpenCode GO), sağlayıcı başına model, API anahtarı (gizli; geri
 * gösterilmez) ve isteğe bağlı API adresi; sıcaklık, belirteç sınırı, bağlantı testi ve cron bilgisi.
 * Sağlayıcı alanları bot-saglayici.php parçasında (yalnız seçili sağlayıcı). Değişkenler: $saglayici, $yapilar, $sicaklik, $token, $hatalar, $cron_son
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
        <p class="text-sm text-muted">Yorum ve konu üretiminde kullanılacak API. Her sağlayıcının model ve anahtarı ayrı saklanır. Seçtiğiniz sağlayıcının alanları aşağıda açılır; kaydedince yalnızca onun ayarları değişir.</p>
        <div class="grid gap-2 md:grid-cols-3">
          <?php foreach (BOT_SAGLAYICILAR as $s => [$ad]) { $y = $yapilar[$s]; ?>
          <label class="cursor-pointer"><input type="radio" name="saglayici" value="<?= $s ?>" class="peer sr-only"<?= $saglayici === $s ? ' checked' : '' ?>><span class="flex h-full flex-col gap-1 rounded-xl border border-line p-3 transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:ring-1 peer-checked:ring-brand-500 peer-focus-visible:ring-2"><span class="font-bold"><?= h($ad) ?></span><span class="truncate font-mono text-xs text-muted"><?= h($y['model']) ?></span><span class="text-[11px] font-bold <?= $y['anahtar'] !== '' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-700 dark:text-amber-400' ?>"><?= $y['anahtar'] !== '' ? 'Anahtar kayıtlı' : 'Anahtar yok' ?></span></span></label>
          <?php } ?>
        </div>
      </fieldset>

      <div data-saglayici-panel="/yonetim/bot/ayarlar/saglayici/" aria-live="polite">
        <?= gorunum_yakala('yonetim/bot-saglayici', ['s' => $saglayici, 'y' => $yapilar[$saglayici], 'hatalar' => $hatalar]) ?>
      </div>
    </div>

    <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
      <section class="<?= $kutu ?> space-y-4" aria-labelledby="ba-uretim">
        <h2 id="ba-uretim" class="kutu-baslik"><span class="kutu-ikon bg-violet-500/10 text-violet-600 dark:text-violet-400"><?= ikon('sliders-horizontal') ?></span>Üretim</h2>
        <label class="block"><span class="mb-1.5 flex items-center justify-between text-sm font-semibold"><span class="flex items-center gap-1.5"><?= ikon('thermometer', 'text-base text-brand-600') ?>Sıcaklık</span> <span class="font-mono text-muted"><?= h(number_format($sicaklik, 1, '.', '')) ?></span></span><input type="number" name="sicaklik" min="0" max="1.5" step="0.1" value="<?= h(number_format($sicaklik, 1, '.', '')) ?>" class="<?= $alan ?>"><span class="mt-1 block text-xs text-muted">0 tutarlı, 1+ yaratıcı. OpenAI gpt-5 modelleri yok sayar.</span></label>
        <label class="block"><span class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('hash', 'text-base text-brand-600') ?>En fazla belirteç</span><input type="number" name="token" min="200" max="8000" step="100" value="<?= (int) $token ?>" class="<?= $alan ?>"><span class="mt-1 block text-xs text-muted">Yanıt uzunluğu sınırı. Konu açarken en az 1500 kullanılır.</span></label>
        <button type="submit" class="btn btn-primary w-full justify-center"><?= ikon('floppy-disk') ?>Ayarları kaydet</button>
        <button type="submit" form="bot-test" class="btn btn-outline w-full justify-center text-sm"><?= ikon('plugs-connected', 'text-base') ?>Bağlantıyı test et</button>
        <p class="flex items-start gap-1 text-xs text-muted"><?= ikon('info', 'text-sm') ?><span>Test, <b>kayıtlı</b> etkin sağlayıcıyla kısa bir istek gönderir.</span></p>
      </section>
      <section class="<?= $kutu ?> space-y-2 text-sm" aria-labelledby="ba-cron">
        <h2 id="ba-cron" class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('clock') ?></span>Arka plan cron</h2>
        <p class="flex items-center gap-1 text-muted"><?= ikon('clock-counter-clockwise', 'text-sm') ?>Son çalışma: <b class="text-ink"><?= $cron_son !== '' ? h(tarih_tr($cron_son, true)) : 'hiç' ?></b></p>
        <p class="text-muted">Günlük görev ve sıradaki işler için sunucuda her 5 dakikada bir şu komutu çalıştırın:</p>
        <code class="block break-all rounded-lg bg-surface-2 p-2 font-mono text-xs">php <?= h($kokYol) ?>/kurulum/arac.php bot</code>
        <p class="text-xs text-muted">Cron yoksa site trafiği de (dakikada en çok bir görev) işleri ilerletir.</p>
      </section>
    </div>
  </form>
  <form id="bot-test" method="post" hidden><?= csrf_alani() ?><input type="hidden" name="islem" value="test"></form>
</div>
