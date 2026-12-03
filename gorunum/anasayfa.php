<?php
/**
 * Anasayfa: başlık bandında 16:10 öne çıkan gönderi + "aklınızda ne var" kutusu + topluluk nabzı;
 * son konular (sekmeli), klasik forum listesi + kenar çubuğu (haftanın gündemi, onur listesi, yanıt bekleyenler, etiketler),
 * son çözülenler, öne çıkan üye ve son makaleler.
 */
$st = $istatistik;
$cozumOrani = $st['tartisma'] ? (int) round($st['cozulen'] * 100 / $st['tartisma']) : 0;
$u = aktif_kullanici();
ob_start();
?>
<div class="container-site pb-10 pt-2 lg:pb-14">
  <h1 class="sr-only"><?= h(ayar('site.ad')) ?> — <?= h(ayar('site.aciklama')) ?></h1>
  <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 lg:gap-5">
    <?php if ($one_cikan) { $kapak = $one_cikan['kapak'] ?: '/assets/img/covers/c08.svg'; ?>
    <article class="group relative flex flex-col overflow-hidden rounded-3xl bg-white/[.06] ring-1 ring-white/15 lg:col-span-7 lg:backdrop-blur">
      <div class="relative aspect-[16/10] overflow-hidden bg-black/20">
        <img src="<?= h($kapak) ?>"<?= gorsel_duyarli($kapak, '(min-width: 1440px) 785px, (min-width: 1024px) 55vw, calc(100vw - 32px)') ?> alt="<?= h($one_cikan['baslik']) ?>" width="1200" height="750" fetchpriority="high" class="h-full w-full object-cover transition-transform duration-700 group-hover:scale-[1.03]">
        <span class="absolute left-4 top-4 inline-flex items-center gap-1.5 rounded-full bg-amber-300 px-3 py-1 text-[11px] font-extrabold uppercase tracking-wider text-slate-900 shadow-lg shadow-black/20 sm:left-5 sm:top-5"><?= ikon('star', 'text-sm') ?><?= $one_cikan['tur'] === 'makale' ? 'Öne çıkan blog yazısı' : 'Öne çıkan tartışma' ?></span>
      </div>
      <div class="flex flex-1 flex-col p-5 sm:p-6">
        <h2 class="text-xl font-extrabold leading-snug tracking-tight sm:text-2xl"><a href="<?= h($one_cikan['url']) ?>" class="after:absolute after:inset-0 hover:text-amber-200"><?= h($one_cikan['baslik']) ?></a></h2>
        <?php if ($one_cikan['ozet']) { ?><p class="mt-2 line-clamp-2 text-sm text-white/75 sm:text-[15px]"><?= h($one_cikan['ozet']) ?></p><?php } ?>
        <p class="mt-auto flex flex-wrap items-center gap-x-3 gap-y-2 pt-4 text-sm text-white/80">
          <span class="flex -space-x-2"><img src="<?= h(avatar_url($one_cikan['yazar'])) ?>" alt="<?= h(avatar_alt($one_cikan['yazar'])) ?>" width="32" height="32" class="h-8 w-8 rounded-full object-cover ring-2 ring-white/20"><?php foreach (array_slice($one_cikan['katilimcilar'], 0, 2) as $k) { ?><img src="<?= h(avatar_url($k)) ?>" alt="<?= h(avatar_alt($k)) ?>" width="32" height="32" loading="lazy" class="h-8 w-8 rounded-full object-cover ring-2 ring-white/20"><?php } ?></span>
          <span class="font-semibold text-white"><?= h(gorunen_ad($one_cikan['yazar'])) ?></span>
          <span class="ml-auto flex items-center gap-3">
            <span class="inline-flex items-center gap-1"><?= ikon('chat-circle', 'text-base') ?><?= sayi_kisa($one_cikan['yanit_sayisi']) ?><span class="sr-only"> yanıt</span></span>
            <span class="inline-flex items-center gap-1"><?= ikon('eye', 'text-base') ?><?= sayi_kisa($one_cikan['goruntulenme']) ?><span class="sr-only"> görüntülenme</span></span>
          </span>
        </p>
      </div>
    </article>
    <?php } ?>
    <div class="flex flex-col gap-4 lg:gap-5 <?= $one_cikan ? 'lg:col-span-5' : 'lg:col-span-12' ?>">
      <div class="rounded-3xl bg-surface p-5 text-ink shadow-xl shadow-black/20 sm:p-6">
        <div class="flex items-center gap-3">
          <?php if ($u) { ?><img src="<?= h(avatar_url($u)) ?>" alt="<?= h(avatar_alt($u)) ?>" width="44" height="44" class="h-11 w-11 shrink-0 rounded-2xl object-cover"><?php } else { ?><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-brand-50 text-brand-600 dark:bg-brand-500/10 dark:text-brand-300"><?= ikon('lightbulb', 'text-xl') ?></span><?php } ?>
          <div class="min-w-0"><h2 class="font-extrabold leading-tight">Aklınızda ne var?</h2><p class="text-xs text-muted">Soru sorun, deneyiminizi paylaşın, tartışma başlatın.</p></div>
        </div>
        <?php if ($u) { ?>
        <form action="/yeni" method="get" class="mt-4 flex items-center gap-1.5 rounded-2xl border border-line bg-surface-2 p-1.5 transition-shadow focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/20">
          <label for="hizli-baslik" class="sr-only">Konu başlığı</label>
          <input id="hizli-baslik" type="text" name="baslik" maxlength="160" placeholder="Bir tartışma başlatın…" class="h-11 min-w-0 flex-1 border-0 bg-transparent px-3 text-base focus:outline-none focus:ring-0 sm:text-sm">
          <button type="submit" class="btn btn-primary !h-11 shrink-0 !rounded-xl !px-4"><?= ikon('paper-plane-tilt', 'text-lg') ?><span class="hidden min-[380px]:inline">Yaz</span></button>
        </form>
        <div class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
          <a href="/yeni" class="inline-flex items-center gap-1 rounded-full bg-surface-2 px-2.5 py-1 font-semibold hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-brand-500/10"><?= ikon('question', 'text-sm') ?>Soru sor</a>
          <?php if (yetkili($u, 'makale_yaz')) { ?><a href="/yeni?tur=makale" class="inline-flex items-center gap-1 rounded-full bg-surface-2 px-2.5 py-1 font-semibold hover:bg-brand-50 hover:text-brand-600 dark:hover:bg-brand-500/10"><?= ikon('article', 'text-sm') ?>Blog yaz</a><?php } ?>
        <?php } else { ?>
        <p class="mt-4 rounded-2xl bg-surface-2 px-4 py-3 text-sm text-muted">Konu açmak, yanıt yazmak ve beğenmek için topluluğa katılın.</p>
        <div class="mt-3 grid grid-cols-1 gap-2 min-[400px]:grid-cols-2">
          <?php if (kayit_acik()) { ?><a href="<?= h(url('/kayit')) ?>" class="btn btn-primary !h-11 !rounded-xl"><?= ikon('user-plus', 'text-lg') ?>Ücretsiz kayıt ol</a><?php } ?>
          <a href="<?= h(url('/giris')) ?>" class="btn !h-11 !rounded-xl border border-line bg-surface hover:bg-surface-2<?= kayit_acik() ? '' : ' min-[400px]:col-span-2' ?>"><?= ikon('sign-in', 'text-lg') ?>Giriş yap</a>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-1.5 text-xs">
        <?php } ?>
          <?php foreach (array_slice($etiketler, 0, 3) as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="etiket-cip">#<?= h($e['ad']) ?></a><?php } ?>
        </div>
      </div>
      <section class="flex flex-1 flex-col rounded-3xl bg-white/[.07] p-5 ring-1 ring-white/15 sm:p-6 lg:backdrop-blur" aria-labelledby="topluluk-nabzi">
        <div class="flex items-center justify-between gap-3">
          <h2 id="topluluk-nabzi" class="font-extrabold">Topluluk nabzı</h2>
          <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-400/15 px-2.5 py-1 text-[11px] font-bold text-emerald-300"><span class="h-1.5 w-1.5 rounded-full bg-emerald-400 motion-safe:animate-pulse"></span>Son 7 gün</span>
        </div>
        <ul class="mt-4 grid flex-1 grid-cols-2 gap-3">
          <?php foreach ([
              ['users', 'bg-sky-400/15 text-sky-300', $st['uye'] ?? 0, 'Üye', (int) ($st['uye_hafta'] ?? 0)],
              ['chat-circle-dots', 'bg-violet-400/15 text-violet-300', $st['gonderi'] ?? 0, 'Konu ve blog yazısı', (int) ($st['gonderi_hafta'] ?? 0)],
              ['arrow-bend-up-left', 'bg-amber-400/15 text-amber-300', $st['yanit'] ?? 0, 'Yanıt', (int) ($st['yanit_hafta'] ?? 0)],
              ['seal-check', 'bg-emerald-400/15 text-emerald-300', $st['cozulen'] ?? 0, 'Çözülen soru', null],
          ] as [$ik, $renk, $deger, $ad, $hafta]) { ?>
          <li class="flex flex-col justify-between gap-3 rounded-2xl bg-white/[.06] p-4 ring-1 ring-white/10 transition-colors hover:bg-white/[.1]">
            <div class="flex items-center justify-between gap-2">
              <span class="flex h-9 w-9 items-center justify-center rounded-xl <?= $renk ?>"><?= ikon($ik, 'text-xl') ?></span>
              <?php if ($hafta !== null) { ?><span class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-[11px] font-bold <?= $hafta > 0 ? 'bg-emerald-400/15 text-emerald-300' : 'bg-white/10 text-white/60' ?>"><?= $hafta > 0 ? ikon('arrow-up-right', 'text-xs') : '' ?>+<?= sayi_kisa($hafta) ?><span class="sr-only"> bu hafta</span></span><?php } ?>
            </div>
            <div><b class="block text-2xl font-extrabold leading-none sm:text-3xl"><?= sayi_kisa($deger) ?></b><span class="mt-1 block text-xs font-semibold text-white/70 sm:text-sm"><?= h($ad) ?></span></div>
          </li>
          <?php } ?>
        </ul>
        <div class="mt-4">
          <div class="flex items-center justify-between text-xs font-semibold"><span class="text-white/70">Soruların çözüm oranı</span><span class="text-sm font-extrabold">%<?= $cozumOrani ?></span></div>
          <div class="mt-2 h-2 overflow-hidden rounded-full bg-white/10" role="img" aria-label="Soruların yüzde <?= $cozumOrani ?> kadarı çözüldü"><div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-teal-300" style="width: <?= max(2, $cozumOrani) ?>%"></div></div>
        </div>
      </section>
    </div>
  </div>
</div>
<?php
$GLOBALS['SAYFA_BANT'] = ob_get_clean();
?>

<div class="container-site mt-10 grid grid-cols-1 gap-8 lg:mt-12 lg:grid-cols-[minmax(0,1fr)_340px]">
  <div class="min-w-0 space-y-12 lg:space-y-16">
    <section aria-labelledby="son-konular">
      <div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="flex min-w-0 items-center gap-3"><span class="bolum-ikon"><?= ikon('chats-circle') ?></span><div class="min-w-0"><h2 id="son-konular" class="text-xl font-extrabold tracking-tight sm:text-2xl">Son konular</h2><p class="mt-0.5 text-sm text-muted">Topluluğun şu anda konuştukları.</p></div></div>
        <div class="flex w-full gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:w-auto" role="group" aria-label="Sıralama" data-akis-sekmeler>
          <?php foreach (ANASAYFA_SEKMELERI as $d => $ad) { ?><button type="button" class="tab-btn inline-flex items-center" data-akis-sekme="<?= $d ?>" aria-pressed="<?= $sekme === $d ? 'true' : 'false' ?>" aria-controls="akis-liste"><?= h($ad) ?></button><?php } ?>
        </div>
      </div>
      <div id="akis-liste" class="relative overflow-hidden rounded-2xl border border-line bg-surface shadow-sm transition-opacity aria-busy:opacity-60" data-akis="/parca/anasayfa" aria-live="polite" aria-busy="false">
        <?php parca('anasayfa-konular', ['konular' => $konular, 'toplam' => $toplam, 'sekme' => $sekme, 'sayfa' => $sayfa]); ?>
      </div>
      <p class="mt-4 text-right"><a href="/konular" class="link-arrow text-sm">Tüm konular <?= ikon('arrow-right') ?></a></p>
    </section>

    <section id="forumlar" class="ekran-disi scroll-mt-24" aria-labelledby="forumlar-baslik">
      <div class="mb-5 flex flex-wrap items-end justify-between gap-x-4 gap-y-2"><div class="flex min-w-0 flex-1 basis-72 items-center gap-3"><span class="bolum-ikon"><?= ikon('squares-four') ?></span><div class="min-w-0"><h2 id="forumlar-baslik" class="text-xl font-extrabold tracking-tight sm:text-2xl">Forumlar</h2><p class="mt-0.5 text-sm text-muted">Sorunuzu doğru forumda açın; her forumun son mesajını buradan takip edin.</p></div></div><a href="/forumlar" class="link-arrow ml-auto shrink-0 text-sm">Tüm forumlar <?= ikon('arrow-right') ?></a></div>
      <?php parca('forum-tablosu', ['agac' => $agac, 'sonlar' => $son_mesajlar]); ?>
    </section>

    <?php if ($cozulenler) { ?>
    <section class="ekran-disi" aria-labelledby="cozulenler">
      <div class="mb-5 flex flex-wrap items-end justify-between gap-x-4 gap-y-2"><div class="flex min-w-0 flex-1 basis-72 items-center gap-3"><span class="bolum-ikon"><?= ikon('seal-check') ?></span><div class="min-w-0"><h2 id="cozulenler" class="text-xl font-extrabold tracking-tight sm:text-2xl">Son çözülenler</h2><p class="mt-0.5 text-sm text-muted">Bu hafta birine yardımcı olan yanıtlar.</p></div></div><?= liste_dugmesi('/konular', 'cozulmus', 'Tümü ' . ikon('arrow-right'), 'link-arrow ml-auto shrink-0 text-sm') ?></div>
      <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <?php foreach ($cozulenler as $c) { ?>
        <li class="group relative flex flex-col rounded-2xl border border-line bg-surface p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
          <div class="flex items-center justify-between gap-2"><span class="inline-flex items-center gap-1 rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('check-circle', 'text-xs') ?>Çözüldü</span><span class="text-xs text-muted"><?= h(zaman_once($c['son_etkinlik'])) ?></span></div>
          <h3 class="mt-3 font-bold leading-snug"><a href="<?= h(gonderi_url($c)) ?>" class="after:absolute after:inset-0 group-hover:text-brand-600"><?= h($c['baslik']) ?></a></h3>
          <p class="mt-auto flex items-center gap-2 pt-4 text-xs text-muted"><img src="<?= h(avatar_url($c)) ?>" alt="<?= h(avatar_alt($c)) ?>" width="24" height="24" loading="lazy" class="h-6 w-6 rounded-full object-cover"><span>Çözen <b class="text-ink"><?= h(gorunen_ad($c)) ?></b></span><span class="ml-auto inline-flex items-center gap-1"><?= ikon('chat-circle', 'text-sm') ?><?= sayi_kisa($c['yanit_sayisi']) ?></span></p>
        </li>
        <?php } ?>
      </ul>
    </section>
    <?php } ?>

    <?php if ($one_uye) { ?>
    <section class="ekran-disi overflow-hidden rounded-3xl bg-gradient-to-br from-brand-50 to-surface p-6 ring-1 ring-line sm:p-8" aria-labelledby="ayin-uyesi">
      <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
        <div class="relative mx-auto shrink-0 sm:mx-0"><img src="<?= h(avatar_url($one_uye)) ?>" alt="<?= h(avatar_alt($one_uye)) ?>" width="112" height="112" loading="lazy" class="h-28 w-28 rounded-full object-cover ring-4 ring-surface"><span class="absolute -bottom-2 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full bg-brand-600 px-3 py-1 text-[10px] font-bold uppercase tracking-wider text-white dark:text-page">Ayın üyesi</span></div>
        <div class="min-w-0 text-center sm:text-left">
          <p class="eyebrow">Topluluktan</p>
          <h2 id="ayin-uyesi" class="mt-1 text-2xl font-extrabold tracking-tight"><?= h(gorunen_ad($one_uye)) ?></h2>
          <?php if ($one_uye['biyografi']) { ?><p class="mt-2 max-w-xl text-muted">“<?= h(kisalt($one_uye['biyografi'], 180)) ?>”</p><?php } ?>
          <dl class="mt-4 flex justify-center gap-6 text-sm sm:justify-start"><div><dt class="text-muted">Yanıt</dt><dd class="font-bold"><?= sayi_kisa($one_uye['yanit_sayisi']) ?></dd></div><div><dt class="text-muted">Çözüm</dt><dd class="font-bold"><?= sayi_kisa($one_uye['cozum_sayisi']) ?></dd></div><div><dt class="text-muted">Üyelik</dt><dd class="font-bold"><?= date('Y', strtotime($one_uye['olusturma'])) ?></dd></div></dl>
          <a href="<?= h(uye_url($one_uye)) ?>" class="link-arrow mt-4 text-sm">Profili görüntüle <?= ikon('arrow-right') ?></a>
        </div>
      </div>
    </section>
    <?php } ?>

    <?php if ($makaleler) { ?>
    <section class="ekran-disi" aria-labelledby="son-makaleler">
      <div class="mb-5 flex flex-wrap items-end justify-between gap-x-4 gap-y-2"><div class="flex min-w-0 flex-1 basis-72 items-center gap-3"><span class="bolum-ikon"><?= ikon('article') ?></span><div class="min-w-0"><h2 id="son-makaleler" class="text-xl font-extrabold tracking-tight sm:text-2xl">Blog</h2><p class="mt-0.5 text-sm text-muted">Rehberler, incelemeler ve topluluktan yazılar.</p></div></div><a href="/blog" class="link-arrow ml-auto shrink-0 text-sm">Tüm blog yazıları <?= ikon('arrow-right') ?></a></div>
      <div class="relative flex snap-x snap-mandatory gap-4 overflow-x-auto no-scrollbar sm:grid sm:grid-cols-2 sm:overflow-visible xl:grid-cols-3" data-kaydirici aria-roledescription="carousel" aria-label="Blog yazıları">
        <?php foreach ($makaleler as $i => $g) { ?><div class="w-full shrink-0 snap-center snap-always sm:w-auto" id="blog-kart-<?= $i ?>" aria-roledescription="slide" aria-label="<?= $i + 1 ?> / <?= count($makaleler) ?>"><?php parca('makale-karti', ['g' => $g]); ?></div><?php } ?>
      </div>
      <?php if (count($makaleler) > 1) { ?>
      <div class="mt-4 flex items-center justify-center gap-2 sm:hidden" data-kaydirici-noktalar>
        <?php foreach ($makaleler as $i => $g) { ?><button type="button" class="group flex h-9 min-w-9 items-center justify-center rounded-full" data-kaydirici-nokta="<?= $i ?>" aria-controls="blog-kart-<?= $i ?>" aria-label="<?= $i + 1 ?>. yazı: <?= h($g['baslik']) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><span class="block h-2 w-2 rounded-full bg-line transition-all group-aria-[current=true]:w-6 group-aria-[current=true]:bg-brand-600"></span></button><?php } ?>
      </div>
      <?php } ?>
    </section>
    <?php } ?>
  </div>

  <aside class="ekran-disi space-y-6 lg:[content-visibility:visible]" aria-label="Kenar çubuğu">
    <?php if ($trend) { ?>
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-rose-500/10 text-rose-600 dark:text-rose-400"><?= ikon('trend-up') ?></span>Haftanın gündemi</h2>
      <ol class="mt-4 space-y-4">
        <?php foreach ($trend as $i => $g) { ?><li class="flex gap-3"><span class="w-5 shrink-0 text-lg font-extrabold leading-tight text-brand-600"><?= $i + 1 ?></span><div class="min-w-0"><a href="<?= h($g['url']) ?>" class="block text-sm font-semibold leading-snug hover:text-brand-600"><?= h($g['baslik']) ?></a><span class="text-xs text-muted"><?= sayi_kisa($g['yanit_sayisi']) ?> yanıt · <?= h(zaman_once($g['son_etkinlik'])) ?></span></div></li><?php } ?>
      </ol>
    </section>
    <?php } ?>
    <?php if (count($onur) >= 3) { $sira = [1, 0, 2]; $yukseklik = ['h-28 bg-amber-400', 'h-20 bg-slate-300 dark:bg-slate-600', 'h-14 bg-orange-300 dark:bg-orange-700']; ?>
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <div class="flex items-center justify-between"><h2 class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('trophy') ?></span>Onur listesi</h2><span class="text-xs text-muted">itibar</span></div>
      <ol class="mt-6 flex items-end gap-2">
        <?php foreach ($sira as $s) { $o = $onur[$s]; ?><li class="flex flex-1 flex-col items-center" style="order:<?= $s === 0 ? 2 : ($s === 1 ? 1 : 3) ?>"><a href="<?= h(uye_url($o)) ?>" class="flex flex-col items-center"><img src="<?= h(avatar_url($o)) ?>" alt="<?= h(avatar_alt($o)) ?>" width="48" height="48" loading="lazy" class="h-12 w-12 rounded-full object-cover"><b class="mt-1.5 max-w-full truncate text-xs"><?= h(gorunen_ad($o)) ?></b></a><span class="text-[11px] text-muted"><?= number_format((int) $o['itibar'], 0, ',', '.') ?></span><div class="mt-2 flex w-full items-start justify-center rounded-t-xl pt-2 text-lg font-extrabold text-white/90 <?= $yukseklik[$s] ?>" aria-label="<?= $s + 1 ?>. sıra"><?= $s + 1 ?></div></li><?php } ?>
      </ol>
    </section>
    <?php } ?>
    <?php if ($bekleyen) { ?>
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('question') ?></span>Yanıt bekleyenler</h2>
      <ul class="mt-4 space-y-4">
        <?php foreach ($bekleyen as $g) { ?><li class="flex gap-3"><span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-amber-500"></span><div class="min-w-0"><a href="<?= h($g['url']) ?>" class="block text-sm font-semibold leading-snug hover:text-brand-600"><?= h($g['baslik']) ?></a><span class="text-xs text-muted"><?= h(zaman_once($g['olusturma'])) ?> · <?= h($g['kategori_ad']) ?></span></div></li><?php } ?>
      </ul>
      <?= liste_dugmesi('/konular', 'yanitsiz', 'Yardım edin ' . ikon('arrow-right'), 'link-arrow mt-4 text-sm') ?>
    </section>
    <?php } ?>
    <?php if ($etiketler) { ?>
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('hash') ?></span>Gündemdeki etiketler</h2>
      <p class="mt-4 flex flex-wrap gap-1.5"><?php foreach ($etiketler as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="etiket-cip">#<?= h($e['ad']) ?><small><?= sayi_kisa($e['kullanim']) ?></small></a><?php } ?></p>
    </section>
    <?php } ?>
  </aside>
</div>
