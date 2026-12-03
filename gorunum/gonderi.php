<?php
/**
 * Tek gönderi. Tartışma: Forumly konu kartı (yazar sütunu + içerik + eylemler), kabul edilen çözüm, yanıtlar, yanıt formu.
 * Makale: kapak, yazar satırı, okuma süresi, geniş içerik, ardından yorumlar. Kenarda bilgi, takip, moderasyon ve benzer konular.
 */
$makale = $g['tur'] === 'makale';
$yol = $makale
    ? [['Blog', '/blog'], [$g['kategori_ad'], url('/blog/' . $g['kategori_slug'])], [$g['baslik'], null]]
    : [['Forumlar', '/forumlar'], [$g['kategori_ad'], '/forum/' . $g['kategori_slug']], [$g['baslik'], null]];
$rozetler = '';
if ($g['sabit']) {
    $rozetler .= '<span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-bold ring-1 ring-white/20">' . ikon('push-pin', 'text-sm') . 'Sabit</span>';
}
if ($g['cozum_yanit_id']) {
    $rozetler .= '<span class="inline-flex items-center gap-1 rounded-full bg-emerald-400/25 px-2.5 py-0.5 text-xs font-bold ring-1 ring-white/20">' . ikon('check-circle', 'text-sm') . 'Çözüldü</span>';
}
if ($g['kilitli']) {
    $rozetler .= '<span class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-0.5 text-xs font-bold ring-1 ring-white/20">' . ikon('lock-simple', 'text-sm') . 'Yanıtlara kapalı</span>';
}
if ($g['durum'] === 'taslak') {
    $rozetler .= '<span class="inline-flex items-center gap-1 rounded-full bg-amber-300 px-2.5 py-0.5 text-xs font-bold text-slate-900">Taslak — yalnızca siz görüyorsunuz</span>';
}
$aciklama = '';
bant($g['baslik'], $yol, '', '', $rozetler);
$begendim = !empty($begendiklerim['gonderi'][$g['id']]);
$taslakYanit = (string) ($_SESSION['taslak_yanit'][$g['id']] ?? '');
$yanitEtiketi = $makale ? 'Yorum' : 'Yanıt';
$eylemBtn = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 font-semibold hover:bg-surface-2 hover:text-brand-600';
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_320px]">
  <div class="min-w-0 space-y-5">
    <?php if ($makale) { ?>
    <article id="gonderi" class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
      <?php if ($g['kapak']) { ?><img src="<?= h($g['kapak']) ?>"<?= gorsel_duyarli($g['kapak'], '(min-width: 1440px) 1040px, (min-width: 1024px) calc(100vw - 400px), calc(100vw - 32px)') ?> alt="<?= h($g['baslik']) ?>" width="1200" height="750" fetchpriority="high" class="block h-auto w-full"><?php } ?>
      <div class="px-4 py-5 sm:px-8 sm:py-8">
        <?php $metaKutu = 'flex flex-col items-center gap-1 rounded-xl bg-surface-2 px-2 py-2.5 text-center ring-1 ring-line/60 sm:flex-row sm:gap-2.5 sm:px-3.5 sm:text-left'; $metaIkon = 'inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-brand-600/10 text-lg text-brand-600'; ?>
        <div class="flex flex-col gap-4 border-b border-line pb-5 sm:flex-row sm:items-center sm:justify-between sm:pb-6">
          <a href="<?= h(uye_url($g['yazar'])) ?>" class="group flex min-w-0 items-center gap-3"><img src="<?= h(avatar_url($g['yazar'])) ?>" alt="<?= h(avatar_alt($g['yazar'])) ?>" width="52" height="52" class="h-[52px] w-[52px] shrink-0 rounded-full object-cover ring-2 ring-brand-600/25 ring-offset-2 ring-offset-surface"><span class="min-w-0"><span class="block text-[13px] font-semibold uppercase tracking-wide text-brand-600">Yazar</span><b class="block truncate text-base font-bold text-ink group-hover:text-brand-600"><?= h(gorunen_ad($g['yazar'])) ?></b><span class="block truncate text-sm text-muted"><?= h($g['yazar']['unvan'] ?: rol_adi($g['yazar']['rol'])) ?></span></span></a>
          <ul class="grid grid-cols-3 gap-2 sm:flex sm:shrink-0" aria-label="Yazı bilgileri">
            <li class="<?= $metaKutu ?>"><span class="<?= $metaIkon ?>"><?= ikon('calendar-blank') ?></span><span class="min-w-0"><span class="block text-xs text-muted">Yayın</span><time class="block text-[13px] font-bold text-ink sm:text-sm" datetime="<?= h(iso_tarih($g['olusturma'])) ?>"><?= h(tarih_tr($g['olusturma'])) ?></time></span></li>
            <li class="<?= $metaKutu ?>"><span class="<?= $metaIkon ?>"><?= ikon('clock') ?></span><span class="min-w-0"><span class="block text-xs text-muted">Okuma</span><span class="block text-[13px] font-bold text-ink sm:text-sm"><?= (int) $g['okuma_dk'] ?> dk</span></span></li>
            <li class="<?= $metaKutu ?>"><span class="<?= $metaIkon ?>"><?= ikon('eye') ?></span><span class="min-w-0"><span class="block text-xs text-muted">Görüntülenme</span><span class="block text-[13px] font-bold text-ink sm:text-sm"><?= sayi_kisa($g['goruntulenme']) ?></span></span></li>
          </ul>
        </div>
        <?php if ($g['ozet']) { ?><p class="mt-6 text-lg leading-relaxed text-ink/90"><?= h($g['ozet']) ?></p><?php } ?>
        <div class="icerik icerik--makale mt-6"><?= $g['icerik_html'] ?></div>
        <?php if ($g['guncelleme']) { ?><p class="mt-6 text-sm text-muted">Son güncelleme: <?= h(tarih_tr($g['guncelleme'], true)) ?></p><?php } ?>
        <?php if ($g['etiketler']) { ?><p class="mt-6 flex flex-wrap gap-2"><?php foreach ($g['etiketler'] as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="etiket-cip">#<?= h($e['ad']) ?></a><?php } ?></p><?php } ?>
      </div>
      <?php parca('gonderi-eylemleri', ['g' => $g, 'u' => $u, 'begendim' => $begendim, 'takipte' => $takipte, 'eylemBtn' => $eylemBtn]); ?>
    </article>
    <?php } else { ?>
    <article id="gonderi" class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
      <div class="grid grid-cols-1 md:grid-cols-[200px_minmax(0,1fr)]">
        <?php parca('yazar-kutusu', ['y' => $g['yazar'], 'konu_sahibi' => true]); ?>
        <div class="flex min-w-0 flex-col">
          <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3 text-[13px] text-muted sm:px-5 sm:text-xs"><span class="flex items-center gap-1.5"><?= ikon('clock', 'text-sm') ?><time datetime="<?= h(iso_tarih($g['olusturma'])) ?>"><?= h(tarih_tr($g['olusturma'], true)) ?></time><?php if ($g['guncelleme']) { ?> · düzenlendi<?php } ?></span><span class="font-semibold">#1</span></div>
          <div class="icerik min-w-0 flex-1 px-4 py-5 sm:px-5"><?= $g['icerik_html'] ?></div>
          <?php if ($g['etiketler']) { ?><p class="flex flex-wrap gap-2 px-4 pb-4 sm:px-5"><?php foreach ($g['etiketler'] as $e) { ?><a href="/etiket/<?= h($e['slug']) ?>" class="etiket-cip">#<?= h($e['ad']) ?></a><?php } ?></p><?php } ?>
          <?php parca('gonderi-eylemleri', ['g' => $g, 'u' => $u, 'begendim' => $begendim, 'takipte' => $takipte, 'eylemBtn' => $eylemBtn]); ?>
        </div>
      </div>
    </article>
    <?php } ?>

    <?php if ($cozum && $sayfa === 1) { ?>
    <section class="overflow-hidden rounded-2xl border-2 border-emerald-500/50 bg-emerald-500/5" aria-labelledby="cozum-baslik">
      <div class="flex items-center gap-2 border-b border-emerald-500/30 px-5 py-3"><?= ikon('seal-check', 'text-xl text-emerald-600 dark:text-emerald-400') ?><h2 id="cozum-baslik" class="font-bold text-emerald-800 dark:text-emerald-300">Kabul edilen çözüm</h2><a href="#yanit-<?= (int) $cozum['id'] ?>" class="ml-auto text-xs font-semibold text-emerald-700 hover:underline dark:text-emerald-400">Yanıta git</a></div>
      <div class="px-5 py-4"><p class="mb-2 flex items-center gap-2 text-sm"><img src="<?= h(avatar_url($cozum)) ?>" alt="<?= h(avatar_alt($cozum)) ?>" width="28" height="28" class="h-7 w-7 rounded-full object-cover"><b><?= h(gorunen_ad($cozum)) ?></b></p><div class="icerik line-clamp-6"><?= $cozum['icerik_html'] ?></div></div>
    </section>
    <?php } ?>

    <section aria-labelledby="yanitlar-baslik" class="ekran-disi space-y-5">
      <div class="flex items-center justify-between gap-3"><h2 id="yanitlar-baslik" class="text-lg font-extrabold"><?= sayi_kisa($g['yanit_sayisi']) ?> <?= tr_kucuk($yanitEtiketi) ?></h2><?php if ($g['yanit_sayisi'] > 0 && !$g['kilitli']) { ?><a href="#yanit-yaz" class="btn btn-outline !h-9"><?= ikon('arrow-bend-up-left') ?><?= $yanitEtiketi ?> yaz</a><?php } ?></div>
      <?php foreach ($yanitlar as $i => $y) { $sira = ($sayfa - 1) * 20 + $i + 2; $cozumMu = (int) $g['cozum_yanit_id'] === (int) $y['id']; $yb = !empty($begendiklerim['yanit'][$y['id']]); ?>
      <article id="yanit-<?= (int) $y['id'] ?>" class="scroll-mt-24 overflow-hidden rounded-2xl border bg-surface shadow-sm <?= $cozumMu ? 'border-emerald-500/60 ring-2 ring-emerald-500/20' : 'border-line' ?>">
        <div class="grid grid-cols-1 md:grid-cols-[200px_minmax(0,1fr)]">
          <?php parca('yazar-kutusu', ['y' => $y, 'konu_sahibi' => (int) $y['kullanici_id'] === (int) $g['kullanici_id']]); ?>
          <div class="flex min-w-0 flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-3 text-[13px] text-muted sm:px-5 sm:text-xs"><span class="flex items-center gap-1.5"><?= ikon('clock', 'text-sm') ?><time datetime="<?= h(iso_tarih($y['olusturma'])) ?>"><?= h(zaman_once($y['olusturma'])) ?></time><?php if ($y['guncelleme']) { ?> · düzenlendi<?php } ?><?php if ($cozumMu) { ?><span class="ml-1 inline-flex items-center gap-1 rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('check-circle', 'text-xs') ?>Çözüm</span><?php } ?></span><a href="#yanit-<?= (int) $y['id'] ?>" class="font-semibold hover:text-brand-600">#<?= $sira ?></a></div>
            <div class="icerik min-w-0 flex-1 px-4 py-5 sm:px-5"><?= $y['icerik_html'] ?></div>
            <div class="flex flex-wrap items-center gap-1 border-t border-line px-2 py-2 text-sm text-muted sm:px-3">
              <button type="button" class="<?= $eylemBtn ?> <?= $yb ? 'text-brand-600' : '' ?>" data-begen="yanit" data-id="<?= (int) $y['id'] ?>" aria-pressed="<?= $yb ? 'true' : 'false' ?>"><?= ikon('thumbs-up', 'text-lg') ?><span data-begen-sayi><?= (int) $y['begeni_sayisi'] ?></span><span class="sr-only">beğeni</span></button>
              <?php if ($u && !$g['kilitli']) { ?><button type="button" class="<?= $eylemBtn ?>" data-alinti="<?= h('@' . $y['kadi']) ?>" data-alinti-kaynak="#yanit-metin-<?= (int) $y['id'] ?>"><?= ikon('quotes', 'text-lg') ?><span class="hidden min-[400px]:inline">Alıntıla</span></button><textarea id="yanit-metin-<?= (int) $y['id'] ?>" hidden><?= h($y['icerik']) ?></textarea><?php } ?>
              <?php if (!$makale && yetkili($u, 'cozum_sec', $g)) { ?><form method="post" action="/yanit/<?= (int) $y['id'] ?>/cozum"><?= csrf_alani() ?><button type="submit" class="<?= $eylemBtn ?> text-emerald-700 hover:bg-emerald-500/10 dark:text-emerald-400"><?= ikon('check-circle', 'text-lg') ?><span class="hidden min-[400px]:inline"><?= $cozumMu ? 'Çözümü kaldır' : 'Çözüm olarak işaretle' ?></span></button></form><?php } ?>
              <span class="ml-auto flex items-center">
                <?php if (yetkili($u, 'duzenle', $y)) { ?><a href="/yanit/<?= (int) $y['id'] ?>/duzenle" class="inline-flex h-9 w-9 items-center justify-center rounded-lg hover:bg-surface-2" aria-label="Yanıtı düzenle"><?= ikon('pencil-simple', 'text-lg') ?></a><?php } ?>
                <?php if (yetkili($u, 'sil', $y + ['yanit_sayisi' => 0])) { ?><form method="post" action="/yanit/<?= (int) $y['id'] ?>/sil" data-onay="Bu yanıt silinsin mi?"><?= csrf_alani() ?><button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg hover:bg-rose-500/10 hover:text-rose-600" aria-label="Yanıtı sil"><?= ikon('trash', 'text-lg') ?></button></form><?php } ?>
              </span>
            </div>
          </div>
        </div>
      </article>
      <?php } ?>
      <?php if ($toplam_sayfa > 1) { ?><div class="overflow-hidden rounded-2xl border border-line bg-surface"><?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => (int) $g['yanit_sayisi'], 'limit' => 20]); ?></div><?php } ?>
    </section>

    <section id="yanit-yaz" class="ekran-disi scroll-mt-24 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6" aria-labelledby="yanit-yaz-baslik">
      <h2 id="yanit-yaz-baslik" class="text-lg font-extrabold"><?= $makale ? 'Yorum yazın' : 'Yanıt yazın' ?></h2>
      <?php if ($g['kilitli'] && !yetki_var($u, 'kilitli_yanitla')) { ?>
      <p class="mt-4 flex items-center gap-2 rounded-xl bg-surface-2 px-4 py-3 text-sm text-muted"><?= ikon('lock-simple', 'text-lg') ?>Bu konu yeni yanıtlara kapatıldı.</p>
      <?php } elseif ($u && !yetkili($u, 'yanitla')) { ?>
      <p class="mt-4 flex items-center gap-2 rounded-xl bg-surface-2 px-4 py-3 text-sm text-muted"><?= ikon('prohibit', 'text-lg') ?>Rolünüzün <?= $makale ? 'yorum' : 'yanıt' ?> yazma izni yok.</p>
      <?php } elseif ($u) { ?>
      <form method="post" action="/gonderi/<?= (int) $g['id'] ?>/yanit" class="mt-4 space-y-4" data-yanit-formu>
        <?= csrf_alani() ?>
        <?php parca('editor', ['ad' => 'icerik', 'id' => 'yanit-icerik', 'deger' => $taslakYanit, 'etiket' => $makale ? 'Yorumunuz' : 'Yanıtınız', 'satir' => 6, 'yer' => $makale ? 'Düşüncelerinizi paylaşın…' : 'Yardımcı, nazik ve konuya odaklı bir yanıt yazın…', 'zorunlu' => true]); ?>
        <div class="flex flex-wrap items-center justify-between gap-3"><p class="text-xs text-muted">Göndererek <a href="/kurallar" class="font-semibold text-brand-600 hover:underline">topluluk kurallarını</a> kabul edersiniz.</p><button type="submit" class="btn btn-primary"><?= ikon('paper-plane-tilt') ?>Gönder</button></div>
      </form>
      <?php } else { ?>
      <div class="mt-4 flex flex-col items-start gap-3 rounded-xl bg-surface-2 p-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm text-muted"><?= kayit_acik() ? 'Katılmak için giriş yapın ya da ücretsiz hesap oluşturun.' : 'Yanıt yazmak için giriş yapın.' ?></p><div class="flex gap-2"><a href="<?= h(url('/giris')) ?>" class="btn <?= kayit_acik() ? 'btn-outline' : 'btn-primary' ?>">Giriş yap</a><?php if (kayit_acik()) { ?><a href="/kayit" class="btn btn-primary">Kayıt ol</a><?php } ?></div></div>
      <?php } ?>
    </section>
  </div>

  <aside class="ekran-disi space-y-6 lg:sticky lg:top-6 lg:self-start lg:[content-visibility:visible]" aria-label="Gönderi bilgileri">
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('info') ?></span><?= $makale ? 'Yazı bilgileri' : 'Konu bilgileri' ?></h2>
      <dl class="mt-4 space-y-3 text-sm">
        <div class="flex items-center justify-between gap-4"><dt class="text-muted"><?= $makale ? 'Yazar' : 'Başlatan' ?></dt><dd><a href="<?= h(uye_url($g['yazar'])) ?>" class="font-semibold hover:text-brand-600"><?= h(gorunen_ad($g['yazar'])) ?></a></dd></div>
        <div class="flex items-center justify-between gap-4"><dt class="text-muted"><?= $yanitEtiketi ?></dt><dd class="font-semibold"><?= number_format((int) $g['yanit_sayisi'], 0, ',', '.') ?></dd></div>
        <div class="flex items-center justify-between gap-4"><dt class="text-muted">Görüntülenme</dt><dd class="font-semibold"><?= number_format((int) $g['goruntulenme'], 0, ',', '.') ?></dd></div>
        <div class="flex items-center justify-between gap-4"><dt class="text-muted">Beğeni</dt><dd class="font-semibold" data-begen-ozet><?= (int) $g['begeni_sayisi'] ?></dd></div>
        <div class="flex items-center justify-between gap-4"><dt class="text-muted">Son etkinlik</dt><dd class="font-semibold"><?= h(zaman_once($g['son_etkinlik'])) ?></dd></div>
      </dl>
      <?php if ($g['katilimcilar']) { ?><p class="mt-4 text-xs font-semibold text-muted">Katılımcılar</p><p class="mt-2 flex -space-x-2"><?php foreach ($g['katilimcilar'] as $k) { ?><a href="<?= h(uye_url($k)) ?>" title="<?= h(gorunen_ad($k)) ?>"><img src="<?= h(avatar_url($k)) ?>" alt="<?= h(gorunen_ad($k)) ?>" width="32" height="32" loading="lazy" class="h-8 w-8 rounded-full object-cover ring-2 ring-surface"></a><?php } ?></p><?php } ?>
    </section>
    <?php if (yetkili($u, 'sabitle') || yetkili($u, 'kilitle') || yetkili($u, 'one_cikar')) { ?>
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('shield-check') ?></span>Moderasyon</h2>
      <div class="mt-4 grid grid-cols-1 gap-2">
        <?php foreach (['sabitle' => [$g['sabit'] ? 'Sabitlemeyi kaldır' : 'Sabitle', 'push-pin'], 'kilitle' => [$g['kilitli'] ? 'Yanıtlara aç' : 'Yanıtlara kapat', 'lock-simple'], 'one_cikar' => [$g['one_cikan'] ? 'Öne çıkarmayı kaldır' : 'Anasayfada öne çıkar', 'star']] as $eylem => [$ad, $ik]) { if (!yetkili($u, $eylem)) { continue; } ?>
        <form method="post" action="/gonderi/<?= (int) $g['id'] ?>/islem"><?= csrf_alani() ?><input type="hidden" name="eylem" value="<?= h($eylem) ?>"><button type="submit" class="btn btn-outline w-full justify-start"><?= ikon($ik) ?><?= h($ad) ?></button></form>
        <?php } ?>
      </div>
    </section>
    <?php } ?>
    <?php if ($benzerler) { ?>
    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm">
      <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('link-simple') ?></span>Benzer konular</h2>
      <ul class="mt-4 space-y-4"><?php foreach ($benzerler as $b) { ?><li><a href="<?= h($b['url']) ?>" class="block text-sm font-semibold leading-snug hover:text-brand-600"><?= h($b['baslik']) ?></a><span class="text-[13px] text-muted sm:text-xs"><?= sayi_kisa($b['yanit_sayisi']) ?> yanıt · <?= h(zaman_once($b['son_etkinlik'])) ?></span></li><?php } ?></ul>
    </section>
    <?php } ?>
  </aside>
</div>
