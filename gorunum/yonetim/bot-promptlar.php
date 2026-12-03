<?php
/**
 * AI Bot › Promptlar: konu şablonları (her şablon üç istem: giriş, gelişme, sonuç; aynı anda gönderilip sırayla
 * birleştirilir), konu seçenekleri (şablon değişkenlerine rastgele yazılan listeler), ana yorum promptu ve kategoriye
 * özel ek yorum promptları.
 * Değişkenler: $sablonlar, $sablon, $sablon_veri, $varsayilan_sablon, $secenekler, $prompt_yanit, $ek_promptlar, $ek, $ek_veri, $hatalar, $agac
 */
require_once __DIR__ . '/_yardimci.php';
$kutu = 'scroll-mt-24 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-6';
$metinAlan = 'w-full rounded-xl border border-line bg-surface px-3 py-2.5 font-mono text-sm leading-relaxed focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
$girdi = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-sm focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20';
$hata = fn(string $a) => isset($hatalar[$a]) ? '<p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true"' : '';
$kod = fn(string $s) => '<code class="rounded bg-amber-500/10 px-1 font-mono text-[12px] font-semibold text-amber-700 dark:text-amber-300">' . h($s) . '</code>';
$sv = $sablon_veri;
$duzenlenen = (int) $sv['id'];
$istemler = [
    'giris' => ['Prompt 1 — Giriş', 'Konunun giriş paragrafı: neden açıldığı, durum, merak edilen şey.', 'sign-in'],
    'gelisme' => ['Prompt 2 — Gelişme', 'Konunun ana kısmı: ayrıntı, deneyim, örnek; isterseniz ## alt başlıklar.', 'text-align-left'],
    'sonuc' => ['Prompt 3 — Sonuç', 'Toparlama ve üyelere açık uçlu soru; kapanış.', 'flag-checkered'],
];
?>
<div class="space-y-6">
  <?= y_bot_sekmeler('/promptlar') ?>

  <section id="sablonlar" class="scroll-mt-24 grid gap-6 xl:grid-cols-[minmax(0,22rem)_minmax(0,1fr)]" aria-labelledby="sablonlar-b">
    <div class="space-y-3">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h2 id="sablonlar-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('note-pencil') ?></span>Konu şablonları</h2>
          <p class="mt-1.5 text-sm text-muted">Her şablon üç istemden oluşur: <b class="text-ink">1 — giriş</b>, <b class="text-ink">2 — gelişme</b>, <b class="text-ink">3 — sonuç</b>. Üçü aynı anda gönderilir ve sırayla birleştirilir; boş bırakılan istem atlanır.</p>
        </div>
        <a href="/yonetim/bot/promptlar?sablon=yeni#sablon-duzenle" class="btn btn-primary !h-10 shrink-0"><?= ikon('plus') ?>Yeni şablon</a>
      </div>
      <ul class="space-y-3">
        <?php foreach ($sablonlar as $s) { $secili = $s['id'] === $duzenlenen; $vars = $s['id'] === $varsayilan_sablon; $dolu = count(array_filter([$s['giris'], $s['gelisme'], $s['sonuc']], fn($x) => trim($x) !== '')); ?>
        <li class="rounded-2xl border bg-surface p-4 shadow-sm <?= $secili ? 'border-brand-500 ring-1 ring-brand-500' : 'border-line' ?>">
          <div class="flex flex-wrap items-start justify-between gap-2">
            <p class="flex min-w-0 flex-wrap items-center gap-2"><b class="truncate"><?= h($s['ad']) ?></b><?php if ($vars) { ?><span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('check-circle', 'text-xs') ?>Varsayılan</span><?php } ?><?php if ($s['kategori_ad']) { ?><span class="inline-flex items-center gap-1 rounded-full bg-violet-500/10 px-2 py-0.5 text-[11px] font-bold text-violet-700 dark:text-violet-300"><?= ikon('folder-simple', 'text-xs') ?><?= h($s['kategori_ad']) ?></span><?php } ?></p>
            <div class="flex shrink-0 gap-1.5">
              <a href="/yonetim/bot/promptlar?sablon=<?= $s['id'] ?>#sablon-duzenle" class="inline-flex h-8 items-center gap-1 rounded-lg border border-line px-2.5 text-xs font-semibold hover:border-brand-500 hover:text-brand-600"<?= $secili ? ' aria-current="true"' : '' ?>><?= ikon('pencil-simple') ?>Düzenle</a>
              <form method="post"><?= csrf_alani() ?><input type="hidden" name="islem" value="sablon_kopyala"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button type="submit" class="inline-flex h-8 items-center gap-1 rounded-lg border border-line px-2.5 text-xs font-semibold hover:border-brand-500 hover:text-brand-600"><?= ikon('copy') ?>Kopyala</button></form>
            </div>
          </div>
          <?php if ($s['aciklama'] !== '') { ?><p class="mt-2 text-sm text-muted"><?= h($s['aciklama']) ?></p><?php } ?>
          <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <p class="flex items-center gap-1 text-xs text-muted"><?= ikon('stack', 'text-sm') ?><?= $dolu ?> istem<?= $s['olusturma'] ? ' · eklendi ' . h(tarih_tr((string) $s['olusturma'])) : '' ?></p>
            <div class="flex gap-1">
              <?php if (!$vars) { ?><form method="post"><?= csrf_alani() ?><input type="hidden" name="islem" value="sablon_varsayilan"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button type="submit" class="inline-flex h-7 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-muted hover:bg-surface-2 hover:text-emerald-600"><?= ikon('check-circle') ?>Varsayılan yap</button></form><?php } ?>
              <form method="post" data-onay="&quot;<?= h($s['ad']) ?>&quot; şablonu silinsin mi?"><?= csrf_alani() ?><input type="hidden" name="islem" value="sablon_sil"><input type="hidden" name="id" value="<?= $s['id'] ?>"><button type="submit" class="inline-flex h-7 w-7 items-center justify-center rounded-lg text-muted hover:bg-rose-500/10 hover:text-rose-600" title="Sil" aria-label="<?= h($s['ad']) ?> sil"><?= ikon('trash') ?></button></form>
            </div>
          </div>
        </li>
        <?php } ?>
        <?php if (!$sablonlar) { ?><li class="rounded-2xl border border-dashed border-line px-4 py-8 text-center text-sm text-muted"><?= ikon('note-pencil', 'mb-2 block text-3xl') ?>Şablon yok; konu açarken yerleşik şablon kullanılır.</li><?php } ?>
      </ul>
    </div>

    <form id="sablon-duzenle" method="post" action="/yonetim/bot/promptlar<?= $duzenlenen ? '?sablon=' . $duzenlenen : '?sablon=yeni' ?>" class="<?= $kutu ?> min-w-0 space-y-5" data-sablon-formu novalidate>
      <?= csrf_alani() ?><input type="hidden" name="islem" value="sablon_kaydet"><input type="hidden" name="id" value="<?= $duzenlenen ?>">
      <div class="flex flex-wrap items-start justify-between gap-2">
        <div>
          <h2 class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon($duzenlenen ? 'pencil-simple' : 'plus-circle') ?></span><?= $duzenlenen ? 'Şablonu düzenle' : 'Yeni şablon' ?></h2>
          <p class="mt-1 text-xs text-muted">Değişkene tıklayınca imlecin bulunduğu isteme eklenir.</p>
        </div>
        <?php if (!$duzenlenen && $sablonlar) { ?><a href="/yonetim/bot/promptlar#sablonlar" class="inline-flex items-center gap-1 text-sm font-semibold text-muted hover:text-ink"><?= ikon('x') ?>Kapat</a><?php } ?>
      </div>
      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <label for="sb-ad" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('tag', 'text-base text-brand-600') ?>Şablon adı</label>
          <input id="sb-ad" name="ad" value="<?= h($sv['ad']) ?>" maxlength="80" required placeholder="Örn: Deneyim paylaşımı" class="<?= $girdi ?>"<?= $aria('ad') ?>>
          <?= $hata('ad') ?>
        </div>
        <div>
          <label for="sb-aciklama" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('info', 'text-base text-brand-600') ?>Kısa açıklama <span class="font-normal text-muted">— isteğe bağlı</span></label>
          <input id="sb-aciklama" name="aciklama" value="<?= h($sv['aciklama']) ?>" maxlength="200" class="<?= $girdi ?>">
        </div>
      </div>
      <div class="flex flex-wrap gap-2 rounded-xl border border-dashed border-line p-2.5" role="group" aria-label="Şablon değişkenleri">
        <?php foreach (BOT_KONU_DEGISKENLER as $dg => $acik) { ?>
        <button type="button" data-degisken="[<?= $dg ?>]" title="<?= h($acik) ?>" class="rounded-lg border border-line bg-surface-2 px-2 py-1 font-mono text-xs font-semibold text-brand-600 transition-colors hover:border-brand-500 hover:bg-brand-600/10">[<?= $dg ?>]</button>
        <?php } ?>
      </div>
      <?php foreach ($istemler as $a => [$baslik, $aciklama, $ik]) { ?>
      <div>
        <label for="sb-<?= $a ?>" class="mb-1.5 flex flex-wrap items-center gap-x-1.5 text-sm"><?= ikon($ik, 'text-base text-brand-600') ?><b><?= h($baslik) ?></b><span class="text-muted">— <?= h($aciklama) ?></span></label>
        <textarea id="sb-<?= $a ?>" name="<?= $a ?>" rows="8" maxlength="8000" class="<?= $metinAlan ?>"<?= $aria($a) ?>><?= h($sv[$a]) ?></textarea>
        <?= $hata($a) ?>
      </div>
      <?php } ?>
      <div class="grid gap-4 md:grid-cols-2">
        <div>
          <label for="sb-ekbilgi" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('note', 'text-base text-brand-600') ?>Ek bilgi <span class="font-normal text-muted">— <?= $kod('[EKBILGI]') ?> yerine yazılır</span></label>
          <textarea id="sb-ekbilgi" name="ekbilgi" rows="3" maxlength="8000" placeholder="Örn: Fiyat verme; marka adı geçirme." class="<?= $metinAlan ?>"<?= $aria('ekbilgi') ?>><?= h($sv['ekbilgi']) ?></textarea>
          <?= $hata('ekbilgi') ?>
        </div>
        <div class="space-y-3">
          <label class="block"><span class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('folder-simple', 'text-base text-brand-600') ?>Kategori <span class="font-normal text-muted">— isteğe bağlı</span></span><?= y_kategori_secici($agac, 'kategori_id', (int) $sv['kategori_id'], 'Kategoriye bağlı değil', 'h-11 w-full') ?></label>
          <?= $hata('kategori_id') ?>
          <p class="text-xs text-muted">Kategoriye bağlı şablon, o kategorideki forumlarda varsayılanın yerine kullanılır.</p>
          <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold"><input type="checkbox" name="varsayilan" value="1" class="h-4 w-4 rounded border-line"<?= ($duzenlenen && $duzenlenen === $varsayilan_sablon) || !$sablonlar ? ' checked' : '' ?>>Varsayılan şablon olsun</label>
        </div>
      </div>
      <details class="group rounded-xl border border-line">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-3 py-2.5 text-sm font-semibold [&::-webkit-details-marker]:hidden"><span class="flex items-center gap-1.5"><?= ikon('info', 'text-base text-brand-600') ?>Değişkenler ve kurallar</span><?= ikon('caret-down', 'text-base text-muted transition-transform group-open:rotate-180') ?></summary>
        <div class="space-y-3 border-t border-line p-3 text-sm">
          <ul class="grid gap-1.5 sm:grid-cols-2">
            <?php foreach (BOT_KONU_DEGISKENLER as $dg => $acik) { ?><li><?= $kod('[' . $dg . ']') ?> <span class="text-muted"><?= h($acik) ?></span></li><?php } ?>
          </ul>
          <ul class="list-disc space-y-1 pl-5 text-muted">
            <li>Başlık önce üretilir (Başlıklar listesi boşsa AI yazar), sonra üç istem aynı anda gönderilir; birbirlerinin çıktısını görmezler. Tekrarı önlemek için her isteme yalnız kendi bölümünü yazdırın.</li>
            <li>Forum metni Markdown'dır: alt başlık için <code>## </code>, liste için <code>- </code>. <code>#</code> ile ana başlık açılırsa silinir.</li>
            <li>Tarz, stil, dil, perspektif, paragraf ve kelime değerleri her konu için aşağıdaki "Konu seçenekleri" listelerinden rastgele seçilir.</li>
          </ul>
        </div>
      </details>
      <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Şablonu kaydet</button>
        <?php if ($duzenlenen) { ?><a href="/yonetim/bot/promptlar?sablon=yeni#sablon-duzenle" class="btn btn-outline"><?= ikon('plus') ?>Yeni şablon</a><?php } ?>
      </div>
    </form>
  </section>

  <form id="secenekler" method="post" class="<?= $kutu ?> space-y-5">
    <?= csrf_alani() ?><input type="hidden" name="islem" value="secenekler">
    <div><h2 class="kutu-baslik"><span class="kutu-ikon bg-violet-500/10 text-violet-600 dark:text-violet-400"><?= ikon('sliders-horizontal') ?></span>Konu seçenekleri</h2><p class="mt-1 text-sm text-muted">Her konu açılışında her listeden bir satır rastgele seçilip şablondaki değişkene yazılır. Her satıra bir seçenek; Başlıklar boşsa başlığı AI üretir.</p></div>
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

  <form id="ana" method="post" class="<?= $kutu ?> space-y-4">
    <?= csrf_alani() ?><input type="hidden" name="islem" value="ana">
    <div>
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-sky-500/10 text-sky-600 dark:text-sky-400"><?= ikon('chat-circle-dots') ?></span>Ana yorum promptu</h2>
      <p class="mt-1 text-sm text-muted">"Yorum at" düğmeleri ve günlük görev bu şablonu kullanır. <?= $kod('{{title}}') ?> başlık, <?= $kod('{{first300}}') ?> konunun ilk 300 karakteri, <?= $kod('{{message}}') ?> son mesaj (yanıt yoksa konu metni); ayrıca <?= $kod('{{category}}') ?>, <?= $kod('{{author}}') ?>, <?= $kod('{{username}}') ?>, <?= $kod('{{site}}') ?>.</p>
    </div>
    <label for="p-yanit" class="sr-only">Ana yorum promptu</label>
    <textarea id="p-yanit" name="prompt_yanit" rows="12" maxlength="8000" class="<?= $metinAlan ?>"><?= h($prompt_yanit) ?></textarea>
    <div class="flex flex-wrap items-center gap-3">
      <button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Yorum promptunu kaydet</button>
      <p class="flex items-center gap-1 text-xs text-muted"><?= ikon('arrow-counter-clockwise', 'text-sm') ?>Alanı tamamen silip kaydederseniz varsayılan şablon geri gelir.</p>
    </div>
  </form>

  <section id="ek" class="scroll-mt-24 grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
    <form method="post" action="/yonetim/bot/promptlar<?= $ek ? '?duzenle=' . (int) $ek['id'] : '' ?>" class="<?= $kutu ?> space-y-4" novalidate>
      <?= csrf_alani() ?><input type="hidden" name="islem" value="ek_kaydet">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon($ek ? 'pencil-simple' : 'plus-circle') ?></span><?= $ek ? 'Yorum promptunu düzenle' : 'Ek yorum promptu ekle' ?></h2>
      <div class="grid gap-4 sm:grid-cols-2">
        <div>
          <label for="ek-ad" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('tag', 'text-base text-brand-600') ?>Başlık (hatırlatıcı ad)</label>
          <input id="ek-ad" name="ad" value="<?= h($ek_veri['ad']) ?>" maxlength="80" placeholder="Örn: Teknik forum yorumu" class="<?= $girdi ?>"<?= $aria('ek_ad') ?>>
          <?= $hata('ek_ad') ?>
        </div>
        <label class="block"><span class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('folder-simple', 'text-base text-brand-600') ?>Kategori <span class="font-normal text-muted">(isteğe bağlı)</span></span><?= y_kategori_secici($agac, 'kategori_id', (int) $ek_veri['kategori_id'], 'Kategoriye bağlı değil', 'h-11 w-full') ?></label>
      </div>
      <p class="-mt-2 text-xs text-muted">Kategoriye bağlı yorum promptu, o kategorideki konulara yorum yazılırken ana promptun yerine kullanılır. Bağlı değilse yalnızca çalıştırıcıda seçildiğinde kullanılır.</p>
      <div>
        <label for="ek-icerik" class="mb-1.5 flex items-center gap-1.5 text-sm font-semibold"><?= ikon('text-align-left', 'text-base text-brand-600') ?>Prompt içeriği</label>
        <textarea id="ek-icerik" name="icerik" rows="9" maxlength="8000" placeholder="Bu promptun tam metnini buraya yazın…" class="<?= $metinAlan ?>"<?= $aria('ek_icerik') ?>><?= h($ek_veri['icerik']) ?></textarea>
        <?= $hata('ek_icerik') ?>
      </div>
      <div class="flex flex-wrap gap-2">
        <button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Promptu kaydet</button>
        <?php if ($ek) { ?><a href="/yonetim/bot/promptlar#ek" class="btn btn-outline"><?= ikon('x') ?>Vazgeç</a><?php } ?>
      </div>
    </form>

    <div class="<?= $kutu ?>">
      <h2 class="kutu-baslik mb-3"><span class="kutu-ikon bg-sky-500/10 text-sky-600 dark:text-sky-400"><?= ikon('stack') ?></span>Ek yorum promptları <span class="text-sm font-semibold text-muted">(<?= count($ek_promptlar) ?>)</span></h2>
      <?php if ($ek_promptlar) { ?>
      <ul class="divide-y divide-line">
        <?php foreach ($ek_promptlar as $p) { ?>
        <li class="flex items-start gap-3 py-3">
          <div class="min-w-0 flex-1">
            <p class="flex flex-wrap items-center gap-2"><b><?= h($p['ad']) ?></b><?php if ($p['kategori_ad']) { ?><span class="inline-flex items-center gap-1 rounded-full bg-violet-500/10 px-2 py-0.5 text-[11px] font-bold text-violet-700 dark:text-violet-300"><?= ikon('folder-simple', 'text-xs') ?><?= h($p['kategori_ad']) ?></span><?php } ?></p>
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
      <p class="rounded-xl border border-dashed border-line px-4 py-8 text-center text-sm text-muted"><?= ikon('stack', 'mb-2 block text-3xl') ?>Henüz ek yorum promptu yok. Belirli bir kategori için farklı bir üslup istiyorsanız soldan ekleyin.</p>
      <?php } ?>
    </div>
  </section>
</div>
