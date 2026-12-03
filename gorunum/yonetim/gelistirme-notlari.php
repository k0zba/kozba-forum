<?php
/** Geliştirme notları yönetimi: not formu (ekle / düzenle) ve not listesi. Değişkenler: $veri, $hatalar, $notlar */
require_once __DIR__ . '/_yardimci.php';
$alan = 'w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hataAlan = fn(string $a) => isset($hatalar[$a]) ? '<p id="not-' . $a . '-hata" class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true" aria-describedby="not-' . $a . '-hata"' : '';
$duzenleniyor = (int) $veri['id'] > 0;
?>
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
  <form method="post" action="/yonetim/gelistirme-notlari" class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6" aria-labelledby="not-form-b">
    <?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $veri['id'] ?>">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h2 id="not-form-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon($duzenleniyor ? 'pencil-simple' : 'plus') ?></span><?= $duzenleniyor ? 'Notu düzenle' : 'Yeni geliştirme notu' ?></h2>
      <a href="/gelistirme-notlari" class="link-arrow text-sm" target="_blank" rel="noopener">Sayfayı görüntüle <?= ikon('arrow-square-out') ?></a>
    </div>
    <div class="grid gap-4 sm:grid-cols-[11rem_minmax(0,1fr)]">
      <div>
        <label for="not-tarih" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('calendar-blank', 'text-base text-muted') ?>Tarih</label>
        <input id="not-tarih" type="date" name="tarih" value="<?= h($veri['tarih']) ?>" required class="<?= $alan ?>"<?= $aria('tarih') ?>>
        <?= $hataAlan('tarih') ?>
      </div>
      <div>
        <label for="not-baslik" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('text-t', 'text-base text-muted') ?>Başlık</label>
        <input id="not-baslik" name="baslik" value="<?= h($veri['baslik']) ?>" maxlength="190" required placeholder="ör. Temiz adresler ve blog kategorileri" class="<?= $alan ?>"<?= $aria('baslik') ?>>
        <?= $hataAlan('baslik') ?>
      </div>
    </div>
    <div>
      <label for="not-icerik" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('text-align-left', 'text-base text-muted') ?>Not (Markdown)</label>
      <textarea id="not-icerik" name="icerik" rows="14" maxlength="20000" required placeholder="- Yeni özellik…&#10;- Düzeltme…" class="<?= $alan ?> font-mono !text-sm leading-relaxed"<?= $aria('icerik') ?>><?= h($veri['icerik']) ?></textarea>
      <?= $hataAlan('icerik') ?>
      <p class="mt-1.5 flex items-center gap-1.5 text-xs text-muted"><?= ikon('info') ?>Liste için satır başına "- " yazın; **kalın**, `kod` ve bağlantı kullanılabilir.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?><?= $duzenleniyor ? 'Değişiklikleri kaydet' : 'Notu ekle' ?></button>
      <?php if ($duzenleniyor) { ?><a href="/yonetim/gelistirme-notlari" class="btn btn-outline"><?= ikon('x') ?>Vazgeç</a><?php } ?>
    </div>
  </form>

  <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm" aria-labelledby="not-liste-b">
    <h2 id="not-liste-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('notebook') ?></span>Notlar <span class="text-sm font-semibold text-muted">(<?= count($notlar) ?>)</span></h2>
    <?php if (!$notlar) { ?><p class="mt-3 text-sm text-muted">Henüz not yok.</p><?php } else { ?>
    <ul class="mt-3 divide-y divide-line">
      <?php foreach ($notlar as $n) { ?>
      <li class="flex items-start gap-3 py-3">
        <div class="min-w-0 flex-1">
          <p class="truncate text-sm font-semibold"><?= h($n['baslik']) ?></p>
          <p class="mt-0.5 flex items-center gap-1 text-xs text-muted"><?= ikon('calendar-blank') ?><?= h(tarih_tr($n['tarih'])) ?></p>
        </div>
        <a href="<?= h(url('/yonetim/gelistirme-notlari', ['duzenle' => $n['id']])) ?>" class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-ink" title="Düzenle" aria-label="Düzenle: <?= h($n['baslik']) ?>"><?= ikon('pencil-simple') ?></a>
        <form method="post" action="/yonetim/gelistirme-notlari" data-onay="Bu not silinsin mi?">
          <?= csrf_alani() ?><input type="hidden" name="islem" value="sil"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
          <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-rose-500/10 hover:text-rose-600" title="Sil" aria-label="Sil: <?= h($n['baslik']) ?>"><?= ikon('trash') ?></button>
        </form>
      </li>
      <?php } ?>
    </ul>
    <?php } ?>
  </section>
</div>
