<?php
/** Doğrulama bağlantısını yeniden gönder */
bant('Doğrulama bağlantısı', [], 'Hesabınızı etkinleştirmek için yeni bir bağlantı isteyin.');
?>
<div class="container-site relative z-10 -mt-8 max-w-md">
  <div class="rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
    <form method="post" class="space-y-5">
      <?= csrf_alani() ?>
      <?php parca('alan', ['ad' => 'eposta', 'etiket' => 'Kayıt olduğunuz e-posta', 'tur' => 'email', 'ikon' => 'envelope-simple', 'deger' => $eposta, 'zorunlu' => true, 'oto' => 'email', 'ek' => 'inputmode="email" autocapitalize="none"']); ?>
      <button type="submit" class="btn btn-primary !h-12 w-full"><?= ikon('paper-plane-tilt', 'text-lg') ?>Bağlantıyı gönder</button>
    </form>
  </div>
</div>
