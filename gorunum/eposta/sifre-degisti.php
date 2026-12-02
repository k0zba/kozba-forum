<?php
/** E-posta: Şifreniz değiştirildi */
echo gorunum_yakala('eposta/_cerceve', ['baslik' => 'Şifreniz değiştirildi', 'govde' => '<p>Merhaba ' . h(gorunen_ad($u)) . ',</p><p><b>@' . h($u['kadi']) . '</b> hesabınızın şifresi az önce değiştirildi ve diğer cihazlardaki oturumlarınız kapatıldı.</p>', 'dugme' => '', 'adres' => '', 'not' => 'İşlem ' . h($ip) . ' IP adresinden yapıldı. Bu değişikliği siz yapmadıysanız hemen <a href="' . h(tam_url('/sifremi-unuttum')) . '">şifrenizi sıfırlayın</a>.']);
