<?php
/** Giriş */
$turnstile_site ??= '';
bant('Giriş yap', [], 'Sohbete kaldığınız yerden devam edin.');
?>
<div class="container-site relative z-10 -mt-8 max-w-md">
  <div class="rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
    <?php if ($hata) { ?><div class="mb-5 rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert"><?= h($hata) ?><?php if ($dogrulama_iste) { ?> <a href="/dogrulama-gonder" class="font-bold underline">Yeni doğrulama bağlantısı isteyin</a>.<?php } ?></div><?php } ?>
    <form method="post" class="space-y-5" novalidate>
      <?= csrf_alani() ?>
      <?php parca('alan', ['ad' => 'kimlik', 'etiket' => 'Kullanıcı adı ya da e-posta', 'ikon' => 'user', 'deger' => $kimlik, 'zorunlu' => true, 'oto' => 'username', 'ek' => 'autocapitalize="none" spellcheck="false" autofocus']); ?>
      <?php parca('alan', ['ad' => 'sifre', 'etiket' => 'Şifre', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'current-password', 'sag' => '<a href="/sifremi-unuttum" class="text-sm font-semibold text-brand-600 hover:underline">Şifremi unuttum</a>']); ?>
      <?php if ($turnstile_site !== '') { parca('turnstile', ['site' => $turnstile_site]); } ?>
      <label class="flex cursor-pointer items-start gap-3 text-sm"><input type="checkbox" name="hatirla" value="1" class="mt-0.5 h-4 w-4 shrink-0 rounded border-line accent-[rgb(var(--brand-600))]"><span class="font-medium">30 gün boyunca oturumum açık kalsın</span></label>
      <button type="submit" class="btn btn-primary !h-12 w-full"><?= ikon('sign-in', 'text-lg') ?>Giriş yap</button>
    </form>
  </div>
  <?php if (kayit_acik()) { ?><p class="mt-6 text-center text-sm text-muted">Hesabınız yok mu? <a href="/kayit" class="font-semibold text-brand-600 hover:underline">Ücretsiz kayıt olun</a></p><?php } ?>
</div>
