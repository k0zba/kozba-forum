<?php
/**
 * Roller: rol kartları (üye sayısı, izin oranı, düzenle / kopyala / sil) ve tüm rollerin izin karşılaştırma tablosu.
 * Değişkenler: $roller (anahtar => satır), $sayilar (anahtar => üye sayısı)
 */
require_once __DIR__ . '/_yardimci.php';
$toplamIzin = count(tum_yetkiler());
$kucuk = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold transition-colors';
?>
<div class="space-y-6">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <p class="max-w-2xl text-sm text-muted">Her üyenin bir rolü vardır; rolün izinleri üyenin sitede ve yönetim panelinde neler yapabileceğini belirler. Değişiklikler o roldeki herkese hemen uygulanır. Yönetici rolü her zaman tüm izinlere sahiptir.</p>
    <a href="/yonetim/rol/yeni" class="btn btn-primary shrink-0 justify-center"><?= ikon('plus') ?>Yeni rol</a>
  </div>

  <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-3">
    <?php foreach ($roller as $anahtar => $r) {
        $n = count($r['yetkiler']);
        $oran = $toplamIzin ? (int) round($n / $toplamIzin * 100) : 0;
        $renk = ROL_RENKLERI[$r['renk']] ?? ROL_RENKLERI['slate'];
        $uyeSay = $sayilar[$anahtar] ?? 0; ?>
    <li id="rol-<?= (int) $r['id'] ?>" class="flex scroll-mt-24 flex-col rounded-2xl border border-line bg-surface shadow-sm">
      <div class="flex items-start gap-3 p-5">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl <?= $renk[1] ?>"><?= ikon($anahtar === 'yonetici' ? 'crown-simple' : ($anahtar === 'uye' ? 'user' : 'identification-badge'), 'text-xl') ?></span>
        <div class="min-w-0 flex-1">
          <h2 class="flex flex-wrap items-center gap-2 font-bold"><?= h($r['ad']) ?><?php if ((int) $r['sistem'] === 1) { ?><span class="rounded-md bg-surface-2 px-1.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-muted">Yerleşik</span><?php } else { ?><span class="rounded-md bg-teal-500/10 px-1.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-teal-700 dark:text-teal-400">Özel</span><?php } ?></h2>
          <p class="mt-0.5 font-mono text-[11px] text-muted"><?= h($anahtar) ?></p>
          <?php if ($r['aciklama'] !== '') { ?><p class="mt-2 text-sm text-muted"><?= h($r['aciklama']) ?></p><?php } ?>
        </div>
      </div>
      <div class="mt-auto space-y-4 px-5 pb-5">
        <div>
          <div class="flex items-center justify-between text-xs"><span class="inline-flex items-center gap-1 font-semibold text-muted"><?= ikon('key') ?>İzinler</span><span class="font-bold"><?= $n ?> / <?= $toplamIzin ?></span></div>
          <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-2" role="img" aria-label="<?= $toplamIzin ?> izinden <?= $n ?> tanesi açık"><div class="h-full rounded-full <?= $renk[2] ?>" style="width: <?= $oran ?>%"></div></div>
        </div>
        <a href="/yonetim/uyeler?rol=<?= h(urlencode($anahtar)) ?>" class="flex items-center gap-2 rounded-xl bg-surface-2/70 px-3 py-2 text-sm font-semibold hover:bg-surface-2"><?= ikon('users', 'text-base text-muted') ?><span class="flex-1"><?= number_format($uyeSay, 0, ',', '.') ?> üye</span><?= ikon('caret-right', 'text-sm text-muted') ?></a>
      </div>
      <div class="flex flex-wrap gap-1.5 border-t border-line px-4 py-3">
        <a href="/yonetim/rol/<?= (int) $r['id'] ?>" class="<?= $kucuk ?> bg-brand-50 text-brand-700 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-300"><?= ikon('pencil-simple') ?><?= $anahtar === 'yonetici' ? 'Görüntüle' : 'İzinleri düzenle' ?></a>
        <a href="/yonetim/rol/yeni?kopya=<?= h(urlencode($anahtar)) ?>" class="<?= $kucuk ?> text-muted hover:bg-surface-2 hover:text-ink"><?= ikon('copy') ?>Kopyala</a>
        <?php if ((int) $r['sistem'] !== 1) { ?><a href="/yonetim/rol/<?= (int) $r['id'] ?>/sil" class="<?= $kucuk ?> ml-auto text-rose-700 hover:bg-rose-500/10 dark:text-rose-400"><?= ikon('trash') ?>Sil</a><?php } ?>
      </div>
    </li>
    <?php } ?>
  </ul>

  <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="izin-tablosu">
    <div class="border-b border-line px-5 py-4">
      <h2 id="izin-tablosu" class="flex items-center gap-2 font-bold"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><?= ikon('table', 'text-base') ?></span>İzin karşılaştırması</h2>
      <p class="mt-0.5 text-xs text-muted">Hangi rolün neler yapabildiğini tek bakışta görün. Değiştirmek için rolün “İzinleri düzenle” düğmesini kullanın.</p>
    </div>
    <div class="relative overflow-x-auto">
      <table class="w-full min-w-[640px] text-sm">
        <thead>
          <tr class="border-b border-line bg-surface-2/60 text-left">
            <th scope="col" class="sticky left-0 z-10 bg-surface-2 px-5 py-3 font-semibold"><span class="inline-flex items-center gap-2"><?= ikon('key', 'text-base text-muted') ?>İzin</span></th>
            <?php foreach ($roller as $anahtar => $r) { ?><th scope="col" class="px-3 py-3 text-center"><a href="/yonetim/rol/<?= (int) $r['id'] ?>" class="inline-flex items-center whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-bold hover:underline <?= (ROL_RENKLERI[$r['renk']] ?? ROL_RENKLERI['slate'])[1] ?>"><?= h($r['ad']) ?></a></th><?php } ?>
          </tr>
        </thead>
        <?php foreach (YETKI_GRUPLARI as [$grupAd, $grupIkon, $izinler]) { ?>
        <tbody class="border-b border-line last:border-b-0">
          <tr><th scope="colgroup" colspan="<?= count($roller) + 1 ?>" class="bg-surface px-5 pb-1 pt-4 text-left text-xs font-bold uppercase tracking-wider text-muted"><span class="inline-flex items-center gap-1.5"><?= ikon($grupIkon, 'text-sm') ?><?= h($grupAd) ?></span></th></tr>
          <?php foreach ($izinler as $izin => [$izinAd, $izinAciklama, $izinIkon]) { ?>
          <tr class="hover:bg-surface-2/40">
            <th scope="row" class="sticky left-0 z-10 bg-surface px-5 py-2 text-left font-medium" title="<?= h($izinAciklama) ?>"><span class="inline-flex items-center gap-2"><?= ikon($izinIkon, 'text-base text-muted') ?><?= h($izinAd) ?></span></th>
            <?php foreach ($roller as $r) { $var = in_array($izin, $r['yetkiler'], true); ?>
            <td class="px-3 py-2 text-center"><?= $var ? ikon('check-circle', 'text-lg text-emerald-600 dark:text-emerald-400') : ikon('minus', 'text-base text-muted/50') ?><span class="sr-only"><?= $var ? 'Var' : 'Yok' ?></span></td>
            <?php } ?>
          </tr>
          <?php } ?>
        </tbody>
        <?php } ?>
        <tbody>
          <tr class="bg-surface-2/40">
            <th scope="row" class="sticky left-0 z-10 bg-surface-2 px-5 py-2 text-left font-medium"><span class="inline-flex items-center gap-2"><?= ikon('identification-badge', 'text-base text-muted') ?>Rolleri yönetme</span></th>
            <?php foreach ($roller as $anahtar => $r) { ?><td class="px-3 py-2 text-center"><?= $anahtar === 'yonetici' ? ikon('check-circle', 'text-lg text-emerald-600 dark:text-emerald-400') . '<span class="sr-only">Var</span>' : ikon('minus', 'text-base text-muted/50') . '<span class="sr-only">Yok</span>' ?></td><?php } ?>
          </tr>
        </tbody>
      </table>
    </div>
    <p class="border-t border-line px-5 py-3 text-xs text-muted"><?= ikon('info', 'align-[-2px]') ?> Rolleri yönetme yalnızca Yönetici rolüne açıktır; izin dağıtma yetkisi başka role devredilemez.</p>
  </section>
</div>
