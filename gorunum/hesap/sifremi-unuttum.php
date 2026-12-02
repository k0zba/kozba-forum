<?php
/** Şifremi unuttum */
bant('Şifremi unuttum', [], 'E-posta adresinizi yazın; size şifre sıfırlama bağlantısı gönderelim.');
?>
<div class="container-site relative z-10 -mt-8 max-w-md">
  <div class="rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
    <form method="post" class="space-y-5">
      <?= csrf_alani() ?>
      <?php parca('alan', ['ad' => 'eposta', 'etiket' => 'E-posta', 'tur' => 'email', 'ikon' => 'envelope-simple', 'zorunlu' => true, 'oto' => 'email', 'ek' => 'inputmode="email" autocapitalize="none" autofocus']); ?>
      <button type="submit" class="btn btn-primary !h-12 w-full"><?= ikon('paper-plane-tilt', 'text-lg') ?>Sıfırlama bağlantısı gönder</button>
    </form>
  </div>
  <p class="mt-6 text-center text-sm text-muted">Şifrenizi hatırladınız mı? <a href="/giris" class="font-semibold text-brand-600 hover:underline">Giriş yapın</a></p>
</div>
