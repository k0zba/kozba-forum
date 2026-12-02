<?php
/** E-posta çerçevesi (satır içi stiller; e-posta istemcileri harici CSS desteklemez). Değişkenler: $baslik, $govde (HTML), $dugme, $adres, $not */
$site = h(ayar('site.ad'));
?><!doctype html>
<html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title><?= h($baslik) ?></title></head>
<body style="margin:0;padding:0;background:#f5f6fa;font-family:Arial,Helvetica,sans-serif;color:#111827">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f5f6fa;padding:24px 12px"><tr><td align="center">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e6f0">
<tr><td style="background:#0067b2;padding:20px 28px;color:#ffffff;font-size:20px;font-weight:bold"><?= $site ?></td></tr>
<tr><td style="padding:28px">
<h1 style="margin:0 0 16px;font-size:20px;line-height:1.3"><?= h($baslik) ?></h1>
<div style="font-size:15px;line-height:1.6;color:#374151"><?= $govde ?></div>
<?php if (!empty($dugme) && !empty($adres)) { ?>
<p style="margin:24px 0"><a href="<?= h($adres) ?>" style="display:inline-block;background:#0067b2;color:#ffffff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:10px"><?= h($dugme) ?></a></p>
<p style="font-size:12px;color:#646c80;word-break:break-all">Düğme çalışmazsa bu adresi tarayıcınıza yapıştırın:<br><?= h($adres) ?></p>
<?php } ?>
<?php if (!empty($not)) { ?><p style="margin-top:20px;font-size:13px;color:#646c80"><?= $not ?></p><?php } ?>
</td></tr>
<tr><td style="padding:16px 28px;background:#f1f3f9;font-size:12px;color:#646c80">Bu e-posta <?= $site ?> hesabınızla ilgili olduğu için gönderildi. Bu işlemi siz yapmadıysanız e-postayı yok sayabilirsiniz.</td></tr>
</table></td></tr></table></body></html>
