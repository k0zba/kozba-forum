<?php
/**
 * Site geneli duyuru bandı. Değişkenler: $metin, $adres, $tur (DUYURU_STILLERI anahtarı), $onizleme (yönetim paneli önizlemesi).
 * Ziyaretçi kapatırsa anahtar localStorage'a yazılır; metin ya da bağlantı değişince bant yeniden görünür.
 */
$onizleme = !empty($onizleme);
[, $dIkon, $dSinif] = DUYURU_STILLERI[$tur] ?? DUYURU_STILLERI['bilgi'];
$dAnahtar = substr(md5($metin . '|' . $adres), 0, 12);
$dDis = str_starts_with($adres, 'http');
?>
<div<?= $onizleme ? '' : ' id="duyuru" role="region" aria-label="Duyuru"' ?> class="<?= $dSinif ?>" data-duyuru="<?= $dAnahtar ?>">
  <div class="<?= $onizleme ? 'px-4' : 'container-site' ?> flex items-center gap-3 py-2.5 text-sm">
    <?= ikon($dIkon, 'shrink-0 text-lg') ?>
    <p class="min-w-0 flex-1 font-medium"><span data-duyuru-metin><?= h($metin) ?></span><a href="<?= h($adres !== '' ? $adres : '#') ?>" class="ml-1.5 inline-flex items-center gap-1 whitespace-nowrap font-bold underline underline-offset-2"<?= $dDis ? ' rel="noopener"' : '' ?><?= $adres === '' ? ' hidden' : '' ?> data-duyuru-adres>Ayrıntılar<?= ikon('arrow-right', 'text-xs') ?></a></p>
    <?php if (!$onizleme) { ?><button type="button" class="-mr-1.5 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition-colors hover:bg-black/10" data-duyuru-kapat aria-label="Duyuruyu kapat"><?= ikon('x', 'text-base') ?></button><?php } ?>
  </div>
</div>
<?php if (!$onizleme) { ?><script nonce="<?= h($GLOBALS['CSP_NONCE']) ?>">try{if(localStorage.getItem('forumly-duyuru')==='<?= $dAnahtar ?>')document.getElementById('duyuru').hidden=true}catch(e){}</script><?php } ?>
