<?php
/** Cloudflare Turnstile kutusu (kayıt ve giriş formları); $site: site anahtarı, $hata: doğrulama hatası */
$hata ??= null;
?>
<div>
  <div class="cf-turnstile" data-sitekey="<?= h($site) ?>" data-language="tr" data-theme="auto" data-size="flexible"></div>
  <?php if ($hata) { ?><p class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400"><?= h($hata) ?></p><?php } ?>
  <script src="<?= h(TURNSTILE_KAYNAK) ?>/turnstile/v0/api.js" async defer></script>
</div>
