<?php
/**
 * Menüler: üst menü (masaüstü başlık + mobil çekmece) ve alt bilgi sütunları. Satır ekleme / silme / sıralama yonetim.js'de;
 * şablon satırlarındaki __i__ (satır) ve __c__ (sütun) yer tutucuları eklenirken benzersiz sayılarla değiştirilir.
 * Değişkenler: $ust, $alt, $hatalar
 */
require_once __DIR__ . '/_yardimci.php';
$alanS = 'h-10 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$hataS = 'border-rose-400 dark:border-rose-500';
$kutuS = 'group scroll-mt-24 rounded-2xl border border-line bg-surface shadow-sm';
$dugmeS = 'inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted transition-colors hover:bg-surface-2 hover:text-ink';
$hataMetni = fn(string $k) => isset($hatalar[$k]) ? '<p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$k]) . '</p>' : '';
$aria = fn(string $k) => isset($hatalar[$k]) ? ' aria-invalid="true"' : '';
$secenekler = function (array $liste, string $secili): string {
    $s = '';
    foreach ($liste as $d => $ad) {
        $s .= '<option value="' . h($d) . '"' . ((string) $d === $secili ? ' selected' : '') . '>' . h($ad) . '</option>';
    }
    return $s;
};
$ikonSecenek = array_combine(MENU_IKONLARI, MENU_IKONLARI);
$kontroller = fn(string $ad) => '<div class="flex shrink-0 items-center gap-0.5"><button type="button" class="' . $dugmeS . '" data-menu-tasi="-1" aria-label="' . h($ad) . ' yukarı taşı" title="Yukarı">' . ikon('caret-up', 'text-base') . '</button><button type="button" class="' . $dugmeS . '" data-menu-tasi="1" aria-label="' . h($ad) . ' aşağı taşı" title="Aşağı">' . ikon('caret-down', 'text-base') . '</button><button type="button" class="' . $dugmeS . ' hover:!bg-rose-500/10 hover:!text-rose-600" data-menu-sil aria-label="' . h($ad) . ' kaldır" title="Kaldır">' . ikon('trash', 'text-base') . '</button></div>';

/* Üst menü satırı */
$ustSatir = function (array $o, string $i) use ($alanS, $hataS, $hataMetni, $aria, $secenekler, $ikonSecenek, $kontroller, $hatalar): string {
    $k = 'ust.' . $i;
    $ad = 'ust[' . $i . ']';
    $forum = $o['tur'] === 'forumlar';
    ob_start(); ?>
<li class="rounded-2xl border border-line bg-surface-2/40 p-3 sm:p-4" data-menu-satir data-tur="<?= $forum ? 'forumlar' : 'baglanti' ?>">
  <input type="hidden" name="<?= $ad ?>[tur]" value="<?= $forum ? 'forumlar' : 'baglanti' ?>">
  <div class="mb-3 flex items-center gap-2.5">
    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-600/10 text-brand-600" data-ikon-onizleme><?= ikon($o['ikon'], 'text-lg') ?></span>
    <span class="min-w-0 flex-1"><span class="block truncate text-sm font-bold" data-satir-baslik><?= h($o['ad'] !== '' ? $o['ad'] : 'Yeni bağlantı') ?></span><span class="block text-xs text-muted"><?= $forum ? 'Açılır menü · tüm forumları listeler' : 'Bağlantı' ?></span></span>
    <?= $kontroller('Öğeyi') ?>
  </div>
  <div class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)_10rem_11rem]">
    <div><label class="mb-1 block text-xs font-semibold text-muted" for="m-<?= $i ?>-ad">Metin</label><input id="m-<?= $i ?>-ad" name="<?= $ad ?>[ad]" value="<?= h($o['ad']) ?>" maxlength="<?= MENU_UST_AD_EN_UZUN ?>" required class="<?= $alanS ?> <?= isset($hatalar[$k . '.ad']) ? $hataS : '' ?>"<?= $aria($k . '.ad') ?> data-satir-ad><?= $hataMetni($k . '.ad') ?></div>
    <?php if ($forum) { ?>
    <div><p class="mb-1 text-xs font-semibold text-muted">Adres</p><p class="flex h-10 items-center truncate rounded-xl border border-dashed border-line px-3 text-sm text-muted">Forum listesi (otomatik)</p></div>
    <?php } else { ?>
    <div><label class="mb-1 block text-xs font-semibold text-muted" for="m-<?= $i ?>-adres">Adres</label><input id="m-<?= $i ?>-adres" name="<?= $ad ?>[adres]" value="<?= h($o['adres']) ?>" maxlength="255" required placeholder="/sayfa ya da https://…" class="<?= $alanS ?> font-mono <?= isset($hatalar[$k . '.adres']) ? $hataS : '' ?>"<?= $aria($k . '.adres') ?>><?= $hataMetni($k . '.adres') ?></div>
    <?php } ?>
    <div><label class="mb-1 block text-xs font-semibold text-muted" for="m-<?= $i ?>-ikon">Mobil ikon</label><select id="m-<?= $i ?>-ikon" name="<?= $ad ?>[ikon]" class="<?= $alanS ?>" data-ikon-sec><?= $secenekler($ikonSecenek, $o['ikon']) ?></select></div>
    <div><label class="mb-1 block text-xs font-semibold text-muted" for="m-<?= $i ?>-gor">Kimler görsün</label><select id="m-<?= $i ?>-gor" name="<?= $ad ?>[gorunurluk]" class="<?= $alanS ?>"><?= $secenekler(MENU_GORUNURLUK, $o['gorunurluk']) ?></select></div>
  </div>
  <?php if (!$forum) { ?><label class="mt-3 inline-flex cursor-pointer items-center gap-2 text-sm"><input type="checkbox" name="<?= $ad ?>[yeni_sekme]" value="1" class="h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-500"<?= $o['yeni_sekme'] ? ' checked' : '' ?>>Yeni sekmede aç</label><?php } ?>
