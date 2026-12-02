<?php
/**
 * Forum yapılandırması. Bu dosyayı "ayar.php" adıyla kopyalayıp düzenleyin (kurulum sihirbazı da oluşturur).
 * ayar.php'yi paylaşmayın: veritabanı ve e-posta şifreleri içerir.
 */
return [
    'site' => [
        'ad' => 'Forum',
        'aciklama' => 'Sorular, tartışmalar ve makaleler: topluluğun bilgi paylaştığı yer.',
        'url' => 'https://forum.example.com',   // sonda / olmadan
        'dil' => 'tr',
        'saat_dilimi' => 'Europe/Istanbul',
    ],
    'vt' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'ad' => 'forum',
        'kullanici' => 'forum_u',
        'sifre' => '',
    ],
    'eposta' => [
        'yontem' => 'smtp',          // smtp | mail | dosya (geliştirme: yuklemeler/_posta altına .eml yazar)
        'host' => 'localhost',
        'port' => 587,
        'guvenlik' => 'tls',         // tls (STARTTLS) | ssl | yok
        'kullanici' => '',
        'sifre' => '',
        'gonderen' => 'no-reply@example.com',
        'gonderen_ad' => 'Forum',
    ],
    // Oturum ve jeton imzaları için rastgele, uzun bir değer (kurulum üretir).
    'gizli_anahtar' => '',
    'hata_ayiklama' => false,
];
