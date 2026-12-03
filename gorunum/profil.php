<?php
/** Üye profili: kapak bandı, avatar, bilgiler, istatistikler ve sekmeler (konular / makaleler / yanıtlar) */
$benim = $u && (int) $u['id'] === (int) $p['id'];
$eylem = $benim ? '<a href="/hesap" class="inline-flex h-11 items-center gap-2 rounded-xl bg-white/15 px-5 text-sm font-bold ring-1 ring-white/25 hover:bg-white/25">' . ikon('gear-six') . 'Profili düzenle</a>' : '';
ob_start(); ?>
<div class="container-site pb-14 pt-2 lg:pb-16 lg:pt-4">
  <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:items-end sm:text-left">
    <img src="<?= h(avatar_url($p)) ?>" alt="<?= h(avatar_alt($p)) ?>" width="112" height="112" class="h-24 w-24 rounded-full object-cover ring-4 ring-white/30 sm:h-28 sm:w-28">
    <div class="min-w-0 flex-1">
      <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl"><?= h(gorunen_ad($p)) ?></h1>
      <p class="mt-1 flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-sm text-white/80 sm:justify-start"><span>@<?= h($p['kadi']) ?></span><span class="rounded-md bg-white/15 px-2 py-0.5 text-xs font-bold"><?= h(rol_adi($p['rol'])) ?></span><?php if ($p['unvan']) { ?><span><?= h($p['unvan']) ?></span><?php } ?><?php if ($p['konum']) { ?><span class="inline-flex items-center gap-1"><?= ikon('map-pin') ?><?= h($p['konum']) ?></span><?php } ?><span class="inline-flex items-center gap-1"><?= ikon('calendar-blank') ?><?= h(AYLAR[(int) date('n', strtotime($p['olusturma']))] . ' ' . date('Y', strtotime($p['olusturma']))) ?>'den beri üye</span></p>
    </div>
    <?= $eylem ?>
  </div>
</div>
<?php $GLOBALS['SAYFA_BANT'] = ob_get_clean(); ?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[320px_minmax(0,1fr)]">
  <aside class="space-y-6" aria-label="Üye bilgileri">
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <dl class="grid grid-cols-2 gap-3 text-center"><?php foreach ([['İtibar', $p['itibar']], ['Beğeni', $begeni], ['Konu', $p['gonderi_sayisi']], ['Yanıt', $p['yanit_sayisi']], ['Çözüm', $p['cozum_sayisi']]] as $i => [$ad, $d]) { ?><div class="rounded-xl bg-surface-2 py-3 <?= $i === 0 ? 'col-span-2' : '' ?>"><dt class="text-xs text-muted"><?= h($ad) ?></dt><dd class="<?= $i === 0 ? 'text-2xl' : 'text-lg' ?> font-extrabold"><?= number_format((int) $d, 0, ',', '.') ?></dd></div><?php } ?></dl>
    </section>
    <?php if ($p['biyografi'] || $p['web']) { ?>
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('user-circle') ?></span>Hakkında</h2>
      <?php if ($p['biyografi']) { ?><p class="mt-3 whitespace-pre-line text-sm text-muted"><?= h($p['biyografi']) ?></p><?php } ?>
      <?php if ($p['web']) { ?><a href="<?= h($p['web']) ?>" rel="nofollow ugc noopener" target="_blank" class="mt-3 inline-flex max-w-full items-center gap-1.5 truncate text-sm font-semibold text-brand-600 hover:underline"><?= ikon('link-simple') ?><?= h(preg_replace('~^https?://~', '', $p['web'])) ?></a><?php } ?>
    </section>
    <?php } ?>
    <p class="text-center text-xs text-muted">Son görülme: <?= $p['son_gorulme'] ? h(zaman_once($p['son_gorulme'])) : '—' ?></p>
  </aside>
  <section class="min-w-0" aria-label="Gönderiler">
    <form method="post" action="<?= h(url('/liste')) ?>" class="mb-4 flex gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:inline-flex" role="group" aria-label="Profil sekmeleri">
      <input type="hidden" name="yol" value="<?= h(uye_url($p)) ?>">
      <?php foreach (['konular' => 'Tartışmalar', 'makaleler' => 'Blog', 'yanitlar' => 'Yanıtlar'] as $d => $ad) { ?><button type="submit" name="sekme" value="<?= h($d) ?>" class="tab-btn inline-flex items-center" aria-pressed="<?= $sekme === $d ? 'true' : 'false' ?>"><?= h($ad) ?></button><?php } ?>
    </form>
    <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
      <?php if ($liste && $sekme === 'yanitlar') { ?>
      <ul class="divide-y divide-line"><?php foreach ($liste as $y) { ?><li class="px-5 py-4"><p class="text-xs text-muted"><?= h(zaman_once($y['olusturma'])) ?> · <a href="<?= h(gonderi_url(['id' => $y['gonderi_id'], 'slug' => $y['slug'], 'tur' => $y['tur']])) ?>#yanit-<?= (int) $y['id'] ?>" class="font-semibold text-ink hover:text-brand-600"><?= h($y['baslik']) ?></a><?php if ((int) $y['cozum_yanit_id'] === (int) $y['id']) { ?> <span class="ml-1 rounded-md bg-emerald-500/10 px-1.5 py-0.5 font-bold text-emerald-700 dark:text-emerald-400">Çözüm</span><?php } ?></p><div class="icerik mt-2 line-clamp-3 text-sm"><?= $y['icerik_html'] ?></div></li><?php } ?></ul>
      <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 20]); ?>
      <?php } elseif ($liste) { ?>
      <ul class="divide-y divide-line"><?php foreach ($liste as $g) { parca('konu-satiri', ['g' => $g, 'baslik_etiketi' => 'h2']); } ?></ul>
      <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 20]); ?>
      <?php } else { parca('bos', ['ikon' => 'note-blank', 'baslik' => 'Burada henüz bir şey yok']); } ?>
    </div>
  </section>
</div>