</li>
<?php return (string) ob_get_clean();
};

/* Alt bilgi bağlantı satırı */
$altSatir = function (array $o, string $c, string $i) use ($alanS, $hataS, $hataMetni, $aria, $secenekler, $kontroller, $hatalar): string {
    $k = 'alt.' . $c . '.' . $i;
    $ad = 'alt[' . $c . '][b][' . $i . ']';
    ob_start(); ?>
<li class="rounded-xl border border-line bg-surface p-2.5" data-menu-satir>
  <div class="flex items-start gap-2">
    <div class="grid min-w-0 flex-1 gap-2 sm:grid-cols-2 2xl:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)_10rem_auto] sm:items-start">
      <div><label class="sr-only" for="f-<?= $c ?>-<?= $i ?>-ad">Bağlantı metni</label><input id="f-<?= $c ?>-<?= $i ?>-ad" name="<?= $ad ?>[ad]" value="<?= h($o['ad']) ?>" maxlength="40" required placeholder="Bağlantı metni" class="<?= $alanS ?> font-semibold <?= isset($hatalar[$k . '.ad']) ? $hataS : '' ?>"<?= $aria($k . '.ad') ?>><?= $hataMetni($k . '.ad') ?></div>
      <div><label class="sr-only" for="f-<?= $c ?>-<?= $i ?>-adres">Adres</label><input id="f-<?= $c ?>-<?= $i ?>-adres" name="<?= $ad ?>[adres]" value="<?= h($o['adres']) ?>" maxlength="255" required placeholder="/sayfa ya da https://…" class="<?= $alanS ?> font-mono <?= isset($hatalar[$k . '.adres']) ? $hataS : '' ?>"<?= $aria($k . '.adres') ?>><?= $hataMetni($k . '.adres') ?></div>
      <div class="flex flex-wrap items-center gap-x-4 gap-y-1 sm:col-span-2 2xl:contents">
        <div class="min-w-[9rem] flex-1"><label class="sr-only" for="f-<?= $c ?>-<?= $i ?>-gor">Kimler görsün</label><select id="f-<?= $c ?>-<?= $i ?>-gor" name="<?= $ad ?>[gorunurluk]" class="<?= $alanS ?>"><?= $secenekler(MENU_GORUNURLUK, $o['gorunurluk']) ?></select></div>
        <label class="inline-flex h-10 shrink-0 cursor-pointer items-center gap-2 whitespace-nowrap text-sm" title="Yeni sekmede aç"><input type="checkbox" name="<?= $ad ?>[yeni_sekme]" value="1" class="h-4 w-4 rounded border-line text-brand-600 focus:ring-brand-500"<?= $o['yeni_sekme'] ? ' checked' : '' ?>>Yeni sekme</label>
      </div>
    </div>
    <?= str_replace('flex shrink-0 items-center gap-0.5', 'flex shrink-0 flex-col items-center gap-0.5 2xl:flex-row 2xl:pt-1', $kontroller('Bağlantıyı')) ?>
  </div>
</li>
<?php return (string) ob_get_clean();
};

