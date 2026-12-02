<?php
/** Yeni şifre belirleme (sıfırlama bağlantısından) */
bant('Yeni şifre belirleyin', [], '@' . $u['kadi'] . ' hesabı için yeni şifrenizi yazın.');
?>
<div class="container-site relative z-10 -mt-8 max-w-md">
  <div class="rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
    <form method="post" class="space-y-5">
      <?= csrf_alani() ?>
      <input type="text" name="kadi" value="<?= h($u['kadi']) ?>" autocomplete="username" class="hidden" aria-hidden="true" tabindex="-1" readonly>
      <?php parca('alan', ['ad' => 'sifre', 'etiket' => 'Yeni şifre', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'new-password', 'hata' => $hatalar['sifre'] ?? null, 'yardim' => 'En az 8 karakter; en az bir harf ve bir rakam.', 'ek' => 'minlength="8" autofocus']); ?>
      <?php parca('alan', ['ad' => 'sifre2', 'etiket' => 'Yeni şifre (tekrar)', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'new-password', 'hata' => $hatalar['sifre2'] ?? null]); ?>
      <p class="text-xs text-muted">Şifreniz değişince diğer cihazlardaki oturumlarınız kapatılır.</p>
      <button type="submit" class="btn btn-primary !h-12 w-full"><?= ikon('check', 'text-lg') ?>Şifremi değiştir</button>
    </form>
  </div>
</div>
