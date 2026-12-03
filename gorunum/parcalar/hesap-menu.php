<?php
/** Hesap ayarları sekmeleri (mobilde yatay kaydırılabilir şerit). Değişken: $sekme */
$ogeler = [['profil', '/hesap', 'user-circle', 'Profil'], ['sifre', '/hesap/sifre', 'lock-key', 'Şifre'], ['eposta', '/hesap/eposta', 'envelope-simple', 'E-posta'], ['uygulama', '/hesap/uygulama-parolalari', 'key', 'Uygulama parolaları']];
if (!api_acik()) {
    array_pop($ogeler);
}
?>
<nav aria-label="Hesap ayarları" class="-mx-4 overflow-x-auto px-4 no-scrollbar lg:mx-0 lg:overflow-visible lg:px-0">
  <ul class="flex gap-2 lg:flex-col lg:gap-1 lg:rounded-2xl lg:border lg:border-line lg:bg-surface lg:p-2 lg:shadow-sm">
    <?php foreach ($ogeler as [$d, $adres, $ik, $ad]) { $aktif = $sekme === $d; ?>
    <li class="shrink-0"><a href="<?= h($adres) ?>" class="flex items-center gap-2.5 whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors <?= $aktif ? 'bg-brand-600 text-white dark:text-page lg:bg-brand-50 lg:text-brand-600' : 'bg-surface text-muted ring-1 ring-line hover:text-ink lg:bg-transparent lg:ring-0 lg:hover:bg-surface-2' ?>"<?= $aktif ? ' aria-current="page"' : '' ?>><?= ikon($ik, 'text-lg') ?><?= h($ad) ?></a></li>
    <?php } ?>
  </ul>
</nav>
