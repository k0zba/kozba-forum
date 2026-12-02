<?php
/**
 * AI Bot › Prompt yönetimi: ana yorum ve konu promptları (yer tutucular), konu açarken rastgele seçilen dinamik seçenekler
 * (tarz, başlık, kelime, stil, dil kıvamı, perspektif, paragraf) ve kategoriye özel ek promptlar.
 * Değişkenler: $prompt_yanit, $prompt_konu, $secenekler, $ek_promptlar, $ek, $ek_veri, $hatalar, $agac
 */
require_once __DIR__ . '/_yardimci.php';
$kutu = 'scroll-mt-24 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-6';
$metinAlan = 'w-full rounded-xl border border-line bg-surface px-3 py-2.5 font-mono text-sm leading-relaxed focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
$hata = fn(string $a) => isset($hatalar[$a]) ? '<p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$kod = fn(string $s) => '<code class="rounded bg-amber-500/10 px-1 font-mono text-[12px] font-semibold text-amber-700 dark:text-amber-300">' . h($s) . '</code>';
?>
<div class="space-y-6">
  <?= y_bot_sekmeler('/promptlar') ?>

  <div class="rounded-2xl border border-amber-300/60 bg-amber-500/5 p-4 text-sm leading-relaxed">
    <b>Ne yazmalısın?</b> Ana yorum promptu "Yorum at" düğmelerinin ve günlük görevin kullandığı şablondur. AI'ya forum üyesi gibi kısa yazmasını söyle.
    <?= $kod('{{title}}') ?> başlık, <?= $kod('{{first300}}') ?> konunun ilk 300 karakteri, <?= $kod('{{message}}') ?> son mesaj (yanıt yoksa konu metni);
    ayrıca <?= $kod('{{category}}') ?>, <?= $kod('{{author}}') ?>, <?= $kod('{{username}}') ?>, <?= $kod('{{site}}') ?> kullanılabilir.
    Alttaki ek promptlar yalnızca kategori özel çalıştırıcılar içindir; boş bırakılabilir.
  </div>

  <form id="ana" method="post" class="<?= $kutu ?> space-y-5">
    <?= csrf_alani() ?><input type="hidden" name="islem" value="ana">
    <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('pencil-simple-line') ?></span>Prompt yönetimi</h2>
    <div>
      <label for="p-yanit" class="mb-1.5 block text-sm font-semibold">Ana yorum promptu</label>
      <textarea id="p-yanit" name="prompt_yanit" rows="12" maxlength="8000" class="<?= $metinAlan ?>"><?= h($prompt_yanit) ?></textarea>
    </div>
    <div>
      <label for="p-konu" class="mb-1.5 block text-sm font-semibold">Ana konu promptu</label>
      <textarea id="p-konu" name="prompt_konu" rows="12" maxlength="8000" class="<?= $metinAlan ?>"><?= h($prompt_konu) ?></textarea>
      <p class="mt-1.5 text-xs text-muted">Konu yer tutucuları: <?php foreach (BOT_SECENEKLER as [, , $yt]) { echo $kod($yt) . ' '; } ?><?= $kod('{{category}}') ?> <?= $kod('{{site}}') ?>. Model yanıtı <code>{"baslik": "…", "icerik": "…"}</code> JSON'u olmalı.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Ana promptları kaydet</button>
      <p class="self-center text-xs text-muted">Bir alanı tamamen silip kaydederseniz varsayılan şablon geri gelir.</p>
    </div>
  </form>

  <form id="secenekler" method="post" class="<?= $kutu ?> space-y-5">
    <?= csrf_alani() ?><input type="hidden" name="islem" value="secenekler">
    <div><h2 class="kutu-baslik"><span class="kutu-ikon bg-violet-500/10 text-violet-600 dark:text-violet-400"><?= ikon('sliders-horizontal') ?></span>Konu seçenekleri</h2><p class="mt-1 text-sm text-muted">Her konu açılışında her listeden bir satır rastgele seçilip konu promptundaki yer tutucuya yazılır. Her satıra bir seçenek; boş liste "serbest" demektir.</p></div>
    <div class="grid gap-4 md:grid-cols-2 2xl:grid-cols-3">
      <?php foreach (BOT_SECENEKLER as $a => [$ad, $ik, $yt]) { $n = count(array_filter(preg_split('/\R/u', $secenekler[$a]), fn($x) => trim($x) !== '')); ?>
      <div id="secenek-<?= $a ?>" class="scroll-mt-24 rounded-xl border border-line p-3">
        <div class="mb-2 flex items-center justify-between gap-2"><label for="s-<?= $a ?>" class="flex items-center gap-2 text-sm font-semibold"><?= ikon($ik, 'text-base text-brand-600') ?><?= h($ad) ?></label><span class="text-xs text-muted"><?= $kod($yt) ?> · <?= $n ?></span></div>
        <textarea id="s-<?= $a ?>" name="secenek_<?= $a ?>" rows="6" class="<?= $metinAlan ?>" placeholder="<?= h($a === 'baslik' ? "Hosting seçerken nelere dikkat ediyorsunuz?\nWordPress mi, özel yazılım mı?" : ($a === 'kelime' ? "ssl sertifikası\nyerel seo\ncloudflare" : 'Her satıra bir seçenek')) ?>"><?= h($secenekler[$a]) ?></textarea>
      </div>
      <?php } ?>
    </div>
    <button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Seçenekleri kaydet</button>
  </form>

  <section id="ek" class="scroll-mt-24 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    <form method="post" class="<?= $kutu ?> space-y-4" novalidate>
      <?= csrf_alani() ?><input type="hidden" name="islem" value="ek_kaydet">
      <h2 class="kutu-baslik border-l-4 border-amber-500 pl-3"><?= $ek ? 'Promptu düzenle' : 'Yeni prompt ekle' ?></h2>
      <div>
        <label for="ek-ad" class="mb-1.5 block text-sm font-semibold">Başlık (hatırlatıcı ad)</label>
        <input id="ek-ad" name="ad" value="<?= h($ek_veri['ad']) ?>" maxlength="80" placeholder="Örn: Genel makale, Haber botu vb." class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm"<?= isset($hatalar['ad']) ? ' aria-invalid="true"' : '' ?>>
        <?= $hata('ad') ?>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="block"><span class="mb-1.5 block text-sm font-semibold">Tür</span><select name="tur" class="h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm"><option value="yanit"<?= $ek_veri['tur'] === 'yanit' ? ' selected' : '' ?>>Yorum promptu</option><option value="konu"<?= $ek_veri['tur'] === 'konu' ? ' selected' : '' ?>>Konu promptu</option></select></label>
        <label class="block"><span class="mb-1.5 block text-sm font-semibold">Kategori <span class="font-normal text-muted">(isteğe bağlı)</span></span><?= y_kategori_secici($agac, 'kategori_id', (int) $ek_veri['kategori_id'], 'Kategoriye bağlı değil', 'h-11 w-full') ?></label>
      </div>
      <p class="-mt-2 text-xs text-muted">Kategoriye bağlı prompt, o kategoride çalışan görevlerde ana promptun yerine kendiliğinden kullanılır. Bağlı değilse yalnızca çalıştırıcıda seçildiğinde kullanılır.</p>
      <div>
        <label for="ek-icerik" class="mb-1.5 block text-sm font-semibold">Prompt içeriği</label>
        <textarea id="ek-icerik" name="icerik" rows="9" maxlength="8000" placeholder="Bu promptun tam metnini buraya yazın…" class="<?= $metinAlan ?>"<?= isset($hatalar['icerik']) ? ' aria-invalid="true"' : '' ?>><?= h($ek_veri['icerik']) ?></textarea>
        <?= $hata('icerik') ?>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Promptu kaydet</button>
        <?php if ($ek) { ?><a href="/yonetim/bot/promptlar#ek" class="btn btn-outline">Vazgeç</a><input type="hidden" name="duzenle" value="<?= (int) $ek['id'] ?>"><?php } ?>
      </div>
    </form>

    <div class="<?= $kutu ?>">
      <h2 class="kutu-baslik mb-3"><span class="kutu-ikon bg-sky-500/10 text-sky-600 dark:text-sky-400"><?= ikon('stack') ?></span>Ek promptlar <span class="text-sm font-semibold text-muted">(<?= count($ek_promptlar) ?>)</span></h2>
      <?php if ($ek_promptlar) { ?>
      <ul class="divide-y divide-line">
        <?php foreach ($ek_promptlar as $p) { ?>
        <li class="flex items-start gap-3 py-3">
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-2"><b><?= h($p['ad']) ?></b><span class="rounded-full bg-surface-2 px-2 py-0.5 text-[11px] font-bold text-muted"><?= $p['tur'] === 'konu' ? 'Konu' : 'Yorum' ?></span><?php if ($p['kategori_ad']) { ?><span class="rounded-full bg-violet-500/10 px-2 py-0.5 text-[11px] font-bold text-violet-700 dark:text-violet-300"><?= h($p['kategori_ad']) ?></span><?php } ?></p>
            <p class="mt-1 line-clamp-2 font-mono text-xs text-muted"><?= h(kisalt($p['icerik'], 220)) ?></p>
          </div>
          <div class="flex shrink-0 gap-1">
            <a href="/yonetim/bot/promptlar?duzenle=<?= (int) $p['id'] ?>#ek" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-surface-2 hover:text-brand-600" title="Düzenle" aria-label="<?= h($p['ad']) ?> düzenle"><?= ikon('pencil-simple') ?></a>
            <form method="post" data-onay="&quot;<?= h($p['ad']) ?>&quot; promptu silinsin mi?"><?= csrf_alani() ?><input type="hidden" name="islem" value="ek_sil"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-rose-500/10 hover:text-rose-600" title="Sil" aria-label="<?= h($p['ad']) ?> sil"><?= ikon('trash') ?></button></form>
          </div>
        </li>
        <?php } ?>
      </ul>
      <?php } else { ?>
      <p class="rounded-xl border border-dashed border-line px-4 py-8 text-center text-sm text-muted">Henüz ek prompt yok. Belirli bir kategori için farklı bir üslup istiyorsanız soldan ekleyin.</p>
      <?php } ?>
    </div>
  </section>
</div>
