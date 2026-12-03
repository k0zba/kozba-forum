<?php
/** Yeni gönderi / düzenleme (Forumly new-topic): tür seçimi (tartışma / makale), forum, başlık, editör, etiketler; makale için özet ve kapak. */
$duzenleme = $g !== null;
$makaleIzni = yetkili($u, 'makale_yaz') || ($duzenleme && $g['tur'] === 'makale');
$hata = fn(string $a) => isset($hatalar[$a]) ? '<p class="mt-1 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$alan = 'h-12 w-full rounded-xl border border-line bg-surface px-4 text-base text-ink focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
bant($duzenleme ? 'Gönderiyi düzenle' : 'Yeni gönderi', $duzenleme ? [[$g['baslik'], gonderi_url($g)], ['Düzenle', null]] : [['Yeni gönderi', null]], $duzenleme ? '' : 'Soru sorun, fikir paylaşın ya da bir blog yazısı yayınlayın.');
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
  <form method="post" enctype="multipart/form-data" class="min-w-0 space-y-6 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7" data-gonderi-formu>
    <?= csrf_alani() ?>
    <?php if (isset($hatalar['genel'])) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300"><?= h($hatalar['genel']) ?></p><?php } ?>
    <fieldset>
      <legend class="mb-2 text-sm font-semibold">Gönderi türü</legend>
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <?php foreach (['tartisma' => ['chats-circle', 'Tartışma', 'Soru sorun ya da bir konuyu tartışmaya açın.'], 'makale' => ['article', 'Blog yazısı', $makaleIzni ? 'Rehber, inceleme ya da uzun bir yazı yayınlayın.' : 'Blog yazısı yazmak için Yazar rolü gerekir.']] as $d => [$ik, $ad, $acik]) { $kapali = $d === 'makale' && !$makaleIzni; ?>
        <label class="relative flex cursor-pointer gap-3 rounded-xl border border-line p-4 transition-colors has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 <?= $kapali ? 'cursor-not-allowed opacity-60' : 'hover:bg-surface-2' ?>">
          <input type="radio" name="tur" value="<?= $d ?>" class="peer mt-1 h-4 w-4 accent-[rgb(var(--brand-600))]" <?= $veri['tur'] === $d ? 'checked' : '' ?> <?= $kapali ? 'disabled' : '' ?> data-tur-secim>
          <span><span class="flex items-center gap-2 font-bold"><?= ikon($ik, 'text-lg text-brand-600') ?><?= h($ad) ?></span><span class="mt-0.5 block text-sm text-muted"><?= h($acik) ?></span></span>
        </label>
        <?php } ?>
      </div>
      <?= $hata('tur') ?>
    </fieldset>
    <div>
      <label for="kategori_id" class="mb-1.5 block text-sm font-semibold">Forum</label>
      <select id="kategori_id" name="kategori_id" required class="<?= $alan ?>">
        <option value="">Forum seçin…</option>
        <?php $bolum = null; foreach ($forumlar as $f) { if ($bolum !== $f['bolum_ad']) { if ($bolum !== null) { echo '</optgroup>'; } $bolum = $f['bolum_ad']; echo '<optgroup label="' . h($bolum) . '">'; } ?><option value="<?= (int) $f['id'] ?>"<?= (string) $veri['kategori_id'] === (string) $f['id'] ? ' selected' : '' ?>><?= h($f['ad']) ?></option><?php } if ($bolum !== null) { echo '</optgroup>'; } ?>
      </select>
      <?= $hata('kategori_id') ?>
    </div>
    <div>
      <label for="baslik" class="mb-1.5 block text-sm font-semibold">Başlık</label>
      <input id="baslik" name="baslik" type="text" required minlength="8" maxlength="160" value="<?= h($veri['baslik']) ?>" placeholder="Konunuzu tek cümlede özetleyin" class="<?= $alan ?>">
      <?= $hata('baslik') ?>
    </div>
    <?php parca('editor', ['ad' => 'icerik', 'id' => 'icerik', 'deger' => $veri['icerik'], 'etiket' => 'İçerik', 'satir' => 14, 'yer' => 'Ayrıntıları yazın. Kod, bağlantı ve görsel ekleyebilirsiniz.', 'hata' => $hatalar['icerik'] ?? null, 'zorunlu' => true]); ?>
    <div class="space-y-6 <?= $veri['tur'] === 'makale' ? '' : 'hidden' ?>" data-makale-alanlari>
      <div>
        <label for="ozet" class="mb-1.5 block text-sm font-semibold">Özet <span class="font-normal text-muted">(isteğe bağlı)</span></label>
        <textarea id="ozet" name="ozet" rows="2" maxlength="300" class="w-full rounded-xl border border-line bg-surface px-4 py-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm" placeholder="Kartlarda ve arama sonuçlarında görünen kısa açıklama"><?= h($veri['ozet']) ?></textarea>
      </div>
      <div>
        <p class="mb-1.5 text-sm font-semibold">Kapak görseli <span class="font-normal text-muted">(1200×750 önerilir; 16:10 oranına ortadan kırpılır)</span></p>
        <?php if ($veri['kapak']) { ?><img src="<?= h($veri['kapak']) ?>" alt="Kapak görseli önizlemesi" width="1200" height="750" class="mb-3 aspect-[16/10] w-full max-w-md rounded-xl object-cover"><input type="hidden" name="kapak" value="<?= h($veri['kapak']) ?>"><label class="mb-3 flex items-center gap-2 text-sm"><input type="checkbox" name="kapak" value="" class="h-4 w-4"> Kapağı kaldır</label><?php } ?>
        <input type="file" name="kapak_dosya" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-surface-2 file:px-4 file:py-2 file:font-semibold file:text-ink">
        <?= $hata('kapak') ?>
      </div>
    </div>
    <?php if (etiket_acik()) { ?>
    <div>
      <label for="etiketler" class="mb-1.5 block text-sm font-semibold">Etiketler <span class="font-normal text-muted">(en çok 5, virgülle ayırın)</span></label>
      <input id="etiketler" name="etiketler" type="text" value="<?= h($veri['etiketler']) ?>" placeholder="örnek: php, güvenlik, başlangıç" class="<?= $alan ?>" list="etiket-onerileri" autocomplete="off">
      <datalist id="etiket-onerileri"><?php foreach (populer_etiketler(40) as $e) { ?><option value="<?= h($e['ad']) ?>"><?php } ?></datalist>
    </div>
    <?php } ?>
    <div class="flex flex-col-reverse gap-3 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-end">
      <?php if (!$duzenleme || $g['durum'] === 'taslak') { ?><button type="submit" name="kaydet" value="taslak" class="btn btn-outline"><?= ikon('floppy-disk') ?>Taslak olarak kaydet</button><?php } ?>
      <button type="submit" name="kaydet" value="yayinla" class="btn btn-primary"><?= ikon('paper-plane-tilt') ?><?= $duzenleme && $g['durum'] !== 'taslak' ? 'Değişiklikleri kaydet' : 'Yayınla' ?></button>
    </div>
  </form>
  <aside class="space-y-6" aria-label="İpuçları">
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('lightbulb') ?></span>İyi bir gönderi için</h2>
      <ul class="mt-4 space-y-3 text-sm text-muted">
        <li class="flex gap-2"><?= ikon('check', 'mt-0.5 text-emerald-600') ?>Başlıkta sorunu ya da konuyu açıkça yazın.</li>
        <li class="flex gap-2"><?= ikon('check', 'mt-0.5 text-emerald-600') ?>Ne denediğinizi ve ne beklediğinizi anlatın.</li>
        <li class="flex gap-2"><?= ikon('check', 'mt-0.5 text-emerald-600') ?>Kodları ``` işaretleri arasına alın.</li>
        <li class="flex gap-2"><?= ikon('check', 'mt-0.5 text-emerald-600') ?>Çözümü bulduğunuzda yanıtı "çözüm" olarak işaretleyin.</li>
      </ul>
    </section>
    <section class="rounded-2xl border border-line bg-surface p-5 text-sm shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('text-aa') ?></span>Markdown kısa rehber</h2>
      <dl class="mt-3 grid grid-cols-2 gap-x-3 gap-y-2 font-mono text-xs text-muted"><dt>**kalın**</dt><dd><b class="font-sans text-ink">kalın</b></dd><dt>*italik*</dt><dd><i class="font-sans text-ink">italik</i></dd><dt>## Başlık</dt><dd class="font-sans text-ink">Ara başlık</dd><dt>- madde</dt><dd class="font-sans text-ink">• madde</dd><dt>&gt; alıntı</dt><dd class="font-sans text-ink">Alıntı</dd><dt>@kullanici</dt><dd class="font-sans text-ink">Bahsetme</dd></dl>
    </section>
  </aside>
</div>
