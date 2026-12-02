<?php
/** Şifre değiştir: mevcut şifre + yeni şifre (iki kez). Değişince diğer oturumlar kapanır. */
bant('Hesap ayarları', [['Hesap', '/hesap'], ['Şifre', null]], 'Profilinizi, şifrenizi ve uygulama erişimlerinizi yönetin.');
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
  <div><?php parca('hesap-menu', ['sekme' => $sekme]); ?></div>
  <form method="post" class="max-w-2xl space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7">
    <?= csrf_alani() ?>
    <div><h2 class="text-lg font-extrabold">Şifre değiştir</h2><p class="mt-1 text-sm text-muted">Şifreniz değişince bu cihaz dışındaki tüm oturumlarınız kapatılır ve size bilgi e-postası gönderilir.</p></div>
    <input type="text" name="kadi" value="<?= h($u['kadi']) ?>" autocomplete="username" class="hidden" aria-hidden="true" tabindex="-1" readonly>
    <?php parca('alan', ['ad' => 'mevcut', 'etiket' => 'Mevcut şifre', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'current-password', 'hata' => $hatalar['mevcut'] ?? null]); ?>
    <?php parca('alan', ['ad' => 'sifre', 'etiket' => 'Yeni şifre', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'new-password', 'hata' => $hatalar['sifre'] ?? null, 'yardim' => 'En az 8 karakter; en az bir harf ve bir rakam.', 'ek' => 'minlength="8"']); ?>
    <?php parca('alan', ['ad' => 'sifre2', 'etiket' => 'Yeni şifre (tekrar)', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'new-password', 'hata' => $hatalar['sifre2'] ?? null]); ?>
    <label class="flex cursor-pointer items-start gap-3 text-sm"><input type="checkbox" name="hatirla_yenile" value="1" class="mt-0.5 h-4 w-4 shrink-0 rounded border-line accent-[rgb(var(--brand-600))]"><span>Bu cihazda 30 gün boyunca oturumum açık kalsın</span></label>
    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5"><a href="/sifremi-unuttum" class="text-sm font-semibold text-brand-600 hover:underline">Mevcut şifremi hatırlamıyorum</a><button type="submit" class="btn btn-primary"><?= ikon('check') ?>Şifreyi değiştir</button></div>
  </form>
</div>
