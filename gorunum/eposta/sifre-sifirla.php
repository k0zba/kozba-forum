<?php
/** E-posta: Şifre sıfırlama isteği */
echo gorunum_yakala('eposta/_cerceve', ['baslik' => 'Şifre sıfırlama isteği', 'govde' => '<p>Merhaba ' . h(gorunen_ad($u)) . ',</p><p><b>@' . h($u['kadi']) . '</b> hesabı için şifre sıfırlama istendi. Yeni şifre belirlemek için aşağıdaki düğmeye tıklayın. Bağlantı <b>1 saat</b> geçerlidir ve yalnızca bir kez kullanılabilir.</p>', 'dugme' => 'Yeni şifre belirle', 'adres' => $adres, 'not' => 'İstek ' . h($ip) . ' IP adresinden yapıldı. Bu isteği siz yapmadıysanız şifreniz değişmez; bu e-postayı yok sayabilirsiniz.']);
