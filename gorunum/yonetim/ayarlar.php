<?php
/**
 * Site ayarları: genel (ad, açıklama), duyuru bandı, üyelik (kayıt açık/kapalı), bakım modu, topluluk kuralları (Markdown)
 * ve e-posta (gönderen adı + test e-postası). Sunucu bilgileri (adres, veritabanı, SMTP) ayar.php'de kalır; burada salt okunur.
 */
require_once __DIR__ . '/_yardimci.php';
$alan = 'h-11 w-full rounded-xl border border-line bg-surface px-3 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$metinAlan = 'w-full rounded-xl border border-line bg-surface px-3 py-2.5 text-base focus:border-brand-500 focus:outline-none focus:ring-2 focus:ring-brand-500/20 sm:text-sm';
$kimlik = fn(string $a) => 'a-' . str_replace('.', '-', $a);
$hataAlan = fn(string $a) => isset($hatalar[$a]) ? '<p id="' . $kimlik($a) . '-hata" class="mt-1.5 text-sm font-medium text-rose-600 dark:text-rose-400">' . h($hatalar[$a]) . '</p>' : '';
$aria = fn(string $a) => isset($hatalar[$a]) ? ' aria-invalid="true" aria-describedby="' . $kimlik($a) . '-hata"' : '';
$bolumler = [['genel', 'Genel'], ['duyuru', 'Duyuru bandı'], ['uyelik', 'Üyelik'], ['kayit-dogrulama', 'Kayıt doğrulama'], ['bakim', 'Bakım modu'], ['etiketler', 'Etiketler'], ['api', 'API'], ['kurallar', 'Kurallar'], ['eposta', 'E-posta'], ['telegram', 'Telegram']];
/** Gizli alan: değer sayfaya basılmaz; kayıtlıysa "kayıtlı" rozeti ve silme kutusu çıkar */
$gizliAlan = function (string $anahtar, string $formAd, string $etiket, string $yerTutucu, string $yardim) use ($veri, $alan, $aria, $hataAlan, $kimlik): string {
    $kayitli = $veri[$anahtar] !== '';
    $id = $kimlik($anahtar);
    return '<div><div class="mb-1.5 flex items-center justify-between gap-2"><label for="' . $id . '" class="text-sm font-semibold">' . h($etiket) . '</label>'
        . ($kayitli ? '<span class="inline-flex items-center gap-1 rounded-full bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">' . ikon('lock-simple', 'text-xs') . 'Kayıtlı</span>' : '') . '</div>'
        . '<input id="' . $id . '" name="' . $formAd . '" type="password" autocomplete="new-password" data-lpignore="true" data-1p-ignore data-bwignore spellcheck="false" placeholder="' . h($kayitli ? '•••••••• (değiştirmek için yenisini yazın)' : $yerTutucu) . '" class="' . $alan . ' font-mono"' . $aria($anahtar) . '>'
        . $hataAlan($anahtar)
        . '<p class="mt-1.5 text-xs text-muted">' . $yardim . ' Kaydedilen değer güvenlik için bir daha gösterilmez; boş bırakırsanız eskisi korunur.</p>'
        . ($kayitli ? '<label class="mt-2 inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-rose-700 dark:text-rose-400"><input type="checkbox" name="' . $formAd . '_sil" value="1" class="h-4 w-4 rounded border-line">Kayıtlı değeri sil</label>' : '')
        . '</div>';
};
$varsayilanKurallar = implode("\n\n", array_map(fn($i, $k) => '## ' . ($i + 1) . '. ' . $k[1] . "\n\n" . $k[2], array_keys(VARSAYILAN_KURALLAR), VARSAYILAN_KURALLAR));
$yontem = (string) ayar('eposta.yontem', 'mail');
$kutu = 'scroll-mt-24 space-y-5 rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-6';
$anahtar = fn(string $ad, string $baslik, string $aciklama, bool $acik, string $ekSinif = '') => '<label class="flex cursor-pointer items-start gap-3 rounded-xl border border-line p-4 transition-colors hover:bg-surface-2/60 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/60 ' . $ekSinif . '"><input type="checkbox" name="' . $ad . '" value="1" class="mt-0.5 h-5 w-5 shrink-0 rounded border-line text-brand-600 focus:ring-brand-500"' . ($acik ? ' checked' : '') . '><span><span class="block text-sm font-semibold">' . h($baslik) . '</span><span class="mt-0.5 block text-xs text-muted">' . $aciklama . '</span></span></label>';
?>
<div class="space-y-5">
  <nav aria-label="Ayar bölümleri" class="-mx-4 overflow-x-auto px-4 no-scrollbar sm:mx-0 sm:px-0">
    <ul class="flex gap-2"><?php foreach ($bolumler as [$bId, $bAd]) { ?><li><a href="#<?= $bId ?>" class="inline-flex h-9 items-center whitespace-nowrap rounded-full border border-line bg-surface px-3.5 text-sm font-semibold text-muted transition-colors hover:border-brand-500 hover:text-brand-600"><?= h($bAd) ?></a></li><?php } ?></ul>
  </nav>

  <?php if ($hatalar) { ?><p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">Kaydedilmedi: işaretli <?= count($hatalar) ?> alanı düzeltin:
    <?= implode(', ', array_map(fn($a) => '<a href="#' . $kimlik($a) . '" class="font-bold underline">' . h(AYAR_ALANLARI[$a][1] ?? $a) . '</a>', array_keys($hatalar))) ?>.
    <?php if (array_intersect(array_keys($hatalar), GIZLI_AYARLAR) || array_filter(GIZLI_AYARLAR, fn($g) => trim((string) ($_POST[AYAR_ALANLARI[$g][0]] ?? '')) !== '')) { ?><span class="block pt-1 text-xs">Güvenlik için yazdığınız gizli anahtarlar forma geri yazılmaz; kaydetmeden önce yeniden girin.</span><?php } ?></p><?php } ?>

  <form method="post" class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_300px]" data-ayar-form novalidate>
    <?= csrf_alani() ?>
    <div class="space-y-6">
      <section id="genel" class="<?= $kutu ?>" aria-labelledby="genel-b">
        <h2 id="genel-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('sliders-horizontal') ?></span>Genel</h2>
        <div>
          <label for="a-site-ad" class="mb-1.5 block text-sm font-semibold">Site adı</label>
          <input id="a-site-ad" name="site_ad" value="<?= h($veri['site.ad']) ?>" maxlength="60" required class="<?= $alan ?>"<?= $aria('site.ad') ?>>
          <?= $hataAlan('site.ad') ?>
          <p class="mt-1.5 text-xs text-muted">Başlıkta, sekme adında, e-postalarda ve uygulama simgesinde görünür.</p>
        </div>
        <div>
          <label for="a-site-aciklama" class="mb-1.5 block text-sm font-semibold">Açıklama</label>
          <textarea id="a-site-aciklama" name="site_aciklama" rows="2" maxlength="200" class="<?= $metinAlan ?>"<?= $aria('site.aciklama') ?>><?= h($veri['site.aciklama']) ?></textarea>
          <?= $hataAlan('site.aciklama') ?>
          <p class="mt-1.5 text-xs text-muted">Arama sonuçlarında, anasayfa başlığında ve alt bilgide görünür. En fazla 200 karakter.</p>
        </div>
      </section>

      <section id="duyuru" class="<?= $kutu ?>" aria-labelledby="duyuru-b">
        <div><h2 id="duyuru-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('megaphone') ?></span>Duyuru bandı</h2><p class="mt-1 text-sm text-muted">Her sayfanın en üstünde ince bir bant. Metin boşsa bant görünmez. Ziyaretçi kapatırsa, metin değişene kadar yeniden görmez.</p></div>
        <div>
          <label for="a-duyuru-metin" class="mb-1.5 block text-sm font-semibold">Metin</label>
          <input id="a-duyuru-metin" name="duyuru_metin" value="<?= h($veri['duyuru.metin']) ?>" maxlength="240" placeholder="ör. Yeni blog yazısı yarışmamız başladı!" class="<?= $alan ?>"<?= $aria('duyuru.metin') ?> data-duyuru-girdi>
          <?= $hataAlan('duyuru.metin') ?>
        </div>
        <div>
          <label for="a-duyuru-adres" class="mb-1.5 block text-sm font-semibold">Bağlantı <span class="font-normal text-muted">(isteğe bağlı)</span></label>
          <input id="a-duyuru-adres" name="duyuru_adres" value="<?= h($veri['duyuru.adres']) ?>" maxlength="255" placeholder="/kurallar ya da https://…" class="<?= $alan ?> font-mono"<?= $aria('duyuru.adres') ?> data-duyuru-adres-girdi>
          <?= $hataAlan('duyuru.adres') ?>
        </div>
        <fieldset>
          <legend class="mb-1.5 text-sm font-semibold">Tür</legend>
          <div class="grid grid-cols-3 gap-2">
            <?php foreach (DUYURU_STILLERI as $tAnahtar => [$tAd, $tIkon, $tSinif]) { ?>
            <label class="cursor-pointer"><input type="radio" name="duyuru_tur" value="<?= $tAnahtar ?>" class="peer sr-only"<?= $veri['duyuru.tur'] === $tAnahtar ? ' checked' : '' ?> data-sinif="<?= h($tSinif) ?>" data-ikon="<?= h($tIkon) ?>"><span class="flex items-center justify-center gap-2 rounded-xl border border-line p-2.5 text-sm font-semibold transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:ring-1 peer-checked:ring-brand-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md <?= $tSinif ?>"><?= ikon($tIkon, 'text-sm') ?></span><?= h($tAd) ?></span></label>
            <?php } ?>
          </div>
        </fieldset>
        <div>
          <p class="mb-1.5 text-sm font-semibold">Önizleme</p>
          <div class="overflow-hidden rounded-xl border border-line" data-duyuru-onizleme<?= $veri['duyuru.metin'] === '' ? ' hidden' : '' ?>><?php parca('duyuru', ['metin' => $veri['duyuru.metin'], 'adres' => $veri['duyuru.adres'], 'tur' => $veri['duyuru.tur'], 'onizleme' => true]); ?></div>
          <p class="rounded-xl border border-dashed border-line px-4 py-3 text-sm text-muted" data-duyuru-bos<?= $veri['duyuru.metin'] !== '' ? ' hidden' : '' ?>>Metin boş: bant sitede görünmüyor.</p>
        </div>
      </section>

      <section id="uyelik" class="<?= $kutu ?>" aria-labelledby="uyelik-b">
        <h2 id="uyelik-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('user-plus') ?></span>Üyelik</h2>
        <?= $anahtar('kayit_acik', 'Yeni üye kaydı açık', 'Kapalıyken "Kayıt ol" bağlantıları gizlenir ve /kayit sayfası kayıtların kapalı olduğunu söyler. Mevcut üyeler giriş yapmaya devam eder; yeni üyeyi isterseniz kayıtları kısa süreliğine açabilirsiniz.', $veri['uyelik.kayit_acik']) ?>
      </section>

      <section id="kayit-dogrulama" class="<?= $kutu ?>" aria-labelledby="kayit-dogrulama-b">
        <div><h2 id="kayit-dogrulama-b" class="kutu-baslik"><span class="kutu-ikon bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"><?= ikon('shield-check') ?></span>Kayıt doğrulama</h2><p class="mt-1 text-sm text-muted">Sahte ve otomatik kayıtlara karşı kayıt formunda istenecek doğrulamaları seçin. Birden fazlasını aynı anda açabilirsiniz; görünmez bot tuzağı ve hız sınırı her zaman açıktır.</p></div>

        <div class="space-y-4 rounded-xl border border-line p-4">
          <?= $anahtar('kayit_eposta_onay', 'E-posta onayı', 'Yeni üyeye doğrulama bağlantısı gönderilir; bağlantıya tıklayana kadar hesap "doğrulama bekliyor" durumunda kalır. Kapalıyken hesap hemen açılır ve üye doğrudan giriş yapar.', $veri['kayit.eposta_onay'], '!border-0 !p-0 hover:!bg-transparent has-[:checked]:!bg-transparent') ?>
        </div>

        <div class="space-y-4 rounded-xl border border-line p-4">
          <?= $anahtar('kayit_turnstile', 'Cloudflare Turnstile', 'Kayıt formuna Cloudflare\'in insan doğrulama kutusu eklenir (CAPTCHA\'sız, çoğu ziyaretçi için görünmez). Anahtarları <a href="https://dash.cloudflare.com/?to=/:account/turnstile" target="_blank" rel="noopener" class="font-semibold text-brand-600 hover:underline">Cloudflare panelinde Turnstile</a> bölümünden alırsınız; alan adı olarak sitenizi ekleyin.', $veri['kayit.turnstile'], '!border-0 !p-0 hover:!bg-transparent has-[:checked]:!bg-transparent') ?>
          <?= $anahtar('kayit_turnstile_giris', 'Giriş formunda da kullan', 'Giriş sayfasına da aynı doğrulama kutusu eklenir; şifre denemesinden önce kontrol edilir ve otomatik şifre denemelerini durdurur. Kayıt formu için yukarıdaki anahtar ayrıca açılır.', $veri['kayit.turnstile_giris'], '!border-0 !p-0 hover:!bg-transparent has-[:checked]:!bg-transparent') ?>
          <div class="grid gap-4 md:grid-cols-2">
            <div>
              <label for="a-kayit-turnstile_site" class="mb-1.5 block text-sm font-semibold">Site anahtarı (site key)</label>
              <input id="a-kayit-turnstile_site" name="turnstile_site" value="<?= h($veri['kayit.turnstile_site']) ?>" maxlength="120" autocomplete="off" data-lpignore="true" data-1p-ignore data-bwignore spellcheck="false" placeholder="0x4AAAAAAA…" class="<?= $alan ?> font-mono"<?= $aria('kayit.turnstile_site') ?>>
              <?= $hataAlan('kayit.turnstile_site') ?>
              <p class="mt-1.5 text-xs text-muted">Herkese açık anahtar; sayfada görünür.</p>
            </div>
            <?= $gizliAlan('kayit.turnstile_gizli', 'turnstile_gizli', 'Gizli anahtar (secret key)', '0x4AAAAAAA…', 'Sunucunun Cloudflare\'e doğrulatmak için kullandığı anahtar.') ?>
          </div>
        </div>

        <div class="space-y-4 rounded-xl border border-line p-4">
          <?= $anahtar('kayit_soru', 'Soru – cevap', 'Kayıt formunda aşağıdaki sorulardan biri rastgele sorulur; cevap büyük / küçük harf ayrımı yapılmadan karşılaştırılır.', $veri['kayit.soru'], '!border-0 !p-0 hover:!bg-transparent has-[:checked]:!bg-transparent') ?>
          <div>
            <label for="a-kayit-sorular" class="mb-1.5 block text-sm font-semibold">Sorular</label>
            <textarea id="a-kayit-sorular" name="kayit_sorular" rows="4" maxlength="4000" spellcheck="false" placeholder="Türkiye'nin başkenti neresidir? = Ankara&#10;Beş artı üç kaç eder? = 8 | sekiz" class="<?= $metinAlan ?> font-mono !text-sm"<?= $aria('kayit.sorular') ?>><?= h($veri['kayit.sorular']) ?></textarea>
            <?= $hataAlan('kayit.sorular') ?>
            <p class="mt-1.5 text-xs text-muted">Her satıra bir soru: <code>Soru = cevap</code>. Birden fazla doğru cevabı <code>|</code> ile ayırın.</p>
          </div>
        </div>
      </section>

      <section id="etiketler" class="<?= $kutu ?>" aria-labelledby="etiketler-b">
        <div><h2 id="etiketler-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('hash') ?></span>Etiketler</h2><p class="mt-1 text-sm text-muted">Konu ve blog yazılarına eklenen etiketler, /etiketler ve /etiket/… sayfaları.</p></div>
        <?= $anahtar('etiket_acik', 'Etiket sistemi açık', 'Kapalıyken etiketler hiçbir yerde gösterilmez, yazma formunda etiket alanı çıkmaz, etiket sayfaları 404 verir ve site haritasından çıkar. Var olan etiketler silinmez; yeniden açınca geri gelir.', $veri['etiket.acik']) ?>
        <fieldset data-etiket-robots>
          <legend class="mb-1.5 text-sm font-semibold">Etiket sayfaları arama motorlarında</legend>
          <div class="grid gap-2">
            <?php foreach (ETIKET_ROBOTS_SECENEKLERI as $rDeger => $rAd) { ?>
            <label class="cursor-pointer"><input type="radio" name="etiket_robots" value="<?= h($rDeger) ?>" class="peer sr-only"<?= $veri['etiket.robots'] === $rDeger ? ' checked' : '' ?>><span class="flex items-center gap-3 rounded-xl border border-line p-3 text-sm transition-colors hover:bg-surface-2 peer-checked:border-brand-500 peer-checked:ring-1 peer-checked:ring-brand-500 peer-focus-visible:ring-2 peer-focus-visible:ring-brand-500"><code class="shrink-0 rounded-md bg-surface-2 px-2 py-1 font-mono text-xs font-bold"><?= h($rDeger) ?></code><span><?= h(preg_replace('/\s*\(.*\)$/', '', $rAd)) ?></span></span></label>
            <?php } ?>
          </div>
          <p class="mt-2 text-xs text-muted">Yalnızca sistem açıkken geçerli. "index" seçiliyse /etiketler site haritasına eklenir; "noindex" seçenekleri etiket sayfalarını site haritasından çıkarır.</p>
        </fieldset>
      </section>

      <section id="bakim" class="<?= $kutu ?>" aria-labelledby="bakim-b">
        <h2 id="bakim-b" class="kutu-baslik"><span class="kutu-ikon bg-amber-500/10 text-amber-600 dark:text-amber-400"><?= ikon('wrench') ?></span>Bakım modu</h2>
        <?= $anahtar('bakim_acik', 'Siteyi bakıma al', 'Açıkken siteyi yalnızca moderatörler ve yöneticiler görür; ziyaretçilere ve üyelere aşağıdaki mesajla bakım sayfası gösterilir (arama motorlarına "geçici olarak kapalı" bildirilir). Giriş sayfası açık kalır; API yalnızca ekibin uygulama parolalarıyla çalışır.', $veri['bakim.acik'], 'has-[:checked]:!border-amber-500 has-[:checked]:!bg-amber-500/10') ?>
        <div>
          <label for="a-bakim-mesaj" class="mb-1.5 block text-sm font-semibold">Bakım mesajı</label>
          <textarea id="a-bakim-mesaj" name="bakim_mesaj" rows="3" maxlength="500" placeholder="Sitede kısa bir bakım çalışması yapıyoruz. Birazdan yeniden buradayız; anlayışınız için teşekkürler." class="<?= $metinAlan ?>"<?= $aria('bakim.mesaj') ?>><?= h($veri['bakim.mesaj']) ?></textarea>
          <?= $hataAlan('bakim.mesaj') ?>
          <p class="mt-1.5 text-xs text-muted">Boş bırakırsanız yukarıdaki örnek metin gösterilir.</p>
        </div>
      </section>

      <section id="api" class="<?= $kutu ?>" aria-labelledby="api-b">
        <div><h2 id="api-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('plugs-connected') ?></span>Geliştirici API'si</h2><p class="mt-1 text-sm text-muted">Diğer uygulamaların ve betiklerin forumu programla okuyup içerik eklemesini sağlayan REST API (/api/v1/). Yazmak için üyelerin kendi uygulama parolası gerekir.</p></div>
        <?= $anahtar('api_acik', 'API açık', 'Kapalıyken tüm /api/ adresleri 404 verir, uygulama parolalarıyla giriş yapılamaz ve "Uygulama parolaları" bölümü üyelerden gizlenir. Var olan parolalar silinmez; yeniden açınca çalışmaya devam eder.', (bool) $veri['api.acik']) ?>
      </section>

      <section id="kurallar" class="<?= $kutu ?>" aria-labelledby="kurallar-b">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div><h2 id="kurallar-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('scroll') ?></span>Topluluk kuralları</h2><p class="mt-1 text-sm text-muted">Kayıt formunda onaylatılan <a href="/kurallar" class="font-semibold text-brand-600 hover:underline" target="_blank" rel="noopener">/kurallar</a> sayfasının metni.</p></div>
          <button type="button" class="btn btn-outline !h-9 text-sm" data-kurallar-doldur data-metin="<?= h($varsayilanKurallar) ?>"><?= ikon('text-align-left', 'text-base') ?>Varsayılan metni ekle</button>
        </div>
        <div>
          <label for="a-kurallar-metin" class="sr-only">Kural metni (Markdown)</label>
          <textarea id="a-kurallar-metin" name="kurallar_metin" rows="12" maxlength="12000" placeholder="Boş bırakırsanız varsayılan altı kural gösterilir." class="<?= $metinAlan ?> font-mono !text-sm leading-relaxed"<?= $aria('kurallar.metin') ?>><?= h($veri['kurallar.metin']) ?></textarea>
          <?= $hataAlan('kurallar.metin') ?>
          <p class="mt-1.5 text-xs text-muted">Markdown: <code>## Başlık</code>, <code>**kalın**</code>, <code>- madde</code>, <code>[bağlantı](https://…)</code>. Boş bırakırsanız varsayılan kurallar kartlar hâlinde gösterilir.</p>
        </div>
      </section>

      <section id="eposta" class="<?= $kutu ?>" aria-labelledby="eposta-b">
        <h2 id="eposta-b" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('envelope-simple') ?></span>E-posta</h2>
        <div>
          <label for="a-gonderen-ad" class="mb-1.5 block text-sm font-semibold">Gönderen adı</label>
          <input id="a-gonderen-ad" name="gonderen_ad" value="<?= h($veri['eposta.gonderen_ad']) ?>" maxlength="60" placeholder="<?= h($veri['site.ad']) ?>" class="<?= $alan ?>"<?= $aria('eposta.gonderen_ad') ?>>
          <?= $hataAlan('eposta.gonderen_ad') ?>
          <p class="mt-1.5 text-xs text-muted">Üyelerin gelen kutusunda görünen ad. Boş bırakırsanız site adı kullanılır.</p>
        </div>
        <dl class="grid grid-cols-1 gap-3 rounded-xl bg-surface-2 p-4 text-sm sm:grid-cols-3">
          <div><dt class="text-xs text-muted">Yöntem</dt><dd class="font-semibold"><?= h(['smtp' => 'SMTP', 'mail' => 'PHP mail()', 'dosya' => 'Dosyaya yaz (geliştirme)'][$yontem] ?? $yontem) ?></dd></div>
          <div class="min-w-0"><dt class="text-xs text-muted">Gönderen adresi</dt><dd class="truncate font-mono text-xs font-semibold leading-5"><?= h((string) ayar('eposta.gonderen', '')) ?></dd></div>
          <?php if ($yontem === 'smtp') { ?><div class="min-w-0"><dt class="text-xs text-muted">Sunucu</dt><dd class="truncate font-mono text-xs font-semibold leading-5"><?= h(ayar('eposta.host', '') . ':' . ayar('eposta.port', '')) ?></dd></div><?php } ?>
        </dl>
        <p class="text-xs text-muted">Yöntem, gönderen adresi ve sunucu bilgileri güvenlik için sunucudaki <code>ayar.php</code> dosyasında tutulur; şifreler panelde gösterilmez.</p>
        <div class="flex flex-col items-start gap-2 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
          <p class="text-sm text-muted">Test e-postası <b class="text-ink"><?= h($u['eposta']) ?></b> adresine gider.</p>
          <button type="submit" form="test-posta" class="btn btn-outline !h-10 text-sm"><?= ikon('paper-plane-tilt', 'text-base') ?>Test e-postası gönder</button>
        </div>
      </section>

      <section id="telegram" class="<?= $kutu ?>" aria-labelledby="telegram-b">
        <div><h2 id="telegram-b" class="kutu-baslik"><span class="kutu-ikon bg-sky-500/10 text-sky-600 dark:text-sky-400"><?= ikon('telegram-logo') ?></span>Telegram bildirimleri</h2><p class="mt-1 text-sm text-muted">Yeni gönderi yayınlandığında ve yeni üye kaydolduğunda bir Telegram sohbetine, gruba ya da kanala mesaj gönderilir.</p></div>
        <?= $anahtar('telegram_acik', 'Bildirimler açık', 'Mesajlar sayfa yanıtı gönderildikten sonra arka planda yollanır; Telegram yavaşsa ziyaretçiler beklemez.', $veri['telegram.acik']) ?>
        <div class="grid gap-4 md:grid-cols-2">
          <?= $gizliAlan('telegram.token', 'telegram_token', 'Bot jetonu (token)', '123456789:AA…', 'Telegram\'da <b>@BotFather</b> ile bot oluşturunca verilen jeton.') ?>
          <div>
            <label for="a-telegram-sohbet" class="mb-1.5 block text-sm font-semibold">Sohbet kimliği (chat id)</label>
            <input id="a-telegram-sohbet" name="telegram_sohbet" value="<?= h($veri['telegram.sohbet']) ?>" maxlength="60" autocomplete="off" data-lpignore="true" data-1p-ignore data-bwignore spellcheck="false" placeholder="-1001234567890 ya da @kanaladi" class="<?= $alan ?> font-mono"<?= $aria('telegram.sohbet') ?>>
            <?= $hataAlan('telegram.sohbet') ?>
            <p class="mt-1.5 text-xs text-muted">Botu gruba / kanala ekleyin (kanalda yönetici yapın). Kişisel sohbet için bota bir mesaj yazıp <code>getUpdates</code> çıktısındaki <code>chat.id</code> değerini kullanın.</p>
          </div>
        </div>
        <fieldset>
          <legend class="mb-1.5 text-sm font-semibold">Hangi olaylar bildirilsin?</legend>
          <div class="grid gap-2 md:grid-cols-3">
            <?= $anahtar('telegram_gonderi', 'Yeni gönderi', 'Konu ya da blog yazısı yayınlandığında.', $veri['telegram.gonderi']) ?>
            <?= $anahtar('telegram_uye', 'Yeni üye', 'Biri kayıt formundan kaydolduğunda.', $veri['telegram.uye']) ?>
            <?= $anahtar('telegram_bot_icerik', 'Bot içerikleri de', 'AI bot hesaplarının açtığı konular da bildirilsin.', $veri['telegram.bot_icerik']) ?>
          </div>
        </fieldset>
        <div class="flex flex-col items-start gap-2 border-t border-line pt-5 sm:flex-row sm:items-center sm:justify-between">
          <p class="text-sm text-muted">Deneme mesajı <b class="text-ink">kayıtlı</b> jeton ve sohbet kimliğiyle gönderilir; önce kaydedin.</p>
          <button type="submit" form="test-telegram" class="btn btn-outline !h-10 text-sm"><?= ikon('paper-plane-tilt', 'text-base') ?>Deneme mesajı gönder</button>
        </div>
      </section>

      <div class="sticky bottom-0 z-10 -mx-4 border-t border-line bg-surface/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6 xl:hidden">
        <button type="submit" class="btn btn-primary w-full justify-center"><?= ikon('floppy-disk') ?>Ayarları kaydet</button>
      </div>
    </div>

    <div class="hidden space-y-6 xl:sticky xl:top-24 xl:block xl:self-start">
      <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm" aria-labelledby="a-kaydet">
        <h2 id="a-kaydet" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('floppy-disk') ?></span>Kaydet</h2>
        <p class="mt-1 text-sm text-muted">Değişiklikler kaydettiğiniz anda sitede geçerli olur ve işlem kaydına yazılır.</p>
        <button type="submit" class="btn btn-primary mt-4 w-full justify-center"><?= ikon('floppy-disk') ?>Ayarları kaydet</button>
      </section>
      <section class="space-y-3 rounded-2xl border border-line bg-surface p-5 text-sm shadow-sm" aria-labelledby="a-durum">
        <h2 id="a-durum" class="kutu-baslik"><span class="kutu-ikon bg-brand-600/10 text-brand-600"><?= ikon('info') ?></span>Durum</h2>
        <ul class="space-y-2">
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Bakım modu</span><?= $veri['bakim.acik'] ? '<span class="rounded-md bg-amber-500/10 px-1.5 py-0.5 text-[11px] font-bold text-amber-800 dark:text-amber-400">Açık</span>' : '<span class="rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">Kapalı</span>' ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Yeni üye kaydı</span><?= $veri['uyelik.kayit_acik'] ? '<span class="rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">Açık</span>' : '<span class="rounded-md bg-rose-500/10 px-1.5 py-0.5 text-[11px] font-bold text-rose-700 dark:text-rose-400">Kapalı</span>' ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">API</span><?= $veri['api.acik'] ? '<span class="rounded-md bg-emerald-500/10 px-2 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">Açık</span>' : '<span class="rounded-md bg-surface-2 px-2 py-0.5 text-[11px] font-bold text-muted">Kapalı</span>' ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Etiketler</span><?= $veri['etiket.acik'] ? '<span class="rounded-md bg-emerald-500/10 px-1.5 py-0.5 text-[11px] font-bold text-emerald-700 dark:text-emerald-400">' . (str_starts_with($veri['etiket.robots'], 'index') ? 'Açık · index' : 'Açık · noindex') . '</span>' : '<span class="rounded-md bg-surface-2 px-1.5 py-0.5 text-[11px] font-bold text-muted">Kapalı</span>' ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Kayıt doğrulama</span><span class="text-right text-[11px] font-bold text-muted"><?= h(implode(' · ', array_filter([$veri['kayit.eposta_onay'] ? 'E-posta' : '', $veri['kayit.turnstile'] ? 'Turnstile' : '', $veri['kayit.turnstile_giris'] ? 'Giriş Turnstile' : '', $veri['kayit.soru'] ? 'Soru' : ''])) ?: 'Yalnız bot tuzağı') ?></span></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Telegram</span><?= $veri['telegram.acik'] ? '<span class="rounded-md bg-sky-500/10 px-1.5 py-0.5 text-[11px] font-bold text-sky-700 dark:text-sky-400">Açık</span>' : '<span class="rounded-md bg-surface-2 px-1.5 py-0.5 text-[11px] font-bold text-muted">Kapalı</span>' ?></li>
          <li class="flex items-center justify-between gap-2"><span class="text-muted">Duyuru bandı</span><?= $veri['duyuru.metin'] !== '' ? '<span class="rounded-md bg-sky-500/10 px-1.5 py-0.5 text-[11px] font-bold text-sky-700 dark:text-sky-400">Yayında</span>' : '<span class="rounded-md bg-surface-2 px-1.5 py-0.5 text-[11px] font-bold text-muted">Yok</span>' ?></li>
        </ul>
        <div class="border-t border-line pt-3"><p class="text-xs text-muted">Site adresi (ayar.php)</p><p class="truncate font-mono text-xs font-semibold"><?= h((string) ayar('site.url', '')) ?></p></div>
      </section>
    </div>
  </form>
  <form id="test-posta" method="post" action="/yonetim/ayarlar/test-posta" hidden><?= csrf_alani() ?></form>
  <form id="test-telegram" method="post" action="/yonetim/ayarlar/test-telegram" hidden><?= csrf_alani() ?></form>
</div>
