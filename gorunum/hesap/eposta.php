<?php
/** E-posta değişikliği: yeni adrese onay bağlantısı gider; eski adrese bilgi verilir. */
bant('Hesap ayarları', [['Hesap', '/hesap'], ['E-posta', null]], 'Profilinizi, şifrenizi ve uygulama erişimlerinizi yönetin.');
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
  <div><?php parca('hesap-menu', ['sekme' => $sekme]); ?></div>
  <form method="post" class="max-w-2xl space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7">
    <?= csrf_alani() ?>
    <div><h2 class="text-lg font-extrabold">E-posta adresi</h2><p class="mt-1 text-sm text-muted">Mevcut adresiniz: <b class="text-ink"><?= h($u['eposta']) ?></b><?php if ($u['eposta_dogrulandi']) { ?> <span class="ml-1 inline-flex items-center gap-1 rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-xs font-bold text-emerald-700 dark:text-emerald-400"><?= ikon('check-circle') ?>Doğrulandı</span><?php } ?></p></div>
    <?php parca('alan', ['ad' => 'eposta', 'etiket' => 'Yeni e-posta adresi', 'tur' => 'email', 'ikon' => 'envelope-simple', 'zorunlu' => true, 'oto' => 'email', 'hata' => $hatalar['eposta'] ?? null, 'yardim' => 'Yeni adrese onay bağlantısı gönderilir; bağlantıya tıklayana kadar mevcut adresiniz geçerli kalır.', 'ek' => 'inputmode="email" autocapitalize="none"']); ?>
    <?php parca('alan', ['ad' => 'sifre', 'etiket' => 'Şifreniz', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'current-password', 'hata' => $hatalar['sifre'] ?? null]); ?>
    <div class="flex justify-end border-t border-line pt-5"><button type="submit" class="btn btn-primary"><?= ikon('paper-plane-tilt') ?>Onay bağlantısı gönder</button></div>
  </form>
</div>
