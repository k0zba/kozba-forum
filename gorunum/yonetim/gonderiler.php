<?php
/**
 * Gönderi yönetimi: durum sekmeleri, arama / tür / forum / özellik filtreleri, toplu işlem çubuğu (sil, geri al, yayınla,
 * taşı, sabitle, kilitle, öne çıkar, kalıcı sil) ve satır başı hızlı işlemler. Mobilde satırlar kart düzenindedir.
 */
require_once __DIR__ . '/_yardimci.php';
$tumu = array_sum($sayilar);
$yonetici = yetki_var($u, 'kalici_sil');
$donus = $_SERVER['REQUEST_URI'] ?? '/yonetim/gonderiler';
$kucuk = 'inline-flex h-8 items-center gap-1 rounded-lg px-2.5 text-xs font-semibold transition-colors';
?>
<div class="space-y-4">
  <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
    <div class="flex gap-1 overflow-x-auto rounded-xl bg-surface-2 p-1 no-scrollbar sm:inline-flex" role="group" aria-label="Duruma göre">
      <?= y_sekme('Tümü', ['durum' => null], $durum === '', $tumu) ?><?= y_sekme('Yayında', ['durum' => 'yayinda'], $durum === 'yayinda', (int) ($sayilar['yayinda'] ?? 0)) ?><?= y_sekme('Taslak', ['durum' => 'taslak'], $durum === 'taslak', (int) ($sayilar['taslak'] ?? 0)) ?><?= y_sekme('Onay bekleyen', ['durum' => 'beklemede'], $durum === 'beklemede', (int) ($sayilar['beklemede'] ?? 0)) ?><?= y_sekme('Silinen', ['durum' => 'silindi'], $durum === 'silindi', (int) ($sayilar['silindi'] ?? 0)) ?>
    </div>
    <a href="/yonetim/gonderi/yeni<?= $kategori ? '?kategori=' . $kategori : '' ?>" class="btn btn-primary shrink-0 justify-center"><?= ikon('plus') ?>Yeni gönderi</a>
  </div>

  <form method="get" class="grid grid-cols-1 gap-3 rounded-2xl border border-line bg-surface p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_auto_auto_auto_auto]" role="search">
    <?php if ($durum) { ?><input type="hidden" name="durum" value="<?= h($durum) ?>"><?php } ?>
    <label class="sr-only" for="g-q">Ara</label><input id="g-q" type="search" name="q" value="<?= h($q) ?>" placeholder="Başlık, kullanıcı adı ya da #numara…" class="h-11 min-w-0 rounded-xl border border-line bg-surface-2 px-4 text-base focus:border-brand-500 focus:outline-none sm:col-span-2 sm:text-sm xl:col-span-1">
    <label class="sr-only" for="g-tur">Tür</label><select id="g-tur" name="tur" class="h-11 rounded-xl border border-line bg-surface-2 px-3 text-sm"><option value="">Tüm türler</option><option value="tartisma"<?= $tur === 'tartisma' ? ' selected' : '' ?>>Tartışma</option><option value="makale"<?= $tur === 'makale' ? ' selected' : '' ?>>Blog yazısı</option></select>
    <label class="sr-only" for="g-kat">Forum</label><select id="g-kat" name="kategori" class="h-11 rounded-xl border border-line bg-surface-2 px-3 text-sm"><option value="">Tüm forumlar</option><?php foreach (kategori_agaci() as $b) { ?><optgroup label="<?= h($b['bolum']['ad']) ?>"><option value="<?= (int) $b['bolum']['id'] ?>"<?= $kategori === (int) $b['bolum']['id'] ? ' selected' : '' ?>>Tüm <?= h($b['bolum']['ad']) ?></option><?php foreach ($b['forumlar'] as $f) { ?><option value="<?= (int) $f['id'] ?>"<?= $kategori === (int) $f['id'] ? ' selected' : '' ?>><?= h($f['ad']) ?></option><?php } ?></optgroup><?php } ?></select>
    <label class="sr-only" for="g-ozel">Özellik</label><select id="g-ozel" name="ozel" class="h-11 rounded-xl border border-line bg-surface-2 px-3 text-sm"><option value="">Tüm gönderiler</option><?php foreach (['sabit' => 'Sabitlenmiş', 'kilitli' => 'Kilitli', 'one_cikan' => 'Öne çıkan', 'cozuldu' => 'Çözülmüş', 'yanitsiz' => 'Yanıtsız'] as $d => $ad) { ?><option value="<?= $d ?>"<?= $ozel === $d ? ' selected' : '' ?>><?= h($ad) ?></option><?php } ?></select>
    <button type="submit" class="btn btn-primary !h-11"><?= ikon('funnel') ?>Filtrele</button>
  </form>

  <form method="post" action="/yonetim/gonderiler/islem" class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" data-toplu>
    <?= csrf_alani() ?><input type="hidden" name="donus" value="<?= h($donus) ?>">
    <?php if ($liste) { ?>
    <div class="flex flex-wrap items-center gap-2 border-b border-line bg-surface-2/60 px-4 py-3 sm:px-5" data-toplu-cubuk>
      <label class="mr-1 flex items-center gap-2 text-sm font-semibold"><input type="checkbox" class="h-4 w-4 accent-[rgb(var(--brand-600))]" data-tumunu-sec aria-label="Sayfadaki tüm gönderileri seç"><span><span data-secim-sayisi>0</span> seçili</span></label>
      <label class="sr-only" for="toplu-eylem">Toplu işlem</label>
      <select id="toplu-eylem" name="eylem" class="h-9 rounded-lg border border-line bg-surface px-2 text-sm">
        <option value="sil">Sil (geri alınabilir)</option><option value="geri_al">Geri al</option><option value="yayinla">Yayınla</option><option value="tasi">Foruma taşı…</option>
        <option value="sabitle">Sabitle / kaldır</option><option value="kilitle">Kilitle / aç</option><option value="one_cikar">Öne çıkar / kaldır</option>
        <?php if ($yonetici) { ?><option value="kalici_sil">Kalıcı sil</option><?php } ?>
      </select>
      <span data-tasi-forum hidden><label class="sr-only" for="toplu-forum">Hedef forum</label><select id="toplu-forum" name="kategori_id" class="h-9 rounded-lg border border-line bg-surface px-2 text-sm"><?php foreach ($forumlar as $f) { ?><option value="<?= (int) $f['id'] ?>"><?= h($f['bolum_ad'] . ' › ' . $f['ad']) ?></option><?php } ?></select></span>
      <button type="submit" class="btn btn-primary !h-9"><?= ikon('check') ?>Uygula</button>
      <span class="ml-auto text-xs text-muted"><?= number_format($toplam, 0, ',', '.') ?> sonuç</span>
    </div>
    <ul class="divide-y divide-line">
      <?php foreach ($liste as $g) { $silindi = $g['durum'] === 'silindi'; ?>
      <li class="flex gap-3 px-4 py-3.5 transition-colors hover:bg-surface-2/50 sm:px-5 <?= $silindi ? 'bg-rose-500/[.03]' : '' ?>">
        <input type="checkbox" name="ids[]" value="<?= (int) $g['id'] ?>" class="mt-1 h-4 w-4 shrink-0 accent-[rgb(var(--brand-600))]" aria-label="<?= h($g['baslik']) ?> gönderisini seç">
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-1.5">
            <?= y_rozet($g['durum']) ?>
            <span class="rounded-md bg-surface-2 px-1.5 py-0.5 text-[11px] font-bold text-muted"><?= $g['tur'] === 'makale' ? 'Blog' : 'Tartışma' ?></span>
            <?php if ($g['sabit']) { ?><span class="text-brand-600" title="Sabit"><?= ikon('push-pin') ?></span><?php } ?>
            <?php if ($g['kilitli']) { ?><span class="text-muted" title="Kilitli"><?= ikon('lock-simple') ?></span><?php } ?>
            <?php if ($g['one_cikan']) { ?><span class="text-amber-500" title="Öne çıkan"><?= ikon('star') ?></span><?php } ?>
            <?php if ($g['cozum_yanit_id']) { ?><span class="text-emerald-600" title="Çözüldü"><?= ikon('check-circle') ?></span><?php } ?>
            <a href="<?= h(gonderi_url($g)) ?>" class="min-w-0 font-semibold hover:text-brand-600 <?= $silindi ? 'text-muted line-through decoration-1' : '' ?>"><?= h($g['baslik']) ?></a>
          </div>
          <p class="mt-1 flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-muted"><span>#<?= (int) $g['id'] ?></span><a href="/yonetim/gonderiler?q=<?= rawurlencode($g['kadi']) ?>" class="font-semibold text-ink hover:text-brand-600">@<?= h($g['kadi']) ?></a><span class="rounded px-1.5 <?= renk_sinifi($g['kategori_renk']) ?>"><?= h($g['kategori_ad']) ?></span><span><?= h(tarih_tr($g['olusturma'], true)) ?></span><a href="/yonetim/yanitlar?gonderi=<?= (int) $g['id'] ?>" class="hover:text-brand-600"><?= (int) $g['yanit_sayisi'] ?> yanıt</a><span><?= sayi_kisa($g['goruntulenme']) ?> görüntülenme</span></p>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <a href="/gonderi/<?= (int) $g['id'] ?>/duzenle" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600"><?= ikon('pencil-simple') ?>Düzenle</a>
            <?php if ($g['durum'] === 'yayinda' && yetki_var($u, 'yanit_yonet')) { ?><a href="/yonetim/yanit/yeni?gonderi=<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-brand-600/10 text-brand-700 hover:bg-brand-600/20 dark:text-brand-300"><?= ikon('arrow-bend-up-left') ?>Yanıt ekle</a><?php } ?>
            <?php if ($silindi) { ?>
            <button type="submit" name="tek" value="geri_al:<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-emerald-500/10 text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-400"><?= ikon('arrow-counter-clockwise') ?>Geri al</button>
            <?php if ($yonetici) { ?><button type="submit" name="tek" value="kalici_sil:<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-rose-500/10 text-rose-700 hover:bg-rose-500/20 dark:text-rose-400"><?= ikon('trash') ?>Kalıcı sil</button><?php } ?>
            <?php } else { ?>
            <?php if (in_array($g['durum'], ['taslak', 'beklemede'], true)) { ?><button type="submit" name="tek" value="yayinla:<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-emerald-500/10 text-emerald-700 hover:bg-emerald-500/20 dark:text-emerald-400"><?= ikon('paper-plane-tilt') ?>Yayınla</button><?php } ?>
            <button type="submit" name="tek" value="sabitle:<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600" aria-pressed="<?= $g['sabit'] ? 'true' : 'false' ?>"><?= ikon('push-pin') ?><?= $g['sabit'] ? 'Sabitlemeyi kaldır' : 'Sabitle' ?></button>
            <button type="submit" name="tek" value="kilitle:<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600" aria-pressed="<?= $g['kilitli'] ? 'true' : 'false' ?>"><?= ikon('lock-simple') ?><?= $g['kilitli'] ? 'Kilidi aç' : 'Kilitle' ?></button>
            <button type="submit" name="tek" value="one_cikar:<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600" aria-pressed="<?= $g['one_cikan'] ? 'true' : 'false' ?>"><?= ikon('star') ?><?= $g['one_cikan'] ? 'Öne çıkarmayı kaldır' : 'Öne çıkar' ?></button>
            <button type="submit" name="tek" value="sil:<?= (int) $g['id'] ?>" class="<?= $kucuk ?> bg-rose-500/10 text-rose-700 hover:bg-rose-500/20 dark:text-rose-400"><?= ikon('trash') ?>Sil</button>
            <?php } ?>
          </div>
        </div>
      </li>
      <?php } ?>
    </ul>
    <?php parca('sayfalama', ['sayfa' => $sayfa, 'toplam' => $toplam, 'limit' => 25]); ?>
    <?php } else { parca('bos', ['ikon' => 'chats-circle', 'baslik' => 'Bu filtreye uyan gönderi yok']); } ?>
  </form>
</div>
