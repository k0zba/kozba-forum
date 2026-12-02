<?php
/**
 * PHP yerleşik sunucusu için yönlendirici (yalnızca geliştirme):
 *   php -S 127.0.0.1:8101 -t . _gelistirme/yerel-sunucu.php
 * assets/ ve yuklemeler/ altındaki statik dosyalar doğrudan sunulur; geri kalan her istek index.php'ye gider.
 */
$yol = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('~^/(assets|yuklemeler)/~', $yol) && !str_ends_with($yol, '.php') && is_file(dirname(__DIR__) . $yol)) {
    return false;
}
if (preg_match('~^/(favicon\.ico)$~', $yol)) {
    header('Location: /assets/img/favicon.ico', true, 301);
    return true;
}
require dirname(__DIR__) . '/index.php';
