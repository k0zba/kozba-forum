<?php
/** Anasayfa konu listesi (ilk yükleme ve AJAX parçası). Değişkenler: $konular, $toplam, $sekme, $sayfa */
$sonSayfa = (int) min(ANASAYFA_EN_COK_SAYFA, (int) ceil(min($toplam, ANASAYFA_LISTE * ANASAYFA_EN_COK_SAYFA) / ANASAYFA_LISTE));
$bosMetin = ['populer' => ['Henüz popüler konu yok', 'Beğenilen ve çok yanıt alan konular burada görünür.'], 'yanitsiz' => ['Yanıt bekleyen konu yok', 'Harika: her soruya en az bir yanıt yazılmış.'], 'cozulmus' => ['Henüz çözülen konu yok', 'Çözüm olarak işaretlenen yanıtı olan konular burada görünür.']][$sekme] ?? ['Burada henüz konu yok', 'İlk tartışmayı siz başlatın.'];
?>
<?php if ($konular) { ?>
<ul class="divide-y divide-line" data-akis-ogeler><?php foreach ($konular as $g) { parca('konu-satiri', ['g' => $g]); } ?></ul>
<?php if ($sayfa < $sonSayfa) { ?><div class="border-t border-line p-3 text-center" data-akis-daha-kutu><button type="button" class="inline-flex h-10 items-center gap-2 rounded-xl px-4 text-sm font-semibold text-brand-600 transition-colors hover:bg-surface-2" data-akis-daha="<?= $sayfa + 1 ?>"><?= ikon('caret-down') ?>Daha fazla göster</button></div><?php } ?>
<?php } else { parca('bos', ['baslik' => $bosMetin[0], 'metin' => $bosMetin[1], 'eylem' => $sekme === 'etkinlik' && aktif_kullanici() ? '<a href="/yeni" class="btn btn-primary">' . ikon('plus') . 'Yeni konu</a>' : '']); } ?>