/* Alt bilgi sütunu */
$altSutun = function (array $s, string $c) use ($alanS, $hataS, $hataMetni, $aria, $altSatir, $hatalar): string {
    $k = 'alt.' . $c . '.baslik';
    ob_start(); ?>
<li class="flex flex-col rounded-2xl border border-line bg-surface-2/40 p-3 sm:p-4" data-menu-sutun data-sutun="<?= $c ?>">
  <div class="mb-3 flex items-start gap-2">
    <div class="min-w-0 flex-1 md:max-w-sm"><label class="mb-1 block text-xs font-semibold text-muted" for="f-<?= $c ?>-baslik">Sütun başlığı</label><input id="f-<?= $c ?>-baslik" name="alt[<?= $c ?>][baslik]" value="<?= h($s['baslik']) ?>" maxlength="40" required placeholder="ör. Topluluk" class="<?= $alanS ?> font-bold <?= isset($hatalar[$k]) ? $hataS : '' ?>"<?= $aria($k) ?>><?= $hataMetni($k) ?></div>
    <div class="ml-auto mt-5 flex shrink-0 items-center gap-0.5">
      <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted transition-colors hover:bg-surface-2 hover:text-ink" data-menu-tasi="-1" aria-label="Sütunu yukarı / sola taşı" title="Öne al"><?= ikon('caret-up', 'text-base') ?></button>
      <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted transition-colors hover:bg-surface-2 hover:text-ink" data-menu-tasi="1" aria-label="Sütunu aşağı / sağa taşı" title="Arkaya al"><?= ikon('caret-down', 'text-base') ?></button>
      <button type="button" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted transition-colors hover:bg-rose-500/10 hover:text-rose-600" data-menu-sil data-onay-metni="Bu sütun ve içindeki bağlantılar kaldırılsın mı?" aria-label="Sütunu kaldır" title="Sütunu kaldır"><?= ikon('trash', 'text-base') ?></button>
    </div>
  </div>
  <ol class="space-y-2" data-menu-liste data-en-cok="<?= MENU_ALT_BAGLANTI_EN_COK ?>">
    <?php foreach ($s['baglantilar'] as $bi => $bo) { echo $altSatir($bo, $c, (string) $bi); } ?>
  </ol>
  <button type="button" class="mt-3 inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-dashed border-line text-sm font-semibold text-muted transition-colors hover:border-brand-500 hover:text-brand-600" data-menu-ekle="alt-baglanti"><?= ikon('plus', 'text-base') ?>Bağlantı ekle</button>
</li>
<?php return (string) ob_get_clean();
};

