<?php
/** E-posta: yönetim panelinden gönderilen deneme e-postası. Değişkenler: $u, $yontem */
$yontemAd = ['smtp' => 'SMTP', 'mail' => 'PHP mail()', 'dosya' => 'dosya (geliştirme)'][$yontem] ?? $yontem;
echo gorunum_yakala('eposta/_cerceve', ['baslik' => 'E-posta gönderimi çalışıyor', 'govde' => '<p>Merhaba ' . h(gorunen_ad($u)) . ',</p><p>Bu, yönetim panelindeki <b>Site ayarları</b> sayfasından istediğiniz deneme e-postasıdır. Bu iletiyi okuyabiliyorsanız üyelere giden doğrulama ve şifre sıfırlama e-postaları da yerine ulaşıyor demektir.</p>', 'dugme' => 'Yönetim paneline git', 'adres' => tam_url('/yonetim/ayarlar'), 'not' => 'Gönderim yöntemi: ' . h($yontemAd) . ' · ' . h(date('d.m.Y H:i'))]);
