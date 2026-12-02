<?php
/** E-posta: E-posta değişikliği istendi */
echo gorunum_yakala('eposta/_cerceve', ['baslik' => 'E-posta değişikliği istendi', 'govde' => '<p>Merhaba ' . h(gorunen_ad($u)) . ',</p><p>Hesabınızın e-posta adresini <b>' . h($yeni) . '</b> olarak değiştirme isteği alındı. Yeni adres onaylanana kadar mevcut adresiniz geçerli kalır.</p><p>Bu isteği siz yapmadıysanız hemen şifrenizi değiştirin.</p>', 'dugme' => '', 'adres' => '', 'not' => '']);
