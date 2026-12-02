<?php
/** E-posta: Yeni e-posta adresinizi onaylayın */
echo gorunum_yakala('eposta/_cerceve', ['baslik' => 'Yeni e-posta adresinizi onaylayın', 'govde' => '<p>Merhaba ' . h(gorunen_ad($u)) . ',</p><p><b>@' . h($u['kadi']) . '</b> hesabınızın e-posta adresini <b>' . h($yeni) . '</b> olarak değiştirmek istediniz. Onaylamak için düğmeye tıklayın. Bağlantı 24 saat geçerlidir.</p>', 'dugme' => 'E-posta adresimi onayla', 'adres' => $adres, 'not' => '']);
