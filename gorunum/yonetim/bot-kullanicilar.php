<?php
/**
 * AI Bot › Kullanıcılar: bot hesapları listesi (etkin / pasif, katkı sayıları, son bot işlemi), toplu hesap açma,
 * var olan bir üyeyi bot listesine ekleme, pasifleştirme ve listeden çıkarma. Değişkenler: $liste, $toplam, $sayfa
 */
require_once __DIR__ . '/_yardimci.php';
$kutu = 'rounded-2xl border border-line bg-surface shadow-sm';
$kucuk = 'inline-flex h-8 items-center gap-1 rounded-lg px-2.5 text-xs font-semibold transition-colors';
?>
<div class="space-y-6">
  <?= y_bot_sekmeler('/kullanicilar') ?>

  <div class="grid gap-4 lg:grid-cols-2">
    <form method="post" class="<?= $kutu ?> flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:p-5">
      <?= csrf_alani() ?><input type="hidden" name="islem" value="olustur">
      <div class="flex min-w-0 flex-1 items-start gap-3"><span class="kutu-ikon shrink-0 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><?= ikon('user-plus') ?></span><span><span class="block font-bold">Bot hesabı oluştur</span><span class="block text-sm text-muted">Türkçe, doğal görünen kullanıcı adlarıyla; kayıt tarihleri geçmişe yayılır.</span></span></div>
      <div class="flex items-center gap-2"><?= y_adet('adet', 5, 50) ?><button type="submit" class="btn btn-primary !h-10 flex-1 justify-center"><?= ikon('user-plus') ?>Oluştur</button></div>
    </form>
    <form method="post" class="<?= $kutu ?> flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:p-5">
      <?= csrf_alani() ?><input type="hidden" name="islem" value="ekle">
      <div class="flex min-w-0 flex-1 items-start gap-3"><span class="kutu-ikon shrink-0 bg-sky-500/10 text-sky-600 dark:text-sky-400"><?= ikon('user-switch') ?></span><span><span class="block font-bold">Var olan üyeyi ekle</span><span class="block text-sm text-muted">Kendi açtığınız bir hesabı bot görevlerinde kullanın.</span></span></div>
      <div class="flex items-center gap-2"><label class="sr-only" for="bk-kadi">Kullanıcı adı</label><input id="bk-kadi" name="kadi" required placeholder="@kullaniciadi" class="h-10 w-full min-w-0 rounded-xl border border-line bg-surface px-3 text-sm sm:w-44"><button type="submit" class="btn btn-outline !h-10 shrink-0"><?= ikon('plus') ?>Ekle</button></div>
    </form>
  </div>

  <section class="<?= $kutu ?> overflow-hidden" aria-labelledby="bk-liste">
    <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-4 sm:px-6">
      <h2 id="bk-liste" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('users-three') ?></span>Bot hesapları</h2>
      <span class="inline-flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('users', 'text-sm') ?><?= number_format($toplam, 0, ',', '.') ?> hesap</span>
    </div>
    <?php if ($liste) { ?>
    <ul class="divide-y divide-line">
      <?php foreach ($liste as $k) { $etkin = (int) $k['bot_aktif'] === 1 && $k['durum'] === 'aktif'; ?>
      <li class="flex flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:px-6 <?= $etkin ? '' : 'bg-surface-2/40' ?>">
        <div class="flex min-w-0 flex-1 items-center gap-3">
          <img src="<?= h(avatar_url($k)) ?>" alt="<?= h(avatar_alt($k)) ?>" width="40" height="40" loading="lazy" class="h-10 w-10 shrink-0 rounded-full object-cover <?= $etkin ? '' : 'opacity-50 grayscale' ?>">
          <div class="min-w-0">
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1"><a href="/yonetim/uye/<?= (int) $k['id'] ?>" class="font-semibold hover:text-brand-600"><?= h(gorunen_ad($k)) ?></a><span class="text-sm text-muted">@<?= h($k['kadi']) ?></span><?= $etkin ? '<span class="rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">Etkin</span>' : ($k['durum'] !== 'aktif' ? y_rozet($k['durum']) : '<span class="rounded-full bg-surface-2 px-2 py-0.5 text-[11px] font-bold text-muted">Pasif</span>') ?></p>
            <p class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-muted"><span class="inline-flex items-center gap-1"><?= ikon('note-pencil', 'text-sm') ?><?= (int) $k['gonderi_sayisi'] ?> konu</span><span class="inline-flex items-center gap-1"><?= ikon('chat-circle-dots', 'text-sm') ?><?= (int) $k['yanit_sayisi'] ?> yanıt</span><span class="inline-flex items-center gap-1"><?= ikon('calendar-check', 'text-sm') ?>Üyelik <?= h(tarih_tr($k['olusturma'])) ?></span><span class="inline-flex items-center gap-1"><?= ikon('clock', 'text-sm') ?>Son bot işi: <?= $k['son_bot'] ? h(zaman_once($k['son_bot'])) : '—' ?></span></p>
          </div>
        </div>
        <div class="flex shrink-0 flex-wrap gap-1.5">
          <a href="<?= h(uye_url($k)) ?>" target="_blank" rel="noopener" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600"><?= ikon('arrow-square-out') ?>Profil</a>
          <form method="post"><?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button type="submit" name="islem" value="degistir" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600"><?= ikon((int) $k['bot_aktif'] ? 'pause' : 'play') ?><?= (int) $k['bot_aktif'] ? 'Pasifleştir' : 'Etkinleştir' ?></button></form>
          <form method="post" data-onay="@<?= h($k['kadi']) ?> bot listesinden çıkarılsın mı? İçeriği olmayan bot hesabı tamamen silinir."><?= csrf_alani() ?><input type="hidden" name="id" value="<?= (int) $k['id'] ?>"><button type="submit" name="islem" value="cikar" class="<?= $kucuk ?> bg-rose-500/10 text-rose-700 hover:bg-rose-500/20 dark:text-rose-400"><?= ikon('user-minus') ?>Çıkar</button></form>
        </div>
      </li>
      <?php } ?>
    </ul>
    <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 50]); ?>
    <?php } else { parca('bos', ['ikon' => 'robot', 'baslik' => 'Henüz bot hesabı yok']); } ?>
  </section>
</div>
