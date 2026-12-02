<?php
/** Yeni üye kaydı yönetim panelinden kapatıldığında /kayit */
bant('Kayıt ol', []);
?>
<div class="container-site relative z-10 -mt-8 max-w-lg">
  <div class="rounded-2xl border border-line bg-surface p-8 text-center shadow-sm">
    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-500/10 text-amber-600"><?= ikon('user-minus', 'text-4xl') ?></span>
    <h2 class="mt-5 text-lg font-bold">Yeni kayıtlar şu an kapalı</h2>
    <p class="mt-2 text-muted">Topluluğa şimdilik yeni üye alınmıyor. Konuları ve blog yazılarını okumaya devam edebilirsiniz; kayıtlar açıldığında bu sayfadan hesap oluşturabilirsiniz.</p>
    <div class="mt-6 flex flex-col justify-center gap-2 sm:flex-row"><a href="/giris" class="btn btn-primary"><?= ikon('sign-in', 'text-lg') ?>Hesabınız varsa giriş yapın</a><a href="/konular" class="btn btn-outline">Son konular</a></div>
  </div>
</div>