$bosBaglanti = ['tur' => 'baglanti', 'ad' => '', 'adres' => '', 'ikon' => 'link-simple', 'gorunurluk' => 'herkes', 'yeni_sekme' => false];
$forumVar = (bool) array_filter($ust, fn($o) => $o['tur'] === 'forumlar');
$ozel = menu_ozel_mi();
?>
<div class="space-y-5">
  <?php if ($hatalar) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">Kaydedilmedi: işaretli alanları düzeltin.<?php foreach (['ust', 'alt'] as $gk) { if (isset($hatalar[$gk])) { echo ' ' . h($hatalar[$gk]); } } ?></p><?php } ?>

  <form method="post" class="grid grid-cols-1 gap-6 2xl:grid-cols-[minmax(0,1fr)_300px]" data-menu-form novalidate>
    <?= csrf_alani() ?>
    <input type="hidden" name="islem" value="kaydet">
    <div class="min-w-0 space-y-6">
      <details id="ust-menu" class="<?= $kutuS ?>" data-katlanir="menu-ust" open>
        <summary class="flex cursor-pointer list-none items-start gap-3 rounded-2xl p-4 sm:p-6 [&::-webkit-details-marker]:hidden">
          <div class="min-w-0 flex-1"><h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('list') ?></span>Üst menü (header)</h2><p class="mt-1 text-sm text-muted">Masaüstünde başlıktaki menü, mobilde soldan açılan çekmece. Sıra burada nasılsa sitede de öyle. En fazla <?= MENU_UST_EN_COK ?> öğe.</p></div>
          <span class="mt-1 shrink-0 rounded-full bg-surface-2 px-2.5 py-1 text-xs font-bold text-muted"><span data-menu-sayac="ust"><?= count($ust) ?></span>/<?= MENU_UST_EN_COK ?></span>
          <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-muted transition-transform group-open:rotate-180" aria-hidden="true"><?= ikon('caret-down', 'text-base') ?></span>
        </summary>
        <div class="space-y-5 border-t border-line p-4 sm:p-6">
        <ol class="space-y-3" data-menu-liste="ust" data-en-cok="<?= MENU_UST_EN_COK ?>">
          <?php foreach ($ust as $ui => $uo) { echo $ustSatir($uo, (string) $ui); } ?>
        </ol>
        <div class="flex flex-wrap gap-2">
          <button type="button" class="btn btn-outline !h-10 text-sm" data-menu-ekle="ust-baglanti"><?= ikon('plus', 'text-base') ?>Bağlantı ekle</button>
          <button type="button" class="btn btn-outline !h-10 text-sm" data-menu-ekle="ust-forumlar"<?= $forumVar ? ' hidden' : '' ?>><?= ikon('squares-four', 'text-base') ?>Forumlar açılır menüsü</button>
        </div>
        </div>
      </details>

      <details id="alt-bilgi" class="<?= $kutuS ?>" data-katlanir="menu-alt" open>
        <summary class="flex cursor-pointer list-none items-start gap-3 rounded-2xl p-4 sm:p-6 [&::-webkit-details-marker]:hidden">
          <div class="min-w-0 flex-1"><h2 class="kutu-baslik"><span class="kutu-ikon bg-violet-500/10 text-violet-600 dark:text-violet-400"><?= ikon('columns') ?></span>Alt menü (footer)</h2><p class="mt-1 text-sm text-muted">Logonun yanındaki bağlantı sütunları. En fazla <?= MENU_ALT_SUTUN_EN_COK ?> sütun, her sütunda en fazla <?= MENU_ALT_BAGLANTI_EN_COK ?> bağlantı.</p></div>
          <span class="mt-1 shrink-0 rounded-full bg-surface-2 px-2.5 py-1 text-xs font-bold text-muted"><span data-menu-sayac="alt"><?= count($alt) ?></span>/<?= MENU_ALT_SUTUN_EN_COK ?><span class="hidden sm:inline"> sütun</span></span>
          <span class="mt-0.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-muted transition-transform group-open:rotate-180" aria-hidden="true"><?= ikon('caret-down', 'text-base') ?></span>
        </summary>
        <div class="space-y-5 border-t border-line p-4 sm:p-6">
        <ol class="space-y-4" data-menu-liste="alt" data-en-cok="<?= MENU_ALT_SUTUN_EN_COK ?>">
          <?php foreach ($alt as $ci => $co) { echo $altSutun($co, (string) $ci); } ?>
        </ol>
        <button type="button" class="btn btn-outline !h-10 text-sm" data-menu-ekle="alt-sutun"><?= ikon('plus', 'text-base') ?>Sütun ekle</button>
        </div>
      </details>

      <div class="sticky bottom-0 z-10 -mx-4 border-t border-line bg-surface/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 2xl:hidden">
        <button type="submit" class="btn btn-primary w-full justify-center"><?= ikon('floppy-disk') ?>Menüleri kaydet</button>
      </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2 2xl:sticky 2xl:top-24 2xl:block 2xl:space-y-6 2xl:self-start">
      <section class="hidden rounded-2xl border border-line bg-surface p-5 shadow-sm 2xl:block" aria-labelledby="m-kaydet">
        <h2 id="m-kaydet" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('floppy-disk') ?></span>Kaydet</h2>
        <p class="mt-1 text-sm text-muted">Değişiklikler kaydettiğiniz anda sitede geçerli olur ve işlem kaydına yazılır.</p>
        <button type="submit" class="btn btn-primary mt-4 w-full justify-center"><?= ikon('floppy-disk') ?>Menüleri kaydet</button>
        <a href="/" target="_blank" rel="noopener" class="btn btn-outline mt-2 w-full justify-center text-sm"><?= ikon('arrow-square-out', 'text-base') ?>Siteyi yeni sekmede aç</a>
      </section>
      <section class="space-y-3 rounded-2xl border border-line bg-surface p-5 text-sm shadow-sm" aria-labelledby="m-ipucu">
        <h2 id="m-ipucu" class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('lightbulb') ?></span>İpuçları</h2>
        <ul class="list-disc space-y-2 pl-5 text-muted">
          <li>Adres site içi bir yol (<code>/kurallar</code>, <code>/konular?sirala=populer</code>) ya da <code>https://</code> ile başlayan tam adres olabilir.</li>
          <li><b class="text-ink">Kimler görsün</b> ile bir bağlantıyı yalnız üyelere (ör. Hesap ayarları) ya da yalnız ziyaretçilere (ör. Şifremi unuttum) gösterebilirsiniz.</li>
          <li>Etiket sistemi kapalıyken etiket bağlantıları, kayıtlar kapalıyken <code>/kayit</code> bağlantısı kendiliğinden gizlenir.</li>
          <li>Mobil ikon yalnızca mobil çekmecede görünür; masaüstü menüsü yalnızca metin gösterir.</li>
        </ul>
      </section>
      <section class="rounded-2xl border border-line bg-surface p-5 text-sm shadow-sm" aria-labelledby="m-sifirla">
        <h2 id="m-sifirla" class="kutu-baslik"><span class="kutu-ikon bg-rose-500/10 text-rose-600 dark:text-rose-400"><?= ikon('arrow-counter-clockwise') ?></span>Varsayılanlar</h2>
        <p class="mt-1 text-muted"><?= $ozel ? 'Menüler panelden değiştirilmiş. Varsayılana dönerseniz her iki menü de ilk kurulumdaki hâline döner.' : 'Şu an varsayılan menüler kullanılıyor.' ?></p>
        <?php if ($ozel) { ?><button type="submit" form="menu-sifirla" class="btn btn-outline mt-4 w-full justify-center text-sm hover:!border-rose-500/40 hover:!bg-rose-500/10 hover:!text-rose-600"><?= ikon('arrow-counter-clockwise', 'text-base') ?>Varsayılana dön</button><?php } ?>
      </section>
    </div>
  </form>
  <form id="menu-sifirla" method="post" data-onay="Üst menü ve alt bilgi varsayılan hâline dönsün mü? Yaptığınız değişiklikler silinir." hidden><?= csrf_alani() ?><input type="hidden" name="islem" value="varsayilan"></form>

  <template data-sablon="ust-baglanti"><?= $ustSatir($bosBaglanti, '__i__') ?></template>
  <template data-sablon="ust-forumlar"><?= $ustSatir(['tur' => 'forumlar', 'ad' => 'Forumlar', 'adres' => '/forumlar', 'ikon' => 'squares-four', 'gorunurluk' => 'herkes', 'yeni_sekme' => false], '__i__') ?></template>
  <template data-sablon="alt-sutun"><?= $altSutun(['baslik' => '', 'baglantilar' => [['ad' => '', 'adres' => '', 'gorunurluk' => 'herkes', 'yeni_sekme' => false]]], '__c__') ?></template>
  <template data-sablon="alt-baglanti"><?= $altSatir(['ad' => '', 'adres' => '', 'gorunurluk' => 'herkes', 'yeni_sekme' => false], '__c__', '__i__') ?></template>
</div>
