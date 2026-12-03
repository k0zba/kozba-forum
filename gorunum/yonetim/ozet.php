<?php
/** Yönetim özeti: sayılar, dikkat isteyenler, son üyeler, son gönderiler, son işlemler */
require_once __DIR__ . '/_yardimci.php';
$st = $istatistik;
$yonetici = yetki_var($u, 'uye_yonet');
$kutular = [
    ['users', 'Aktif üye', $st['uye'] ?? 0, '+' . ($st['uye_hafta'] ?? 0) . ' bu hafta', $yonetici ? '/yonetim/uyeler' : null, 'bg-sky-500/10 text-sky-600 dark:text-sky-400', 'from-sky-500/10'],
    ['chats-circle', 'Yayındaki gönderi', $st['gonderi'] ?? 0, '+' . ($st['gonderi_hafta'] ?? 0) . ' bu hafta', '/yonetim/gonderiler?durum=yayinda', 'bg-violet-500/10 text-violet-600 dark:text-violet-400', 'from-violet-500/10'],
    ['arrow-bend-up-left', 'Yanıt', $st['yanit'] ?? 0, '+' . ($st['yanit_hafta'] ?? 0) . ' bu hafta', '/yonetim/yanitlar', 'bg-amber-500/10 text-amber-600 dark:text-amber-400', 'from-amber-500/10'],
    ['seal-check', 'Çözülen soru', $st['cozulen'] ?? 0, ($st['tartisma'] ?? 0) . ' tartışmadan', '/yonetim/gonderiler?ozel=cozuldu', 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400', 'from-emerald-500/10'],
];
$dikkat = array_filter([
    $yonetici && $bekleyen_uye ? ['hourglass', $bekleyen_uye . ' üye e-posta doğrulaması bekliyor', '/yonetim/uyeler?durum=bekliyor', 'amber'] : null,
    $yonetici && $askida_uye ? ['prohibit', $askida_uye . ' üye askıda', '/yonetim/uyeler?durum=askida', 'rose'] : null,
    $taslak ? ['note-pencil', $taslak . ' gönderi taslakta ya da onay bekliyor', '/yonetim/gonderiler?durum=taslak', 'sky'] : null,
    $silinen ? ['trash', $silinen . ' silinmiş gönderi (geri alınabilir)', '/yonetim/gonderiler?durum=silindi', 'slate'] : null,
]);
?>
<div class="space-y-6">
  <ul class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <?php foreach ($kutular as [$ik, $ad, $deger, $alt, $adres, $renk, $zemin]) { $artis = str_starts_with($alt, '+'); ?>
    <li class="group relative overflow-hidden rounded-2xl border border-line bg-surface p-4 shadow-sm sm:p-5 <?= $adres ? 'transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md' : '' ?>">
      <span class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-gradient-to-br <?= $zemin ?> to-transparent" aria-hidden="true"></span>
      <div class="relative flex items-start justify-between gap-3">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl <?= $renk ?>"><?= ikon($ik, 'text-[22px]') ?></span>
        <span class="hidden items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-bold sm:inline-flex <?= $artis ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-400' : 'bg-surface-2 text-muted' ?>"><?php if ($artis) { echo ikon('trend-up', 'text-xs'); } ?><?= h($alt) ?></span>
      </div>
      <p class="relative mt-4 text-[26px] font-extrabold leading-none tracking-tight sm:text-[32px]"><?= number_format((int) $deger, 0, ',', '.') ?></p>
      <p class="relative mt-1.5 flex items-center gap-1 text-sm font-semibold text-muted"><?php if ($adres) { ?><a href="<?= h($adres) ?>" class="after:absolute after:inset-0 group-hover:text-brand-600"><?= h($ad) ?></a><?= ikon('arrow-right', 'text-xs opacity-0 transition-opacity group-hover:opacity-100') ?><?php } else { echo h($ad); } ?></p>
      <p class="relative mt-0.5 text-xs font-semibold <?= $artis ? 'text-emerald-700 dark:text-emerald-400' : 'text-muted' ?> sm:hidden"><?= h($alt) ?></p>
    </li>
    <?php } ?>
  </ul>

  <?php
  $gk = $grafik;
  $toplamlar = fn(array $a) => number_format(array_sum($a), 0, ',', '.');
  $grafikler = [
      ['icerik-grafik', 'Mesajlar ve konular', 'Yayımlanan yanıt ve konu sayısı', [['Mesajlar', '#38a3f1', $gk['mesajlar']], ['Konular', '#f59e0b', $gk['konular']]]],
      ['uye-grafik', 'Üyeler', 'Yeni kayıtlar ve siteyi açan / katkı veren üyeler', [['Üye kayıtları', '#38a3f1', $gk['kayitlar']], ['Aktif kullanıcılar', '#f59e0b', $gk['aktif']]]],
  ];
  ?>
  <section class="rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="istatistikler">
    <div class="flex flex-col gap-3 border-b border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
      <div><h2 id="istatistikler" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('chart-line-up') ?></span>İstatistikler</h2><p class="pl-[2.625rem] text-xs text-muted"><?= h(y_gun_adi($gk['gunler'][0])) ?> – <?= h(y_gun_adi(end($gk['gunler']))) ?></p></div>
      <nav aria-label="Dönem" class="flex gap-1 rounded-xl bg-surface-2 p-1"><?php foreach ([7 => '7 gün', 30 => '30 gün', 90 => '90 gün'] as $gd => $gad) { ?><a href="/yonetim?gun=<?= $gd ?>" class="tab-btn inline-flex items-center"<?= $donem === $gd ? ' aria-current="page"' : '' ?>><?= $gad ?></a><?php } ?></nav>
    </div>
    <div class="grid grid-cols-1 gap-6 p-5 xl:grid-cols-2">
      <?php foreach ($grafikler as [$gid, $gbaslik, $galt, $gseri]) { ?>
      <figure class="min-w-0">
        <figcaption class="mb-3 flex flex-wrap items-end justify-between gap-x-4 gap-y-2">
          <span><span class="block text-sm font-bold"><?= h($gbaslik) ?></span><span class="block text-xs text-muted"><?= h($galt) ?></span></span>
          <span class="flex flex-wrap gap-3 text-xs font-semibold"><?php foreach ($gseri as [$sad, $srenk, $sdeger]) { ?><span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background:<?= $srenk ?>"></span><?= h($sad) ?> <span class="font-extrabold"><?= $toplamlar($sdeger) ?></span></span><?php } ?></span>
        </figcaption>
        <?= y_grafik($gid, $gbaslik . ' (' . $donem . ' gün)', $gk['gunler'], $gseri) ?>
      </figure>
      <?php } ?>
    </div>
  </section>

  <?php if ($dikkat) { ?>
  <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm" aria-labelledby="dikkat">
    <h2 id="dikkat" class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('warning-circle') ?></span>Dikkat isteyenler</h2>
    <ul class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
      <?php foreach ($dikkat as [$ik, $metin, $adres, $renk]) { ?><li><a href="<?= h($adres) ?>" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold hover:bg-surface-2"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg <?= renk_sinifi($renk, 'ikon') ?>"><?= ikon($ik, 'text-lg') ?></span><span class="flex-1"><?= h($metin) ?></span><?= ikon('caret-right', 'text-muted') ?></a></li><?php } ?>
    </ul>
  </section>
  <?php } ?>

  <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
    <?php if ($yeni_uyeler) { ?>
    <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="yeni-uyeler">
      <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 id="yeni-uyeler" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('user-plus') ?></span>Son kayıt olanlar</h2><a href="/yonetim/uyeler" class="text-sm font-semibold text-brand-600 hover:underline">Tümü</a></div>
      <ul class="divide-y divide-line">
        <?php foreach ($yeni_uyeler as $p) { ?><li><a href="/yonetim/uye/<?= (int) $p['id'] ?>" class="flex items-center gap-3 px-5 py-3 hover:bg-surface-2/60"><img src="<?= h(avatar_url($p)) ?>" alt="<?= h(avatar_alt($p)) ?>" width="36" height="36" class="h-9 w-9 rounded-full object-cover"><span class="min-w-0 flex-1"><span class="block truncate text-sm font-semibold"><?= h(gorunen_ad($p)) ?> <span class="font-normal text-muted">@<?= h($p['kadi']) ?></span></span><span class="block text-xs text-muted"><?= h(zaman_once($p['olusturma'])) ?></span></span><?= y_rozet($p['durum']) ?></a></li><?php } ?>
      </ul>
    </section>
    <?php } ?>
    <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="son-gonderi">
      <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 id="son-gonderi" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('chats-circle') ?></span>Son gönderiler</h2><a href="/yonetim/gonderiler" class="text-sm font-semibold text-brand-600 hover:underline">Tümü</a></div>
      <ul class="divide-y divide-line">
        <?php foreach ($son_gonderiler as $g) { ?><li class="flex items-center gap-3 px-5 py-3 transition-colors hover:bg-surface-2/50"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-surface-2 text-muted"><?= ikon($g['tur'] === 'makale' ? 'article' : 'chat-circle', 'text-lg') ?></span><span class="min-w-0 flex-1"><a href="<?= h(gonderi_url($g)) ?>" class="block truncate text-sm font-semibold hover:text-brand-600"><?= h($g['baslik']) ?></a><span class="block text-xs text-muted">@<?= h($g['kadi']) ?> · <?= h($g['kategori_ad']) ?> · <?= h(zaman_once($g['olusturma'])) ?></span></span><?= y_rozet($g['durum']) ?></li><?php } ?>
      </ul>
    </section>
  </div>

  <?php if ($son_kayitlar) { ?>
  <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="son-islem">
    <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 id="son-islem" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('clock-counter-clockwise') ?></span>Son yönetim işlemleri</h2><a href="/yonetim/kayitlar" class="text-sm font-semibold text-brand-600 hover:underline">Tümü</a></div>
    <ul class="divide-y divide-line"><?php foreach ($son_kayitlar as $k) { [$ik, $ad] = y_kayit($k); ?><li class="flex items-start gap-3 px-5 py-3 text-sm transition-colors hover:bg-surface-2/50"><?= ikon($ik, 'mt-0.5 text-lg text-muted') ?><span class="min-w-0 flex-1"><b><?= h($ad) ?></b> <span class="text-muted">— <?= h($k['ayrinti']) ?></span><span class="block text-xs text-muted">@<?= h($k['kadi'] ?? '?') ?> · <?= h(zaman_once($k['olusturma'])) ?></span></span></li><?php } ?></ul>
  </section>
  <?php } ?>

  <?php if ($sunucu) { $sorun = array_filter($sunucu, fn($r) => $r[2] === 'kotu'); $uyari = array_filter($sunucu, fn($r) => $r[2] === 'uyari'); ?>
  <details class="group rounded-2xl border border-line bg-surface shadow-sm" id="sunucu">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4 [&::-webkit-details-marker]:hidden">
      <span><span class="block font-bold">Sunucu ortam raporu</span><span class="block text-xs text-muted">PHP <?= h(PHP_VERSION) ?> · <?= $sorun ? count($sorun) . ' sorun' : ($uyari ? count($uyari) . ' öneri' : 'Her şey yolunda') ?></span></span>
      <?= ikon('caret-down', 'text-lg text-muted transition-transform group-open:rotate-180') ?>
    </summary>
    <div class="border-t border-line px-5 pb-5 pt-4">
      <?php if ($sorun) { ?>
      <p class="mb-4 flex items-start gap-2 rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900 dark:border-rose-800 dark:bg-rose-950 dark:text-rose-100"><?= ikon('warning-circle', 'mt-0.5 text-lg shrink-0') ?>Gerekli bazı bileşenler eksik: <?= h(implode(', ', array_column($sorun, 0))) ?>. Barındırma panelinden etkinleştirin.</p>
      <?php } elseif (version_compare(PHP_VERSION, '8.5.0', '>=')) { ?>
      <p class="mb-4 flex items-start gap-2 rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950 dark:text-emerald-100"><?= ikon('check-circle', 'mt-0.5 text-lg shrink-0') ?>Önerilen PHP sürümüne sahipsiniz; forumun bütün özellikleri bu sunucuda çalışır.</p>
      <?php } else { ?>
      <p class="mb-4 flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100"><?= ikon('warning', 'mt-0.5 text-lg shrink-0') ?>PHP 8.5 ya da üzeri önerilir; şu an <?= h(PHP_VERSION) ?> kullanılıyor.</p>
      <?php } ?>
      <dl class="grid grid-cols-1 text-sm lg:grid-cols-2 lg:gap-x-8">
        <?php foreach ($sunucu as [$rad, $rdeger, $rdurum, $ripucu]) { $renk = ['iyi' => 'text-emerald-700 dark:text-emerald-400', 'uyari' => 'text-amber-700 dark:text-amber-400', 'kotu' => 'text-rose-700 dark:text-rose-400'][$rdurum ?? ''] ?? ''; ?>
        <div class="flex items-start justify-between gap-4 border-b border-line py-2.5">
          <dt class="text-muted"><?= h($rad) ?><?php if ($ripucu !== '') { ?><span class="block text-[11px] opacity-80"><?= h($ripucu) ?></span><?php } ?></dt>
          <dd class="min-w-0 break-words text-right font-semibold <?= $renk ?>"><?php if ($rdurum) { ?><?= ikon($rdurum === 'iyi' ? 'check-circle' : ($rdurum === 'uyari' ? 'warning' : 'x-circle'), 'mr-1 align-[-2px]') ?><?php } ?><?= h($rdeger) ?></dd>
        </div>
        <?php } ?>
      </dl>
    </div>
  </details>
  <?php } ?>
</div>
