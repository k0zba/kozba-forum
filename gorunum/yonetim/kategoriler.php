<?php
/**
 * Kategori yönetimi: bölümler ve altındaki forumlar; yukarı / aşağı sıralama, düzenle, forum ekle, sil.
 * Sıralama düğmeleri tek bir form içinde (tek=yukari:id | asagi:id) çalışır; JS gerekmez.
 */
require_once __DIR__ . '/_yardimci.php';
$kucuk = 'inline-flex h-9 items-center gap-1.5 rounded-lg px-3 text-xs font-semibold transition-colors';
$sira = 'flex h-9 w-9 items-center justify-center rounded-lg text-muted transition-colors hover:bg-surface-2 hover:text-ink disabled:pointer-events-none disabled:opacity-30';
$bolumSayisi = count($agac);
?>
<div class="space-y-5">
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <p class="max-w-2xl text-sm text-muted">Bölümler anasayfada başlık olarak görünür, konular ve blog yazıları bölümlerin altındaki forumlarda açılır. Sırayı oklarla değiştirin.</p>
    <div class="flex shrink-0 gap-2">
      <a href="/yonetim/kategori/yeni?tur=bolum" class="btn btn-outline flex-1 justify-center sm:flex-none"><?= ikon('folder-simple-plus') ?>Yeni Kategori</a>
      <?php if ($agac) { ?><a href="/yonetim/kategori/yeni" class="btn btn-primary flex-1 justify-center sm:flex-none"><?= ikon('plus') ?>Yeni forum</a><?php } ?>
    </div>
  </div>

  <?php if (!$agac) { ?>
  <div class="rounded-2xl border border-dashed border-line bg-surface px-6 py-12 text-center">
    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><?= ikon('folder-simple', 'text-2xl') ?></span>
    <h2 class="mt-4 font-bold">Henüz kategori yok</h2>
    <p class="mt-1 text-sm text-muted">Önce bir bölüm açın, sonra altına forumlar ekleyin.</p>
    <a href="/yonetim/kategori/yeni?tur=bolum" class="btn btn-primary mt-5"><?= ikon('folder-simple-plus') ?>İlk kategoriyi oluştur</a>
  </div>
  <?php } else { ?>
  <form method="post" action="/yonetim/kategoriler/sira" class="space-y-5">
    <?= csrf_alani() ?>
    <?php foreach ($agac as $bi => $b) { $bo = $b['bolum']; $fSayisi = count($b['forumlar']); ?>
    <section id="k-<?= (int) $bo['id'] ?>" class="scroll-mt-24 overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="kb-<?= (int) $bo['id'] ?>">
      <div class="flex flex-col gap-3 border-b border-line bg-surface-2/50 px-4 py-4 sm:flex-row sm:items-center sm:px-5">
        <div class="flex min-w-0 flex-1 items-center gap-3">
          <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl <?= renk_sinifi($bo['renk'], 'ikon') ?>"><?= ikon($bo['ikon'], 'text-xl') ?></span>
          <div class="min-w-0">
            <h2 id="kb-<?= (int) $bo['id'] ?>" class="flex flex-wrap items-center gap-2 font-bold"><?= h($bo['ad']) ?><span class="rounded-md bg-surface px-1.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-muted ring-1 ring-line">Bölüm</span></h2>
            <p class="truncate text-xs text-muted"><?= $fSayisi ?> forum<?= $bo['aciklama'] !== '' ? ' · ' . h($bo['aciklama']) : '' ?></p>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-1.5">
          <button type="submit" name="tek" value="yukari:<?= (int) $bo['id'] ?>" class="<?= $sira ?>" title="Yukarı taşı" aria-label="<?= h($bo['ad']) ?> bölümünü yukarı taşı"<?= $bi === 0 ? ' disabled' : '' ?>><?= ikon('arrow-up', 'text-lg') ?></button>
          <button type="submit" name="tek" value="asagi:<?= (int) $bo['id'] ?>" class="<?= $sira ?>" title="Aşağı taşı" aria-label="<?= h($bo['ad']) ?> bölümünü aşağı taşı"<?= $bi === $bolumSayisi - 1 ? ' disabled' : '' ?>><?= ikon('arrow-down', 'text-lg') ?></button>
          <a href="/yonetim/kategori/yeni?ust=<?= (int) $bo['id'] ?>" class="<?= $kucuk ?> bg-brand-50 text-brand-600 hover:bg-brand-100"><?= ikon('plus') ?>Forum ekle</a>
          <a href="/yonetim/kategori/<?= (int) $bo['id'] ?>" class="<?= $kucuk ?> bg-surface ring-1 ring-line hover:text-brand-600"><?= ikon('pencil-simple') ?>Düzenle</a>
          <a href="/yonetim/kategori/<?= (int) $bo['id'] ?>/sil" class="<?= $kucuk ?> bg-rose-500/10 text-rose-700 hover:bg-rose-500/20 dark:text-rose-400" aria-label="<?= h($bo['ad']) ?> bölümünü sil"><?= ikon('trash') ?><span class="sr-only sm:not-sr-only">Sil</span></a>
        </div>
      </div>
      <?php if ($b['forumlar']) { ?>
      <ul class="divide-y divide-line">
        <?php foreach ($b['forumlar'] as $fi => $f) { $tum = (int) ($tum_gonderi[$f['id']] ?? 0); ?>
        <li id="k-<?= (int) $f['id'] ?>" class="flex scroll-mt-24 flex-col gap-3 px-4 py-3.5 sm:flex-row sm:items-center sm:px-5">
          <div class="flex min-w-0 flex-1 items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl <?= renk_sinifi($f['renk'], 'ikon') ?>"><?= ikon($f['ikon'], 'text-xl') ?></span>
            <div class="min-w-0">
              <p class="flex flex-wrap items-center gap-x-2 gap-y-1"><a href="<?= h(kategori_url($f)) ?>" class="font-semibold hover:text-brand-600"><?= h($f['ad']) ?></a><?php if ($f['yalniz_ekip']) { ?><span class="inline-flex items-center gap-1 rounded-md bg-violet-500/10 px-1.5 py-0.5 text-[11px] font-bold text-violet-700 dark:text-violet-400" title="Yalnızca moderatör ve yöneticiler konu açabilir"><?= ikon('lock-simple', 'text-xs') ?>Yalnız ekip</span><?php } ?></p>
              <p class="mt-0.5 text-xs text-muted"><span class="font-mono">/forum/<?= h($f['slug']) ?></span> · <?= number_format((int) $f['gonderi_sayisi'], 0, ',', '.') ?> gönderi · <?= number_format((int) $f['yanit_sayisi'], 0, ',', '.') ?> yanıt<?= $tum > (int) $f['gonderi_sayisi'] ? ' · <span title="Taslak, onay bekleyen ve silinenler">' . ($tum - (int) $f['gonderi_sayisi']) . ' yayında değil</span>' : '' ?></p>
              <?php if ($f['aciklama'] !== '') { ?><p class="mt-1 line-clamp-1 text-sm text-muted"><?= h($f['aciklama']) ?></p><?php } ?>
            </div>
          </div>
          <div class="flex flex-wrap items-center gap-1.5 pl-[52px] sm:pl-0">
            <button type="submit" name="tek" value="yukari:<?= (int) $f['id'] ?>" class="<?= $sira ?>" title="Yukarı taşı" aria-label="<?= h($f['ad']) ?> forumunu yukarı taşı"<?= $fi === 0 ? ' disabled' : '' ?>><?= ikon('arrow-up', 'text-lg') ?></button>
            <button type="submit" name="tek" value="asagi:<?= (int) $f['id'] ?>" class="<?= $sira ?>" title="Aşağı taşı" aria-label="<?= h($f['ad']) ?> forumunu aşağı taşı"<?= $fi === $fSayisi - 1 ? ' disabled' : '' ?>><?= ikon('arrow-down', 'text-lg') ?></button>
            <a href="/yonetim/gonderiler?kategori=<?= (int) $f['id'] ?>" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600"><?= ikon('chats-circle') ?>Gönderiler</a>
            <a href="/yonetim/kategori/<?= (int) $f['id'] ?>" class="<?= $kucuk ?> bg-surface-2 hover:text-brand-600"><?= ikon('pencil-simple') ?>Düzenle</a>
            <a href="/yonetim/kategori/<?= (int) $f['id'] ?>/sil" class="<?= $kucuk ?> bg-rose-500/10 text-rose-700 hover:bg-rose-500/20 dark:text-rose-400" aria-label="<?= h($f['ad']) ?> forumunu sil"><?= ikon('trash') ?><span class="sr-only sm:not-sr-only">Sil</span></a>
          </div>
        </li>
        <?php } ?>
      </ul>
      <?php } else { ?>
      <p class="px-5 py-6 text-center text-sm text-muted">Bu bölümde forum yok. <a href="/yonetim/kategori/yeni?ust=<?= (int) $bo['id'] ?>" class="font-semibold text-brand-600 hover:underline">Forum ekleyin</a> — boş bölümler anasayfada görünmez.</p>
      <?php } ?>
    </section>
    <?php } ?>
  </form>
  <?php } ?>
</div>
