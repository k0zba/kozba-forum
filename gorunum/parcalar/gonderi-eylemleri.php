<?php
/** Gönderi eylem çubuğu: beğen, yanıtla, paylaş (bağlantı kopyala / paylaşım menüsü), takip, düzenle, sil. Değişkenler: $g, $u, $begendim, $takipte, $eylemBtn */
?>
<div class="flex flex-wrap items-center gap-1 border-t border-line px-2 py-2 text-sm text-muted sm:px-3">
  <button type="button" class="<?= $eylemBtn ?> <?= $begendim ? 'text-brand-600' : '' ?>" data-begen="gonderi" data-id="<?= (int) $g['id'] ?>" aria-pressed="<?= $begendim ? 'true' : 'false' ?>"><?= ikon('thumbs-up', 'text-lg') ?><span data-begen-sayi><?= (int) $g['begeni_sayisi'] ?></span><span class="sr-only">beğeni</span></button>
  <?php if (!$g['kilitli']) { ?><a href="#yanit-yaz" class="<?= $eylemBtn ?>"><?= ikon('arrow-bend-up-left', 'text-lg') ?><?= $g['tur'] === 'makale' ? 'Yorum yap' : 'Yanıtla' ?></a><?php } ?>
  <button type="button" class="<?= $eylemBtn ?>" data-paylas="<?= h(tam_url(gonderi_url($g))) ?>" data-paylas-baslik="<?= h($g['baslik']) ?>"><?= ikon('share-network', 'text-lg') ?><span data-paylas-yazi>Paylaş</span></button>
  <?php if ($u) { ?><form method="post" action="/takip/<?= (int) $g['id'] ?>"><?= csrf_alani() ?><button type="submit" class="<?= $eylemBtn ?> <?= $takipte ? 'text-brand-600' : '' ?>" aria-pressed="<?= $takipte ? 'true' : 'false' ?>"><?= ikon($takipte ? 'bell-ringing' : 'bell', 'text-lg') ?><span class="hidden min-[400px]:inline"><?= $takipte ? 'Takipte' : 'Takip et' ?></span></button></form><?php } ?>
  <span class="ml-auto flex items-center">
    <?php if (yetkili($u, 'duzenle', $g)) { ?><a href="/gonderi/<?= (int) $g['id'] ?>/duzenle" class="inline-flex h-9 w-9 items-center justify-center rounded-lg hover:bg-surface-2" aria-label="Düzenle"><?= ikon('pencil-simple', 'text-lg') ?></a><?php } ?>
    <?php if (yetkili($u, 'sil', $g)) { ?><form method="post" action="/gonderi/<?= (int) $g['id'] ?>/sil" data-onay="Bu gönderi silinsin mi? Bu işlem geri alınamaz."><?= csrf_alani() ?><button type="submit" class="inline-flex h-9 w-9 items-center justify-center rounded-lg hover:bg-rose-500/10 hover:text-rose-600" aria-label="Sil"><?= ikon('trash', 'text-lg') ?></button></form><?php } ?>
  </span>
</div>
