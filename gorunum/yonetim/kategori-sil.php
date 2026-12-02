<?php
/**
 * Kategori silme onayı. Altında forum olan bölüm silinemez; gönderisi olan forumun gönderileri (taslak / silinmiş dahil)
 * seçilen başka bir foruma taşınır, sonra forum silinir.
 */
require_once __DIR__ . '/_yardimci.php';
$bolum = $k['ust_id'] === null;
$tur = $bolum ? 'bölüm' : 'forum';
?>
<div class="mx-auto max-w-xl space-y-5">
  <a href="/yonetim/kategori/<?= (int) $k['id'] ?>" class="link-arrow text-sm"><?= ikon('arrow-left') ?>Geri dön</a>
  <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6" aria-labelledby="sil-baslik">
    <div class="flex items-center gap-3">
      <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl <?= renk_sinifi($k['renk'], 'ikon') ?>"><?= ikon($k['ikon'], 'text-2xl') ?></span>
      <div class="min-w-0"><h2 id="sil-baslik" class="text-lg font-bold">"<?= h($k['ad']) ?>" <?= $bolum ? 'bölümü' : 'forumu' ?> silinsin mi?</h2><p class="font-mono text-xs text-muted">/forum/<?= h($k['slug']) ?></p></div>
    </div>

    <?php if ($alt_sayisi > 0) { ?>
    <p class="mt-5 rounded-xl bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-300" role="alert">Bu bölümün altında <b><?= $alt_sayisi ?> forum</b> var. Bölümü silmeden önce forumlarını başka bir bölüme taşıyın (forumu düzenle → Yeri) ya da silin.</p>
    <a href="/yonetim/kategoriler#k-<?= (int) $k['id'] ?>" class="btn btn-outline mt-5 w-full justify-center"><?= ikon('folder-simple') ?>Kategorilere dön</a>
    <?php } elseif ($gonderi_sayisi > 0 && !$hedefler) { ?>
    <p class="mt-5 rounded-xl bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-300" role="alert">Bu forumda <b><?= $gonderi_sayisi ?> gönderi</b> var ve taşınabileceği başka forum yok. Önce yeni bir forum oluşturun.</p>
    <a href="/yonetim/kategori/yeni" class="btn btn-outline mt-5 w-full justify-center"><?= ikon('plus') ?>Yeni forum</a>
    <?php } else { ?>
    <form method="post" class="mt-5 space-y-5">
      <?= csrf_alani() ?>
      <?php if ($hata !== '') { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert"><?= h($hata) ?></p><?php } ?>
      <?php if ($gonderi_sayisi > 0) { ?>
      <div>
        <p class="text-sm">Bu forumda <b><?= number_format($gonderi_sayisi, 0, ',', '.') ?> gönderi</b> var (taslak ve silinenler dahil). Silmeden önce hepsi seçtiğiniz foruma taşınır; yanıtları ve bağlantıları korunur.</p>
        <label for="sil-hedef" class="mb-1.5 mt-4 block text-sm font-semibold">Gönderilerin taşınacağı forum</label>
        <select id="sil-hedef" name="hedef" required class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm">
          <option value="">Forum seçin…</option>
          <?php $sonBolum = null; foreach ($hedefler as $f) { if ($sonBolum !== $f['bolum_ad']) { echo ($sonBolum !== null ? '</optgroup>' : '') . '<optgroup label="' . h($f['bolum_ad']) . '">'; $sonBolum = $f['bolum_ad']; } ?><option value="<?= (int) $f['id'] ?>"><?= h($f['ad']) ?></option><?php } echo $sonBolum !== null ? '</optgroup>' : ''; ?>
        </select>
      </div>
      <?php } else { ?>
      <p class="text-sm text-muted">Bu <?= $tur ?> boş; silmek hiçbir içeriği etkilemez.</p>
      <?php } ?>
      <div class="flex flex-col-reverse gap-2 border-t border-line pt-5 sm:flex-row sm:justify-end">
        <a href="/yonetim/kategoriler#k-<?= (int) $k['id'] ?>" class="btn btn-outline justify-center">Vazgeç</a>
        <button type="submit" class="btn justify-center bg-rose-600 text-white hover:bg-rose-700"><?= ikon('trash') ?><?= $gonderi_sayisi > 0 ? 'Gönderileri taşı ve sil' : 'Kalıcı olarak sil' ?></button>
      </div>
    </form>
    <?php } ?>
  </section>
</div>
