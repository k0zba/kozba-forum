<?php
/** Bildirimler listesi */
$okunmamis = okunmamis_bildirim((int) $u['id']);
bant('Bildirimler', [['Bildirimler', null]], $okunmamis ? $okunmamis . ' okunmamış bildiriminiz var.' : 'Tüm bildirimleri okudunuz.', $okunmamis ? '<form method="post" action="/bildirimler/okundu">' . csrf_alani() . '<button type="submit" class="inline-flex h-11 items-center gap-2 rounded-xl bg-white/15 px-5 text-sm font-bold ring-1 ring-white/25 hover:bg-white/25">' . ikon('checks') . 'Tümünü okundu say</button></form>' : '');
$ikonlar = ['yanit' => ['arrow-bend-up-left', 'text-brand-600'], 'bahsetme' => ['at', 'text-violet-600'], 'begeni' => ['thumbs-up', 'text-rose-500'], 'cozum' => ['check-circle', 'text-emerald-600'], 'sistem' => ['info', 'text-muted']];
?>
<div class="container-site relative z-10 -mt-8 max-w-3xl">
  <div class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm">
    <?php if ($liste) { ?>
    <ul class="divide-y divide-line">
      <?php foreach ($liste as $b) { [$ik, $renk] = $ikonlar[$b['tur']] ?? $ikonlar['sistem']; ?>
      <li><a href="/bildirim/<?= (int) $b['id'] ?>" class="flex items-start gap-3 px-4 py-4 transition-colors hover:bg-surface-2 sm:px-5 <?= $b['okundu'] ? '' : 'bg-brand-50/50' ?>">
        <span class="relative shrink-0"><img src="<?= h(avatar_url(['id' => $b['aktor_id'], 'avatar' => $b['aktor_avatar']])) ?>" alt="<?= h(avatar_alt(['ad' => $b['aktor_ad'] ?? '', 'kadi' => $b['aktor_kadi'] ?? ''])) ?>" width="40" height="40" loading="lazy" class="h-10 w-10 rounded-full object-cover"><span class="absolute -bottom-1 -right-1 flex h-5 w-5 items-center justify-center rounded-full bg-surface ring-2 ring-surface"><?= ikon($ik, 'text-sm ' . $renk) ?></span></span>
        <span class="min-w-0 flex-1 text-sm"><span class="block"><?= bildirim_metni($b) ?></span><span class="mt-0.5 block text-xs text-muted"><?= h(zaman_once($b['olusturma'])) ?></span></span>
        <?php if (!$b['okundu']) { ?><span class="mt-2 h-2.5 w-2.5 shrink-0 rounded-full bg-brand-600" aria-label="Okunmamış"></span><?php } ?>
      </a></li>
      <?php } ?>
    </ul>
    <?php if (count($liste) === 30) { ?><div class="border-t border-line p-3 text-center"><a href="<?= h(sayfa_adresi(sayfa_no() + 1)) ?>" class="text-sm font-semibold text-brand-600 hover:underline">Daha eski bildirimler</a></div><?php } ?>
    <?php } else { parca('bos', ['ikon' => 'bell', 'baslik' => 'Henüz bildiriminiz yok', 'metin' => 'Konularınıza yanıt geldiğinde, sizden bahsedildiğinde ya da yanıtınız çözüm seçildiğinde burada görünür.']); } ?>
  </div>
</div>
