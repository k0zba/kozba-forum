<?php
/**
 * AI Bot › Genel durum: istatistik kartları, görev işleyici (sırada bekleyen görevleri canlı çalıştırır), günlük görev
 * (kullanıcı / yorum / konu sayısı, yorum tipi, Bugün çalıştır, Durdur), çalıştırıcılar, hızlı işlemler ve son işlemler.
 * Değişkenler: $istatistik, $gorev, $yapi, $bekleyen, $planli, $sonraki, $son_gorevler, $agac, $promptlar, $cron_son, $isle
 */
require_once __DIR__ . '/_yardimci.php';
$kutu = 'rounded-2xl border border-line bg-surface shadow-sm';
$sayi = fn(int $n) => number_format($n, 0, ',', '.');
$hazir = $yapi['anahtar'] !== '';
$secAlan = 'h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm';
$yanitPromptlari = array_filter($promptlar, fn($p) => $p['tur'] === 'yanit');
$konuPromptlari = array_filter($promptlar, fn($p) => $p['tur'] === 'konu');
$promptSec = function (array $liste, string $bos = 'Ana prompt') {
    if (!$liste) {
        return '';
    }
    $s = '<select name="prompt_id" class="h-10 w-full rounded-xl border border-line bg-surface px-3 text-sm sm:w-44" aria-label="Prompt"><option value="">' . h($bos) . '</option>';
    foreach ($liste as $p) {
        $s .= '<option value="' . (int) $p['id'] . '">' . h($p['ad']) . '</option>';
    }
    return $s . '</select>';
};
$calistirici = function (string $eylem, string $ikon, string $baslik, string $aciklama, string $dugme, string $ek = '', int $enCok = 20, string $dugmeIkon = 'paper-plane-tilt') {
    ob_start(); ?>
<li>
  <form method="post" action="/yonetim/bot/calistir" class="flex flex-col gap-3 px-4 py-4 sm:px-6 lg:flex-row lg:items-center">
    <?= csrf_alani() ?><input type="hidden" name="eylem" value="<?= h($eylem) ?>">
    <div class="flex min-w-0 flex-1 items-start gap-3">
      <span class="kutu-ikon mt-0.5 shrink-0 bg-brand-600/10 text-brand-600"><?= ikon($ikon) ?></span>
      <span class="min-w-0"><span class="block font-bold"><?= h($baslik) ?></span><span class="block text-sm text-muted"><?= h($aciklama) ?></span></span>
    </div>
    <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap lg:justify-end">
      <?= $ek ?>
      <?= y_adet('adet', 1, $enCok) ?>
      <button type="submit" class="btn btn-primary !h-10 min-w-[8.5rem] flex-1 justify-center sm:flex-none"><?= ikon($dugmeIkon) ?><?= h($dugme) ?></button>
    </div>
  </form>
</li>
<?php return (string) ob_get_clean();
};
?>
<div class="space-y-6">
  <?= y_bot_sekmeler('') ?>

  <?php if (!$hazir) { ?>
  <div class="flex flex-col gap-3 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100 sm:flex-row sm:items-center">
    <?= ikon('warning', 'shrink-0 text-xl') ?><p class="flex-1"><b><?= h($yapi['ad']) ?></b> için API anahtarı girilmemiş. Yorum ve konu üretmek için önce sağlayıcıyı ve anahtarı kaydedin. Bot hesabı açmak anahtarsız da çalışır.</p>
    <a href="/yonetim/bot/ayarlar" class="btn btn-primary !h-10 justify-center"><?= ikon('key') ?>Ayarlara git</a>
  </div>
  <?php } ?>

  <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <?php foreach ([
        ['users-three', 'Kullanıcı', $istatistik['uye'], 'Aktif ' . $sayi($istatistik['uye_aktif']), 'bg-sky-500/10 text-sky-600 dark:text-sky-400', 'text-emerald-600 dark:text-emerald-400'],
        ['folder-simple', 'Kategori', $istatistik['kategori'], $sayi($istatistik['forum']) . ' forum', 'bg-violet-500/10 text-violet-600 dark:text-violet-400', 'text-muted'],
        ['chats-circle', 'Yorum', $istatistik['yanit'], 'Bugün ' . $sayi($istatistik['bugun']) . ' görev' . ($istatistik['hata_bugun'] ? ' · ' . $istatistik['hata_bugun'] . ' hata' : ''), 'bg-orange-500/10 text-orange-600 dark:text-orange-400', $istatistik['hata_bugun'] ? 'text-rose-600 dark:text-rose-400' : 'text-muted'],
        ['article', 'Konu', $istatistik['konu'], 'Botların açtığı', 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400', 'text-muted'],
    ] as [$ik, $ad, $n, $alt, $renk, $altRenk]) { ?>
    <div class="<?= $kutu ?> flex items-center gap-3 p-4 sm:gap-4 sm:p-5">
      <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl sm:h-12 sm:w-12 <?= $renk ?>"><?= ikon($ik, 'text-2xl') ?></span>
      <div class="min-w-0"><p class="text-sm font-semibold text-muted"><?= h($ad) ?></p><p class="text-2xl font-extrabold leading-tight"><?= $sayi($n) ?></p><p class="truncate text-xs font-semibold <?= $altRenk ?>"><?= h($alt) ?></p></div>
    </div>
    <?php } ?>
  </div>

  <?php if ($bekleyen > 0) { ?>
  <section id="isleyici" class="<?= $kutu ?> scroll-mt-24 p-4 sm:p-6" data-bot-isleyici data-adres="/yonetim/bot/isle" aria-live="polite">
    <div class="flex flex-wrap items-center gap-3">
      <span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('robot') ?></span>
      <div class="min-w-0 flex-1"><h2 class="font-bold">Görev işleyici</h2><p class="text-sm text-muted" data-bot-durum>Sırada <b data-bot-sayac><?= $bekleyen ?></b> görev var; başlatılıyor…</p></div>
      <button type="button" class="btn btn-outline !h-9 text-sm" data-bot-dur><?= ikon('stop', 'text-base') ?>Durdur</button>
    </div>
    <ol class="mt-4 max-h-60 space-y-1.5 overflow-y-auto text-sm" data-bot-gunluk></ol>
    <p class="mt-3 flex items-center gap-1 text-xs text-muted"><?= ikon('info', 'text-sm') ?>Sayfayı kapatırsanız kalan görevleri arka plan cron çalıştırır.</p>
  </section>
  <?php } ?>

  <section id="gorev" class="<?= $kutu ?> scroll-mt-24" aria-labelledby="gorev-b">
    <div class="flex flex-col gap-2 border-b border-line px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
      <h2 id="gorev-b" class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('calendar-check') ?></span>Genel görev</h2>
      <p class="max-w-3xl text-xs text-muted lg:text-right">Bot hesapları "Bugün çalıştır"da hemen açılır; yorum ve konular <?= (int) $gorev['saat'] ?> saate yayılır. Panel kapalı olsa da arka plan cron devam eder. Durdurulana kadar her gün tekrar eder.</p>
    </div>
    <form method="post" action="/yonetim/bot/gorev" class="space-y-4 p-4 sm:p-6">
      <?= csrf_alani() ?>
      <div class="grid grid-cols-2 gap-3 md:grid-cols-3 2xl:grid-cols-6">
        <label class="block"><span class="mb-1 flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('user-plus', 'text-sm') ?>Kullanıcı / gün</span><input type="number" name="uye_gun" min="0" max="50" value="<?= (int) $gorev['uye_gun'] ?>" class="<?= $secAlan ?>"></label>
        <label class="block"><span class="mb-1 flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('chat-circle-dots', 'text-sm') ?>Yorum / gün</span><input type="number" name="yorum_gun" min="0" max="200" value="<?= (int) $gorev['yorum_gun'] ?>" class="<?= $secAlan ?>"></label>
        <label class="block"><span class="mb-1 flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('note-pencil', 'text-sm') ?>Konu / gün</span><input type="number" name="konu_gun" min="0" max="50" value="<?= (int) $gorev['konu_gun'] ?>" class="<?= $secAlan ?>"></label>
        <label class="block"><span class="mb-1 flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('list-bullets', 'text-sm') ?>Yorum tipi</span><select name="yorum_tipi" class="<?= $secAlan ?>"><?php foreach (BOT_YANIT_HEDEFLERI as $d => [$ad]) { ?><option value="<?= $d ?>"<?= $gorev['yorum_tipi'] === $d ? ' selected' : '' ?>><?= h($ad) ?></option><?php } ?></select></label>
        <label class="block"><span class="mb-1 flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('folder-simple', 'text-sm') ?>Kategori</span><?= y_kategori_secici($agac, 'kategori_id', (int) $gorev['kategori_id'], 'Tümü', 'w-full') ?></label>
        <div class="grid grid-cols-2 gap-2">
          <label class="block"><span class="mb-1 flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('clock', 'text-sm') ?>Başlangıç</span><select name="baslangic" class="<?= $secAlan ?> !px-2"><?php for ($s = 0; $s < 24; $s++) { ?><option value="<?= $s ?>"<?= $gorev['baslangic'] === $s ? ' selected' : '' ?>><?= sprintf('%02d:00', $s) ?></option><?php } ?></select></label>
          <label class="block"><span class="mb-1 flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('hourglass', 'text-sm') ?>Süre (saat)</span><input type="number" name="saat" min="1" max="24" value="<?= (int) $gorev['saat'] ?>" class="<?= $secAlan ?>"></label>
        </div>
      </div>
      <div class="flex flex-col gap-3 border-t border-line pt-4 lg:flex-row lg:items-center">
        <p class="flex flex-1 flex-wrap items-center gap-x-2 gap-y-1 text-sm">
          <?php if ($gorev['acik']) { ?><span class="inline-flex items-center gap-1 font-bold text-emerald-600 dark:text-emerald-400"><?= ikon('check-circle') ?>Aktif</span><?php } else { ?><span class="inline-flex items-center gap-1 font-bold text-muted"><?= ikon('pause') ?>Kapalı</span><?php } ?>
          <span class="text-muted"><?php
            if ($gorev['acik'] && $gorev['gun'] === date('Y-m-d')) {
                echo 'Bugünün planı hazır: ' . $planli . ' görev bekliyor' . ($sonraki ? ', sıradaki ' . h(date('H:i', strtotime((string) $sonraki))) : '') . '.';
            } elseif ($gorev['acik']) {
                echo 'Bugünün işi bekliyor — arka plan cron saat ' . sprintf('%02d:00', $gorev['baslangic']) . '’dan sonra planlayacak.';
            } else {
                echo 'Ayarları yapıp "Bugün çalıştır"a basın.' . ($planli ? ' Elle sıraya alınmış ' . $planli . ' görev var.' : '');
            }
          ?></span>
          <span class="inline-flex items-center gap-1 text-xs text-muted"><?= ikon('clock-counter-clockwise', 'text-sm') ?>Son cron: <?= $cron_son !== '' ? h(zaman_once($cron_son)) : 'hiç çalışmadı' ?></span>
        </p>
        <div class="flex flex-wrap gap-2">
          <button type="submit" name="islem" value="kaydet" class="btn btn-outline !h-10 flex-1 justify-center sm:flex-none"><?= ikon('floppy-disk') ?>Kaydet</button>
          <button type="submit" name="islem" value="baslat" class="btn btn-primary !h-10 flex-1 justify-center sm:flex-none"><?= ikon('play') ?>Bugün çalıştır</button>
          <?php if ($gorev['acik']) { ?><button type="submit" name="islem" value="durdur" class="btn !h-10 flex-1 justify-center bg-rose-600 text-white hover:bg-rose-700 sm:flex-none" data-onay="Günlük görev durdurulsun ve planlı görevler iptal edilsin mi?"><?= ikon('stop') ?>Durdur</button><?php } ?>
        </div>
      </div>
    </form>
  </section>

  <section class="<?= $kutu ?>" aria-labelledby="calistir-b">
    <div class="flex flex-col gap-1 border-b border-line px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
      <h2 id="calistir-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('play') ?></span>Çalıştır</h2>
      <p class="flex items-center gap-1 text-xs text-muted"><?= ikon('robot', 'text-sm') ?>Yorumlar ve konular aktif botlar arasında rastgele dağılır · <?= h($yapi['ad'] . ' / ' . $yapi['model']) ?></p>
    </div>
    <ul class="divide-y divide-line">
      <?= $calistirici('uye', 'user-plus', 'Kullanıcı oluştur', 'Yeni bot forum hesabı aç (anahtar gerekmez)', 'Oluştur', '', 50, 'user-plus') ?>
      <?= $calistirici('yanit', 'chat-circle-dots', 'Yorum at', 'Son 20 cevapsız konudan rastgele', 'Yorum at', $promptSec($yanitPromptlari)) ?>
      <?= $calistirici('kategori_yanit', 'folder-simple', 'Kategori yorum', 'Seçilen kategorideki son 20 cevapsızdan rastgele', 'Yorum at', y_kategori_secici($agac, 'kategori_id', 0, 'Kategori seç', 'w-full sm:w-48') . $promptSec($yanitPromptlari)) ?>
      <?= $calistirici('rastgele_yanit', 'shuffle', 'Rastgele yorum', 'Son 1 yıldaki 100 cevapsız konudan rastgele', 'Yorum at', $promptSec($yanitPromptlari)) ?>
      <?= $calistirici('son_yanit', 'chats-circle', 'Son konulara yorum', 'Son etkin 20 konudan rastgele (cevaplı olabilir)', 'Yorum at', $promptSec($yanitPromptlari)) ?>
      <?= $calistirici('konu', 'note-pencil', 'Konu aç', 'Botlara açık forumlardan rastgele birinde yeni konu', 'Konu aç', $promptSec($konuPromptlari, 'Varsayılan şablon'), 10, 'note-pencil') ?>
      <?= $calistirici('kategori_konu', 'stack', 'Kategori konu', 'Seçilen kategoride yeni konu', 'Konu aç', y_kategori_secici($agac, 'kategori_id', 0, 'Kategori seç', 'w-full sm:w-48') . $promptSec($konuPromptlari, 'Varsayılan şablon'), 10, 'note-pencil') ?>
    </ul>
  </section>

  <section aria-labelledby="hizli-b">
    <h2 id="hizli-b" class="kutu-baslik mb-3"><span class="kutu-ikon bg-sky-500/10 text-sky-600 dark:text-sky-400"><?= ikon('lightning') ?></span>Hızlı işlemler</h2>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6">
      <?php
      $karolar = [['/yonetim/kategoriler', 'folder-simple-plus', 'Kategoriler', 'border-sky-500/40'], ['/yonetim/bot/promptlar#ana', 'pencil-simple-line', 'Promptlar', 'border-line'],
          ['/yonetim/bot/kullanicilar', 'user-plus', 'Kullanıcılar', 'border-emerald-500/40'], ['/yonetim/bot/ayarlar', 'gear-six', 'Ayarlar', 'border-teal-500/40']];
      $renkler = ['tarz' => 'border-amber-500/50', 'baslik' => 'border-violet-500/50', 'kelime' => 'border-sky-500/50', 'stil' => 'border-line', 'dil' => 'border-emerald-500/50', 'perspektif' => 'border-teal-500/50', 'paragraf' => 'border-amber-500/50'];
      foreach (BOT_SECENEKLER as $a => [$ad, $ik]) {
          $karolar[] = ['/yonetim/bot/promptlar#secenek-' . $a, $ik, $ad, $renkler[$a]];
      }
      foreach ($karolar as [$adres, $ik, $ad, $cerceve]) { ?>
      <a href="<?= h($adres) ?>" class="flex flex-col items-center justify-center gap-2 rounded-2xl border-2 <?= $cerceve ?> bg-surface px-3 py-5 text-center text-sm font-bold shadow-sm transition-colors hover:border-brand-500 hover:text-brand-600"><?= ikon($ik, 'text-2xl text-brand-600') ?><?= h($ad) ?></a>
      <?php } ?>
    </div>
  </section>

  <section class="<?= $kutu ?>" aria-labelledby="son-b">
    <div class="flex items-center justify-between gap-3 border-b border-line px-4 py-4 sm:px-6">
      <h2 id="son-b" class="kutu-baslik"><span class="kutu-ikon bg-slate-500/10 text-slate-600 dark:text-slate-300"><?= ikon('clock-counter-clockwise') ?></span>Son işlemler</h2>
      <?php if ($bekleyen + $planli) { ?><span class="inline-flex items-center gap-1 text-xs font-semibold text-muted"><?= ikon('hourglass', 'text-sm') ?><?= $bekleyen + $planli ?> görev sırada</span><?php } ?>
    </div>
    <?php if ($son_gorevler) { ?>
    <ul class="divide-y divide-line text-sm">
      <?php foreach ($son_gorevler as $g) { $iyi = $g['durum'] === 'tamam'; ?>
      <li class="flex items-start gap-3 px-4 py-3 sm:px-6">
        <span class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg <?= $iyi ? 'bg-emerald-500/10 text-emerald-600' : 'bg-rose-500/10 text-rose-600' ?>"><?= ikon($iyi ? ($g['tur'] === 'konu' ? 'note-pencil' : 'chat-circle-dots') : 'warning-circle', 'text-base') ?></span>
        <div class="min-w-0 flex-1">
          <p class="<?= $iyi ? '' : 'text-rose-700 dark:text-rose-300' ?>"><?php if ($iyi && $g['g_slug'] !== null) { ?><a href="<?= h(gonderi_url(['id' => $g['gonderi_id'], 'slug' => $g['g_slug'], 'tur' => $g['g_tur']]) . ($g['yanit_id'] ? '#yanit-' . (int) $g['yanit_id'] : '')) ?>"class="hover:text-brand-600" target="_blank" rel="noopener"><?= h($g['sonuc']) ?></a><?php } else { ?><?= h($g['sonuc']) ?><?php } ?></p>
          <p class="mt-0.5 text-xs text-muted"><?= $g['tur'] === 'konu' ? 'Konu' : 'Yanıt · ' . h(BOT_YANIT_HEDEFLERI[$g['hedef']][0] ?? $g['hedef']) ?> · <?= $g['kaynak'] === 'gorev' ? 'günlük görev' : 'elle' ?> · <?= h(zaman_once($g['bitis'] ?? $g['zaman'])) ?></p>
        </div>
      </li>
      <?php } ?>
    </ul>
    <?php } else { ?>
    <p class="px-4 py-10 text-center text-sm text-muted sm:px-6"><?= ikon('robot', 'mb-2 block text-3xl') ?>Henüz bot işlemi yok. Önce birkaç bot hesabı açın, sonra "Yorum at" ya da "Konu aç" ile deneyin.</p>
    <?php } ?>
  </section>
</div>
