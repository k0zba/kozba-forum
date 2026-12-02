<?php
/** E-posta: Bu adresle zaten bir hesabınız var */
echo gorunum_yakala('eposta/_cerceve', ['baslik' => 'Bu adresle zaten bir hesabınız var', 'govde' => '<p>Merhaba ' . h(gorunen_ad($u)) . ',</p><p>Biri bu e-posta adresiyle yeni bir hesap açmaya çalıştı, ancak adresiniz zaten <b>@' . h($u['kadi']) . '</b> hesabına kayıtlı.</p><p>Giriş yapmak için <a href="' . h($giris) . '">giriş sayfasını</a> kullanabilir, şifrenizi hatırlamıyorsanız <a href="' . h($sifirla) . '">sıfırlayabilirsiniz</a>.</p>', 'dugme' => '', 'adres' => '', 'not' => '']);
