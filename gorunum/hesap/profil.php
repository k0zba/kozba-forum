<?php
/** Profil ayarları: avatar, görünen ad, unvan, konum, web, biyografi, e-posta bildirimleri */
bant('Hesap ayarları', [['Hesap', null]], 'Profilinizi, şifrenizi ve uygulama erişimlerinizi yönetin.');
$t = 'w-full rounded-xl border border-line bg-surface px-4 py-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
  <div><?php parca('hesap-menu', ['sekme' => $sekme]); ?></div>
  <form method="post" enctype="multipart/form-data" class="space-y-6 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7">
    <?= csrf_alani() ?>
    <h2 class="text-lg font-extrabold">Profil</h2>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
      <img src="<?= h(avatar_url($u)) ?>" alt="<?= h(avatar_alt($u)) ?>" width="80" height="80" class="h-20 w-20 rounded-full object-cover ring-2 ring-line">
      <div class="space-y-2">
        <label class="block text-sm font-semibold" for="avatar">Profil fotoğrafı</label>
        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-surface-2 file:px-4 file:py-2 file:font-semibold file:text-ink">
        <?php if ($u['avatar']) { ?><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="avatar_kaldir" value="1" class="h-4 w-4"> Fotoğrafı kaldır</label><?php } ?>
        <?php if (isset($hatalar['avatar'])) { ?><p class="text-sm font-medium text-rose-600 dark:text-rose-400"><?= h($hatalar['avatar']) ?></p><?php } ?>
        <p class="text-xs text-muted">JPG, PNG ya da WebP; en fazla 5 MB. Kare olarak kırpılır.</p>
      </div>
    </div>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <?php parca('alan', ['ad' => 'ad', 'etiket' => 'Görünen ad', 'deger' => $u['ad'], 'oto' => 'name', 'ek' => 'maxlength="80"']); ?>
      <?php parca('alan', ['ad' => 'unvan', 'etiket' => 'Unvan', 'deger' => $u['unvan'], 'yardim' => 'Örn. "Arka uç geliştirici"', 'ek' => 'maxlength="80"']); ?>
      <?php parca('alan', ['ad' => 'konum', 'etiket' => 'Konum', 'deger' => $u['konum'], 'ek' => 'maxlength="80"']); ?>
      <?php parca('alan', ['ad' => 'web', 'etiket' => 'Web sitesi', 'tur' => 'url', 'deger' => $u['web'], 'hata' => $hatalar['web'] ?? null, 'ek' => 'maxlength="190" placeholder="https://"']); ?>
    </div>
    <div><label for="biyografi" class="mb-1.5 block text-sm font-semibold">Hakkımda</label><textarea id="biyografi" name="biyografi" rows="4" maxlength="500" class="<?= $t ?>"><?= h($u['biyografi']) ?></textarea><p class="mt-1.5 text-xs text-muted">En fazla 500 karakter.</p></div>
    <label class="flex cursor-pointer items-start gap-3 text-sm"><input type="checkbox" name="bildirim_eposta" value="1" <?= $u['bildirim_eposta'] ? 'checked' : '' ?> class="mt-0.5 h-4 w-4 shrink-0 rounded border-line accent-[rgb(var(--brand-600))]"><span><b>E-posta bildirimleri</b><span class="block text-muted">Takip ettiğim konulara yanıt gelince ve benden bahsedilince e-posta al.</span></span></label>
    <div class="flex justify-end border-t border-line pt-5"><button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Kaydet</button></div>
  </form>
</div>
