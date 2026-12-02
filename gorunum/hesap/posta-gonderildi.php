<?php
/** E-posta gönderildi bilgisi (kayıt, doğrulama, şifre sıfırlama). Hesap varlığı sızdırılmaz. Değişkenler: $eposta, $tur */
$metin = [
    'kayit' => 'Hesabınızı etkinleştirmek için %s adresine gönderdiğimiz bağlantıya tıklayın. Bağlantı 48 saat geçerlidir.',
    'dogrulama' => 'Bu adrese ait doğrulanmamış bir hesap varsa %s adresine yeni bir doğrulama bağlantısı gönderdik.',
    'sifre' => 'Bu adrese ait bir hesap varsa %s adresine şifre sıfırlama bağlantısı gönderdik. Bağlantı 1 saat geçerlidir.',
][$tur];
bant('E-postanızı kontrol edin', []);
?>
<div class="container-site relative z-10 -mt-8 max-w-lg">
  <div class="rounded-2xl border border-line bg-surface p-8 text-center shadow-sm">
    <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-600"><?= ikon('envelope-simple-open', 'text-4xl') ?></span>
    <p class="mt-5 text-muted"><?= sprintf(h($metin), '<b class="text-ink">' . h($eposta) . '</b>') ?></p>
    <p class="mt-4 text-sm text-muted">E-posta birkaç dakika içinde gelmezse gereksiz (spam) klasörünü kontrol edin.</p>
    <?php if ($tur !== 'sifre') { ?><a href="/dogrulama-gonder" class="link-arrow mt-6 text-sm">Bağlantıyı yeniden gönder <?= ikon('arrow-right') ?></a><?php } else { ?><a href="/giris" class="link-arrow mt-6 text-sm">Giriş sayfasına dön <?= ikon('arrow-right') ?></a><?php } ?>
  </div>
</div>
