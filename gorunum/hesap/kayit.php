<?php
/**
 * Kayıt: kullanıcı adı, görünen ad, e-posta, şifre (iki kez), kurallar onayı; bot tuzağı.
 * Panelden seçilen doğrulamalar: Cloudflare Turnstile, soru – cevap, e-posta onayı (kapalıysa hesap hemen açılır).
 */
$eposta_onayi ??= true;
$turnstile_site ??= '';
$kayit_sorusu ??= '';
bant('Kayıt ol', [], $eposta_onayi ? 'Ücretsiz hesap açın; e-postanızı doğruladıktan sonra hemen yazmaya başlayabilirsiniz.' : 'Ücretsiz hesap açın ve hemen yazmaya başlayın.');
?>
<div class="container-site relative z-10 -mt-8 max-w-lg">
  <div class="rounded-2xl border border-line bg-surface p-6 shadow-sm sm:p-8">
    <?php if (isset($hatalar['genel'])) { ?><div class="mb-5 rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert"><?= h($hatalar['genel']) ?></div><?php } ?>
    <form method="post" class="space-y-5" novalidate>
      <?= csrf_alani() ?><?= bot_alanlari() ?>
      <?php parca('alan', ['ad' => 'kadi', 'etiket' => 'Kullanıcı adı', 'ikon' => 'at', 'deger' => eski('kadi'), 'zorunlu' => true, 'oto' => 'username', 'hata' => $hatalar['kadi'] ?? null, 'yardim' => '3–30 karakter: harf, rakam ve alt çizgi. Profil adresinizde görünür.', 'ek' => 'autocapitalize="none" spellcheck="false" pattern="[A-Za-z0-9_]{3,30}" maxlength="30"']); ?>
      <?php parca('alan', ['ad' => 'ad', 'etiket' => 'Görünen ad', 'ikon' => 'user', 'deger' => eski('ad'), 'oto' => 'name', 'yardim' => 'İsteğe bağlı. Boş bırakırsanız kullanıcı adınız görünür.', 'ek' => 'maxlength="80"']); ?>
      <?php parca('alan', ['ad' => 'eposta', 'etiket' => 'E-posta', 'tur' => 'email', 'ikon' => 'envelope-simple', 'deger' => eski('eposta'), 'zorunlu' => true, 'oto' => 'email', 'hata' => $hatalar['eposta'] ?? null, 'yardim' => $eposta_onayi ? 'Doğrulama bağlantısı bu adrese gönderilir; başkalarına gösterilmez.' : 'Başkalarına gösterilmez; şifrenizi unutursanız sıfırlama bağlantısı buraya gelir.', 'ek' => 'inputmode="email" autocapitalize="none" spellcheck="false"']); ?>
      <?php parca('alan', ['ad' => 'sifre', 'etiket' => 'Şifre', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'new-password', 'hata' => $hatalar['sifre'] ?? null, 'yardim' => 'En az 8 karakter; en az bir harf ve bir rakam.', 'ek' => 'minlength="8"']); ?>
      <?php parca('alan', ['ad' => 'sifre2', 'etiket' => 'Şifre (tekrar)', 'tur' => 'password', 'ikon' => 'lock-key', 'zorunlu' => true, 'oto' => 'new-password', 'hata' => $hatalar['sifre2'] ?? null]); ?>
      <?php if ($kayit_sorusu !== '') { parca('alan', ['ad' => 'kayit_cevap', 'etiket' => $kayit_sorusu, 'ikon' => 'question', 'zorunlu' => true, 'oto' => 'off', 'hata' => $hatalar['kayit_cevap'] ?? null, 'yardim' => 'Otomatik kayıtları önlemek için kısa bir soru.', 'ek' => 'maxlength="80" spellcheck="false"']); } ?>
      <?php if ($turnstile_site !== '') { ?>
      <div>
        <div class="cf-turnstile" data-sitekey="<?= h($turnstile_site) ?>" data-language="tr" data-theme="auto" data-size="flexible"></div>
        <?php if (isset($hatalar['turnstile'])) { ?><p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400"><?= h($hatalar['turnstile']) ?></p><?php } ?>
        <script src="<?= h(TURNSTILE_KAYNAK) ?>/turnstile/v0/api.js" async defer></script>
      </div>
      <?php } ?>
      <div>
        <label class="flex cursor-pointer items-start gap-3 text-sm"><input type="checkbox" name="kurallar" value="1" required class="mt-0.5 h-4 w-4 shrink-0 rounded border-line accent-[rgb(var(--brand-600))]"><span><a href="/kurallar" target="_blank" class="font-semibold text-brand-600 hover:underline">Topluluk kurallarını</a> okudum ve kabul ediyorum.</span></label>
        <?php if (isset($hatalar['kurallar'])) { ?><p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400"><?= h($hatalar['kurallar']) ?></p><?php } ?>
      </div>
      <button type="submit" class="btn btn-primary !h-12 w-full"><?= ikon('user-plus', 'text-lg') ?>Hesabımı oluştur</button>
    </form>
  </div>
  <p class="mt-6 text-center text-sm text-muted">Zaten üye misiniz? <a href="/giris" class="font-semibold text-brand-600 hover:underline">Giriş yapın</a></p>
</div>
<?php eski_temizle(); ?>
