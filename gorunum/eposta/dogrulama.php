<?php
/** E-posta: E-posta adresinizi doğrulayın */
echo gorunum_yakala('eposta/_cerceve', ['baslik' => 'E-posta adresinizi doğrulayın', 'govde' => '<p>Merhaba ' . h(gorunen_ad($u)) . ',</p><p>' . h(ayar('site.ad')) . ' topluluğuna hoş geldiniz! Hesabınızı etkinleştirmek için aşağıdaki düğmeye tıklayın. Bağlantı 48 saat geçerlidir.</p>', 'dugme' => 'E-postamı doğrula', 'adres' => $adres, 'not' => '']);
