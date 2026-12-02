<?php
/**
 * Özel rolü silme onayı: roldeki üyeler seçilen role taşınır. Değişkenler: $r, $hedefler, $uye_sayisi, $hata
 */
require_once __DIR__ . '/_yardimci.php';
?>
<div class="mx-auto max-w-xl space-y-5">
  <a href="/yonetim/rol/<?= (int) $r['id'] ?>" class="link-arrow text-sm"><?= ikon('arrow-left') ?><?= h($r['ad']) ?></a>
  <form method="post" class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
    <?= csrf_alani() ?>
    <div class="flex items-start gap-3">
      <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-rose-500/10 text-rose-600"><?= ikon('trash', 'text-xl') ?></span>
      <div>
        <h2 class="font-bold">“<?= h($r['ad']) ?>” rolü silinsin mi?</h2>
        <p class="mt-1 text-sm text-muted"><?= $uye_sayisi ? 'Bu rolde ' . number_format($uye_sayisi, 0, ',', '.') . ' üye var. Silmeden önce taşınacakları rolü seçin.' : 'Bu rolde üye yok.' ?> Bu işlem geri alınamaz; ancak rolü yeniden oluşturabilirsiniz.</p>
      </div>
    </div>
    <?php if ($hata !== '') { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert"><?= h($hata) ?></p><?php } ?>
    <div>
      <label for="rs-hedef" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('arrows-left-right', 'text-base text-muted') ?>Üyeler şu role taşınsın</label>
      <select id="rs-hedef" name="hedef" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-base sm:text-sm">
        <?php foreach ($hedefler as $anahtar => $x) { ?><option value="<?= h($anahtar) ?>"<?= $anahtar === 'uye' ? ' selected' : '' ?>><?= h($x['ad']) ?></option><?php } ?>
      </select>
    </div>
    <div class="flex flex-wrap justify-end gap-2">
      <a href="/yonetim/rol/<?= (int) $r['id'] ?>" class="btn btn-outline">Vazgeç</a>
      <button type="submit" class="btn bg-rose-600 text-white hover:bg-rose-700"><?= ikon('trash') ?>Rolü sil</button>
    </div>
  </form>
</div>
