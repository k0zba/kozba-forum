<?php
/**
 * Üye ayrıntısı: kimlik kartı, rol / durum / ad / unvan düzenleme, güvenlik (oturumları kapat, uygulama parolalarını iptal et),
 * içerik temizliği (tüm gönderi ve yanıtları gizle), son gönderiler ve bu üyeyle ilgili işlem kaydı.
 */
require_once __DIR__ . '/_yardimci.php';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
?>
<div class="space-y-6">
  <a href="/yonetim/uyeler" class="link-arrow text-sm"><?= ikon('arrow-left') ?>Üye listesi</a>
  <section class="flex flex-col gap-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:flex-row sm:items-center">
    <img src="<?= h(avatar_url($p)) ?>" alt="<?= h(avatar_alt($p)) ?>" width="80" height="80" class="h-20 w-20 rounded-full object-cover">
    <div class="min-w-0 flex-1">
      <h2 class="text-xl font-extrabold"><?= h(gorunen_ad($p)) ?> <span class="font-semibold text-muted">@<?= h($p['kadi']) ?></span></h2>
      <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted"><?= y_rol($p['rol']) ?><?= y_rozet($p['durum']) ?><span><?= h($p['eposta']) ?></span><?= $p['eposta_dogrulandi'] ? '<span class="inline-flex items-center gap-1 text-emerald-700 dark:text-emerald-400">' . ikon('check-circle') . 'doğrulandı</span>' : '<span class="text-amber-700 dark:text-amber-400">doğrulanmadı</span>' ?></p>
      <dl class="mt-3 grid grid-cols-2 gap-x-6 gap-y-1 text-xs text-muted sm:grid-cols-4">
        <div><dt>Kayıt</dt><dd class="font-semibold text-ink"><?= h(tarih_tr($p['olusturma'], true)) ?></dd></div>
        <div><dt>Son giriş</dt><dd class="font-semibold text-ink"><?= $p['son_giris'] ? h(zaman_once($p['son_giris'])) : '—' ?></dd></div>
        <div><dt>Gönderi / yanıt</dt><dd class="font-semibold text-ink"><?= (int) $p['gonderi_sayisi'] ?> / <?= (int) $p['yanit_sayisi'] ?></dd></div>
        <div><dt>İtibar</dt><dd class="font-semibold text-ink"><?= number_format((int) $p['itibar'], 0, ',', '.') ?></dd></div>
      </dl>
    </div>
    <a href="<?= h(uye_url($p)) ?>" class="btn btn-outline shrink-0"><?= ikon('arrow-square-out') ?>Profili gör</a>
  </section>

  <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
    <div class="space-y-6">
      <form method="post" class="space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6">
        <?= csrf_alani() ?><input type="hidden" name="eylem" value="kaydet">
        <h2 class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('identification-card') ?></span>Hesap</h2>
        <?php if (isset($hatalar['genel'])) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert"><?= h($hatalar['genel']) ?></p><?php } ?>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div><label for="u-rol" class="mb-1.5 block text-sm font-semibold">Rol</label><select id="u-rol" name="rol" class="<?= $alan ?>"<?= $kendisi ? ' disabled' : '' ?>><?php foreach (roller() as $d => $r) { ?><option value="<?= h($d) ?>"<?= $p['rol'] === $d ? ' selected' : '' ?><?= $d === 'yonetici' && $u['rol'] !== 'yonetici' && $p['rol'] !== 'yonetici' ? ' disabled' : '' ?>><?= h($r['ad']) ?></option><?php } ?></select><?php if ($kendisi) { ?><input type="hidden" name="rol" value="<?= h($p['rol']) ?>"><?php } ?>
            <p class="mt-1.5 text-xs text-muted"><?= h(rol_bilgi($p['rol'])['aciklama']) ?><?php if ($u['rol'] === 'yonetici') { ?> · <a href="/yonetim/roller" class="font-semibold text-brand-600 hover:underline">İzinleri düzenle</a><?php } ?></p></div>
          <div><label for="u-durum" class="mb-1.5 block text-sm font-semibold">Durum</label><select id="u-durum" name="durum" class="<?= $alan ?>"<?= $kendisi ? ' disabled' : '' ?>><?php foreach (['aktif' => 'Aktif', 'bekliyor' => 'Doğrulama bekliyor', 'askida' => 'Askıda (giriş yapamaz)'] as $d => $ad) { ?><option value="<?= $d ?>"<?= $p['durum'] === $d ? ' selected' : '' ?>><?= h($ad) ?></option><?php } ?></select><?php if ($kendisi) { ?><input type="hidden" name="durum" value="<?= h($p['durum']) ?>"><?php } ?>
            <p class="mt-1.5 text-xs text-muted"><?= $p['durum'] === 'bekliyor' ? 'Aktif yaparsanız e-posta doğrulanmış sayılır.' : 'Askıya alınca tüm oturumları kapanır.' ?></p></div>
          <div><label for="u-ad" class="mb-1.5 block text-sm font-semibold">Görünen ad</label><input id="u-ad" name="ad" value="<?= h($p['ad']) ?>" maxlength="80" class="<?= $alan ?>"></div>
          <div><label for="u-unvan" class="mb-1.5 block text-sm font-semibold">Unvan</label><input id="u-unvan" name="unvan" value="<?= h($p['unvan']) ?>" maxlength="80" class="<?= $alan ?>"></div>
        </div>
        <div class="flex justify-end border-t border-line pt-4"><button type="submit" class="btn btn-primary"><?= ikon('floppy-disk') ?>Kaydet</button></div>
      </form>

      <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="u-gonderiler">
        <div class="flex items-center justify-between border-b border-line px-5 py-4"><h2 id="u-gonderiler" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('chats-circle') ?></span>Son gönderileri</h2><a href="/yonetim/gonderiler?q=<?= rawurlencode($p['kadi']) ?>" class="text-sm font-semibold text-brand-600 hover:underline">Tümünü yönet</a></div>
        <?php if ($gonderiler) { ?><ul class="divide-y divide-line"><?php foreach ($gonderiler as $g) { ?><li class="flex items-center gap-3 px-5 py-3 text-sm transition-colors hover:bg-surface-2/50"><span class="min-w-0 flex-1"><a href="<?= h(gonderi_url($g)) ?>" class="block truncate font-semibold hover:text-brand-600"><?= h($g['baslik']) ?></a><span class="text-xs text-muted"><?= $g['tur'] === 'makale' ? 'Blog' : 'Tartışma' ?> · <?= (int) $g['yanit_sayisi'] ?> yanıt · <?= h(zaman_once($g['olusturma'])) ?></span></span><?= y_rozet($g['durum']) ?></li><?php } ?></ul>
        <?php } else { ?><p class="px-5 py-6 text-center text-sm text-muted">Gönderisi yok.</p><?php } ?>
      </section>
    </div>

    <div class="space-y-6">
      <section class="space-y-3 rounded-2xl border border-line bg-surface p-5 shadow-sm" aria-labelledby="u-guvenlik">
        <h2 id="u-guvenlik" class="kutu-baslik"><span class="kutu-ikon bg-rose-500/10 text-rose-600 dark:text-rose-400"><?= ikon('shield-check') ?></span>Güvenlik</h2>
        <form method="post" data-onay="Üyenin tüm cihazlardaki oturumları kapatılsın mı?"><?= csrf_alani() ?><input type="hidden" name="eylem" value="oturumlari_kapat"><button type="submit" class="btn btn-outline w-full justify-start"><?= ikon('sign-out') ?>Tüm oturumları kapat</button></form>
        <div>
          <p class="text-sm text-muted">Uygulama parolaları: <b class="text-ink"><?= count($parolalar) ?></b></p>
          <?php if ($parolalar) { ?><ul class="mt-2 space-y-1 text-xs text-muted"><?php foreach ($parolalar as $pp) { ?><li><b class="text-ink"><?= h($pp['ad']) ?></b> <span class="font-mono"><?= h($pp['on_ek']) ?>••••</span> · <?= $pp['son_kullanim'] ? 'son kullanım ' . h(zaman_once($pp['son_kullanim'])) . ($pp['son_ip'] ? ' (' . h($pp['son_ip']) . ')' : '') : 'hiç kullanılmadı' ?></li><?php } ?></ul>
          <form method="post" class="mt-3" data-onay="Üyenin tüm uygulama parolaları iptal edilsin mi? Onları kullanan betikler erişimini kaybeder."><?= csrf_alani() ?><input type="hidden" name="eylem" value="parolalari_iptal"><button type="submit" class="btn btn-outline w-full justify-start"><?= ikon('key') ?>Tüm uygulama parolalarını iptal et</button></form><?php } ?>
        </div>
      </section>
      <?php if (!$kendisi) { ?>
      <section class="space-y-3 rounded-2xl border border-rose-500/30 bg-rose-500/5 p-5" aria-labelledby="u-temizlik">
        <h2 id="u-temizlik" class="font-bold text-rose-800 dark:text-rose-300">İçerik temizliği</h2>
        <p class="text-sm text-muted">Spam ya da kötüye kullanım için: üyenin yayındaki tüm gönderi ve yanıtlarını gizler. Gizlenen içerikler Gönderiler ve Yanıtlar bölümlerinden geri alınabilir.<?php if ($sayilar['silinen_gonderi'] || $sayilar['silinen_yanit']) { ?> Şu an <?= (int) $sayilar['silinen_gonderi'] ?> gönderi, <?= (int) $sayilar['silinen_yanit'] ?> yanıt gizli.<?php } ?></p>
        <form method="post" data-onay="@<?= h($p['kadi']) ?> kullanıcısının yayındaki TÜM gönderi ve yanıtları gizlensin mi?"><?= csrf_alani() ?><input type="hidden" name="eylem" value="icerikleri_gizle"><button type="submit" class="btn w-full justify-start bg-rose-600 text-white hover:bg-rose-700"><?= ikon('eye-slash') ?>Tüm içeriklerini gizle</button></form>
      </section>
      <?php } ?>
      <?php if ($kayitlar) { ?>
      <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm" aria-labelledby="u-kayit">
        <h2 id="u-kayit" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('clock-counter-clockwise') ?></span>İşlem geçmişi</h2>
        <ul class="mt-3 space-y-3 text-sm"><?php foreach ($kayitlar as $k) { [$ik, $ad] = y_kayit($k); ?><li class="flex gap-2"><?= ikon($ik, 'mt-0.5 text-muted') ?><span><b><?= h($ad) ?></b><span class="block text-xs text-muted"><?= h($k['ayrinti']) ?> · @<?= h($k['kadi'] ?? '?') ?> · <?= h(zaman_once($k['olusturma'])) ?></span></span></li><?php } ?></ul>
      </section>
      <?php } ?>
    </div>
  </div>
</div>
