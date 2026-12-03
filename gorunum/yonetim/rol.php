<?php
/**
 * Rol ekle / düzenle: ad, anahtar (yalnızca yeni rolde), açıklama, rozet rengi ve gruplanmış izin listesi
 * (grup başına "tümünü seç", hazır şablonlar, canlı sayaç ve rozet önizlemesi). Yönetici rolünün izinleri kilitlidir.
 * Değişkenler: $r (düzenlenen rol ya da null), $veri, $hatalar, $uye_sayisi, $kopya
 */
require_once __DIR__ . '/_yardimci.php';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hataAlan = fn(string $a) => isset($hatalar[$a]) ? '<p id="' . $a . '-hata" class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true" aria-describedby="' . $a . '-hata"' : '';
$kilitli = $r && $r['anahtar'] === 'yonetici';
$toplamIzin = count(tum_yetkiler());
$rozetTaban = 'inline-flex items-center rounded-md px-2 py-0.5 text-xs font-bold';
$sablonlar = ['uye' => ['Üye', 'user'], 'yazar' => ['Yazar', 'pen-nib'], 'moderator' => ['Moderatör', 'shield-star']];
?>
<div class="space-y-5">
  <a href="/yonetim/roller<?= $r ? '#rol-' . (int) $r['id'] : '' ?>" class="link-arrow text-sm"><?= ikon('arrow-left') ?>Roller</a>
  <form method="post" class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_320px]" data-rol-form novalidate>
    <?= csrf_alani() ?>
    <div class="space-y-6">
      <section class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6" aria-labelledby="r-genel">
        <h2 id="r-genel" class="flex items-center gap-2 font-bold"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><?= ikon('sliders-horizontal', 'text-base') ?></span>Genel</h2>
        <?php if ($kopya) { ?><p class="flex items-center gap-2 rounded-xl bg-sky-500/10 px-4 py-3 text-sm font-medium text-sky-800 dark:text-sky-300"><?= ikon('copy', 'text-lg') ?>İzinler “<?= h($kopya['ad']) ?>” rolünden kopyalandı.</p><?php } ?>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
          <div>
            <label for="r-ad" class="mb-1.5 block text-sm font-semibold">Rol adı</label>
            <input id="r-ad" name="ad" value="<?= h($veri['ad']) ?>" maxlength="60" required class="<?= $alan ?>"<?= $aria('ad') ?> data-rol-ad>
            <?= $hataAlan('ad') ?>
          </div>
          <div>
            <label for="r-anahtar" class="mb-1.5 block text-sm font-semibold">Anahtar</label>
            <?php if ($r) { ?>
            <input id="r-anahtar" value="<?= h($r['anahtar']) ?>" readonly class="<?= $alan ?> bg-surface-2 font-mono text-muted">
            <p class="mt-1.5 text-xs text-muted">Anahtar oluşturulduktan sonra değişmez (API’de ve kayıtlarda kullanılır).</p>
            <?php } else { ?>
            <input id="r-anahtar" name="anahtar" value="<?= h(girdi('anahtar')) ?>" maxlength="30" placeholder="addan otomatik" pattern="[a-z][a-z0-9_]{1,29}" class="<?= $alan ?> font-mono"<?= $aria('anahtar') ?>>
            <?= $hataAlan('anahtar') ?>
            <p class="mt-1.5 text-xs text-muted">Küçük harf, rakam ve alt çizgi. Boş bırakırsanız addan üretilir.</p>
            <?php } ?>
          </div>
        </div>
        <div>
          <label for="r-aciklama" class="mb-1.5 block text-sm font-semibold">Açıklama</label>
          <textarea id="r-aciklama" name="aciklama" rows="2" maxlength="255" class="w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm" placeholder="Bu rol ne için? (ör. Destek ekibi, Editör)"><?= h($veri['aciklama']) ?></textarea>
        </div>
        <fieldset>
          <legend class="mb-2 text-sm font-semibold">Rozet rengi</legend>
          <div class="flex flex-wrap gap-2">
            <?php foreach (ROL_RENKLERI as $rk => [$rkAd, $rkSinif, $rkNokta]) { ?>
            <label class="cursor-pointer"><input type="radio" name="renk" value="<?= $rk ?>" class="peer sr-only"<?= $veri['renk'] === $rk ? ' checked' : '' ?> data-sinif="<?= h($rkSinif) ?>"><span class="flex items-center gap-2 rounded-xl border border-line px-2.5 py-2 text-xs font-semibold transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:ring-1 peer-checked:ring-brand-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><span class="h-3.5 w-3.5 shrink-0 rounded-full <?= $rkNokta ?>"></span><?= h($rkAd) ?></span></label>
            <?php } ?>
          </div>
        </fieldset>
      </section>

      <section class="rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="r-izinler">
        <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
          <div>
            <h2 id="r-izinler" class="flex items-center gap-2 font-bold"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><?= ikon('key', 'text-base') ?></span>İzinler</h2>
            <p class="mt-1 text-xs text-muted"><?= $kilitli ? 'Yönetici rolü her zaman tüm izinlere sahiptir; kilitlenmeyi önlemek için değiştirilemez.' : 'İşaretlediğiniz izinler bu roldeki üyelere kaydettiğiniz anda uygulanır.' ?></p>
          </div>
          <?php if (!$kilitli) { ?>
          <div class="flex flex-wrap items-center gap-1.5 text-xs">
            <span class="inline-flex items-center gap-1 font-semibold text-muted"><?= ikon('magic-wand') ?>Şablon:</span>
            <?php foreach ($sablonlar as $s => [$sAd, $sIkon]) { ?><button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-line px-2.5 py-1.5 font-semibold hover:bg-surface-2" data-izin-sablon="<?= h(json_encode(rol_bilgi($s)['yetkiler'])) ?>"><?= ikon($sIkon, 'text-sm text-muted') ?><?= h(rol_bilgi($s)['ad'] ?: $sAd) ?></button><?php } ?>
            <button type="button" class="inline-flex items-center gap-1.5 rounded-lg border border-line px-2.5 py-1.5 font-semibold text-muted hover:bg-surface-2" data-izin-sablon="[]"><?= ikon('x', 'text-sm') ?>Hiçbiri</button>
          </div>
          <?php } ?>
        </div>
        <div class="divide-y divide-line">
          <?php foreach (YETKI_GRUPLARI as $grup => [$grupAd, $grupIkon, $izinler]) { ?>
          <fieldset class="px-5 py-5 sm:px-6" data-izin-grup="<?= $grup ?>">
            <div class="mb-3 flex items-center justify-between gap-3">
              <legend class="flex items-center gap-2 font-bold"><span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><?= ikon($grupIkon, 'text-base') ?></span><?= h($grupAd) ?><span class="rounded-full bg-surface-2 px-2 py-0.5 text-[11px] font-bold text-muted" data-izin-grup-sayac></span></legend>
              <?php if (!$kilitli) { ?><button type="button" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-300" data-izin-grup-dugme>Tümünü seç</button><?php } ?>
            </div>
            <?php if ($grup === 'yonetim') { ?><p class="mb-3 text-xs text-muted">Bu gruptaki izinler “Yönetim paneline giriş” olmadan çalışmaz; birini seçince o da seçilir.</p><?php } ?>
            <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
              <?php foreach ($izinler as $izin => [$izinAd, $izinAciklama, $izinIkon]) { $secili = in_array($izin, $veri['yetkiler'], true); ?>
              <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-3 transition-colors hover:bg-surface-2/60 has-[:checked]:border-brand-500/60 has-[:checked]:bg-brand-50/60 dark:has-[:checked]:bg-brand-500/5<?= $kilitli ? ' cursor-default' : '' ?>">
                <input type="checkbox" name="yetkiler[]" value="<?= h($izin) ?>" class="mt-1.5 h-5 w-5 shrink-0 rounded border-line text-brand-600 focus:ring-brand-500"<?= $secili ? ' checked' : '' ?><?= $kilitli ? ' disabled' : '' ?><?= $izin === 'panel' ? ' data-izin-panel' : '' ?>>
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-muted"><?= ikon($izinIkon, 'text-base') ?></span>
                <span class="min-w-0"><span class="block text-sm font-semibold"><?= h($izinAd) ?></span><span class="block text-xs text-muted"><?= h($izinAciklama) ?></span></span>
              </label>
              <?php } ?>
            </div>
          </fieldset>
          <?php } ?>
        </div>
      </section>
    </div>

    <div class="space-y-6 xl:sticky xl:top-24 xl:self-start">
      <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm" aria-labelledby="r-ozet">
        <h2 id="r-ozet" class="flex items-center gap-1.5 text-sm font-bold text-muted"><?= ikon('eye', 'text-base') ?>Önizleme</h2>
        <div class="mt-3 flex items-center gap-3 rounded-xl bg-surface-2/60 p-3">
          <img src="<?= h(avatar_url($u)) ?>" alt="<?= h(avatar_alt($u)) ?>" width="40" height="40" class="h-10 w-10 rounded-full object-cover">
          <div class="min-w-0"><p class="truncate text-sm font-bold"><?= h(gorunen_ad($u)) ?></p><span class="<?= $rozetTaban ?> <?= (ROL_RENKLERI[$veri['renk']] ?? ROL_RENKLERI['slate'])[1] ?>" data-rol-rozet data-taban="<?= h($rozetTaban) ?>"><?= h($veri['ad'] !== '' ? $veri['ad'] : 'Rol adı') ?></span></div>
        </div>
        <dl class="mt-4 space-y-2.5 text-sm">
          <div class="flex items-center justify-between gap-4"><dt class="flex items-center gap-1.5 text-muted"><?= ikon('key') ?>Seçili izin</dt><dd class="font-bold"><span data-izin-sayac><?= count($veri['yetkiler']) ?></span> / <?= $toplamIzin ?></dd></div>
          <?php if ($r) { ?>
          <div class="flex items-center justify-between gap-4"><dt class="flex items-center gap-1.5 text-muted"><?= ikon('users') ?>Bu roldeki üyeler</dt><dd class="font-bold"><a href="/yonetim/uyeler?rol=<?= h(urlencode($r['anahtar'])) ?>" class="hover:text-brand-600"><?= number_format($uye_sayisi, 0, ',', '.') ?></a></dd></div>
          <div class="flex items-center justify-between gap-4"><dt class="flex items-center gap-1.5 text-muted"><?= ikon('tag-simple') ?>Tür</dt><dd class="font-bold"><?= (int) $r['sistem'] === 1 ? 'Yerleşik' : 'Özel' ?></dd></div>
          <?php } ?>
        </dl>
        <button type="submit" class="btn btn-primary mt-5 w-full justify-center"><?= ikon('floppy-disk') ?><?= $r ? 'Değişiklikleri kaydet' : 'Rolü oluştur' ?></button>
        <?php if ($r && (int) $r['sistem'] !== 1) { ?><a href="/yonetim/rol/<?= (int) $r['id'] ?>/sil" class="mt-2 flex h-10 items-center justify-center gap-1.5 rounded-xl text-sm font-semibold text-rose-700 hover:bg-rose-500/10 dark:text-rose-400"><?= ikon('trash') ?>Rolü sil</a><?php } ?>
      </section>
      <section class="rounded-2xl border border-line bg-surface p-5 text-sm text-muted shadow-sm">
        <h2 class="flex items-center gap-2 font-bold text-ink"><?= ikon('info', 'text-lg text-brand-600') ?>Bilmeniz gerekenler</h2>
        <ul class="mt-3 list-disc space-y-1.5 pl-5">
          <li>Konu sahibi, kendi konusunda her zaman çözüm seçebilir.</li>
          <li>Yönetici rolünü yalnızca yöneticiler verebilir ya da kaldırabilir.</li>
          <li>Yerleşik roller silinemez; özel rol silinince üyeleri seçtiğiniz role taşınır.</li>
        </ul>
      </section>
    </div>
  </form>
</div>
